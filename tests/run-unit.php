<?php
/**
 * Runs the WordPress-free unit tests: `php tests/run-unit.php`.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );

require dirname( __DIR__ ) . '/vendor/autoload.php';
require __DIR__ . '/Test_Case.php';
require __DIR__ . '/Unit/Codec_Test.php';
require __DIR__ . '/Reporter.php';

exit( \BSFW\Slider\Tests\Reporter::report( array( new \BSFW\Slider\Tests\Unit\Codec_Test() ) ) ? 0 : 1 );
