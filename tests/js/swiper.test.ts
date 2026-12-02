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

/**
 * Execute src/scripts/frontend.js against a jQuery stub and a recording Swiper stub.
 *
 * @param counts    Elements per selector (`.primary_slider`, `.category_slider_1`, ...).
 * @param perView   data-slidesPerView value per selector.
 * @param userAgent navigator.userAgent.
 * @param attrs     Extra attributes per selector and element index (they override `perView` for that element).
 * @param slideHeights Height of the first slide per selector and element index (no slide when missing).
 * @param controls  Own arrows/dots per selector and element index (both present when missing).
 * @return Created sliders, animations, heights set per element ID, window event handlers and console.log calls.
 */
function runFrontend(counts: Record<string, number>, perView: Record<string, string> = {}, userAgent = 'Mozilla/5.0 Chrome', attrs: Record<string, Array<Record<string, string>>> = {}, slideHeights: Record<string, number[]> = {}, controls: Record<string, Array<{ arrows?: boolean; dots?: boolean }>> = {}): { created: Created[]; animations: unknown[]; heights: Record<string, unknown>; windowEvents: Record<string, () => void>; logs: unknown[][] } {
	const created: Created[] = [];
	const animations: unknown[] = [];
	const heights: Record<string, unknown> = {};
	const windowEvents: Record<string, () => void> = {};
	const logs: unknown[][] = [];
	const win = {};
	const elements: Record<string, Array<{ id: string; slideHeight?: number; getAttribute: (name: string) => string | null; querySelector: (selector: string) => { id: string } | null }>> = {};
	const jq: any = (selector: any) => {
		if (selector === win) {
			return {
				on: (events: string, handler: () => void) => events.split(' ').forEach((event) => (windowEvents[event] = handler)),
			};
		}
		const list = typeof selector === 'string' ? elements[selector] || [] : selector && selector.id ? [selector] : [];
		return {
			length: list.length,
			elExists: () => list.length > 0,
			attr: (name: string) => (name === 'data-slidesPerView' && list.length ? perView[selector] : undefined),
			each: (callback: (this: unknown, i: number) => void) => list.forEach((element, i) => callback.call(element, i)),
			get: () => list,
			on: () => undefined,
			find: (child: string) => ({ outerHeight: () => (child === '.swiper-slide' && list.length ? list[0].slideHeight : undefined) }),
			outerHeight: () => 100,
			height: (value: unknown) => list.forEach((element) => (heights[element.id] = value)),
		};
	};
	jq.fn = {};
	Object.entries(counts).forEach(([selector, n]) => {
		elements[selector] = Array.from({ length: n }, (_, i) => ({
			id: `${selector}#${i}`,
			slideHeight: (slideHeights[selector] || [])[i],
			// Only direct-child lookups resolve: the script must never search the page or nested markup.
			querySelector: (query: string) => {
				const own = { arrows: true, dots: true, ...((controls[selector] || [])[i] || {}) };
				const names: Record<string, [boolean, string]> = {
					':scope > .swiper-arrow.next': [own.arrows, 'next'],
					':scope > .swiper-arrow.prev': [own.arrows, 'prev'],
					':scope > .swiper-pagination': [own.dots, 'dots'],
				};
				const hit = names[query];
				return hit && hit[0] ? { id: `${selector}#${i}>${hit[1]}` } : null;
			},
			getAttribute: (name: string) => {
				const own = (attrs[selector] || [])[i] || {};
				if (name in own) {
					return own[name];
				}
				return name === 'data-slidesPerView' && selector in perView ? perView[selector] : null;
			},
		}));
	});
	const context = createContext({
		jQuery: jq,
		window: win,
		navigator: { userAgent },
		console: { log: (...args: unknown[]) => logs.push(args) },
		Swiper: function Swiper(this: unknown, el: unknown, options: Record<string, any>) {
			created.push({ el, options });
		},
		SwiperAnimation: function SwiperAnimation() {
			return { init: (swiper: unknown) => ({ animate: () => animations.push(swiper) }) };
		},
	});
	runInContext(read('src/scripts/frontend.js'), context);
	return { created, animations, heights, windowEvents, logs };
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
	assert.deepEqual(Object.keys(run.windowEvents).sort(), ['load', 'resize']);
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
