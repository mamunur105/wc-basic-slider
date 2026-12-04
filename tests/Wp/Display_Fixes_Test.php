<?php
/**
 * Classic edit screen for sliders, `full` image size default, and shortcodes that follow the saved slider type.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Admin\Custom_Post_Type;
use BSFW\Slider\Admin\Metabox;
use BSFW\Slider\Admin\Slider_Editor;
use BSFW\Slider\Admin\Slider_Save_Handler;
use BSFW\Slider\Data\Slider_Repository;
use BSFW\Slider\Data\Slider_Schema;
use BSFW\Slider\Tests\Test_Case;

/**
 * Regression tests for the three display and editor fixes of 3.0.0.
 */
class Display_Fixes_Test extends Test_Case {

	/**
	 * Image sizes passed to image_downsize() while a shortcode renders.
	 *
	 * @var array
	 */
	private $requested_sizes = array();

	/**
	 * `image_downsize` callback: record the requested size and let WordPress continue.
	 *
	 * @param bool|array   $downsize Short-circuit value.
	 * @param int          $id       Attachment ID.
	 * @param string|array $size     Requested size.
	 *
	 * @return bool|array Unchanged short-circuit value.
	 */
	public function record_size( $downsize, $id, $size ) {
		$this->requested_sizes[] = $size;

		return $downsize;
	}

	/**
	 * A published promotional slider with one slide showing an image.
	 *
	 * @param int   $image Attachment ID.
	 * @param array $meta  Extra meta rows.
	 *
	 * @return int
	 */
	private function main_slider( $image, array $meta = array() ) {
		$id = Fixtures::slider(
			array_merge(
				array(
					'_select_slider_type'                      => 'main_slider',
					'_slider_item|||0|value'                   => '_',
					'_slider_item|main_slider_image|0|0|value' => (string) $image,
					'_slider_item|slider_title|0|0|value'      => '_',
					'_slider_item|slider_title:main_slider_title|0:0|0|value' => 'Promo layer',
				),
				$meta
			)
		);
		wp_publish_post( $id );

		return $id;
	}

	/**
	 * A published category slider showing the available test category.
	 *
	 * @param array $meta Extra meta rows.
	 *
	 * @return int
	 */
	private function category_slider( array $meta = array() ) {
		$id = Fixtures::slider(
			array_merge(
				array(
					'_select_slider_type'                      => 'category_slider',
					'_category_button_text'                    => 'Browse',
					'_category_slider|||0|value'               => '_',
					'_category_slider|select_category|0|0|value' => Fixtures::CAT_AVAILABLE,
				),
				$meta
			)
		);
		wp_publish_post( $id );

		return $id;
	}

	/**
	 * Image sizes requested while rendering a shortcode.
	 *
	 * @param string $shortcode Shortcode.
	 *
	 * @return array
	 */
	private function sizes_for( $shortcode ) {
		$this->requested_sizes = array();
		add_filter( 'image_downsize', array( $this, 'record_size' ), 10, 3 );
		do_shortcode( $shortcode );
		remove_filter( 'image_downsize', array( $this, 'record_size' ), 10 );

		return array_values( array_unique( $this->requested_sizes ) );
	}

	/**
	 * Sliders use the classic edit screen; other post types keep the site's choice.
	 *
	 * @return void
	 */
	public function test_block_editor_disabled_for_sliders_only() {
		$post_type = new Custom_Post_Type();
		$this->assert_same( false, $post_type->disable_block_editor( true, 'bs_slider' ), 'sliders: classic editor' );
		$this->assert_same( true, $post_type->disable_block_editor( true, 'post' ), 'posts unchanged (block editor)' );
		$this->assert_same( false, $post_type->disable_block_editor( false, 'page' ), 'pages unchanged (classic)' );
		$this->assert_true( false !== has_filter( 'use_block_editor_for_post_type' ), 'filter registered by the plugin' );

		require_once ABSPATH . 'wp-admin/includes/post.php';
		$this->assert_same( false, use_block_editor_for_post_type( 'bs_slider' ), 'WordPress resolves sliders to the classic editor' );
		$this->assert_same( false, use_block_editor_for_post( get_post( Fixtures::slider( array() ) ) ), 'existing slider opens in the classic editor' );
	}

	/**
	 * The settings and shortcode meta boxes are still registered on sliders.
	 *
	 * @return void
	 */
	public function test_meta_boxes_available() {
		global $wp_meta_boxes;
		$saved = $wp_meta_boxes;
		require_once ABSPATH . 'wp-admin/includes/template.php';
		( new Slider_Editor() )->add_meta_box( 'bs_slider' );
		( new Metabox() )->shortcode_register_meta_box( 'bs_slider' );
		$this->assert_true( ! empty( $wp_meta_boxes['bs_slider']['normal']['high']['bsfw-slider-settings'] ), 'settings meta box' );
		$this->assert_true( ! empty( $wp_meta_boxes['bs_slider']['side']['low']['wc-basic-slider-metabox-shortcode'] ), 'shortcode side box' );
		$wp_meta_boxes = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Saves made the way the classic screen makes them (fresh form state after every reload) keep every slide.
	 *
	 * @return void
	 */
	public function test_repeated_saves_keep_slides() {
		$admin = Fixtures::user( 'administrator' );
		wp_set_current_user( $admin );
		$img1 = Fixtures::attachment();
		$img2 = Fixtures::attachment();
		$id   = Fixtures::slider( array(), $admin );
		$repo = new Slider_Repository();

		// First save: switch to promotional and add two slides.
		list( $fields, $fingerprints ) = Fixtures::fingerprinted(
			$id,
			array(
				'select_slider_type' => 'main_slider',
				'slider_item'        => array(
					array(
						'main_slider_image' => (string) $img1,
						'slider_title'      => array(),
					),
					array(
						'main_slider_image' => (string) $img2,
						'slider_title'      => array(),
					),
				),
			)
		);
		$result = $this->save( $id, $admin, $fields, $fingerprints );
		$this->assert_same( 'success', $result['status'], 'first save' );
		$this->assert_same( 'main_slider', $repo->get_compat( $id, 'select_slider_type' ), 'type saved' );
		$this->assert_same( array( (string) $img1, (string) $img2 ), array_column( $repo->get_compat( $id, 'slider_item' ), 'main_slider_image' ), 'slides saved' );

		// Second save after the reload: only another field changes, the slides are not resubmitted.
		$result = $this->save( $id, $admin, array( 'slider_arrow' => true ), $repo->form_state( $id )['fingerprints'] );
		$this->assert_same( 'success', $result['status'], 'second save' );
		$this->assert_same( 2, count( $repo->get_compat( $id, 'slider_item' ) ), 'slides kept by an unrelated save' );

		// Third save after another reload: append a slide to the reloaded list.
		$state   = $repo->form_state( $id );
		$rows    = $state['fields']['slider_item'];
		$rows[]  = array(
			'main_slider_image' => (string) $img1,
			'slider_title'      => array(),
		);
		$sources = array();
		foreach ( $rows as $row ) {
			$sources[] = isset( $row['_source'] ) ? array( '_source' => $row['_source'] ) : $row;
		}
		$result = $this->save( $id, $admin, array( 'slider_item' => $sources ), $state['fingerprints'] );
		$this->assert_same( 'success', $result['status'], 'third save' );
		$this->assert_same( array( (string) $img1, (string) $img2, (string) $img1 ), array_column( $repo->get_compat( $id, 'slider_item' ), 'main_slider_image' ), 'earlier slides kept, new slide added' );
		wp_set_current_user( 0 );
	}

	/**
	 * `full` is offered and is the default; explicit sizes and legacy reads are unchanged.
	 *
	 * @return void
	 */
	public function test_image_size_defaults_to_full() {
		$options = Slider_Schema::options( 'image_size' );
		$keys    = array_keys( $options );
		$first   = $keys[0];
		$this->assert_true( isset( $options['full'] ), 'full is offered' );
		$this->assert_same( 'full', end( $keys ), 'full is appended after the registered sizes' );
		// The list is captured at init priority 0 (Carbon Fields parity), before plugins such as WooCommerce
		// register their own sizes, so only the core sizes are checked here.
		foreach ( array( 'thumbnail', 'medium', 'large', '2048x2048' ) as $size ) {
			$this->assert_true( isset( $options[ $size ] ), $size . ' still offered' );
		}
		$this->assert_same( 'thumbnail', $first, 'first option (Carbon Fields read fallback) unchanged' );

		$repo  = new Slider_Repository();
		$cases = array(
			'missing'  => array( array(), 'full' ),
			'empty'    => array( array( '_select_image_size' => '' ), 'full' ),
			'invalid'  => array( array( '_select_image_size' => 'bogus-size' ), 'full' ),
			'medium'   => array( array( '_select_image_size' => 'medium' ), 'medium' ),
			'thumb'    => array( array( '_select_image_size' => 'thumbnail' ), 'thumbnail' ),
			'full'     => array( array( '_select_image_size' => 'full' ), 'full' ),
			'unticked' => array(
				array(
					'_use_default_image_size' => '',
					'_select_image_size'      => 'large',
				),
				'large',
			),
		);
		foreach ( $cases as $label => $case ) {
			$id = Fixtures::slider( $case[0] );
			$this->assert_same( $case[1], $repo->display_image_size( $id ), $label . ' displays' );
			$this->assert_same( $case[1], $repo->form_state( $id )['fields']['select_image_size'], $label . ' editor shows' );
		}
		$this->assert_same( $first, $repo->get_compat( Fixtures::slider( array() ), 'select_image_size' ), 'Carbon Fields compatible read unchanged' );
		$this->assert_same( 'full', $repo->get( Fixtures::slider( array( '_select_image_size' => 'full' ) ), 'select_image_size' ), 'stored full reads back' );
	}

	/**
	 * The frontend requests `full` by default and the selected size otherwise, for both slider types.
	 *
	 * @return void
	 */
	public function test_frontend_requests_resolved_size() {
		$image   = Fixtures::attachment();
		$default = $this->main_slider( $image );
		$medium  = $this->main_slider( $image, array( '_select_image_size' => 'medium' ) );
		$cat     = $this->category_slider( array( '_category_slider|category_image|0|0|value' => (string) $image ) );
		$cat_lg  = $this->category_slider(
			array(
				'_category_slider|category_image|0|0|value' => (string) $image,
				'_select_image_size'                        => 'large',
			)
		);

		$this->assert_same( array( 'full' ), $this->sizes_for( '[bs_slider slider_id="' . $default . '"]' ), 'promotional default' );
		$this->assert_same( array( 'medium' ), $this->sizes_for( '[bs_slider slider_id="' . $medium . '"]' ), 'promotional explicit size' );
		$this->assert_true( ! in_array( 'thumbnail', $this->sizes_for( '[woocategory_slider slider_id="' . $cat . '"]' ), true ), 'category default is not thumbnail' );
		$this->assert_same( array( 'full' ), array_values( array_unique( $this->sizes_for( '[woocategory_slider slider_id="' . $cat . '"]' ) ) ), 'category default' );
		$this->assert_same( array( 'large' ), $this->sizes_for( '[woocategory_slider slider_id="' . $cat_lg . '"]' ), 'category explicit size' );

		$html = do_shortcode( '[bs_slider slider_id="' . $default . '"]' );
		$src  = wp_get_attachment_image_src( $image, 'full' );
		$this->assert_true( false !== strpos( $html, 'background-image: url(' . $src[0] . ')' ), 'full image URL in the markup' );
	}

	/**
	 * Both shortcode names render the layout of the saved type.
	 *
	 * @return void
	 */
	public function test_shortcodes_follow_saved_type() {
		$main = $this->main_slider( Fixtures::attachment() );
		$cat  = $this->category_slider();

		$cases = array(
			'bs_slider + promotional'          => array( 'bs_slider', $main, 'main' ),
			'bs_slider + category'             => array( 'bs_slider', $cat, 'category' ),
			'woocategory_slider + category'    => array( 'woocategory_slider', $cat, 'category' ),
			'woocategory_slider + promotional' => array( 'woocategory_slider', $main, 'main' ),
		);
		foreach ( $cases as $label => $case ) {
			$html    = do_shortcode( '[' . $case[0] . ' slider_id="' . $case[1] . '"]' );
			$is_main = false !== strpos( $html, 'primary_slider' ) && false !== strpos( $html, 'Promo layer' );
			$is_cat  = false !== strpos( $html, 'category_slider_1' ) && false !== strpos( $html, 'Browse' );
			$this->assert_same( 1, substr_count( $html, 'class="primary_slider' ) + substr_count( $html, 'class="category_slider_1' ), $label . ' renders one slider' );
			$this->assert_same( 'main' === $case[2], $is_main, $label . ' promotional output' );
			$this->assert_same( 'category' === $case[2], $is_cat, $label . ' category output' );
		}

		// Changing the type later switches what an existing shortcode shows.
		update_post_meta( $cat, '_select_slider_type', 'main_slider' );
		$this->assert_true( false !== strpos( do_shortcode( '[woocategory_slider slider_id="' . $cat . '"]' ), 'primary_slider' ), 'type change followed without editing the shortcode' );

		// No stored type reads as a category slider, as in the editor.
		$untyped = Fixtures::slider( array( '_category_slider|||0|value' => '_', '_category_slider|select_category|0|0|value' => Fixtures::CAT_AVAILABLE ) );
		wp_publish_post( $untyped );
		$this->assert_true( false !== strpos( do_shortcode( '[bs_slider slider_id="' . $untyped . '"]' ), 'category_slider_1' ), 'missing type renders as category' );
	}

	/**
	 * Invalid, missing and non-slider IDs render nothing.
	 *
	 * @return void
	 */
	public function test_invalid_and_missing_sliders() {
		global $wpdb;
		$missing = (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" ) + 100000; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$post    = Fixtures::post( 'publish', 1 );
		$ids     = array(
			'no attribute' => '',
			'empty'        => ' slider_id=""',
			'zero'         => ' slider_id="0"',
			'text'         => ' slider_id="abc"',
			'negative'     => ' slider_id="-5"',
			'missing post' => ' slider_id="' . $missing . '"',
			'not a slider' => ' slider_id="' . $post . '"',
		);
		foreach ( array( 'bs_slider', 'woocategory_slider' ) as $tag ) {
			foreach ( $ids as $label => $attribute ) {
				$this->assert_same( '', do_shortcode( '[' . $tag . $attribute . ']' ), $tag . ' ' . $label );
			}
		}
		$trashed = $this->main_slider( Fixtures::attachment() );
		wp_trash_post( $trashed );
		$this->assert_same( '', trim( do_shortcode( '[bs_slider slider_id="' . $trashed . '"]' ) ), 'trashed slider renders nothing' );
	}

	/**
	 * Run the save handler with a payload carrying fingerprints.
	 *
	 * @param int   $id           Post ID.
	 * @param int   $user         User ID.
	 * @param array $fields       Payload fields.
	 * @param array $fingerprints Root fingerprints.
	 *
	 * @return array Handler result.
	 */
	private function save( $id, $user, array $fields, array $fingerprints ) {
		wp_set_current_user( $user );
		$request = wp_slash(
			array(
				'post_ID'                          => (string) $id,
				'_wpnonce'                         => wp_create_nonce( 'update-post_' . $id ),
				Slider_Save_Handler::PAYLOAD_FIELD => wp_json_encode(
					array(
						'version'      => Slider_Save_Handler::PAYLOAD_VERSION,
						'fields'       => $fields,
						'fingerprints' => $fingerprints,
					)
				),
			)
		);
		$result = ( new Slider_Save_Handler() )->handle( $id, $request );
		wp_cache_delete( $id, 'post_meta' );

		return $result;
	}

	/**
	 * Remove fixtures.
	 *
	 * @return void
	 */
	protected function tear_down() {
		remove_filter( 'image_downsize', array( $this, 'record_size' ), 10 );
		wp_set_current_user( 0 );
		Fixtures::tear_down();
	}
}
