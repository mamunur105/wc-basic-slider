<?php
/**
 * Schema tests, including a drift guard against the Carbon Fields 3.6.9 container (golden fixture).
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
	 * Fields added after Carbon Fields was removed (not part of the golden container): per-screen items per view.
	 */
	const PLUGIN_FIELDS = array( 'perview_for_min_768', 'perview_for_min_450', 'perview_for_min_320' );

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
	 * option keys, children and default. Labels are kept in the fixture for reference only: the schema stores
	 * keys, the editor owns its labels.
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
		$this->assert_true( function_exists( 'WC' ), 'WooCommerce active (golden fixtures were captured with WooCommerce)' );
		$extra = isset( $golden['@container_extra_fields']['fields'] ) ? $golden['@container_extra_fields']['fields'] : null;
		unset( $golden['@container_extra_fields'] );
		$this->assert_same( self::NON_DATA_FIELDS, $extra, 'container fields outside the schema hold no data' );
		$legacy = array_diff_key( Slider_Schema::fields(), array_flip( self::PLUGIN_FIELDS ) );
		$names  = array_keys( $legacy );
		$keys   = array_keys( $golden );
		sort( $names, SORT_STRING );
		sort( $keys, SORT_STRING );
		$this->assert_same( $names, $keys, 'golden root fields' );
		foreach ( $legacy as $name => $definition ) {
			$this->compare_golden( $name, $definition, isset( $golden[ $name ] ) ? $golden[ $name ] : array( 'registered' => false ) );
		}
	}

	/**
	 * Per-screen items per view: optional selects ('' = automatic, then 1-6), stored as plain root fields.
	 *
	 * @return void
	 */
	public function test_responsive_per_view_fields() {
		foreach ( self::PLUGIN_FIELDS as $name ) {
			$definition = Slider_Schema::field( $name );
			$this->assert_same( Slider_Schema::TYPE_SELECT, isset( $definition['type'] ) ? $definition['type'] : null, $name . ' type' );
			$this->assert_same( array( '', 1, 2, 3, 4, 5, 6 ), array_keys( Slider_Schema::options( 'perview_responsive' ) ), $name . ' options' );
		}
		$this->assert_same( '', Slider_Schema::match_option( '', Slider_Schema::options( 'perview_responsive' ) ), 'automatic matches' );
		$this->assert_same( null, Slider_Schema::match_option( '7', Slider_Schema::options( 'perview_responsive' ) ), 'out of range rejected' );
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
			if ( 'image_size' === $definition['options'] ) {
				// `full` is offered by the plugin since 3.0.0, appended so the Carbon Fields read fallback is unchanged.
				$keys = array_keys( $ours );
				$this->assert_same( Slider_Schema::IMAGE_SIZE_FULL, end( $keys ), $path . ' full appended' );
				unset( $ours[ Slider_Schema::IMAGE_SIZE_FULL ] );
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
		$this->assert_same( 23, count( Slider_Schema::fields() ), 'root field count (20 legacy + 3 per-screen items per view)' );
	}
}
