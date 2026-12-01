<?php
/**
 * Disposable fixtures for the WordPress test suites.
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Data\Slider_Normalizer;
use BSFW\Slider\Data\Slider_Repository;
use BSFW\Slider\Data\Slider_Schema;

/**
 * Creates and removes test sliders and product categories. Only for disposable sites.
 */
class Fixtures {

	/**
	 * Slug of a category with products (count forced to 1).
	 */
	const CAT_AVAILABLE = 'bsfw-test-available';

	/**
	 * Slug of a category without products.
	 */
	const CAT_EMPTY = 'bsfw-test-empty';

	/**
	 * Numeric slug of a category with products (Carbon Fields returns it as an int).
	 */
	const CAT_NUMERIC = '20240';

	/**
	 * Created post IDs.
	 *
	 * @var int[]
	 */
	private static $posts = array();

	/**
	 * Created user IDs.
	 *
	 * @var int[]
	 */
	private static $users = array();

	/**
	 * Ensure the test categories exist with the required counts.
	 *
	 * Carbon Fields (and the repository) validate slugs against options captured at field registration,
	 * so categories created during a request are only selectable from the next request on.
	 *
	 * @return bool True when every category already existed before this request.
	 */
	public static function ensure_categories() {
		global $wpdb;
		$ready = true;
		foreach ( array(
			self::CAT_AVAILABLE => 1,
			self::CAT_EMPTY     => 0,
			self::CAT_NUMERIC   => 3,
		) as $slug => $count ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( ! $term ) {
				$ready  = false;
				$insert = wp_insert_term( 'BSFW test ' . $slug, 'product_cat', array( 'slug' => $slug ) );
				if ( is_wp_error( $insert ) ) {
					continue;
				}
				$term = get_term( $insert['term_id'], 'product_cat' );
			}
			if ( (int) $term->count !== $count ) {
				$ready = false;
				$wpdb->update( $wpdb->term_taxonomy, array( 'count' => $count ), array( 'term_taxonomy_id' => $term->term_taxonomy_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				clean_term_cache( array( $term->term_id ), 'product_cat' );
			}
		}

		return $ready;
	}

	/**
	 * Delete the test categories.
	 *
	 * @return void
	 */
	public static function remove_categories() {
		foreach ( array( self::CAT_AVAILABLE, self::CAT_EMPTY, self::CAT_NUMERIC ) as $slug ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term ) {
				wp_delete_term( $term->term_id, 'product_cat' );
			}
		}
	}

	/**
	 * Create a slider with raw meta rows written exactly as given (no Carbon Fields involved).
	 *
	 * @param array $meta   `meta_key => raw value`; a list value adds duplicate rows.
	 * @param int   $author Author user ID (0 = current user).
	 *
	 * @return int Post ID.
	 */
	public static function slider( array $meta, $author = 0 ) {
		$id            = wp_insert_post(
			array(
				'post_type'   => 'bs_slider',
				'post_status' => 'draft',
				'post_title'  => 'BSFW test fixture',
				'post_author' => $author,
			)
		);
		self::$posts[] = $id;
		foreach ( $meta as $key => $value ) {
			foreach ( (array) $value as $one ) {
				add_post_meta( $id, wp_slash( $key ), wp_slash( $one ) );
			}
		}

		return $id;
	}

	/**
	 * Create an attachment record (no file is written).
	 *
	 * @param bool $image     Image (png) or not (pdf).
	 * @param int  $parent_id Parent post ID (0 = unattached); the attachment gets the parent's author.
	 *
	 * @return int Attachment ID.
	 */
	public static function attachment( $image = true, $parent_id = 0 ) {
		$file          = $image ? 'bsfw-test.png' : 'bsfw-test.pdf';
		$id            = wp_insert_post(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_title'     => 'BSFW test attachment',
				'post_mime_type' => $image ? 'image/png' : 'application/pdf',
				'post_parent'    => $parent_id,
				'post_author'    => $parent_id ? (int) get_post_field( 'post_author', $parent_id ) : 0,
			)
		);
		self::$posts[] = $id;
		update_post_meta( $id, '_wp_attached_file', $file );

		return $id;
	}

	/**
	 * Register a post created elsewhere for removal in tear_down().
	 *
	 * @param int $id Post ID.
	 *
	 * @return void
	 */
	public static function track( $id ) {
		self::$posts[] = (int) $id;
	}

	/**
	 * Create a regular post.
	 *
	 * @param string $status Post status.
	 * @param int    $author Author user ID.
	 *
	 * @return int Post ID.
	 */
	public static function post( $status, $author ) {
		$id            = wp_insert_post(
			array(
				'post_type'   => 'post',
				'post_status' => $status,
				'post_title'  => 'BSFW test post',
				'post_author' => $author,
			)
		);
		self::$posts[] = $id;

		return $id;
	}

	/**
	 * Create a user with a role.
	 *
	 * @param string $role Role.
	 *
	 * @return int User ID.
	 */
	public static function user( $role ) {
		$id            = wp_insert_user(
			array(
				'user_login' => 'bsfw_test_' . $role . '_' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password( 24 ),
				'role'       => $role,
			)
		);
		self::$users[] = $id;

		return $id;
	}

	/**
	 * All meta rows of a post as `key => value|values` (excluding WordPress edit locks), sorted by key.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return array
	 */
	public static function meta( $post_id ) {
		$rows = array();
		foreach ( (array) get_post_meta( $post_id ) as $key => $values ) {
			if ( 0 === strpos( $key, '_edit_' ) ) {
				continue;
			}
			$rows[ $key ] = 1 === count( $values ) ? $values[0] : $values;
		}
		ksort( $rows, SORT_STRING );

		return $rows;
	}

	/**
	 * Delete the posts and users created by this class.
	 *
	 * @return void
	 */
	public static function tear_down() {
		foreach ( self::$posts as $id ) {
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( self::$users as $id ) {
			wp_delete_user( $id );
		}
		self::$posts = array();
		self::$users = array();
	}

	/**
	 * Add the current fingerprints a form built now would submit: root ones in the returned map, nested ones as
	 * `_fingerprints` on rows with a numeric `_source` that submit a nested list (existing entries are kept).
	 *
	 * @param int   $post_id Post ID.
	 * @param array $fields  Payload fields.
	 *
	 * @return array `[ fields, fingerprints ]`.
	 */
	public static function fingerprinted( $post_id, array $fields ) {
		$repository   = new Slider_Repository();
		$fingerprints = array();
		foreach ( $fields as $name => $value ) {
			$definition = Slider_Schema::field( (string) $name );
			if ( null !== $definition && Slider_Schema::TYPE_COMPLEX === $definition['type'] ) {
				$fingerprints[ $name ] = $repository->fingerprint( $post_id, array( $name ) );
				$fields[ $name ]       = self::nested_fingerprints( $repository, $post_id, $definition, $value, array( $name ), array() );
			}
		}

		return array( $fields, $fingerprints );
	}

	/**
	 * Rows with `_fingerprints` added for their nested lists.
	 *
	 * @param Slider_Repository $repository Repository.
	 * @param int               $post_id    Post ID.
	 * @param array             $definition Repeater definition.
	 * @param mixed             $rows       Submitted rows.
	 * @param array             $hierarchy  Repeater path.
	 * @param array             $indexes    Parent stored indexes.
	 *
	 * @return mixed
	 */
	private static function nested_fingerprints( $repository, $post_id, array $definition, $rows, array $hierarchy, array $indexes ) {
		if ( ! is_array( $rows ) ) {
			return $rows;
		}
		foreach ( $rows as $i => $row ) {
			if ( ! is_array( $row ) || ! isset( $row[ Slider_Normalizer::SOURCE_KEY ] ) || ! preg_match( '/^[0-9]+$/D', (string) $row[ Slider_Normalizer::SOURCE_KEY ] ) || is_float( $row[ Slider_Normalizer::SOURCE_KEY ] ) ) {
				continue;
			}
			$at = array_merge( $indexes, array( (int) $row[ Slider_Normalizer::SOURCE_KEY ] ) );
			foreach ( $definition['fields'] as $child => $child_definition ) {
				if ( Slider_Schema::TYPE_COMPLEX !== $child_definition['type'] || ! isset( $row[ $child ] ) ) {
					continue;
				}
				$path = array_merge( $hierarchy, array( $child ) );
				if ( ! isset( $row[ Slider_Normalizer::FINGERPRINTS_KEY ][ $child ] ) ) {
					$rows[ $i ][ Slider_Normalizer::FINGERPRINTS_KEY ][ $child ] = $repository->fingerprint( $post_id, $path, $at );
				}
				$rows[ $i ][ $child ] = self::nested_fingerprints( $repository, $post_id, $child_definition, $row[ $child ], $path, $at );
			}
		}

		return $rows;
	}

	/**
	 * Read-behaviour cases: `label => [ field, meta rows ]`, shared by repository and parity tests.
	 *
	 * @return array
	 */
	public static function read_cases() {
		$a = self::CAT_AVAILABLE;
		return array(
			'checkbox missing'                    => array( 'slider_arrow', array() ),
			"checkbox 'yes'"                      => array( 'slider_arrow', array( '_slider_arrow' => 'yes' ) ),
			"checkbox ''"                         => array( 'slider_arrow', array( '_slider_arrow' => '' ) ),
			"checkbox '1'"                        => array( 'slider_arrow', array( '_slider_arrow' => '1' ) ),
			'perview missing'                     => array( 'select_perview', array() ),
			"perview '6'"                         => array( 'select_perview', array( '_select_perview' => '6' ) ),
			"perview invalid '9'"                 => array( 'select_perview', array( '_select_perview' => '9' ) ),
			'image size missing'                  => array( 'select_image_size', array() ),
			"image size 'medium'"                 => array( 'select_image_size', array( '_select_image_size' => 'medium' ) ),
			'image size invalid'                  => array( 'select_image_size', array( '_select_image_size' => 'bogus-size' ) ),
			'image size woocommerce_thumbnail'    => array( 'select_image_size', array( '_select_image_size' => 'woocommerce_thumbnail' ) ),
			'type missing'                        => array( 'select_slider_type', array() ),
			"type invalid 'x'"                    => array( 'select_slider_type', array( '_select_slider_type' => 'x' ) ),
			"type 'main_slider'"                  => array( 'select_slider_type', array( '_select_slider_type' => 'main_slider' ) ),
			'layout missing'                      => array( 'category_layout', array() ),
			'position missing'                    => array( 'category_content_position', array() ),
			'button text missing (default Shop)'  => array( 'category_button_text', array() ),
			"button text stored ''"               => array( 'category_button_text', array( '_category_button_text' => '' ) ),
			'button text serialized-looking'      => array( 'category_button_text', array( '_category_button_text' => 'b:1;' ) ),
			'button text duplicate rows'          => array( 'category_button_text', array( '_category_button_text' => array( 'first', 'second' ) ) ),
			'height missing'                      => array( 'height_for_min_320', array() ),
			"height '450px'"                      => array( 'height_for_min_320', array( '_height_for_min_320' => '450px' ) ),
			'legacy image_width'                  => array( 'image_width', array( '_image_width' => '300' ) ),
			'legacy use_default_image_size'       => array( 'use_default_image_size', array( '_use_default_image_size' => 'yes' ) ),
			'repeater missing'                    => array( 'category_slider', array() ),
			'repeater empty marker'               => array( 'category_slider', array( '_category_slider|||0|_empty' => '' ) ),
			'repeater row, image missing'         => array(
				'category_slider',
				array(
					'_category_slider|||0|value' => '_',
					'_category_slider|select_category|0|0|value' => $a,
				),
			),
			'repeater row, image string'          => array(
				'category_slider',
				array(
					'_category_slider|||0|value' => '_',
					'_category_slider|select_category|0|0|value' => $a,
					'_category_slider|category_image|0|0|value' => '12',
				),
			),
			'repeater three rows ordered'         => array(
				'category_slider',
				array(
					'_category_slider|||0|value' => '_',
					'_category_slider|||1|value' => '_',
					'_category_slider|||2|value' => '_',
					'_category_slider|select_category|0|0|value' => $a,
					'_category_slider|select_category|1|0|value' => self::CAT_NUMERIC,
					'_category_slider|select_category|2|0|value' => '',
				),
			),
			'repeater rows without marker'        => array( 'category_slider', array( '_category_slider|select_category|0|0|value' => $a ) ),
			'repeater gap 0,2'                    => array(
				'category_slider',
				array(
					'_category_slider|||0|value' => '_',
					'_category_slider|select_category|0|0|value' => $a,
					'_category_slider|||2|value' => '_',
					'_category_slider|select_category|2|0|value' => $a,
				),
			),
			'repeater gap 1,2 (no 0)'             => array(
				'category_slider',
				array(
					'_category_slider|||1|value' => '_',
					'_category_slider|select_category|1|0|value' => $a,
					'_category_slider|||2|value' => '_',
				),
			),
			'repeater foreign marker'             => array(
				'category_slider',
				array(
					'_category_slider|||0|value' => 'other',
					'_category_slider|select_category|0|0|value' => $a,
				),
			),
			'repeater orphan legacy child'        => array(
				'category_slider',
				array(
					'_category_slider|||0|value' => '_',
					'_category_slider|category_custom_url|0|0|value' => 'http://x',
				),
			),
			'category unavailable (empty)'        => array(
				'category_slider',
				array(
					'_category_slider|||0|value' => '_',
					'_category_slider|select_category|0|0|value' => self::CAT_EMPTY,
					'_category_slider|category_image|0|0|value' => '11',
				),
			),
			'category unavailable (unknown slug)' => array(
				'category_slider',
				array(
					'_category_slider|||0|value' => '_',
					'_category_slider|select_category|0|0|value' => 'ghost-slug',
				),
			),
			'category numeric slug'               => array(
				'category_slider',
				array(
					'_category_slider|||0|value' => '_',
					'_category_slider|select_category|0|0|value' => self::CAT_NUMERIC,
				),
			),
			'uppercase simple key only'           => array( 'select_perview', array( '_SELECT_PERVIEW' => '6' ) ),
			'uppercase text key only'             => array( 'category_button_text', array( '_CATEGORY_BUTTON_TEXT' => 'Upper' ) ),
			'uppercase simple + real key'         => array(
				'select_perview',
				array(
					'_SELECT_PERVIEW' => '6',
					'_select_perview' => '5',
				),
			),
			'uppercase repeater keys only'        => array(
				'category_slider',
				array(
					'_CATEGORY_SLIDER|||0|value' => '_',
					'_CATEGORY_SLIDER|select_category|0|0|value' => $a,
				),
			),
			'lookalike _ wildcard key only'       => array(
				'category_slider',
				array(
					'Xcategory_slider|||0|value' => '_',
					'Xcategory_slider|select_category|0|0|value' => $a,
				),
			),
			'lookalike % key only'                => array( 'category_slider', array( '_category%slider|||0|value' => '_' ) ),
			'lookalike longer name only'          => array( 'category_slider', array( '_category_sliders|||0|value' => '_' ) ),
			'slide without layers, no marker'     => array(
				'slider_item',
				array(
					'_slider_item|||0|value' => '_',
					'_slider_item|main_slider_image|0|0|value' => '12',
				),
			),
			'slide with empty layer marker'       => array(
				'slider_item',
				array(
					'_slider_item|||0|value'               => '_',
					'_slider_item|main_slider_image|0|0|value' => '12',
					'_slider_item|slider_title|0|0|_empty' => '',
				),
			),
			'layer with only title'               => array(
				'slider_item',
				array(
					'_slider_item|||0|value'              => '_',
					'_slider_item|main_slider_image|0|0|value' => '12',
					'_slider_item|slider_title|0|0|value' => '_',
					'_slider_item|slider_title:main_slider_title|0:0|0|value' => 'T',
				),
			),
			'nested two slides, layers 2/1'       => array(
				'slider_item',
				array(
					'_slider_item|||0|value'              => '_',
					'_slider_item|||1|value'              => '_',
					'_slider_item|main_slider_image|0|0|value' => '12',
					'_slider_item|main_slider_image|1|0|value' => '13',
					'_slider_item|slider_title|0|0|value' => '_',
					'_slider_item|slider_title|0|1|value' => '_',
					'_slider_item|slider_title|1|0|value' => '_',
					'_slider_item|slider_title:main_slider_title|0:0|0|value' => 'S0L0',
					'_slider_item|slider_title:main_slider_title|0:1|0|value' => 'S0L1 "q" <b>x</b>',
					'_slider_item|slider_title:main_slider_title|1:0|0|value' => "S1L0\nline2",
					'_slider_item|slider_title:select_slider_animation|0:0|0|value' => 'fadeIn',
					'_slider_item|slider_title:select_slider_animation|0:1|0|value' => 'notAnAnimation',
					'_slider_item|slider_title:animation_duration|1:0|0|value' => '0.5s',
					'_slider_item|slider_title:animation_delay|1:0|0|value' => '0.2s',
				),
			),
			'nested layer gap'                    => array(
				'slider_item',
				array(
					'_slider_item|||0|value'              => '_',
					'_slider_item|slider_title|0|0|value' => '_',
					'_slider_item|slider_title|0|2|value' => '_',
					'_slider_item|slider_title:main_slider_title|0:2|0|value' => 'lost?',
				),
			),
			'repeater _type child (corrupt)'      => array(
				'category_slider',
				array(
					'_category_slider|||0|value'       => '_',
					'_category_slider|_type|0|0|value' => 'x',
				),
			),
		);
	}
}
