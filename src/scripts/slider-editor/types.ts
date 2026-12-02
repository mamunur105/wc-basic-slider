/**
 * Types of the data PHP (Admin\Slider_Editor) passes to the slider editor, and of the editor state.
 */

/** Option of a select or image choice. */
export interface Option {
	value: string;
	label: string;
}

/** Field definition from Slider_Schema (options resolved, formats as JavaScript pattern sources). */
export interface FieldSchema {
	type: 'text' | 'textarea' | 'checkbox' | 'select' | 'image' | 'complex';
	default?: string;
	pattern?: string;
	options?: Option[];
	fields?: Record<string, FieldSchema>;
}

/** Display condition: show when `field` equals (or with `!=`, differs from) `value`. */
export interface ShowIf {
	field: string;
	value: string | boolean;
	compare?: '=' | '!=';
}

/** Layout entry: a field, or a heading that starts a new card. */
export interface LayoutItem {
	name?: string;
	label?: string;
	help?: string;
	heading?: string;
	description?: string;
	showIf?: ShowIf;
	optionImages?: Record<string, string>;
	rowLabel?: string;
	children?: LayoutItem[];
}

/** Tab of the editor. */
export interface Tab {
	id: string;
	label: string;
	fields: LayoutItem[];
}

/** Preview of a stored image. */
export interface ImageInfo {
	status: 'ok' | 'missing' | 'restricted';
	url?: string;
	alt?: string;
	title?: string;
}

/** Error reported by the save handler. */
export interface SaveError {
	field: string;
	code: string;
}

/** Save result record (Slider_Save_Handler). */
export interface ResultRecord {
	status: 'success' | 'saved_with_errors' | 'rejected' | 'persistence_failed' | 'incomplete';
	request_id: string;
	post_id: number;
	user_id: number;
	errors: SaveError[];
	saved_fields: string[];
	timestamp: number;
}

/** Form state from Slider_Repository::form_state(). */
export interface ServerState {
	fields: Record<string, unknown>;
	fingerprints: Record<string, string>;
}

/** Everything PHP passes to the editor. */
export interface Bootstrap {
	postId: number;
	payloadName: string;
	version: number;
	state: ServerState;
	schema: Record<string, FieldSchema>;
	tabs: Tab[];
	images: Record<string, ImageInfo>;
	result: { requested: boolean; record: ResultRecord | null };
}

/** Editor value of a field: text/select/image as string, checkbox as boolean, repeater as rows. */
export type Value = string | boolean | Row[];

/** Repeater row in the editor. `source` is the stored index it came from (null for a new row). */
export interface Row {
	key: string;
	source: number | null;
	fingerprints: Record<string, string>;
	values: Record<string, Value>;
}

/** Root field values. */
export type Fields = Record<string, Value>;

/** Payload posted in the hidden field. */
export interface Payload {
	version: number;
	fields: Record<string, unknown>;
	fingerprints: Record<string, string>;
}
