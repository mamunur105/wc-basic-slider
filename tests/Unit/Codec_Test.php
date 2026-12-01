<?php
/**
 * Unit tests for the Carbon Fields key codec (no WordPress needed).
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Unit;

use BSFW\Slider\Data\Carbon_Key_Codec;
use BSFW\Slider\Tests\Test_Case;

/**
 * Key matching, parsing and value-tree building.
 */
class Codec_Test extends Test_Case {

	/**
	 * Exact-case, literal prefix matching.
	 *
	 * @return void
	 */
	public function test_belongs_to() {
		$this->assert_true( Carbon_Key_Codec::belongs_to( '_select_perview', 'select_perview' ), 'simple key' );
		$this->assert_true( Carbon_Key_Codec::belongs_to( '_category_slider|||0|value', 'category_slider' ), 'repeater marker' );
		$this->assert_true( Carbon_Key_Codec::belongs_to( '_category_slider|||0|_empty', 'category_slider' ), 'empty marker' );
		$this->assert_true( ! Carbon_Key_Codec::belongs_to( '_SELECT_PERVIEW', 'select_perview' ), 'uppercase rejected' );
		$this->assert_true( ! Carbon_Key_Codec::belongs_to( '_CATEGORY_SLIDER|||0|value', 'category_slider' ), 'uppercase repeater rejected' );
		$this->assert_true( ! Carbon_Key_Codec::belongs_to( 'Xcategory_slider|||0|value', 'category_slider' ), '_ is not a wildcard' );
		$this->assert_true( ! Carbon_Key_Codec::belongs_to( '_category%slider|||0|value', 'category_slider' ), '% is literal' );
		$this->assert_true( ! Carbon_Key_Codec::belongs_to( '_category_sliderX|||0|value', 'category_slider' ), 'longer name rejected' );
		$this->assert_true( ! Carbon_Key_Codec::belongs_to( '_select_perview_old', 'select_perview' ), 'suffix rejected' );
		$this->assert_true( ! Carbon_Key_Codec::belongs_to( 'select_perview', 'select_perview' ), 'missing prefix rejected' );
	}

	/**
	 * Parsing of simple, repeater, nested and marker keys.
	 *
	 * @return void
	 */
	public function test_parse() {
		$p = Carbon_Key_Codec::parse( '_select_perview' );
		$this->assert_same( array( 'select_perview', array(), array(), 0, 'value' ), array( $p['root'], $p['hierarchy'], $p['hierarchy_index'], $p['value_index'], $p['property'] ), 'simple' );

		$p = Carbon_Key_Codec::parse( '_category_slider|||2|value' );
		$this->assert_same( array( 'category_slider', array(), array(), 2, 'value' ), array( $p['root'], $p['hierarchy'], $p['hierarchy_index'], $p['value_index'], $p['property'] ), 'group marker' );

		$p = Carbon_Key_Codec::parse( '_slider_item|slider_title:main_slider_title|1:3|0|value' );
		$this->assert_same( array( 'slider_item', array( 'slider_title', 'main_slider_title' ), array( 1, 3 ), 0, 'value' ), array( $p['root'], $p['hierarchy'], $p['hierarchy_index'], $p['value_index'], $p['property'] ), 'nested child' );

		$p = Carbon_Key_Codec::parse( '_slider_item|slider_title|2|0|_empty' );
		$this->assert_same( array( array( 'slider_title' ), array( 2 ), '_empty' ), array( $p['hierarchy'], $p['hierarchy_index'], $p['property'] ), 'nested empty marker' );
	}

	/**
	 * Value tree for a repeater with a nested repeater, from rows in arbitrary order.
	 *
	 * @return void
	 */
	public function test_value_tree_nested() {
		$rows     = array(
			'_slider_item|slider_title:main_slider_title|0:1|0|value' => 'L1',
			'_slider_item|||0|value'                   => '_',
			'_slider_item|main_slider_image|0|0|value' => '12',
			'_slider_item|slider_title|0|1|value'      => '_',
			'_slider_item|slider_title|0|0|value'      => '_',
			'_slider_item|slider_title:main_slider_title|0:0|0|value' => 'L0',
			'_slider_item|||1|value'                   => '_',
			'_slider_item|slider_title|1|0|_empty'     => '',
			'_SLIDER_ITEM|||5|value'                   => '_',
			'_other|||0|value'                         => '_',
		);
		$expected = array(
			0 => array(
				'main_slider_image' => array( 0 => array( 'value' => '12' ) ),
				'slider_title'      => array(
					0 => array(
						'main_slider_title' => array( 0 => array( 'value' => 'L0' ) ),
						'value'             => '_',
					),
					1 => array(
						'main_slider_title' => array( 0 => array( 'value' => 'L1' ) ),
						'value'             => '_',
					),
				),
				'value'             => '_',
			),
			1 => array( 'value' => '_' ),
		);
		$this->assert_same( $expected, Carbon_Key_Codec::value_tree( $rows, 'slider_item' ) );
	}

	/**
	 * Null when nothing is stored, empty array when only an empty marker exists.
	 *
	 * @return void
	 */
	public function test_value_tree_missing_and_empty() {
		$this->assert_same( null, Carbon_Key_Codec::value_tree( array( '_x' => '1' ), 'category_slider' ), 'missing' );
		$this->assert_same( array(), Carbon_Key_Codec::value_tree( array( '_category_slider|||0|_empty' => '' ), 'category_slider' ), 'empty marker' );
		$this->assert_same( array( 0 => array( 'value' => '5' ) ), Carbon_Key_Codec::value_tree( array( '_select_perview' => '5' ), 'select_perview' ), 'simple' );
	}
}
