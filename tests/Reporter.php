<?php
/**
 * Prints test results for the dependency-free test runners.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests;

/**
 * Runs test cases and prints one line per assertion plus a summary.
 */
class Reporter {

	/**
	 * Run the given cases and print results.
	 *
	 * @param Test_Case[] $cases Test cases.
	 *
	 * @return bool True when every assertion passed.
	 */
	public static function report( array $cases ) {
		$pass = 0;
		$fail = 0;
		foreach ( $cases as $case ) {
			foreach ( $case->run() as $result ) {
				list( $name, $ok, $message ) = $result;
				if ( $ok ) {
					++$pass;
					if ( getenv( 'BSFW_TESTS_VERBOSE' ) ) {
						echo 'PASS ' . $name . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
				} else {
					++$fail;
					echo 'FAIL ' . $name . ' :: ' . $message . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			}
		}
		echo sprintf( 'Assertions: %d passed, %d failed.', $pass, $fail ) . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		return 0 === $fail;
	}
}
