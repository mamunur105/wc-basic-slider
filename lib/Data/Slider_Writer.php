<?php
/**
 * Persists normalized slider fields in the Carbon Fields 3 storage format.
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
 * Writes only the root fields it is given; every other meta key of the post is left untouched.
 *
 * A written root field is replaced completely: its exact-case keys are deleted, then the planned rows are added
 * (contiguous repeater indexes, `_` row markers, `_empty` markers for empty repeaters), then the raw rows are read back
 * and compared byte-for-byte. There is no transaction: after the first persistence failure the remaining fields are
 * not written (`not_written`), fields written before it stay written, and the failed field may be partially stored.
 */
class Slider_Writer {

	/**
	 * Error codes meaning metadata may be missing or partially written (anything else is a validation error).
	 */
	const PERSISTENCE_CODES = array( 'delete_failed', 'insert_failed', 'verify_failed', 'not_written' );

	/**
	 * Value to pass to add_post_meta() so that the raw stored value is exactly `$raw`, or null when impossible.
	 *
	 * WordPress serializes strings that look serialized, so `s:4:"b:1;";` must be passed as `b:1;` to be stored
	 * unchanged (passing it as is would grow it on every save). A serialized-looking string that is not such a
	 * wrapper (e.g. `b:1;`) cannot be stored unchanged through the metadata API.
	 *
	 * @param string $raw Raw value to store.
	 *
	 * @return string|null
	 */
	public static function storable( $raw ) {
		$raw = (string) $raw;
		if ( ! is_serialized( $raw, false ) ) {
			return $raw;
		}
		if ( preg_match( '/^s:(\d+):"(.*)";$/sD', $raw, $match ) && strlen( $match[2] ) === (int) $match[1] && is_serialized( $match[2], false ) ) {
			return $match[2];
		}

		return null;
	}

	/**
	 * Meta rows (`key => value`) that store one root field.
	 *
	 * @param string $name  Root field name.
	 * @param mixed  $value Storage-ready value from Slider_Normalizer.
	 *
	 * @return array
	 */
	public function prepare( $name, $value ) {
		$definition = Slider_Schema::field( $name );
		if ( null === $definition ) {
			return array();
		}
		if ( Slider_Schema::TYPE_COMPLEX === $definition['type'] ) {
			return $this->complex_rows( array( $name ), array(), is_array( $value ) ? $value : array(), $definition );
		}

		return array( Carbon_Key_Codec::simple_key( $name ) => (string) $value );
	}

	/**
	 * Write normalized fields and verify them.
	 *
	 * @param int   $post_id Slider post ID.
	 * @param array $values  `root field => storage-ready value` from Slider_Normalizer.
	 *
	 * @return array Errors (`field`, `code`); empty on success. Codes: PERSISTENCE_CODES, or `unstorable_value` (field skipped, nothing changed).
	 */
	public function write( $post_id, array $values ) {
		$errors = array();
		$failed = false;
		foreach ( $values as $name => $value ) {
			$planned = $this->prepare( $name, $value );
			if ( empty( $planned ) ) {
				continue;
			}
			if ( $failed ) {
				$errors[] = $this->error( $name, 'not_written' );
				continue;
			}
			$input = array();
			foreach ( $planned as $key => $meta_value ) {
				$input[ $key ] = self::storable( $meta_value );
			}
			if ( in_array( null, $input, true ) ) {
				$errors[] = $this->error( $name, 'unstorable_value' );
				continue;
			}
			$code = $this->replace( $post_id, $name, $input );
			ksort( $planned, SORT_STRING );
			if ( '' === $code && $this->stored( $post_id, $name ) !== $planned ) {
				$code = 'verify_failed';
			}
			if ( '' !== $code ) {
				$errors[] = $this->error( $name, $code );
				$failed   = true;
			}
		}

		return $errors;
	}

	/**
	 * Delete the rows of a root field, then add the planned rows.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $name    Root field name.
	 * @param array  $input   `key => value for add_post_meta()`.
	 *
	 * @return string `` on success, `delete_failed` (nothing added) or `insert_failed` (every row was attempted).
	 */
	private function replace( $post_id, $name, array $input ) {
		foreach ( array_keys( $this->owned_rows( $post_id, $name ) ) as $meta_id ) {
			if ( ! delete_metadata_by_mid( 'post', $meta_id ) ) {
				return 'delete_failed';
			}
		}
		$code = '';
		foreach ( $input as $key => $meta_value ) {
			if ( ! add_post_meta( $post_id, wp_slash( $key ), wp_slash( $meta_value ) ) ) {
				$code = 'insert_failed';
			}
		}

		return $code;
	}

	/**
	 * Build an error entry.
	 *
	 * @param string $field Root field name.
	 * @param string $code  Error code.
	 *
	 * @return array
	 */
	private function error( $field, $code ) {
		return array(
			'field' => $field,
			'code'  => $code,
		);
	}

	/**
	 * Meta rows of a repeater.
	 *
	 * @param array $path       Field path from the root.
	 * @param array $indexes    Indexes of the parent rows.
	 * @param array $rows       Rows (`child => value`).
	 * @param array $definition Repeater definition.
	 *
	 * @return array
	 */
	private function complex_rows( array $path, array $indexes, array $rows, array $definition ) {
		if ( empty( $rows ) ) {
			return array( Carbon_Key_Codec::storage_key( $path, $indexes, 0, Carbon_Key_Codec::KEEPALIVE_PROPERTY ) => '' );
		}

		$meta = array();
		foreach ( array_values( $rows ) as $index => $row ) {
			$meta[ Carbon_Key_Codec::storage_key( $path, $indexes, $index ) ] = Slider_Schema::GROUP_NAME;
			foreach ( $definition['fields'] as $child => $child_definition ) {
				$child_path    = array_merge( $path, array( $child ) );
				$child_indexes = array_merge( $indexes, array( $index ) );
				$value         = is_array( $row ) && array_key_exists( $child, $row ) ? $row[ $child ] : null;
				if ( Slider_Schema::TYPE_COMPLEX === $child_definition['type'] ) {
					$meta += $this->complex_rows( $child_path, $child_indexes, is_array( $value ) ? $value : array(), $child_definition );
				} else {
					$meta[ Carbon_Key_Codec::storage_key( $child_path, $child_indexes ) ] = null === $value ? '' : (string) $value;
				}
			}
		}

		return $meta;
	}

	/**
	 * Rows currently storing a root field, as `meta_id => [ key, raw value ]`.
	 *
	 * Matched by exact case in PHP: the database compares meta keys case-insensitively, so
	 * delete_post_meta() would also remove unrelated keys such as `_SLIDER_ITEM|…`.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $name    Root field name.
	 *
	 * @return array
	 */
	private function owned_rows( $post_id, $name ) {
		global $wpdb;
		$definition = Slider_Schema::field( $name );
		$complex    = Slider_Schema::TYPE_COMPLEX === $definition['type'];
		$like       = $wpdb->esc_like( Carbon_Key_Codec::simple_key( $name ) ) . '%';
		$results    = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- needs meta IDs and exact-case filtering.
			$wpdb->prepare( "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key LIKE %s ORDER BY meta_id ASC", $post_id, $like )
		);
		$rows       = array();
		foreach ( (array) $results as $row ) {
			$key = (string) $row->meta_key;
			if ( $complex ? Carbon_Key_Codec::belongs_to( $key, $name ) : Carbon_Key_Codec::simple_key( $name ) === $key ) {
				$rows[ (int) $row->meta_id ] = array( $key, $row->meta_value );
			}
		}

		return $rows;
	}

	/**
	 * Rows currently storing a root field as `key => raw value` (a duplicated key returns its list of values), sorted by key.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $name    Root field name.
	 *
	 * @return array
	 */
	private function stored( $post_id, $name ) {
		$grouped = array();
		foreach ( $this->owned_rows( $post_id, $name ) as $row ) {
			$grouped[ $row[0] ][] = (string) $row[1];
		}
		$stored = array();
		foreach ( $grouped as $key => $values ) {
			$stored[ $key ] = 1 === count( $values ) ? $values[0] : $values;
		}
		ksort( $stored, SORT_STRING );

		return $stored;
	}
}
