/**
 * Shortcode copy button (src/scripts/admin.js), run with node --test against DOM and jQuery stubs: success only after
 * a real copy, failures select the shortcode, and the original label always comes back.
 */
import { strict as assert } from 'node:assert';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { test } from 'node:test';
import { createContext, runInContext } from 'node:vm';

const ROOT = resolve(__dirname, '../../../../..');

/** Element stub with attributes, classes and text. */
function element(attrs: Record<string, string> = {}) {
	const classes = new Set<string>();
	return {
		attrs: { ...attrs },
		textContent: '',
		getAttribute(name: string) {
			return name in this.attrs ? this.attrs[name] : null;
		},
		setAttribute(name: string, value: string) {
			this.attrs[name] = value;
		},
		hasAttribute(name: string) {
			return name in this.attrs;
		},
		classList: {
			add: (...names: string[]) => names.forEach((n) => classes.add(n)),
			remove: (...names: string[]) => names.forEach((n) => classes.delete(n)),
			contains: (name: string) => classes.has(name),
		},
	};
}

/**
 * Load admin.js with a copy button and return controls for the clipboard, execCommand and timers.
 *
 * @param env `clipboard`: 'resolve' | 'reject' | 'none'; `execCommand`: return value or 'throw'.
 */
function setup(env: { clipboard: 'resolve' | 'reject' | 'none'; execCommand: boolean | 'throw'; secure?: boolean }) {
	const label = element();
	label.textContent = 'Copy';
	const status = element();
	const code = element();
	const button: any = element({ 'data-shortcode': '[woocategory_slider slider_id="7"]', 'data-copied': 'Copied', 'data-failed': 'Copy failed' });
	button.querySelector = (selector: string) => (selector === '.bsfw-shortcode__label' ? label : null);
	button.parentNode = { querySelector: (selector: string) => (selector === '[role="status"]' ? status : selector === '.bsfw-shortcode__code' ? code : null) };
	const timers = new Map<number, () => void>();
	let nextTimer = 1;
	const writes: string[] = [];
	const selected: unknown[] = [];
	const execCalls: string[] = [];
	const textareas: any[] = [];
	let click: ((this: unknown) => void) | null = null;
	const $: any = (target: unknown) => ({
		ready: (callback: () => void) => callback(),
		on: (event: string, selector: unknown, handler?: (this: unknown) => void) => {
			if ('click' === event && '.bsfw-shortcode__copy' === selector && handler) {
				click = handler;
			}
		},
		target,
	});
	$.fn = {};
	const document = {
		body: { appendChild: (node: any) => textareas.push(node), removeChild: () => undefined },
		createElement: () => ({ value: '', style: {}, setAttribute: () => undefined, select: () => undefined }),
		execCommand: (command: string) => {
			execCalls.push(command);
			if ('throw' === env.execCommand) {
				throw new Error('blocked');
			}
			return env.execCommand;
		},
		createRange: () => ({ node: null as unknown, selectNodeContents(node: unknown) { this.node = node; } }),
	};
	const window = {
		isSecureContext: env.secure !== false,
		setTimeout: (callback: () => void) => {
			timers.set(nextTimer, callback);
			return nextTimer++;
		},
		clearTimeout: (id: number) => timers.delete(id),
		getSelection: () => ({ removeAllRanges: () => selected.splice(0), addRange: (range: { node: unknown }) => selected.push(range.node) }),
	};
	const navigator: any = {};
	if ('none' !== env.clipboard) {
		navigator.clipboard = {
			writeText: (text: string) => {
				writes.push(text);
				return 'resolve' === env.clipboard ? Promise.resolve() : Promise.reject(new Error('NotAllowedError'));
			},
		};
	}
	runInContext(readFileSync(resolve(ROOT, 'src/scripts/admin.js'), 'utf8'), createContext({ jQuery: $, document, window, navigator }));
	assert.ok(click, 'copy handler registered');
	return {
		button,
		label,
		status,
		code,
		writes,
		execCalls,
		selected,
		click: async () => {
			(click as (this: unknown) => void).call(button);
			await new Promise((r) => setImmediate(r));
		},
		runTimers: () => {
			const pending = [...timers.values()];
			timers.clear();
			pending.forEach((callback) => callback());
		},
		pendingTimers: () => timers.size,
	};
}

test('clipboard API success shows "Copied", then restores the label', async () => {
	const ui = setup({ clipboard: 'resolve', execCommand: false });
	await ui.click();
	assert.deepEqual(ui.writes, ['[woocategory_slider slider_id="7"]']);
	assert.equal(ui.label.textContent, 'Copied');
	assert.equal(ui.status.textContent, 'Copied');
	assert.ok(ui.button.classList.contains('is-copied'));
	assert.deepEqual(ui.execCalls, [], 'no fallback needed');
	ui.runTimers();
	assert.equal(ui.label.textContent, 'Copy');
	assert.equal(ui.status.textContent, '');
	assert.ok(!ui.button.classList.contains('is-copied'));
});

test('rejected clipboard promise uses the fallback; a working fallback reports success', async () => {
	const ui = setup({ clipboard: 'reject', execCommand: true });
	await ui.click();
	assert.deepEqual(ui.execCalls, ['copy']);
	assert.equal(ui.label.textContent, 'Copied');
});

test('failed copy never reports success and selects the shortcode for a manual copy', async () => {
	for (const env of [
		{ clipboard: 'reject' as const, execCommand: false },
		{ clipboard: 'reject' as const, execCommand: 'throw' as const },
		{ clipboard: 'none' as const, execCommand: false },
		{ clipboard: 'resolve' as const, execCommand: false, secure: false },
	]) {
		const ui = setup(env);
		await ui.click();
		assert.equal(ui.label.textContent, 'Copy failed', JSON.stringify(env));
		assert.equal(ui.status.textContent, 'Copy failed');
		assert.ok(!ui.button.classList.contains('is-copied'), 'no success state');
		assert.ok(ui.button.classList.contains('is-copy-failed'));
		assert.deepEqual(ui.selected, [ui.code], 'shortcode selected');
		ui.runTimers();
		assert.equal(ui.label.textContent, 'Copy', 'label restored after failure');
		assert.ok(!ui.button.classList.contains('is-copy-failed'));
	}
});

test('repeated clicks never leave the label stuck on "Copied"', async () => {
	const ui = setup({ clipboard: 'resolve', execCommand: false });
	await ui.click();
	await ui.click();
	await ui.click();
	assert.equal(ui.label.textContent, 'Copied');
	assert.equal(ui.pendingTimers(), 1, 'previous timers cleared');
	ui.runTimers();
	assert.equal(ui.label.textContent, 'Copy');
	await ui.click();
	ui.runTimers();
	assert.equal(ui.label.textContent, 'Copy');
});

test('a failure right after a success replaces the success state and still restores the original label', async () => {
	const env: { clipboard: 'resolve' | 'reject' | 'none'; execCommand: boolean | 'throw' } = { clipboard: 'resolve', execCommand: false };
	const ui = setup(env);
	await ui.click();
	assert.equal(ui.label.textContent, 'Copied');
	env.clipboard = 'reject';
	await ui.click();
	assert.equal(ui.label.textContent, 'Copy failed');
	assert.ok(!ui.button.classList.contains('is-copied'), 'success state removed');
	assert.equal(ui.pendingTimers(), 1);
	ui.runTimers();
	assert.equal(ui.label.textContent, 'Copy');
	assert.ok(!ui.button.classList.contains('is-copy-failed'));
});
