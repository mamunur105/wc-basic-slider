/**
 * WooCommerce activation button (inline script printed by lib/Admin/Dependencies.php), run with node --test against
 * a minimal jQuery stub: failures restore the button, show the server message as text and never leave it loading.
 */
import { strict as assert } from 'node:assert';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { test } from 'node:test';
import { createContext, runInContext } from 'node:vm';

const ROOT = resolve(__dirname, '../../../../..');
const LABEL = 'Activate WooCommerce';

/** Minimal DOM node: classes, attributes, jQuery data, children and either HTML or text content. */
class Node {
	classes: string[];
	attrs: Record<string, string> = {};
	store: Record<string, unknown> = {};
	children: Node[] = [];
	parent: Node | null = null;
	content = '';
	isText = false;
	handlers: Record<string, (this: Node, e: { preventDefault: () => void }) => void> = {};

	constructor(classes: string[], parent: Node | null = null) {
		this.classes = classes;
		if (parent) {
			parent.children.push(this);
			this.parent = parent;
		}
	}

	matches(selector: string): boolean {
		return selector.split('.').filter(Boolean).every((name) => this.classes.includes(name));
	}

	descendants(): Node[] {
		return this.children.flatMap((child) => [child, ...child.descendants()]);
	}
}

/**
 * The script source with its PHP echoes replaced by fixed values.
 */
function script(): string {
	const php = readFileSync(resolve(ROOT, 'lib/Admin/Dependencies.php'), 'utf8');
	const body = php.slice(php.indexOf('<script type="text/javascript">') + '<script type="text/javascript">'.length, php.indexOf('</script>'));
	return body.replace(/<\?php echo (.*?) \?>/g, (_, code: string) => (code.includes('admin_url') ? '/ajax' : code.includes('wp_create_nonce') ? 'nonce' : 'GENERIC'));
}

/**
 * Render a notice with the button, run the script and return the recorded calls.
 *
 * @param plugin data-plugin value of the button.
 */
function setup(plugin: Record<string, unknown> = { file_name: 'woocommerce/woocommerce.php' }) {
	const notice = new Node(['error', 'notice_error']);
	const row = new Node([], notice);
	const button = new Node(['button-primary', 'plugin-install-by-ajax'], row);
	button.content = LABEL;
	button.store.plugin = plugin;
	const ajax: Array<Record<string, any>> = [];
	const installs: Array<Record<string, any>> = [];
	const wrap = (list: Node[]): any => ({
		length: list.length,
		on: (event: string, handler: Node['handlers'][string]) => list.forEach((node) => (node.handlers[event] = handler)),
		attr: (name: string, value?: string) => {
			if (undefined === value) {
				return list[0] ? list[0].attrs[name] : undefined;
			}
			list.forEach((node) => (node.attrs[name] = value));
		},
		html: (value?: string) => {
			if (undefined === value) {
				return list[0] ? list[0].content : undefined;
			}
			list.forEach((node) => Object.assign(node, { content: value, isText: false }));
		},
		text: (value: string) => list.forEach((node) => Object.assign(node, { content: value, isText: true })),
		data: (key: string, value?: unknown) => {
			if (undefined === value) {
				return list[0] ? list[0].store[key] : undefined;
			}
			list.forEach((node) => (node.store[key] = value));
		},
		removeClass: (name: string) => list.forEach((node) => (node.classes = node.classes.filter((c) => c !== name))),
		closest: (selector: string) => {
			let node: Node | null = list[0] || null;
			while (node && !node.matches(selector)) {
				node = node.parent;
			}
			return wrap(node ? [node] : []);
		},
		find: (selector: string) => wrap(list.flatMap((node) => node.descendants().filter((d) => d.matches(selector)))),
		parent: () => wrap(list.map((node) => node.parent).filter((node): node is Node => null !== node)),
		appendTo: (target: any) => {
			const host: Node = target.nodes[0];
			list.forEach((node) => {
				host.children.push(node);
				node.parent = host;
			});
			return wrap(list);
		},
		remove: () => list.forEach((node) => node.parent && (node.parent.children = node.parent.children.filter((c) => c !== node))),
		nodes: list,
	});
	const $: any = (selector: unknown) => {
		if (selector instanceof Node) {
			return wrap([selector]);
		}
		if ('.plugin-install-by-ajax' === selector) {
			return wrap(button.matches('.plugin-install-by-ajax') ? [button] : []);
		}
		const match = typeof selector === 'string' ? /^<p class="([^"]+)"><\/p>$/.exec(selector) : null;
		assert.ok(match, `unexpected selector ${String(selector)}`);
		return wrap([new Node(match[1].split(' '))]);
	};
	$.ajax = (options: Record<string, any>) => ajax.push(options);
	const context = createContext({
		jQuery: $,
		setTimeout: (callback: () => void) => callback(),
		console: { log: () => undefined },
		wp: { updates: { installPlugin: (options: Record<string, any>) => installs.push(options) } },
	});
	runInContext(script(), context);
	const click = () => button.handlers.click.call(button, { preventDefault: () => undefined });
	const errors = () => notice.descendants().filter((node) => node.matches('.bsfw-activation-error'));
	return { button, ajax, installs, click, errors };
}

/**
 * Assert the button is back to its label, clickable, and the notice shows exactly one message as text.
 */
function assertFailed(ui: ReturnType<typeof setup>, message: string): void {
	assert.equal(ui.button.content, LABEL, 'label restored');
	assert.equal(ui.button.attrs.disabled, undefined, 'still clickable');
	assert.ok(ui.button.matches('.plugin-install-by-ajax'), 'still an activation button');
	const errors = ui.errors();
	assert.equal(errors.length, 1);
	assert.equal(errors[0].content, message);
	assert.equal(errors[0].isText, true, 'message set as text, never as HTML');
}

test('server error: its message is shown and the loading state is reset', () => {
	const ui = setup();
	ui.click();
	assert.equal(ui.ajax.length, 1);
	assert.equal(ui.ajax[0].data.activation_file, 'woocommerce/woocommerce.php');
	ui.ajax[0].beforeSend();
	assert.match(ui.button.content, /Activation Prosses Running/);
	ui.ajax[0].error({ status: 403, responseJSON: { success: false, data: { code: 'forbidden', message: '<b>You are not allowed to activate plugins.</b>' } } });
	assertFailed(ui, '<b>You are not allowed to activate plugins.</b>');
});

test('error without a usable message falls back to the generic one', () => {
	for (const xhr of [undefined, {}, { responseJSON: null }, { responseJSON: { data: { message: '' } } }, { responseJSON: { data: { message: 42 } } }]) {
		const ui = setup();
		ui.click();
		ui.ajax[0].beforeSend();
		ui.ajax[0].error(xhr);
		assertFailed(ui, 'GENERIC');
	}
});

test('HTTP 200 with success false is a failure, not "Done"', () => {
	const ui = setup();
	ui.click();
	ui.ajax[0].beforeSend();
	ui.ajax[0].success({ success: false, data: { message: 'Nope.' } });
	assertFailed(ui, 'Nope.');
	const empty = setup();
	empty.click();
	empty.ajax[0].success('');
	assertFailed(empty, 'GENERIC');
});

test('success (including already active) completes the button', () => {
	const ui = setup();
	ui.click();
	ui.ajax[0].beforeSend();
	ui.ajax[0].success({ success: true, data: { success: true, already_active: true } });
	assert.equal(ui.button.content, 'Activation Prosses Done');
	assert.equal(ui.button.attrs.disabled, 'disabled');
	assert.ok(!ui.button.matches('.plugin-install-by-ajax'));
	assert.equal(ui.errors().length, 0);
});

test('a retry clears the previous message and the next failure shows one message', () => {
	const ui = setup();
	ui.click();
	ui.ajax[0].error({ responseJSON: { data: { message: 'First.' } } });
	ui.click();
	assert.equal(ui.errors().length, 0, 'cleared on retry');
	ui.ajax[1].beforeSend();
	ui.ajax[1].error({ responseJSON: { data: { message: 'Second.' } } });
	assertFailed(ui, 'Second.');
});

test('install failures reset the button with the installer message or the generic one', () => {
	const ui = setup({ slug: 'woocommerce', file_name: 'woocommerce/woocommerce.php' });
	ui.click();
	assert.equal(ui.installs.length, 1);
	ui.installs[0].installing();
	assert.match(ui.button.content, /Installing plugin/);
	ui.installs[0].error({ errorMessage: 'Could not create directory.' });
	assertFailed(ui, 'Could not create directory.');
	const noActivate = setup({ slug: 'woocommerce', file_name: 'woocommerce/woocommerce.php' });
	noActivate.click();
	noActivate.installs[0].success({});
	assertFailed(noActivate, 'GENERIC');
	assert.equal(noActivate.ajax.length, 0, 'no activation request without an activate URL');
	const installed = setup({ slug: 'woocommerce', file_name: 'woocommerce/woocommerce.php' });
	installed.click();
	installed.installs[0].success({ activateUrl: 'x' });
	assert.equal(installed.ajax.length, 1, 'activation follows the install');
});
