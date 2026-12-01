/**
 * Human-readable messages for save statuses and error codes.
 */
import { __ } from '@wordpress/i18n';

/**
 * Message for an error code reported by the save handler.
 *
 * @param code Error code.
 */
export function errorMessage(code: string): string {
	const messages: Record<string, string> = {
		unknown_field: __('This field is not recognised and was ignored.', 'wc-basic-slider'),
		invalid_type: __('The value has an invalid type. The saved value was kept.', 'wc-basic-slider'),
		invalid_value: __('The value is not allowed. The saved value was kept.', 'wc-basic-slider'),
		invalid_option: __('Choose one of the listed options. The saved value was kept.', 'wc-basic-slider'),
		invalid_format: __('The format is not valid. The saved value was kept.', 'wc-basic-slider'),
		invalid_encoding: __('The text contains invalid characters. The saved value was kept.', 'wc-basic-slider'),
		invalid_attachment: __('The selected file is not an existing image. The saved image was kept.', 'wc-basic-slider'),
		forbidden_attachment: __('You are not allowed to use this image. The saved image was kept.', 'wc-basic-slider'),
		invalid_row: __('A row could not be read. This list was not saved.', 'wc-basic-slider'),
		invalid_source: __('A row refers to an item that no longer exists. This list was not saved.', 'wc-basic-slider'),
		duplicate_source: __('The same saved row was submitted twice. This list was not saved.', 'wc-basic-slider'),
		missing_fingerprint: __('The list could not be verified. This list was not saved.', 'wc-basic-slider'),
		invalid_fingerprint: __('The list could not be verified. This list was not saved.', 'wc-basic-slider'),
		stale_fingerprint: __('This list was changed elsewhere (another tab or user) after you opened it. Your changes to it were not saved; the current version is shown.', 'wc-basic-slider'),
		unstorable_value: __('This value cannot be stored. The saved value was kept.', 'wc-basic-slider'),
		malformed_fields: __('The submitted settings could not be read.', 'wc-basic-slider'),
		delete_failed: __('Saving failed while removing old values. This field may not be saved.', 'wc-basic-slider'),
		insert_failed: __('Saving failed while writing values. This field may be incomplete.', 'wc-basic-slider'),
		verify_failed: __('The saved values could not be verified. This field may be incomplete.', 'wc-basic-slider'),
		not_written: __('Not saved because an earlier field failed.', 'wc-basic-slider'),
		carbon_fields_conflict: __('The settings were submitted twice by two editors. Nothing was saved.', 'wc-basic-slider'),
		invalid_post: __('The slider could not be found. Nothing was saved.', 'wc-basic-slider'),
		autosave: __('Autosaves do not save slider settings.', 'wc-basic-slider'),
		revision: __('Revisions do not save slider settings.', 'wc-basic-slider'),
		invalid_post_type: __('This is not a slider. Nothing was saved.', 'wc-basic-slider'),
		post_id_mismatch: __('The form belongs to another slider. Nothing was saved.', 'wc-basic-slider'),
		invalid_nonce: __('Your session expired. Nothing was saved.', 'wc-basic-slider'),
		forbidden: __('You are not allowed to edit this slider. Nothing was saved.', 'wc-basic-slider'),
		malformed_payload: __('The submitted settings could not be read. Nothing was saved.', 'wc-basic-slider'),
		unsupported_version: __('The editor is out of date. Reload the page. Nothing was saved.', 'wc-basic-slider'),
	};
	return messages[code] || __('The value could not be saved.', 'wc-basic-slider');
}
