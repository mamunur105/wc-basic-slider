<?php
/**
 * Vite asset loading: manifest resolution, module tags, diagnostics.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Common\Vite_Assets;
use BSFW\Slider\Tests\Test_Case;

/**
 * BSFW\Slider\Common\Vite_Assets against the built assets/build/ of the plugin under test.
 */
class Vite_Assets_Test extends Test_Case {

	/**
	 * Manifest of the build under test.
	 *
	 * @return array
	 */
	private function manifest() {
		$data = json_decode( (string) file_get_contents( BSFW_PLUGIN_DIR . '/assets/build/.vite/manifest.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Every entry the plugin enqueues resolves to an existing hashed file under assets/build/.
	 *
	 * @return void
	 */
	public function test_entries_resolve() {
		$manifest = $this->manifest();
		$this->assert_true( ! empty( $manifest ), 'assets/build/.vite/manifest.json exists' );
		$scripts = array(
			'bsfw-test-admin'    => 'src/scripts/admin.js',
			'bsfw-test-frontend' => 'src/scripts/frontend.js',
			'bsfw-test-editor'   => 'src/scripts/slider-editor/index.tsx',
		);
		foreach ( $scripts as $handle => $entry ) {
			$this->assert_true( Vite_Assets::register_script( $handle, $entry, array( 'jquery' ) ), $entry . ' registered' );
			$src = wp_scripts()->registered[ $handle ]->src;
			$this->assert_same( BSFW_URL . '/assets/build/' . $manifest[ $entry ]['file'], $src, $entry . ' URL from manifest' );
			$this->assert_true( 1 === preg_match( '#/assets/build/js/[a-z-]+-[A-Za-z0-9_-]{8}\.js$#', $src ), $entry . ' hashed file name' );
			$this->assert_true( is_readable( BSFW_PLUGIN_DIR . '/assets/build/' . $manifest[ $entry ]['file'] ), $entry . ' file exists' );
			$this->assert_same( null, wp_scripts()->registered[ $handle ]->ver, $entry . ' no ?ver (hash is the version)' );
			wp_deregister_script( $handle );
		}
		foreach ( array( 'src/styles/admin.scss', 'src/styles/frontend.scss' ) as $entry ) {
			$this->assert_true( Vite_Assets::register_style( 'bsfw-test-style', $entry ), $entry . ' registered' );
			$this->assert_true( 1 === preg_match( '#/assets/build/css/[a-z-]+-[A-Za-z0-9_-]{8}\.css$#', wp_styles()->registered['bsfw-test-style']->src ), $entry . ' hashed css' );
			wp_deregister_style( 'bsfw-test-style' );
		}
		$this->assert_same( 'wp.element', $this->global_used( $manifest['src/scripts/slider-editor/index.tsx']['file'], 'element' ), 'editor uses the wp.element global' );
		$this->assert_true( false === strpos( (string) file_get_contents( BSFW_PLUGIN_DIR . '/assets/build/' . $manifest['src/scripts/slider-editor/index.tsx']['file'] ), 'react-dom' ), 'React not bundled' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	/**
	 * Whether a built file reads `window.wp.<name>`.
	 *
	 * @param string $file Built file.
	 * @param string $name Global name.
	 *
	 * @return string
	 */
	private function global_used( $file, $name ) {
		$code = (string) file_get_contents( BSFW_PLUGIN_DIR . '/assets/build/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		return false !== strpos( $code, '= window.wp.' . $name . ';' ) ? 'wp.' . $name : '';
	}

	/**
	 * Only the script's own tag becomes a module; inline translations/data stay classic.
	 *
	 * @return void
	 */
	public function test_module_tag() {
		Vite_Assets::register_script( 'bsfw-test-module', 'src/scripts/admin.js' );
		$tag = "<script id='bsfw-test-module-js-translations'>x</script>\n<script type=\"text/javascript\" src='a.js' id='bsfw-test-module-js'></script>\n<script id='bsfw-test-module-js-after'>y</script>"; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- literal test input.
		$out = Vite_Assets::module_tag( $tag, 'bsfw-test-module' );
		$this->assert_same( 1, substr_count( $out, 'type="module"' ), 'one module tag' );
		$this->assert_true( false !== strpos( $out, '<script type="module" src=\'a.js\' id=\'bsfw-test-module-js\'>' ), 'script tag rewritten, old type removed' ); // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- literal expected output.
		$this->assert_true( false !== strpos( $out, "<script id='bsfw-test-module-js-translations'>x</script>" ) && false !== strpos( $out, "<script id='bsfw-test-module-js-after'>y</script>" ), 'inline scripts untouched' );
		$this->assert_same( $tag, Vite_Assets::module_tag( $tag, 'jquery-core' ), 'other handles untouched' );
		wp_deregister_script( 'bsfw-test-module' );
	}

	/**
	 * Unknown entries fail safely with a diagnostic for administrators only.
	 *
	 * @return void
	 */
	public function test_missing_entry_diagnostics() {
		$this->assert_same( false, Vite_Assets::register_script( 'bsfw-test-missing', 'src/scripts/nope.js' ), 'unknown entry not registered' );
		$this->assert_true( ! wp_script_is( 'bsfw-test-missing', 'registered' ), 'nothing registered' );
		wp_set_current_user( Fixtures::user( 'subscriber' ) );
		ob_start();
		Vite_Assets::admin_notice();
		$this->assert_same( '', ob_get_clean(), 'no notice for non-administrators' );
		wp_set_current_user( Fixtures::user( 'administrator' ) );
		ob_start();
		Vite_Assets::admin_notice();
		$notice = ob_get_clean();
		$this->assert_true( false !== strpos( $notice, 'src/scripts/nope.js' ) && false !== strpos( $notice, 'notice-error' ), 'administrator sees which entry is missing' );
	}

	/**
	 * Reset state and fixtures.
	 *
	 * @return void
	 */
	protected function tear_down() {
		Vite_Assets::reset();
		wp_set_current_user( 0 );
		Fixtures::tear_down();
	}
}
