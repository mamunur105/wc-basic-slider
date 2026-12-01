<?php
/**
 * Repository read tests with expectations fixed from the Phase 0/1 runtime evidence.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Data\Slider_Repository;
use BSFW\Slider\Tests\Test_Case;

/**
 * Slider_Repository::get_compat() / get() against hard-coded expectations (independent of Carbon Fields).
 */
class Repository_Test extends Test_Case {

	/**
	 * Expected get_compat() value per read case.
	 *
	 * @return array
	 */
	private function expected() {
		$a     = Fixtures::CAT_AVAILABLE;
		$first = get_intermediate_image_sizes()[0];
		$row   = array(
			'_type'           => '_',
			'select_category' => '',
			'category_image'  => '',
		);
		$layer = array(
			'_type'                   => '_',
			'main_slider_title'       => '',
			'animation_duration'      => '',
			'animation_delay'         => '',
			'select_slider_animation' => 'none',
		);

		$row_a       = array_replace( $row, array( 'select_category' => $a ) );
		$row_a12     = array_replace( $row_a, array( 'category_image' => '12' ) );
		$row_num     = array_replace( $row, array( 'select_category' => (int) Fixtures::CAT_NUMERIC ) );
		$row_img11   = array_replace( $row, array( 'category_image' => '11' ) );
		$slide_empty = array(
			'_type'             => '_',
			'main_slider_image' => '12',
			'slider_title'      => array(),
		);
		$slide_title = array_replace( $slide_empty, array( 'slider_title' => array( 0 => array_replace( $layer, array( 'main_slider_title' => 'T' ) ) ) ) );
		$slide_gap   = array(
			'_type'             => '_',
			'main_slider_image' => '',
			'slider_title'      => array( 0 => $layer ),
		);
		$layer_s0l0  = array(
			'_type'                   => '_',
			'main_slider_title'       => 'S0L0',
			'animation_duration'      => '',
			'animation_delay'         => '',
			'select_slider_animation' => 'fadeIn',
		);
		$layer_s0l1  = array_replace( $layer, array( 'main_slider_title' => 'S0L1 "q" <b>x</b>' ) );
		$layer_s1l0  = array(
			'_type'                   => '_',
			'main_slider_title'       => "S1L0\nline2",
			'animation_duration'      => '0.5s',
			'animation_delay'         => '0.2s',
			'select_slider_animation' => 'none',
		);

		return array(
			'checkbox missing'                    => false,
			"checkbox 'yes'"                      => true,
			"checkbox ''"                         => false,
			"checkbox '1'"                        => false,
			'perview missing'                     => 3,
			"perview '6'"                         => 6,
			"perview invalid '9'"                 => 3,
			'image size missing'                  => $first,
			"image size 'medium'"                 => 'medium',
			'image size invalid'                  => $first,
			'type missing'                        => 'category_slider',
			"type invalid 'x'"                    => 'category_slider',
			"type 'main_slider'"                  => 'main_slider',
			'layout missing'                      => 'slider',
			'position missing'                    => 'below-content',
			'button text missing (default Shop)'  => 'Shop',
			"button text stored ''"               => '',
			'button text serialized-looking'      => serialize( 'b:1;' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- raw DB value, as Carbon Fields returns it.
			'button text duplicate rows'          => 'second',
			'height missing'                      => '',
			"height '450px'"                      => '450px',
			'legacy image_width'                  => '300',
			'legacy use_default_image_size'       => true,
			'repeater missing'                    => array(),
			'repeater empty marker'               => array(),
			'repeater row, image missing'         => array( 0 => $row_a ),
			'repeater row, image string'          => array( 0 => $row_a12 ),
			'repeater three rows ordered'         => array(
				0 => $row_a,
				1 => $row_num,
				2 => $row,
			),
			'repeater rows without marker'        => array( 0 => $row_a ),
			'repeater gap 0,2'                    => array( 0 => $row_a ),
			'repeater gap 1,2 (no 0)'             => array( 1 => $row_a ),
			'repeater foreign marker'             => array(),
			'repeater orphan legacy child'        => array( 0 => $row ),
			'category unavailable (empty)'        => array( 0 => $row_img11 ),
			'category unavailable (unknown slug)' => array( 0 => $row ),
			'category numeric slug'               => array( 0 => $row_num ),
			'uppercase simple key only'           => 3,
			'uppercase text key only'             => 'Shop',
			'uppercase simple + real key'         => 5,
			'uppercase repeater keys only'        => array(),
			'lookalike _ wildcard key only'       => array(),
			'lookalike % key only'                => array(),
			'lookalike longer name only'          => array(),
			'slide without layers, no marker'     => array( 0 => $slide_empty ),
			'slide with empty layer marker'       => array( 0 => $slide_empty ),
			'layer with only title'               => array( 0 => $slide_title ),
			'nested two slides, layers 2/1'       => array(
				0 => array(
					'_type'             => '_',
					'main_slider_image' => '12',
					'slider_title'      => array(
						0 => $layer_s0l0,
						1 => $layer_s0l1,
					),
				),
				1 => array(
					'_type'             => '_',
					'main_slider_image' => '13',
					'slider_title'      => array( 0 => $layer_s1l0 ),
				),
			),
			'nested layer gap'                    => array( 0 => $slide_gap ),
			'repeater _type child (corrupt)'      => array(),
		);
	}

	/**
	 * Every read case returns the expected Carbon Fields-compatible value, without PHP warnings.
	 *
	 * @return void
	 */
	public function test_compat_reads() {
		$repo     = new Slider_Repository();
		$expected = $this->expected();
		foreach ( Fixtures::read_cases() as $label => $case ) {
			if ( ! array_key_exists( $label, $expected ) ) {
				continue;
			}
			$id       = Fixtures::slider( $case[1] );
			$warnings = array();
			set_error_handler( array( new Warning_Collector( $warnings ), 'collect' ), E_WARNING | E_NOTICE | E_USER_WARNING | E_USER_NOTICE ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
			$actual = $repo->get_compat( $id, $case[0] );
			restore_error_handler();
			$this->assert_same( $expected[ $label ], $actual, $label );
			$this->assert_same( array(), $warnings, $label . ' no warnings' );
		}
	}

	/**
	 * Preserving view: get() keeps unavailable category slugs; everything else equals get_compat().
	 *
	 * @return void
	 */
	public function test_preserving_reads() {
		$repo = new Slider_Repository();
		$keep = array(
			'category unavailable (empty)'        => Fixtures::CAT_EMPTY,
			'category unavailable (unknown slug)' => 'ghost-slug',
		);
		foreach ( Fixtures::read_cases() as $label => $case ) {
			$id     = Fixtures::slider( $case[1] );
			$compat = $repo->get_compat( $id, $case[0] );
			if ( isset( $keep[ $label ] ) ) {
				$compat[0]['select_category'] = $keep[ $label ];
			}
			$this->assert_same( $compat, $repo->get( $id, $case[0] ), $label );
		}
	}

	/**
	 * Unknown fields and posts return null / defaults safely.
	 *
	 * @return void
	 */
	public function test_unknown_inputs() {
		$repo = new Slider_Repository();
		$this->assert_same( null, $repo->get_compat( 1, 'not_a_field' ), 'unknown field' );
		$this->assert_same( 'Shop', $repo->get_compat( 0, 'category_button_text' ), 'post 0' );
		$this->assert_same( array(), $repo->get_compat( 999999999, 'slider_item' ), 'missing post' );
	}

	/**
	 * Clean up fixtures after each test.
	 *
	 * @return void
	 */
	protected function tear_down() {
		Fixtures::tear_down();
	}
}
