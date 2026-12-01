<?php
/**
 * Phase 3A.1 save contract tests: text policy, formats, repeater integrity, fingerprints, attachments, results.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Admin\Slider_Save_Handler;
use BSFW\Slider\Data\Slider_Normalizer;
use BSFW\Slider\Data\Slider_Repository;
use BSFW\Slider\Tests\Test_Case;

/**
 * Drives Slider_Save_Handler like post.php does and checks stored rows, statuses and result records.
 */
class Contract_Test extends Test_Case {

	/**
	 * Meta key whose insertion is made to fail (`` = none).
	 *
	 * @var string
	 */
	public $fail_insert_key = '';

	/**
	 * Whether meta deletion is made to fail.
	 *
	 * @var bool
	 */
	public $fail_delete = false;

	/**
	 * Meta key whose stored value is tampered with after insertion (`` = none).
	 *
	 * @var string
	 */
	public $tamper_key = '';

	/**
	 * Images created for the base slider.
	 *
	 * @var array
	 */
	private $images = array();

	/**
	 * Build a slashed request like `$_POST`, authenticated as $user with a valid core post nonce.
	 *
	 * Fingerprints are those a form built now would carry, unless `$payload` sets `fingerprints` (then the fields
	 * are sent exactly as given).
	 *
	 * @param int   $id      Post ID.
	 * @param int   $user    User ID.
	 * @param array $fields  Payload fields.
	 * @param array $payload Payload overrides.
	 * @param array $extra   Request overrides.
	 *
	 * @return array
	 */
	private function request( $id, $user, array $fields, array $payload = array(), array $extra = array() ) {
		wp_set_current_user( $user );
		$fingerprints = array();
		if ( ! array_key_exists( 'fingerprints', $payload ) ) {
			list( $fields, $fingerprints ) = Fixtures::fingerprinted( $id, $fields );
		}
		$body    = array_merge(
			array(
				'version'      => Slider_Save_Handler::PAYLOAD_VERSION,
				'fields'       => $fields,
				'fingerprints' => $fingerprints,
			),
			$payload
		);
		$request = array(
			'post_ID'                          => (string) $id,
			'_wpnonce'                         => wp_create_nonce( 'update-post_' . $id ),
			Slider_Save_Handler::PAYLOAD_FIELD => wp_json_encode( $body ),
		);

		return wp_slash( array_merge( $request, $extra ) );
	}

	/**
	 * Run handle() for one request.
	 *
	 * @param int   $id      Post ID.
	 * @param int   $user    User ID.
	 * @param array $fields  Payload fields.
	 * @param array $payload Payload overrides.
	 * @param array $extra   Request overrides.
	 *
	 * @return array
	 */
	private function handle( $id, $user, array $fields, array $payload = array(), array $extra = array() ) {
		return ( new Slider_Save_Handler() )->handle( $id, $this->request( $id, $user, $fields, $payload, $extra ) );
	}

	/**
	 * Run save() like the `save_post_bs_slider` hook, with the request in `$_POST`.
	 *
	 * @param int                      $id      Post ID.
	 * @param array                    $request Request.
	 * @param Slider_Save_Handler|null $handler Handler (new when null).
	 *
	 * @return string Request ID put on the redirect (`` when none).
	 */
	private function post( $id, array $request, $handler = null ) {
		$handler = $handler ? $handler : new Slider_Save_Handler();
		$saved   = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_POST   = $request;
		try {
			$handler->save( $id );
		} finally {
			$_POST = $saved;
		}

		return $this->request_id( $handler, $id );
	}

	/**
	 * Request ID a handler puts on the post-save redirect of a post.
	 *
	 * @param Slider_Save_Handler $handler Handler.
	 * @param int                 $id      Post ID.
	 *
	 * @return string
	 */
	private function request_id( $handler, $id ) {
		$query = array();
		wp_parse_str( (string) wp_parse_url( $handler->redirect_location( 'https://example.test/wp-admin/post.php?post=' . $id . '&action=edit&message=1', $id ), PHP_URL_QUERY ), $query );

		return isset( $query[ Slider_Save_Handler::RESULT_QUERY_ARG ] ) ? $query[ Slider_Save_Handler::RESULT_QUERY_ARG ] : '';
	}

	/**
	 * Every meta row of a post as `meta_id:key => raw value` (edit locks excluded). Identical before and after
	 * means no row was deleted, inserted or changed.
	 *
	 * @param int $id Post ID.
	 *
	 * @return array
	 */
	private function snapshot( $id ) {
		global $wpdb;
		$rows = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id ASC", $id ) ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( 0 !== strpos( $row->meta_key, '_edit_' ) ) {
				$rows[ $row->meta_id . ':' . $row->meta_key ] = $row->meta_value;
			}
		}

		return $rows;
	}

	/**
	 * Snapshot rows of one root field.
	 *
	 * @param int    $id   Post ID.
	 * @param string $root Root field name.
	 *
	 * @return array
	 */
	private function rows_of( $id, $root ) {
		$rows = array();
		foreach ( $this->snapshot( $id ) as $key => $value ) {
			if ( false !== strpos( $key, ':_' . $root ) ) {
				$rows[ $key ] = $value;
			}
		}

		return $rows;
	}

	/**
	 * Raw stored value of a meta key (latest row), or null.
	 *
	 * @param int    $id  Post ID.
	 * @param string $key Meta key.
	 *
	 * @return string|null
	 */
	private function raw( $id, $key ) {
		$rows = $this->snapshot( $id );
		$hit  = null;
		foreach ( $rows as $id_key => $value ) {
			if ( substr( $id_key, strpos( $id_key, ':' ) + 1 ) === $key ) {
				$hit = $value;
			}
		}

		return $hit;
	}

	/**
	 * Error codes as `field:code`.
	 *
	 * @param array $result Result.
	 *
	 * @return array
	 */
	private function codes( array $result ) {
		$codes = array();
		foreach ( $result['errors'] as $error ) {
			$codes[] = $error['field'] . ':' . $error['code'];
		}

		return $codes;
	}

	/**
	 * A main slider written through the handler: slides [img0: A0,A1], [img1: none], [img2: C0].
	 *
	 * @param int $admin Administrator.
	 *
	 * @return int
	 */
	private function base_slider( $admin ) {
		if ( empty( $this->images ) ) {
			$this->images = array( Fixtures::attachment(), Fixtures::attachment(), Fixtures::attachment(), Fixtures::attachment() );
		}
		$id     = Fixtures::slider( array(), $admin );
		$result = $this->handle(
			$id,
			$admin,
			array(
				'slider_item' => array(
					array(
						'main_slider_image' => $this->images[0],
						'slider_title'      => array(
							array( 'main_slider_title' => 'A0' ),
							array( 'main_slider_title' => 'A1' ),
						),
					),
					array(
						'main_slider_image' => $this->images[1],
						'slider_title'      => array(),
					),
					array(
						'main_slider_image' => $this->images[2],
						'slider_title'      => array( array( 'main_slider_title' => 'C0' ) ),
					),
				),
			)
		);
		$this->assert_same( 'success', $result['status'], 'base slider written' );

		return $id;
	}

	/**
	 * Compact view of the slides: `image#|titles`, image# being the index in $this->images (`-` when empty).
	 *
	 * @param int $id Post ID.
	 *
	 * @return array
	 */
	private function slides( $id ) {
		$out = array();
		foreach ( ( new Slider_Repository() )->get( $id, 'slider_item' ) as $row ) {
			$titles = array();
			foreach ( $row['slider_title'] as $layer ) {
				$titles[] = $layer['main_slider_title'];
			}
			$image = array_search( (int) $row['main_slider_image'], $this->images, true );
			$out[] = ( false === $image ? '-' : $image ) . '|' . implode( ',', $titles );
		}

		return $out;
	}

	/**
	 * Text and textarea values are stored as typed (UTF-8 checked, control characters removed).
	 *
	 * @return void
	 */
	public function test_text_policy() {
		$admin = Fixtures::user( 'administrator' );
		$id    = $this->base_slider( $admin );
		$cases = array(
			'I <3 shoes'                       => array( 'I <3 shoes', 'I <3 shoes' ),
			'2 < 4'                            => array( '2 < 4', '2 < 4' ),
			'A & B'                            => array( 'A & B', 'A & B' ),
			'%41%42'                           => array( '%41%42', '%41%42' ),
			'He said "hi" & it\'s <b>bold</b>' => array( 'He said "hi" & it\'s <b>bold</b>', 'He said "hi" & it\'s <b>bold</b>' ),
			'Ünïcödé 日本語 🎉'                    => array( 'Ünïcödé 日本語 🎉', 'Ünïcödé 日本語 🎉' ),
			"L1\nL2\tT"                        => array( "L1 L2\tT", "L1\nL2\tT" ),
			"a\r\nb\rc"                        => array( 'a b c', "a\nb\nc" ),
			"nul\0byte\x07bell\x1besc\x7fdel"  => array( 'nulbytebellescdel', 'nulbytebellescdel' ),
			"c1\u{0085}x\u{009F}y"             => array( 'c1xy', 'c1xy' ),
			'  padded  '                       => array( '  padded  ', '  padded  ' ),
			'<script>alert(1)</script>'        => array( '<script>alert(1)</script>', '<script>alert(1)</script>' ),
			's:4:"b:1;";'                      => array( 's:4:"b:1;";', 's:4:"b:1;";' ),
		);
		foreach ( $cases as $input => $expected ) {
			$result = $this->handle(
				$id,
				$admin,
				array(
					'category_button_text' => $input,
					'slider_item'          => array(
						array(
							'_source'      => 0,
							'slider_title' => array(
								array(
									'_source'           => 0,
									'main_slider_title' => $input,
								),
								array( '_source' => 1 ),
							),
						),
						array( '_source' => 1 ),
						array( '_source' => 2 ),
					),
				)
			);
			$label  = wp_json_encode( $input );
			$this->assert_same( 'success', $result['status'], $label . ' status' );
			$this->assert_same( $expected[0], $this->raw( $id, '_category_button_text' ), $label . ' text raw' );
			$this->assert_same( $expected[1], $this->raw( $id, '_slider_item|slider_title:main_slider_title|0:0|0|value' ), $label . ' textarea raw' );
			$this->assert_same( $expected[0], ( new Slider_Repository() )->get_compat( $id, 'category_button_text' ), $label . ' reads back as typed' );
		}

		$before = $this->snapshot( $id );
		$result = $this->handle( $id, $admin, array( 'category_button_text' => 'b:1;' ) );
		$this->assert_same( array( 'category_button_text:invalid_value' ), $this->codes( $result ), 'serialized-looking text that cannot round-trip is rejected' );
		$this->assert_same( $before, $this->snapshot( $id ), 'rejected text leaves rows untouched' );

		$body   = '{"version":' . Slider_Save_Handler::PAYLOAD_VERSION . ',"fields":{"category_button_text":"bad' . "\xC3\x28" . '"}}';
		$result = ( new Slider_Save_Handler() )->handle( $id, wp_slash( array_merge( $this->request( $id, $admin, array() ), array( Slider_Save_Handler::PAYLOAD_FIELD => $body ) ) ) );
		$this->assert_same( array( ':malformed_payload' ), $this->codes( $result ), 'invalid UTF-8 JSON rejected' );
		$normalized = ( new Slider_Normalizer() )->normalize( $id, array( 'category_button_text' => "bad\xC3\x28" ) );
		$this->assert_same(
			array(
				'values' => array(),
				'errors' => array(
					array(
						'field' => 'category_button_text',
						'code'  => 'invalid_encoding',
					),
				),
			),
			$normalized,
			'invalid UTF-8 rejected by the normalizer'
		);
		wp_set_current_user( 0 );
	}

	/**
	 * Unchanged legacy values are kept byte-for-byte, including serialized-looking text that used to grow.
	 *
	 * @return void
	 */
	public function test_unchanged_legacy_values() {
		$admin  = Fixtures::user( 'administrator' );
		$legacy = array(
			'_category_button_text' => 'Old <b>raw</b> & I <3 "q" %41 &lt;',
			'_height_for_min_320'   => '500px} body{display:none',
			'_height_for_min_600'   => '600',
			'_image_width'          => "x\x01y",
		);
		$id     = Fixtures::slider( $legacy, $admin );
		add_post_meta( $id, '_image_height', 'b:1;' );
		$this->assert_same( 's:4:"b:1;";', $this->raw( $id, '_image_height' ), 'fixture: WordPress stored the wrapped form' );
		$repository = new Slider_Repository();
		$fields     = array();
		foreach ( array( 'category_button_text', 'height_for_min_320', 'height_for_min_600', 'image_width', 'image_height' ) as $name ) {
			$fields[ $name ] = $repository->get( $id, $name );
		}
		$before = $this->snapshot( $id );
		for ( $i = 0; $i < 3; $i++ ) {
			$result = $this->handle( $id, $admin, $fields );
			$this->assert_same( 'success', $result['status'], 'resubmission ' . $i );
		}
		$this->assert_same( array_values( $before ), array_values( $this->snapshot( $id ) ), 'raw values byte-identical after 3 resubmissions' );
		wp_set_current_user( 0 );
	}

	/**
	 * CSS heights and animation timings: strict formats for new values; stored values never altered.
	 *
	 * @return void
	 */
	public function test_css_and_time_formats() {
		$admin = Fixtures::user( 'administrator' );
		$id    = $this->base_slider( $admin );
		foreach ( array( '750px', '12.5vh', '10vw', '2em', '1.5rem', '50%', '0px', '' ) as $valid ) {
			$result = $this->handle( $id, $admin, array( 'height_for_min_992' => $valid ) );
			$this->assert_same( 'success', $result['status'], 'height ' . $valid );
			$this->assert_same( $valid, $this->raw( $id, '_height_for_min_992' ), 'height stored ' . $valid );
		}
		$this->handle( $id, $admin, array( 'height_for_min_992' => '640px' ) );
		$invalid = array( '500px} body{display:none', '450', 450, ' 450px', '450px ', "450px\n", '450PX', '-5px', '1e3px', '.5px', '5.px', 'calc(100%)', '450 px', '450px;', '٤٥٠px', array( '450px' ), true );
		foreach ( $invalid as $bad ) {
			$before = $this->snapshot( $id );
			$result = $this->handle( $id, $admin, array( 'height_for_min_992' => $bad ) );
			$this->assert_same( 'saved_with_errors', $result['status'], 'height rejected ' . wp_json_encode( $bad ) );
			$this->assert_true( in_array( $this->codes( $result )[0], array( 'height_for_min_992:invalid_format', 'height_for_min_992:invalid_type' ), true ), 'height code ' . wp_json_encode( $bad ) );
			$this->assert_same( $before, $this->snapshot( $id ), 'height unchanged after ' . wp_json_encode( $bad ) );
		}

		foreach ( array( '1s', '0.5s', '300ms', '2.25s', '' ) as $valid ) {
			$result = $this->handle(
				$id,
				$admin,
				$this->layer_change(
					array(
						'animation_duration' => $valid,
						'animation_delay'    => $valid,
					)
				)
			);
			$this->assert_same( 'success', $result['status'], 'time ' . $valid );
			$this->assert_same( $valid, $this->raw( $id, '_slider_item|slider_title:animation_duration|0:0|0|value' ), 'duration stored ' . $valid );
			$this->assert_same( $valid, $this->raw( $id, '_slider_item|slider_title:animation_delay|0:0|0|value' ), 'delay stored ' . $valid );
		}
		$this->handle(
			$id,
			$admin,
			$this->layer_change(
				array(
					'animation_duration' => '1s',
					'animation_delay'    => '200ms',
				)
			)
		);
		foreach ( array( '1', '1 s', '1sec', '-1s', '1s;', "1s'><script>", '1m', '1S', "1s\n", '.5s' ) as $bad ) {
			$result = $this->handle(
				$id,
				$admin,
				$this->layer_change(
					array(
						'animation_duration' => $bad,
						'animation_delay'    => $bad,
					)
				)
			);
			$this->assert_same( array( 'slider_item.0.slider_title.0.animation_duration:invalid_format', 'slider_item.0.slider_title.0.animation_delay:invalid_format' ), $this->codes( $result ), 'time rejected ' . wp_json_encode( $bad ) );
			$this->assert_same( '1s', $this->raw( $id, '_slider_item|slider_title:animation_duration|0:0|0|value' ), 'duration kept after ' . wp_json_encode( $bad ) );
			$this->assert_same( '200ms', $this->raw( $id, '_slider_item|slider_title:animation_delay|0:0|0|value' ), 'delay kept after ' . wp_json_encode( $bad ) );
		}
		wp_set_current_user( 0 );
	}

	/**
	 * Payload changing children of the first layer of the first slide; every other row kept by `_source`.
	 *
	 * @param array $children Changed children.
	 *
	 * @return array
	 */
	private function layer_change( array $children ) {
		return array(
			'slider_item' => array(
				array(
					'_source'      => 0,
					'slider_title' => array(
						array_merge( array( '_source' => 0 ), $children ),
						array( '_source' => 1 ),
					),
				),
				array( '_source' => 1 ),
				array( '_source' => 2 ),
			),
		);
	}

	/**
	 * Legitimate repeater operations.
	 *
	 * @return void
	 */
	public function test_repeater_operations() {
		$admin = Fixtures::user( 'administrator' );
		$new   = array(
			'main_slider_image' => 0,
			'slider_title'      => array( array( 'main_slider_title' => 'N0' ) ),
		);
		$cases = array(
			'unchanged'         => array( array( array( '_source' => 0 ), array( '_source' => 1 ), array( '_source' => 2 ) ), array( '0|A0,A1', '1|', '2|C0' ) ),
			'string source'     => array( array( array( '_source' => '0' ), array( '_source' => '1' ), array( '_source' => '2' ) ), array( '0|A0,A1', '1|', '2|C0' ) ),
			'reorder'           => array( array( array( '_source' => 2 ), array( '_source' => 0 ), array( '_source' => 1 ) ), array( '2|C0', '0|A0,A1', '1|' ) ),
			'remove first'      => array( array( array( '_source' => 1 ), array( '_source' => 2 ) ), array( '1|', '2|C0' ) ),
			'remove middle'     => array( array( array( '_source' => 0 ), array( '_source' => 2 ) ), array( '0|A0,A1', '2|C0' ) ),
			'remove last'       => array( array( array( '_source' => 0 ), array( '_source' => 1 ) ), array( '0|A0,A1', '1|' ) ),
			'add new'           => array( array( array( '_source' => 0 ), array( '_source' => 1 ), array( '_source' => 2 ), $new ), array( '0|A0,A1', '1|', '2|C0', '-|N0' ) ),
			'mixed'             => array( array( $new, array( '_source' => 0 ), $new, array( '_source' => 2 ) ), array( '-|N0', '0|A0,A1', '-|N0', '2|C0' ) ),
			'nested reorder'    => array(
				array(
					array(
						'_source'      => 0,
						'slider_title' => array( array( '_source' => 1 ), array( '_source' => 0 ) ),
					),
				),
				array( '0|A1,A0' ),
			),
			'nested add+remove' => array(
				array(
					array(
						'_source'      => 0,
						'slider_title' => array( array( 'main_slider_title' => 'X' ), array( '_source' => 1 ) ),
					),
				),
				array( '0|X,A1' ),
			),
		);
		foreach ( $cases as $label => $case ) {
			$id     = $this->base_slider( $admin );
			$result = $this->handle( $id, $admin, array( 'slider_item' => $case[0] ) );
			$this->assert_same( 'success', $result['status'], $label . ' status' );
			$this->assert_same( $case[1], $this->slides( $id ), $label . ' slides' );
		}

		$id     = $this->base_slider( $admin );
		$before = Fixtures::meta( $id );
		$this->handle( $id, $admin, array( 'slider_item' => array( array( '_source' => 0 ), array( '_source' => 1 ), array( '_source' => 2 ) ) ) );
		$this->assert_same( $before, Fixtures::meta( $id ), 'unchanged sources rewrite identical rows' );

		$this->handle(
			$id,
			$admin,
			array(
				'slider_item' => array(
					array(
						'_source'      => 0,
						'slider_title' => array(),
					),
					array( '_source' => 1 ),
					array( '_source' => 2 ),
				),
			)
		);
		$this->assert_same( '', $this->raw( $id, '_slider_item|slider_title|0|0|_empty' ), 'empty nested repeater marker' );
		$this->handle( $id, $admin, array( 'slider_item' => array() ) );
		$this->assert_same( array( '_slider_item|||0|_empty' => '' ), Fixtures::meta( $id ), 'empty root repeater marker only' );
		wp_set_current_user( 0 );
	}

	/**
	 * Invalid sources, malformed rows and fingerprint problems reject the whole root repeater without touching a row.
	 *
	 * @return void
	 */
	public function test_repeater_rejections() {
		$admin = Fixtures::user( 'administrator' );
		$s     = '_source';
		$cases = array(
			'duplicate root'          => array( array( array( $s => 0 ), array( $s => 0 ) ), 'slider_item.1._source:duplicate_source' ),
			'duplicate root mixed'    => array( array( array( $s => 1 ), array( $s => '1' ) ), 'slider_item.1._source:duplicate_source' ),
			'duplicate nested'        => array(
				array(
					array(
						$s             => 0,
						'slider_title' => array( array( $s => 1 ), array( $s => 1 ) ),
					),
				),
				'slider_item.0.slider_title.1._source:duplicate_source',
			),
			'negative'                => array( array( array( $s => -1 ) ), 'slider_item.0._source:invalid_source' ),
			'float'                   => array( array( array( $s => 1.5 ) ), 'slider_item.0._source:invalid_source' ),
			'nonnumeric'              => array( array( array( $s => 'abc' ) ), 'slider_item.0._source:invalid_source' ),
			'leading zero'            => array( array( array( $s => '01' ) ), 'slider_item.0._source:invalid_source' ),
			'padded'                  => array( array( array( $s => '1 ' ) ), 'slider_item.0._source:invalid_source' ),
			'boolean'                 => array( array( array( $s => true ) ), 'slider_item.0._source:invalid_source' ),
			'null'                    => array( array( array( $s => null ) ), 'slider_item.0._source:invalid_source' ),
			'out of range'            => array( array( array( $s => 3 ) ), 'slider_item.0._source:invalid_source' ),
			'out of range string'     => array( array( array( $s => '9' ) ), 'slider_item.0._source:invalid_source' ),
			'nested other parent'     => array(
				array(
					array(
						$s             => 2,
						'slider_title' => array( array( $s => 1 ) ),
					),
				),
				'slider_item.0.slider_title.0._source:invalid_source',
			),
			'nested under new parent' => array( array( array( 'slider_title' => array( array( $s => 0 ) ) ) ), 'slider_item.0.slider_title.0._source:invalid_source' ),
			'malformed root row'      => array( array( array( $s => 0 ), 'x' ), 'slider_item.1:invalid_row' ),
			'malformed nested row'    => array(
				array(
					array(
						$s             => 0,
						'slider_title' => array( 'x' ),
					),
				),
				'slider_item.0.slider_title.0:invalid_row',
			),
			'root not a list'         => array( array( 'a' => array( $s => 0 ) ), 'slider_item:invalid_type' ),
			'nested not a list'       => array(
				array(
					array(
						$s             => 0,
						'slider_title' => array( 'a' => array( $s => 0 ) ),
					),
				),
				'slider_item.0.slider_title:invalid_type',
			),
			'root a string'           => array( 'rows', 'slider_item:invalid_type' ),
		);
		foreach ( $cases as $label => $case ) {
			$id     = $this->base_slider( $admin );
			$before = $this->snapshot( $id );
			$result = $this->handle(
				$id,
				$admin,
				array(
					'slider_item'    => $case[0],
					'select_perview' => '4',
				)
			);
			$this->assert_same( 'saved_with_errors', $result['status'], $label . ' status' );
			$this->assert_same( array( $case[1] ), $this->codes( $result ), $label . ' code' );
			$this->assert_same( array( 'select_perview' ), $result['saved_fields'], $label . ' other fields still saved' );
			$after = $this->snapshot( $id );
			foreach ( $after as $key => $value ) {
				if ( false !== strpos( $key, ':_select_perview' ) ) {
					unset( $after[ $key ] );
				}
			}
			$this->assert_same( $before, $after, $label . ' repeater rows untouched (same meta IDs)' );
		}

		// JSON `1.0` decodes to a float (wp_json_encode() writes 1.0 as 1, so check the decoded form directly).
		$id         = $this->base_slider( $admin );
		$fields     = array( 'slider_item' => array( array( $s => 1.0 ) ) );
		$normalized = ( new Slider_Normalizer() )->normalize( $id, $fields, array( 'slider_item' => ( new Slider_Repository() )->fingerprint( $id, array( 'slider_item' ) ) ) );
		$this->assert_same(
			array(
				array(),
				array(
					array(
						'field' => 'slider_item.0._source',
						'code'  => 'invalid_source',
					),
				),
			),
			array( $normalized['values'], $normalized['errors'] ),
			'whole float source rejected'
		);
		wp_set_current_user( 0 );
	}

	/**
	 * Root and nested fingerprints: required, well-formed, current and bound to post, path and parent row.
	 *
	 * @return void
	 */
	public function test_fingerprints() {
		$admin      = Fixtures::user( 'administrator' );
		$id         = $this->base_slider( $admin );
		$repository = new Slider_Repository();
		$root       = $repository->fingerprint( $id, array( 'slider_item' ) );
		$nested0    = $repository->fingerprint( $id, array( 'slider_item', 'slider_title' ), array( 0 ) );
		$nested2    = $repository->fingerprint( $id, array( 'slider_item', 'slider_title' ), array( 2 ) );
		$rows       = array( array( '_source' => 0 ), array( '_source' => 1 ), array( '_source' => 2 ) );

		$this->assert_true( 1 === preg_match( '/^[0-9a-f]{64}$/D', $root ), 'fingerprint is 64 hex characters' );
		wp_cache_delete( $id, 'post_meta' );
		$this->assert_same( $root, ( new Slider_Repository() )->fingerprint( $id, array( 'slider_item' ) ), 'deterministic across instances and cache reloads' );
		$this->assert_true( $nested0 !== $nested2 && $nested0 !== $root, 'nested fingerprints differ per parent row' );
		add_post_meta( $id, '_unrelated_key', 'x' );
		add_post_meta( $id, '_SLIDER_ITEM|||9|value', 'not ours' );
		$this->handle( $id, $admin, array( 'category_slider' => array( array( 'select_category' => '' ) ) ) );
		$this->assert_same( $root, $repository->fingerprint( $id, array( 'slider_item' ) ), 'unaffected by unrelated meta, case variants and other repeaters' );
		$twin = $this->base_slider( $admin );
		$this->assert_true( $repository->fingerprint( $twin, array( 'slider_item' ) ) !== $repository->fingerprint( $id, array( 'slider_item' ) ), 'identical data on another post: different fingerprint' );

		$cases = array(
			'missing root'   => array( array(), 'slider_item:missing_fingerprint' ),
			'malformed root' => array( array( 'slider_item' => 'xyz' ), 'slider_item:invalid_fingerprint' ),
			'non-hex root'   => array( array( 'slider_item' => str_repeat( 'g', 64 ) ), 'slider_item:invalid_fingerprint' ),
			'uppercase root' => array( array( 'slider_item' => strtoupper( $root ) ), 'slider_item:invalid_fingerprint' ),
			'numeric root'   => array( array( 'slider_item' => 123 ), 'slider_item:invalid_fingerprint' ),
			'null root'      => array( array( 'slider_item' => null ), 'slider_item:missing_fingerprint' ),
			'other post'     => array( array( 'slider_item' => ( new Slider_Repository() )->fingerprint( $twin, array( 'slider_item' ) ) ), 'slider_item:stale_fingerprint' ),
			'other repeater' => array( array( 'slider_item' => $repository->fingerprint( $id, array( 'category_slider' ) ) ), 'slider_item:stale_fingerprint' ),
		);
		foreach ( $cases as $label => $case ) {
			$before = $this->snapshot( $id );
			$result = $this->handle( $id, $admin, array( 'slider_item' => $rows ), array( 'fingerprints' => $case[0] ) );
			$this->assert_same( array( $case[1] ), $this->codes( $result ), $label . ' code' );
			$this->assert_same( $before, $this->snapshot( $id ), $label . ' rows untouched' );
		}

		$nested_rows = array(
			array(
				'_source'      => 0,
				'slider_title' => array( array( '_source' => 0 ) ),
			),
		);
		$nested      = array(
			'missing nested'       => array( $nested_rows, 'slider_item.0.slider_title:missing_fingerprint' ),
			'nested of other row'  => array(
				array(
					array_merge(
						$nested_rows[0],
						array(
							'_source'       => 2,
							'_fingerprints' => array( 'slider_title' => $nested0 ),
						)
					),
				),
				'slider_item.0.slider_title:stale_fingerprint',
			),
			'fingerprints not map' => array( array( array_merge( $nested_rows[0], array( '_fingerprints' => 'x' ) ) ), 'slider_item.0._fingerprints:invalid_fingerprint' ),
			'unknown child'        => array( array( array_merge( $nested_rows[0], array( '_fingerprints' => array( 'main_slider_image' => $nested0 ) ) ) ), 'slider_item.0._fingerprints.main_slider_image:invalid_fingerprint' ),
			'on new parent'        => array(
				array(
					array(
						'_fingerprints' => array( 'slider_title' => $nested0 ),
						'slider_title'  => array(),
					),
				),
				'slider_item.0._fingerprints:invalid_fingerprint',
			),
		);
		foreach ( $nested as $label => $case ) {
			$before = $this->snapshot( $id );
			$result = $this->handle( $id, $admin, array( 'slider_item' => $case[0] ), array( 'fingerprints' => array( 'slider_item' => $repository->fingerprint( $id, array( 'slider_item' ) ) ) ) );
			$this->assert_same( array( $case[1] ), $this->codes( $result ), $label . ' code' );
			$this->assert_same( $before, $this->snapshot( $id ), $label . ' rows untouched' );
		}

		// Stale root: the form was built, then another save changed a nested layer.
		$stale_root   = $repository->fingerprint( $id, array( 'slider_item' ) );
		$stale_nested = $repository->fingerprint( $id, array( 'slider_item', 'slider_title' ), array( 0 ) );
		$other_nested = $repository->fingerprint( $id, array( 'slider_item', 'slider_title' ), array( 2 ) );
		$this->handle( $id, $admin, $this->layer_change( array( 'main_slider_title' => 'A0 changed elsewhere' ) ) );
		$this->assert_true( $stale_root !== $repository->fingerprint( $id, array( 'slider_item' ) ), 'nested change alters the root fingerprint' );
		$this->assert_same( $other_nested, $repository->fingerprint( $id, array( 'slider_item', 'slider_title' ), array( 2 ) ), 'nested change leaves other parents fingerprints' );
		$before = $this->snapshot( $id );
		$result = $this->handle( $id, $admin, array( 'slider_item' => array( array( '_source' => 1 ) ) ), array( 'fingerprints' => array( 'slider_item' => $stale_root ) ) );
		$this->assert_same( array( 'slider_item:stale_fingerprint' ), $this->codes( $result ), 'stale root rejected' );
		$this->assert_same( $before, $this->snapshot( $id ), 'stale root: rows untouched' );
		$result = $this->handle(
			$id,
			$admin,
			array(
				'slider_item' => array(
					array(
						'_source'       => 0,
						'_fingerprints' => array( 'slider_title' => $stale_nested ),
						'slider_title'  => array( array( '_source' => 1 ) ),
					),
				),
			),
			array( 'fingerprints' => array( 'slider_item' => $repository->fingerprint( $id, array( 'slider_item' ) ) ) )
		);
		$this->assert_same( array( 'slider_item.0.slider_title:stale_fingerprint' ), $this->codes( $result ), 'stale nested rejected' );
		$this->assert_same( $before, $this->snapshot( $id ), 'stale nested: rows untouched' );

		$result = $this->handle(
			$id,
			$admin,
			array( 'select_perview' => '4' ),
			array(
				'fingerprints' => array(
					'slider_item'    => 'x',
					'select_perview' => 'x',
				),
			)
		);
		$this->assert_same( array( 'fingerprints.select_perview:unknown_field' ), $this->codes( $result ), 'fingerprint of a non-repeater reported; unused repeater fingerprint ignored' );
		$result = $this->handle( $id, $admin, array( 'select_perview' => '4' ), array( 'fingerprints' => 'x' ) );
		$this->assert_same( array( ':malformed_payload' ), $this->codes( $result ), 'fingerprints not a map: rejected' );
		wp_set_current_user( 0 );
	}

	/**
	 * New attachment IDs need an image the user can read; stored IDs are kept.
	 *
	 * @return void
	 */
	public function test_attachment_authorization() {
		$admin       = Fixtures::user( 'administrator' );
		$author      = Fixtures::user( 'author' );
		$contributor = Fixtures::user( 'contributor' );
		wp_set_current_user( $admin );
		$images = array(
			'unattached'        => Fixtures::attachment(),
			'admin published'   => Fixtures::attachment( true, Fixtures::post( 'publish', $admin ) ),
			'admin draft'       => Fixtures::attachment( true, Fixtures::post( 'draft', $admin ) ),
			'admin private'     => Fixtures::attachment( true, Fixtures::post( 'private', $admin ) ),
			'author draft'      => Fixtures::attachment( true, Fixtures::post( 'draft', $author ) ),
			'contributor draft' => Fixtures::attachment( true, Fixtures::post( 'draft', $contributor ) ),
			'pdf'               => Fixtures::attachment( false ),
			'nonexistent'       => 999999999,
		);
		$ok     = 'ok';
		$deny   = 'forbidden_attachment';
		$bad    = 'invalid_attachment';
		$matrix = array(
			'admin'       => array( $admin, array( $ok, $ok, $ok, $ok, $ok, $ok, $bad, $bad ) ),
			'author'      => array( $author, array( $ok, $ok, $deny, $deny, $ok, $deny, $bad, $bad ) ),
			'contributor' => array( $contributor, array( $ok, $ok, $deny, $deny, $deny, $ok, $bad, $bad ) ),
		);
		foreach ( $matrix as $role => $row ) {
			wp_set_current_user( $admin );
			$keep = Fixtures::attachment();
			$id   = Fixtures::slider(
				array(
					'_category_slider|||0|value' => '_',
					'_category_slider|select_category|0|0|value' => '',
					'_category_slider|category_image|0|0|value' => (string) $keep,
				),
				$row[0]
			);
			$i    = 0;
			foreach ( $images as $label => $image ) {
				$result   = $this->handle(
					$id,
					$row[0],
					array(
						'category_slider' => array(
							array(
								'_source'        => 0,
								'category_image' => $image,
							),
						),
					)
				);
				$expected = $row[1][ $i++ ];
				$stored   = $this->raw( $id, '_category_slider|category_image|0|0|value' );
				if ( $ok === $expected ) {
					$this->assert_same( 'success', $result['status'], $role . ' ' . $label . ' accepted' );
					$this->assert_same( (string) $image, $stored, $role . ' ' . $label . ' stored' );
					$this->handle(
						$id,
						$row[0],
						array(
							'category_slider' => array(
								array(
									'_source'        => 0,
									'category_image' => $keep,
								),
							),
						)
					);
				} else {
					$this->assert_same( array( 'category_slider.0.category_image:' . $expected ), $this->codes( $result ), $role . ' ' . $label . ' rejected' );
					$this->assert_same( (string) $keep, $stored, $role . ' ' . $label . ' stored ID kept' );
				}
			}
			wp_delete_post( $keep, true );
			$result = $this->handle(
				$id,
				$row[0],
				array(
					'category_slider' => array(
						array(
							'_source'        => 0,
							'category_image' => $keep,
						),
					),
				)
			);
			$this->assert_same( 'success', $result['status'], $role . ' deleted stored image resubmitted' );
			$this->assert_same( (string) $keep, $this->raw( $id, '_category_slider|category_image|0|0|value' ), $role . ' deleted stored image kept' );
		}
		wp_set_current_user( 0 );
	}

	/**
	 * Result records: fresh per request, bound to request, user and post, read once, never stale.
	 *
	 * @return void
	 */
	public function test_result_lifecycle() {
		$editor = Fixtures::user( 'editor' );
		$other  = Fixtures::user( 'editor' );
		$author = Fixtures::user( 'author' );
		$id     = Fixtures::slider( array( '_select_perview' => '5' ), $editor );
		$id2    = Fixtures::slider( array( '_select_perview' => '5' ), $other );

		// 1. Success after a failed save: no stale errors.
		$failed = $this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '99' ) ) );
		$ok     = $this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '4' ) ) );
		$this->assert_true( '' !== $failed && '' !== $ok && $failed !== $ok, 'unique request IDs on the redirect' );
		$this->assert_same( null, Slider_Save_Handler::pull_result( $id, $failed ), 'earlier request result unavailable' );
		$record = Slider_Save_Handler::pull_result( $id, $ok );
		$this->assert_same( array( 'success', $ok, $id, $editor, array(), array( 'select_perview' ) ), array( $record['status'], $record['request_id'], $record['post_id'], $record['user_id'], $record['errors'], $record['saved_fields'] ), 'success record' );
		$this->assert_true( is_int( $record['timestamp'] ) && abs( time() - $record['timestamp'] ) < 60, 'timestamp' );
		$this->assert_same( null, Slider_Save_Handler::pull_result( $id, $ok ), 'read once' );

		$this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '99' ) ) );
		$this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '6' ) ) );
		$this->assert_same( array(), Slider_Save_Handler::pull_errors( $id ), 'pull_errors(): no stale errors after a success' );

		// 2. Failure after a success never reports success.
		$ok  = $this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '4' ) ) );
		$bad = $this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '5' ), array(), array( '_wpnonce' => 'bad' ) ) );
		$this->assert_same( null, Slider_Save_Handler::pull_result( $id, $ok ), 'earlier success replaced by the later request' );
		$this->assert_same( array( 'rejected', array( ':invalid_nonce' ) ), $this->status_codes( Slider_Save_Handler::pull_result( $id, $bad ) ), 'later failure reported' );

		// 3. Validation error with valid fields.
		$rid    = $this->post(
			$id,
			$this->request(
				$id,
				$editor,
				array(
					'select_perview' => '3',
					'slider_arrow'   => 'maybe',
				)
			)
		);
		$record = Slider_Save_Handler::pull_result( $id, $rid );
		$this->assert_same( array( 'saved_with_errors', array( 'slider_arrow:invalid_value' ), array( 'select_perview' ) ), array( $record['status'], $this->codes( $record ), $record['saved_fields'] ), 'saved with errors' );

		// 4-8. Rejections leave rows untouched and are recorded.
		$page       = Fixtures::post( 'draft', $editor );
		$rejections = array(
			'invalid nonce' => array( $id, $editor, array( '_wpnonce' => 'abc' ), 'invalid_nonce' ),
			'capability'    => array( $id, $author, array(), 'forbidden' ),
			'post type'     => array( $page, $editor, array(), 'invalid_post_type' ),
			'post ID'       => array( $id, $editor, array( 'post_ID' => (string) $id2 ), 'post_id_mismatch' ),
			'Carbon Fields' => array( $id, $editor, array( 'carbon_fields_compact_input' => array( 'x' => 'y' ) ), 'carbon_fields_conflict' ),
			'version 1'     => array(
				$id,
				$editor,
				array(
					Slider_Save_Handler::PAYLOAD_FIELD => wp_json_encode(
						array(
							'version' => 1,
							'fields'  => array( 'select_perview' => '6' ),
						)
					),
				),
				'unsupported_version',
			),
		);
		foreach ( $rejections as $label => $case ) {
			$before = $this->snapshot( $case[0] );
			$rid    = $this->post( $case[0], $this->request( $case[0], $case[1], array( 'select_perview' => '6' ), array(), $case[2] ) );
			$this->assert_same( array( 'rejected', array( ':' . $case[3] ) ), $this->status_codes( Slider_Save_Handler::pull_result( $case[0], $rid ) ), $label . ' recorded' );
			$this->assert_same( $before, $this->snapshot( $case[0] ), $label . ' rows untouched' );
		}

		// 11-12. Expired and tampered records are never current.
		$rid               = $this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '4' ) ) );
		$key               = Slider_Save_Handler::RESULT_TRANSIENT . $id . '_' . $editor;
		$old               = get_transient( $key );
		$old['timestamp'] -= Slider_Save_Handler::RESULT_TTL + 1;
		set_transient( $key, $old, 60 );
		$this->assert_same( null, Slider_Save_Handler::pull_result( $id, $rid ), 'expired record not returned' );
		delete_transient( $key );
		$this->assert_same( null, Slider_Save_Handler::pull_result( $id, $rid ), 'missing record not returned' );
		$this->assert_same( null, Slider_Save_Handler::pull_result( $id, '' ), 'empty request ID' );

		// 13. Two users, two posts.
		$mine   = $this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '3' ) ) );
		$theirs = $this->post( $id2, $this->request( $id2, $other, array( 'select_perview' => '99' ) ) );
		wp_set_current_user( $editor );
		$this->assert_same( null, Slider_Save_Handler::pull_result( $id2, $theirs ), 'another user cannot read the record' );
		$this->assert_same( 'success', Slider_Save_Handler::pull_result( $id, $mine )['status'], 'own record' );
		wp_set_current_user( $other );
		$record = Slider_Save_Handler::pull_result( $id2, $theirs );
		$this->assert_same( array( 'saved_with_errors', $id2, $other ), array( $record['status'], $record['post_id'], $record['user_id'] ), 'other user record intact' );

		// 14. Two successive requests, same user and post (e.g. two tabs).
		$first  = $this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '4' ) ) );
		$second = $this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '99' ) ) );
		$this->assert_same( null, Slider_Save_Handler::pull_result( $id, $first ), 'first tab gets no result (never a wrong one)' );
		$this->assert_same( 'saved_with_errors', Slider_Save_Handler::pull_result( $id, $second )['status'], 'second tab gets its own result' );

		// Handled once per PHP request; untouched redirects stay untouched.
		$handler = new Slider_Save_Handler();
		$once    = $this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '6' ) ), $handler );
		$again   = $this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '3' ) ), $handler );
		$this->assert_same( array( $once, '6' ), array( $again, $this->raw( $id, '_select_perview' ) ), 'second save_post in the same request ignored' );
		$this->assert_same( 'https://example.test/x', $handler->redirect_location( 'https://example.test/x', $id2 ), 'other post redirect untouched' );
		$no_payload = new Slider_Save_Handler();
		$this->assert_same( '', $this->post( $id, wp_slash( array( 'post_ID' => (string) $id ) ), $no_payload ), 'no payload: no request ID' );

		// Death mid-request leaves `incomplete`, never success.
		$dying = new Slider_Save_Handler( null, new Throwing_Writer() );
		$rid   = '';
		try {
			$this->post( $id, $this->request( $id, $editor, array( 'select_perview' => '4' ) ), $dying );
		} catch ( \RuntimeException $e ) {
			$rid = $this->request_id( $dying, $id );
		}
		$this->assert_same( 'incomplete', Slider_Save_Handler::pull_result( $id, $rid )['status'], 'interrupted request recorded as incomplete' );
		wp_set_current_user( 0 );
	}

	/**
	 * Status and error codes of a record (null-safe).
	 *
	 * @param array|null $record Record.
	 *
	 * @return array
	 */
	private function status_codes( $record ) {
		return is_array( $record ) ? array( $record['status'], $this->codes( $record ) ) : array( null, array() );
	}

	/**
	 * Insert, delete and read-back failures are `persistence_failed`; later fields are not written; stale retries are rejected.
	 *
	 * @return void
	 */
	public function test_persistence_failures() {
		$admin  = Fixtures::user( 'administrator' );
		$fields = array(
			'select_perview'       => '4',
			'slider_item'          => array( array( '_source' => 1 ), array( '_source' => 0 ), array( '_source' => 2 ) ),
			'category_button_text' => 'After',
		);

		// Insertion failure.
		$id = $this->base_slider( $admin );
		add_filter( 'add_post_metadata', array( $this, 'fail_insert' ), 10, 3 );
		$this->fail_insert_key = '_slider_item|main_slider_image|1|0|value';
		$request               = $this->request( $id, $admin, $fields );
		$rid                   = $this->post( $id, $request );
		$this->fail_insert_key = '';
		remove_filter( 'add_post_metadata', array( $this, 'fail_insert' ), 10 );
		$record = Slider_Save_Handler::pull_result( $id, $rid );
		$this->assert_same( array( 'persistence_failed', array( 'slider_item:insert_failed', 'category_button_text:not_written' ), array( 'select_perview' ) ), array( $record['status'], $this->codes( $record ), $record['saved_fields'] ), 'insert failure' );
		$this->assert_same( array( '4', null, null ), array( $this->raw( $id, '_select_perview' ), $this->raw( $id, '_category_button_text' ), $this->raw( $id, '_slider_item|main_slider_image|1|0|value' ) ), 'earlier field saved, later field not written, failed row missing' );
		$this->assert_same( array( '1|', '-|A0,A1', '2|C0' ), $this->slides( $id ), 'partial repeater visible (image of moved slide lost)' );
		$before = $this->rows_of( $id, 'slider_item' );
		$retry  = ( new Slider_Save_Handler() )->handle( $id, $request );
		$this->assert_same( array( 'saved_with_errors', array( 'slider_item:stale_fingerprint' ) ), array( $retry['status'], $this->codes( $retry ) ), 'blind retry of the stale payload rejected for the repeater' );
		$this->assert_same( $before, $this->rows_of( $id, 'slider_item' ), 'retry did not touch the repeater rows' );

		// Deletion failure.
		$id = $this->base_slider( $admin );
		add_filter( 'delete_post_metadata_by_mid', array( $this, 'fail_delete' ), 10, 2 );
		$this->fail_delete = true;
		$before            = $this->snapshot( $id );
		$rid               = $this->post(
			$id,
			$this->request(
				$id,
				$admin,
				array(
					'slider_item'    => $fields['slider_item'],
					'select_perview' => '6',
				)
			)
		);
		$this->fail_delete = false;
		remove_filter( 'delete_post_metadata_by_mid', array( $this, 'fail_delete' ), 10 );
		$record = Slider_Save_Handler::pull_result( $id, $rid );
		$this->assert_same( array( 'persistence_failed', array( 'slider_item:delete_failed', 'select_perview:not_written' ), array() ), array( $record['status'], $this->codes( $record ), $record['saved_fields'] ), 'delete failure' );
		$this->assert_same( $before, $this->snapshot( $id ), 'first delete failed: nothing changed' );

		// Read-back verification failure.
		$id = $this->base_slider( $admin );
		add_action( 'added_post_meta', array( $this, 'tamper' ), 10, 3 );
		$this->tamper_key = '_slider_item|slider_title:main_slider_title|1:0|0|value';
		$rid              = $this->post( $id, $this->request( $id, $admin, array( 'slider_item' => $fields['slider_item'] ) ) );
		$this->tamper_key = '';
		remove_action( 'added_post_meta', array( $this, 'tamper' ), 10 );
		$record = Slider_Save_Handler::pull_result( $id, $rid );
		$this->assert_same( array( 'persistence_failed', array( 'slider_item:verify_failed' ), array() ), array( $record['status'], $this->codes( $record ), $record['saved_fields'] ), 'verify failure' );
		wp_set_current_user( 0 );
	}

	/**
	 * `add_post_metadata` filter: fail the insertion of one key.
	 *
	 * @param mixed  $check     Short-circuit value.
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 *
	 * @return mixed
	 */
	public function fail_insert( $check, $object_id, $meta_key ) {
		return $meta_key === $this->fail_insert_key ? false : $check;
	}

	/**
	 * `delete_post_metadata_by_mid` filter: fail every deletion while enabled.
	 *
	 * @param mixed $check   Short-circuit value.
	 * @param int   $meta_id Meta ID.
	 *
	 * @return mixed
	 */
	public function fail_delete( $check, $meta_id ) {
		return $this->fail_delete ? false : $check;
	}

	/**
	 * `added_post_meta` action: corrupt one stored value behind WordPress' back.
	 *
	 * @param int    $meta_id   Meta ID.
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 *
	 * @return void
	 */
	public function tamper( $meta_id, $object_id, $meta_key ) {
		global $wpdb;
		if ( $meta_key === $this->tamper_key ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_value' => 'tampered' ), array( 'meta_id' => $meta_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- test-only corruption of one row.
		}
	}

	/**
	 * Slider_Repository::form_state() has the payload shape; submitting it back unchanged changes no row.
	 *
	 * @return void
	 */
	public function test_form_state_round_trip() {
		$admin = Fixtures::user( 'administrator' );
		$id    = Fixtures::slider(
			array(
				'_select_slider_type'                      => 'main_slider',
				'_category_button_text'                    => 'Legacy <b>x</b> &amp; %41',
				'_height_for_min_600'                      => '600',
				'_slider_arrow'                            => 'yes',
				'_category_slider|||0|value'               => '_',
				'_category_slider|select_category|0|0|value' => 'ghost-slug',
				'_category_slider|category_image|0|0|value' => '999999',
				'_slider_item|||0|value'                   => '_',
				'_slider_item|main_slider_image|0|0|value' => '999998',
				'_slider_item|slider_title|0|0|value'      => '_',
				'_slider_item|slider_title:main_slider_title|0:0|0|value' => "T <i>0</i>\nline",
				'_slider_item|slider_title:animation_duration|0:0|0|value' => '1s',
				'_slider_item|slider_title:animation_delay|0:0|0|value' => 'legacy-delay',
				'_slider_item|slider_title:select_slider_animation|0:0|0|value' => 'fadeIn',
				'_slider_item|||1|value'                   => '_',
				'_slider_item|main_slider_image|1|0|value' => '',
				'_slider_item|slider_title|1|0|_empty'     => '',
			),
			$admin
		);
		$state = ( new Slider_Repository() )->form_state( $id );
		$this->assert_same( array( 'category_slider', 'slider_item' ), array_keys( $state['fingerprints'] ), 'root fingerprints' );
		$this->assert_same( 20, count( $state['fields'] ), 'all root fields' );
		$this->assert_same(
			array(
				'_source'         => 0,
				'select_category' => 'ghost-slug',
				'category_image'  => '999999',
			),
			$state['fields']['category_slider'][0],
			'category row shape (unavailable slug kept)'
		);
		$keys = array_keys( $state['fields']['slider_item'][0] );
		sort( $keys );
		$this->assert_same( array( '_fingerprints', '_source', 'main_slider_image', 'slider_title' ), $keys, 'slide row shape' );
		$this->assert_same( ( new Slider_Repository() )->fingerprint( $id, array( 'slider_item', 'slider_title' ), array( 0 ) ), $state['fields']['slider_item'][0]['_fingerprints']['slider_title'], 'nested fingerprint of slide 0' );
		$this->assert_same( 0, $state['fields']['slider_item'][0]['slider_title'][0]['_source'], 'layer source' );

		$stored = array( 'select_slider_type', 'category_button_text', 'height_for_min_600', 'slider_arrow', 'category_slider', 'slider_item' );
		$fields = array_intersect_key( $state['fields'], array_flip( $stored ) );
		$before = Fixtures::meta( $id );
		$result = $this->handle( $id, $admin, $fields, array( 'fingerprints' => $state['fingerprints'] ) );
		$this->assert_same( array( 'success', array() ), array( $result['status'], $this->codes( $result ) ), 'round trip accepted' );
		$this->assert_same( $before, Fixtures::meta( $id ), 'every stored row unchanged' );
		wp_set_current_user( 0 );
	}

	/**
	 * Literal text renders escaped through the existing output paths.
	 *
	 * @return void
	 */
	public function test_output_escaping() {
		$admin = Fixtures::user( 'administrator' );
		$cat   = Fixtures::slider( array( '_select_slider_type' => 'category_slider' ), $admin );
		$text  = '<script>alert(1)</script> & I <3 "q" %41';
		$this->handle(
			$cat,
			$admin,
			array(
				'category_button_text' => $text,
				'category_slider'      => array( array( 'select_category' => Fixtures::CAT_AVAILABLE ) ),
			)
		);
		wp_publish_post( $cat );
		$html = do_shortcode( '[woocategory_slider slider_id="' . $cat . '"]' );
		$this->assert_true( false !== strpos( $html, '&lt;script&gt;alert(1)&lt;/script&gt; &amp; I &lt;3 &quot;q&quot; %41' ), 'button text escaped, literal text intact' );
		$this->assert_true( false === strpos( $html, '<script>alert(1)' ), 'no raw script tag' );

		$main  = Fixtures::slider( array( '_select_slider_type' => 'main_slider' ), $admin );
		$title = '<img src=x onerror=alert(1)> 5 > 3 & 2 < 4';
		$this->handle(
			$main,
			$admin,
			array(
				'height_for_min_320' => '12.5vh',
				'slider_item'        => array(
					array(
						'slider_title' => array(
							array(
								'main_slider_title'  => $title,
								'animation_duration' => '1s',
							),
						),
					),
				),
			)
		);
		wp_publish_post( $main );
		$html = do_shortcode( '[bs_slider slider_id="' . $main . '"]' );
		$this->assert_true( false !== strpos( $html, '&lt;img src=x onerror=alert(1)&gt; 5 &gt; 3 &amp; 2 &lt; 4' ), 'title escaped, literal text intact' );
		$this->assert_true( false === strpos( $html, '<img src=x' ), 'no raw img tag' );
		$this->assert_true( false !== strpos( $html, 'height:12.5vh;' ), 'valid height rendered' );
		wp_set_current_user( 0 );
	}

	/**
	 * Remove fixtures.
	 *
	 * @return void
	 */
	protected function tear_down() {
		wp_set_current_user( 0 );
		$this->images = array();
		Fixtures::tear_down();
	}
}
