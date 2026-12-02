<?php
/**
 * Copyable shortcode field shown on the slider screens.
 *
 * @package    bsfw_Plugin
 * @subpackage bsfw_Plugin/admin
 */

namespace BSFW\Slider\Admin;

use BSFW\Slider\Data\Slider_Repository;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Builds the shortcode of a slider and renders it with a copy button (list column, side box, below the title).
 */
class Shortcode_Field {

	/**
	 * Shortcode of a slider for its stored type (category slider when no type is stored).
	 *
	 * @param int $post_id Slider post ID.
	 *
	 * @return string
	 */
	public static function shortcode( $post_id ) {
		$type = ( new Slider_Repository() )->get_compat( $post_id, 'select_slider_type' );
		$tag  = 'main_slider' === $type ? 'bs_slider' : 'woocategory_slider';

		return '[' . $tag . ' slider_id="' . (int) $post_id . '"]';
	}

	/**
	 * Print the shortcode with a copy button.
	 *
	 * @param int    $post_id  Slider post ID.
	 * @param string $modifier Layout variant: `box` (side box), `title` (below the title) or `column` (list table).
	 *
	 * @return void
	 */
	public static function render( $post_id, $modifier = 'box' ) {
		$shortcode = self::shortcode( $post_id );
		printf(
			'<div class="bsfw-shortcode bsfw-shortcode--%1$s"><code class="bsfw-shortcode__code">%2$s</code><button type="button" class="bsfw-shortcode__copy" data-shortcode="%3$s" data-copied="%4$s" data-failed="%6$s"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span class="bsfw-shortcode__label">%5$s</span></button><span class="screen-reader-text" role="status" aria-live="polite"></span></div>',
			esc_attr( $modifier ),
			esc_html( $shortcode ),
			esc_attr( $shortcode ),
			esc_attr__( 'Copied', 'wc-basic-slider' ),
			esc_html__( 'Copy', 'wc-basic-slider' ),
			esc_attr__( 'Copy failed: select the shortcode and copy it manually', 'wc-basic-slider' )
		);
	}

	/**
	 * `edit_form_after_title` callback: the shortcode below the title of a slider.
	 *
	 * @param \WP_Post $post Post being edited.
	 *
	 * @return void
	 */
	public function after_title( $post ) {
		if ( ! $post instanceof \WP_Post || BSFW_POST_TYPE !== $post->post_type ) {
			return;
		}
		echo '<div class="bsfw-shortcode-title"><span class="bsfw-shortcode-title__label">' . esc_html__( 'Shortcode', 'wc-basic-slider' ) . '</span>';
		self::render( $post->ID, 'title' );
		echo '</div>';
	}
}
