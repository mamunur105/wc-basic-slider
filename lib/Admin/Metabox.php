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

use BSFW\Slider\Data\Slider_Repository;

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

		$slider_type     = ( new Slider_Repository() )->get_compat( $post->ID, 'select_slider_type' );
		$shortcode_by_id = '';
		if ( 'main_slider' === $slider_type ) {
			$shortcode_by_id = '[bs_slider slider_id="' . $post->ID . '"]';
		}
		if ( 'category_slider' === $slider_type ) {
			$shortcode_by_id = '[woocategory_slider slider_id="' . $post->ID . '"]';
		}
		$shortcode = '<div class="tooltip"><span class="copy-button"  ><span class="tooltiptext" >Copy to clipboard</span><input class="copy_shortcode" type="text" value="' . esc_html( $shortcode_by_id ) . '" readonly></span></div>';
		echo wp_kses(
			$shortcode,
			array(
				'input' => array(
					'class'    => array(),
					'type'     => 'text',
					'value'    => array(),
					'disabled' => true,
					'readonly' => true,
				),
				'div'   => array(
					'class' => array(),
				),
				'span'  => array(
					'class' => array(),
				),

			)
		);
	}
}
