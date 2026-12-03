/**
 * Swiper 12 integration tests (node --test, no browser): vendored version and security fix, the frontend
 * initialisation of every slider type, and absence of Swiper 6-only API usage.
 */
import { strict as assert } from 'node:assert';
import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { test } from 'node:test';
import { createContext, runInContext } from 'node:vm';

const ROOT = resolve(__dirname, '../../../../..');
const read = (file: string): string => readFileSync(resolve(ROOT, file), 'utf8');
/** Plain copy of a value created inside a vm context (strict deepEqual also compares prototypes). */
const plain = (value: unknown): unknown => JSON.parse(JSON.stringify(value));
const sha256 = (file: string): string => createHash('sha256').update(readFileSync(resolve(ROOT, file))).digest('hex');

/** SHA-256 of the official swiper@12.2.0 npm files (swiper-bundle.min.js / .min.css). */
const SWIPER_JS_SHA256 = '1e313555b04cb9b5273b7a817158708a05f58e18f91d97a4239dab6f68d23c4a';
const SWIPER_CSS_SHA256 = '95482d9f6501bcbcb3fb9309e776cf547d3553ed4dbb95c595223cf876277684';

/**
 * Run the GHSA-hmx5-qpq5-p643 proof of concept against a Swiper bundle in an isolated context.
 *
 * @param code Bundle source.
 */
function prototypePolluted(code: string): unknown {
	const context = createContext({ console });
	runInContext(code, context);
	return runInContext(
		`Array.prototype.indexOf = () => -1;
		Swiper.extendDefaults(JSON.parse('{"__proto__":{"polluted":"yes"}}'));
		({}).polluted;`,
		context
	);
}

test('vendored Swiper is the official 12.2.0 bundle', () => {
	assert.match(read('assets/vendors/swiper.min.js'), /^\/\*\*\n \* Swiper 12\.2\.0\n/);
	assert.match(read('assets/vendors/swiper.min.css'), /^\/\*\*\n \* Swiper 12\.2\.0\n/);
	assert.equal(sha256('assets/vendors/swiper.min.js'), SWIPER_JS_SHA256);
	assert.equal(sha256('assets/vendors/swiper.min.css'), SWIPER_CSS_SHA256);
});

test('CVE-2026-27212 proof of concept no longer pollutes Object.prototype', () => {
	const context = createContext({ console });
	runInContext(read('assets/vendors/swiper.min.js'), context);
	assert.equal(runInContext('Swiper.prototype && typeof Swiper.extendDefaults', context), 'function');
	assert.equal(prototypePolluted(read('assets/vendors/swiper.min.js')), undefined);
});

/** Options recorded per `new Swiper(el, options)` call. */
interface Created {
	el: unknown;
	options: Record<string, any>;
}

/** Slider element stub. */
interface Slider {
	id: string;
	nodeType: 1;
	isConnected: boolean;
	slideHeight?: number;
	swiper?: unknown;
	images: Img[];
	getAttribute: (name: string) => string | null;
	querySelector: (selector: string) => { id: string } | null;
}

/** Image stub: `complete` plus load listeners. */
interface Img {
	complete: boolean;
	listeners: Array<() => void>;
	addEventListener: (type: string, listener: () => void) => void;
	removeEventListener: (type: string, listener: () => void) => void;
}

/** Per-slider overrides for rendered sliders: attributes, slide height, controls, images (`complete` flags). */
interface Own {
	attrs?: Record<string, string>;
	slideHeight?: number;
	arrows?: boolean;
	dots?: boolean;
	images?: boolean[];
}

/** An image stub whose load listeners can be fired. */
function image(complete: boolean): Img {
	const img: Img = {
		complete,
		listeners: [],
		addEventListener: (type, listener) => 'load' === type && img.listeners.push(listener),
		removeEventListener: (_type, listener) => {
			img.listeners = img.listeners.filter((l) => l !== listener);
		},
	};
	return img;
}

/** Container rendered later (e.g. an Elementor widget): sliders per selector. */
interface Scope {
	nodeType: 1;
	contents: Record<string, Slider[]>;
}

/** Options for runFrontend() beyond the page sliders. */
interface Env {
	/** `present`: elementorFrontend exists when the script runs; `late`: it appears later (frontend/init event). */
	elementor?: 'present' | 'late';
	/** Image `complete` flags of the page sliders, per selector and element index. */
	pageImages?: Record<string, boolean[][]>;
}

/**
 * Execute src/scripts/frontend.js against a jQuery stub and a recording Swiper stub.
 *
 * @param counts    Elements per selector (`.primary_slider`, `.category_slider_1`, ...).
 * @param perView   data-slidesPerView value per selector.
 * @param userAgent navigator.userAgent.
 * @param attrs     Extra attributes per selector and element index (they override `perView` for that element).
 * @param slideHeights Height of the first slide per selector and element index (no slide when missing).
 * @param controls  Own arrows/dots per selector and element index (both present when missing).
 * @param env       Elementor presence.
 * @return Recorded calls plus helpers to render scopes and drive Elementor.
 */
function runFrontend(counts: Record<string, number>, perView: Record<string, string> = {}, userAgent = 'Mozilla/5.0 Chrome', attrs: Record<string, Array<Record<string, string>>> = {}, slideHeights: Record<string, number[]> = {}, controls: Record<string, Array<{ arrows?: boolean; dots?: boolean }>> = {}, env: Env = {}) {
	const created: Created[] = [];
	const destroyed: string[] = [];
	const animations: unknown[] = [];
	const heights: Record<string, unknown> = {};
	const windowEvents: Record<string, () => void> = {};
	const logs: unknown[][] = [];
	const elementorActions: Record<string, Array<(...args: unknown[]) => void>> = {};
	const elementorFrontend = { hooks: { addAction: (name: string, callback: (...args: unknown[]) => void) => (elementorActions[name] = elementorActions[name] || []).push(callback) } };
	const frames: Array<() => void> = [];
	const win: Record<string, unknown> = 'present' === env.elementor ? { elementorFrontend } : {};
	win.requestAnimationFrame = (callback: () => void) => frames.push(callback);
	const doc = { nodeType: 9 };
	const scopes: Scope[] = [];
	const elements: Record<string, Slider[]> = {};
	const makeSlider = (selector: string, i: number, id: string, own: Own = {}): Slider => ({
		id,
		nodeType: 1,
		isConnected: true,
		slideHeight: own.slideHeight,
		images: (own.images || []).map(image),
		// Only direct-child lookups resolve: the script must never search the page or nested markup.
		querySelector: (query: string) => {
			const has = { arrows: true, dots: true, ...((controls[selector] || [])[i] || {}), ...('arrows' in own ? { arrows: own.arrows } : {}), ...('dots' in own ? { dots: own.dots } : {}) };
			const names: Record<string, [boolean, string]> = {
				':scope > .swiper-arrow.next': [has.arrows, 'next'],
				':scope > .swiper-arrow.prev': [has.arrows, 'prev'],
				':scope > .swiper-pagination': [has.dots, 'dots'],
			};
			const hit = names[query];
			return hit && hit[0] ? { id: `${id}>${hit[1]}` } : null;
		},
		getAttribute: (name: string) => {
			const values = { ...((attrs[selector] || [])[i] || {}), ...(own.attrs || {}) };
			if (name in values) {
				return values[name];
			}
			return name === 'data-slidesPerView' && selector in perView ? perView[selector] : null;
		},
	});
	const wrap = (list: any[]): any => ({
		length: list.length,
		jquery: '3.7.1',
		0: list[0],
		elExists: () => list.length > 0,
		each: (callback: (this: unknown, i: number) => void) => list.forEach((element, i) => callback.call(element, i)),
		get: () => list,
		on: () => undefined,
		find: (child: string) => {
			if (child === 'img') {
				return wrap(list.flatMap((node) => node.images || []));
			}
			if (child === '.swiper-slide') {
				return { outerHeight: () => (list.length ? list[0].slideHeight : undefined) };
			}
			return wrap(
				list.flatMap((node) => {
					if (node === doc) {
						return [...(elements[child] || []), ...scopes.flatMap((scope) => (scope.contents[child] || []).filter((el) => el.isConnected))];
					}
					return node.contents ? node.contents[child] || [] : [];
				})
			);
		},
		outerHeight: () => 100,
		height: (value: unknown) => list.forEach((element) => (heights[element.id] = value)),
	});
	const jq: any = (target: any) => {
		if (target === win) {
			return { on: (events: string, handler: () => void) => events.split(' ').forEach((event) => (windowEvents[event] = handler)) };
		}
		return wrap(typeof target === 'string' ? elements[target] || [] : target ? [target] : []);
	};
	jq.fn = {};
	Object.entries(counts).forEach(([selector, n]) => {
		elements[selector] = Array.from({ length: n }, (_, i) => makeSlider(selector, i, `${selector}#${i}`, { slideHeight: (slideHeights[selector] || [])[i], images: ((env.pageImages || {})[selector] || [])[i] }));
	});
	const context = createContext({
		jQuery: jq,
		window: win,
		document: doc,
		navigator: { userAgent },
		console: { log: (...args: unknown[]) => logs.push(args) },
		Swiper: function Swiper(this: any, el: Slider, options: Record<string, any>) {
			created.push({ el, options });
			el.swiper = this;
			this.destroy = () => destroyed.push(el.id);
		},
		SwiperAnimation: function SwiperAnimation() {
			return { init: (swiper: unknown) => ({ animate: () => animations.push(swiper) }) };
		},
	});
	runInContext(read('src/scripts/frontend.js'), context);
	return {
		created,
		destroyed,
		animations,
		heights,
		windowEvents,
		logs,
		elementorActions,
		/** Add a container with new sliders to the page (not initialised until something asks). */
		render: (name: string, sliders: Record<string, Own[]>): Scope => {
			const scope: Scope = { nodeType: 1, contents: {} };
			Object.entries(sliders).forEach(([selector, list]) => {
				scope.contents[selector] = list.map((own, i) => makeSlider(selector, i, `${name}${selector}#${i}`, own));
			});
			scopes.push(scope);
			return scope;
		},
		/** Remove a rendered container (Elementor replacing a widget's markup). */
		remove: (scope: Scope) => Object.values(scope.contents).forEach((list) => list.forEach((el) => (el.isConnected = false))),
		/** Elementor appears after the script ran and fires its init event on window. */
		elementorInit: () => {
			win.elementorFrontend = elementorFrontend;
			if (windowEvents['elementor/frontend/init']) {
				windowEvents['elementor/frontend/init']();
			}
		},
		/** Elementor runReadyTrigger(): every element_ready/global callback with the jQuery-wrapped scope. */
		/** Run the pending animation frames; returns how many ran. */
		flushFrames: () => frames.splice(0).map((callback) => callback()).length,
		/** An image finished loading: mark it complete and fire its load listeners. */
		loadImage: (img: Img) => {
			img.complete = true;
			img.listeners.slice().forEach((listener) => listener());
		},
		elementReady: (scope: Scope) => (elementorActions['frontend/element_ready/global'] || []).forEach((callback) => callback(jq(scope), jq)),
	};
}

test('one Swiper per element: elements, never arrays (Swiper 12 cannot take a jQuery .get() array)', () => {
	const { created } = runFrontend({ '.primary_slider': 2, '.category_slider_1': 2, '.category_slider_2': 1, '.related_product': 1 }, { '.category_slider_1': '5', '.category_slider_2': '4', '.related_product': '4' });
	assert.equal(created.length, 6);
	created.forEach((item) => assert.equal(Array.isArray(item.el), false));
	assert.deepEqual(created.map((item) => (item.el as { id: string }).id), ['.category_slider_2#0', '.primary_slider#0', '.primary_slider#1', '.category_slider_1#0', '.category_slider_1#1', '.related_product#0']);
	assert.notEqual(created[1].options, undefined);
});

test('category slider 2 (grid layout): Grid module rows, numeric breakpoints, navigation and pagination', () => {
	const [grid] = runFrontend({ '.category_slider_2': 1 }, { '.category_slider_2': '5' }).created;
	assert.equal(grid.options.slidesPerColumn, undefined, 'Swiper 6 slidesPerColumn removed');
	assert.deepEqual(plain(grid.options.grid), { rows: 2, fill: 'column' });
	assert.equal(grid.options.slidesPerView, 5);
	assert.equal(grid.options.spaceBetween, 30);
	assert.deepEqual(plain(grid.options.breakpoints), { 320: { slidesPerView: 2 }, 450: { slidesPerView: 2 }, 600: { slidesPerView: 2 }, 768: { slidesPerView: 4 }, 992: { slidesPerView: 5 } });
	assert.deepEqual(plain(grid.options.navigation), { nextEl: { id: '.category_slider_2#0>next' }, prevEl: { id: '.category_slider_2#0>prev' } });
	assert.deepEqual(plain(grid.options.pagination), { el: { id: '.category_slider_2#0>dots' }, clickable: true });
});

test('category slider 1 and related products: numeric slidesPerView and unchanged breakpoints', () => {
	const { created } = runFrontend({ '.category_slider_1': 1, '.related_product': 1 }, { '.category_slider_1': '6', '.related_product': '' });
	const [cat, related] = created;
	assert.equal(typeof cat.options.slidesPerView, 'number');
	assert.equal(cat.options.slidesPerView, 6);
	assert.deepEqual(plain(cat.options.breakpoints), { 320: { slidesPerView: 1, spaceBetween: 30 }, 450: { slidesPerView: 2, spaceBetween: 30 }, 768: { slidesPerView: 5, spaceBetween: 30 }, 992: { slidesPerView: 6, spaceBetween: 30 } });
	assert.equal(cat.options.grid, undefined);
	assert.equal(related.options.slidesPerView, 4, 'missing attribute falls back to 4');
	assert.deepEqual(plain(related.options.breakpoints), { 320: { slidesPerView: 1 }, 450: { slidesPerView: 2 }, 768: { slidesPerView: 3 }, 991: { slidesPerView: 4 } });
});

test('category sliders: per-screen items per view override the automatic breakpoints', () => {
	const values = { 'data-perview-768': '3', 'data-perview-450': '2', 'data-perview-320': '1' };
	const [grid] = runFrontend({ '.category_slider_2': 1 }, { '.category_slider_2': '5' }, undefined, { '.category_slider_2': [values] }).created;
	assert.deepEqual(plain(grid.options.breakpoints), { 320: { slidesPerView: 1 }, 450: { slidesPerView: 2 }, 600: { slidesPerView: 2 }, 768: { slidesPerView: 3 }, 992: { slidesPerView: 5 } });
	const [cat] = runFrontend({ '.category_slider_1': 1 }, { '.category_slider_1': '6' }, undefined, { '.category_slider_1': [{ 'data-perview-768': '4', 'data-perview-450': '', 'data-perview-320': '2' }] }).created;
	assert.deepEqual(plain(cat.options.breakpoints), { 320: { slidesPerView: 2, spaceBetween: 30 }, 450: { slidesPerView: 2, spaceBetween: 30 }, 768: { slidesPerView: 4, spaceBetween: 30 }, 992: { slidesPerView: 6, spaceBetween: 30 } }, 'empty value keeps the automatic breakpoint');
});

test('category sliders: each slider uses its own items per view (not the first slider on the page)', () => {
	const { created } = runFrontend({ '.category_slider_1': 2 }, {}, undefined, { '.category_slider_1': [{ 'data-slidesPerView': '3' }, { 'data-slidesPerView': '6' }] });
	assert.deepEqual(created.map((item) => item.options.slidesPerView), [3, 6]);
	assert.deepEqual(created.map((item) => item.options.breakpoints[768].slidesPerView), [2, 5]);
});

test('double-row sliders: each one is sized from its own slides on load and resize', () => {
	const run = runFrontend({ '.category_slider_2': 3 }, { '.category_slider_2': '4' }, undefined, {}, { '.category_slider_2': [100, 250] });
	assert.deepEqual(Object.keys(run.windowEvents).sort(), ['elementor/frontend/init', 'load', 'resize']);
	run.windowEvents.load();
	assert.deepEqual(run.heights, { '.category_slider_2#0': 230, '.category_slider_2#1': 530 }, 'slider without slides is left alone');
	run.heights['.category_slider_2#0'] = 0;
	run.windowEvents.resize();
	assert.equal(run.heights['.category_slider_2#0'], 230, 'recomputed on resize');
});

test('related products: each slider uses its own items per view', () => {
	const { created } = runFrontend({ '.related_product': 3 }, {}, undefined, { '.related_product': [{ 'data-slidesPerView': '3' }, { 'data-slidesPerView': '6' }, { 'data-slidesPerView': '' }] });
	assert.deepEqual(created.map((item) => item.options.slidesPerView), [3, 6, 4]);
	assert.deepEqual(created.map((item) => item.options.breakpoints[768].slidesPerView), [2, 5, 3]);
	assert.deepEqual(created.map((item) => item.options.breakpoints[991].slidesPerView), [3, 6, 4]);
});

test('no debug logging in the production frontend script', () => {
	const run = runFrontend({ '.primary_slider': 1, '.category_slider_1': 1, '.category_slider_2': 2, '.related_product': 1 }, {}, undefined, {}, { '.category_slider_2': [120, 80] });
	run.windowEvents.load();
	run.windowEvents.resize();
	assert.deepEqual(run.logs, []);
	assert.doesNotMatch(read('src/scripts/frontend.js').replace(/\/\/.*$/gm, ''), /console\.(log|debug|info)\s*\(/);
});

test('controls isolation: every slider type binds only its own arrows and dots, mixed settings disable missing ones', () => {
	const { created } = runFrontend(
		{ '.primary_slider': 2, '.category_slider_1': 2, '.category_slider_2': 2, '.related_product': 2 },
		{},
		undefined,
		{},
		{},
		{
			'.primary_slider': [{ arrows: false }, { dots: false }],
			'.category_slider_1': [{}, { arrows: false, dots: false }],
			'.category_slider_2': [{ dots: false }, { arrows: false }],
			'.related_product': [{ arrows: false }, {}],
		}
	);
	const byId = Object.fromEntries(created.map((item) => [(item.el as { id: string }).id, plain({ navigation: item.options.navigation, pagination: item.options.pagination })]));
	const own = (id: string, arrows: boolean, dots: boolean) => ({
		navigation: arrows ? { nextEl: { id: `${id}>next` }, prevEl: { id: `${id}>prev` } } : false,
		pagination: dots ? { el: { id: `${id}>dots` }, clickable: true } : false,
	});
	assert.deepEqual(byId, {
		'.category_slider_2#0': own('.category_slider_2#0', true, false),
		'.category_slider_2#1': own('.category_slider_2#1', false, true),
		'.primary_slider#0': own('.primary_slider#0', false, true),
		'.primary_slider#1': own('.primary_slider#1', true, false),
		'.category_slider_1#0': own('.category_slider_1#0', true, true),
		'.category_slider_1#1': own('.category_slider_1#1', false, false),
		'.related_product#0': own('.related_product#0', false, true),
		'.related_product#1': own('.related_product#1', true, true),
	});
	created.forEach((item) => {
		const options = item.options;
		[options.navigation && options.navigation.nextEl, options.navigation && options.navigation.prevEl, options.pagination && options.pagination.el].forEach((control) => {
			assert.notEqual(typeof control, 'string', 'no selector strings');
		});
	});
});

test('controls isolation keeps the other slider options and does not share option objects', () => {
	const { created } = runFrontend({ '.primary_slider': 2 }, {}, undefined, {}, {}, { '.primary_slider': [{ arrows: false }, {}] });
	assert.notEqual(created[0].options, created[1].options, 'one options object per slider');
	assert.equal(created[0].options.navigation, false);
	assert.notEqual(created[1].options.navigation, false);
	created.forEach((item) => {
		assert.equal(item.options.loop, true);
		assert.equal(item.options.speed, 1000);
		assert.deepEqual(plain(item.options.autoplay), { delay: 7000, disableOnInteraction: true });
		assert.equal(typeof item.options.on.progress, 'function');
	});
	const src = read('src/scripts/frontend.js').replace(/\/\/.*$/gm, '');
	assert.doesNotMatch(src, /(nextEl|prevEl|el)\s*:\s*['"]/, 'no string selectors for controls');
});

test('normal frontend without Elementor: every page slider initialised once at load, no Elementor needed', () => {
	const run = runFrontend({ '.primary_slider': 1, '.category_slider_1': 1, '.category_slider_2': 1, '.related_product': 1 });
	assert.equal(run.created.length, 4);
	assert.deepEqual(run.elementorActions, {}, 'no Elementor hooks registered');
	run.windowEvents['elementor/frontend/init']();
	assert.deepEqual(run.elementorActions, {}, 'init event without elementorFrontend is ignored');
	run.windowEvents.load();
	run.windowEvents.resize();
	assert.equal(run.created.length, 4, 'load and resize never re-initialise');
});

test('Elementor already loaded: element_ready/global initialises only the newly rendered sliders, each once', () => {
	const run = runFrontend({ '.primary_slider': 1 }, {}, undefined, {}, {}, {}, { elementor: 'present' });
	assert.equal(run.created.length, 1, 'page slider at load');
	assert.equal(run.elementorActions['frontend/element_ready/global'].length, 1, 'one handler');
	const widget = run.render('w1', { '.category_slider_1': [{ attrs: { 'data-slidesPerView': '3' } }], '.related_product': [{ attrs: { 'data-slidesPerView': '5' } }] });
	run.elementReady(widget);
	assert.deepEqual(run.created.map((item) => (item.el as Slider).id), ['.primary_slider#0', 'w1.category_slider_1#0', 'w1.related_product#0']);
	assert.equal(run.created[1].options.slidesPerView, 3, 'configuration preserved');
	assert.equal(run.created[2].options.slidesPerView, 5);
	run.elementReady(widget);
	run.elementReady(widget);
	run.windowEvents['elementor/frontend/init']();
	run.elementReady(widget);
	assert.equal(run.created.length, 3, 'repeated element_ready and init never duplicate instances');
	assert.equal(run.elementorActions['frontend/element_ready/global'].length, 1, 'handler bound once');
});

test('Elementor loaded after the script: binds on elementor/frontend/init, then initialises rendered widgets', () => {
	const run = runFrontend({}, {}, undefined, {}, {}, {}, { elementor: 'late' });
	assert.deepEqual(run.elementorActions, {});
	run.elementorInit();
	run.elementorInit();
	assert.equal(run.elementorActions['frontend/element_ready/global'].length, 1, 'bound once');
	const widget = run.render('w', { '.category_slider_2': [{ slideHeight: 120 }] });
	run.elementReady(widget);
	assert.equal(run.created.length, 1);
	assert.deepEqual(plain(run.created[0].options.grid), { rows: 2, fill: 'column' });
	assert.equal(run.heights['w.category_slider_2#0'], 270, 'double-row height computed for the new slider');
});

test('Elementor re-render: obsolete instances are destroyed, the replacement gets exactly one new Swiper', () => {
	const run = runFrontend({}, {}, undefined, {}, {}, {}, { elementor: 'present' });
	const first = run.render('v1', { '.primary_slider': [{}] });
	run.elementReady(first);
	run.remove(first);
	const second = run.render('v2', { '.primary_slider': [{ dots: false }] });
	run.elementReady(second);
	assert.deepEqual(run.destroyed, ['v1.primary_slider#0'], 'removed slider destroyed');
	assert.deepEqual(run.created.map((item) => (item.el as Slider).id), ['v1.primary_slider#0', 'v2.primary_slider#0']);
	assert.equal(run.created[1].options.pagination, false, 'new settings applied');
	run.elementReady(second);
	assert.deepEqual(run.destroyed, ['v1.primary_slider#0'], 'nothing destroyed twice');
});

test('Elementor: several sliders in one page and widget keep their own controls and options', () => {
	const run = runFrontend({}, {}, undefined, {}, {}, {}, { elementor: 'present' });
	const a = run.render('a', { '.primary_slider': [{ arrows: false }], '.category_slider_1': [{ attrs: { 'data-slidesPerView': '2' } }, { dots: false, attrs: { 'data-slidesPerView': '6' } }] });
	const b = run.render('b', { '.category_slider_2': [{ arrows: false }], '.related_product': [{}] });
	run.elementReady(a);
	run.elementReady(b);
	const byId = Object.fromEntries(run.created.map((item) => [(item.el as Slider).id, item.options]));
	assert.equal(Object.keys(byId).length, 5);
	assert.equal(byId['a.primary_slider#0'].navigation, false);
	assert.deepEqual(plain(byId['a.primary_slider#0'].pagination), { el: { id: 'a.primary_slider#0>dots' }, clickable: true });
	assert.equal(byId['a.category_slider_1#0'].slidesPerView, 2);
	assert.equal(byId['a.category_slider_1#1'].slidesPerView, 6);
	assert.equal(byId['a.category_slider_1#1'].pagination, false);
	assert.deepEqual(plain(byId['a.category_slider_1#1'].navigation), { nextEl: { id: 'a.category_slider_1#1>next' }, prevEl: { id: 'a.category_slider_1#1>prev' } });
	assert.equal(byId['b.category_slider_2#0'].navigation, false);
	assert.deepEqual(plain(byId['b.related_product#0'].navigation), { nextEl: { id: 'b.related_product#0>next' }, prevEl: { id: 'b.related_product#0>prev' } });
	run.elementReady(a);
	assert.equal(run.created.length, 5, 'scope re-run does not touch other widgets or duplicate');
});

test('two-row height: re-fit after images load (Elementor render), once per frame, per slider', () => {
	const run = runFrontend({}, {}, undefined, {}, {}, {}, { elementor: 'present' });
	const widget = run.render('w', { '.category_slider_2': [{ slideHeight: 0, images: [false, false, true] }, { slideHeight: 50, images: [true] }] });
	run.elementReady(widget);
	const [a, b] = widget.contents['.category_slider_2'];
	assert.equal(run.heights['w.category_slider_2#0'], undefined, 'not measured while images load');
	assert.equal(run.heights['w.category_slider_2#1'], 130, 'loaded slider measured at once');
	assert.deepEqual(a.images.map((img) => img.listeners.length), [1, 1, 0], 'listeners only on images still loading');
	assert.deepEqual(b.images.map((img) => img.listeners.length), [0], 'no listener when all images are loaded');
	a.slideHeight = 100;
	run.loadImage(a.images[0]);
	run.loadImage(a.images[1]);
	assert.equal(run.flushFrames(), 1, 'two loads in one frame: one measurement');
	assert.equal(run.heights['w.category_slider_2#0'], 230, 'height fixed after images load');
	assert.equal(run.heights['w.category_slider_2#1'], 130, 'other slider untouched');
	run.elementReady(widget);
	run.elementReady(widget);
	assert.deepEqual(a.images.map((img) => img.listeners.length), [1, 1, 0], 'no duplicate listeners on repeated element_ready');
});

test('two-row height: resize still re-fits, and removed widgets drop their image listeners', () => {
	const run = runFrontend({}, {}, undefined, {}, {}, {}, { elementor: 'present' });
	const first = run.render('v1', { '.category_slider_2': [{ slideHeight: 40, images: [false] }] });
	run.elementReady(first);
	const img = first.contents['.category_slider_2'][0].images[0];
	assert.equal(img.listeners.length, 1);
	first.contents['.category_slider_2'][0].slideHeight = 60;
	run.windowEvents.resize();
	assert.equal(run.heights['v1.category_slider_2#0'], 150, 'resize behaviour kept');
	run.remove(first);
	run.elementReady(run.render('v2', { '.category_slider_2': [{ slideHeight: 40 }] }));
	assert.equal(img.listeners.length, 0, 'listeners of the removed slider are gone');
	assert.deepEqual(run.destroyed, ['v1.category_slider_2#0']);
	run.loadImage(img);
	assert.equal(run.flushFrames(), 0, 'late load of a removed image measures nothing');
});

test('two-row height on a normal page (no Elementor): images loading late re-fit only their own slider', () => {
	const run = runFrontend({ '.category_slider_2': 2 }, {}, undefined, {}, { '.category_slider_2': [0, 80] }, {}, { pageImages: { '.category_slider_2': [[false], [true]] } });
	const [a, b] = run.created.map((item) => item.el as Slider);
	assert.equal(run.heights['.category_slider_2#1'], 190);
	assert.equal(run.heights['.category_slider_2#0'], undefined, 'not measured yet');
	assert.equal(b.images[0].listeners.length, 0);
	a.slideHeight = 70;
	run.loadImage(a.images[0]);
	run.flushFrames();
	assert.equal(run.heights['.category_slider_2#0'], 170);
	assert.equal(run.heights['.category_slider_2#1'], 190, 'other slider unchanged');
});

test('a slider initialised by another script (el.swiper already set) is left alone', () => {
	const run = runFrontend({}, {}, undefined, {}, {}, {}, { elementor: 'present' });
	const widget = run.render('x', { '.primary_slider': [{}] });
	widget.contents['.primary_slider'][0].swiper = { existing: true };
	run.elementReady(widget);
	assert.equal(run.created.length, 0);
});

test('primary slider: loop, speed, autoplay keeps Swiper 6 behaviour, effect per browser', () => {
	const [chrome] = runFrontend({ '.primary_slider': 1 }).created;
	assert.equal(chrome.options.loop, true);
	assert.equal(chrome.options.speed, 1000);
	assert.equal(chrome.options.effect, 'slide');
	assert.equal(chrome.options.watchSlidesProgress, true);
	assert.deepEqual(plain(chrome.options.autoplay), { delay: 7000, disableOnInteraction: true });
	assert.deepEqual(plain(chrome.options.navigation), { nextEl: { id: '.primary_slider#0>next' }, prevEl: { id: '.primary_slider#0>prev' } });
	assert.deepEqual(plain(chrome.options.pagination), { el: { id: '.primary_slider#0>dots' }, clickable: true });
	const [firefox] = runFrontend({ '.primary_slider': 1 }, {}, 'Mozilla/5.0 Firefox/140.0').created;
	assert.equal(firefox.options.effect, 'fade');
});

/** Fake Swiper instance with slides exposing style objects. */
function fakeSwiper(progress: number[]) {
	return {
		width: 1000,
		slides: progress.map((p) => {
			const inner = { style: { transform: '', transition: '' } };
			return { progress: p, style: { transition: 'x' }, querySelector: (selector: string) => (selector === '.slide-inner' ? inner : null), inner };
		}),
	};
}

test('setTransition(swiper, duration) and parallax/progress/touchStart callbacks', () => {
	const on = runFrontend({ '.primary_slider': 1 }).created[0].options.on;
	assert.equal(on.setTransition.length, 2, 'handler takes (instance, speed)');
	const swiper = fakeSwiper([-1, 0, 0.5]);
	on.setTransition.call(swiper, swiper, 1000);
	swiper.slides.forEach((slide) => {
		assert.equal(slide.style.transition, '1000ms');
		assert.equal(slide.inner.style.transition, '1000ms');
	});
	on.progress.call(swiper, swiper, 0.3);
	assert.deepEqual(swiper.slides.map((slide) => slide.inner.style.transform), ['translate3d(-500px, 0, 0)', 'translate3d(0px, 0, 0)', 'translate3d(250px, 0, 0)']);
	on.touchStart.call(swiper, swiper, {});
	swiper.slides.forEach((slide) => assert.equal(slide.style.transition, ''));
	const firefox = runFrontend({ '.primary_slider': 1 }, {}, 'Firefox').created[0].options.on;
	const flat = fakeSwiper([1]);
	firefox.progress.call(flat, flat, 1);
	assert.equal(flat.slides[0].inner.style.transform, 'translate3d(0px, 0, 0)', 'no interleave offset in Firefox');
});

test('init and slideChange run the text animations', () => {
	const { created, animations } = runFrontend({ '.primary_slider': 1 });
	const instance = { id: 'swiper' };
	created[0].options.on.init.call(instance);
	created[0].options.on.slideChange.call(instance);
	assert.deepEqual(animations, [instance, instance]);
});

test('no Swiper 6-only usage left in sources, styles and markup', () => {
	const js = read('src/scripts/frontend.js');
	assert.doesNotMatch(js, /new Swiper\([^)]*\.get\(\)/, 'no jQuery .get() arrays');
	assert.doesNotMatch(js.replace(/\/\/.*$/gm, ''), /slidesPerColumn/, 'no slidesPerColumn');
	const scss = read('src/styles/frontend/bs-frontend.scss');
	assert.doesNotMatch(scss.replace(/\/\*[\s\S]*?\*\//g, ''), /\.swiper-container-(rtl|multirow|horizontal|vertical|initialized)/, 'no Swiper 6 modifier classes');
	assert.match(scss, /\.swiper-rtl \.swiper-btn-prev/);
	assert.match(scss, /\.category_slider_2\.swiper-grid-column>\.swiper-wrapper/);
	assert.match(read('src/styles/frontend/_swiper-icons.scss'), /@font-face\{font-family:swiper-icons;src:url\('data:application\/font-woff/);
	const php = read('lib/Frontend/Shortcodes.php');
	assert.match(php, /class="primary_slider swiper swiper-container /, 'main slider container has the Swiper 7+ "swiper" class');
	assert.match(php, /\?> swiper swiper-container content-align/, 'category slider container has the "swiper" class');
});
