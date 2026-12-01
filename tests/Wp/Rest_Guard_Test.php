<?php
/**
 * Carbon Fields attachment REST route: access matrix, other routes untouched, response unchanged.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Common\Carbon_Fields_Rest_Guard;
use BSFW\Slider\Tests\Test_Case;

/**
 * Dispatches real REST requests through rest_get_server().
 */
class Rest_Guard_Test extends Test_Case {

	/**
	 * Synthetic image attachment with metadata (no file is written).
	 *
	 * @param string $name      File base name.
	 * @param int    $parent_id Parent post ID.
	 * @param string $status    Attachment status.
	 * @param int    $author    Author.
	 *
	 * @return int
	 */
	private function image( $name, $parent_id = 0, $status = 'inherit', $author = 0 ) {
		$id = wp_insert_post(
			array(
				'post_type'      => 'attachment',
				'post_status'    => $status,
				'post_title'     => $name,
				'post_mime_type' => 'image/png',
				'post_parent'    => $parent_id,
				'post_author'    => $author,
			)
		);
		update_post_meta( $id, '_wp_attached_file', '2026/12/' . $name . '.png' );
		update_post_meta(
			$id,
			'_wp_attachment_metadata',
			array(
				'width'  => 10,
				'height' => 10,
				'file'   => '2026/12/' . $name . '.png',
				'sizes'  => array(),
			)
		);
		Fixtures::track( $id );

		return $id;
	}

	/**
	 * Dispatch `GET /carbon-fields/v1/attachment` as a user (the route reads `$_GET`, like a real request).
	 *
	 * @param int    $user  User ID (0 = anonymous).
	 * @param string $type  `id` or `url`.
	 * @param string $value ID or URL.
	 *
	 * @return array `[ status, data ]`.
	 */
	private function fetch( $user, $type, $value ) {
		wp_set_current_user( $user );
		$saved   = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$_GET    = array(
			'type'  => $type,
			'value' => $value,
		);
		$request = new \WP_REST_Request( 'GET', Carbon_Fields_Rest_Guard::ROUTE );
		$request->set_query_params( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- test request built from the values set above.
		$response = rest_get_server()->dispatch( $request );
		$_GET     = $saved;

		return array( $response->get_status(), $response->get_data() );
	}

	/**
	 * Allowed only for public attachments or attachments the user can read; one refusal for everything else.
	 *
	 * @return void
	 */
	public function test_access_matrix() {
		if ( ! class_exists( '\Carbon_Fields\Helper\Helper' ) ) {
			$this->assert_true( false, 'Carbon Fields not loaded' );
			return;
		}
		$admin       = Fixtures::user( 'administrator' );
		$editor      = Fixtures::user( 'editor' );
		$author      = Fixtures::user( 'author' );
		$subscriber  = Fixtures::user( 'subscriber' );
		$contributor = Fixtures::user( 'contributor' );
		wp_set_current_user( $admin );
		$cases   = array(
			'published parent' => $this->image( 'bsfwg-pub', Fixtures::post( 'publish', $admin ) ),
			'unattached'       => $this->image( 'bsfwg-un' ),
			'private status'   => $this->image( 'bsfwg-priv-att', 0, 'private', $admin ),
			'admin draft'      => $this->image( 'bsfwg-draft', Fixtures::post( 'draft', $admin ), 'inherit', $admin ),
			'admin private'    => $this->image( 'bsfwg-private', Fixtures::post( 'private', $admin ), 'inherit', $admin ),
			'author own draft' => $this->image( 'bsfwg-author-draft', Fixtures::post( 'draft', $author ), 'inherit', $author ),
			'non-attachment'   => (string) Fixtures::post( 'draft', $admin ),
			'published post'   => (string) Fixtures::post( 'publish', $admin ),
			'missing'          => '987654321',
			'zero'             => '0',
			'negative'         => '-1',
			'decimal'          => '1.5',
			'trailing garbage' => '12abc',
			'empty'            => '',
		);
		$ok      = 200;
		$users   = array(
			'anonymous'   => 0,
			'subscriber'  => $subscriber,
			'contributor' => $contributor,
			'author'      => $author,
			'editor'      => $editor,
			'admin'       => $admin,
		);
		$allowed = array(
			'published parent' => array_keys( $users ),
			'unattached'       => array_keys( $users ),
			'private status'   => array( 'editor', 'admin' ),
			'admin draft'      => array( 'editor', 'admin' ),
			'admin private'    => array( 'editor', 'admin' ),
			'author own draft' => array( 'author', 'editor', 'admin' ),
		);
		foreach ( $cases as $label => $id ) {
			foreach ( $users as $who => $user ) {
				list( $status, $data ) = $this->fetch( $user, 'id', (string) $id );
				$expected              = isset( $allowed[ $label ] ) && in_array( $who, $allowed[ $label ], true );
				if ( $expected ) {
					$this->assert_same( array( $ok, (int) $id ), array( $status, isset( $data['id'] ) ? $data['id'] : null ), "$label / $who allowed" );
				} else {
					$this->assert_same( array( 0 === $user ? 401 : 403, 'rest_forbidden' ), array( $status, isset( $data['code'] ) ? $data['code'] : '' ), "$label / $who refused" );
				}
			}
		}

		$base = wp_upload_dir()['baseurl'] . '/2026/12/';
		$this->assert_same( 200, $this->fetch( 0, 'url', $base . 'bsfwg-pub.png' )[0], 'url of public attachment: anonymous allowed' );
		$this->assert_same( 401, $this->fetch( 0, 'url', $base . 'bsfwg-draft.png' )[0], 'url of draft-parent attachment: anonymous refused' );
		$this->assert_same( 200, $this->fetch( $admin, 'url', $base . 'bsfwg-draft.png' )[0], 'url of draft-parent attachment: admin allowed' );
		global $post;
		$saved_post            = $post;
		$post                  = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- REST requests have no global post.
		list( $status, $data ) = $this->fetch( 0, 'url', 'https://example.test/x.png' );
		$this->assert_same(
			array(
				200,
				array(
					'id'        => 0,
					'thumb_url' => 'https://example.test/x.png',
					'file_type' => '',
					'file_name' => '',
				),
			),
			array( $status, $data ),
			'unresolved URL: only the URL itself is echoed'
		);
		$post = get_post( (int) $cases['non-attachment'] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- simulate a global post leaking into get_post( 0 ).
		$this->assert_same( 401, $this->fetch( 0, 'url', 'https://example.test/x.png' )[0], 'unresolved URL refused when get_post( 0 ) would return a post' );
		$post = $saved_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		wp_set_current_user( 0 );
	}

	/**
	 * Allowed responses are exactly what Carbon Fields returns; only the attachment route is changed.
	 *
	 * @return void
	 */
	public function test_scope_and_response() {
		$admin = Fixtures::user( 'administrator' );
		wp_set_current_user( $admin );
		$id = $this->image( 'bsfwg-body', Fixtures::post( 'publish', $admin ) );

		list( $status, $data ) = $this->fetch( 0, 'id', (string) $id );
		$this->assert_same( array( 200, \Carbon_Fields\Helper\Helper::get_attachment_metadata( (string) $id, 'id' ) ), array( $status, $data ), 'response body unchanged' );

		$routes   = rest_get_server()->get_routes();
		$callback = $routes[ Carbon_Fields_Rest_Guard::ROUTE ][0]['permission_callback'];
		$this->assert_true( is_array( $callback ) && $callback[0] instanceof Carbon_Fields_Rest_Guard && 'can_read' === $callback[1], 'attachment route guarded' );

		$detached = $this->detach_guards();
		$raw      = rest_get_server()->get_routes();
		$this->reattach( $detached );
		$compared = 0;
		foreach ( $raw as $route => $handlers ) {
			if ( Carbon_Fields_Rest_Guard::ROUTE === $route || ( 0 !== strpos( $route, '/carbon-fields/' ) && 0 !== strpos( $route, '/wp/v2/media' ) ) ) {
				continue;
			}
			++$compared;
			$this->assert_same( $this->permissions( $handlers ), $this->permissions( $routes[ $route ] ), $route . ' permission unchanged' );
		}
		$this->assert_true( $compared >= 9, 'other Carbon Fields and core media routes compared (' . $compared . ')' );
		$this->assert_true( 'Carbon_Fields\\REST_API\\Router' === get_class( $raw[ Carbon_Fields_Rest_Guard::ROUTE ][0]['permission_callback'][0] ), 'unguarded route is the Carbon Fields original' );

		$untouched = ( new Carbon_Fields_Rest_Guard() )->guard( array( '/other' => array( array( 'callback' => 'x' ) ) ) );
		$this->assert_same( array( '/other' => array( array( 'callback' => 'x' ) ) ), $untouched, 'other endpoints passed through' );
		$this->assert_same( 'not-an-array', ( new Carbon_Fields_Rest_Guard() )->guard( 'not-an-array' ), 'non-array passed through' );
		wp_set_current_user( 0 );
	}

	/**
	 * Permission callbacks of a route's handlers (null where none is set).
	 *
	 * @param array $handlers Handlers.
	 *
	 * @return array
	 */
	private function permissions( array $handlers ) {
		$callbacks = array();
		foreach ( $handlers as $handler ) {
			$callbacks[] = is_array( $handler ) && isset( $handler['permission_callback'] ) ? $handler['permission_callback'] : null;
		}

		return $callbacks;
	}

	/**
	 * Remove this plugin's guard callbacks from `rest_endpoints` (other filters stay).
	 *
	 * @return array Removed `[ callback, priority ]` pairs.
	 */
	private function detach_guards() {
		global $wp_filter;
		$removed = array();
		if ( isset( $wp_filter['rest_endpoints'] ) ) {
			foreach ( $wp_filter['rest_endpoints']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof Carbon_Fields_Rest_Guard ) {
						remove_filter( 'rest_endpoints', $callback['function'], $priority );
						$removed[] = array( $callback['function'], $priority );
					}
				}
			}
		}

		return $removed;
	}

	/**
	 * Re-add removed guard callbacks.
	 *
	 * @param array $removed From detach_guards().
	 *
	 * @return void
	 */
	private function reattach( array $removed ) {
		foreach ( $removed as $item ) {
			add_filter( 'rest_endpoints', $item[0], $item[1] );
		}
	}

	/**
	 * Remove fixtures.
	 *
	 * @return void
	 */
	protected function tear_down() {
		wp_set_current_user( 0 );
		Fixtures::tear_down();
	}
}
