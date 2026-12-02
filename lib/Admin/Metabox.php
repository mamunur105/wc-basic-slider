<?php
/**
 * Metabox functionality of the plugin.
 *
 * @link       https://wordpress.org/plugins/wc-basic-slider/
 * @since      1.0.0
 *
 * @package    bsfw_Plugin
 * @subpackage bsfw_Plugin/admin
 */

namespace BSFW\Slider\Admin;

/**
 * Shortcode side box on the slider edit screen (slider settings are edited by Slider_Editor).
 */
class Metabox {
	/**
	 * Register Custom Meta Box
	 *
	 * @param mixed $post_type current post type name.
	 * @return void
	 */
	public function shortcode_register_meta_box( $post_type ) {
		$types = array( BSFW_POST_TYPE );
		if ( in_array( $post_type, $types, true ) ) {
			add_meta_box(
				'wc-basic-slider-metabox-shortcode',
				esc_html__( 'Shortcode', 'wc-basic-slider' ),
				array( $this, 'shortcode_meta_box_callback' ),
				$types,
				'side',
				'low'
			);
		}

	}

	/**
	 * Add shortcode field
	 *
	 * @param object $post Post Object.
	 * @return void
	 */
	public function shortcode_meta_box_callback( $post ) {
		Shortcode_Field::render( $post->ID, 'box' );
	}
}
