<?php
/**
 * Security tests for the WooCommerce activation AJAX endpoint and its admin footer script.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Admin\Dependencies;
use BSFW\Slider\Common\Helpers;
use BSFW\Slider\Tests\Test_Case;

/**
 * Dependencies::handle_activation_request() with crafted requests; Dependencies::notice() output per role.
 */
class Dependencies_Test extends Test_Case {

	/**
	 * `$_REQUEST` before a test replaced it.
	 *
	 * @var array|null
	 */
	private $saved_request = null;

	/**
	 * Run the handler as $user with $request as `$_REQUEST` (slashed like a real request).
	 *
	 * @param int   $user    User ID.
	 * @param array $request Request fields.
	 *
	 * @return true|\WP_Error
	 */
	private function call( $user, array $request ) {
		wp_set_current_user( $user );
		if ( null === $this->saved_request ) {
			$this->saved_request = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		$_REQUEST = wp_slash( $request );

		return Dependencies::handle_activation_request();
	}

	/**
	 * A request for $file with a nonce created for $user.
	 *
	 * @param int    $user User ID.
	 * @param string $file Plugin file.
	 *
	 * @return array
	 */
	private function request( $user, $file ) {
		wp_set_current_user( $user );

		return array(
			'action'            => 'bsfw_plugin_activation',
			'activation_file'   => $file,
			Helpers::$nonceId   => wp_create_nonce( Helpers::$nonceId ),
		);
	}

	/**
	 * Assert a result is a WP_Error with $code.
	 *
	 * @param string $code   Expected error code.
	 * @param mixed  $result Handler result.
	 * @param string $label  Label.
	 *
	 * @return void
	 */
	private function assert_error( $code, $result, $label ) {
		$this->assert_same( $code, is_wp_error( $result ) ? $result->get_error_code() : $result, $label );
	}

	/**
	 * Missing, invalid and other-user nonces are rejected before anything else.
	 *
	 * @return void
	 */
	public function test_nonce_required() {
		$admin   = Fixtures::user( 'administrator' );
		$other   = Fixtures::user( 'administrator' );
		$before  = get_option( 'active_plugins' );
		$request = $this->request( $admin, Dependencies::WOOCOMMERCE_FILE );
		unset( $request[ Helpers::$nonceId ] );
		$this->assert_error( 'invalid_nonce', $this->call( $admin, $request ), 'missing nonce' );
		$request[ Helpers::$nonceId ] = 'not-a-nonce';
		$this->assert_error( 'invalid_nonce', $this->call( $admin, $request ), 'invalid nonce' );
		$this->assert_error( 'invalid_nonce', $this->call( $other, $this->request( $admin, Dependencies::WOOCOMMERCE_FILE ) ), 'nonce of another user' );
		$request                      = $this->request( $admin, Dependencies::WOOCOMMERCE_FILE );
		$request[ Helpers::$nonceId ] = wp_create_nonce( 'ajax-nonce' );
		$this->assert_error( 'invalid_nonce', $this->call( $admin, $request ), 'nonce for another action' );
		$this->assert_same( $before, get_option( 'active_plugins' ), 'active plugins unchanged' );
	}

	/**
	 * Users without `activate_plugins` are rejected even with their own valid nonce.
	 *
	 * @return void
	 */
	public function test_capability_required() {
		$before = get_option( 'active_plugins' );
		foreach ( array( 'editor', 'author', 'shop_manager', 'subscriber' ) as $role ) {
			if ( ! get_role( $role ) ) {
				continue;
			}
			$user = Fixtures::user( $role );
			$this->assert_error( 'forbidden', $this->call( $user, $this->request( $user, Dependencies::WOOCOMMERCE_FILE ) ), $role );
		}
		$this->assert_error( 'forbidden', $this->call( 0, $this->request( 0, Dependencies::WOOCOMMERCE_FILE ) ), 'logged out' );
		$this->assert_same( $before, get_option( 'active_plugins' ), 'active plugins unchanged' );
	}

	/**
	 * Any file other than WooCommerce's main file is rejected for administrators.
	 *
	 * @return void
	 */
	public function test_only_woocommerce() {
		$admin  = Fixtures::user( 'administrator' );
		$before = get_option( 'active_plugins' );
		$files  = array(
			'arbitrary plugin'   => 'akismet/akismet.php',
			'this plugin'        => BSFW_BASENAME,
			'path traversal'     => '../../wp-config.php',
			'woocommerce prefix' => 'woocommerce/woocommerce.php/../../x.php',
			'other wc file'      => 'woocommerce/uninstall.php',
			'empty'              => '',
		);
		foreach ( $files as $label => $file ) {
			$this->assert_error( 'invalid_plugin', $this->call( $admin, $this->request( $admin, $file ) ), $label );
		}
		$request                    = $this->request( $admin, '' );
		$request['activation_file'] = array( Dependencies::WOOCOMMERCE_FILE );
		$this->assert_error( 'invalid_plugin', $this->call( $admin, $request ), 'array value' );
		$this->assert_same( $before, get_option( 'active_plugins' ), 'active plugins unchanged' );
	}

	/**
	 * An administrator with a valid nonce activates WooCommerce; an active WooCommerce is a success, not re-activated.
	 * (With WooCommerce active, the nonce, capability and allowlist tests above still fail first.)
	 *
	 * WooCommerce stays active on the disposable site: it is hidden from `active_plugins` during the call, its own
	 * activation hook is detached, and the original option value is restored afterwards.
	 *
	 * @return void
	 */
	public function test_authorized_activation() {
		global $wp_filter;
		$admin = Fixtures::user( 'administrator' );
		if ( ! is_plugin_active( Dependencies::WOOCOMMERCE_FILE ) ) {
			$this->assert_true( false, 'WooCommerce must be active on the disposable site' );
			return;
		}
		$this->assert_same(
			array(
				'success'        => true,
				'already_active' => true,
			),
			$this->call( $admin, $this->request( $admin, Dependencies::WOOCOMMERCE_FILE ) ),
			'already active is an idempotent success'
		);

		$original  = get_option( 'active_plugins' );
		$hook      = 'activate_' . Dependencies::WOOCOMMERCE_FILE;
		$saved     = isset( $wp_filter[ $hook ] ) ? $wp_filter[ $hook ] : null;
		$activated = array();
		$hide      = function ( $plugins ) {
			return array_values( array_diff( (array) $plugins, array( Dependencies::WOOCOMMERCE_FILE ) ) );
		};
		$record    = function ( $plugin ) use ( &$activated ) {
			$activated[] = $plugin;
		};
		unset( $wp_filter[ $hook ] );
		add_filter( 'option_active_plugins', $hide );
		add_action( 'activated_plugin', $record );
		try {
			$result = $this->call( $admin, $this->request( $admin, Dependencies::WOOCOMMERCE_FILE ) );
		} finally {
			remove_filter( 'option_active_plugins', $hide );
			remove_action( 'activated_plugin', $record );
			if ( null !== $saved ) {
				$wp_filter[ $hook ] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
			$stored = get_option( 'active_plugins' );
			update_option( 'active_plugins', $original );
		}
		$this->assert_same(
			array(
				'success'        => true,
				'already_active' => false,
			),
			$result,
			'activation succeeds'
		);
		$this->assert_same( array( Dependencies::WOOCOMMERCE_FILE ), $activated, 'only WooCommerce activated' );
		$this->assert_true( in_array( Dependencies::WOOCOMMERCE_FILE, $stored, true ), 'WooCommerce stored as active' );
		$this->assert_same( $original, get_option( 'active_plugins' ), 'active plugins restored' );
	}

	/**
	 * Run the AJAX callback and capture its HTTP status and decoded JSON (wp_die() is turned into an exception).
	 *
	 * @param int   $user    User ID.
	 * @param array $request Request fields.
	 *
	 * @return array `[ status, json ]`.
	 */
	private function ajax( $user, array $request ) {
		$status  = null;
		$capture = function ( $header, $code ) use ( &$status ) {
			$status = $code;
			return $header;
		};
		$handler = function () {
			return function () {
				throw new \RuntimeException( 'wp_die' );
			};
		};
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', $handler );
		add_filter( 'status_header', $capture, 10, 2 );
		wp_set_current_user( $user );
		if ( null === $this->saved_request ) {
			$this->saved_request = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		$_REQUEST = wp_slash( $request );
		ob_start();
		try {
			Dependencies::activate_plugin();
		} catch ( \RuntimeException $e ) {
			unset( $e );
		} finally {
			$output = (string) ob_get_clean();
			remove_filter( 'wp_doing_ajax', '__return_true' );
			remove_filter( 'wp_die_ajax_handler', $handler );
			remove_filter( 'status_header', $capture, 10 );
		}

		return array( $status, json_decode( $output, true ) );
	}

	/**
	 * AJAX responses: already active is HTTP 200 success; refusals carry their status, code and a message.
	 *
	 * @return void
	 */
	public function test_ajax_responses() {
		$admin  = Fixtures::user( 'administrator' );
		$editor = Fixtures::user( 'editor' );
		list( $status, $json ) = $this->ajax( $admin, $this->request( $admin, Dependencies::WOOCOMMERCE_FILE ) );
		$this->assert_true( null === $status || 200 === $status, 'already active: HTTP 200 (no error status sent)' );
		$this->assert_same(
			array(
				'success' => true,
				'data'    => array(
					'success'        => true,
					'already_active' => true,
				),
			),
			$json,
			'already active: success JSON'
		);
		$cases = array(
			'bad nonce'   => array( $admin, array( Helpers::$nonceId => 'x' ) + $this->request( $admin, Dependencies::WOOCOMMERCE_FILE ), 403, 'invalid_nonce' ),
			'editor'      => array( $editor, $this->request( $editor, Dependencies::WOOCOMMERCE_FILE ), 403, 'forbidden' ),
			'other file'  => array( $admin, $this->request( $admin, 'akismet/akismet.php' ), 400, 'invalid_plugin' ),
		);
		foreach ( $cases as $label => $case ) {
			list( $status, $json ) = $this->ajax( $case[0], $case[1] );
			$this->assert_same( $case[2], $status, $label . ' status' );
			$this->assert_same( false, $json['success'], $label . ' success flag' );
			$this->assert_same( $case[3], $json['data']['code'], $label . ' code' );
			$this->assert_true( is_string( $json['data']['message'] ) && '' !== $json['data']['message'], $label . ' message' );
		}
	}

	/**
	 * The footer script and its nonce are printed only for users who may activate plugins.
	 *
	 * @return void
	 */
	public function test_footer_script_only_for_capable_users() {
		global $wp_filter;
		$saved = isset( $wp_filter['admin_footer'] ) ? $wp_filter['admin_footer'] : null;
		unset( $wp_filter['admin_footer'] );
		Dependencies::notice();
		$output = array();
		foreach ( array( 'administrator', 'editor', 'author' ) as $role ) {
			wp_set_current_user( Fixtures::user( $role ) );
			ob_start();
			do_action( 'admin_footer' );
			$output[ $role ] = (string) ob_get_clean();
		}
		unset( $wp_filter['admin_footer'] );
		if ( null !== $saved ) {
			$wp_filter['admin_footer'] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
		$this->assert_true( false !== strpos( $output['administrator'], 'bsfw_plugin_activation' ), 'administrator gets the script' );
		$this->assert_true( false !== strpos( $output['administrator'], Helpers::$nonceId . ':' ), 'administrator gets the nonce' );
		$this->assert_same( '', $output['editor'], 'editor gets nothing' );
		$this->assert_same( '', $output['author'], 'author gets nothing' );
	}

	/**
	 * Restore `$_REQUEST`, the current user and the fixtures.
	 *
	 * @return void
	 */
	protected function tear_down() {
		if ( null !== $this->saved_request ) {
			$_REQUEST            = $this->saved_request;
			$this->saved_request = null;
		}
		wp_set_current_user( 0 );
		Fixtures::tear_down();
	}
}
