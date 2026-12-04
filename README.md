# Category Slider for WooCommerce (WC Basic Slider)

A responsive **WooCommerce category slider** and **promotional image slider** for WordPress. You build sliders in the WordPress admin and add them to any page or post with a shortcode.

- **WordPress.org:** <https://wordpress.org/plugins/wc-basic-slider/>
- **Plugin slug / text domain:** `wc-basic-slider`
- **Current version:** 3.0.0
- **License:** GPLv2

## What is Category Slider for WooCommerce?

Category Slider for WooCommerce is a free WordPress slider plugin for WooCommerce stores. It provides two slider types:

| Slider type | What it shows | Shortcode |
|---|---|---|
| **Category slider** | A carousel of WooCommerce product categories. Each slide has the category image, its name and a button that links to the category. | `[woocategory_slider slider_id="123"]` |
| **Promotional slider** | Full-width banner slides with a background image and animated text layers. | `[bs_slider slider_id="123"]` |

Both slider types use [Swiper](https://swiperjs.com/) 12, so they are responsive and work with touch swiping on phones and tablets.

## Who should use it?

- **WooCommerce store owners** who want a product category carousel on the home page, shop page or a landing page.
- **Marketers** who need a simple promotional banner slider with animated headlines.
- **Developers** who want a small slider with overridable templates and filter hooks rather than a full page builder.

## Key features

### Category slider (WooCommerce product category carousel)

- Choose which product categories to show, and in what order. The list only offers categories that contain products.
- Use each category's WooCommerce thumbnail, or upload a custom image for that slide.
- **Carousel** layout (one sliding row) or **Grid** layout (a sliding carousel with two rows).
- Show the title and button **below the image** or **over the image**.
- 3–6 items per view on desktops, with separate values (or automatic ones) for tablets, large phones and small phones.
- Customizable button text (default "Shop"). You can also hide the title or the button.
- Optional arrows and pagination dots.

### Promotional slider (responsive image slider)

- Unlimited slides, each with a background image.
- Several text layers per slide. The first is output as the slide heading (`<h1>`) and the rest as subtitles.
- Over 90 Animate.css animations per text layer, with your own duration and delay.
- Slider height for five screen widths (default 500px).
- Autoplay every 7 seconds, looping and a parallax background effect. Firefox uses a fade effect instead.
- Optional arrows and pagination dots.

### General

- Any registered WordPress image size can be used for the slider images.
- A copyable shortcode in the slider editor and in the **All Sliders** list.
- Several sliders on one page work independently.
- Works in the block editor (Shortcode block), the Classic Editor and page builders that accept shortcodes.
- Translation ready.

## Installation

1. In WordPress, go to **Plugins > Add New**, search for "Category Slider for WooCommerce", then install and activate it.
   Or upload the `wc-basic-slider` folder to `/wp-content/plugins/` and activate it.
2. Make sure **WooCommerce** is installed and active. If it is not, the plugin shows a notice with a button to install or activate it.

## Getting started

1. Open **Wc Slider > Add New** in the WordPress admin.
2. Enter a title and choose a **Slider type**: *Category slider* or *Promotional slider*.
3. Under **Slider Items**, add categories or slides.
4. Set display and responsive options, then click **Publish**.
5. Copy the shortcode shown under the title and paste it into a page, post, widget or Shortcode block.

## Configuration and customization

The slider editor has three tabs.

| Tab | Settings |
|---|---|
| **Settings** | Slider type. For category sliders: layout (Carousel or Grid) and content position (below or over the image). |
| **Slider Items** | Category sliders: category and optional custom image. Promotional sliders: slide image, plus text layers with text, animation, duration and delay. |
| **Additional** | Pagination dots, arrows, hide category title, hide button, button text, image size. |
| **Responsive** | Promotional slider height for 1200px+, 992px+, 768px+, 600px+ and smaller screens. Category slider items per view for desktops (992px+), tablets (768px+), large phones (450px+) and small phones. |

### Responsive behavior

- **Category slider:** when items per view is set to *Automatic*, tablets show one item fewer than desktops. Large phones show 2 items. Small phones show 1 item in the Carousel layout and 2 in the Grid layout.
- **Promotional slider:** an empty height falls back to the next smaller screen's value, and to 500px when all heights are empty. Heights accept `px`, `vh`, `vw`, `em`, `rem` and `%`.

### Template overrides

To change the slide markup, copy a template from the plugin's `templates/` folder into your theme:

```
your-theme/wc-basic-slider/category_slider_1.php   # category slide
your-theme/wc-basic-slider/simple_slider_1.php     # promotional slide
```

### Hooks

| Hook | Type | Purpose |
|---|---|---|
| `bsfw_template_path` | filter | Theme folder searched for template overrides (default `wc-basic-slider/`). |
| `bsfw_locate_template_files`, `bsfw_locate_template`, `bsfw_get_template` | filter | Change which template file is loaded. |
| `bsfw_before_template_part`, `bsfw_after_template_part` | action | Run code before or after a slide template. |
| `bsfw_primary_slider_parent_class` | filter | Extra CSS class on the promotional slider wrapper. |
| `bsfw_primary_slider_slide_content_parent_class` | filter | Extra CSS class on the promotional slide content. |
| `bsfw_categpry_slider` | filter | Extra CSS class on each category slide (the hook name is spelled this way in the code). |

## Elementor integration and compatibility

There is no dedicated Elementor widget. Place a slider with Elementor's built-in **Shortcode** widget. The plugin loads its slider scripts in the Elementor editor preview and starts sliders when Elementor renders or re-renders a widget, so the slider also works while you edit.

The same shortcodes work in the **block editor** (Shortcode block), the **Classic Editor**, text widgets and other page builders that render shortcodes.

## Frequently asked questions

**What is WC Basic Slider?**
It is the slug and short name of *Category Slider for WooCommerce*, a WordPress plugin that adds a responsive WooCommerce product category carousel and a promotional image slider, both placed with shortcodes.

**How do I create a slider in WordPress?**
Install and activate the plugin, go to **Wc Slider > Add New**, choose a slider type, add categories or slides, publish, then paste the shortcode into a page.

**Does it require WooCommerce?**
Yes. The category slider uses WooCommerce product categories, and the plugin asks you to install or activate WooCommerce if it is missing.

**Is it responsive and suitable for mobile devices?**
Yes. Items per view (category slider) and slider height (promotional slider) change by screen width, and both slider types support touch swiping.

**Does it work with Elementor?**
Yes, through Elementor's Shortcode widget, including the editor preview. There is no dedicated Elementor widget.

**Can I customize the slider settings?**
Yes: layout, content position, items per view, height, image size, arrows, dots, button text and visibility of the title and button. For more control, use CSS, template overrides or the filter hooks.

**Can I change the autoplay speed?**
Not from the settings. The promotional slider autoplays every 7 seconds and category sliders do not autoplay.

**Can I show several sliders on one page?**
Yes. Each slider uses its own navigation, pagination and items-per-view settings.

## Technical requirements

| Requirement | Version |
|---|---|
| WordPress | 5.0 or higher (tested up to 7.1) |
| PHP | 7.4 or higher |
| WooCommerce | Required (tested up to 11.3.1) |

## Support and resources

- Plugin page: <https://wordpress.org/plugins/wc-basic-slider/>
- Support forum: <https://wordpress.org/support/plugin/wc-basic-slider/>
- Video overview: <https://www.youtube.com/watch?v=H43D4AdS4o4>
- Changelog: see [`readme.txt`](readme.txt)

---

## Development

Requires [Bun](https://bun.sh), Composer and [WP-CLI](https://wp-cli.org) (for `make-pot`).

1. `composer dumpautoload -o`
2. `bun install --frozen-lockfile`
3. `bun run build`: production assets in `assets/build/` (hashed files + `assets/build/.vite/manifest.json`, loaded by `BSFW\Slider\Common\Vite_Assets`). The plugin shows an admin notice while they are missing.

| Command | Purpose |
|---|---|
| `bun run dev` | Vite dev server on `http://localhost:5173`. WordPress uses it only when `wp-config.php` defines `BSFW_VITE_DEV_SERVER` (e.g. `define( 'BSFW_VITE_DEV_SERVER', 'http://localhost:5173' );`); remove the constant to go back to `assets/build/`. |
| `bun run watch` | Rebuild `assets/build/` on every source change. |
| `bun run make-pot` | Regenerate `languages/wc-basic-slider.pot` from PHP and the built JavaScript (run after `build`). |
| `bun run package` | Clean `dist/`, build, make-pot, then copy the distributable plugin to `dist/wc-basic-slider/`. |
| `bun run zip` | Same, then `dist/wc-basic-slider.<version>.zip` as the only file in `dist/`. |
| `bun run typecheck` / `bun run test:js` | TypeScript check / editor unit tests. |
