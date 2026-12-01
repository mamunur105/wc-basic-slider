<?php
/**
 * Schema tests, including a drift guard against the registered Carbon Fields container.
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
	 * Every field the editor registers is described with the same type, options and default.
	 *
	 * @return void
	 */
	public function test_matches_registered_carbon_fields() {
		if ( ! class_exists( '\Carbon_Fields\Helper\Helper' ) ) {
			$this->assert_true( false, 'Carbon Fields not loaded' );
			return;
		}
		foreach ( Slider_Schema::fields() as $name => $definition ) {
			$field = \Carbon_Fields\Helper\Helper::get_field( 'post_meta', '', $name );
			$this->compare( $name, $definition, $field );
		}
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
		$types = array(
			'radio_image' => 'select',
			'select'      => 'select',
			'checkbox'    => 'checkbox',
			'text'        => 'text',
			'textarea'    => 'textarea',
			'image'       => 'image',
			'complex'     => 'complex',
		);
		$this->assert_same( $definition['type'], isset( $types[ $field->get_type() ] ) ? $types[ $field->get_type() ] : $field->get_type(), $path . ' type' );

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
