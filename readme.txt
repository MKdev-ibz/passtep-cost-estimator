=== Passtep – Cost Estimator ===
Contributors: desarrollowebdigital
Tags: calculator, cost estimator, quote, price calculator, form
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight, privacy-friendly price calculator: visitors answer a few steps and see an instant estimate, with nothing sent to any server.

== Description ==

Passtep adds a step-by-step cost calculator to your site. You define the steps, the fields and the price of each option; your visitors pick what they need, step by step, and see the estimated total at the end. It is built for service businesses, shops and freelancers who want to show a ballpark price without making people fill in a contact form first.

**What makes it different**

* **Nothing leaves the browser.** The total is calculated with JavaScript on the visitor's device. No form submissions, no database entries, no cookies, no external services and no API keys, so there is no personal data to manage.
* **Light on every page.** Its CSS and JavaScript load only on pages that show the calculator. No jQuery on the front end.
* **Accessible by design.** The dropdowns are a custom component with full ARIA support and keyboard navigation, and they look the same in every browser. The plugin checks whether your field background is light or dark and sets the browser color scheme to match, so native controls stay readable.
* **Styled without CSS.** Fonts, sizes, colors, buttons, borders, radius, padding, width and shadow from the settings screen, with a live preview and six ready-made presets.
* **No account, no upsell.** Everything described here is included. There is no premium version.

**Features**

* Visual editor for steps, fields and options. No code required.
* Field types: dropdown, checkbox and number (quantity × price).
* Prices with decimals: cents are shown when there are any.
* Optional breakdown with the price of each selected option above the total.
* Optional button next to the total, with your own text and link: your contact page, an email address or a phone number.
* Six style presets: default, modern, minimal, corporate, vibrant and dark.
* Native WordPress color picker with live preview.
* Currency setting: euro, US dollar, pound sterling, Mexican, Argentine, Colombian and Chilean peso, Swiss franc. Prices are formatted in the language of the site. Developers can add currencies with the `passtep_currency_options` filter.
* Translation ready, including the JavaScript texts. Spanish translation included.
* Deleting the plugin removes its settings.

Insert `[passtep-cost-estimator]` in any page, post or widget area. It works in the block editor (Shortcode block), the classic editor and page builders that support shortcodes.

**Good to know**

* There is one calculator per site, which you can insert on as many pages as you like.
* Because the calculation runs in the browser, the price list is included in the page. If prices must stay hidden until someone submits a form, this plugin is not the right fit.

== Installation ==

1. Upload the `passtep-cost-estimator` folder to `/wp-content/plugins/` or install the plugin from the WordPress plugin directory.
2. Activate the plugin through the Plugins menu in WordPress.
3. Go to Passtep in the admin sidebar to configure steps, fields and styles.
4. Add `[passtep-cost-estimator]` to any page or post to display the calculator.

== Frequently Asked Questions ==

= Does the plugin send data to any external server? =

No. The calculation runs entirely in the browser using JavaScript. No data leaves the visitor's device. No API keys, no third-party services.

= Can I use it with page builders like Elementor or Gutenberg? =

Yes. The `[passtep-cost-estimator]` shortcode works in the classic editor, the Gutenberg shortcode block, and page builders that support shortcodes.

= Are the prices visible in the page source? =

Yes. Because the calculation happens client-side, the full price configuration is embedded in a `data-config` attribute on the calculator. If you need to hide prices until form submission, this plugin is not the right fit.

= Can I have several different calculators? =

Not at the moment. There is one calculator per site, and you can insert it on as many pages as you like.

= Does the final button send the visitor's selections? =

No. It is a plain link to the address you choose. The selections and the total stay in the visitor's browser.

= Which browsers are supported? =

All evergreen browsers (Chrome, Edge, Firefox, Safari). The plugin uses the CSS `color-mix()` function for dropdown hover states, with a graceful fallback for older browsers.

= Can I customize the currency? =

Yes. Choose the currency in the Content tab of the editor; the euro is the default. Prices are formatted in the language of the site. Developers can add or remove currencies with the `passtep_currency_options` filter (ISO 4217 code => name).

== Screenshots ==

1. The calculator on the front end, with the accessible dropdown open.
2. Last step: checkboxes, a quantity field and the estimated total.
3. Visual editor for steps, fields and prices.
4. Style controls with live preview.
5. Six built-in presets. Here, the dark preset applied in the preview.

== Changelog ==

= 1.4.0 - 2026-12-26 =
* New: optional breakdown with the price of each selected option above the total. Existing calculators do not change: turn it on in the Content tab.
* New: optional button next to the total, with your own text and link (page, email or phone).
* Fixed: totals with cents were rounded to whole units. Now 12.50 is shown as 12.50.
* Fixed: the total was not shown when a field key started with a number.
* Accessibility: screen readers announce the total when it appears or changes.
* Spanish translation revised.

= 1.3.0 - 2026-12-15 =
* The plugin is now called Passtep – Cost Estimator.
* The shortcode is `[passtep-cost-estimator]`, and functions, filters, CSS classes and settings use the `passtep` prefix.

= 1.2.2 - 2026-12-12 =
* All interface texts are now written in English and can be translated. A Spanish translation is included.
* The example calculator shown before you configure your own can be translated too.
* Translations are loaded by WordPress automatically from translate.wordpress.org.
* Tested with WordPress 7.2.

= 1.2.1 - 2026-12-07 =
* Fixed: in the style preview, large titles that wrap onto two lines no longer overlap.
* The style preview shows the real title and description of the calculator instead of placeholder text.
* Readme: currency information updated.

= 1.2.0 - 2026-12-07 =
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
