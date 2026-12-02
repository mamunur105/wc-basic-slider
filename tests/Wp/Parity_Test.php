<?php
/**
 * Parity gate: Slider_Repository versus Carbon Fields 3.6.9 (golden fixtures, plus carbon_get_post_meta() while loaded).
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Data\Slider_Repository;
use BSFW\Slider\Data\Slider_Schema;
use BSFW\Slider\Tests\Test_Case;

/**
 * Compares complete returned structures (strict ===) for every read case and, optionally, every existing slider post.
 */
class Parity_Test extends Test_Case {

	/**
	 * Intentional difference: an uppercase-only key (`_CATEGORY_BUTTON_TEXT`) is fetched by Carbon Fields'
	 * case-insensitive SQL, cannot be mapped to the field, and suppresses the `Shop` default (Carbon returns ``).
	 * The repository does not treat uppercase keys as the field, so the default applies.
	 *
	 * @var array
	 */
	const UPPERCASE_DEFAULT = array( 'uppercase text key only' );

	/**
	 * Intentional difference: a repeater child key with the wrong segment count (4 or 6 instead of 5) is
	 * malformed metadata. Carbon Fields 3.6.9 rejects the whole repeater value (returns []); the repository
	 * ignores the unparsable key, keeps the valid group marker and returns that row with blank children.
	 *
	 * @var array
	 */
	const MALFORMED_KEYS = array( 'golden repeater 4-segment child key', 'golden repeater 6-segment child key' );

	/**
	 * Repository value for the MALFORMED_KEYS cases.
	 *
	 * @var array
	 */
	const MALFORMED_BLANK_ROW = array(
		array(
			'_type'           => '_',
			'select_category' => '',
			'category_image'  => '',
		),
	);

	/**
	 * Known, intentional differences recorded during the run.
	 *
	 * @var array
	 */
	public static $differences = array();

	/**
	 * Reads that need no meta rows: `golden id => [ field, post ('fixture', 'zero' or 'missing') ]`.
	 *
	 * @var array
	 */
	const SPECIAL_READS = array(
		'special unknown field'         => array( 'not_a_field', 'fixture' ),
		'special post 0 text default'   => array( 'category_button_text', 'zero' ),
		'special missing post repeater' => array( 'category_slider', 'missing' ),
		'special missing post text'     => array( 'category_button_text', 'missing' ),
	);

	/**
	 * Crafted read cases: get_compat() === the Carbon Fields 3.6.9 golden value (and === carbon_get_post_meta()
	 * while Carbon Fields is loaded); get() differs only by kept unavailable slugs.
	 *
	 * @return void
	 */
	public function test_read_cases() {
		$golden = $this->golden();
		if ( null === $golden ) {
			return;
		}
		$cases = array_merge( Fixtures::read_cases(), Fixtures::golden_cases() );
		$expected = array_merge( array_keys( $cases ), array_keys( self::SPECIAL_READS ) );
		$actual   = array_keys( $golden );
		sort( $expected, SORT_STRING );
		sort( $actual, SORT_STRING );
		$this->assert_same( $expected, $actual, 'golden case set matches Fixtures' );
		$repo = new Slider_Repository();
		foreach ( $cases as $label => $case ) {
			if ( ! isset( $golden[ $label ]['carbon'] ) ) {
				$this->assert_true( false, $label . ' has no golden value' );
				continue;
			}
			$id     = Fixtures::slider( $case[1] );
			$carbon = Golden_Codec::decode( $golden[ $label ]['carbon'] );
			$this->assert_same( $this->pairs( $case[1] ), $golden[ $label ]['meta_in'], $label . ' golden rows match the case' );
			if ( function_exists( 'carbon_get_post_meta' ) ) {
				$this->assert_same( $carbon, $this->carbon( $id, $case[0] ), $label . ' live Carbon Fields matches golden' );
			}
			$compat = $repo->get_compat( $id, $case[0] );
			if ( in_array( $label, self::MALFORMED_KEYS, true ) ) {
				$this->assert_same( array(), $carbon, $label . ' Carbon Fields rejects the repeater' );
				$this->assert_same( self::MALFORMED_BLANK_ROW, $compat, $label . ' compat keeps one blank row' );
				$this->assert_same( self::MALFORMED_BLANK_ROW, $repo->get( $id, $case[0] ), $label . ' get keeps one blank row' );
				self::$differences[] = array( $label, 'malformed child key: Carbon rejects the repeater, repository keeps a blank row', $carbon, $compat );
				continue;
			}
			if ( in_array( $label, self::UPPERCASE_DEFAULT, true ) && $compat !== $carbon ) {
				self::$differences[] = array( $label, 'uppercase-only key: Carbon suppresses default, repository ignores the key', $carbon, $compat );
				$this->assert_same( 'Shop', $compat, $label . ' (repository ignores uppercase key)' );
				continue;
			}
			$this->assert_same( $carbon, $compat, $label . ' compat' );
			$this->assert_same( $this->expected_preserving( $carbon, $repo->get( $id, $case[0] ), $case[0], $label ), $repo->get( $id, $case[0] ), $label . ' get' );
		}
		$this->special_reads( $golden, $repo );
	}

	/**
	 * Unknown field, post 0 and a missing post: get_compat() === golden.
	 *
	 * @param array             $golden Golden read cases.
	 * @param Slider_Repository $repo   Repository.
	 *
	 * @return void
	 */
	private function special_reads( array $golden, Slider_Repository $repo ) {
		global $wpdb;
		$missing = (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" ) + 100000; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$fixture = Fixtures::slider( array( '_select_perview' => '6' ) );
		$posts   = array(
			'fixture' => $fixture,
			'zero'    => 0,
			'missing' => $missing,
		);
		foreach ( self::SPECIAL_READS as $label => $special ) {
			if ( ! isset( $golden[ $label ]['carbon'] ) ) {
				$this->assert_true( false, $label . ' has no golden value' );
				continue;
			}
			$this->assert_same( Golden_Codec::decode( $golden[ $label ]['carbon'] ), $repo->get_compat( $posts[ $special[1] ], $special[0] ), $label . ' compat' );
		}
	}

	/**
	 * Golden read cases, or null after recording a failure when they cannot be loaded.
	 *
	 * @return array|null
	 */
	private function golden() {
		try {
			return Golden_Codec::load( 'reads' );
		} catch ( \RuntimeException $e ) {
			$this->assert_true( false, $e->getMessage() );
			return null;
		}
	}

	/**
	 * Meta rows in insertion order as `[ key, value ]` pairs (as stored in the golden file).
	 *
	 * @param array $meta `meta_key => value|values`.
	 *
	 * @return array
	 */
	private function pairs( array $meta ) {
		$pairs = array();
		foreach ( $meta as $key => $value ) {
			foreach ( (array) $value as $one ) {
				$pairs[] = array( (string) $key, (string) $one );
			}
		}

		return $pairs;
	}

	/**
	 * Every existing bs_slider post on this site, all fields (set BSFW_PARITY_ALL=1).
	 *
	 * @return void
	 */
	public function test_existing_posts() {
		if ( ! getenv( 'BSFW_PARITY_ALL' ) || ! function_exists( 'carbon_get_post_meta' ) ) {
			$this->assert_true( true, 'skipped: BSFW_PARITY_ALL not set' );
			return;
		}
		$repo  = new Slider_Repository();
		$posts = get_posts(
			array(
				'post_type'   => 'bs_slider',
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		$total = 0;
		foreach ( $posts as $id ) {
			foreach ( array_keys( Slider_Schema::fields() ) as $name ) {
				$carbon = $this->carbon( $id, $name );
				$this->assert_same( $carbon, $repo->get_compat( $id, $name ), "post {$id} {$name} compat" );
				$got = $repo->get( $id, $name );
				$this->assert_same( $this->expected_preserving( $carbon, $got, $name, "post {$id}" ), $got, "post {$id} {$name} get" );
				++$total;
			}
		}
		$this->assert_true( $total > 0, 'compared ' . count( $posts ) . ' posts / ' . $total . ' field reads' );
	}

	/**
	 * Remove crafted sliders so the existing-posts scan only covers real fixtures.
	 *
	 * @return void
	 */
	protected function tear_down() {
		Fixtures::tear_down();
	}

	/**
	 * Carbon Fields value with Carbon's own warnings silenced (they are legacy behaviour, not ours).
	 *
	 * @param int    $id   Post ID.
	 * @param string $name Field name.
	 *
	 * @return mixed
	 */
	private function carbon( $id, $name ) {
		$ignored = array();
		set_error_handler( array( new Warning_Collector( $ignored ), 'collect' ), E_WARNING | E_NOTICE | E_DEPRECATED ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
		$value = carbon_get_post_meta( $id, $name );
		restore_error_handler();

		return $value;
	}

	/**
	 * Expected get() value: the Carbon value with blank category slugs replaced by the stored slug when that
	 * slug is unavailable (the only allowed difference). Records each replacement.
	 *
	 * @param mixed  $carbon Carbon Fields value.
	 * @param mixed  $got    Repository get() value.
	 * @param string $name   Field name.
	 * @param string $label  Case label.
	 *
	 * @return mixed
	 */
	private function expected_preserving( $carbon, $got, $name, $label ) {
		if ( 'category_slider' !== $name || ! is_array( $carbon ) || ! is_array( $got ) ) {
			return $carbon;
		}
		foreach ( $carbon as $index => $row ) {
			$kept = isset( $got[ $index ]['select_category'] ) ? $got[ $index ]['select_category'] : '';
			if ( '' === $row['select_category'] && '' !== $kept && is_string( $kept ) && ! Slider_Schema::is_available_category( $kept ) ) {
				$carbon[ $index ]['select_category'] = $kept;
				self::$differences[]                 = array( $label, "row {$index} keeps unavailable slug", '', $kept );
			}
		}

		return $carbon;
	}
}
