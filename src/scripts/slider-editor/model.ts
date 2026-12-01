/**
 * Pure editor logic: server state ⇄ editor state, repeater operations, changed-only payload, error paths.
 *
 * No DOM or WordPress dependency, so it can be unit-tested in Node.
 */
import type { FieldSchema, Fields, Payload, Row, ServerState, Value } from './types';

/** Payload key of a row's stored index. */
export const SOURCE_KEY = '_source';

/** Payload key of a row's nested fingerprints. */
export const FINGERPRINTS_KEY = '_fingerprints';

let keySeed = 0;

/**
 * New unique React key for a row.
 */
export function newKey(): string {
	keySeed += 1;
	return `r${keySeed}`;
}

/**
 * Editor value of a server value.
 *
 * @param schema Field schema.
 * @param raw    Value from form_state().
 */
export function fromServer(schema: FieldSchema, raw: unknown): Value {
	switch (schema.type) {
		case 'checkbox':
			return raw === true;
		case 'complex':
			return Array.isArray(raw) ? raw.map((row) => rowFromServer(schema, row)) : [];
		default:
			return raw === null || raw === undefined ? '' : String(raw);
	}
}

/**
 * Editor row of a server row (keeps its `_source` and `_fingerprints` exactly as given).
 *
 * @param schema Repeater schema.
 * @param raw    Row from form_state().
 */
function rowFromServer(schema: FieldSchema, raw: unknown): Row {
	const data = (raw && typeof raw === 'object' ? raw : {}) as Record<string, unknown>;
	const values: Record<string, Value> = {};
	Object.entries(schema.fields || {}).forEach(([child, def]) => {
		values[child] = fromServer(def, data[child]);
	});
	const source = data[SOURCE_KEY];
	return {
		key: newKey(),
		source: typeof source === 'number' ? source : null,
		fingerprints: { ...((data[FINGERPRINTS_KEY] as Record<string, string>) || {}) },
		values,
	};
}

/**
 * Editor fields of the whole form state.
 *
 * @param schema Root schema.
 * @param state  Form state.
 */
export function fieldsFromServer(schema: Record<string, FieldSchema>, state: ServerState): Fields {
	const fields: Fields = {};
	Object.entries(schema).forEach(([name, def]) => {
		fields[name] = fromServer(def, state.fields[name]);
	});
	return fields;
}

/**
 * Value a new row starts with for a child (what the server would store for an omitted child of a new row).
 *
 * @param schema Child schema.
 */
export function emptyValue(schema: FieldSchema): Value {
	switch (schema.type) {
		case 'checkbox':
			return false;
		case 'complex':
			return [];
		case 'select':
			return schema.options && schema.options.length ? schema.options[0].value : '';
		default:
			return '';
	}
}

/**
 * New empty row.
 *
 * @param schema Repeater schema.
 */
export function newRow(schema: FieldSchema): Row {
	const values: Record<string, Value> = {};
	Object.entries(schema.fields || {}).forEach(([child, def]) => {
		values[child] = emptyValue(def);
	});
	return { key: newKey(), source: null, fingerprints: {}, values };
}

/**
 * Copy of a row as a NEW row (no source, no fingerprints), nested rows included: used for duplicate and move.
 *
 * @param row Row.
 */
export function cloneAsNew(row: Row): Row {
	const values: Record<string, Value> = {};
	Object.entries(row.values).forEach(([child, value]) => {
		values[child] = Array.isArray(value) ? value.map(cloneAsNew) : value;
	});
	return { key: newKey(), source: null, fingerprints: {}, values };
}

/**
 * List without a row.
 *
 * @param rows Rows.
 * @param key  Row key.
 */
export function removeRow(rows: Row[], key: string): Row[] {
	return rows.filter((row) => row.key !== key);
}

/**
 * List with a row moved by `delta` positions (clamped); the row keeps its source.
 *
 * @param rows  Rows.
 * @param key   Row key.
 * @param delta Positions (negative = up).
 */
export function moveRow(rows: Row[], key: string, delta: number): Row[] {
	const from = rows.findIndex((row) => row.key === key);
	const to = Math.max(0, Math.min(rows.length - 1, from + delta));
	if (from < 0 || from === to) {
		return rows;
	}
	const next = rows.slice();
	const [row] = next.splice(from, 1);
	next.splice(to, 0, row);
	return next;
}

/**
 * List with a new copy of a row inserted after it.
 *
 * @param rows Rows.
 * @param key  Row key.
 */
export function duplicateRow(rows: Row[], key: string): Row[] {
	const index = rows.findIndex((row) => row.key === key);
	if (index < 0) {
		return rows;
	}
	const next = rows.slice();
	next.splice(index + 1, 0, cloneAsNew(rows[index]));
	return next;
}

/**
 * List with one row replaced.
 *
 * @param rows Rows.
 * @param row  Updated row (matched by key).
 */
export function replaceRow(rows: Row[], row: Row): Row[] {
	return rows.map((item) => (item.key === row.key ? row : item));
}

/**
 * Move a nested row to another parent row: removed from its parent and appended to the target as a NEW row
 * with copied values (its stored source and fingerprints belong to the original parent).
 *
 * @param parents     Parent rows.
 * @param child       Nested repeater name.
 * @param fromKey     Key of the current parent.
 * @param rowKey      Key of the nested row.
 * @param toKey       Key of the target parent.
 */
export function moveToParent(parents: Row[], child: string, fromKey: string, rowKey: string, toKey: string): Row[] {
	const from = parents.find((p) => p.key === fromKey);
	const row = from ? (from.values[child] as Row[]).find((r) => r.key === rowKey) : undefined;
	if (!from || !row || fromKey === toKey || !parents.some((p) => p.key === toKey)) {
		return parents;
	}
	return parents.map((parent) => {
		if (parent.key === fromKey) {
			return { ...parent, values: { ...parent.values, [child]: removeRow(parent.values[child] as Row[], rowKey) } };
		}
		if (parent.key === toKey) {
			return { ...parent, values: { ...parent.values, [child]: [...(parent.values[child] as Row[]), cloneAsNew(row)] } };
		}
		return parent;
	});
}

/**
 * Whether two scalar editor values are the same.
 *
 * @param a Value.
 * @param b Value.
 */
function sameScalar(a: Value | undefined, b: Value | undefined): boolean {
	return a === b;
}

/**
 * Whether a row is unchanged against its original.
 *
 * @param schema   Repeater schema.
 * @param original Original row.
 * @param row      Current row.
 */
function rowUnchanged(schema: FieldSchema, original: Row, row: Row): boolean {
	return Object.entries(schema.fields || {}).every(([child, def]) =>
		def.type === 'complex'
			? listUnchanged(def, original.values[child] as Row[], row.values[child] as Row[])
			: sameScalar(original.values[child], row.values[child])
	);
}

/**
 * Whether a list is unchanged: same stored rows in the same order, nothing edited, nothing added.
 *
 * @param schema   Repeater schema.
 * @param original Original rows.
 * @param rows     Current rows.
 */
export function listUnchanged(schema: FieldSchema, original: Row[], rows: Row[]): boolean {
	return (
		original.length === rows.length &&
		rows.every((row, i) => row.source !== null && row.source === original[i].source && rowUnchanged(schema, original[i], row))
	);
}

/**
 * Payload value of a list.
 *
 * Existing rows send `_source` plus only their changed children (omitted children keep their stored value
 * byte-for-byte); a changed nested list is sent whole with the row's server-provided nested fingerprint.
 * New rows send every child, and their nested rows are new as well.
 *
 * @param schema   Repeater schema.
 * @param rows     Current rows.
 * @param original Original rows (stored order).
 */
export function serializeList(schema: FieldSchema, rows: Row[], original: Row[]): Record<string, unknown>[] {
	const bySource = new Map<number, Row>();
	original.forEach((row) => {
		if (row.source !== null) {
			bySource.set(row.source, row);
		}
	});

	return rows.map((row) => {
		const base = row.source === null ? undefined : bySource.get(row.source);
		const out: Record<string, unknown> = {};
		if (row.source !== null) {
			out[SOURCE_KEY] = row.source;
		}
		Object.entries(schema.fields || {}).forEach(([child, def]) => {
			const value = row.values[child];
			if (def.type === 'complex') {
				const before = base ? (base.values[child] as Row[]) : [];
				if (base && listUnchanged(def, before, value as Row[])) {
					return;
				}
				out[child] = serializeList(def, value as Row[], before);
				if (base) {
					out[FINGERPRINTS_KEY] = { ...((out[FINGERPRINTS_KEY] as Record<string, string>) || {}), [child]: row.fingerprints[child] };
				}
				return;
			}
			if (!base || !sameScalar(base.values[child], value)) {
				out[child] = value;
			}
		});
		return out;
	});
}

/**
 * The payload: only changed root fields; repeaters whole, with their server fingerprints.
 *
 * @param schema       Root schema.
 * @param original     Fields as loaded.
 * @param current      Current fields.
 * @param fingerprints Root fingerprints from the server.
 * @param version      Payload version.
 */
export function buildPayload(
	schema: Record<string, FieldSchema>,
	original: Fields,
	current: Fields,
	fingerprints: Record<string, string>,
	version: number
): Payload {
	const payload: Payload = { version, fields: {}, fingerprints: {} };
	Object.entries(schema).forEach(([name, def]) => {
		if (def.type === 'complex') {
			const before = original[name] as Row[];
			const rows = current[name] as Row[];
			if (!listUnchanged(def, before, rows)) {
				payload.fields[name] = serializeList(def, rows, before);
				payload.fingerprints[name] = fingerprints[name];
			}
		} else if (!sameScalar(original[name], current[name])) {
			payload.fields[name] = current[name];
		}
	});
	return payload;
}

/**
 * Whether a non-empty value fails a field's client-side format hint (the server decides; this only warns).
 *
 * @param schema Field schema.
 * @param value  Value.
 */
export function formatMismatch(schema: FieldSchema, value: Value): boolean {
	return typeof value === 'string' && value !== '' && !!schema.pattern && !new RegExp(schema.pattern).test(value);
}

/**
 * Error path split into segments: names and 0-based positions, e.g. `slider_item.0.slider_title.1.animation_delay`.
 *
 * @param path Error field path.
 */
export function splitPath(path: string): Array<string | number> {
	return path === '' ? [] : path.split('.').map((part) => (/^\d+$/.test(part) ? Number(part) : part));
}
