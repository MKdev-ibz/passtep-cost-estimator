=== Step Cost Estimator ===
Contributors: desarrollowebdigital
Tags: calculator, cost estimator, quote, price calculator, form
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Multi-step cost calculator. Configure steps, fields and prices, style every element, and embed with a shortcode.

== Description ==

Step Cost Estimator lets you build interactive cost calculators for services or products. Define a sequence of steps, add fields to each step, assign prices per option and your visitors get an instant estimate.

**Features**

* Visual editor for steps, fields and options. No code required.
* Field types: dropdown, checkbox, number.
* Full style controls: fonts, sizes, weights, alignment, six color tokens, button hover, container radius, padding, max width, shadow, border, form field colors.
* Native WordPress color picker (Iris) with live preview.
* Six built-in style presets: default, modern, minimal, corporate, vibrant, dark.
* Custom accessible dropdown replacement for consistent styling across browsers, with full ARIA and keyboard support.
* Automatic color-scheme detection based on field background luminance.
* Client-side calculation. No data leaves the visitor's browser, no server calls, no external services.
* Currency setting (euro, US dollar, pound sterling, Mexican, Argentine, Colombian and Chilean peso, Swiss franc). Prices are formatted with Intl.NumberFormat in the site language.

Insert `[step-cost-estimator]` in any page, post or widget area.

== Installation ==

1. Upload the `step-cost-estimator` folder to `/wp-content/plugins/` or install the plugin from the WordPress plugin directory.
2. Activate the plugin through the Plugins menu in WordPress.
3. Go to Step Cost Estimator in the admin sidebar to configure steps, fields and styles.
4. Add `[step-cost-estimator]` to any page or post to display the calculator.

== Frequently Asked Questions ==

= Does the plugin send data to any external server? =

No. The calculation runs entirely in the browser using JavaScript. No data leaves the visitor's device. No API keys, no third-party services.

= Can I use it with page builders like Elementor or Gutenberg? =

Yes. The `[step-cost-estimator]` shortcode works in the classic editor, the Gutenberg shortcode block, and page builders that support shortcodes.

= Are the prices visible in the page source? =

Yes. Because the calculation happens client-side, the full price configuration is embedded in a `data-config` attribute on the calculator. If you need to hide prices until form submission, this plugin is not the right fit.

= Which browsers are supported? =

All evergreen browsers (Chrome, Edge, Firefox, Safari). The plugin uses the CSS `color-mix()` function for dropdown hover states, with a graceful fallback for older browsers.

= Can I customize the currency? =

Yes. Choose the currency in the Content tab of the editor; the euro is the default. Prices are formatted in the language of the site. Developers can add or remove currencies with the `stce_currency_options` filter (ISO 4217 code => name).

== Screenshots ==

1. Multi-step cost calculator on the front end.
2. Visual editor for steps and fields.
3. Complete style controls with live preview.
4. Six built-in style presets.

== Changelog ==

= 1.2.1 =
* Fixed: in the style preview, large titles that wrap onto two lines no longer overlap.
* The style preview shows the real title and description of the calculator instead of placeholder text.
* Readme: currency information updated.

= 1.2.0 =
* Performance: the calculator CSS and JS load only on pages that use the shortcode.
* Added a currency setting; prices use the site language format instead of a fixed es-ES / EUR.
* All front-end and admin JavaScript strings are now translatable.
* Security: font families are limited to the list offered in the editor.
* Added uninstall.php to remove the plugin settings when it is deleted.

= 1.1.0 =
* Renamed the plugin.
* Added the native WordPress color picker (Iris) with live preview across all color inputs.
* Added twelve new style tokens: title font weight and alignment, button text and hover colors, button radius, container radius, padding, max width, shadow, border color, width and style, field text color and border radius.
* Added six style presets: default, modern, minimal, corporate, vibrant and dark. Each preset configures every style token in a single click.
* Replaced the native `<select>` element with an accessible custom dropdown. Fixes visibility issues on Chrome and Edge on Windows where native `<option>` elements ignored custom colors. Full ARIA and keyboard navigation preserved.
* Automatic color-scheme detection based on the field background luminance.
* Improved contrast on dropdown hover and selected states using `color-mix()` with a graceful fallback.
* Auto-adjustment of the container border width when picking a border color on width 0.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.1.0 =
Complete style controls, native color picker with live preview, accessible custom dropdown and six style presets.
