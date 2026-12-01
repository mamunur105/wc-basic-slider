<?php
/**
 * Access control for the Carbon Fields attachment REST route.
 *
 * @link       https://wordpress.org/plugins/wc-basic-slider/
 * @since      2.3.0
 *
 * @package    bsfw_Plugin
 * @subpackage bsfw_Plugin/Common
 */

namespace BSFW\Slider\Common;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Carbon Fields 3.x registers `GET /carbon-fields/v1/attachment` with a permission callback that always allows access,
 * and answers for any post ID. Anonymous visitors could read file names and URLs of private attachments and of
 * attachments of draft or private posts, and probe which post IDs exist.
 *
 * Through the core `rest_endpoints` filter (no change to Carbon Fields), only that route's permission callback is
 * replaced: the request is allowed only when it resolves to an existing attachment that is public or that the current
 * user can read (`read_post`), the same visibility as the core `/wp/v2/media/{id}` route. Every other route is untouched.
 * Carbon Fields' own field previews keep working for every attachment core itself shows to the requester.
 */
class Carbon_Fields_Rest_Guard {

	/**
	 * Route guarded (Carbon Fields default vendor and version).
	 */
	const ROUTE = '/carbon-fields/v1/attachment';

	/**
	 * `rest_endpoints` filter: put this class's permission check on the attachment route.
	 *
	 * @param array $endpoints Registered endpoints (`route => handlers`).
	 *
	 * @return array
	 */
	public function guard( $endpoints ) {
		if ( ! is_array( $endpoints ) || empty( $endpoints[ self::ROUTE ] ) || ! is_array( $endpoints[ self::ROUTE ] ) ) {
			return $endpoints;
		}
		foreach ( $endpoints[ self::ROUTE ] as $index => $handler ) {
			if ( is_array( $handler ) && isset( $handler['callback'] ) ) {
				$endpoints[ self::ROUTE ][ $index ]['permission_callback'] = array( $this, 'can_read' );
			}
		}

		return $endpoints;
	}

	/**
	 * Permission callback: allow only an existing attachment that is public or readable by the current user.
	 *
	 * Reads the same `type` and `value` input as the Carbon Fields callback (`$_GET`, sanitized the same way), so the
	 * checked attachment is the one that would be returned. A URL that matches no attachment is allowed only when it
	 * yields no post at all (the response then only echoes the URL).
	 *
	 * @return true|\WP_Error
	 */
	public function can_read() {
		$type  = isset( $_GET['type'] ) && is_string( $_GET['type'] ) ? sanitize_text_field( $_GET['type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- mirrors the Carbon Fields callback input exactly; read-only.
		$value = isset( $_GET['value'] ) && is_string( $_GET['value'] ) ? sanitize_text_field( $_GET['value'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- mirrors the Carbon Fields callback input exactly; read-only.

		if ( 'url' === $type ) {
			$id = class_exists( '\Carbon_Fields\Helper\Helper' ) ? (int) \Carbon_Fields\Helper\Helper::get_attachment_id( $value ) : 0;
			if ( 0 === $id ) {
				return null === get_post( 0 ) ? true : $this->deny();
			}
		} elseif ( preg_match( '/^[1-9][0-9]*$/D', $value ) ) {
			$id = (int) $value;
		} else {
			return $this->deny();
		}

		if ( 'attachment' === get_post_type( $id ) && ( $this->is_public( $id ) || current_user_can( 'read_post', $id ) ) ) {
			return true;
		}

		return $this->deny();
	}

	/**
	 * Whether an attachment is public, like core's REST read check: get_post_status() resolves an attachment to its
	 * parent's status (`publish` when unattached), and logged-out visitors may read public statuses without the
	 * `read` capability that `read_post` maps to.
	 *
	 * @param int $id Attachment ID.
	 *
	 * @return bool
	 */
	private function is_public( $id ) {
		$status = get_post_status_object( (string) get_post_status( $id ) );

		return $status && $status->public;
	}

	/**
	 * The same refusal for missing, non-attachment and unreadable IDs (no existence oracle).
	 *
	 * @return \WP_Error
	 */
	private function deny() {
		return new \WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to view this attachment.', 'wc-basic-slider' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}
}
