<?php
/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the dashboard.
 *
 * @link       https://wordpress.org/plugins/wc-basic-slider/
 * @since      1.0.0
 *
 * @package    bsfw_Plugin
 * @subpackage bsfw_Plugin/includes
 */

namespace BSFW\Slider;

use BSFW\Slider\Admin\Notice;
use BSFW\Slider\Admin\Metabox;
use BSFW\Slider\Admin\Dependencies;
use BSFW\Slider\Frontend\Shortcodes;
use BSFW\Slider\Admin\Custom_Post_Type;
use BSFW\Slider\Admin\Slider_Save_Handler;
use BSFW\Slider\Admin\Slider_Editor;
use BSFW\Slider\Common\Carbon_Fields_Rest_Guard;
use BSFW\Slider\Common\Vite_Assets;
use BSFW\Slider\Data\Slider_Schema;

/**
 * The core plugin class.
 *
 * This is used to define internationalization, dashboard-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    bsfw_Plugin
 * @subpackage bsfw_Plugin/includes
 * @author     Your Name <email@admin.com>
 */
class Plugin {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      bsfw_Plugin_Loader $loader Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string $pluginname The string used to uniquely identify this plugin.
	 */
	protected $pluginname;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string $version The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'BSFW_VERSION' ) ) {
			$this->version = BSFW_VERSION;
		} else {
			$this->version = '1.0.0';
		}

		if ( defined( 'BSFW_PLUGIN_NAME' ) ) {
			$this->pluginname = BSFW_PLUGIN_NAME;
		} else {
			$this->pluginname = 'PluginBoilerplate';
		}
		$this->loader = new Loader();
	}
	/**
	 * Register all of the hooks related to the dashboard functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {
		$plugin_admin = new Admin( $this );
		$notice       = new Notice();
		$dependencies = new Dependencies();
		$metabox      = new Metabox();
		$post_type    = new Custom_Post_Type();
		$save_handler = new Slider_Save_Handler();
		$editor       = new Slider_Editor();
		$rest_guard   = new Carbon_Fields_Rest_Guard();
		$this->loader->add_filter( 'plugin_action_links_' . BSFW_BASENAME, $plugin_admin, 'plugins_setting_links' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue' );
		$this->loader->add_action( 'after_setup_theme', $plugin_admin, 'boot' );
		$this->loader->add_action( 'admin_footer', $notice, 'deactivation_popup' );
		$this->loader->add_action( 'wp_ajax_bsfw_rate_the_plugin', $notice, 'rate_the_plugin_action' );
		$this->loader->add_action( 'admin_init', $dependencies, 'check' );
		$this->loader->add_action( 'init', $post_type, 'register_bs_slider', 0 );
		$this->loader->add_filter( 'manage_' . $post_type->slug . '_posts_columns', $post_type, 'set_shortocode_column' );
		$this->loader->add_action( 'manage_' . $post_type->slug . '_posts_custom_column', $post_type, 'shortocode_column_data', 10, 2 );
		$this->loader->add_action( 'carbon_fields_register_fields', $metabox, 'register_metabox' );
		$this->loader->add_action( 'carbon_fields_register_fields', Slider_Schema::class, 'capture_options' );
		$this->loader->add_action( 'add_meta_boxes', $metabox, 'shortcode_register_meta_box' );
		$this->loader->add_action( 'save_post_' . $post_type->slug, $save_handler, 'save' );
		$this->loader->add_filter( 'redirect_post_location', $save_handler, 'redirect_location', 10, 2 );
		$this->loader->add_filter( 'carbon_fields_container_is_valid_attach', $editor, 'detach_carbon_container', 10, 2 );
		$this->loader->add_filter( 'rest_endpoints', $rest_guard, 'guard' );
		$this->loader->add_filter( 'script_loader_tag', Vite_Assets::class, 'module_tag', 10, 2 );
		$this->loader->add_action( 'admin_notices', Vite_Assets::class, 'admin_notice' );
		$this->loader->add_action( 'add_meta_boxes', $editor, 'add_meta_box' );
		$this->loader->add_action( 'admin_enqueue_scripts', $editor, 'enqueue' );

	}
	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_frontend_hooks() {
		$plugin_frontend = new Frontend( $this );
		$wc_shortcode    = new Shortcodes();
		$this->loader->add_action( 'init', $wc_shortcode, 'shortcode_list' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_frontend, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_frontend, 'enqueue_scripts' );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * Load the dependencies, define the locale, and set the hooks for the Dashboard and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->define_admin_hooks();
		$this->define_frontend_hooks();
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @return    string    The name of the plugin.
	 * @since     1.0.0
	 */
	public function get_plugin_name() {
		return $this->pluginname;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @return    bsfw_Plugin_Loader    Orchestrates the hooks of the plugin.
	 * @since     1.0.0
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @return    string    The version number of the plugin.
	 * @since     1.0.0
	 */
	public function get_version() {
		return $this->version;
	}

}
