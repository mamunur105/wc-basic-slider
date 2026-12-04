<?php
/**
 * Runs the WordPress test suites inside a DISPOSABLE site:
 * `BSFW_DISPOSABLE_SITE=1 wp eval-file wp-content/plugins/wc-basic-slider/tests/run-wp.php`
 *
 * The suites create and delete sliders and add three `bsfw-test-*` product categories; never run on a real site.
 * First run creates the categories (exit 2); run again for results. `BSFW_TESTS_TEARDOWN=1` removes them.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

if ( ! defined( 'WP_CLI' ) || '1' !== getenv( 'BSFW_DISPOSABLE_SITE' ) ) {
	echo "Refusing to run: set BSFW_DISPOSABLE_SITE=1 and use WP-CLI on a disposable site.\n";
	exit( 1 );
}

require __DIR__ . '/Test_Case.php';
require __DIR__ . '/Reporter.php';
require __DIR__ . '/Wp/Warning_Collector.php';
require __DIR__ . '/Wp/Fixtures.php';
require __DIR__ . '/Wp/Golden_Codec.php';
require __DIR__ . '/Wp/Schema_Test.php';
require __DIR__ . '/Wp/Repository_Test.php';
require __DIR__ . '/Wp/Parity_Test.php';
require __DIR__ . '/Wp/Writer_Test.php';
require __DIR__ . '/Wp/Autosave_Save_Handler.php';
require __DIR__ . '/Wp/Save_Handler_Test.php';
require __DIR__ . '/Wp/Throwing_Writer.php';
require __DIR__ . '/Wp/Contract_Test.php';
require __DIR__ . '/Wp/Editor_Test.php';
require __DIR__ . '/Wp/Vite_Assets_Test.php';
require __DIR__ . '/Wp/Dependencies_Test.php';
require __DIR__ . '/Wp/Elementor_Test.php';
require __DIR__ . '/Wp/Display_Fixes_Test.php';
if ( file_exists( __DIR__ . '/Wp/Consumers_Test.php' ) ) {
	require __DIR__ . '/Wp/Consumers_Test.php';
}

if ( getenv( 'BSFW_TESTS_TEARDOWN' ) ) {
	\BSFW\Slider\Tests\Wp\Fixtures::remove_categories();
	echo "Test categories removed.\n";
	exit( 0 );
}
if ( ! \BSFW\Slider\Tests\Wp\Fixtures::ensure_categories() ) {
	echo "Test categories created or corrected; they become selectable from the next request. Run again.\n";
	exit( 2 );
}

$bsfw_cases = array(
	new \BSFW\Slider\Tests\Wp\Schema_Test(),
	new \BSFW\Slider\Tests\Wp\Repository_Test(),
	new \BSFW\Slider\Tests\Wp\Parity_Test(),
	new \BSFW\Slider\Tests\Wp\Writer_Test(),
	new \BSFW\Slider\Tests\Wp\Save_Handler_Test(),
	new \BSFW\Slider\Tests\Wp\Contract_Test(),
	new \BSFW\Slider\Tests\Wp\Editor_Test(),
	new \BSFW\Slider\Tests\Wp\Vite_Assets_Test(),
	new \BSFW\Slider\Tests\Wp\Dependencies_Test(),
	new \BSFW\Slider\Tests\Wp\Elementor_Test(),
	new \BSFW\Slider\Tests\Wp\Display_Fixes_Test(),
);
if ( class_exists( '\BSFW\Slider\Tests\Wp\Consumers_Test' ) ) {
	$bsfw_cases[] = new \BSFW\Slider\Tests\Wp\Consumers_Test();
}

$bsfw_ok = \BSFW\Slider\Tests\Reporter::report( $bsfw_cases );

foreach ( \BSFW\Slider\Tests\Wp\Parity_Test::$differences as $bsfw_diff ) {
	echo 'DIFF (intentional) ' . $bsfw_diff[0] . ' :: ' . $bsfw_diff[1] . ' :: carbon=' . wp_json_encode( $bsfw_diff[2] ) . ' repository=' . wp_json_encode( $bsfw_diff[3] ) . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

\BSFW\Slider\Tests\Wp\Fixtures::tear_down();

if ( ! $bsfw_ok ) {
	exit( 1 );
}
