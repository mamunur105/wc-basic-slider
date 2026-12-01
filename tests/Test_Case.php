<?php
/**
 * Minimal assertion base for the plugin's dependency-free test suites.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests;

/**
 * Collects pass/fail results; each public `test_*` method is one test.
 */
abstract class Test_Case {

	/**
	 * Results as `[ name, passed, message ]`.
	 *
	 * @var array
	 */
	public $results = array();

	/**
	 * Name of the test currently running.
	 *
	 * @var string
	 */
	protected $current = '';

	/**
	 * Run every `test_*` method of this case.
	 *
	 * @return array Results.
	 */
	public function run() {
		foreach ( get_class_methods( $this ) as $method ) {
			if ( 0 !== strpos( $method, 'test_' ) ) {
				continue;
			}
			$this->current = static::class . '::' . $method;
			$before        = count( $this->results );
			try {
				$this->$method();
			} catch ( \Throwable $e ) {
				$this->results[] = array( $this->current, false, 'Exception: ' . $e->getMessage() );
			}
			if ( count( $this->results ) === $before ) {
				$this->results[] = array( $this->current, false, 'No assertion made.' );
			}
			$this->tear_down();
		}

		return $this->results;
	}

	/**
	 * Cleanup hook run after every test method.
	 *
	 * @return void
	 */
	protected function tear_down() {
	}

	/**
	 * Assert strict equality (type and value, including array key order).
	 *
	 * @param mixed  $expected Expected value.
	 * @param mixed  $actual   Actual value.
	 * @param string $label    Assertion label.
	 *
	 * @return void
	 */
	protected function assert_same( $expected, $actual, $label = '' ) {
		$ok              = $expected === $actual;
		$this->results[] = array(
			$this->current . ( $label ? " [{$label}]" : '' ),
			$ok,
			$ok ? '' : 'expected ' . $this->dump( $expected ) . ' got ' . $this->dump( $actual ) . $this->key_diff( $expected, $actual ),
		);
	}

	/**
	 * Assert a condition is true.
	 *
	 * @param bool   $condition Condition.
	 * @param string $label     Assertion label.
	 *
	 * @return void
	 */
	protected function assert_true( $condition, $label = '' ) {
		$this->assert_same( true, (bool) $condition, $label );
	}

	/**
	 * Keys whose values differ between two arrays (for failure messages).
	 *
	 * @param mixed $expected Expected value.
	 * @param mixed $actual   Actual value.
	 *
	 * @return string
	 */
	protected function key_diff( $expected, $actual ) {
		if ( ! is_array( $expected ) || ! is_array( $actual ) ) {
			return '';
		}
		$diff = array();
		foreach ( array_unique( array_merge( array_keys( $expected ), array_keys( $actual ) ) ) as $key ) {
			$a = array_key_exists( $key, $expected ) ? $expected[ $key ] : '(missing)';
			$b = array_key_exists( $key, $actual ) ? $actual[ $key ] : '(missing)';
			if ( $a !== $b ) {
				$diff[] = $key . ': ' . $this->dump( $a ) . ' => ' . $this->dump( $b );
			}
		}

		return $diff ? ' | DIFF ' . implode( ' ; ', array_slice( $diff, 0, 8 ) ) : '';
	}

	/**
	 * Compact export of a value for failure messages.
	 *
	 * @param mixed $value Value.
	 *
	 * @return string
	 */
	protected function dump( $value ) {
		$out = function_exists( 'wp_json_encode' ) ? wp_json_encode( $value ) : json_encode( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
		return gettype( $value ) . ' ' . ( strlen( (string) $out ) > 400 ? substr( $out, 0, 400 ) . '…' : $out );
	}
}
