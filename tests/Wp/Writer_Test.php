<?php
/**
 * Normalizer + writer tests: Carbon Fields storage compatibility and preservation rules.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Data\Slider_Normalizer;
use BSFW\Slider\Data\Slider_Repository;
use BSFW\Slider\Data\Slider_Writer;
use BSFW\Slider\Tests\Test_Case;

/**
 * Writes through Slider_Normalizer + Slider_Writer and checks the raw meta rows.
 */
class Writer_Test extends Test_Case {

	/**
	 * Normalize and write fields for a post as an administrator, with the fingerprints of the currently stored repeaters.
	 *
	 * @param int   $id     Post ID.
	 * @param array $fields Submitted fields.
	 *
	 * @return array Errors (normalizer + writer).
	 */
	private function save( $id, array $fields ) {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_set_current_user( Fixtures::user( 'administrator' ) );
		}
		list( $fields, $fingerprints ) = Fixtures::fingerprinted( $id, $fields );
		$normalized                    = ( new Slider_Normalizer() )->normalize( $id, $fields, $fingerprints );

		return array_merge( $normalized['errors'], ( new Slider_Writer() )->write( $id, $normalized['values'] ) );
	}

	/**
	 * Error codes only.
	 *
	 * @param array $errors Errors.
	 *
	 * @return array
	 */
	private function codes( array $errors ) {
		$codes = array();
		foreach ( $errors as $error ) {
			$codes[] = $error['field'] . ':' . $error['code'];
		}

		return $codes;
	}

	/**
	 * Every root field written by the new writer produces exactly the rows Carbon Fields writes.
	 *
	 * @return void
	 */
	public function test_matches_carbon_fields_storage() {
		if ( ! function_exists( 'carbon_set_post_meta' ) ) {
			$this->assert_true( false, 'Carbon Fields not loaded' );
			return;
		}
		$img1   = (string) Fixtures::attachment();
		$img2   = (string) Fixtures::attachment();
		$layer  = array(
			'main_slider_title'       => "Line \"q\" & 'x'\nsecond",
			'animation_duration'      => '0.5s',
			'animation_delay'         => '',
			'select_slider_animation' => 'fadeIn',
		);
		$fields = array(
			'select_slider_type'        => 'main_slider',
			'category_layout'           => 'grid',
			'category_content_position' => 'overlay-content',
			'category_slider'           => array(
				array(
					'select_category' => Fixtures::CAT_AVAILABLE,
					'category_image'  => $img1,
				),
				array(
					'select_category' => Fixtures::CAT_NUMERIC,
					'category_image'  => '',
				),
			),
			'slider_item'               => array(
				array(
					'main_slider_image' => $img2,
					'slider_title'      => array( $layer, array_merge( $layer, array( 'select_slider_animation' => 'none' ) ) ),
				),
				array(
					'main_slider_image' => $img1,
					'slider_title'      => array(),
				),
			),
			'select_perview'            => '5',
			'use_default_image_size'    => 'yes',
			'select_image_size'         => 'medium',
			'image_width'               => '300',
			'image_height'              => '200',
			'slider_pagination'         => 'yes',
			'slider_arrow'              => '',
			'hide_title'                => 'yes',
			'hide_button'               => '',
			'category_button_text'      => 'Buy now',
			'height_for_min_1200'       => '750px',
			'height_for_min_992'        => '',
			'height_for_min_768'        => '600px',
			'height_for_min_600'        => '',
			'height_for_min_320'        => '400px',
		);

		$carbon = Fixtures::slider( array() );
		foreach ( $fields as $name => $value ) {
			$cf_value = in_array( $name, array( 'use_default_image_size', 'slider_pagination', 'slider_arrow', 'hide_title', 'hide_button' ), true ) ? ( 'yes' === $value ) : $value;
			carbon_set_post_meta( $carbon, $name, $cf_value );
		}
		$ours   = Fixtures::slider( array() );
		$errors = $this->save( $ours, $fields );

		$this->assert_same( array(), $errors, 'no errors' );
		$this->assert_same( Fixtures::meta( $carbon ), Fixtures::meta( $ours ), 'raw rows identical to Carbon Fields' );
		$this->assert_same( count( Fixtures::meta( $carbon ) ), count( Fixtures::meta( $ours ) ), 'row count' );

		$empty_cf = Fixtures::slider( array() );
		carbon_set_post_meta( $empty_cf, 'category_slider', array() );
		$empty_ours = Fixtures::slider( array() );
		$this->save( $empty_ours, array( 'category_slider' => array() ) );
		$this->assert_same( Fixtures::meta( $empty_cf ), Fixtures::meta( $empty_ours ), 'empty repeater marker identical' );
		$this->assert_same( array( '_category_slider|||0|_empty' => '' ), Fixtures::meta( $empty_ours ), 'empty marker row' );
	}

	/**
	 * Omitted fields are kept; a type switch only changes the type.
	 *
	 * @return void
	 */
	public function test_omitted_fields_and_type_switch_preserve_values() {
		$id     = Fixtures::slider(
			array(
				'_select_slider_type'                      => 'category_slider',
				'_category_layout'                         => 'grid',
				'_use_default_image_size'                  => '',
				'_image_width'                             => '640',
				'_image_height'                            => '480',
				'_select_image_size'                       => 'large',
				'_height_for_min_992'                      => '600px',
				'_category_slider|||0|value'               => '_',
				'_category_slider|select_category|0|0|value' => Fixtures::CAT_AVAILABLE,
				'_category_slider|category_image|0|0|value' => '12',
				'_slider_item|||0|value'                   => '_',
				'_slider_item|main_slider_image|0|0|value' => '13',
				'_slider_item|slider_title|0|0|value'      => '_',
				'_slider_item|slider_title:main_slider_title|0:0|0|value' => 'hidden layer',
			)
		);
		$before = Fixtures::meta( $id );

		$this->assert_same( array(), $this->save( $id, array( 'select_slider_type' => 'main_slider' ) ), 'switch to main' );
		$after = Fixtures::meta( $id );
		$this->assert_same( 'main_slider', $after['_select_slider_type'], 'type switched' );
		unset( $before['_select_slider_type'], $after['_select_slider_type'] );
		$this->assert_same( $before, $after, 'everything else untouched' );

		$this->save( $id, array( 'select_slider_type' => 'category_slider' ) );
		$this->save( $id, array() );
		$final = Fixtures::meta( $id );
		unset( $final['_select_slider_type'] );
		$this->assert_same( $before, $final, 'switch back + empty save keep all values (incl. image size/width/height)' );
	}

	/**
	 * Explicit empty values clear; a missing button text keeps reading as the default.
	 *
	 * @return void
	 */
	public function test_explicit_empty_and_missing_values() {
		$repo = new Slider_Repository();
		$id   = Fixtures::slider(
			array(
				'_category_slider|||0|value' => '_',
				'_slider_arrow'              => 'yes',
			)
		);
		$this->save( $id, array( 'select_perview' => '4' ) );
		$this->assert_same( 'Shop', $repo->get_compat( $id, 'category_button_text' ), 'missing stays default' );
		$this->assert_true( ! array_key_exists( '_category_button_text', Fixtures::meta( $id ) ), 'no default written' );

		$this->save(
			$id,
			array(
				'category_button_text' => '',
				'slider_arrow'         => false,
				'category_slider'      => array(),
			)
		);
		$meta = Fixtures::meta( $id );
		$this->assert_same( '', $meta['_category_button_text'], 'explicit empty stored' );
		$this->assert_same( '', $repo->get_compat( $id, 'category_button_text' ), 'explicit empty reads empty' );
		$this->assert_same( '', $meta['_slider_arrow'], 'checkbox cleared' );
		$this->assert_same( '', $meta['_category_slider|||0|_empty'], 'repeater cleared to empty marker' );
		$this->assert_true( ! isset( $meta['_category_slider|||0|value'] ), 'old row removed' );
	}

	/**
	 * Invalid values are reported and never overwrite stored data.
	 *
	 * @return void
	 */
	public function test_invalid_values_keep_stored_data() {
		$id     = Fixtures::slider(
			array(
				'_select_perview'            => '5',
				'_slider_arrow'              => 'yes',
				'_category_button_text'      => 'Keep',
				'_category_slider|||0|value' => '_',
				'_category_slider|select_category|0|0|value' => Fixtures::CAT_AVAILABLE,
			)
		);
		$before = Fixtures::meta( $id );
		$errors = $this->save(
			$id,
			array(
				'select_perview'       => '9',
				'slider_arrow'         => 'maybe',
				'category_button_text' => array( 'x' ),
				'select_slider_type'   => true,
				'category_slider'      => array( 'not-a-row' ),
				'not_a_field'          => 'x',
				'_category_slider'     => 'x',
			)
		);
		$this->assert_same( $before, Fixtures::meta( $id ), 'nothing changed' );
		$this->assert_same( array( 'select_perview:invalid_option', 'slider_arrow:invalid_value', 'category_button_text:invalid_type', 'select_slider_type:invalid_type', 'category_slider.0:invalid_row', 'not_a_field:unknown_field', '_category_slider:unknown_field' ), $this->codes( $errors ), 'errors' );

		$this->save( $id, array( 'category_slider' => array( 'a' => array() ) ) );
		$this->assert_same( $before, Fixtures::meta( $id ), 'non-list repeater rejected' );
	}

	/**
	 * Unavailable category slugs survive; only an explicit clear removes them.
	 *
	 * @return void
	 */
	public function test_unavailable_category_preservation() {
		$row = array(
			'_category_slider|||0|value'                 => '_',
			'_category_slider|select_category|0|0|value' => 'ghost-slug',
			'_category_slider|category_image|0|0|value'  => '11',
		);
		$key = '_category_slider|select_category|0|0|value';

		$id = Fixtures::slider( $row );
		$this->assert_same( array(), $this->save( $id, array( 'category_slider' => array( array( '_source' => 0 ) ) ) ), 'omitted selector, with source' );
		$this->assert_same( 'ghost-slug', Fixtures::meta( $id )[ $key ], 'omitted keeps slug' );
		$this->assert_same( '11', Fixtures::meta( $id )['_category_slider|category_image|0|0|value'], 'omitted image kept' );

		$this->save(
			$id,
			array(
				'category_slider' => array(
					array(
						'_source'         => 0,
						'select_category' => 'ghost-slug',
					),
				),
			)
		);
		$this->assert_same( 'ghost-slug', Fixtures::meta( $id )[ $key ], 'resubmitted unavailable slug kept' );

		$errors = $this->save(
			$id,
			array(
				'category_slider' => array(
					array(
						'_source'         => 0,
						'select_category' => 'other-ghost',
					),
				),
			)
		);
		$this->assert_same( array( 'category_slider.0.select_category:invalid_option' ), $this->codes( $errors ), 'different unavailable slug rejected' );
		$this->assert_same( 'ghost-slug', Fixtures::meta( $id )[ $key ], 'rejected change keeps slug' );

		$this->save(
			$id,
			array(
				'category_slider' => array(
					array(
						'_source'         => 0,
						'select_category' => Fixtures::CAT_EMPTY,
					),
				),
			)
		);
		$this->assert_same( 'ghost-slug', Fixtures::meta( $id )[ $key ], 'empty category not selectable' );

		$this->save(
			$id,
			array(
				'category_slider' => array(
					array(
						'_source'         => 0,
						'select_category' => '',
					),
				),
			)
		);
		$this->assert_same( '', Fixtures::meta( $id )[ $key ], 'explicit clear' );

		$id2 = Fixtures::slider( $row );
		$this->save( $id2, array( 'category_slider' => array( array( 'select_category' => 'ghost-slug' ) ) ) );
		$this->assert_same( '', Fixtures::meta( $id2 )[ $key ], 'unavailable slug without source is not accepted' );

		$id3 = Fixtures::slider( $row );
		$this->save( $id3, array( 'category_slider' => array() ) );
		$this->assert_true( ! isset( Fixtures::meta( $id3 )[ $key ] ), 'explicit row removal deletes it' );

		$id4 = Fixtures::slider( $row );
		$this->save(
			$id4,
			array(
				'category_slider' => array(
					array(
						'_source'         => 0,
						'select_category' => Fixtures::CAT_AVAILABLE,
					),
				),
			)
		);
		$this->assert_same( Fixtures::CAT_AVAILABLE, Fixtures::meta( $id4 )[ $key ], 'replaced by an available category' );
	}

	/**
	 * Reorder, remove and nested repeaters keep contiguous Carbon Fields indexes and carry stored values.
	 *
	 * @return void
	 */
	public function test_repeater_reorder_remove_and_nested() {
		$id = Fixtures::slider(
			array(
				'_slider_item|||0|value'                   => '_',
				'_slider_item|||1|value'                   => '_',
				'_slider_item|||2|value'                   => '_',
				'_slider_item|main_slider_image|0|0|value' => '10',
				'_slider_item|main_slider_image|1|0|value' => '11',
				'_slider_item|main_slider_image|2|0|value' => '12',
				'_slider_item|slider_title|0|0|value'      => '_',
				'_slider_item|slider_title:main_slider_title|0:0|0|value' => 'A0',
				'_slider_item|slider_title:select_slider_animation|0:0|0|value' => 'fadeIn',
				'_slider_item|slider_title|1|0|_empty'     => '',
				'_slider_item|slider_title|2|0|value'      => '_',
				'_slider_item|slider_title|2|1|value'      => '_',
				'_slider_item|slider_title:main_slider_title|2:0|0|value' => 'C0',
				'_slider_item|slider_title:main_slider_title|2:1|0|value' => 'C1',
				'_some_other_plugin'                       => 'untouched',
				'_SLIDER_ITEM|||0|value'                   => 'not ours',
			)
		);
		// Reorder: [2, 0], remove 1; within row 2 swap its layers and edit one.
		$errors = $this->save(
			$id,
			array(
				'slider_item' => array(
					array(
						'_source'      => 2,
						'slider_title' => array(
							array( '_source' => 1 ),
							array(
								'_source'           => 0,
								'main_slider_title' => 'C0 edited',
							),
						),
					),
					array( '_source' => 0 ),
				),
			)
		);
		$this->assert_same( array(), $errors, 'no errors' );
		$meta     = Fixtures::meta( $id );
		$expected = array(
			'_SLIDER_ITEM|||0|value'                   => 'not ours',
			'_some_other_plugin'                       => 'untouched',
			'_slider_item|main_slider_image|0|0|value' => '12',
			'_slider_item|main_slider_image|1|0|value' => '10',
			'_slider_item|slider_title:animation_delay|0:0|0|value' => '',
			'_slider_item|slider_title:animation_delay|0:1|0|value' => '',
			'_slider_item|slider_title:animation_delay|1:0|0|value' => '',
			'_slider_item|slider_title:animation_duration|0:0|0|value' => '',
			'_slider_item|slider_title:animation_duration|0:1|0|value' => '',
			'_slider_item|slider_title:animation_duration|1:0|0|value' => '',
			'_slider_item|slider_title:main_slider_title|0:0|0|value' => 'C1',
			'_slider_item|slider_title:main_slider_title|0:1|0|value' => 'C0 edited',
			'_slider_item|slider_title:main_slider_title|1:0|0|value' => 'A0',
			'_slider_item|slider_title:select_slider_animation|0:0|0|value' => 'none',
			'_slider_item|slider_title:select_slider_animation|0:1|0|value' => 'none',
			'_slider_item|slider_title:select_slider_animation|1:0|0|value' => 'fadeIn',
			'_slider_item|slider_title|0|0|value'      => '_',
			'_slider_item|slider_title|0|1|value'      => '_',
			'_slider_item|slider_title|1|0|value'      => '_',
			'_slider_item|||0|value'                   => '_',
			'_slider_item|||1|value'                   => '_',
		);
		ksort( $expected, SORT_STRING );
		$this->assert_same( $expected, $meta, 'exact rows after reorder/remove/nested edit' );

		$this->save(
			$id,
			array(
				'slider_item' => array(
					array(
						'_source'      => 1,
						'slider_title' => array(),
					),
				),
			)
		);
		$meta = Fixtures::meta( $id );
		$this->assert_same( '', $meta['_slider_item|slider_title|0|0|_empty'], 'nested empty marker' );
		$this->assert_same( '10', $meta['_slider_item|main_slider_image|0|0|value'], 'source image carried' );

		$before = Fixtures::meta( $id );
		$errors = $this->save( $id, array( 'slider_item' => array( array( '_source' => 7 ) ) ) );
		$this->assert_same( array( 'slider_item.0._source:invalid_source' ), $this->codes( $errors ), 'out-of-range source reported' );
		$this->assert_same( $before, Fixtures::meta( $id ), 'out-of-range source rejects the whole repeater' );
	}

	/**
	 * Image IDs: validated, stored as strings, kept when stale, cleared without deleting the attachment.
	 *
	 * @return void
	 */
	public function test_image_ids() {
		$img = Fixtures::attachment();
		$pdf = Fixtures::attachment( false );
		$id  = Fixtures::slider(
			array(
				'_slider_item|||0|value'                   => '_',
				'_slider_item|main_slider_image|0|0|value' => '999999',
			)
		);
		$key = '_slider_item|main_slider_image|0|0|value';

		$this->save( $id, array( 'slider_item' => array( array( '_source' => 0 ) ) ) );
		$this->assert_same( '999999', Fixtures::meta( $id )[ $key ], 'stale ID kept when omitted' );
		$this->save(
			$id,
			array(
				'slider_item' => array(
					array(
						'_source'           => 0,
						'main_slider_image' => '999999',
					),
				),
			)
		);
		$this->assert_same( '999999', Fixtures::meta( $id )[ $key ], 'stale ID kept when resubmitted' );

		$this->save(
			$id,
			array(
				'slider_item' => array(
					array(
						'_source'           => 0,
						'main_slider_image' => $img,
					),
				),
			)
		);
		$this->assert_same( (string) $img, Fixtures::meta( $id )[ $key ], 'int ID stored as string' );

		foreach ( array( $pdf, 123456789, '12abc', -5, array( 1 ) ) as $bad ) {
			$errors = $this->save(
				$id,
				array(
					'slider_item' => array(
						array(
							'_source'           => 0,
							'main_slider_image' => $bad,
						),
					),
				)
			);
			$this->assert_same( 1, count( $errors ), 'rejected ' . wp_json_encode( $bad ) );
			$this->assert_same( (string) $img, Fixtures::meta( $id )[ $key ], 'kept after ' . wp_json_encode( $bad ) );
		}

		$this->save(
			$id,
			array(
				'slider_item' => array(
					array(
						'_source'           => 0,
						'main_slider_image' => '',
					),
				),
			)
		);
		$this->assert_same( '', Fixtures::meta( $id )[ $key ], 'explicit removal' );
		$this->assert_true( 'attachment' === get_post_type( $img ), 'attachment itself not deleted' );
	}

	/**
	 * Unchanged values are kept byte-for-byte; new text is stored as typed; formatted fields are validated.
	 *
	 * @return void
	 */
	public function test_text_storage() {
		$id = Fixtures::slider( array( '_category_button_text' => 'Old <b>raw</b>' ) );
		$this->save( $id, array( 'category_button_text' => 'Old <b>raw</b>' ) );
		$this->assert_same( 'Old <b>raw</b>', Fixtures::meta( $id )['_category_button_text'], 'unchanged kept as-is' );
		$errors = $this->save(
			$id,
			array(
				'category_button_text' => 'New <script>x</script> text',
				'height_for_min_320'   => 450,
				'height_for_min_600'   => '450px',
				'slider_item'          => array( array( 'slider_title' => array( array( 'main_slider_title' => "a <b>b</b>\nc" ) ) ) ),
			)
		);
		$meta   = Fixtures::meta( $id );
		$this->assert_same( array( 'height_for_min_320:invalid_format' ), $this->codes( $errors ), 'unit-less height rejected' );
		$this->assert_same( 'New <script>x</script> text', $meta['_category_button_text'], 'new text stored literally' );
		$this->assert_same( "a <b>b</b>\nc", $meta['_slider_item|slider_title:main_slider_title|0:0|0|value'], 'new textarea stored literally, newline kept' );
		$this->assert_true( ! isset( $meta['_height_for_min_320'] ), 'rejected height not written' );
		$this->assert_same( '450px', $meta['_height_for_min_600'], 'valid height stored' );
	}

	/**
	 * Remove fixtures.
	 *
	 * @return void
	 */
	protected function tear_down() {
		wp_set_current_user( 0 );
		Fixtures::tear_down();
	}
}
