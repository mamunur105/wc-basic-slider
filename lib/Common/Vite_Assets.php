<?php
/**
 * Registers the plugin's Vite-built scripts and styles.
 *
 * @link       https://wordpress.org/plugins/wc-basic-slider/
 * @since      2.3.0
 *
 * @package    bsfw_Plugin
 * @subpackage bsfw_Plugin/Common
 */

namespace BSFW\Slider\Common;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Resolves source entries (e.g. `src/scripts/frontend.js`) to the hashed files listed in `assets/build/.vite/manifest.json`
 * and registers them under normal WordPress handles. Scripts are loaded as ES modules.
 *
 * When `BSFW_VITE_DEV_SERVER` is defined (e.g. `http://localhost:5173`, development only), entries load from the
 * Vite dev server instead. A missing manifest or entry is never fatal: the asset is skipped and administrators see
 * an admin notice naming what is missing.
 */
class Vite_Assets {

	/**
	 * Build directory, relative to the plugin root.
	 */
	const BUILD_DIR = 'assets/build';

	/**
	 * Manifest path, relative to the build directory.
	 */
	const MANIFEST = '.vite/manifest.json';

	/**
	 * Parsed manifest (null until read, false when unusable).
	 *
	 * @var array|false|null
	 */
	private static $manifest = null;

	/**
	 * Handles printed as ES modules.
	 *
	 * @var array<string,bool>
	 */
	private static $modules = array();

	/**
	 * Problems found while resolving assets (shown to administrators).
	 *
	 * @var string[]
	 */
	private static $problems = array();

	/**
	 * Register a script entry under a handle (loaded as an ES module).
	 *
	 * @param string $handle    Script handle.
	 * @param string $entry     Source entry, e.g. `src/scripts/frontend.js`.
	 * @param array  $deps      Dependencies (loaded before the module).
	 * @param bool   $in_footer Print in the footer.
	 *
	 * @return bool Whether the script was registered.
	 */
	public static function register_script( $handle, $entry, array $deps = array(), $in_footer = true ) {
		$server = self::dev_server();
		if ( '' !== $server ) {
			if ( ! wp_script_is( 'bsfw-vite-client', 'registered' ) ) {
				wp_register_script( 'bsfw-vite-client', $server . '/@vite/client', array(), null, $in_footer ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- dev server.
				self::$modules['bsfw-vite-client'] = true;
			}
			$deps[] = 'bsfw-vite-client';
			$src    = $server . '/' . ltrim( $entry, '/' );
		} else {
			$file = self::file( $entry );
			if ( '' === $file ) {
				return false;
			}
			$src = self::url( $file );
		}
		self::$modules[ $handle ] = true;

		return wp_register_script( $handle, $src, $deps, null, $in_footer ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the hashed file name is the version.
	}

	/**
	 * Register a stylesheet entry (an SCSS source) under a handle.
	 *
	 * @param string $handle Style handle.
	 * @param string $entry  Source entry, e.g. `src/styles/frontend.scss`.
	 * @param array  $deps   Dependencies.
	 *
	 * @return bool Whether the style was registered.
	 */
	public static function register_style( $handle, $entry, array $deps = array() ) {
		$server = self::dev_server();
		if ( '' !== $server ) {
			$src = $server . '/' . ltrim( $entry, '/' ) . '?direct';
		} else {
			$file = self::file( $entry );
			if ( '' === $file ) {
				return false;
			}
			$src = self::url( $file );
		}

		return wp_register_style( $handle, $src, $deps, null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the hashed file name is the version.
	}

	/**
	 * `script_loader_tag` filter: print this class's scripts as `type="module"`.
	 *
	 * Only the tag of the script itself changes (inline translations or data printed with it stay classic).
	 *
	 * @param string $tag    Script HTML (may include inline scripts).
	 * @param string $handle Handle.
	 *
	 * @return string
	 */
	public static function module_tag( $tag, $handle ) {
		if ( empty( self::$modules[ $handle ] ) || ! is_string( $tag ) ) {
			return $tag;
		}
		$id = preg_quote( $handle . '-js', '#' );

		return (string) preg_replace_callback(
			'#<script\b([^>]*\sid=(["\'])' . $id . '\2[^>]*)>#',
			array( self::class, 'add_module_type' ),
			$tag,
			1
		);
	}

	/**
	 * Rewrite one opening script tag as a module.
	 *
	 * @param array $matches Regex match (1: attributes).
	 *
	 * @return string
	 */
	public static function add_module_type( array $matches ) {
		$attributes = preg_replace( '#\stype=(["\'])[^"\']*\1#', '', $matches[1] );

		return '<script type="module"' . $attributes . '>';
	}

	/**
	 * `admin_notices` callback: tell administrators which built assets are missing.
	 *
	 * @return void
	 */
	public static function admin_notice() {
		if ( empty( self::$problems ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Category Slider for WooCommerce: built assets are missing.', 'wc-basic-slider' ) . '</strong> ';
		echo esc_html( implode( ' ', array_unique( self::$problems ) ) ) . '</p></div>';
	}

	/**
	 * Forget the cached manifest, module handles and problems (after a rebuild in the same process, and in tests).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$manifest = null;
		self::$modules  = array();
		self::$problems = array();
	}

	/**
	 * Built file of an entry, relative to the build directory (`` and a recorded problem when unavailable).
	 *
	 * @param string $entry Source entry.
	 *
	 * @return string
	 */
	private static function file( $entry ) {
		$manifest = self::manifest();
		if ( false === $manifest ) {
			return '';
		}
		if ( empty( $manifest[ $entry ]['file'] ) || ! is_string( $manifest[ $entry ]['file'] ) ) {
			/* translators: %s: source file of a build entry. */
			self::problem( sprintf( __( 'The build manifest has no entry for %s; rebuild the plugin assets.', 'wc-basic-slider' ), $entry ) );
			return '';
		}
		$file = $manifest[ $entry ]['file'];
		if ( ! is_readable( self::path( $file ) ) ) {
			/* translators: %s: built file path. */
			self::problem( sprintf( __( 'The built file %s does not exist; rebuild the plugin assets.', 'wc-basic-slider' ), self::BUILD_DIR . '/' . $file ) );
			return '';
		}

		return $file;
	}

	/**
	 * The manifest, read once per request.
	 *
	 * @return array|false
	 */
	private static function manifest() {
		if ( null !== self::$manifest ) {
			return self::$manifest;
		}
		self::$manifest = false;
		$path           = self::path( self::MANIFEST );
		if ( ! is_readable( $path ) ) {
			/* translators: %s: manifest path. */
			self::problem( sprintf( __( '%s was not found. Run "bun install" and "bun run build" in the plugin directory, or install a packaged release.', 'wc-basic-slider' ), self::BUILD_DIR . '/' . self::MANIFEST ) );
			return false;
		}
		$data = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		if ( ! is_array( $data ) ) {
			/* translators: %s: manifest path. */
			self::problem( sprintf( __( '%s could not be read; rebuild the plugin assets.', 'wc-basic-slider' ), self::BUILD_DIR . '/' . self::MANIFEST ) );
			return false;
		}
		self::$manifest = $data;

		return self::$manifest;
	}

	/**
	 * Vite dev server URL from `BSFW_VITE_DEV_SERVER` (`` when not configured).
	 *
	 * @return string
	 */
	private static function dev_server() {
		return defined( 'BSFW_VITE_DEV_SERVER' ) && is_string( BSFW_VITE_DEV_SERVER ) ? untrailingslashit( BSFW_VITE_DEV_SERVER ) : '';
	}

	/**
	 * Absolute path of a file in the build directory.
	 *
	 * @param string $file Path relative to the build directory.
	 *
	 * @return string
	 */
	private static function path( $file ) {
		return BSFW_PLUGIN_DIR . '/' . self::BUILD_DIR . '/' . $file;
	}

	/**
	 * URL of a file in the build directory.
	 *
	 * @param string $file Path relative to the build directory.
	 *
	 * @return string
	 */
	private static function url( $file ) {
		return BSFW_URL . '/' . self::BUILD_DIR . '/' . $file;
	}

	/**
	 * Record a problem (also logged when WP_DEBUG_LOG is on).
	 *
	 * @param string $message Message.
	 *
	 * @return void
	 */
	private static function problem( $message ) {
		self::$problems[] = $message;
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'wc-basic-slider: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- developer diagnostics.
		}
	}
}
