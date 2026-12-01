<?php
/**
 * Runtime consumer tests: shortcodes, admin list column and shortcode side box.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Admin\Custom_Post_Type;
use BSFW\Slider\Admin\Metabox;
use BSFW\Slider\Tests\Test_Case;

/**
 * Consumers read through the repository (no Carbon Fields datastore reads) and keep their output.
 */
class Consumers_Test extends Test_Case {

	/**
	 * Number of Carbon Fields datastore loads observed.
	 *
	 * @var int
	 */
	private $carbon_loads = 0;

	/**
	 * Count Carbon Fields datastore loads (filter callback; returns the rows unchanged).
	 *
	 * @param array $rows Storage rows.
	 *
	 * @return array
	 */
	public function count_carbon_load( $rows ) {
		++$this->carbon_loads;

		return $rows;
	}

	/**
	 * A category slider with available and unavailable rows.
	 *
	 * @return int
	 */
	private function category_slider() {
		return Fixtures::slider(
			array(
				'_select_slider_type'        => 'category_slider',
				'_category_layout'           => 'grid',
				'_category_content_position' => 'overlay-content',
				'_select_perview'            => '5',
				'_slider_arrow'              => 'yes',
				'_category_button_text'      => 'Buy now',
				'_category_slider|||0|value' => '_',
				'_category_slider|select_category|0|0|value' => Fixtures::CAT_AVAILABLE,
				'_category_slider|||1|value' => '_',
				'_category_slider|select_category|1|0|value' => Fixtures::CAT_EMPTY,
				'_category_slider|||2|value' => '_',
				'_category_slider|select_category|2|0|value' => 'ghost-slug',
			)
		);
	}

	/**
	 * A main slider with two slides and layers.
	 *
	 * @return int
	 */
	private function main_slider() {
		return Fixtures::slider(
			array(
				'_select_slider_type'                      => 'main_slider',
				'_slider_pagination'                       => 'yes',
				'_height_for_min_992'                      => '640px',
				'_slider_item|||0|value'                   => '_',
				'_slider_item|main_slider_image|0|0|value' => '',
				'_slider_item|slider_title|0|0|value'      => '_',
				'_slider_item|slider_title:main_slider_title|0:0|0|value' => 'Hello <world>',
				'_slider_item|slider_title:select_slider_animation|0:0|0|value' => 'fadeIn',
				'_slider_item|||1|value'                   => '_',
			)
		);
	}

	/**
	 * Shortcodes render from the repository without any Carbon Fields read.
	 *
	 * @return void
	 */
	public function test_shortcodes_without_carbon_reads() {
		$cat  = $this->category_slider();
		$main = $this->main_slider();
		wp_publish_post( $cat );
		wp_publish_post( $main );

		add_filter( 'carbon_fields_datastore_storage_array', array( $this, 'count_carbon_load' ) );
		$this->carbon_loads = 0;
		$cat_html           = do_shortcode( '[woocategory_slider slider_id="' . $cat . '"]' );
		$main_html          = do_shortcode( '[bs_slider slider_id="' . $main . '"]' );
		remove_filter( 'carbon_fields_datastore_storage_array', array( $this, 'count_carbon_load' ) );

		$this->assert_same( 0, $this->carbon_loads, 'no Carbon Fields datastore reads while rendering' );
		$this->assert_same( 1, substr_count( $cat_html, 'class="swiper-slide ' ), 'only the available category renders' );
		$this->assert_true( false !== strpos( $cat_html, 'category_slider_2' ), 'grid layout class' );
		$this->assert_true( false !== strpos( $cat_html, 'data-slidesPerView="5"' ), 'per view' );
		$this->assert_true( false !== strpos( $cat_html, 'overlay-content' ), 'content position' );
		$this->assert_true( false !== strpos( $cat_html, 'Buy now' ), 'button text' );
		$this->assert_true( false !== strpos( $cat_html, 'swiper-arrow next' ) && false === strpos( $cat_html, 'swiper-pagination' ), 'arrows on, pagination off' );
		$this->assert_same( 2, substr_count( $main_html, 'swiper-slide bg-img-wrapper' ), 'two slides' );
		$this->assert_true( false !== strpos( $main_html, 'Hello &lt;world&gt;' ) && false !== strpos( $main_html, "data-swiper-animation='fadeIn'" ), 'layer text and animation' );
		$this->assert_true( false !== strpos( $main_html, 'height:640px;' ) && false !== strpos( $main_html, 'height:500px;' ), 'height fallback chain' );
		$this->assert_true( false !== strpos( $main_html, 'swiper-pagination' ) && false === strpos( $main_html, 'swiper-arrow' ), 'pagination on, arrows off' );
	}

	/**
	 * List column and side box show the shortcode for the stored type (category when unset).
	 *
	 * @return void
	 */
	public function test_column_and_side_box() {
		$cases  = array(
			'main'     => array( $this->main_slider(), '[bs_slider slider_id=&quot;%d&quot;]' ),
			'category' => array( $this->category_slider(), '[woocategory_slider slider_id=&quot;%d&quot;]' ),
			'unset'    => array( Fixtures::slider( array() ), '[woocategory_slider slider_id=&quot;%d&quot;]' ),
		);
		$column = new Custom_Post_Type();
		$box    = new Metabox();
		foreach ( $cases as $label => $case ) {
			list( $id, $format ) = $case;
			add_filter( 'carbon_fields_datastore_storage_array', array( $this, 'count_carbon_load' ) );
			$this->carbon_loads = 0;
			ob_start();
			$column->shortocode_column_data( 'shortcode', $id );
			$column_html = ob_get_clean();
			ob_start();
			$box->shortcode_meta_box_callback( get_post( $id ) );
			$box_html = ob_get_clean();
			remove_filter( 'carbon_fields_datastore_storage_array', array( $this, 'count_carbon_load' ) );

			$expected = sprintf( $format, $id );
			$this->assert_true( false !== strpos( $column_html, $expected ), $label . ' column' );
			$this->assert_true( false !== strpos( $box_html, $expected ), $label . ' side box' );
			$this->assert_same( 0, $this->carbon_loads, $label . ' no Carbon reads' );
		}
	}

	/**
	 * Consumer sources no longer call Carbon Fields getters.
	 *
	 * @return void
	 */
	public function test_no_carbon_getters_in_consumers() {
		foreach ( array( 'lib/Frontend/Shortcodes.php', 'lib/Admin/Custom_Post_Type.php', 'lib/Admin/Metabox.php', 'templates/category_slider_1.php', 'templates/simple_slider_1.php' ) as $file ) {
			$source = file_get_contents( BSFW_PLUGIN_DIR . '/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$this->assert_same( 0, preg_match( '/carbon_get_[a-z_]+\s*\(/', $source ), $file );
		}
	}

	/**
	 * Remove fixtures.
	 *
	 * @return void
	 */
	protected function tear_down() {
		Fixtures::tear_down();
	}
}
