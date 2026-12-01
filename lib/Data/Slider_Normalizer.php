<?php
/**
 * Validation and sanitization of submitted slider fields.
 *
 * @link       https://wordpress.org/plugins/wc-basic-slider/
 * @since      2.3.0
 *
 * @package    bsfw_Plugin
 * @subpackage bsfw_Plugin/Data
 */

namespace BSFW\Slider\Data;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Turns untrusted submitted fields into storage-ready values, using Slider_Schema as the only source of truth.
 *
 * Presence rules:
 * - A field that is not submitted is not returned (its stored value is kept).
 * - A submitted empty value clears the field where the schema allows it.
 * - An invalid value is reported and dropped; the stored value is kept.
 * - Text is stored as typed (valid UTF-8, control characters removed); output escaping makes it safe.
 * - Repeaters are submitted whole, with the fingerprint of the stored data they were built from. A row may
 *   reference its stored row with `_source` so that omitted or invalid children, and unavailable category slugs,
 *   are carried over. A missing or stale fingerprint, or an invalid or duplicate `_source` anywhere in a root
 *   repeater (nested rows included), rejects that whole root repeater: its stored rows are kept unchanged.
 */
class Slider_Normalizer {

	/**
	 * Key a submitted repeater row uses to reference the stored row it came from.
	 */
	const SOURCE_KEY = '_source';

	/**
	 * Key a submitted repeater row uses for the fingerprints of its nested repeaters (`child => fingerprint`).
	 */
	const FINGERPRINTS_KEY = '_fingerprints';

	/**
	 * Accepted `_source` string form (canonical non-negative integer).
	 */
	const SOURCE_PATTERN = '/^(0|[1-9][0-9]*)$/D';

	/**
	 * Accepted fingerprint form.
	 */
	const FINGERPRINT_PATTERN = '/^[0-9a-f]{64}$/D';

	/**
	 * Slider metadata reader.
	 *
	 * @var Slider_Repository
	 */
	private $repository;

	/**
	 * Errors collected during the last normalize() call.
	 *
	 * @var array
	 */
	private $errors = array();

	/**
	 * Post being normalized.
	 *
	 * @var int
	 */
	private $post_id = 0;

	/**
	 * Set up the reader.
	 *
	 * @param Slider_Repository|null $repository Reader (a new one when null).
	 */
	public function __construct( $repository = null ) {
		$this->repository = $repository instanceof Slider_Repository ? $repository : new Slider_Repository();
	}

	/**
	 * Normalize submitted root fields.
	 *
	 * @param int   $post_id      Slider post ID (used only to read the currently stored values).
	 * @param mixed $fields       Submitted `field name => value` map.
	 * @param mixed $fingerprints Submitted `root repeater => fingerprint` map.
	 *
	 * @return array{values:array,errors:array} Storage-ready values of the accepted fields, and the errors.
	 */
	public function normalize( $post_id, $fields, $fingerprints = array() ) {
		$this->errors  = array();
		$this->post_id = (int) $post_id;
		$values        = array();

		if ( ! is_array( $fields ) ) {
			$this->error( '', 'malformed_fields' );

			return array(
				'values' => $values,
				'errors' => $this->errors,
			);
		}
		if ( ! is_array( $fingerprints ) ) {
			$this->error( 'fingerprints', 'invalid_fingerprint' );
			$fingerprints = array();
		}
		foreach ( array_keys( $fingerprints ) as $name ) {
			$definition = Slider_Schema::field( (string) $name );
			if ( null === $definition || Slider_Schema::TYPE_COMPLEX !== $definition['type'] ) {
				$this->error( 'fingerprints.' . $name, 'unknown_field' );
			}
		}

		foreach ( $fields as $name => $input ) {
			$name       = (string) $name;
			$definition = Slider_Schema::field( $name );
			if ( null === $definition ) {
				$this->error( $name, 'unknown_field' );
				continue;
			}
			$current = $this->repository->get( $post_id, $name );
			if ( Slider_Schema::TYPE_COMPLEX === $definition['type'] ) {
				$fingerprint = array_key_exists( $name, $fingerprints ) ? $fingerprints[ $name ] : null;
				$value       = $this->complex( $definition, $input, $current, $name, array( $name ), array(), $fingerprint );
			} else {
				$value = $this->value( $definition, $input, $current, $name );
			}
			if ( null !== $value ) {
				$values[ $name ] = $value;
			}
		}

		return array(
			'values' => $values,
			'errors' => $this->errors,
		);
	}

	/**
	 * Normalize one non-repeater value against its definition.
	 *
	 * @param array  $definition Field definition.
	 * @param mixed  $input      Submitted value.
	 * @param mixed  $current    Currently stored value in Slider_Repository::get() format (null when unknown).
	 * @param string $path       Field path for error reports.
	 *
	 * @return mixed Storage-ready value, or null when the input is invalid.
	 */
	private function value( array $definition, $input, $current, $path ) {
		switch ( $definition['type'] ) {
			case Slider_Schema::TYPE_TEXT:
			case Slider_Schema::TYPE_TEXTAREA:
				return $this->text( $definition, $input, $current, $path );
			case Slider_Schema::TYPE_CHECKBOX:
				return $this->checkbox( $input, $path );
			case Slider_Schema::TYPE_SELECT:
				return $this->select( $definition, $input, $current, $path );
			case Slider_Schema::TYPE_IMAGE:
				return $this->image( $input, $current, $path );
		}
		$this->error( $path, 'invalid_type' );

		return null;
	}

	/**
	 * Text or textarea, stored as typed.
	 *
	 * A value identical to the stored one is kept byte-for-byte. A new value must be valid UTF-8; control characters
	 * are removed (textarea keeps newlines and tabs, single-line text keeps tabs and turns line breaks into spaces).
	 * No HTML escaping or tag stripping: every output path escapes. Fields with a `format` accept `` or a matching value.
	 *
	 * @param array  $definition Field definition.
	 * @param mixed  $input      Submitted value.
	 * @param mixed  $current    Stored value.
	 * @param string $path       Field path.
	 *
	 * @return string|null
	 */
	private function text( array $definition, $input, $current, $path ) {
		if ( ! is_string( $input ) && ! is_int( $input ) && ! is_float( $input ) ) {
			$this->error( $path, 'invalid_type' );
			return null;
		}
		$input = (string) $input;
		if ( is_string( $current ) && $input === $current ) {
			return $current;
		}
		if ( '' !== $input && '' === wp_check_invalid_utf8( $input ) ) {
			$this->error( $path, 'invalid_encoding' );
			return null;
		}
		if ( isset( $definition['format'] ) ) {
			if ( '' !== $input && ! preg_match( $definition['format'], $input ) ) {
				$this->error( $path, 'invalid_format' );
				return null;
			}
			return $input;
		}

		if ( Slider_Schema::TYPE_TEXTAREA === $definition['type'] ) {
			$clean = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{80}-\x{9F}]/u', '', str_replace( array( "\r\n", "\r" ), "\n", $input ) );
		} else {
			$clean = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{80}-\x{9F}]/u', '', preg_replace( '/\r\n|\r|\n/', ' ', $input ) );
		}
		if ( ! is_string( $clean ) || null === Slider_Writer::storable( $clean ) ) {
			$this->error( $path, 'invalid_value' );
			return null;
		}

		return $clean;
	}

	/**
	 * Checkbox: stored as `yes` or ``.
	 *
	 * @param mixed  $input Submitted value.
	 * @param string $path  Field path.
	 *
	 * @return string|null
	 */
	private function checkbox( $input, $path ) {
		if ( true === $input || 1 === $input || Slider_Schema::CHECKBOX_ON === $input || '1' === $input ) {
			return Slider_Schema::CHECKBOX_ON;
		}
		if ( false === $input || 0 === $input || '' === $input || '0' === $input ) {
			return '';
		}
		$this->error( $path, 'invalid_value' );

		return null;
	}

	/**
	 * Select / radio: must be one of the schema options. A category slug that is no longer selectable is
	 * accepted only when it is exactly the slug already stored for that row (preservation).
	 *
	 * @param array  $definition Field definition.
	 * @param mixed  $input      Submitted value.
	 * @param mixed  $current    Stored value.
	 * @param string $path       Field path.
	 *
	 * @return string|null
	 */
	private function select( array $definition, $input, $current, $path ) {
		if ( ! is_scalar( $input ) || is_bool( $input ) ) {
			$this->error( $path, 'invalid_type' );
			return null;
		}
		$match = Slider_Schema::match_option( $input, Slider_Schema::options( $definition['options'] ) );
		if ( null !== $match ) {
			return (string) $match;
		}
		if ( 'category' === $definition['options'] && is_scalar( $current ) && '' !== (string) $current && (string) $input === (string) $current ) {
			return (string) $current;
		}
		$this->error( $path, 'invalid_option' );

		return null;
	}

	/**
	 * Image attachment ID, stored as a string. Empty, 0 or null clears it (the attachment itself is never touched).
	 * The ID already stored is kept even if the attachment has since been removed; a new ID must be an image
	 * attachment the current user can read (`read_post`), which keeps shared media-library images usable.
	 *
	 * @param mixed  $input   Submitted value.
	 * @param mixed  $current Stored value.
	 * @param string $path    Field path.
	 *
	 * @return string|null
	 */
	private function image( $input, $current, $path ) {
		if ( null === $input || '' === $input || 0 === $input || '0' === $input ) {
			return '';
		}
		if ( ( ! is_int( $input ) && ! is_string( $input ) ) || ! preg_match( '/^[1-9][0-9]*$/D', (string) $input ) ) {
			$this->error( $path, 'invalid_type' );
			return null;
		}
		$id = (string) $input;
		if ( is_scalar( $current ) && (string) $current === $id ) {
			return $id;
		}
		if ( 'attachment' !== get_post_type( (int) $id ) || ! wp_attachment_is_image( (int) $id ) ) {
			$this->error( $path, 'invalid_attachment' );
			return null;
		}
		if ( ! current_user_can( 'read_post', (int) $id ) ) {
			$this->error( $path, 'forbidden_attachment' );
			return null;
		}

		return $id;
	}

	/**
	 * Repeater: a list of rows written in the submitted order with contiguous indexes.
	 *
	 * Returns null (whole repeater rejected, and with it its root field) when the list or a row is malformed, the
	 * fingerprint is missing, malformed or stale, or a `_source` is invalid or duplicated, at any nesting level.
	 * Invalid child values only fall back to the stored (or default) value of that child.
	 *
	 * @param array      $definition  Repeater definition.
	 * @param mixed      $input       Submitted rows.
	 * @param mixed      $current     Stored rows (index => row) in get() format.
	 * @param string     $path        Field path for error reports.
	 * @param array      $hierarchy   Repeater path from the root.
	 * @param array|null $indexes     Stored indexes of the parent rows, or null under a new parent row (nothing stored).
	 * @param mixed      $fingerprint Submitted fingerprint (null when missing).
	 *
	 * @return array|null
	 */
	private function complex( array $definition, $input, $current, $path, array $hierarchy, $indexes, $fingerprint ) {
		if ( ! is_array( $input ) || array_values( $input ) !== $input ) {
			$this->error( $path, 'invalid_type' );
			return null;
		}
		if ( null !== $indexes && ! $this->fingerprint_matches( $fingerprint, $hierarchy, $indexes, $path ) ) {
			return null;
		}
		$current = null !== $indexes && is_array( $current ) ? $current : array();
		$used    = array();
		$rows    = array();

		foreach ( $input as $position => $row ) {
			$row_path = $path . '.' . $position;
			if ( ! is_array( $row ) ) {
				$this->error( $row_path, 'invalid_row' );
				return null;
			}
			$source = $this->source( $row, $current, $used, $row_path );
			if ( false === $source ) {
				return null;
			}
			$stored_row  = null === $source ? null : $current[ $source ];
			$row_indexes = null === $source ? null : array_merge( $indexes, array( $source ) );
			$nested      = $this->row_fingerprints( $row, $definition, null !== $source, $row_path );
			if ( null === $nested ) {
				return null;
			}
			foreach ( array_keys( $row ) as $key ) {
				if ( self::SOURCE_KEY !== $key && self::FINGERPRINTS_KEY !== $key && ! isset( $definition['fields'][ $key ] ) ) {
					$this->error( $row_path . '.' . $key, 'unknown_field' );
				}
			}

			$normalized = array();
			foreach ( $definition['fields'] as $child => $child_definition ) {
				$stored     = null !== $stored_row && array_key_exists( $child, $stored_row ) ? $stored_row[ $child ] : null;
				$child_path = $row_path . '.' . $child;
				$value      = null;
				if ( array_key_exists( $child, $row ) && Slider_Schema::TYPE_COMPLEX === $child_definition['type'] ) {
					$value = $this->complex( $child_definition, $row[ $child ], $stored, $child_path, array_merge( $hierarchy, array( $child ) ), $row_indexes, isset( $nested[ $child ] ) ? $nested[ $child ] : null );
					if ( null === $value ) {
						return null;
					}
				} elseif ( array_key_exists( $child, $row ) ) {
					$value = $this->value( $child_definition, $row[ $child ], $stored, $child_path );
				}
				$normalized[ $child ] = null !== $value ? $value : $this->stored_or_default( $child_definition, $stored, null !== $stored_row );
			}
			$rows[] = $normalized;
		}

		return $rows;
	}

	/**
	 * Stored index a row references, null for a new row, or false (reported) when `_source` is invalid or reused.
	 *
	 * @param array  $row     Submitted row.
	 * @param array  $current Stored rows (index => row).
	 * @param array  $used    Indexes already referenced in this list (updated).
	 * @param string $path    Row path.
	 *
	 * @return int|null|false
	 */
	private function source( array $row, array $current, array &$used, $path ) {
		if ( ! array_key_exists( self::SOURCE_KEY, $row ) ) {
			return null;
		}
		$index = $row[ self::SOURCE_KEY ];
		if ( is_string( $index ) && preg_match( self::SOURCE_PATTERN, $index ) ) {
			$index = (int) $index;
		}
		if ( ! is_int( $index ) || ! isset( $current[ $index ] ) || ! is_array( $current[ $index ] ) ) {
			$this->error( $path . '.' . self::SOURCE_KEY, 'invalid_source' );
			return false;
		}
		if ( isset( $used[ $index ] ) ) {
			$this->error( $path . '.' . self::SOURCE_KEY, 'duplicate_source' );
			return false;
		}
		$used[ $index ] = true;

		return $index;
	}

	/**
	 * Fingerprints a row submits for its nested repeaters, or null (reported) when malformed.
	 *
	 * Only rows with a `_source` may carry them, and only for nested repeater children.
	 *
	 * @param array  $row        Submitted row.
	 * @param array  $definition Repeater definition.
	 * @param bool   $has_source Whether the row references a stored row.
	 * @param string $path       Row path.
	 *
	 * @return array|null
	 */
	private function row_fingerprints( array $row, array $definition, $has_source, $path ) {
		if ( ! array_key_exists( self::FINGERPRINTS_KEY, $row ) ) {
			return array();
		}
		$fingerprints = $row[ self::FINGERPRINTS_KEY ];
		if ( ! $has_source || ! is_array( $fingerprints ) ) {
			$this->error( $path . '.' . self::FINGERPRINTS_KEY, 'invalid_fingerprint' );
			return null;
		}
		foreach ( array_keys( $fingerprints ) as $child ) {
			if ( ! isset( $definition['fields'][ $child ] ) || Slider_Schema::TYPE_COMPLEX !== $definition['fields'][ $child ]['type'] ) {
				$this->error( $path . '.' . self::FINGERPRINTS_KEY . '.' . $child, 'invalid_fingerprint' );
				return null;
			}
		}

		return $fingerprints;
	}

	/**
	 * Whether a submitted fingerprint equals the fingerprint of the currently stored repeater (reported when not).
	 *
	 * @param mixed  $fingerprint Submitted fingerprint.
	 * @param array  $hierarchy   Repeater path from the root.
	 * @param array  $indexes     Stored indexes of the parent rows.
	 * @param string $path        Field path.
	 *
	 * @return bool
	 */
	private function fingerprint_matches( $fingerprint, array $hierarchy, array $indexes, $path ) {
		if ( null === $fingerprint ) {
			$this->error( $path, 'missing_fingerprint' );
			return false;
		}
		if ( ! is_string( $fingerprint ) || ! preg_match( self::FINGERPRINT_PATTERN, $fingerprint ) ) {
			$this->error( $path, 'invalid_fingerprint' );
			return false;
		}
		if ( ! hash_equals( $this->repository->fingerprint( $this->post_id, $hierarchy, $indexes ), $fingerprint ) ) {
			$this->error( $path, 'stale_fingerprint' );
			return false;
		}

		return true;
	}

	/**
	 * Storage form of a stored value (from get()), or the editor's default when there is none.
	 *
	 * @param array $definition Field definition.
	 * @param mixed $stored     Stored value in get() format.
	 * @param bool  $has_source Whether a stored row exists.
	 *
	 * @return mixed
	 */
	private function stored_or_default( array $definition, $stored, $has_source ) {
		switch ( $definition['type'] ) {
			case Slider_Schema::TYPE_COMPLEX:
				$rows = array();
				foreach ( $has_source && is_array( $stored ) ? $stored : array() as $row ) {
					$normalized = array();
					foreach ( $definition['fields'] as $child => $child_definition ) {
						$normalized[ $child ] = $this->stored_or_default( $child_definition, is_array( $row ) && array_key_exists( $child, $row ) ? $row[ $child ] : null, is_array( $row ) );
					}
					$rows[] = $normalized;
				}
				return $rows;
			case Slider_Schema::TYPE_CHECKBOX:
				return $has_source && true === $stored ? Slider_Schema::CHECKBOX_ON : '';
			case Slider_Schema::TYPE_SELECT:
				if ( $has_source && is_scalar( $stored ) ) {
					return (string) $stored;
				}
				$keys = array_keys( Slider_Schema::options( $definition['options'] ) );
				return isset( $keys[0] ) ? (string) $keys[0] : '';
		}

		return $has_source && is_scalar( $stored ) ? (string) $stored : '';
	}

	/**
	 * Record an error.
	 *
	 * @param string $field Field path.
	 * @param string $code  Error code.
	 *
	 * @return void
	 */
	private function error( $field, $code ) {
		$this->errors[] = array(
			'field' => $field,
			'code'  => $code,
		);
	}
}
