<?php
/**
 * Captures the Carbon Fields golden fixtures inside the DISPOSABLE site only:
 * `BSFW_DISPOSABLE_SITE=1 wp eval-file wp-content/plugins/wc-basic-slider/tests/capture-golden.php`
 *
 * Writes tests/fixtures/golden/{reads,writes,schema}.json. With `BSFW_GOLDEN_CHECK=1` nothing is written:
 * the capture is compared byte for byte with the existing files (determinism check).
 * Exit codes: 0 ok, 1 refused/failed, 2 test categories just created (run again), 3 check mismatch.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

if ( ! defined( 'WP_CLI' ) || '1' !== getenv( 'BSFW_DISPOSABLE_SITE' ) ) {
	echo "Refusing to run: set BSFW_DISPOSABLE_SITE=1 and use WP-CLI on a disposable site.\n";
	exit( 1 );
}

require __DIR__ . '/Wp/Warning_Collector.php';
require __DIR__ . '/Wp/Fixtures.php';
require __DIR__ . '/Wp/Golden_Codec.php';
require __DIR__ . '/Wp/Golden_Capture.php';

$bsfw_capture = new \BSFW\Slider\Tests\Wp\Golden_Capture();
try {
	$bsfw_capture->guard();
} catch ( \RuntimeException $bsfw_error ) {
	echo $bsfw_error->getMessage() . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}
if ( ! \BSFW\Slider\Tests\Wp\Fixtures::ensure_categories() ) {
	echo "Test categories created or corrected; they become selectable from the next request. Run again.\n";
	exit( 2 );
}

try {
	$bsfw_files = $bsfw_capture->run();
} catch ( \Throwable $bsfw_error ) {
	echo 'Capture failed: ' . $bsfw_error->getMessage() . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

$bsfw_dir      = \BSFW\Slider\Tests\Wp\Golden_Codec::dir();
$bsfw_mismatch = 0;
foreach ( $bsfw_files as $bsfw_name => $bsfw_json ) {
	$bsfw_file = $bsfw_dir . '/' . $bsfw_name . '.json';
	if ( getenv( 'BSFW_GOLDEN_CHECK' ) ) {
		$bsfw_same = is_readable( $bsfw_file ) && file_get_contents( $bsfw_file ) === $bsfw_json; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		echo ( $bsfw_same ? 'IDENTICAL ' : 'DIFFERENT ' ) . $bsfw_name . '.json' . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$bsfw_mismatch += $bsfw_same ? 0 : 1;
		continue;
	}
	wp_mkdir_p( $bsfw_dir );
	file_put_contents( $bsfw_file . '.tmp', $bsfw_json ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	rename( $bsfw_file . '.tmp', $bsfw_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
	echo 'Wrote tests/fixtures/golden/' . $bsfw_name . '.json (' . strlen( $bsfw_json ) . ' bytes)' . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
exit( $bsfw_mismatch ? 3 : 0 );
