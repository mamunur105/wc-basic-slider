<?php
/**
 * Test double: a Carbon Fields container with only an ID.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

/**
 * Minimal container exposing get_id().
 */
class Container_Stub {

	/**
	 * Container ID.
	 *
	 * @var string
	 */
	private $id;

	/**
	 * Set the ID.
	 *
	 * @param string $id Container ID.
	 */
	public function __construct( $id ) {
		$this->id = $id;
	}

	/**
	 * Container ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return $this->id;
	}
}
