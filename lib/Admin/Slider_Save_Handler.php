<?php
/**
 * Saves slider settings submitted by the plugin's own editor payload.
 *
 * @link       https://wordpress.org/plugins/wc-basic-slider/
 * @since      2.3.0
 *
 * @package    bsfw_Plugin
 * @subpackage bsfw_Plugin/admin
 */

namespace BSFW\Slider\Admin;

use BSFW\Slider\Data\Slider_Normalizer;
use BSFW\Slider\Data\Slider_Writer;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Handles `save_post_bs_slider` for requests carrying the `bsfw_slider_payload` field.
 *
 * Ownership boundary: requests without the payload are ignored (e.g. Quick Edit; slider meta is left untouched),
 * and a request carrying both the payload and Carbon Fields input is rejected, so the two writers never
 * write in the same request. Authorization reuses the core post nonce (`update-post_{ID}`) plus `edit_post`.
 *
 * Result lifecycle: every handled request gets a new request ID and immediately replaces the user's result
 * record for the post (status `incomplete`), then stores its final record. The core redirect after saving gets
 * `bsfw_save={request_id}`; pull_result() returns the record only for that request ID, once.
 */
class Slider_Save_Handler {

	/**
	 * POST field holding the JSON payload.
	 */
	const PAYLOAD_FIELD = 'bsfw_slider_payload';

	/**
	 * Payload format version this handler accepts.
	 */
	const PAYLOAD_VERSION = 2;

	/**
	 * Transient prefix of the result record of the user's last handled save of a post (`{prefix}{post_id}_{user_id}`).
	 */
	const RESULT_TRANSIENT = 'bsfw_slider_save_result_';

	/**
	 * Lifetime of a result record, in seconds.
	 */
	const RESULT_TTL = 300;

	/**
	 * Query argument added to the post-save redirect, holding the request ID.
	 */
	const RESULT_QUERY_ARG = 'bsfw_save';

	/**
	 * Every submitted field was persisted and verified.
	 */
	const STATUS_SUCCESS = 'success';

	/**
	 * Accepted fields were persisted and verified; one or more submitted fields (or entries) were rejected.
	 */
	const STATUS_SAVED_WITH_ERRORS = 'saved_with_errors';

	/**
	 * The request was rejected before any metadata was changed.
	 */
	const STATUS_REJECTED = 'rejected';

	/**
	 * Deleting, inserting or verifying metadata failed; stored data may be partial.
	 */
	const STATUS_PERSISTENCE_FAILED = 'persistence_failed';

	/**
	 * Placeholder stored when handling starts; remains only if the request died before finishing (treat as failure).
	 */
	const STATUS_INCOMPLETE = 'incomplete';

	/**
	 * The request does not carry the payload; not handled, no record (returned by handle() only).
	 */
	const STATUS_SKIPPED = 'skipped';

	/**
	 * Input normalizer.
	 *
	 * @var Slider_Normalizer
	 */
	private $normalizer;

	/**
	 * Metadata writer.
	 *
	 * @var Slider_Writer
	 */
	private $writer;

	/**
	 * Request IDs of the posts handled in this PHP request (`post_id => request_id`).
	 *
	 * @var array
	 */
	private $handled = array();

	/**
	 * Set up collaborators.
	 *
	 * @param Slider_Normalizer|null $normalizer Normalizer.
	 * @param Slider_Writer|null     $writer     Writer.
	 */
	public function __construct( $normalizer = null, $writer = null ) {
		$this->normalizer = $normalizer instanceof Slider_Normalizer ? $normalizer : new Slider_Normalizer();
		$this->writer     = $writer instanceof Slider_Writer ? $writer : new Slider_Writer();
	}

	/**
	 * `save_post_{post_type}` callback.
	 *
	 * A post is handled at most once per PHP request: if another plugin saves the post again in the same request,
	 * the payload (already applied) is not re-applied.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return void
	 */
	public function save( $post_id ) {
		$post_id = (int) $post_id;
		if ( ! isset( $_POST[ self::PAYLOAD_FIELD ] ) || isset( $this->handled[ $post_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- presence check only; verified in handle().
			return;
		}
		$request_id                = wp_generate_uuid4();
		$this->handled[ $post_id ] = $request_id;
		$this->store( $request_id, $post_id, array( 'status' => self::STATUS_INCOMPLETE ) );

		$result = $this->handle( $post_id, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle().
		$this->store( $request_id, $post_id, $result );
	}

	/**
	 * `redirect_post_location` filter: tag the post-save redirect with the request ID of this request's save.
	 *
	 * @param string $location Redirect URL.
	 * @param int    $post_id  Post ID.
	 *
	 * @return string
	 */
	public function redirect_location( $location, $post_id ) {
		$post_id = (int) $post_id;
		if ( ! isset( $this->handled[ $post_id ] ) || ! is_string( $location ) ) {
			return $location;
		}

		return add_query_arg( self::RESULT_QUERY_ARG, $this->handled[ $post_id ], $location );
	}

	/**
	 * Validate, normalize and persist one request.
	 *
	 * @param int   $post_id Post ID passed by WordPress.
	 * @param array $request Request data (slashed, as in `$_POST`).
	 *
	 * @return array{status:string,errors:array,saved_fields:array}
	 */
	public function handle( $post_id, array $request ) {
		if ( ! isset( $request[ self::PAYLOAD_FIELD ] ) ) {
			return $this->result( self::STATUS_SKIPPED );
		}

		$post_id = (int) $post_id;
		$reason  = $this->reject_reason( $post_id, $request );
		if ( '' === $reason ) {
			$payload = is_string( $request[ self::PAYLOAD_FIELD ] ) ? json_decode( wp_unslash( $request[ self::PAYLOAD_FIELD ] ), true ) : null;
			$reason  = $this->payload_problem( $payload );
		}
		if ( '' !== $reason ) {
			return $this->result( self::STATUS_REJECTED, array( $this->error( '', $reason ) ) );
		}

		$fingerprints = isset( $payload['fingerprints'] ) ? $payload['fingerprints'] : array();
		$normalized   = $this->normalizer->normalize( $post_id, $payload['fields'], $fingerprints );
		$failures     = $this->writer->write( $post_id, $normalized['values'] );
		$failed       = array();
		$status       = empty( $normalized['errors'] ) ? self::STATUS_SUCCESS : self::STATUS_SAVED_WITH_ERRORS;
		foreach ( $failures as $failure ) {
			$failed[] = $failure['field'];
			if ( in_array( $failure['code'], Slider_Writer::PERSISTENCE_CODES, true ) ) {
				$status = self::STATUS_PERSISTENCE_FAILED;
			} elseif ( self::STATUS_SUCCESS === $status ) {
				$status = self::STATUS_SAVED_WITH_ERRORS;
			}
		}

		return $this->result( $status, array_merge( $normalized['errors'], $failures ), array_values( array_diff( array_keys( $normalized['values'] ), $failed ) ) );
	}

	/**
	 * Result record of the current user's save of a post, only if it belongs to `$request_id` (read once).
	 *
	 * Returns null when there is no record, it expired, or it belongs to another request (e.g. a later save from
	 * another tab, which keeps its record). A null result must never be presented as success.
	 *
	 * @param int    $post_id    Post ID.
	 * @param string $request_id Request ID from the `bsfw_save` redirect argument.
	 *
	 * @return array|null `status`, `request_id`, `post_id`, `user_id`, `errors`, `saved_fields`, `timestamp`.
	 */
	public static function pull_result( $post_id, $request_id ) {
		$record = self::current_record( $post_id );
		if ( null === $record || ! is_string( $request_id ) || ! hash_equals( $record['request_id'], $request_id ) ) {
			return null;
		}
		delete_transient( self::result_key( $post_id ) );

		return $record;
	}

	/**
	 * Errors of the current user's last handled save of a post (read once). Kept for compatibility; prefer pull_result().
	 *
	 * Each handled request replaces the record, so errors of an earlier request never appear after a later one.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return array
	 */
	public static function pull_errors( $post_id ) {
		$record = self::current_record( $post_id );
		delete_transient( self::result_key( $post_id ) );

		return null === $record ? array() : $record['errors'];
	}

	/**
	 * The current user's valid, unexpired record for a post, or null.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return array|null
	 */
	private static function current_record( $post_id ) {
		$record = get_transient( self::result_key( $post_id ) );
		if ( ! is_array( $record ) || ! isset( $record['request_id'], $record['post_id'], $record['user_id'], $record['timestamp'], $record['errors'] ) || ! is_string( $record['request_id'] ) ) {
			return null;
		}
		if ( (int) $post_id !== $record['post_id'] || get_current_user_id() !== $record['user_id'] || time() - (int) $record['timestamp'] > self::RESULT_TTL ) {
			return null;
		}

		return $record;
	}

	/**
	 * Transient name of the current user's record for a post.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return string
	 */
	private static function result_key( $post_id ) {
		return self::RESULT_TRANSIENT . (int) $post_id . '_' . get_current_user_id();
	}

	/**
	 * Store (replace) the current user's record for a post.
	 *
	 * @param string $request_id Request ID.
	 * @param int    $post_id    Post ID.
	 * @param array  $result     Result from handle() (or a status-only placeholder).
	 *
	 * @return void
	 */
	private function store( $request_id, $post_id, array $result ) {
		set_transient(
			self::result_key( $post_id ),
			array(
				'status'       => $result['status'],
				'request_id'   => $request_id,
				'post_id'      => $post_id,
				'user_id'      => get_current_user_id(),
				'errors'       => isset( $result['errors'] ) ? $result['errors'] : array(),
				'saved_fields' => isset( $result['saved_fields'] ) ? $result['saved_fields'] : array(),
				'timestamp'    => time(),
			),
			self::RESULT_TTL
		);
	}

	/**
	 * Why a decoded payload cannot be processed, or `` when it can.
	 *
	 * @param mixed $payload Decoded payload.
	 *
	 * @return string
	 */
	private function payload_problem( $payload ) {
		if ( ! is_array( $payload ) || ! isset( $payload['version'], $payload['fields'] ) || ! is_array( $payload['fields'] ) ) {
			return 'malformed_payload';
		}
		if ( array_key_exists( 'fingerprints', $payload ) && ! is_array( $payload['fingerprints'] ) ) {
			return 'malformed_payload';
		}
		if ( self::PAYLOAD_VERSION !== $payload['version'] ) {
			return 'unsupported_version';
		}

		return '';
	}

	/**
	 * Why a request must not be processed, or `` when it may.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $request Request data.
	 *
	 * @return string
	 */
	private function reject_reason( $post_id, array $request ) {
		if ( isset( $request['carbon_fields_compact_input'] ) ) {
			return 'carbon_fields_conflict';
		}
		$post = $post_id > 0 ? get_post( $post_id ) : null;
		if ( ! $post ) {
			return 'invalid_post';
		}
		if ( $this->is_autosave() || wp_is_post_autosave( $post_id ) ) {
			return 'autosave';
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return 'revision';
		}
		if ( BSFW_POST_TYPE !== $post->post_type ) {
			return 'invalid_post_type';
		}
		$submitted_id = isset( $request['post_ID'] ) && is_scalar( $request['post_ID'] ) ? (string) wp_unslash( $request['post_ID'] ) : '';
		if ( (string) $post_id !== $submitted_id ) {
			return 'post_id_mismatch';
		}
		$nonce = isset( $request['_wpnonce'] ) && is_string( $request['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $request['_wpnonce'] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'update-post_' . $post_id ) ) {
			return 'invalid_nonce';
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return 'forbidden';
		}

		return '';
	}

	/**
	 * Whether WordPress is running an autosave request.
	 *
	 * @return bool
	 */
	protected function is_autosave() {
		return defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE;
	}

	/**
	 * Build a result array.
	 *
	 * @param string $status       Status.
	 * @param array  $errors       Errors.
	 * @param array  $saved_fields Root fields persisted and verified.
	 *
	 * @return array
	 */
	private function result( $status, array $errors = array(), array $saved_fields = array() ) {
		return array(
			'status'       => $status,
			'errors'       => $errors,
			'saved_fields' => $saved_fields,
		);
	}

	/**
	 * Build an error entry.
	 *
	 * @param string $field Field path.
	 * @param string $code  Error code.
	 *
	 * @return array
	 */
	private function error( $field, $code ) {
		return array(
			'field' => $field,
			'code'  => $code,
		);
	}
}
