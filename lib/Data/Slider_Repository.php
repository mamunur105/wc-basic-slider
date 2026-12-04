<?php
/**
 * Read-only access to slider metadata.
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
 * Reads slider meta stored in the Carbon Fields format and formats it like carbon_get_post_meta().
 *
 * Two views:
 * - get_compat(): identical to carbon_get_post_meta() (used by the frontend and admin outputs).
 * - get(): the same, except unavailable category slugs are kept instead of being blanked.
 */
class Slider_Repository {

	/**
	 * Value of a field, preserving references to unavailable categories.
	 *
	 * Differs from carbon_get_post_meta() only for `category_slider` rows whose `select_category`
	 * slug is not currently selectable: the original slug is returned instead of ``.
	 * Use Slider_Schema::is_available_category() to tell such rows apart.
	 *
	 * @param int    $post_id Slider post ID.
	 * @param string $name    Root field name.
	 *
	 * @return mixed Formatted value, or null for an unknown field.
	 */
	public function get( $post_id, $name ) {
		return $this->read( $post_id, $name, true );
	}

	/**
	 * Value of a field exactly as carbon_get_post_meta() returns it.
	 *
	 * @param int    $post_id Slider post ID.
	 * @param string $name    Root field name.
	 *
	 * @return mixed Formatted value, or null for an unknown field.
	 */
	public function get_compat( $post_id, $name ) {
		return $this->read( $post_id, $name, false );
	}

	/**
	 * Read and format one root field.
	 *
	 * @param int    $post_id       Slider post ID.
	 * @param string $name          Root field name.
	 * @param bool   $keep_category Keep unavailable category slugs.
	 *
	 * @return mixed
	 */
	private function read( $post_id, $name, $keep_category ) {
		$definition = Slider_Schema::field( $name );
		if ( null === $definition ) {
			return null;
		}

		$tree = Carbon_Key_Codec::value_tree( $this->raw_meta( $post_id ), $name );

		return $this->format( $definition, $tree, $keep_category );
	}

	/**
	 * Image size the slider displays: the stored size when it is a valid option, otherwise `full`.
	 *
	 * get_compat() keeps the Carbon Fields fallback (the first registered size, usually `thumbnail`), which
	 * stretched small images across the slider; this resolver is used for output and for the editor instead.
	 *
	 * @param int $post_id Slider post ID.
	 *
	 * @return string Image size name for wp_get_attachment_image_src().
	 */
	public function display_image_size( $post_id ) {
		$tree = Carbon_Key_Codec::value_tree( $this->raw_meta( $post_id ), 'select_image_size' );
		if ( null !== $tree ) {
			$match = Slider_Schema::match_option( $this->first_value( (array) $tree ), Slider_Schema::options( 'image_size' ) );
			if ( null !== $match ) {
				return (string) $match;
			}
		}

		return Slider_Schema::IMAGE_SIZE_FULL;
	}

	/**
	 * Fingerprint of the stored data of a repeater, used to detect forms built from stale data.
	 *
	 * An HMAC (site salt) of the post ID, the repeater path and every exact-case raw meta row of that repeater
	 * (all duplicate values, `_empty` markers included), sorted by key. Deterministic for identical stored rows;
	 * changes when any row of the repeater, including its nested rows, changes; reveals nothing about the values.
	 *
	 * @param int   $post_id   Slider post ID.
	 * @param array $hierarchy Repeater path from the root, e.g. `[ 'slider_item' ]` or `[ 'slider_item', 'slider_title' ]`.
	 * @param array $indexes   Stored index of every parent row, e.g. `[]` for a root repeater, `[ 2 ]` for the layers of slide 2.
	 *
	 * @return string 64 lowercase hex characters.
	 */
	public function fingerprint( $post_id, array $hierarchy, array $indexes = array() ) {
		$hierarchy = array_values( array_map( 'strval', $hierarchy ) );
		$indexes   = array_values( array_map( 'intval', $indexes ) );
		$rows      = array();
		foreach ( $this->cached_meta( $post_id ) as $key => $values ) {
			if ( isset( $hierarchy[0] ) && Carbon_Key_Codec::belongs_to( $key, $hierarchy[0] ) && $this->within( Carbon_Key_Codec::parse( $key ), $hierarchy, $indexes ) ) {
				$rows[ (string) $key ] = array_map( 'strval', (array) $values );
			}
		}
		ksort( $rows, SORT_STRING );

		return hash_hmac( 'sha256', serialize( array( absint( $post_id ), $hierarchy, $indexes, $rows ) ), wp_salt( 'nonce' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- deterministic, binary-safe encoding of plain arrays.
	}

	/**
	 * Initial editor state in the exact shape the save payload expects.
	 *
	 * `fields`: every root field in get() format, except repeater rows carry `_source` (their stored index) instead
	 * of `_type`, and rows with stored nested repeaters carry `_fingerprints` (`child => fingerprint`).
	 * `fingerprints`: `root repeater => fingerprint`.
	 * `select_image_size` is the size the slider displays (display_image_size()), so the editor shows `full`
	 * when no valid size is stored and leaving it untouched keeps nothing stored.
	 *
	 * @param int $post_id Slider post ID.
	 *
	 * @return array{fields:array,fingerprints:array}
	 */
	public function form_state( $post_id ) {
		$state = array(
			'fields'       => array(),
			'fingerprints' => array(),
		);
		foreach ( Slider_Schema::fields() as $name => $definition ) {
			$value = 'select_image_size' === $name ? $this->display_image_size( $post_id ) : $this->get( $post_id, $name );
			if ( Slider_Schema::TYPE_COMPLEX === $definition['type'] ) {
				$state['fingerprints'][ $name ] = $this->fingerprint( $post_id, array( $name ) );
				$value                          = $this->form_rows( $post_id, $definition, $value, array( $name ), array() );
			}
			$state['fields'][ $name ] = $value;
		}

		return $state;
	}

	/**
	 * Repeater rows for form_state().
	 *
	 * @param int   $post_id    Slider post ID.
	 * @param array $definition Repeater definition.
	 * @param mixed $rows       Rows in get() format.
	 * @param array $hierarchy  Repeater path from the root.
	 * @param array $indexes    Stored indexes of the parent rows.
	 *
	 * @return array
	 */
	private function form_rows( $post_id, array $definition, $rows, array $hierarchy, array $indexes ) {
		$list = array();
		foreach ( is_array( $rows ) ? $rows : array() as $index => $row ) {
			$item = array( Slider_Normalizer::SOURCE_KEY => (int) $index );
			foreach ( $definition['fields'] as $child => $child_definition ) {
				$value = is_array( $row ) && array_key_exists( $child, $row ) ? $row[ $child ] : null;
				if ( Slider_Schema::TYPE_COMPLEX === $child_definition['type'] ) {
					$path = array_merge( $hierarchy, array( $child ) );
					$at   = array_merge( $indexes, array( (int) $index ) );
					$item[ Slider_Normalizer::FINGERPRINTS_KEY ][ $child ] = $this->fingerprint( $post_id, $path, $at );
					$value = $this->form_rows( $post_id, $child_definition, $value, $path, $at );
				}
				$item[ $child ] = $value;
			}
			$list[] = $item;
		}

		return $list;
	}

	/**
	 * Whether a parsed key lies inside the repeater at `$hierarchy` under the parent rows `$indexes`.
	 *
	 * @param array $parsed    Parsed key (Carbon_Key_Codec::parse()).
	 * @param array $hierarchy Repeater path from the root.
	 * @param array $indexes   Stored indexes of the parent rows.
	 *
	 * @return bool
	 */
	private function within( array $parsed, array $hierarchy, array $indexes ) {
		foreach ( $hierarchy as $depth => $name ) {
			if ( ! isset( $parsed['full_hierarchy'][ $depth ] ) || $parsed['full_hierarchy'][ $depth ] !== $name ) {
				return false;
			}
		}
		foreach ( $indexes as $depth => $index ) {
			if ( ! isset( $parsed['hierarchy_index'][ $depth ] ) || $parsed['hierarchy_index'][ $depth ] !== $index ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Raw meta of a post as `meta_key => raw string` (no unserialization, last row wins), like Carbon Fields' direct query.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return array
	 */
	private function raw_meta( $post_id ) {
		$rows = array();
		foreach ( $this->cached_meta( $post_id ) as $key => $values ) {
			if ( is_array( $values ) && ! empty( $values ) ) {
				$rows[ $key ] = end( $values );
			}
		}

		return $rows;
	}

	/**
	 * All raw meta of a post as `meta_key => [ raw values in meta_id order ]`, from the WordPress meta cache
	 * (repeated reads cost no extra queries).
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return array
	 */
	private function cached_meta( $post_id ) {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return array();
		}

		$cache = wp_cache_get( $post_id, 'post_meta' );
		if ( false === $cache ) {
			$all   = update_meta_cache( 'post', array( $post_id ) );
			$cache = isset( $all[ $post_id ] ) ? $all[ $post_id ] : array();
		}

		return (array) $cache;
	}

	/**
	 * Format a value tree according to a field definition.
	 *
	 * @param array      $definition    Field definition from Slider_Schema.
	 * @param array|null $tree          Value tree, or null when nothing is stored.
	 * @param bool       $keep_category Keep unavailable category slugs.
	 *
	 * @return mixed
	 */
	private function format( array $definition, $tree, $keep_category ) {
		if ( Slider_Schema::TYPE_COMPLEX === $definition['type'] ) {
			return $this->format_complex( $definition, null === $tree ? array() : (array) $tree, $keep_category );
		}

		$value = null === $tree ? ( isset( $definition['default'] ) ? $definition['default'] : '' ) : $this->first_value( $tree );

		switch ( $definition['type'] ) {
			case Slider_Schema::TYPE_CHECKBOX:
				return Slider_Schema::CHECKBOX_ON === $value;
			case Slider_Schema::TYPE_SELECT:
				$options = Slider_Schema::options( $definition['options'] );
				$match   = Slider_Schema::match_option( $value, $options );
				if ( null !== $match ) {
					return $match;
				}
				if ( $keep_category && 'category' === $definition['options'] && is_string( $value ) ) {
					return $value;
				}
				$keys = array_keys( $options );

				return isset( $keys[0] ) ? $keys[0] : '';
		}

		return $value;
	}

	/**
	 * First stored value of a single-value field (lowest value index), or `` if none.
	 *
	 * @param array $tree Value tree (`index => [property => value]`).
	 *
	 * @return mixed
	 */
	private function first_value( array $tree ) {
		foreach ( $tree as $entry ) {
			if ( is_array( $entry ) ) {
				return isset( $entry[ Carbon_Key_Codec::VALUE_PROPERTY ] ) ? $entry[ Carbon_Key_Codec::VALUE_PROPERTY ] : '';
			}

			return $entry;
		}

		return '';
	}

	/**
	 * Format a repeater: rows keyed by their stored index, each starting with `_type`.
	 *
	 * Reproduces Carbon Fields exactly: the group list is positional, so a row whose index has no
	 * positional group (an index gap) or whose marker is not `_` is not returned.
	 *
	 * @param array $definition    Repeater definition.
	 * @param array $tree          Repeater value tree (`index => row tree`).
	 * @param bool  $keep_category Keep unavailable category slugs.
	 *
	 * @return array
	 */
	private function format_complex( array $definition, array $tree, $keep_category ) {
		$groups = array();
		foreach ( $tree as $row ) {
			$groups[] = $this->group_name( $row );
		}

		$rows = array();
		foreach ( $tree as $index => $row ) {
			if ( ! isset( $groups[ $index ] ) || Slider_Schema::GROUP_NAME != $groups[ $index ] ) { // phpcs:ignore Universal.Operators.StrictComparisons -- Carbon Fields compares group names loosely.
				continue;
			}

			$formatted = array( Slider_Schema::TYPE_KEY => Slider_Schema::GROUP_NAME );
			foreach ( $definition['fields'] as $child => $child_definition ) {
				$child_tree          = ( is_array( $row ) && isset( $row[ $child ] ) ) ? $row[ $child ] : null;
				$formatted[ $child ] = $this->format( $child_definition, is_array( $child_tree ) ? $child_tree : null, $keep_category );
			}
			$rows[ $index ] = $formatted;
		}

		return $rows;
	}

	/**
	 * Group name stored for a repeater row: its `_type` child, else its marker value, else the default group `_`.
	 *
	 * @param mixed $row Row tree.
	 *
	 * @return mixed
	 */
	private function group_name( $row ) {
		if ( ! is_array( $row ) ) {
			return Slider_Schema::GROUP_NAME;
		}
		if ( isset( $row[ Slider_Schema::TYPE_KEY ] ) ) {
			return $row[ Slider_Schema::TYPE_KEY ];
		}

		return isset( $row[ Carbon_Key_Codec::VALUE_PROPERTY ] ) ? $row[ Carbon_Key_Codec::VALUE_PROPERTY ] : Slider_Schema::GROUP_NAME;
	}
}
