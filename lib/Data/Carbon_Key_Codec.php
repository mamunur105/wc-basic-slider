<?php
/**
 * Decoder for the flat meta keys written by Carbon Fields 3.x.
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
 * Understands the existing Carbon Fields storage-key format without depending on Carbon Fields.
 *
 * Key format: `_{root}|{child:path}|{index:path}|{value_index}|{property}`, or `_{root}` for simple root fields.
 * Matching is exact-case and literal: no SQL LIKE wildcards are involved.
 */
class Carbon_Key_Codec {

	/**
	 * Prefix of every Carbon Fields meta key.
	 */
	const KEY_PREFIX = '_';

	/**
	 * Glue between key segments.
	 */
	const SEGMENT_GLUE = '|';

	/**
	 * Glue between values inside one segment.
	 */
	const SEGMENT_VALUE_GLUE = ':';

	/**
	 * Number of segments in a full (non simple-root) key.
	 */
	const TOTAL_SEGMENTS = 5;

	/**
	 * Property name holding a value.
	 */
	const VALUE_PROPERTY = 'value';

	/**
	 * Property name of an empty-repeater marker row.
	 */
	const KEEPALIVE_PROPERTY = '_empty';

	/**
	 * Whether a meta key stores data for the given root field.
	 *
	 * Exact-case: `_SELECT_PERVIEW` does not belong to `select_perview`, and lookalikes such as
	 * `Xcategory_slider|…` or `_category_sliderX|…` are rejected.
	 *
	 * @param string $key  Meta key.
	 * @param string $root Root field name.
	 *
	 * @return bool
	 */
	public static function belongs_to( $key, $root ) {
		$key  = (string) $key;
		$base = self::KEY_PREFIX . $root;

		return $key === $base || 0 === strpos( $key, $base . self::SEGMENT_GLUE );
	}

	/**
	 * Parse one storage key into its parts (port of Carbon Fields' Key_Toolset::parse_storage_key()).
	 *
	 * @param string $key Meta key.
	 *
	 * @return array{root:string,hierarchy:array,hierarchy_index:array,value_index:int,property:string,full_hierarchy:array}
	 */
	public static function parse( $key ) {
		$parsed = array(
			'root'            => '',
			'hierarchy'       => array(),
			'hierarchy_index' => array(),
			'value_index'     => 0,
			'property'        => self::VALUE_PROPERTY,
		);

		$segments       = explode( self::SEGMENT_GLUE, (string) substr( (string) $key, strlen( self::KEY_PREFIX ) ) );
		$parsed['root'] = $segments[0];

		if ( count( $segments ) === self::TOTAL_SEGMENTS ) {
			$parsed['hierarchy'] = array_values( array_filter( explode( self::SEGMENT_VALUE_GLUE, $segments[1] ) ) );

			if ( ! empty( $segments[2] ) ) {
				$parsed['hierarchy_index'] = array_map( 'intval', explode( self::SEGMENT_VALUE_GLUE, $segments[2] ) );
			}

			$parsed['value_index'] = intval( $segments[3] );
			$parsed['property']    = $segments[4];
		}

		$parsed['full_hierarchy'] = array_merge( array( $parsed['root'] ), $parsed['hierarchy'] );

		return $parsed;
	}

	/**
	 * Storage key of a simple root field, e.g. `_select_perview`.
	 *
	 * @param string $root Root field name.
	 *
	 * @return string
	 */
	public static function simple_key( $root ) {
		return self::KEY_PREFIX . $root;
	}

	/**
	 * Full storage key inside a repeater (port of Carbon Fields' Key_Toolset::get_storage_key()).
	 *
	 * Examples: `_slider_item|||2|value` (row marker), `_slider_item|slider_title:main_slider_title|1:0|0|value`.
	 *
	 * @param array  $hierarchy   Field path from the root, e.g. `[ 'slider_item', 'slider_title', 'main_slider_title' ]`.
	 * @param array  $indexes     Row index of every parent repeater, e.g. `[ 1, 0 ]`.
	 * @param int    $value_index Value index (row index for a repeater marker, 0 otherwise).
	 * @param string $property    Property (`value` or `_empty`).
	 *
	 * @return string
	 */
	public static function storage_key( array $hierarchy, array $indexes = array(), $value_index = 0, $property = self::VALUE_PROPERTY ) {
		$root = array_shift( $hierarchy );

		return self::KEY_PREFIX . $root
			. self::SEGMENT_GLUE . implode( self::SEGMENT_VALUE_GLUE, $hierarchy )
			. self::SEGMENT_GLUE . implode( self::SEGMENT_VALUE_GLUE, array_map( 'intval', $indexes ) )
			. self::SEGMENT_GLUE . (int) $value_index
			. self::SEGMENT_GLUE . $property;
	}

	/**
	 * Build the value tree for one root field from raw meta rows.
	 *
	 * Mirrors Carbon Fields' cascading-storage → value-tree conversion: keepalive rows are skipped,
	 * later rows overwrite earlier ones, and every level is key-sorted.
	 *
	 * @param array  $rows Raw meta rows as `meta_key => raw string value`.
	 * @param string $root Root field name.
	 *
	 * @return array|null Value tree of the root field, an empty array when only a keepalive row exists, or null when nothing is stored.
	 */
	public static function value_tree( array $rows, $root ) {
		$keys = array();
		foreach ( array_keys( $rows ) as $key ) {
			if ( self::belongs_to( $key, $root ) ) {
				$keys[] = (string) $key;
			}
		}

		if ( empty( $keys ) ) {
			return null;
		}

		sort( $keys, SORT_STRING );

		$tree            = array();
		$found_keepalive = false;

		foreach ( $keys as $key ) {
			$parsed = self::parse( $key );

			if ( self::KEEPALIVE_PROPERTY === $parsed['property'] ) {
				$found_keepalive = true;
				continue;
			}

			$tree = self::insert( $tree, $parsed, $rows[ $key ] );
		}

		self::ksort_recursive( $tree );

		if ( empty( $tree ) ) {
			return $found_keepalive ? array() : null;
		}

		return isset( $tree[ $root ] ) ? $tree[ $root ] : $tree;
	}

	/**
	 * Place one parsed row into the tree.
	 *
	 * @param array $tree   Current tree.
	 * @param array $parsed Parsed key.
	 * @param mixed $value  Raw stored value.
	 *
	 * @return array Updated tree.
	 */
	private static function insert( array $tree, array $parsed, $value ) {
		$level = &$tree;
		$last  = count( $parsed['full_hierarchy'] ) - 1;

		foreach ( $parsed['full_hierarchy'] as $i => $field_name ) {
			$index = isset( $parsed['hierarchy_index'][ $i ] ) ? $parsed['hierarchy_index'][ $i ] : 0;

			if ( ! isset( $level[ $field_name ] ) || ! is_array( $level[ $field_name ] ) ) {
				$level[ $field_name ] = array();
			}
			$level = &$level[ $field_name ];

			$slot = $i < $last ? $index : $parsed['value_index'];
			if ( ! isset( $level[ $slot ] ) || ! is_array( $level[ $slot ] ) ) {
				$level[ $slot ] = array();
			}
			$level = &$level[ $slot ];

			if ( $i === $last ) {
				$level[ $parsed['property'] ] = $value;
			}
		}
		unset( $level );

		return $tree;
	}

	/**
	 * Recursively sort an array by key.
	 *
	 * @param mixed $data Array to sort (by reference).
	 *
	 * @return void
	 */
	private static function ksort_recursive( &$data ) {
		if ( ! is_array( $data ) ) {
			return;
		}
		ksort( $data );
		foreach ( array_keys( $data ) as $key ) {
			self::ksort_recursive( $data[ $key ] );
		}
	}
}
