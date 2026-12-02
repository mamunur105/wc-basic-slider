<?php
/**
 * Elementor compatibility (Elementor itself is not required): slider assets in the editor preview.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Tests\Test_Case;

/**
 * The `elementor/preview/enqueue_scripts` hook loads the slider assets; normal pages are unchanged.
 */
class Elementor_Test extends Test_Case {

	/**
	 * Script and style handles a rendered slider needs.
	 */
	const SCRIPTS = array( 'swiper-slider-script', 'swiper-animation-script', 'activation-script' );
	const STYLES  = array( 'swiper-style', 'animate-style', 'bs-frontend-style' );

	/**
	 * Handles of ours currently queued.
	 *
	 * @return array `[ scripts, styles ]`.
	 */
	private function queued() {
		return array(
			array_values(
				array_filter(
					self::SCRIPTS,
					function ( $handle ) {
						return wp_script_is( $handle, 'enqueued' );
					}
				)
			),
			array_values(
				array_filter(
					self::STYLES,
					function ( $handle ) {
						return wp_style_is( $handle, 'enqueued' );
					}
				)
			),
		);
	}

	/**
	 * Without a shortcode and outside Elementor's preview nothing is enqueued; the preview hook enqueues everything,
	 * and the module script keeps its dependencies.
	 *
	 * @return void
	 */
	public function test_preview_enqueues_slider_assets() {
		// Earlier suites render shortcodes, which queue the assets: start from an empty queue.
		$this->tear_down();
		do_action( 'wp_enqueue_scripts' );
		$this->assert_same( array( array(), array() ), $this->queued(), 'normal page without slider: nothing queued' );
		$this->assert_true( false !== has_action( 'elementor/preview/enqueue_scripts' ), 'preview hook registered' );

		do_action( 'elementor/preview/enqueue_scripts' );
		$this->assert_same( array( self::SCRIPTS, self::STYLES ), $this->queued(), 'Elementor preview: all slider assets queued' );
		$this->assert_same( array( 'jquery', 'swiper-slider-script', 'swiper-animation-script' ), wp_scripts()->registered['activation-script']->deps, 'init script dependencies' );
		$this->assert_true( 1 === preg_match( '#/assets/build/js/frontend-[A-Za-z0-9_-]{8}\.js$#', wp_scripts()->registered['activation-script']->src ), 'built frontend script' );
	}

	/**
	 * Remove what the test queued.
	 *
	 * @return void
	 */
	protected function tear_down() {
		foreach ( self::SCRIPTS as $handle ) {
			wp_dequeue_script( $handle );
		}
		foreach ( self::STYLES as $handle ) {
			wp_dequeue_style( $handle );
		}
	}
}
