<?php
/**
 * Save handler security tests: rejected requests must not change any meta.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Admin\Slider_Save_Handler;
use BSFW\Slider\Tests\Test_Case;

/**
 * Slider_Save_Handler::handle() with crafted requests.
 */
class Save_Handler_Test extends Test_Case {

	/**
	 * A slider owned by the administrator (user 1).
	 *
	 * @return int
	 */
	private function slider() {
		$id = Fixtures::slider(
			array(
				'_select_perview'       => '5',
				'_category_button_text' => 'Keep',
			)
		);
		wp_update_post(
			array(
				'ID'          => $id,
				'post_author' => 1,
			)
		);

		return $id;
	}

	/**
	 * A slashed request like `$_POST`, authenticated as $user with a valid core post nonce.
	 *
	 * @param int   $id     Post ID.
	 * @param int   $user   User ID.
	 * @param array $fields Payload fields.
	 * @param array $extra  Overrides.
	 *
	 * @return array
	 */
	private function request( $id, $user, array $fields, array $extra = array() ) {
		wp_set_current_user( $user );
		$request = array(
			'post_ID'                          => (string) $id,
			'_wpnonce'                         => wp_create_nonce( 'update-post_' . $id ),
			Slider_Save_Handler::PAYLOAD_FIELD => wp_json_encode(
				array(
					'version' => Slider_Save_Handler::PAYLOAD_VERSION,
					'fields'  => $fields,
				)
			),
		);

		return wp_slash( array_merge( $request, $extra ) );
	}

	/**
	 * Assert a request is rejected with a code and leaves the meta unchanged.
	 *
	 * @param int    $id      Post ID the handler is called for.
	 * @param int    $meta_id Post whose meta must stay unchanged.
	 * @param array  $request Request.
	 * @param string $code    Expected code.
	 * @param string $label   Label.
	 *
	 * @return void
	 */
	private function assert_rejected( $id, $meta_id, array $request, $code, $label ) {
		$before = Fixtures::meta( $meta_id );
		$result = ( new Slider_Save_Handler() )->handle( $id, $request );
		$this->assert_same( 'rejected', $result['status'], $label . ' status' );
		$this->assert_same( $code, isset( $result['errors'][0]['code'] ) ? $result['errors'][0]['code'] : '', $label . ' code' );
		$this->assert_same( $before, Fixtures::meta( $meta_id ), $label . ' meta unchanged' );
	}

	/**
	 * Authorized editors save; everything else is rejected without writes.
	 *
	 * @return void
	 */
	public function test_authorization_and_validation() {
		$editor     = Fixtures::user( 'editor' );
		$author     = Fixtures::user( 'author' );
		$subscriber = Fixtures::user( 'subscriber' );
		$id         = $this->slider();
		$change     = array( 'select_perview' => '6' );

		$this->assert_rejected( $id, $id, $this->request( $id, $author, $change ), 'forbidden', 'author on admin slider' );
		$this->assert_rejected( $id, $id, $this->request( $id, $subscriber, $change ), 'forbidden', 'subscriber' );
		$this->assert_rejected( $id, $id, $this->request( $id, $editor, $change, array( '_wpnonce' => '' ) ), 'invalid_nonce', 'missing nonce' );
		$this->assert_rejected( $id, $id, $this->request( $id, $editor, $change, array( '_wpnonce' => 'abc123' ) ), 'invalid_nonce', 'invalid nonce' );
		$other = $this->slider();
		$this->assert_rejected( $id, $id, $this->request( $id, $editor, $change, array( '_wpnonce' => wp_create_nonce( 'update-post_' . $other ) ) ), 'invalid_nonce', 'nonce of another post' );
		$this->assert_rejected( $id, $id, $this->request( $id, $editor, $change, array( 'post_ID' => (string) $other ) ), 'post_id_mismatch', 'mismatched post_ID' );
		$this->assert_rejected( $id, $id, $this->request( $id, $editor, $change, array( 'carbon_fields_compact_input' => array( 'x' => 'y' ) ) ), 'carbon_fields_conflict', 'Carbon Fields input in same request' );
		$this->assert_rejected( $id, $id, $this->request( $id, $editor, $change, array( Slider_Save_Handler::PAYLOAD_FIELD => '{not json' ) ), 'malformed_payload', 'malformed JSON' );
		$this->assert_rejected( $id, $id, $this->request( $id, $editor, $change, array( Slider_Save_Handler::PAYLOAD_FIELD => wp_json_encode( array( 'fields' => $change ) ) ) ), 'malformed_payload', 'missing version' );
		$this->assert_rejected(
			$id,
			$id,
			$this->request(
				$id,
				$editor,
				$change,
				array(
					Slider_Save_Handler::PAYLOAD_FIELD => wp_json_encode(
						array(
							'version' => 1,
							'fields'  => $change,
						)
					),
				)
			),
			'unsupported_version',
			'previous version 1'
		);
		$this->assert_rejected( $id, $id, $this->request( $id, $editor, $change, array( Slider_Save_Handler::PAYLOAD_FIELD => array( 'version' => 1 ) ) ), 'malformed_payload', 'payload not a string' );

		$page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => 'BSFW test page',
			)
		);
		$this->assert_rejected( $page, $page, $this->request( $page, $editor, $change ), 'invalid_post_type', 'wrong post type' );
		wp_delete_post( $page, true );
		$this->assert_rejected( 0, $id, $this->request( 0, $editor, $change ), 'invalid_post', 'post ID 0' );
		$this->assert_rejected( 999999999, $id, $this->request( 999999999, $editor, $change ), 'invalid_post', 'nonexistent post' );

		$revision = wp_insert_post(
			array(
				'post_type'   => 'revision',
				'post_status' => 'inherit',
				'post_parent' => $id,
				'post_name'   => $id . '-revision-v1',
				'post_title'  => 'rev',
			)
		);
		$this->assert_rejected( $revision, $id, $this->request( $revision, $editor, $change ), 'revision', 'revision' );
		$autosave = wp_insert_post(
			array(
				'post_type'   => 'revision',
				'post_status' => 'inherit',
				'post_parent' => $id,
				'post_name'   => $id . '-autosave-v1',
				'post_title'  => 'auto',
			)
		);
		$this->assert_rejected( $autosave, $id, $this->request( $autosave, $editor, $change ), 'autosave', 'autosave post' );
		wp_delete_post( $revision, true );
		wp_delete_post( $autosave, true );

		$before = Fixtures::meta( $id );
		$result = ( new Slider_Save_Handler() )->handle( $id, wp_slash( array( 'post_ID' => (string) $id ) ) );
		$this->assert_same( 'skipped', $result['status'], 'no payload: not ours' );
		$this->assert_same( $before, Fixtures::meta( $id ), 'no payload: unchanged' );

		$result = ( new Slider_Save_Handler() )->handle(
			$id,
			$this->request(
				$id,
				$editor,
				array(
					'select_perview'    => '6',
					'evil_meta'         => 'x',
					'_wp_page_template' => 'x',
				)
			)
		);
		$this->assert_same( 'saved_with_errors', $result['status'], 'editor saves, unknown fields reported' );
		$this->assert_same( array( 'evil_meta', '_wp_page_template' ), array( $result['errors'][0]['field'], $result['errors'][1]['field'] ), 'unknown fields reported' );
		$meta = Fixtures::meta( $id );
		$this->assert_same( '6', $meta['_select_perview'], 'value saved' );
		$this->assert_true( ! isset( $meta['evil_meta'] ) && ! isset( $meta['_wp_page_template'] ), 'unknown keys not written' );

		$own = Fixtures::slider( array() );
		wp_update_post(
			array(
				'ID'          => $own,
				'post_author' => $author,
			)
		);
		$result = ( new Slider_Save_Handler() )->handle( $own, $this->request( $own, $author, array( 'slider_arrow' => true ) ) );
		$this->assert_same( 'success', $result['status'], 'author saves own slider' );
		$this->assert_same( 'yes', Fixtures::meta( $own )['_slider_arrow'], 'author value saved' );
		wp_set_current_user( 0 );
	}

	/**
	 * The DOING_AUTOSAVE guard (constant cannot be undefined later in the run, so the guard method is overridden).
	 *
	 * @return void
	 */
	public function test_autosave_request_guard() {
		$editor = Fixtures::user( 'editor' );
		$id     = $this->slider();
		$this->assert_rejected_with( new Autosave_Save_Handler(), $id, $this->request( $id, $editor, array( 'select_perview' => '6' ) ) );
		wp_set_current_user( 0 );
	}

	/**
	 * Assert an autosave-guarded handler rejects without writing.
	 *
	 * @param Slider_Save_Handler $handler Handler.
	 * @param int                 $id      Post ID.
	 * @param array               $request Request.
	 *
	 * @return void
	 */
	private function assert_rejected_with( $handler, $id, array $request ) {
		$before = Fixtures::meta( $id );
		$result = $handler->handle( $id, $request );
		$this->assert_same( 'autosave', $result['errors'][0]['code'], 'autosave code' );
		$this->assert_same( $before, Fixtures::meta( $id ), 'autosave meta unchanged' );
	}

	/**
	 * Remove fixtures.
	 *
	 * @return void
	 */
	protected function tear_down() {
		Fixtures::tear_down();
	}
}
