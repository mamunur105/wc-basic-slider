<?php
/**
 * Slider Settings editor (React) for the bs_slider edit screen.
 *
 * @link       https://wordpress.org/plugins/wc-basic-slider/
 * @since      2.3.0
 *
 * @package    bsfw_Plugin
 * @subpackage bsfw_Plugin/admin
 */

namespace BSFW\Slider\Admin;

use BSFW\Slider\Common\Vite_Assets;
use BSFW\Slider\Data\Slider_Repository;
use BSFW\Slider\Data\Slider_Schema;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * The plugin's slider settings editor (successor of the former Carbon Fields "Slider Settings" meta box).
 *
 * PHP prepares everything the editor shows (form state with fingerprints, labels, options, image previews and the
 * result of the save that led to this screen) as inert JSON; the editor only submits the `bsfw_slider_payload`
 * field with the classic post form, which Slider_Save_Handler processes.
 */
class Slider_Editor {

	/**
	 * Meta box ID (also the editor root element ID).
	 */
	const META_BOX_ID = 'bsfw-slider-settings';

	/**
	 * ID of the JSON element holding the editor data.
	 */
	const DATA_ID = 'bsfw-slider-settings-data';

	/**
	 * Script handle.
	 */
	const SCRIPT_HANDLE = 'bsfw-slider-editor';

	/**
	 * Accepted request ID form (wp_generate_uuid4()).
	 */
	const REQUEST_ID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D';

	/**
	 * Slider metadata reader.
	 *
	 * @var Slider_Repository
	 */
	private $repository;

	/**
	 * Result pulled for this request (`false` until pulled).
	 *
	 * @var array|false
	 */
	private $result = false;

	/**
	 * Set up the reader.
	 *
	 * @param Slider_Repository|null $repository Reader (a new one when null).
	 */
	public function __construct( $repository = null ) {
		$this->repository = $repository instanceof Slider_Repository ? $repository : new Slider_Repository();
	}

	/**
	 * `add_meta_boxes` callback: register the editor meta box on slider screens.
	 *
	 * @param string $post_type Post type.
	 *
	 * @return void
	 */
	public function add_meta_box( $post_type ) {
		if ( BSFW_POST_TYPE !== $post_type ) {
			return;
		}
		add_meta_box( self::META_BOX_ID, esc_html__( 'Slider Settings', 'wc-basic-slider' ), array( $this, 'render' ), BSFW_POST_TYPE, 'normal', 'high' );
	}

	/**
	 * `admin_enqueue_scripts` callback: load the editor on the slider add/edit screens.
	 *
	 * @param string $hook Admin page hook.
	 *
	 * @return void
	 */
	public function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || BSFW_POST_TYPE !== $screen->post_type ) {
			return;
		}
		$post = get_post();
		wp_enqueue_media( $post ? array( 'post' => $post->ID ) : array() );
		if ( ! Vite_Assets::register_script( self::SCRIPT_HANDLE, 'src/scripts/slider-editor/index.tsx', array( 'wp-element', 'wp-i18n' ) ) ) {
			return;
		}
		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_set_script_translations( self::SCRIPT_HANDLE, 'wc-basic-slider' );
	}

	/**
	 * Meta box callback: the editor root and its data as non-executable JSON.
	 *
	 * @param \WP_Post $post Post.
	 *
	 * @return void
	 */
	public function render( $post ) {
		$json = wp_json_encode( $this->bootstrap( $post ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		printf(
			'<div id="%1$s-root" class="bsfw-editor"><p>%2$s</p></div><script type="application/json" id="%3$s">%4$s</script>',
			esc_attr( self::META_BOX_ID ),
			esc_html__( 'Loading slider settings…', 'wc-basic-slider' ),
			esc_attr( self::DATA_ID ),
			$json ? $json : '{}' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with <, >, &, ' and " hex-escaped inside a non-executable script element.
		);
		echo '<noscript><p>' . esc_html__( 'JavaScript is required to edit slider settings.', 'wc-basic-slider' ) . '</p></noscript>';
	}

	/**
	 * Everything the editor needs.
	 *
	 * @param \WP_Post $post Post.
	 *
	 * @return array
	 */
	public function bootstrap( $post ) {
		$state = $this->repository->form_state( $post->ID );

		return array(
			'postId'      => (int) $post->ID,
			'payloadName' => Slider_Save_Handler::PAYLOAD_FIELD,
			'version'     => Slider_Save_Handler::PAYLOAD_VERSION,
			'state'       => $state,
			'schema'      => $this->schema( Slider_Schema::fields() ),
			'tabs'        => $this->tabs(),
			'images'      => $this->images( $state['fields'] ),
			'result'      => $this->result( $post->ID ),
		);
	}

	/**
	 * Result of the save that redirected to this screen, pulled once (read-once in Slider_Save_Handler).
	 *
	 * `requested` is true when the URL carried a well-formed request ID; `record` is null when no matching record
	 * exists for this user, post and request (unknown outcome).
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return array{requested:bool,record:array|null}
	 */
	public function result( $post_id ) {
		if ( false !== $this->result ) {
			return $this->result;
		}
		$request_id   = isset( $_GET[ Slider_Save_Handler::RESULT_QUERY_ARG ] ) && is_string( $_GET[ Slider_Save_Handler::RESULT_QUERY_ARG ] ) ? sanitize_text_field( wp_unslash( $_GET[ Slider_Save_Handler::RESULT_QUERY_ARG ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only lookup bound to the current user.
		$requested    = 1 === preg_match( self::REQUEST_ID_PATTERN, $request_id );
		$this->result = array(
			'requested' => $requested,
			'record'    => $requested ? Slider_Save_Handler::pull_result( $post_id, $request_id ) : null,
		);

		return $this->result;
	}

	/**
	 * Schema for the editor: types, defaults, formats (as JavaScript pattern sources) and resolved option lists.
	 *
	 * @param array $fields Field definitions.
	 *
	 * @return array
	 */
	private function schema( array $fields ) {
		$labels = array(
			'slider_type'      => array(
				'category_slider' => __( 'Category slider', 'wc-basic-slider' ),
				'main_slider'     => __( 'Promotional slider', 'wc-basic-slider' ),
			),
			'category_layout'  => array(
				'slider' => __( 'Carousel', 'wc-basic-slider' ),
				'grid'   => __( 'Grid', 'wc-basic-slider' ),
			),
			'content_position' => array(
				'below-content'   => __( 'Below the image', 'wc-basic-slider' ),
				'overlay-content' => __( 'Over the image', 'wc-basic-slider' ),
			),
			'perview_responsive' => array(
				''  => __( 'Automatic', 'wc-basic-slider' ),
				'1' => __( '1 Item', 'wc-basic-slider' ),
				'2' => __( '2 Items', 'wc-basic-slider' ),
				'3' => __( '3 Items', 'wc-basic-slider' ),
				'4' => __( '4 Items', 'wc-basic-slider' ),
				'5' => __( '5 Items', 'wc-basic-slider' ),
				'6' => __( '6 Items', 'wc-basic-slider' ),
			),
			'perview'          => array(
				'3' => __( '3 Items', 'wc-basic-slider' ),
				'4' => __( '4 Items', 'wc-basic-slider' ),
				'5' => __( '5 Items', 'wc-basic-slider' ),
				'6' => __( '6 Items', 'wc-basic-slider' ),
			),
		);
		$out    = array();
		foreach ( $fields as $name => $definition ) {
			$field = array( 'type' => $definition['type'] );
			if ( isset( $definition['default'] ) ) {
				$field['default'] = $definition['default'];
			}
			if ( isset( $definition['format'] ) ) {
				$field['pattern'] = preg_replace( '#^/(.*)/D$#', '$1', $definition['format'] );
			}
			if ( isset( $definition['options'] ) ) {
				$field['options'] = array();
				foreach ( Slider_Schema::options( $definition['options'] ) as $value => $label ) {
					$value              = (string) $value;
					$field['options'][] = array(
						'value' => $value,
						'label' => isset( $labels[ $definition['options'] ][ $value ] ) ? $labels[ $definition['options'] ][ $value ] : wp_strip_all_tags( (string) $label ),
					);
				}
			}
			if ( isset( $definition['fields'] ) ) {
				$field['fields'] = $this->schema( $definition['fields'] );
			}
			$out[ $name ] = $field;
		}

		return $out;
	}

	/**
	 * Tabs, labels, help texts and display conditions (same grouping as the former Carbon Fields container).
	 *
	 * @return array
	 */
	private function tabs() {
		$category = array(
			'field' => 'select_slider_type',
			'value' => 'category_slider',
		);
		$main     = array(
			'field' => 'select_slider_type',
			'value' => 'main_slider',
		);

		return array(
			array(
				'id'     => 'settings',
				'label'  => __( 'Settings', 'wc-basic-slider' ),
				'fields' => array(
					$this->heading( __( 'Slider type', 'wc-basic-slider' ), __( 'Show product categories or your own promotional slides.', 'wc-basic-slider' ) ),
					$this->item(
						'select_slider_type',
						__( 'Choose a slider type', 'wc-basic-slider' ),
						'',
						null,
						$this->images_for(
							array(
								'category_slider' => 'slider-type-category.svg',
								'main_slider'     => 'slider-type-promotional.svg',
							)
						)
					),
					$this->heading( __( 'Category layout', 'wc-basic-slider' ), __( 'How the categories are arranged and where their title and button appear.', 'wc-basic-slider' ), $category ),
					$this->item(
						'category_layout',
						__( 'Layout', 'wc-basic-slider' ),
						__( 'Show the categories in a sliding row or as a grid.', 'wc-basic-slider' ),
						$category,
						$this->images_for(
							array(
								'slider' => 'layout-carousel.svg',
								'grid'   => 'layout-grid.svg',
							)
						)
					),
					$this->item(
						'category_content_position',
						__( 'Content position', 'wc-basic-slider' ),
						__( 'Where the category title and button are shown.', 'wc-basic-slider' ),
						$category,
						$this->images_for(
							array(
								'below-content'   => 'content-below.svg',
								'overlay-content' => 'content-overlay.svg',
							)
						)
					),
				),
			),
			array(
				'id'     => 'items',
				'label'  => __( 'Slider Items', 'wc-basic-slider' ),
				'fields' => array(
					array_merge(
						$this->item( 'category_slider', __( 'Categories', 'wc-basic-slider' ), '', $category ),
						array(
							'rowLabel' => __( 'Category', 'wc-basic-slider' ),
							'children' => array(
								$this->item( 'select_category', __( 'Category', 'wc-basic-slider' ), __( 'Only categories that contain products are listed.', 'wc-basic-slider' ) ),
								$this->item(
									'category_image',
									__( 'Category image', 'wc-basic-slider' ),
									__( 'Leave empty to use the image of the category.', 'wc-basic-slider' ),
									array(
										'field'   => 'select_category',
										'value'   => '',
										'compare' => '!=',
									)
								),
							),
						)
					),
					array_merge(
						$this->item( 'slider_item', __( 'Slides', 'wc-basic-slider' ), '', $main ),
						array(
							'rowLabel' => __( 'Slide', 'wc-basic-slider' ),
							'children' => array(
								$this->item( 'main_slider_image', __( 'Slide image', 'wc-basic-slider' ) ),
								array_merge(
									$this->item( 'slider_title', __( 'Text layers', 'wc-basic-slider' ) ),
									array(
										'rowLabel' => __( 'Layer', 'wc-basic-slider' ),
										'children' => array(
											$this->item( 'main_slider_title', __( 'Text', 'wc-basic-slider' ), __( 'Text shown on the slide.', 'wc-basic-slider' ) ),
											$this->item( 'animation_duration', __( 'Animation duration', 'wc-basic-slider' ), __( 'How long the animation runs, e.g. 0.5s or 500ms.', 'wc-basic-slider' ) ),
											$this->item( 'animation_delay', __( 'Animation delay', 'wc-basic-slider' ), __( 'Wait before the animation starts, e.g. 0.3s.', 'wc-basic-slider' ) ),
											$this->item( 'select_slider_animation', __( 'Animation', 'wc-basic-slider' ), __( 'How the text enters the slide.', 'wc-basic-slider' ) ),
										),
									)
								),
							),
						)
					),
				),
			),
			array(
				'id'     => 'additional',
				'label'  => __( 'Additional', 'wc-basic-slider' ),
				'fields' => array(
					$this->heading( __( 'Display', 'wc-basic-slider' ), __( 'Navigation and content shown on the slider.', 'wc-basic-slider' ) ),
					$this->item( 'slider_pagination', __( 'Show pagination', 'wc-basic-slider' ), __( 'Dots below the slider.', 'wc-basic-slider' ) ),
					$this->item( 'slider_arrow', __( 'Show arrows', 'wc-basic-slider' ), __( 'Previous and next buttons.', 'wc-basic-slider' ) ),
					$this->item( 'hide_title', __( 'Hide category title', 'wc-basic-slider' ), '', $category ),
					$this->item( 'hide_button', __( 'Hide button', 'wc-basic-slider' ), '', $category ),
					$this->item( 'category_button_text', __( 'Button text', 'wc-basic-slider' ), __( 'Leave empty for the default text (Shop).', 'wc-basic-slider' ), $category ),
					$this->heading( __( 'Image size', 'wc-basic-slider' ), __( 'Size of the images shown in the slider.', 'wc-basic-slider' ) ),
					$this->item( 'use_default_image_size', __( 'Use a registered image size', 'wc-basic-slider' ) ),
					$this->item(
						'select_image_size',
						__( 'Image size', 'wc-basic-slider' ),
						'',
						array(
							'field' => 'use_default_image_size',
							'value' => true,
						)
					),
					$this->item(
						'image_width',
						__( 'Image width', 'wc-basic-slider' ),
						'',
						array(
							'field' => 'use_default_image_size',
							'value' => false,
						)
					),
					$this->item(
						'image_height',
						__( 'Image height', 'wc-basic-slider' ),
						'',
						array(
							'field' => 'use_default_image_size',
							'value' => false,
						)
					),
				),
			),
			array(
				'id'     => 'responsive',
				'label'  => __( 'Responsive', 'wc-basic-slider' ),
				'fields' => array(
					$this->heading( __( 'Slider height', 'wc-basic-slider' ), __( 'Height per screen width, e.g. 750px. An empty value uses the next smaller screen size (500px if all are empty).', 'wc-basic-slider' ), $main ),
					$this->item( 'height_for_min_1200', __( 'Large desktops', 'wc-basic-slider' ), __( 'Screens 1200px and wider.', 'wc-basic-slider' ), $main ),
					$this->item( 'height_for_min_992', __( 'Desktops', 'wc-basic-slider' ), __( 'Screens 992px and wider.', 'wc-basic-slider' ), $main ),
					$this->item( 'height_for_min_768', __( 'Tablets', 'wc-basic-slider' ), __( 'Screens 768px and wider.', 'wc-basic-slider' ), $main ),
					$this->item( 'height_for_min_600', __( 'Large phones', 'wc-basic-slider' ), __( 'Screens 600px and wider.', 'wc-basic-slider' ), $main ),
					$this->item( 'height_for_min_320', __( 'Small phones', 'wc-basic-slider' ), __( 'Screens narrower than 600px.', 'wc-basic-slider' ), $main ),
					$this->heading( __( 'Items per view', 'wc-basic-slider' ), __( 'Number of categories visible at once on each screen size. Automatic uses one less than desktops on tablets and 2 or 1 on phones.', 'wc-basic-slider' ), $category ),
					$this->item( 'select_perview', __( 'Desktops', 'wc-basic-slider' ), __( 'Screens 992px and wider.', 'wc-basic-slider' ), $category ),
					$this->item( 'perview_for_min_768', __( 'Tablets', 'wc-basic-slider' ), __( 'Screens 768px and wider.', 'wc-basic-slider' ), $category ),
					$this->item( 'perview_for_min_450', __( 'Large phones', 'wc-basic-slider' ), __( 'Screens 450px and wider.', 'wc-basic-slider' ), $category ),
					$this->item( 'perview_for_min_320', __( 'Small phones', 'wc-basic-slider' ), __( 'Screens narrower than 450px.', 'wc-basic-slider' ), $category ),
				),
			),
		);
	}

	/**
	 * One layout entry.
	 *
	 * @param string     $name    Field name.
	 * @param string     $label   Label.
	 * @param string     $help    Help text.
	 * @param array|null $show_if Display condition (`field`, `value`, optional `compare` `=`/`!=`).
	 * @param array|null $images  Option images (`value => URL`) for image choices.
	 *
	 * @return array
	 */
	private function item( $name, $label, $help = '', $show_if = null, $images = null ) {
		$item = array(
			'name'  => $name,
			'label' => $label,
		);
		if ( '' !== $help ) {
			$item['help'] = $help;
		}
		if ( null !== $show_if ) {
			$item['showIf'] = $show_if;
		}
		if ( null !== $images ) {
			$item['optionImages'] = $images;
		}

		return $item;
	}

	/**
	 * Card heading: starts a new card in the editor; fields up to the next heading belong to it.
	 *
	 * @param string     $title       Card title.
	 * @param string     $description Short description under the title.
	 * @param array|null $show_if     Display condition for the whole card.
	 *
	 * @return array
	 */
	private function heading( $title, $description = '', $show_if = null ) {
		$item = array( 'heading' => $title );
		if ( '' !== $description ) {
			$item['description'] = $description;
		}
		if ( null !== $show_if ) {
			$item['showIf'] = $show_if;
		}

		return $item;
	}

	/**
	 * Option image URLs from file names in assets/images.
	 *
	 * @param array $files `value => file name`.
	 *
	 * @return array
	 */
	private function images_for( array $files ) {
		$urls = array();
		foreach ( $files as $value => $file ) {
			$urls[ $value ] = BSFW_ASSETS . '/images/' . $file;
		}

		return $urls;
	}

	/**
	 * Previews of the stored image IDs: `id => { status, url?, alt?, title? }`.
	 *
	 * `status`: `ok` (preview included), `missing` (no such image attachment; the ID is kept until removed) or
	 * `restricted` (exists, but the current user may not read it; no data exposed).
	 *
	 * @param array $fields Form state fields.
	 *
	 * @return array
	 */
	private function images( array $fields ) {
		$ids = array();
		foreach ( isset( $fields['category_slider'] ) && is_array( $fields['category_slider'] ) ? $fields['category_slider'] : array() as $row ) {
			$ids[] = isset( $row['category_image'] ) ? $row['category_image'] : '';
		}
		foreach ( isset( $fields['slider_item'] ) && is_array( $fields['slider_item'] ) ? $fields['slider_item'] : array() as $row ) {
			$ids[] = isset( $row['main_slider_image'] ) ? $row['main_slider_image'] : '';
		}

		$images = array();
		foreach ( array_unique( array_map( 'strval', $ids ) ) as $id ) {
			if ( ! preg_match( '/^[1-9][0-9]*$/D', $id ) ) {
				continue;
			}
			if ( 'attachment' !== get_post_type( (int) $id ) || ! wp_attachment_is_image( (int) $id ) ) {
				$images[ $id ] = array( 'status' => 'missing' );
			} elseif ( ! current_user_can( 'read_post', (int) $id ) ) {
				$images[ $id ] = array( 'status' => 'restricted' );
			} else {
				$images[ $id ] = array(
					'status' => 'ok',
					'url'    => (string) wp_get_attachment_image_url( (int) $id, 'medium' ),
					'alt'    => (string) get_post_meta( (int) $id, '_wp_attachment_image_alt', true ),
					'title'  => get_the_title( (int) $id ),
				);
			}
		}

		return $images;
	}
}
