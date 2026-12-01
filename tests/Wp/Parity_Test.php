<?php
/**
 * Parity gate: Slider_Repository versus carbon_get_post_meta().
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
	 * Known, intentional differences recorded during the run.
	 *
	 * @var array
	 */
	public static $differences = array();

	/**
	 * Crafted read cases: get_compat() === carbon_get_post_meta(); get() differs only by kept unavailable slugs.
	 *
	 * @return void
	 */
	public function test_read_cases() {
		if ( ! function_exists( 'carbon_get_post_meta' ) ) {
			$this->assert_true( false, 'Carbon Fields not loaded' );
			return;
		}
		$repo = new Slider_Repository();
		foreach ( Fixtures::read_cases() as $label => $case ) {
			$id     = Fixtures::slider( $case[1] );
			$carbon = $this->carbon( $id, $case[0] );
			$compat = $repo->get_compat( $id, $case[0] );
			if ( in_array( $label, self::UPPERCASE_DEFAULT, true ) && $compat !== $carbon ) {
				self::$differences[] = array( $label, 'uppercase-only key: Carbon suppresses default, repository ignores the key', $carbon, $compat );
				$this->assert_same( 'Shop', $compat, $label . ' (repository ignores uppercase key)' );
				continue;
			}
			$this->assert_same( $carbon, $compat, $label . ' compat' );
			$this->assert_same( $this->expected_preserving( $carbon, $repo->get( $id, $case[0] ), $case[0], $label ), $repo->get( $id, $case[0] ), $label . ' get' );
		}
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
