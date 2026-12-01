<?php
/**
 * Error handler that records PHP warnings/notices instead of printing them.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

/**
 * Collects PHP errors raised while code under test runs.
 */
class Warning_Collector {

	/**
	 * Collected messages (by reference to the caller's array).
	 *
	 * @var array
	 */
	private $messages;

	/**
	 * Bind to the caller's message array.
	 *
	 * @param array $messages Array that receives messages.
	 */
	public function __construct( array &$messages ) {
		$this->messages = &$messages;
	}

	/**
	 * Error handler callback.
	 *
	 * @param int    $errno   Error level.
	 * @param string $errstr  Message.
	 * @param string $errfile File.
	 * @param int    $errline Line.
	 *
	 * @return bool True to stop the default handler.
	 */
	public function collect( $errno, $errstr, $errfile = '', $errline = 0 ) {
		$this->messages[] = $errno . ': ' . $errstr . ' @ ' . basename( $errfile ) . ':' . $errline;

		return true;
	}
}
