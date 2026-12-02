# Category Slider for WooCommerce

## Development

Requires [Bun](https://bun.sh), Composer and [WP-CLI](https://wp-cli.org) (for `make-pot`).

1. `composer dumpautoload -o`
2. `bun install --frozen-lockfile`
3. `bun run build` — production assets in `assets/build/` (hashed files + `assets/build/.vite/manifest.json`, loaded by `BSFW\Slider\Common\Vite_Assets`). The plugin shows an admin notice while they are missing.

| Command | Purpose |
|---|---|
| `bun run dev` | Vite dev server on `http://localhost:5173`. WordPress uses it only when `wp-config.php` defines `BSFW_VITE_DEV_SERVER` (e.g. `define( 'BSFW_VITE_DEV_SERVER', 'http://localhost:5173' );`); remove the constant to go back to `assets/build/`. |
| `bun run watch` | Rebuild `assets/build/` on every source change. |
| `bun run make-pot` | Regenerate `languages/wc-basic-slider.pot` from PHP and the built JavaScript (run after `build`). |
| `bun run package` | Clean `dist/`, build, make-pot, then copy the distributable plugin to `dist/wc-basic-slider/`. |
| `bun run zip` | Same, then `dist/wc-basic-slider.<version>.zip` as the only file in `dist/`. |
| `bun run typecheck` / `bun run test:js` | TypeScript check / editor unit tests. |
