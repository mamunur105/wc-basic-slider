<?php
/**
 * Promotional slide template. Override it in your-theme/wc-basic-slider/simple_slider_1.php.
 *
 * @package wc-basic-slider
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="swiper-slide bg-img-wrapper">
	<div class="slide-inner image-placeholder pos-r" style="<?php echo esc_attr( $background_image ); ?>">
		<div class="slide-content <?php echo esc_attr( $content_parent_class ); ?> ">
		<?php
			$bsfw_item = 1;
            foreach ( $animate_text as $bsfw_slider_text ) {
                $bsfw_animation = esc_attr( $bsfw_slider_text['select_slider_animation'] );
                $bsfw_duration      = esc_attr( $bsfw_slider_text['animation_duration'] );
                $bsfw_delay         = esc_attr( $bsfw_slider_text['animation_delay'] );
                $bsfw_title       = esc_attr( $bsfw_slider_text['main_slider_title'] );
                if ( 1 == $bsfw_item ) {
                    ?>
                        <h1 class='main-title' data-swiper-animation='<?php echo esc_attr( $bsfw_animation ); ?>' data-duration='<?php echo esc_attr( $bsfw_duration ); ?>' data-delay='<?php echo esc_attr( $bsfw_delay ); ?>'>
                            <span> <?php echo esc_attr( $bsfw_title ); ?> </span>
                        </h1>
                    <?php } else { ?>
                        <p class='subtitle' data-swiper-animation='<?php echo esc_attr( $bsfw_animation ); ?>' data-duration='<?php echo esc_attr( $bsfw_duration ); ?>' data-delay='<?php echo esc_attr( $bsfw_delay ); ?>'>
                            <span> <?php echo esc_attr( $bsfw_title ); ?> </span>
                        </p>
                    <?php
                    }
                    $bsfw_item++;
            }
		?>
		</div> <!-- end of slide-content -->
	</div> <!-- end of slider-inner -->
</div> <!-- end of swiper-slide -->