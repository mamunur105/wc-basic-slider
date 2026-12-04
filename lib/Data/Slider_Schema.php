<?php
/**
 * Metadata contract of the bs_slider post type.
 *
 * @link       https://wordpress.org/plugins/wc-basic-slider/
 * @since      2.3.0
 *
 * @package    bsfw_Plugin
 * @subpackage bsfw_Plugin/Data
 */

namespace BSFW\Slider\Data;

use BSFW\Slider\Common\Helpers;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Describes every stored slider field: type, options, default and repeater structure.
 *
 * Mirrors the field definitions of the former Carbon Fields container "Slider Settings" (golden fixture: tests/fixtures/golden/schema.json).
 * Field names and storage formats are unchanged; unused legacy fields stay readable.
 */
class Slider_Schema {

	/**
	 * Single-line text.
	 */
	const TYPE_TEXT = 'text';

	/**
	 * Multi-line text.
	 */
	const TYPE_TEXTAREA = 'textarea';

	/**
	 * Checkbox stored as `yes` / ``.
	 */
	const TYPE_CHECKBOX = 'checkbox';

	/**
	 * Select / radio-image with a fixed option list.
	 */
	const TYPE_SELECT = 'select';

	/**
	 * Attachment ID stored as a string.
	 */
	const TYPE_IMAGE = 'image';

	/**
	 * Repeater with a single `_` group.
	 */
	const TYPE_COMPLEX = 'complex';

	/**
	 * Value a checked checkbox stores.
	 */
	const CHECKBOX_ON = 'yes';

	/**
	 * Only group name the repeaters use (Carbon Fields default group).
	 */
	const GROUP_NAME = '_';

	/**
	 * Key exposing the group name in every repeater row.
	 */
	const TYPE_KEY = '_type';

	/**
	 * Accepted format of a new CSS height (`format` of the `height_for_min_*` fields); `` is always accepted.
	 */
	const FORMAT_CSS_LENGTH = '/^\d+(\.\d+)?(px|vh|vw|em|rem|%)$/D';

	/**
	 * Accepted format of a new animation duration or delay; `` is always accepted.
	 */
	const FORMAT_TIME = '/^\d+(\.\d+)?m?s$/D';

	/**
	 * Image size used when a slider has no valid image size stored (the original upload).
	 */
	const IMAGE_SIZE_FULL = 'full';

	/**
	 * Option lists captured at field-registration time, keyed by option source.
	 *
	 * @var array
	 */
	private static $captured = array();

	/**
	 * All root fields in registration order.
	 *
	 * Each definition: `type`, optional `default`, optional `options` (option-source name), optional `fields` (repeaters),
	 * optional `format` (regular expression a new non-empty text value must match).
	 *
	 * @return array<string,array>
	 */
	public static function fields() {
		return array(
			'select_slider_type'        => array(
				'type'    => self::TYPE_SELECT,
				'options' => 'slider_type',
			),
			'category_layout'           => array(
				'type'    => self::TYPE_SELECT,
				'options' => 'category_layout',
			),
			'category_content_position' => array(
				'type'    => self::TYPE_SELECT,
				'options' => 'content_position',
			),
			'category_slider'           => array(
				'type'   => self::TYPE_COMPLEX,
				'fields' => array(
					'select_category' => array(
						'type'    => self::TYPE_SELECT,
						'options' => 'category',
					),
					'category_image'  => array( 'type' => self::TYPE_IMAGE ),
				),
			),
			'slider_item'               => array(
				'type'   => self::TYPE_COMPLEX,
				'fields' => array(
					'main_slider_image' => array( 'type' => self::TYPE_IMAGE ),
					'slider_title'      => array(
						'type'   => self::TYPE_COMPLEX,
						'fields' => array(
							'main_slider_title'       => array( 'type' => self::TYPE_TEXTAREA ),
							'animation_duration'      => array(
								'type'   => self::TYPE_TEXT,
								'format' => self::FORMAT_TIME,
							),
							'animation_delay'         => array(
								'type'   => self::TYPE_TEXT,
								'format' => self::FORMAT_TIME,
							),
							'select_slider_animation' => array(
								'type'    => self::TYPE_SELECT,
								'options' => 'animation',
							),
						),
					),
				),
			),
			'select_perview'            => array(
				'type'    => self::TYPE_SELECT,
				'options' => 'perview',
			),
			'use_default_image_size'    => array( 'type' => self::TYPE_CHECKBOX ),
			'select_image_size'         => array(
				'type'    => self::TYPE_SELECT,
				'options' => 'image_size',
			),
			'image_width'               => array( 'type' => self::TYPE_TEXT ),
			'image_height'              => array( 'type' => self::TYPE_TEXT ),
			'slider_pagination'         => array( 'type' => self::TYPE_CHECKBOX ),
			'slider_arrow'              => array( 'type' => self::TYPE_CHECKBOX ),
			'hide_title'                => array( 'type' => self::TYPE_CHECKBOX ),
			'hide_button'               => array( 'type' => self::TYPE_CHECKBOX ),
			'category_button_text'      => array(
				'type'    => self::TYPE_TEXT,
				'default' => 'Shop',
			),
			'height_for_min_1200'       => array(
				'type'   => self::TYPE_TEXT,
				'format' => self::FORMAT_CSS_LENGTH,
			),
			'height_for_min_992'        => array(
				'type'   => self::TYPE_TEXT,
				'format' => self::FORMAT_CSS_LENGTH,
			),
			'height_for_min_768'        => array(
				'type'   => self::TYPE_TEXT,
				'format' => self::FORMAT_CSS_LENGTH,
			),
			'height_for_min_600'        => array(
				'type'   => self::TYPE_TEXT,
				'format' => self::FORMAT_CSS_LENGTH,
			),
			'height_for_min_320'        => array(
				'type'   => self::TYPE_TEXT,
				'format' => self::FORMAT_CSS_LENGTH,
			),
			// Category slider items per view below desktop widths ('' = automatic, the former fixed breakpoints).
			'perview_for_min_768'       => array(
				'type'    => self::TYPE_SELECT,
				'options' => 'perview_responsive',
			),
			'perview_for_min_450'       => array(
				'type'    => self::TYPE_SELECT,
				'options' => 'perview_responsive',
			),
			'perview_for_min_320'       => array(
				'type'    => self::TYPE_SELECT,
				'options' => 'perview_responsive',
			),
		);
	}

	/**
	 * Definition of one root field.
	 *
	 * @param string $name Field name.
	 *
	 * @return array|null
	 */
	public static function field( $name ) {
		$fields = self::fields();

		return isset( $fields[ $name ] ) ? $fields[ $name ] : null;
	}

	/**
	 * Option list (`value => label`) for an option source, in the order the editor shows it.
	 *
	 * The first entry is the fallback for missing or invalid stored values.
	 *
	 * @param string $source Option-source name from a field definition.
	 *
	 * @return array
	 */
	public static function options( $source ) {
		if ( isset( self::$captured[ $source ] ) ) {
			return self::$captured[ $source ];
		}

		switch ( $source ) {
			case 'slider_type':
				return array(
					'category_slider' => 'category_slider',
					'main_slider'     => 'main_slider',
				);
			case 'category_layout':
				return array(
					'slider' => 'slider',
					'grid'   => 'grid',
				);
			case 'content_position':
				return array(
					'below-content'   => 'below-content',
					'overlay-content' => 'overlay-content',
				);
			case 'perview':
				return array(
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				);
			case 'perview_responsive':
				return array(
					''  => '',
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				);
			case 'image_size':
				self::$captured['image_size'] = self::image_size_options();

				return self::$captured['image_size'];
			case 'animation':
				return Helpers::dropdown_animation();
			case 'category':
				return self::category_options();
		}

		return array();
	}

	/**
	 * Image size options: every registered size (the first stays the Carbon Fields read fallback), then `full`.
	 *
	 * `full` is appended rather than prepended so stored values read exactly as before; the editor and the
	 * frontend use Slider_Repository::display_image_size() to default to it.
	 *
	 * @return array `size => label`.
	 */
	private static function image_size_options() {
		$sizes = Helpers::get_all_image_sizes();
		if ( ! isset( $sizes[ self::IMAGE_SIZE_FULL ] ) ) {
			$sizes[ self::IMAGE_SIZE_FULL ] = self::IMAGE_SIZE_FULL;
		}

		return $sizes;
	}

	/**
	 * Capture the site-dependent option lists on `init` (priority 0).
	 *
	 * Carbon Fields 3.6.9 validated stored values against the options it built at that moment; image sizes or
	 * category counts added later in the request were not valid there. Capturing at the same moment keeps reads
	 * identical. Without a capture, the lists are built on first use and reused for the rest of the request.
	 *
	 * @return void
	 */
	public static function capture_options() {
		self::$captured = array();
		self::options( 'image_size' );
		self::category_options();
	}

	/**
	 * Forget captured option lists (after categories or image sizes change within the same process).
	 *
	 * @return void
	 */
	public static function reset_captured_options() {
		self::$captured = array();
	}

	/**
	 * Selectable product categories: `'' => placeholder` followed by every product_cat slug whose count is above zero.
	 *
	 * Same rule as the former Carbon Fields category option list.
	 *
	 * @return array
	 */
	public static function category_options() {
		if ( isset( self::$captured['category'] ) ) {
			return self::$captured['category'];
		}

		global $wpdb;
		$options = array( '' => '--Select One--' );
		$rows    = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			"SELECT ter.name, ter.slug, tax.count
			FROM {$wpdb->term_taxonomy} AS tax, {$wpdb->terms} AS ter
			WHERE tax.taxonomy = 'product_cat'
			AND ter.term_id = tax.term_id
			AND tax.count > 0"
		);
		foreach ( (array) $rows as $row ) {
			$options[ $row->slug ] = $row->name . ' (' . $row->count . ')';
		}
		self::$captured['category'] = $options;

		return $options;
	}

	/**
	 * Whether a stored category slug is currently selectable (exists and has products).
	 *
	 * @param mixed $slug Stored slug.
	 *
	 * @return bool
	 */
	public static function is_available_category( $slug ) {
		$slug = (string) $slug;

		return '' !== $slug && null !== self::match_option( $slug, self::category_options() );
	}

	/**
	 * Find a stored value among option keys using Carbon Fields' strict string comparison.
	 *
	 * @param mixed $value   Stored value.
	 * @param array $options Option list.
	 *
	 * @return int|string|null Matching option key in its PHP key type (numeric keys are ints), or null.
	 */
	public static function match_option( $value, array $options ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return null;
		}

		$needle = (string) $value;
		foreach ( array_keys( $options ) as $key ) {
			if ( (string) $key === $needle ) {
				return $key;
			}
		}

		return null;
	}
}
