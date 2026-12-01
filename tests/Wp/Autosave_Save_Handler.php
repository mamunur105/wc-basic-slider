<?php
/**
 * Test double: a save handler that reports an autosave request.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Admin\Slider_Save_Handler;

/**
 * Handler that reports an autosave request.
 */
class Autosave_Save_Handler extends Slider_Save_Handler {

	/**
	 * Pretend DOING_AUTOSAVE is set.
	 *
	 * @return bool
	 */
	protected function is_autosave() {
		return true;
	}
}
