<?php
/**
 * Captures Carbon Fields 3.6.9 behaviour as golden fixtures (disposable site only).
 *
 * @package bsfw_Plugin
 * @subpackage bsfw_Plugin/tests
 */

namespace BSFW\Slider\Tests\Wp;

use BSFW\Slider\Data\Slider_Schema;

/**
 * Records what Carbon Fields itself reads, writes and registers; never uses the plugin's repository or writer.
 */
class Golden_Capture {

	/**
	 * Only site this may run on.
	 */
	const HOME_URL = 'http://bsfw-disposable.local';

	/**
	 * Database port of that site.
	 */
	const DB_PORT = 10053;

	/**
	 * Local site ID that must appear in the database data directory.
	 */
	const SITE_ID = 'DDPKd6QRY';

	/**
	 * Refuse to run anywhere but the disposable site with Carbon Fields 3.6.9.
	 *
	 * @return void
	 *
	 * @throws \RuntimeException When a precondition fails.
	 */
	public function guard() {
		global $wpdb;
		$checks = array(
			'WP-CLI'                 => defined( 'WP_CLI' ) && WP_CLI,
			'BSFW_DISPOSABLE_SITE=1' => '1' === getenv( 'BSFW_DISPOSABLE_SITE' ),
			'home_url'               => self::HOME_URL === home_url(),
			'database port'          => self::DB_PORT === (int) $wpdb->get_var( 'SELECT @@port' ),
			'database directory'     => false !== strpos( (string) $wpdb->get_var( 'SELECT @@datadir' ), '/run/' . self::SITE_ID . '/' ),
			'Carbon Fields loaded'   => function_exists( 'carbon_get_post_meta' ) && function_exists( 'carbon_set_post_meta' ) && defined( 'Carbon_Fields\VERSION' ),
			'WooCommerce active'     => function_exists( 'WC' ),
		);
		foreach ( $checks as $label => $ok ) {
			if ( ! $ok ) {
				throw new \RuntimeException( "Refusing to capture: {$label} check failed." );
			}
		}
		if ( Golden_Codec::CARBON_FIELDS !== constant( 'Carbon_Fields\VERSION' ) ) {
			throw new \RuntimeException( 'Refusing to capture: Carbon Fields is ' . constant( 'Carbon_Fields\VERSION' ) . ', expected ' . Golden_Codec::CARBON_FIELDS . '.' );
		}
	}

	/**
	 * Capture every fixture file, verifying no foreign record changed.
	 *
	 * @return array `file name => JSON`.
	 *
	 * @throws \RuntimeException When records outside the capture changed.
	 */
	public function run() {
		$before = $this->snapshot();
		try {
			$environment = array(
				'wordpress'   => get_bloginfo( 'version' ),
				'woocommerce' => WC()->version,
				'php'         => PHP_VERSION,
				'locale'      => get_locale(),
			);
			$files       = array(
				'reads'  => Golden_Codec::to_json( $environment, $this->reads() ),
				'writes' => Golden_Codec::to_json( $environment, $this->writes() ),
				'schema' => Golden_Codec::to_json( $environment, $this->schema() ),
			);
		} finally {
			Fixtures::tear_down();
		}
		if ( $this->snapshot() !== $before ) {
			throw new \RuntimeException( 'Records outside the capture changed; nothing written.' );
		}

		return $files;
	}

	/**
	 * carbon_get_post_meta() for every read case, plus the unknown-field / post 0 / missing-post reads.
	 *
	 * @return array
	 */
	private function reads() {
		global $wpdb;
		$cases = array();
		foreach ( array_merge( Fixtures::read_cases(), Fixtures::golden_cases() ) as $label => $case ) {
			try {
				$id              = Fixtures::slider( $case[1] );
				$cases[ $label ] = array_merge(
					array(
						'field'   => $case[0],
						'meta_in' => $this->pairs( $case[1] ),
					),
					$this->carbon_read( $id, $case[0] )
				);
			} finally {
				Fixtures::tear_down();
			}
		}
		$missing = (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" ) + 100000; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		try {
			$id                                     = Fixtures::slider( array( '_select_perview' => '6' ) );
			$cases['special unknown field']         = array_merge( array( 'field' => 'not_a_field' ), $this->carbon_read( $id, 'not_a_field' ) );
			$cases['special post 0 text default']   = array_merge( array( 'field' => 'category_button_text' ), $this->carbon_read( 0, 'category_button_text' ) );
			$cases['special missing post repeater'] = array_merge( array( 'field' => 'category_slider' ), $this->carbon_read( $missing, 'category_slider' ) );
			$cases['special missing post text']     = array_merge( array( 'field' => 'category_button_text' ), $this->carbon_read( $missing, 'category_button_text' ) );
		} finally {
			Fixtures::tear_down();
		}

		return $cases;
	}

	/**
	 * carbon_set_post_meta() rows and the values carbon_get_post_meta() reads back, for every write case.
	 *
	 * @return array
	 */
	private function writes() {
		$cases = array();
		try {
			$img1 = Fixtures::attachment();
			$img2 = Fixtures::attachment();
			$ids  = array(
				$img1 => 1,
				$img2 => 2,
			);
			foreach ( Fixtures::write_cases( (string) $img1, (string) $img2 ) as $label => $fields ) {
				$id       = Fixtures::slider( array() );
				$warnings = array();
				set_error_handler( array( new Warning_Collector( $warnings ), 'collect' ), E_WARNING | E_NOTICE | E_DEPRECATED ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
				try {
					foreach ( $fields as $name => $value ) {
						carbon_set_post_meta( $id, $name, Fixtures::carbon_value( $name, $value ) );
					}
					$read = array();
					foreach ( array_keys( $fields ) as $name ) {
						$read[ $name ] = Golden_Codec::encode( Golden_Codec::mask_value( array( $name => carbon_get_post_meta( $id, $name ) ), $ids )[ $name ] );
					}
				} finally {
					restore_error_handler();
				}
				$cases[ $label ] = array(
					'input'      => Golden_Codec::encode( Golden_Codec::mask_value( $fields, $ids ) ),
					'rows'       => Golden_Codec::encode( Golden_Codec::mask_rows( Fixtures::meta( $id ), $ids ) ),
					'read_after' => $read,
					'warnings'   => $this->clean_warnings( $warnings, $id ),
				);
			}
		} finally {
			Fixtures::tear_down();
		}

		return $cases;
	}

	/**
	 * Registered Carbon Fields definitions for every schema root field, plus container fields the schema does not describe.
	 *
	 * @return array
	 */
	private function schema() {
		$cases = array();
		foreach ( array_keys( Slider_Schema::fields() ) as $name ) {
			$field          = \Carbon_Fields\Helper\Helper::get_field( 'post_meta', '', $name );
			$cases[ $name ] = null === $field ? array( 'registered' => false ) : $this->describe( $field );
		}
		$extra = array();
		foreach ( \Carbon_Fields\Carbon_Fields::resolve( 'container_repository' )->get_containers( 'post_meta' ) as $container ) {
			$names = array();
			foreach ( $container->get_fields() as $field ) {
				$names[ $field->get_base_name() ] = $field->get_type();
			}
			if ( ! isset( $names['select_slider_type'] ) ) {
				continue;
			}
			foreach ( $names as $base => $type ) {
				if ( null === Slider_Schema::field( $base ) ) {
					$extra[ $base ] = $type;
				}
			}
		}
		ksort( $extra, SORT_STRING );
		$cases['@container_extra_fields'] = array( 'fields' => $extra );

		return $cases;
	}

	/**
	 * Description of a registered field (type, default, ordered options, repeater children).
	 *
	 * @param object $field Carbon Fields field.
	 *
	 * @return array
	 */
	private function describe( $field ) {
		$out = array(
			'registered' => true,
			'type'       => $field->get_type(),
			'default'    => Golden_Codec::encode( $field->get_default_value() ),
		);
		if ( method_exists( $field, 'get_options' ) ) {
			$options = $field->get_options();
			if ( 'select_category' === $field->get_base_name() ) {
				$options = array_intersect_key( $options, array_flip( Golden_Codec::KEPT_CATEGORIES ) );
			}
			foreach ( $options as $key => $label ) {
				$options[ $key ] = is_string( $label ) ? str_replace( untrailingslashit( BSFW_URL ), '{plugin_url}', $label ) : $label;
			}
			$out['options'] = Golden_Codec::encode( $options );
		}
		if ( 'complex' === $field->get_type() ) {
			$children = array();
			foreach ( $field->get_group_by_name( Slider_Schema::GROUP_NAME )->get_fields() as $child ) {
				$children[] = array_merge( array( 'name' => $child->get_base_name() ), $this->describe( $child ) );
			}
			$out['children'] = $children;
		}

		return $out;
	}

	/**
	 * carbon_get_post_meta() with Carbon's warnings and exceptions recorded.
	 *
	 * @param int    $id   Post ID.
	 * @param string $name Field name.
	 *
	 * @return array `carbon` (encoded) or `exception`, plus `warnings`.
	 */
	private function carbon_read( $id, $name ) {
		$warnings = array();
		$out      = array();
		set_error_handler( array( new Warning_Collector( $warnings ), 'collect' ), E_WARNING | E_NOTICE | E_DEPRECATED ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
		try {
			$out['carbon'] = Golden_Codec::encode( carbon_get_post_meta( $id, $name ) );
		} catch ( \Throwable $e ) {
			$out['exception'] = get_class( $e ) . ': ' . $e->getMessage();
		} finally {
			restore_error_handler();
		}
		$out['warnings'] = $this->clean_warnings( $warnings, $id );

		return $out;
	}

	/**
	 * Meta rows in insertion order as `[ key, value ]` pairs (a list value adds duplicate rows).
	 *
	 * @param array $meta `meta_key => value|values`.
	 *
	 * @return array
	 */
	private function pairs( array $meta ) {
		$pairs = array();
		foreach ( $meta as $key => $value ) {
			foreach ( (array) $value as $one ) {
				$pairs[] = array( (string) $key, (string) $one );
			}
		}

		return $pairs;
	}

	/**
	 * Warnings without file paths, line numbers or post IDs.
	 *
	 * @param array $warnings Collected messages.
	 * @param int   $id       Post ID of the case.
	 *
	 * @return array
	 */
	private function clean_warnings( array $warnings, $id ) {
		$out = array();
		foreach ( $warnings as $warning ) {
			$warning = preg_replace( '/ @ [^@]*$/', '', $warning );
			$out[]   = $id ? str_replace( (string) $id, '<post>', $warning ) : $warning;
		}

		return $out;
	}

	/**
	 * Fingerprint of posts, post meta, users and terms (to prove the capture leaves nothing behind).
	 *
	 * @return array
	 */
	private function snapshot() {
		global $wpdb;
		$out = array();
		foreach ( array(
			'posts'    => "SELECT ID, post_type, post_status, post_modified FROM {$wpdb->posts} ORDER BY ID",
			'postmeta' => "SELECT meta_id, post_id, meta_key, meta_value FROM {$wpdb->postmeta} ORDER BY meta_id",
			'users'    => "SELECT ID, user_login FROM {$wpdb->users} ORDER BY ID",
			'terms'    => "SELECT tt.term_taxonomy_id, tt.taxonomy, tt.count, t.slug FROM {$wpdb->term_taxonomy} tt JOIN {$wpdb->terms} t USING (term_id) ORDER BY tt.term_taxonomy_id",
		) as $table => $sql ) {
			$out[ $table ] = md5( (string) wp_json_encode( $wpdb->get_results( $sql, ARRAY_N ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		}

		return $out;
	}
}
