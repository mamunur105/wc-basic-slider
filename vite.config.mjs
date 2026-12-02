/**
 * Vite build for the plugin's scripts and styles.
 *
 * - `vite build`: production assets in `assets/build/` with hashed names and `assets/build/.vite/manifest.json`,
 *   which BSFW\Slider\Common\Vite_Assets reads to enqueue them (scripts load as ES modules). Only `assets/build/`
 *   is emptied; the rest of `assets/` (images, vendor libraries) is never touched. `dist/` holds only release ZIPs.
 * - `vite`: development server; WordPress loads from it only when `BSFW_VITE_DEV_SERVER` is defined.
 * - `@wordpress/*` imports resolve to the `wp.*` globals WordPress provides (never bundled).
 */
import { defineConfig } from 'vite';

/**
 * WordPress packages used by the editor, mapped to their `wp.*` global and the names the editor imports
 * (keep in sync with src/scripts/slider-editor/wp.d.ts; a missing name fails the build).
 */
const WP_GLOBALS = {
	'@wordpress/element': { global: 'element', names: ['createElement', 'Fragment', 'useState', 'useEffect', 'useMemo', 'useRef', 'useCallback', 'createRoot', 'render'] },
	'@wordpress/i18n': { global: 'i18n', names: ['__', '_n', 'sprintf'] },
};

const PREFIX = '\0wp-global:';

/**
 * Resolve `@wordpress/*` imports to modules re-exporting the matching `window.wp.*` object.
 *
 * @return {import('vite').Plugin}
 */
function wordpressGlobals() {
	return {
		name: 'bsfw-wordpress-globals',
		enforce: 'pre',
		resolveId(id) {
			return Object.prototype.hasOwnProperty.call(WP_GLOBALS, id) ? PREFIX + id : null;
		},
		load(id) {
			if (!id.startsWith(PREFIX)) {
				return null;
			}
			const { global, names } = WP_GLOBALS[id.slice(PREFIX.length)];
			return `const m = window.wp.${global};\nexport default m;\nexport const { ${names.join(', ')} } = m;\n`;
		},
	};
}

export default defineConfig(({ mode }) => ({
	base: './',
	publicDir: false,
	plugins: [wordpressGlobals()],
	server: {
		port: 5173,
		strictPort: true,
		origin: 'http://localhost:5173',
	},
	dev: {
		// Replaces the deprecated `css.devSourcemap`; `js: true` keeps Vite's default.
		sourcemap: { js: true, css: true },
	},
	build: {
		outDir: 'assets/build',
		emptyOutDir: true,
		manifest: true,
		// JavaScript stays readable: WP-CLI extracts translations only from literal `__()`/`_n()`/`sprintf()`
		// calls (minification renames them), translator comments survive, and the shipped code is reviewable.
		minify: false,
		cssMinify: true,
		sourcemap: mode === 'development',
		rollupOptions: {
			input: {
				admin: 'src/scripts/admin.js',
				frontend: 'src/scripts/frontend.js',
				'slider-editor': 'src/scripts/slider-editor/index.tsx',
				'admin-style': 'src/styles/admin.scss',
				'frontend-style': 'src/styles/frontend.scss',
			},
			output: {
				entryFileNames: 'js/[name]-[hash].js',
				chunkFileNames: 'js/[name]-[hash].js',
				assetFileNames: 'css/[name]-[hash][extname]',
			},
		},
	},
}));
