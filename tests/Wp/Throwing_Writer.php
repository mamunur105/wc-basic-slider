<?php
/**
 * Test double: a writer that dies mid-request.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Data\Slider_Writer;

/**
 * Writer that throws, simulating a fatal error or timeout during persistence.
 */
class Throwing_Writer extends Slider_Writer {

	/**
	 * Throw instead of writing.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $values  Values.
	 *
	 * @throws \RuntimeException Always.
	 */
	public function write( $post_id, array $values ) {
		throw new \RuntimeException( 'simulated fatal error' );
	}
}
