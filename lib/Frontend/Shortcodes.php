<?php
/**
 * Shortcode functionality
 *
 * @package  shortcode
 */

namespace BSFW\Slider\Frontend;

// Do not allow directly accessing this file.

if ( ! defined( 'ABSPATH' ) ) {
	die;
}

use BSFW\Slider\Common\Helpers;
use BSFW\Slider\Data\Slider_Repository;

/**
 * Redister shortcode
 */
class Shortcodes {

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	private $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of the plugin.
	 */
	private $version;

	/**
	 * Slider metadata reader.
	 *
	 * @var Slider_Repository
	 */
	private $repository;

	/**
	 * Class constructor.
	 *
	 * @access public
	 * @since  1.0
	 */
	public function __construct() {
		$this->repository = new Slider_Repository();
	}

	/**
	 * Read a field of the slider in the current loop, formatted exactly as Carbon Fields returned it.
	 *
	 * @param string $name Field name.
	 *
	 * @return mixed
	 */
	private function meta( $name ) {
		return $this->repository->get_compat( get_the_ID(), $name );
	}

	/**
	 * Enqueue the slider assets.
	 *
	 * The former `deactive_js` / `deactive_css` theme options have had no registered field since 2021,
	 * so they always read as empty and the Swiper assets were always loaded; that behaviour is kept.
	 *
	 * @return void
	 */
	private function enqueue_assets() {
		wp_enqueue_script( 'swiper-slider-script' );
		wp_enqueue_script( 'swiper-animation-script' );
		wp_enqueue_style( 'swiper-style' );
		wp_enqueue_style( 'animate-style' );
		wp_enqueue_script( 'activation-script' );
		wp_enqueue_style( 'bs-frontend-style' );
	}
	/**
	 * `elementor/preview/enqueue_scripts` callback: load the slider assets in the Elementor editor preview.
	 *
	 * Widgets added or edited there are rendered over AJAX, where enqueueing from the shortcode prints nothing,
	 * so a page without a slider at load time would never get Swiper or the initialisation script. The hook only
	 * fires inside Elementor's preview; without Elementor it is never called.
	 *
	 * @return void
	 */
	public function enqueue_preview_assets() {
		$this->enqueue_assets();
	}

	/**
	 * SHortcode Function Registered here
	 *
	 * @return void
	 */
	public function shortcode_list() {
		$shortcodes = array(
			'woocategory_slider',
			'bs_slider',
		);

		foreach ( $shortcodes as $shortcode ) :
			add_shortcode( $shortcode, array( $this, $shortcode . '_shortcode' ) );
		endforeach;

	}

	/**
	 * `[bs_slider]` handler: renders the slider by its saved type (see render_slider()).
	 *
	 * @param array|string $atts    Shortcode attributes (`slider_id`).
	 * @param mixed        $content Enclosed content (unused).
	 *
	 * @return string
	 */
	public function bs_slider_shortcode( $atts, $content = null ) {
		return $this->render_slider( $atts );
	}

	/**
	 * `[woocategory_slider]` handler: renders the slider by its saved type (see render_slider()).
	 *
	 * @param array|string $atts    Shortcode attributes (`slider_id`).
	 * @param mixed        $content Enclosed content (unused).
	 *
	 * @return string
	 */
	public function woocategory_slider_shortcode( $atts, $content = null ) {
		return $this->render_slider( $atts );
	}

	/**
	 * Render a slider by the type saved on it, whichever of the two shortcode names was used.
	 *
	 * The editor offers `[bs_slider]` for promotional sliders and `[woocategory_slider]` for category sliders;
	 * changing a slider's type must not leave an existing shortcode rendering the other layout. A missing type
	 * reads as a category slider, as everywhere else.
	 *
	 * @param array|string $atts Shortcode attributes (`slider_id`).
	 *
	 * @return string Slider markup, or '' for a missing, invalid or non-slider ID.
	 */
	private function render_slider( $atts ) {
		$data      = shortcode_atts(
			array(
				'slider_id' => '',
			),
			$atts
		);
		$slider_id = is_scalar( $data['slider_id'] ) ? absint( $data['slider_id'] ) : 0;
		if ( ! $slider_id || BSFW_POST_TYPE !== get_post_type( $slider_id ) ) {
			return '';
		}

		if ( 'main_slider' === $this->repository->get_compat( $slider_id, 'select_slider_type' ) ) {
			return $this->render_main_slider( $slider_id );
		}

		return $this->render_category_slider( $slider_id );
	}

	/**
	 * Markup of a promotional (main) slider.
	 *
	 * @param int $slider_id Slider post ID.
	 *
	 * @return string
	 */
	private function render_main_slider( $slider_id ) {
		$data = array( 'slider_id' => $slider_id );
		$this->enqueue_assets();

		$result = '';
		ob_start();
		$args        = array(
			'post_type'      => 'bs_slider',
			'posts_per_page' => 1,
			'post__in'       => array( $slider_id ),
		);
		$slider_loop = new \WP_Query( $args );
		if ( $slider_loop->have_posts() ) {

			while ( $slider_loop->have_posts() ) {
				$slider_loop->the_post();

				$slider_item       = $this->meta( 'slider_item' );
				$show_pagination   = $this->meta( 'slider_pagination' );
				$show_arrow        = $this->meta( 'slider_arrow' );
				$select_image_size = $this->repository->display_image_size( get_the_ID() );

				$height_for_min_1200 = $this->meta( 'height_for_min_1200' );
				$height_for_min_992  = $this->meta( 'height_for_min_992' );
				$height_for_min_768  = $this->meta( 'height_for_min_768' );
				$height_for_min_600  = $this->meta( 'height_for_min_600' );
				$height_for_min_320  = $this->meta( 'height_for_min_320' );

				$height_for_min_320  = $height_for_min_320 ? $height_for_min_320 : '500px';
				$height_for_min_600  = $height_for_min_600 ? $height_for_min_600 : $height_for_min_320;
				$height_for_min_768  = $height_for_min_768 ? $height_for_min_768 : $height_for_min_600;
				$height_for_min_992  = $height_for_min_992 ? $height_for_min_992 : $height_for_min_768;
				$height_for_min_1200 = $height_for_min_1200 ? $height_for_min_1200 : $height_for_min_992;

				?>
				<style>
					@media (min-width: 300px) {
						.primary_slider .slide-inner{<?php echo esc_attr( "height:$height_for_min_320;" ); ?>}
					}
					@media (min-width: 600px) {
						.primary_slider .slide-inner{<?php echo esc_attr( "height:$height_for_min_600;" ); ?>}
					}
					@media (min-width: 768px) {
						.primary_slider .slide-inner{<?php echo esc_attr( "height:$height_for_min_768;" ); ?>}
					}
					@media (min-width: 992px) {
						.primary_slider .slide-inner{<?php echo esc_attr( "height:$height_for_min_992;" ); ?>}
					}
					@media (min-width: 1200px) {
						.primary_slider .slide-inner{<?php echo esc_attr( "height:$height_for_min_1200;" ); ?>;}
					}
				</style>
				<?php $parent_class = apply_filters( 'bsfw_primary_slider_parent_class', 'slider-wrapper-class' ); ?>
				<div class="primary_slider swiper swiper-container slider-type-1
				<?php echo esc_attr( $parent_class ); ?>">
						<!-- Slides -->
						<div class="swiper-wrapper">
						<?php
						foreach ( $slider_item as $slider ) {

							$attachment_id        = $slider['main_slider_image'];
							$slider_image         = wp_get_attachment_image_src( $attachment_id, $select_image_size );
							$slider_image_url     = $slider_image[0] ?? '';

							$data['animate_text']         = $slider['slider_title'];
							$data['background_image']     = "background-image: url($slider_image_url)";
							$data['content_parent_class'] = apply_filters( 'bsfw_primary_slider_slide_content_parent_class', 'slide-content-test' );

							Helpers::load_template( 'simple_slider_1', $data );
							//include BSFW_PLUGIN_DIR . '/templates/simple_slider_1.php';
						}
						?>
						</div> <!-- end of swiper-slide -->
							<?php if ( $show_arrow ) { ?>
						<!-- Slider Navigation -->
						<div class="swiper-arrow next slide swiper-btn-next"></div>
						<div class="swiper-arrow prev slide swiper-btn-prev"></div>
					<?php } ?>
							<?php if ( $show_pagination ) { ?>
						<!-- Slider Pagination -->
						<div class="swiper-pagination"></div>
					<?php } ?>

				</div>

				<?php
			}
		} wp_reset_postdata();

		$result .= ob_get_clean();
		return $result;
	}
	/**
	 * Markup of a WooCommerce category slider.
	 *
	 * @param int $slider_id Slider post ID.
	 *
	 * @return string
	 */
	private function render_category_slider( $slider_id ) {
		$data = array( 'slider_id' => $slider_id );

		$result = '';
		ob_start();
		$args            = array(
			'post_type'      => 'bs_slider',
			'posts_per_page' => 1,
			'post__in'       => array( $slider_id ),
		);
		$cat_slider_loop = new \WP_Query( $args );
		if ( $cat_slider_loop->have_posts() ) {
			while ( $cat_slider_loop->have_posts() ) {
				$cat_slider_loop->the_post();
				$data['category_slider']        = $this->meta( 'category_slider' );
				$data['show_pagination']        = $this->meta( 'slider_pagination' );
				$data['button_text']            = $this->meta( 'category_button_text' );
				$data['show_arrow']             = $this->meta( 'slider_arrow' );
				$data['category_layout']        = $this->meta( 'category_layout' );
				$data['category_slidesperview'] = $this->meta( 'select_perview' );
				$data['perview_768']            = $this->meta( 'perview_for_min_768' );
				$data['perview_450']            = $this->meta( 'perview_for_min_450' );
				$data['perview_320']            = $this->meta( 'perview_for_min_320' );
				$data['content_position']       = $this->meta( 'category_content_position' );
				$data['hide_title']             = $this->meta( 'hide_title' );
				$data['hide_button']            = $this->meta( 'hide_button' );
				$data['select_image_size']      = $this->repository->display_image_size( get_the_ID() );
				$classes                = array();
				if ( $data['show_pagination'] ) {
					$classes[] = 'cat-slider-pagination';
				}
				if ( $data['show_arrow'] ) {
					$classes[] = 'cat-slider-arrow';
				}
				if ( 'slider' === $data['category_layout'] ) {
					$classes[] = 'category_slider_1';
				} else if ( 'grid' === $data['category_layout'] ) {
					$classes[] = 'category_slider_2';
				}

				$class = implode( ' ', $classes );
				?>
					<div class="<?php echo esc_attr( $class ); ?> swiper swiper-container content-align " data-slidesPerView="<?php echo esc_attr( $data['category_slidesperview'] ); ?>" data-perview-768="<?php echo esc_attr( $data['perview_768'] ); ?>" data-perview-450="<?php echo esc_attr( $data['perview_450'] ); ?>" data-perview-320="<?php echo esc_attr( $data['perview_320'] ); ?>" >

						<div class="swiper-wrapper">
							<?php
							foreach ( $data['category_slider'] as $value ) {
								if ( ! $value['select_category'] ) {
									continue;
								}

								$term           = get_term_by( 'slug', $value['select_category'], 'product_cat' );
								$data['categoryname']   = $term->name;
								$data['category_link']  = get_category_link( $term->term_id );
								$thumbnail_id   = get_term_meta( $term->term_id, 'thumbnail_id', true );
								$category_image = wp_get_attachment_image_src( $thumbnail_id, $data['select_image_size'] );
								if ( $value['category_image'] ) {
									$category_image = $value['category_image'];
									$category_image = wp_get_attachment_image_src( $category_image, $data['select_image_size'] );
								}
								$data['category_image'] = $category_image[0] ?? '';

								Helpers::load_template( 'category_slider_1', $data );
								//include BSFW_PLUGIN_DIR . '/templates/category_slider_1.php';

							}
							?>
						</div>

						<?php if ( $data['show_arrow']  ) { ?>
							<!-- Slider Navigation -->
							<div class="swiper-arrow next swiper-btn-next"></div>
							<div class="swiper-arrow prev swiper-btn-prev"></div>
						<?php } ?>
						<?php if ( $data['show_pagination'] ) { ?>
							<!-- Slider Pagination -->
							<div class="swiper-pagination"></div>
						<?php } ?>

					</div>
				<?php

			}
		} wp_reset_postdata();

		$this->enqueue_assets();

		$result .= ob_get_clean();
		return $result;

	}
}
