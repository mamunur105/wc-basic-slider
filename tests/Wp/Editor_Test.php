<?php
/**
 * Slider editor server side: bootstrap data, layout coverage, result retrieval, escaping, Carbon Fields detach.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Admin\Slider_Editor;
use BSFW\Slider\Admin\Slider_Save_Handler;
use BSFW\Slider\Data\Slider_Repository;
use BSFW\Slider\Data\Slider_Schema;
use BSFW\Slider\Tests\Test_Case;

/**
 * Admin\Slider_Editor.
 */
class Editor_Test extends Test_Case {

	/**
	 * Field names in a layout list, children included, as `path => count`.
	 *
	 * @param array  $items  Layout items.
	 * @param string $prefix Path prefix.
	 * @param array  $names  Accumulator.
	 *
	 * @return array
	 */
	private function layout_names( array $items, $prefix = '', array $names = array() ) {
		foreach ( $items as $item ) {
			if ( ! isset( $item['name'] ) ) {
				continue;
			}
			$path           = $prefix . $item['name'];
			$names[ $path ] = isset( $names[ $path ] ) ? $names[ $path ] + 1 : 1;
			if ( isset( $item['children'] ) ) {
				$names = $this->layout_names( $item['children'], $path . '.', $names );
			}
		}

		return $names;
	}

	/**
	 * Schema field paths, children included.
	 *
	 * @param array  $fields Definitions.
	 * @param string $prefix Path prefix.
	 *
	 * @return array
	 */
	private function schema_names( array $fields, $prefix = '' ) {
		$names = array();
		foreach ( $fields as $name => $definition ) {
			$names[ $prefix . $name ] = 1;
			if ( isset( $definition['fields'] ) ) {
				$names = array_merge( $names, $this->schema_names( $definition['fields'], $prefix . $name . '.' ) );
			}
		}

		return $names;
	}

	/**
	 * Every schema field (20 roots and every repeater child) appears exactly once, in the 4 former tabs.
	 *
	 * @return void
	 */
	public function test_layout_covers_schema() {
		$id   = Fixtures::slider( array() );
		$data = ( new Slider_Editor() )->bootstrap( get_post( $id ) );
		$all  = array();
		foreach ( $data['tabs'] as $tab ) {
			$all = array_merge( $all, $tab['fields'] );
		}
		$names    = $this->layout_names( $all );
		$expected = $this->schema_names( Slider_Schema::fields() );
		ksort( $names );
		ksort( $expected );
		$this->assert_same( $expected, $names, 'each schema field exactly once' );
		$this->assert_same( 20, count( Slider_Schema::fields() ), '20 root fields' );
		$this->assert_same( array( 'settings', 'items', 'additional', 'responsive' ), wp_list_pluck( $data['tabs'], 'id' ), 'four tabs' );
		$this->assert_same( array_keys( Slider_Schema::fields() ), array_keys( $data['schema'] ), 'schema for every root field' );
		$this->assert_same( '^\d+(\.\d+)?(px|vh|vw|em|rem|%)$', $data['schema']['height_for_min_320']['pattern'], 'height pattern for hints' );
		$this->assert_same( '^\d+(\.\d+)?m?s$', $data['schema']['slider_item']['fields']['slider_title']['fields']['animation_delay']['pattern'], 'time pattern for hints' );
		$this->assert_same(
			array(
				array(
					'value' => '3',
					'label' => '3 Items',
				),
			),
			array_slice( $data['schema']['select_perview']['options'], 0, 1 ),
			'existing per-view labels'
		);
		$this->assert_same( 'Shop', $data['schema']['category_button_text']['default'], 'default kept' );
		$this->assert_same( 2, $data['version'], 'payload version 2' );
		$this->assert_same( 'bsfw_slider_payload', $data['payloadName'], 'payload field' );
	}

	/**
	 * Initial state is form_state(); image previews only for readable images; nothing for missing ones.
	 *
	 * @return void
	 */
	public function test_bootstrap_state_and_images() {
		$admin    = Fixtures::user( 'administrator' );
		$author   = Fixtures::user( 'author' );
		$readable = Fixtures::attachment();
		wp_set_current_user( $admin );
		$private = Fixtures::attachment( true, Fixtures::post( 'private', $admin ) );
		$id      = Fixtures::slider(
			array(
				'_category_slider|||0|value'               => '_',
				'_category_slider|select_category|0|0|value' => 'ghost-slug',
				'_category_slider|category_image|0|0|value' => (string) $readable,
				'_slider_item|||0|value'                   => '_',
				'_slider_item|main_slider_image|0|0|value' => '999999',
				'_slider_item|||1|value'                   => '_',
				'_slider_item|main_slider_image|1|0|value' => (string) $private,
			),
			$author
		);
		wp_set_current_user( $author );
		$data = ( new Slider_Editor() )->bootstrap( get_post( $id ) );
		$this->assert_same( ( new Slider_Repository() )->form_state( $id ), $data['state'], 'state is form_state()' );
		$this->assert_same( 'ghost-slug', $data['state']['fields']['category_slider'][0]['select_category'], 'unavailable slug kept' );
		$this->assert_same( 'ok', $data['images'][ (string) $readable ]['status'], 'readable image previewed' );
		$this->assert_true( '' !== $data['images'][ (string) $readable ]['url'], 'preview URL' );
		$this->assert_same( array( 'status' => 'missing' ), $data['images']['999999'], 'deleted image: status only' );
		$this->assert_same( array( 'status' => 'restricted' ), $data['images'][ (string) $private ], 'unreadable image: no data exposed' );
		$this->assert_same(
			array(
				'requested' => false,
				'record'    => null,
			),
			$data['result'],
			'no save result without request ID'
		);
		wp_set_current_user( 0 );
	}

	/**
	 * The result is pulled once, only for the matching user, post and well-formed request ID.
	 *
	 * @return void
	 */
	public function test_result_retrieval() {
		$editor = Fixtures::user( 'editor' );
		$other  = Fixtures::user( 'editor' );
		$id     = Fixtures::slider( array(), $editor );
		wp_set_current_user( $editor );
		$handler = new Slider_Save_Handler();
		$saved   = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_POST   = wp_slash(
			array(
				'post_ID'                          => (string) $id,
				'_wpnonce'                         => wp_create_nonce( 'update-post_' . $id ),
				Slider_Save_Handler::PAYLOAD_FIELD => wp_json_encode(
					array(
						'version'      => 2,
						'fields'       => array( 'select_perview' => '9' ),
						'fingerprints' => array(),
					)
				),
			)
		);
		$handler->save( $id );
		$_POST = $saved;
		$query = array();
		wp_parse_str( (string) wp_parse_url( $handler->redirect_location( 'https://example.test/wp-admin/post.php?post=' . $id, $id ), PHP_URL_QUERY ), $query );
		$rid = $query['bsfw_save'];

		$_GET['bsfw_save'] = 'not-a-uuid';
		$this->assert_same(
			array(
				'requested' => false,
				'record'    => null,
			),
			( new Slider_Editor() )->result( $id ),
			'malformed request ID ignored'
		);
		wp_set_current_user( $other );
		$_GET['bsfw_save'] = $rid;
		$this->assert_same( null, ( new Slider_Editor() )->result( $id )['record'], 'other user gets nothing' );
		wp_set_current_user( $editor );
		$editor_ui = new Slider_Editor();
		$first     = $editor_ui->result( $id );
		$this->assert_same( array( true, 'saved_with_errors', $rid ), array( $first['requested'], $first['record']['status'], $first['record']['request_id'] ), 'record for this request' );
		$this->assert_same( $first, $editor_ui->result( $id ), 'pulled once per page (memoized)' );
		$this->assert_same(
			array(
				'requested' => true,
				'record'    => null,
			),
			( new Slider_Editor() )->result( $id ),
			'read once: a reload gets an unknown result'
		);
		unset( $_GET['bsfw_save'] );
		wp_set_current_user( 0 );
	}

	/**
	 * Bootstrap JSON is inert: no markup breaks out of the script element; values decode unchanged.
	 *
	 * @return void
	 */
	public function test_render_escaping() {
		$admin = Fixtures::user( 'administrator' );
		$evil  = '</script><script>alert(1)</script><!-- & \' " <b>';
		$id    = Fixtures::slider( array( '_category_button_text' => $evil ), $admin );
		wp_set_current_user( $admin );
		ob_start();
		( new Slider_Editor() )->render( get_post( $id ) );
		$html = ob_get_clean();
		$this->assert_same( 1, substr_count( $html, '</script>' ), 'only the closing tag of the data element' );
		$this->assert_true( false === strpos( $html, '<script>alert' ) && false === strpos( $html, '<!--' ), 'no executable or comment markup' );
		$this->assert_true( false !== strpos( $html, '<script type="application/json" id="bsfw-slider-settings-data">' ), 'non-executable JSON element' );
		preg_match( '#<script type="application/json" id="bsfw-slider-settings-data">(.*)</script>#s', $html, $match );
		$data = json_decode( $match[1], true );
		$this->assert_same( $evil, $data['state']['fields']['category_button_text'], 'value decodes byte-for-byte' );
		wp_set_current_user( 0 );
	}

	/**
	 * Carbon Fields "Slider Settings" container is detached; other containers are untouched; the editor box is ours.
	 *
	 * @return void
	 */
	public function test_carbon_fields_detached() {
		$editor = new Slider_Editor();
		$ours   = new Container_Stub( 'carbon_fields_container_slider_settings' );
		$other  = new Container_Stub( 'carbon_fields_container_theme_options' );
		$this->assert_same( false, $editor->detach_carbon_container( true, $ours ), 'slider container never attaches' );
		$this->assert_same( true, $editor->detach_carbon_container( true, $other ), 'other containers unchanged' );
		$this->assert_same( false, $editor->detach_carbon_container( false, $other ), 'other containers unchanged (false)' );
		$this->assert_true( false !== has_filter( 'carbon_fields_container_is_valid_attach' ), 'filter registered by the plugin' );

		global $wp_meta_boxes;
		$saved = $wp_meta_boxes;
		require_once ABSPATH . 'wp-admin/includes/template.php';
		$editor->add_meta_box( 'post' );
		$this->assert_true( empty( $wp_meta_boxes['post']['normal']['high']['bsfw-slider-settings'] ), 'not on other post types' );
		$editor->add_meta_box( 'bs_slider' );
		$this->assert_true( ! empty( $wp_meta_boxes['bs_slider']['normal']['high']['bsfw-slider-settings'] ), 'meta box on sliders' );
		$wp_meta_boxes = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Remove fixtures.
	 *
	 * @return void
	 */
	protected function tear_down() {
		unset( $_GET['bsfw_save'] );
		wp_set_current_user( 0 );
		Fixtures::tear_down();
	}
}
