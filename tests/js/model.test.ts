/**
 * Unit tests of the slider editor payload model (node --test).
 */
import { strict as assert } from 'node:assert';
import { test } from 'node:test';
import {
	buildPayload,
	cloneAsNew,
	duplicateRow,
	fieldsFromServer,
	formatMismatch,
	moveRow,
	moveToParent,
	newRow,
	removeRow,
	replaceRow,
} from '../../src/scripts/slider-editor/model';
import type { FieldSchema, Fields, Row } from '../../src/scripts/slider-editor/types';

const FP = { category_slider: 'c'.repeat(64), slider_item: 'a'.repeat(64) };
const N0 = '0'.repeat(64);
const N1 = '1'.repeat(64);

const schema: Record<string, FieldSchema> = {
	select_slider_type: { type: 'select', options: [{ value: 'category_slider', label: 'c' }, { value: 'main_slider', label: 'm' }] },
	category_slider: {
		type: 'complex',
		fields: {
			select_category: { type: 'select', options: [{ value: '', label: '--' }, { value: 'shoes', label: 'Shoes (3)' }] },
			category_image: { type: 'image' },
		},
	},
	slider_item: {
		type: 'complex',
		fields: {
			main_slider_image: { type: 'image' },
			slider_title: {
				type: 'complex',
				fields: {
					main_slider_title: { type: 'textarea' },
					animation_duration: { type: 'text', pattern: '^\\d+(\\.\\d+)?m?s$' },
					animation_delay: { type: 'text', pattern: '^\\d+(\\.\\d+)?m?s$' },
					select_slider_animation: { type: 'select', options: [{ value: 'none', label: '--' }, { value: 'tada', label: 'tada' }] },
				},
			},
		},
	},
	select_perview: { type: 'select', options: ['3', '4', '5', '6'].map((v) => ({ value: v, label: v })) },
	slider_arrow: { type: 'checkbox' },
	category_button_text: { type: 'text', default: 'Shop' },
	height_for_min_320: { type: 'text', pattern: '^\\d+(\\.\\d+)?(px|vh|vw|em|rem|%)$' },
};

const layer = (source: number, title: string) => ({ _source: source, main_slider_title: title, animation_duration: '', animation_delay: 'legacy', select_slider_animation: 'none' });

const state = {
	fields: {
		select_slider_type: 'main_slider',
		category_slider: [{ _source: 0, select_category: 'ghost-slug', category_image: '999999' }],
		slider_item: [
			{ _source: 0, _fingerprints: { slider_title: N0 }, main_slider_image: '10', slider_title: [layer(0, 'A0'), layer(1, 'A1')] },
			{ _source: 1, _fingerprints: { slider_title: N1 }, main_slider_image: '11', slider_title: [] },
		],
		select_perview: 5,
		slider_arrow: true,
		category_button_text: 'Old <b>raw</b> %41',
		height_for_min_320: '600',
	},
	fingerprints: FP,
};

/** Fresh original + current pair, as the editor holds them. */
function load(): { original: Fields; current: Fields } {
	return { original: fieldsFromServer(schema, state), current: fieldsFromServer(schema, state) };
}

/** Payload for the current fields. */
function payload(original: Fields, current: Fields) {
	return JSON.parse(JSON.stringify(buildPayload(schema, original, current, FP, 2)));
}

/** Slides of the current fields. */
function slides(fields: Fields): Row[] {
	return fields.slider_item as Row[];
}

test('initial state converts types and keeps sources and fingerprints', () => {
	const { current } = load();
	assert.equal(current.select_perview, '5');
	assert.equal(current.slider_arrow, true);
	assert.equal(slides(current)[0].source, 0);
	assert.deepEqual(slides(current)[0].fingerprints, { slider_title: N0 });
	assert.equal((current.category_slider as Row[])[0].values.select_category, 'ghost-slug');
});

test('opening and submitting without changes sends no field', () => {
	const { original, current } = load();
	assert.deepEqual(payload(original, current), { version: 2, fields: {}, fingerprints: {} });
});

test('only changed root fields are sent; inactive values untouched', () => {
	const { original, current } = load();
	current.select_slider_type = 'category_slider';
	assert.deepEqual(payload(original, current).fields, { select_slider_type: 'category_slider' });
	current.select_slider_type = 'main_slider';
	assert.deepEqual(payload(original, current).fields, {}, 'reverting a change sends nothing');
});

test('explicit clearing sends empty string / false', () => {
	const { original, current } = load();
	current.category_button_text = '';
	current.slider_arrow = false;
	assert.deepEqual(payload(original, current).fields, { category_button_text: '', slider_arrow: false });
});

test('legacy values are never normalized unless edited', () => {
	const { original, current } = load();
	current.select_perview = '6';
	const p = payload(original, current);
	assert.deepEqual(Object.keys(p.fields), ['select_perview']);
	assert.equal(p.fields.select_perview, '6');
});

test('editing one row child sends the list with sources and only that child', () => {
	const { original, current } = load();
	const rows = current.category_slider as Row[];
	current.category_slider = replaceRow(rows, { ...rows[0], values: { ...rows[0].values, category_image: '' } });
	const p = payload(original, current);
	assert.deepEqual(p.fields.category_slider, [{ _source: 0, category_image: '' }], 'unavailable slug omitted → preserved by the server');
	assert.equal(p.fingerprints.category_slider, FP.category_slider);
	assert.equal(p.fingerprints.slider_item, undefined, 'untouched repeater has no fingerprint');
});

test('reorder keeps sources; nested lists unchanged are omitted', () => {
	const { original, current } = load();
	current.slider_item = moveRow(slides(current), slides(current)[1].key, -1);
	assert.deepEqual(payload(original, current).fields.slider_item, [{ _source: 1 }, { _source: 0 }]);
});

test('remove omits the row; add sends a full new row without source', () => {
	const { original, current } = load();
	current.slider_item = [...removeRow(slides(current), slides(current)[0].key), newRow(schema.slider_item)];
	assert.deepEqual(payload(original, current).fields.slider_item, [{ _source: 1 }, { main_slider_image: '', slider_title: [] }]);
});

test('duplicate creates a new row with copied values and new nested rows', () => {
	const { original, current } = load();
	current.slider_item = duplicateRow(slides(current), slides(current)[0].key);
	const p = payload(original, current);
	assert.deepEqual(p.fields.slider_item[0], { _source: 0 });
	assert.deepEqual(p.fields.slider_item[1], {
		main_slider_image: '10',
		slider_title: [
			{ main_slider_title: 'A0', animation_duration: '', animation_delay: 'legacy', select_slider_animation: 'none' },
			{ main_slider_title: 'A1', animation_duration: '', animation_delay: 'legacy', select_slider_animation: 'none' },
		],
	});
	assert.equal(JSON.stringify(p).includes('"_source":0,"_source"'), false);
	assert.deepEqual(p.fields.slider_item[2], { _source: 1 });
	assert.notEqual(slides(current)[1].key, slides(current)[0].key, 'stable distinct keys');
});

test('nested edit forwards the parent row nested fingerprint from the server', () => {
	const { original, current } = load();
	const slide = slides(current)[0];
	const layers = slide.values.slider_title as Row[];
	const edited = replaceRow(layers, { ...layers[1], values: { ...layers[1].values, main_slider_title: 'A1 <b>x</b>' } });
	current.slider_item = replaceRow(slides(current), { ...slide, values: { ...slide.values, slider_title: moveRow(edited, edited[1].key, -1) } });
	assert.deepEqual(payload(original, current).fields.slider_item, [
		{ _source: 0, _fingerprints: { slider_title: N0 }, slider_title: [{ _source: 1, main_slider_title: 'A1 <b>x</b>' }, { _source: 0 }] },
		{ _source: 1 },
	]);
});

test('moving a layer to another slide sends it as a new row; fingerprints are those of the original parents', () => {
	const { original, current } = load();
	const [s0, s1] = slides(current);
	current.slider_item = moveToParent(slides(current), 'slider_title', s0.key, (s0.values.slider_title as Row[])[0].key, s1.key);
	assert.deepEqual(payload(original, current).fields.slider_item, [
		{ _source: 0, _fingerprints: { slider_title: N0 }, slider_title: [{ _source: 1 }] },
		{ _source: 1, _fingerprints: { slider_title: N1 }, slider_title: [{ main_slider_title: 'A0', animation_duration: '', animation_delay: 'legacy', select_slider_animation: 'none' }] },
	]);
});

test('a missing nested fingerprint is not invented (the server rejects it)', () => {
	const { original, current } = load();
	const slide = { ...slides(current)[0], fingerprints: {} };
	current.slider_item = replaceRow(slides(current), { ...slide, values: { ...slide.values, slider_title: [] } });
	assert.deepEqual(payload(original, current).fields.slider_item[0], { _source: 0, _fingerprints: {}, slider_title: [] });
});

test('empty repeaters: clearing all rows sends an empty list with the root fingerprint', () => {
	const { original, current } = load();
	current.slider_item = [];
	const p = payload(original, current);
	assert.deepEqual(p.fields.slider_item, []);
	assert.equal(p.fingerprints.slider_item, FP.slider_item);
});

test('image removal sends an empty ID; replacement sends the new ID', () => {
	const { original, current } = load();
	const [s0, s1] = slides(current);
	current.slider_item = [{ ...s0, values: { ...s0.values, main_slider_image: '' } }, { ...s1, values: { ...s1.values, main_slider_image: '42' } }];
	assert.deepEqual(payload(original, current).fields.slider_item, [{ _source: 0, main_slider_image: '' }, { _source: 1, main_slider_image: '42' }]);
});

test('text is sent exactly as typed', () => {
	const { original, current } = load();
	current.category_button_text = '  I <3 "shoes" & %41\t';
	assert.equal(payload(original, current).fields.category_button_text, '  I <3 "shoes" & %41\t');
});

test('format hints mirror the server patterns', () => {
	assert.equal(formatMismatch(schema.height_for_min_320, '500px} body{display:none'), true);
	assert.equal(formatMismatch(schema.height_for_min_320, '12.5vh'), false);
	assert.equal(formatMismatch(schema.height_for_min_320, ''), false);
	assert.equal(formatMismatch(schema.height_for_min_320, '450px\n'), true);
});

test('cloneAsNew drops sources and fingerprints at every depth', () => {
	const { current } = load();
	const copy = cloneAsNew(slides(current)[0]);
	assert.equal(copy.source, null);
	assert.deepEqual(copy.fingerprints, {});
	assert.equal((copy.values.slider_title as Row[]).every((r) => r.source === null), true);
});
