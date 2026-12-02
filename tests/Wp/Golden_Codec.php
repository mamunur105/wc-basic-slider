<?php
/**
 * Lossless JSON encoding and loading of the Carbon Fields golden fixtures.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

/**
 * Typed encoding (keeps int/string keys, lists vs maps, '' vs null vs false) plus attachment placeholders.
 */
class Golden_Codec {

	/**
	 * Fixture format version.
	 */
	const FORMAT = 1;

	/**
	 * Commit the fixtures were captured from.
	 */
	const COMMIT = '511fb44';

	/**
	 * Carbon Fields version the fixtures describe.
	 */
	const CARBON_FIELDS = '3.6.9';

	/**
	 * Image fields whose values are attachment IDs (replaced by placeholders in write fixtures).
	 */
	const IMAGE_FIELDS = array( 'category_image', 'main_slider_image' );

	/**
	 * Category slugs kept in captured option lists (everything else on the site is left out).
	 */
	const KEPT_CATEGORIES = array( '', Fixtures::CAT_AVAILABLE, Fixtures::CAT_EMPTY, Fixtures::CAT_NUMERIC );

	/**
	 * Fixture directory.
	 *
	 * @return string
	 */
	public static function dir() {
		return dirname( __DIR__ ) . '/fixtures/golden';
	}

	/**
	 * Encode a PHP value as a typed tree.
	 *
	 * @param mixed $value Value.
	 *
	 * @return array
	 *
	 * @throws \InvalidArgumentException For objects and resources.
	 */
	public static function encode( $value ) {
		if ( null === $value ) {
			return array( 't' => 'null' );
		}
		if ( is_bool( $value ) ) {
			return array(
				't' => 'bool',
				'v' => $value,
			);
		}
		if ( is_int( $value ) ) {
			return array(
				't' => 'int',
				'v' => $value,
			);
		}
		if ( is_float( $value ) ) {
			return array(
				't' => 'float',
				'v' => $value,
			);
		}
		if ( is_string( $value ) ) {
			return array(
				't' => 'str',
				'v' => $value,
			);
		}
		if ( ! is_array( $value ) ) {
			throw new \InvalidArgumentException( 'Unsupported type: ' . gettype( $value ) );
		}
		if ( array() === $value || array_keys( $value ) === range( 0, count( $value ) - 1 ) ) {
			return array(
				't' => 'list',
				'v' => array_map( array( self::class, 'encode' ), $value ),
			);
		}
		$pairs = array();
		foreach ( $value as $key => $item ) {
			$pairs[] = array( self::encode( $key ), self::encode( $item ) );
		}

		return array(
			't' => 'map',
			'v' => $pairs,
		);
	}

	/**
	 * Decode a typed tree.
	 *
	 * @param array $node Encoded node.
	 *
	 * @return mixed
	 *
	 * @throws \UnexpectedValueException For malformed nodes.
	 */
	public static function decode( array $node ) {
		$type = isset( $node['t'] ) ? $node['t'] : '';
		switch ( $type ) {
			case 'null':
				return null;
			case 'bool':
				return (bool) $node['v'];
			case 'int':
				return (int) $node['v'];
			case 'float':
				return (float) $node['v'];
			case 'str':
				return (string) $node['v'];
			case 'list':
				return array_map( array( self::class, 'decode' ), $node['v'] );
			case 'map':
				$out = array();
				foreach ( $node['v'] as $pair ) {
					$out[ self::decode( $pair[0] ) ] = self::decode( $pair[1] );
				}
				return $out;
		}
		throw new \UnexpectedValueException( 'Malformed golden node: ' . wp_json_encode( $node ) );
	}

	/**
	 * Replace attachment IDs in image fields of a field value (by key) with `@att:N` / `@att:N#int`.
	 *
	 * @param mixed $value Field value.
	 * @param array $ids   `attachment ID => N`.
	 *
	 * @return mixed
	 */
	public static function mask_value( $value, array $ids ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		foreach ( $value as $key => $item ) {
			if ( in_array( $key, self::IMAGE_FIELDS, true ) && ( is_int( $item ) || is_string( $item ) ) && isset( $ids[ (int) $item ] ) && (string) (int) $item === (string) $item ) {
				$value[ $key ] = '@att:' . $ids[ (int) $item ] . ( is_int( $item ) ? '#int' : '' );
			} else {
				$value[ $key ] = self::mask_value( $item, $ids );
			}
		}

		return $value;
	}

	/**
	 * Inverse of mask_value().
	 *
	 * @param mixed $value Masked value.
	 * @param array $ids   `N => attachment ID`.
	 *
	 * @return mixed
	 */
	public static function unmask_value( $value, array $ids ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		foreach ( $value as $key => $item ) {
			if ( in_array( $key, self::IMAGE_FIELDS, true ) && is_string( $item ) && preg_match( '/^@att:(\d+)(#int)?$/D', $item, $m ) && isset( $ids[ (int) $m[1] ] ) ) {
				$value[ $key ] = empty( $m[2] ) ? (string) $ids[ (int) $m[1] ] : (int) $ids[ (int) $m[1] ];
			} else {
				$value[ $key ] = self::unmask_value( $item, $ids );
			}
		}

		return $value;
	}

	/**
	 * Replace attachment IDs in image rows (`key => value`) with `@att:N`.
	 *
	 * @param array $rows `meta_key => value`.
	 * @param array $ids  `attachment ID => N`.
	 *
	 * @return array
	 */
	public static function mask_rows( array $rows, array $ids ) {
		foreach ( $rows as $key => $value ) {
			if ( self::is_image_key( $key ) && is_string( $value ) && '' !== $value && isset( $ids[ (int) $value ] ) && (string) (int) $value === $value ) {
				$rows[ $key ] = '@att:' . $ids[ (int) $value ];
			}
		}

		return $rows;
	}

	/**
	 * Inverse of mask_rows().
	 *
	 * @param array $rows `meta_key => value`.
	 * @param array $ids  `N => attachment ID`.
	 *
	 * @return array
	 */
	public static function unmask_rows( array $rows, array $ids ) {
		foreach ( $rows as $key => $value ) {
			if ( self::is_image_key( $key ) && is_string( $value ) && preg_match( '/^@att:(\d+)$/D', $value, $m ) && isset( $ids[ (int) $m[1] ] ) ) {
				$rows[ $key ] = (string) $ids[ (int) $m[1] ];
			}
		}

		return $rows;
	}

	/**
	 * Whether a storage key belongs to an image field.
	 *
	 * @param string $key Meta key.
	 *
	 * @return bool
	 */
	private static function is_image_key( $key ) {
		return (bool) preg_match( '/\|(?:[a-z_]+:)*(?:' . implode( '|', self::IMAGE_FIELDS ) . ')\|/', (string) $key );
	}

	/**
	 * Header every fixture file carries.
	 *
	 * @return array
	 */
	public static function header() {
		return array(
			'format'        => self::FORMAT,
			'commit'        => self::COMMIT,
			'carbon_fields' => self::CARBON_FIELDS,
		);
	}

	/**
	 * Load and validate a fixture file.
	 *
	 * @param string $name File name without extension (`reads`, `writes`, `schema`).
	 *
	 * @return array `cases` map.
	 *
	 * @throws \RuntimeException When the file is missing, unreadable or from another baseline.
	 */
	public static function load( $name ) {
		$file = self::dir() . '/' . $name . '.json';
		if ( ! is_readable( $file ) ) {
			throw new \RuntimeException( "Golden fixture missing: tests/fixtures/golden/{$name}.json" );
		}
		$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! is_array( $data ) || ! isset( $data['header'], $data['cases'] ) || ! is_array( $data['cases'] ) ) {
			throw new \RuntimeException( "Golden fixture unreadable: {$name}.json" );
		}
		foreach ( self::header() as $key => $expected ) {
			if ( ! isset( $data['header'][ $key ] ) || $data['header'][ $key ] !== $expected ) {
				throw new \RuntimeException( "Golden fixture {$name}.json: header {$key} is not " . wp_json_encode( $expected ) );
			}
		}

		return $data['cases'];
	}

	/**
	 * Serialize fixture data deterministically.
	 *
	 * @param array $environment Capture environment (versions only).
	 * @param array $cases       `id => case`.
	 *
	 * @return string
	 */
	public static function to_json( array $environment, array $cases ) {
		ksort( $cases, SORT_STRING );

		return wp_json_encode(
			array(
				'header' => array_merge( self::header(), array( 'environment' => $environment ) ),
				'cases'  => $cases,
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION
		) . "\n";
	}
}
