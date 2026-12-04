<?php
/**
 * Category slide template. Override it in your-theme/wc-basic-slider/category_slider_1.php.
 *
 * @package wc-basic-slider
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="swiper-slide  <?php echo esc_attr( $content_position ) . ' '; 	echo esc_attr( apply_filters( 'bsfw_categpry_slider', 'slider_content_class' ) ); ?>">
    <a class="category_image" href="<?php echo esc_attr( $category_link ); ?>">
        <img src="<?php echo esc_url( $category_image ); ?>" alt="<?php echo esc_attr( $categoryname ); ?>">
    </a>

	<div class="cat-slide-content">
	<?php if ( ! $hide_title ) { ?>
			<div class="name"><?php echo esc_attr( $categoryname ); ?></div>
		<?php } ?>
	<?php if ( ! $hide_button ) { ?>

		<div class="cat-button">
			<a href="<?php echo esc_attr( $category_link ); ?>">
			<?php echo esc_html( $button_text ); ?></a>
		</div>
		<?php } ?>

	</div>
</div>