=== Category Slider for WooCommerce ===
Contributors: mamunur105
Tags: woocommerce slider, category slider, product category, carousel, image slider
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 3.0.0
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Responsive WooCommerce product category slider and carousel, plus a promotional image slider with animated text. Add either one with a shortcode.

== Description ==

**Category Slider for WooCommerce** (plugin slug `wc-basic-slider`, also called WC Basic Slider) is a WordPress slider plugin for WooCommerce stores. It adds two types of slider. You build each one in the WordPress admin and place it on any page or post with a shortcode:

* **Category slider**: a responsive carousel of your WooCommerce product categories. Each slide shows the category image, its name and a button that links to the category page.
* **Promotional slider**: a full-width image slider for banners, offers and announcements. Each slide has a background image and animated text layers.

The sliders are built on [Swiper](https://swiperjs.com/), so visitors can swipe them on touch screens. You can place any number of sliders, and several sliders on one page work independently.

= Who is it for? =

* WooCommerce store owners who want to show product categories as a carousel on the home page or a landing page.
* Shops that need a simple promotional banner slider with animated headlines, without a full page builder.
* Developers who want a lightweight slider with overridable templates and filter hooks.

= Category slider features =

* Choose which WooCommerce product categories to show, and in what order. The list only offers categories that contain products.
* Use each category's own WooCommerce thumbnail, or upload a custom image for that slide.
* Two layouts: **Carousel** (one sliding row) or **Grid** (a sliding carousel with two rows).
* Content position: show the category title and button **below the image** or **over the image**.
* Items per view on desktops: 3, 4, 5 or 6.
* Separate items per view for tablets, large phones and small phones, or automatic values.
* Customizable button text (default: "Shop"). You can also hide the category title or the button.
* Optional arrows (previous/next) and pagination dots.

= Promotional slider features =

* Any number of slides, each with its own background image.
* Several text layers per slide. The first layer is the slide heading and the rest are subtitles.
* Over 90 Animate.css animations per text layer, with your own duration and delay.
* Slider height for five screen sizes: small phones, large phones, tablets, desktops and large desktops.
* Plays automatically (one slide every 7 seconds), loops, and moves the background with a parallax effect. Firefox uses a fade effect instead.
* Optional arrows and pagination dots.

= General features =

* Choose the image size (any size registered on your site) for the slider images.
* A copyable shortcode in the slider editor and in the sliders list.
* Works in the block editor (Shortcode block), the Classic Editor, widgets and page builders that accept shortcodes.
* Elementor support: sliders placed with Elementor's Shortcode widget also work in the Elementor editor preview.
* Theme developers can override the slide templates from their theme.
* Translation ready (text domain `wc-basic-slider`).

= Video overview =

[youtube https://www.youtube.com/watch?v=H43D4AdS4o4]

== Installation ==

= Install from your WordPress dashboard =

1. Go to **Plugins > Add New** and search for "Category Slider for WooCommerce".
2. Click **Install Now**, then **Activate**.
3. Make sure **WooCommerce** is installed and active. If it is not, the plugin shows a notice with a button to install or activate it.

= Install manually =

1. Download the plugin ZIP file from WordPress.org.
2. Upload the `wc-basic-slider` folder to the `/wp-content/plugins/` directory, or upload the ZIP under **Plugins > Add New > Upload Plugin**.
3. Activate the plugin from the **Plugins** menu in WordPress.

= Create your first slider =

1. In the WordPress admin, open **Wc Slider > Add New**.
2. Give the slider a title. Under **Slider type**, choose **Category slider** or **Promotional slider**.
3. Under **Slider Items**, add categories (category slider) or slides with images and text (promotional slider).
4. Adjust the options under **Additional** and **Responsive**, then click **Publish**.
5. Copy the shortcode shown below the title and paste it into a page, a post or a Shortcode block.

== Frequently Asked Questions ==

= What is Category Slider for WooCommerce? =

It is a free WordPress plugin that adds a responsive WooCommerce product category carousel and a promotional image slider to your store. You build sliders in the WordPress admin and display them with a shortcode.

= Does it require WooCommerce? =

Yes. The plugin is built for WooCommerce, and the category slider gets its categories, images and links from WooCommerce product categories. If WooCommerce is missing or inactive, the plugin shows an admin notice with a button to install or activate it.

= How do I create a slider in WordPress with this plugin? =

Go to **Wc Slider > Add New**, choose a slider type, add your categories or slides, and publish. Then copy the shortcode shown in the editor (for example `[woocategory_slider slider_id="123"]`) into any page or post.

= What shortcodes does the plugin use? =

* Category slider: `[woocategory_slider slider_id="123"]`
* Promotional slider: `[bs_slider slider_id="123"]`

Replace `123` with your slider's ID. The editor and the **All Sliders** list show the correct shortcode for each slider, with a copy button.

= Is the slider responsive and mobile friendly? =

Yes. Category sliders change the number of visible items at 768px, 450px and 320px screen widths, and you can set these numbers yourself. Promotional sliders let you set a height for five screen widths. Both slider types support touch swiping.

= Does it work with Elementor? =

Yes, through Elementor's **Shortcode** widget. Paste the slider's shortcode into the widget. The slider also starts in the Elementor editor preview. There is no dedicated Elementor widget.

= Does it work with the block editor (Gutenberg)? =

Yes. Add a **Shortcode** block and paste the slider's shortcode into it.

= Can I show several sliders on one page? =

Yes. Each slider has its own arrows, dots and items-per-view settings, so sliders on the same page do not control each other.

= Can I use my own images for categories? =

Yes. By default each slide uses the category's WooCommerce thumbnail. Upload a **Category image** for a category to replace it in the slider.

= Why is a category missing from the list? =

The editor only lists product categories that contain at least one product. Add a product to the category and it will appear.

= Can I change the autoplay speed or turn autoplay off? =

Not from the settings. The promotional slider moves to the next slide every 7 seconds and stops autoplay when a visitor interacts with it. Category sliders do not autoplay.

= Can I change how the slider looks? =

Yes. The settings cover layout, content position, items per view, height, image size, arrows, dots, the title and the button. For further styling, add custom CSS in your theme. Developers can copy `category_slider_1.php` or `simple_slider_1.php` from the plugin's `templates` folder into `your-theme/wc-basic-slider/` to override the slide markup.

= Is the plugin translation ready? =

Yes. It uses the text domain `wc-basic-slider` and ships a `.pot` file in the `languages` folder.

= Will my sliders keep working after updating to 3.0.0? =

Yes. Version 3.0.0 replaces the old settings framework (Carbon Fields) with the plugin's own editor, and it reads and saves slider data in the same format, so existing sliders keep their settings.

= Where can I get support? =

Ask in the plugin's [support forum on WordPress.org](https://wordpress.org/support/plugin/wc-basic-slider/).

== Screenshots ==

1. Settings page
2. Settings page
3. Category slider

== Changelog ==

= 3.0.0 =
* Update: Update Packages
* Update: Carbon Fields removed; slider settings are read and saved by the plugin itself, existing slider data stays compatible
* Update: Swiper upgraded from 6.8.4 to 12.2.0
* Update: New slider settings editor
* New: Shortcode field with a copy button in the slider editor and the sliders list
* New: Category sliders can set items per view for tablets, large phones and small phones
* Security: Hardened the WooCommerce dependency activation
* Fixed: Several double-row and related-product sliders on one page are sized independently
* Fixed: Arrows and dots of several sliders on one page no longer control each other
* Update: Minimum PHP version is 7.4

= 2.2.0 =
* Fixed: Error Fix

= 1.0.0 =
* First active version, first launch

== Upgrade Notice ==

= 3.0.0 =
New slider editor, Swiper 12 and per-device items per view. Existing sliders keep their settings. Requires PHP 7.4 or higher.
