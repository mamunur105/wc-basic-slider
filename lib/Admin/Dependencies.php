<?php

namespace BSFW\Slider\Admin;

use BSFW\Slider\Common\Helpers;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Dependencies
 */
class Dependencies {

	const PLUGIN_NAME = 'Category slider for WooCommerce';

	const MINIMUM_PHP_VERSION = '7.4';

	/**
	 * The only plugin the AJAX activation endpoint may activate.
	 */
	const WOOCOMMERCE_FILE = 'woocommerce/woocommerce.php';

	private $missing = [];
	/**
	 * @var bool
	 */
	private $allOk = true;

	/**
	 * @return bool
	 */
	public function check() {

		add_action( 'wp_ajax_bsfw_plugin_activation', [ __CLASS__, 'activate_plugin'] );
		// TODO:: AJax plugin installation will do later.
		self::notice();

		if ( version_compare( PHP_VERSION, self::MINIMUM_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', [ $this, 'minimum_php_version' ] );
			$this->allOk = false;
		}

		if ( ! function_exists( 'is_plugin_active' ) ) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! function_exists( 'wp_create_nonce' ) ) {
			require_once ABSPATH . 'wp-includes/pluggable.php';
		}

		// Check WooCommerce
		$woocommerce = 'woocommerce/woocommerce.php';

		if ( ! is_plugin_active( $woocommerce ) ) {
			if ( $this->is_plugins_installed( $woocommerce ) ) {
				$activation_url = wp_nonce_url( 'plugins.php?action=activate&amp;plugin=' . $woocommerce . '&amp;plugin_status=all&amp;paged=1&amp;s', 'activate-plugin_' . $woocommerce );
				$message        = sprintf(
					'<strong>%s</strong> %s <strong>%s</strong> %s',
					esc_html( self::PLUGIN_NAME ),
					esc_html__( 'requires', 'wc-basic-slider' ),
					esc_html__( 'WooCommerce', 'wc-basic-slider' ),
					esc_html__( 'plugin to be active. Please activate WooCommerce to continue.', 'wc-basic-slider' )
				);
				$button_text    = esc_html__( 'Activate WooCommerce', 'wc-basic-slider' );
			} else {
				$activation_url = wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=woocommerce' ), 'install-plugin_woocommerce' );
				$message        = sprintf(
					'<strong>%s</strong> %s <strong>%s</strong> %s',
					esc_html( self::PLUGIN_NAME ),
					esc_html__( 'requires', 'wc-basic-slider' ),
					esc_html__( 'WooCommerce', 'wc-basic-slider' ),
					esc_html__( 'plugin to be installed and activated. Please install WooCommerce to continue.', 'wc-basic-slider' )
				);
				$button_text    = esc_html__( 'Install WooCommerce', 'wc-basic-slider' );
			}
			$this->missing['woocommerce'] = [
				'name'       => 'WooCommerce',
				'slug'       => 'woocommerce',
				'file_name'  => $woocommerce,
				'url'        => $activation_url,
				'message'    => $message,
				'button_txt' => $button_text,
			];
			if ( $this->is_plugins_installed( $woocommerce ) ) {
                unset( $this->missing['woocommerce']['slug'] );
            }
		}

		if ( ! empty( $this->missing ) ) {
			add_action( 'admin_notices', [ $this, '_missing_plugins_warning' ] );

			$this->allOk = false;
		}

		return $this->allOk;
	}

	/**
	 * `admin_notices` callback: warn that the PHP version is below the plugin's minimum.
	 *
	 * WordPress itself refuses to activate the plugin below its `Requires PHP` header, so this only shows when
	 * PHP was downgraded afterwards; the core "Plugin activated" message is left alone.
	 *
	 * @return void
	 */
	public function minimum_php_version() {
		$message = sprintf(
		/* translators: 1: Plugin name 2: PHP 3: Required PHP version */
			esc_html__( '"%1$s" requires "%2$s" version %3$s or greater.', 'wc-basic-slider' ),
			'<strong>' . esc_html( self::PLUGIN_NAME ) . '</strong>',
			'<strong>' . esc_html__( 'PHP', 'wc-basic-slider' ) . '</strong>',
			esc_html( self::MINIMUM_PHP_VERSION )
		);
		echo '<div class="notice notice-warning is-dismissible"><p>' . wp_kses_post( $message ) . '</p></div>';
	}


	/**
	 * Adds admin notice.
	 */
	public function _missing_plugins_warning() {
		$missingPlugins = '';
		$counter        = 0;
		foreach ( $this->missing as $plugin ) {
			$counter ++;
			if ( $counter == sizeof( $this->missing ) ) {
				$sep = '';
			} elseif ( $counter == sizeof( $this->missing ) - 1 ) {
				$sep = ' ' . esc_html__( 'and', 'wc-basic-slider' ) . ' ';
			} else {
				$sep = ', ';
			}
			if ( current_user_can( 'activate_plugins' ) ) {
				$button = '<p><a data-plugin="' . esc_attr( json_encode( $plugin ) ) . '" href="' . esc_url( $plugin['url'] ) . '" class="button-primary plugin-install-by-ajax">' . esc_html( $plugin['button_txt'] ) . '</a></p>';
				// $plugin['message'] Already used escaping function
				printf( '<div class="error notice_error"><p>%1$s</p>%2$s</div>', $plugin['message'], $button ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				$missingPlugins .= '<strong>' . esc_html( $plugin['name'] ) . '</strong>' . $sep;
			}
		}
	}

	/**
	 * @param $plugin_file_path
	 *
	 * @return bool
	 */
	public function is_plugins_installed( $plugin_file_path = null ) {
		$installed_plugins_list = get_plugins();

		return isset( $installed_plugins_list[ $plugin_file_path ] );
	}

	/**
	 * Undocumented function.
	 *
	 * @return void
	 */
	public static function notice() {
		add_action( 'admin_enqueue_scripts', function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			wp_enqueue_script( 'jquery' );
			wp_enqueue_script( 'updates' );
		} );

		add_action( 'admin_footer', function () {
			// The activation nonce and script are only for users who may activate plugins.
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			?>
            <style>
                .wp-core-ui .plugin-install-by-ajax {
                    display: inline-flex;
                    align-items: center;
                    gap: 20px;
                }
                .bsfw-loader {
                    border: 4px solid #f3f3f3;
                    border-radius: 50%;
                    border-top: 4px solid #3498db;
                    width: 10px;
                    height: 10px;
                    -webkit-animation: spin 2s linear infinite;
                    animation: spin 2s linear infinite;
                    margin-left: 5px;
                }
                /* Safari */
                @-webkit-keyframes spin {
                    0% {
                        -webkit-transform: rotate(0deg);
                    }
                    100% {
                        -webkit-transform: rotate(360deg);
                    }
                }
                @keyframes spin {
                    0% {
                        transform: rotate(0deg);
                    }
                    100% {
                        transform: rotate(360deg);
                    }
                }
            </style>
            <script type="text/javascript">
                (function ($) {

                    var genericError = '<?php echo esc_js( __( 'WooCommerce could not be activated. Reload the page and try again.', 'wc-basic-slider' ) ); ?>';

                    // Server message of a failed request (wp_send_json_error data), or the generic one.
                    function errorMessage( json ){
                        var message = json && json.data && json.data.message;
                        return 'string' === typeof message && message ? message : genericError;
                    }

                    // Restore the button label and show the message as text below the button.
                    function activationFailed( that, message ){
                        var $notice = that.closest('.notice_error');
                        var $error = $notice.find('.bsfw-activation-error');
                        that.html( that.data('bsfwLabel') );
                        if ( ! $error.length ) {
                            $error = $('<p class="bsfw-activation-error"></p>').appendTo( $notice.length ? $notice : that.parent() );
                        }
                        $error.text( message || genericError );
                    }

                    function ajaxActive( that, plugin ){

                        if( that.attr("disabled") ){
                            return;
                        }

                        $.ajax({
                            url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
                            data: {
                                action: 'bsfw_plugin_activation',
                                plugin_slug: plugin.slug ? plugin.slug : null,
                                activation_file: plugin.file_name,
                                bsfw_wpnonce: '<?php echo esc_js( wp_create_nonce( Helpers::$nonceId ) ); ?>',
                            },
                            type: 'POST',
                            beforeSend() {
                                that.html( 'Activation Prosses Running... <div class="bsfw-loader"></div>' );
                            },
                            success(response) {
                                if ( ! response || ! response.success ) {
                                    activationFailed( that, errorMessage( response ) );
                                    return;
                                }
                                that.html( 'Activation Prosses Done' );
                                that.removeClass('plugin-install-by-ajax');
                                that.attr('disabled','disabled');
                            },
                            error(xhr) {
                                activationFailed( that, errorMessage( xhr && xhr.responseJSON ) );
                            },
                        });
                    }
                    setTimeout(function () {
                        $('.plugin-install-by-ajax')
                            .on('click', function (e) {
                                e.preventDefault();
                                var that = $(this);
                                if( that.attr("disabled") ){
                                    return;
                                }
                                if ( undefined === that.data('bsfwLabel') ) {
                                    that.data( 'bsfwLabel', that.html() );
                                }
                                that.closest('.notice_error').find('.bsfw-activation-error').remove();
                                var plugin =  $(this).data('plugin') ;
                                console.log( plugin.file_name )
                                if ( plugin.slug ) {
                                    wp.updates.installPlugin({
                                        slug: plugin.slug,
                                        success: function (pluginData) {
                                            console.log( pluginData, 'Plugin installed successfully!' );
                                            if ( pluginData.activateUrl ) {
                                                that.html( 'Activation Prosses Running... <div class="bsfw-loader"></div>' );
                                                ajaxActive(that, plugin );
                                            } else {
                                                activationFailed( that, genericError );
                                            }
                                        },
                                        error: function (error) {
                                            activationFailed( that, error && 'string' === typeof error.errorMessage && error.errorMessage ? error.errorMessage : genericError );
                                        },
                                        installing: function () {
                                            that.html( 'Installing plugin... <div class="bsfw-loader"></div>' );
                                            console.log( 'Installing plugin...!' );
                                        }
                                    });
                                } else {
                                    ajaxActive(that, plugin )
                                }

                            });
                    }, 1000);


                })(jQuery);
            </script>
			<?php
		} );
	}

	/**
	 * AJAX `bsfw_plugin_activation`: activate WooCommerce for a user allowed to activate plugins.
	 *
	 * @return void
	 */
	public static function activate_plugin() {
		$result = self::handle_activation_request();
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			wp_send_json_error(
				[
					'success' => false,
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				],
				isset( $data['status'] ) ? (int) $data['status'] : 400
			);
		}
		wp_send_json_success( $result );
	}

	/**
	 * Validate and run an activation request from `$_REQUEST`: nonce, capability, then the WooCommerce file only.
	 * An already active WooCommerce is a success (idempotent), reported only after those checks.
	 *
	 * @return array|\WP_Error `[ 'success' => true, 'already_active' => bool ]`, or the reason for refusing.
	 */
	public static function handle_activation_request() {
		if ( ! check_ajax_referer( Helpers::$nonceId, Helpers::$nonceId, false ) ) {
			return new \WP_Error( 'invalid_nonce', __( 'The request could not be verified. Reload the page and try again.', 'wc-basic-slider' ), [ 'status' => 403 ] );
		}
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return new \WP_Error( 'forbidden', __( 'You are not allowed to activate plugins.', 'wc-basic-slider' ), [ 'status' => 403 ] );
		}
		if ( ! function_exists( 'activate_plugin' ) ) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$file = isset( $_REQUEST['activation_file'] ) && is_string( $_REQUEST['activation_file'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['activation_file'] ) ) : '';
		if ( self::WOOCOMMERCE_FILE !== $file ) {
			return new \WP_Error( 'invalid_plugin', __( 'Only WooCommerce can be activated here.', 'wc-basic-slider' ), [ 'status' => 400 ] );
		}
		$valid = validate_plugin( $file );
		if ( is_wp_error( $valid ) ) {
			return new \WP_Error( 'invalid_plugin', $valid->get_error_message(), [ 'status' => 400 ] );
		}
		if ( ! is_plugin_inactive( $file ) ) {
			return [
				'success'        => true,
				'already_active' => true,
			];
		}
		$activated = activate_plugin( $file );
		if ( is_wp_error( $activated ) ) {
			return new \WP_Error( 'activation_failed', $activated->get_error_message(), [ 'status' => 500 ] );
		}

		return [
			'success'        => true,
			'already_active' => false,
		];
	}



}
