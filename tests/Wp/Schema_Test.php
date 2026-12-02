<?php
/**
 * Schema tests, including a drift guard against the Carbon Fields 3.6.9 container (golden fixture, and live while loaded).
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Data\Slider_Schema;
use BSFW\Slider\Tests\Test_Case;

/**
 * Slider_Schema definitions and option rules.
 */
class Schema_Test extends Test_Case {

	/**
	 * Fields of the former Carbon Fields container that hold no data (promotional `html` fields).
	 */
	const NON_DATA_FIELDS = array(
		'bs_slider_pro'          => 'html',
		'bs_slider_pro_category' => 'html',
	);

	/**
	 * Carbon Fields types and the schema type each maps to.
	 */
	const TYPES = array(
		'radio_image' => 'select',
		'select'      => 'select',
		'checkbox'    => 'checkbox',
		'text'        => 'text',
		'textarea'    => 'textarea',
		'image'       => 'image',
		'complex'     => 'complex',
	);

	/**
	 * Every field the Carbon Fields 3.6.9 container registered (golden fixture) is described with the same type,
	 * option keys, children and default; while Carbon Fields is loaded, the live registration too. Labels are
	 * kept in the fixture for reference only: the schema stores keys, the editor owns its labels.
	 *
	 * @return void
	 */
	public function test_matches_registered_carbon_fields() {
		try {
			$golden = Golden_Codec::load( 'schema' );
		} catch ( \RuntimeException $e ) {
			$this->assert_true( false, $e->getMessage() );
			return;
		}
		$this->assert_true( function_exists( 'WC' ), 'WooCommerce active (golden image size options include its sizes)' );
		$extra = isset( $golden['@container_extra_fields']['fields'] ) ? $golden['@container_extra_fields']['fields'] : null;
		unset( $golden['@container_extra_fields'] );
		$this->assert_same( self::NON_DATA_FIELDS, $extra, 'container fields outside the schema hold no data' );
		$names = array_keys( Slider_Schema::fields() );
		$keys  = array_keys( $golden );
		sort( $names, SORT_STRING );
		sort( $keys, SORT_STRING );
		$this->assert_same( $names, $keys, 'golden root fields' );
		foreach ( Slider_Schema::fields() as $name => $definition ) {
			$this->compare_golden( $name, $definition, isset( $golden[ $name ] ) ? $golden[ $name ] : array( 'registered' => false ) );
			if ( class_exists( '\Carbon_Fields\Helper\Helper' ) ) {
				$this->compare( $name, $definition, \Carbon_Fields\Helper\Helper::get_field( 'post_meta', '', $name ) );
			}
		}
	}

	/**
	 * Compare one schema definition with its golden Carbon Fields description (recursing into repeaters).
	 *
	 * @param string $path       Field path for labels.
	 * @param array  $definition Schema definition.
	 * @param array  $golden     Golden description.
	 *
	 * @return void
	 */
	private function compare_golden( $path, array $definition, array $golden ) {
		$this->assert_true( ! empty( $golden['registered'] ), $path . ' registered (golden)' );
		if ( empty( $golden['registered'] ) ) {
			return;
		}
		$this->assert_same( $definition['type'], isset( self::TYPES[ $golden['type'] ] ) ? self::TYPES[ $golden['type'] ] : $golden['type'], $path . ' type (golden)' );
		if ( Slider_Schema::TYPE_SELECT === $definition['type'] ) {
			$ours = Slider_Schema::options( $definition['options'] );
			if ( 'category' === $definition['options'] ) {
				$ours = array_intersect_key( $ours, array_flip( Golden_Codec::KEPT_CATEGORIES ) );
			}
			$this->assert_same( array_keys( Golden_Codec::decode( $golden['options'] ) ), array_keys( $ours ), $path . ' option keys (golden)' );
		}
		if ( Slider_Schema::TYPE_COMPLEX === $definition['type'] ) {
			$children = array();
			foreach ( $golden['children'] as $child ) {
				$children[ $child['name'] ] = $child;
			}
			$this->assert_same( array_keys( $definition['fields'] ), array_keys( $children ), $path . ' children (golden)' );
			foreach ( $definition['fields'] as $child_name => $child_definition ) {
				$this->compare_golden( $path . '.' . $child_name, $child_definition, isset( $children[ $child_name ] ) ? $children[ $child_name ] : array( 'registered' => false ) );
			}
			return;
		}
		$default = isset( $definition['default'] ) ? $definition['default'] : '';
		$this->assert_same( $default, (string) Golden_Codec::decode( $golden['default'] ), $path . ' default (golden)' );
	}

	/**
	 * Compare one schema definition with a Carbon Fields field (recursing into repeaters).
	 *
	 * @param string $path       Field path for labels.
	 * @param array  $definition Schema definition.
	 * @param object $field      Carbon Fields field.
	 *
	 * @return void
	 */
	private function compare( $path, array $definition, $field ) {
		$this->assert_true( null !== $field, $path . ' registered' );
		if ( null === $field ) {
			return;
		}
		$this->assert_same( $definition['type'], isset( self::TYPES[ $field->get_type() ] ) ? self::TYPES[ $field->get_type() ] : $field->get_type(), $path . ' type' );

		if ( Slider_Schema::TYPE_SELECT === $definition['type'] ) {
			$this->assert_same( array_keys( $field->get_options() ), array_keys( Slider_Schema::options( $definition['options'] ) ), $path . ' options' );
		}
		if ( Slider_Schema::TYPE_COMPLEX === $definition['type'] ) {
			$children = array();
			foreach ( $field->get_group_by_name( Slider_Schema::GROUP_NAME )->get_fields() as $child ) {
				$children[ $child->get_base_name() ] = $child;
			}
			$this->assert_same( array_keys( $definition['fields'] ), array_keys( $children ), $path . ' children' );
			foreach ( $definition['fields'] as $child_name => $child_definition ) {
				$this->compare( $path . '.' . $child_name, $child_definition, isset( $children[ $child_name ] ) ? $children[ $child_name ] : null );
			}
			return;
		}
		$default = isset( $definition['default'] ) ? $definition['default'] : '';
		$this->assert_same( $default, (string) $field->get_default_value(), $path . ' default' );
	}

	/**
	 * Category options and availability rule.
	 *
	 * @return void
	 */
	public function test_category_availability() {
		$options = Slider_Schema::category_options();
		$this->assert_same( '', array_keys( $options )[0], 'placeholder first' );
		$this->assert_true( Slider_Schema::is_available_category( Fixtures::CAT_AVAILABLE ), 'available' );
		$this->assert_true( ! Slider_Schema::is_available_category( Fixtures::CAT_EMPTY ), 'empty category unavailable' );
		$this->assert_true( ! Slider_Schema::is_available_category( 'ghost-slug' ), 'unknown slug unavailable' );
		$this->assert_true( ! Slider_Schema::is_available_category( '' ), 'empty string unavailable' );
		$this->assert_true( Slider_Schema::is_available_category( Fixtures::CAT_NUMERIC ), 'numeric slug available' );
		$this->assert_true( ! Slider_Schema::is_available_category( strtoupper( Fixtures::CAT_AVAILABLE ) ), 'case-sensitive' );
	}

	/**
	 * Option matching keeps PHP key types and compares as strings.
	 *
	 * @return void
	 */
	public function test_match_option() {
		$this->assert_same( 4, Slider_Schema::match_option( '4', Slider_Schema::options( 'perview' ) ), 'numeric key is int' );
		$this->assert_same( null, Slider_Schema::match_option( '04', Slider_Schema::options( 'perview' ) ), 'no loose match' );
		$this->assert_same( null, Slider_Schema::match_option( array( '4' ), Slider_Schema::options( 'perview' ) ), 'array rejected' );
		$this->assert_same( 'none', array_keys( Slider_Schema::options( 'animation' ) )[0], 'animation fallback' );
		$this->assert_same( null, Slider_Schema::field( 'missing' ), 'unknown field' );
		$this->assert_same( 20, count( Slider_Schema::fields() ), 'root field count' );
	}
}
