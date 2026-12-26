=== JusteAvis Testimonials ===
Contributors: justeavis
Tags: reviews, testimonials, customer reviews, review widget, review button
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show customer reviews on your site and add a button that asks for new ones. Requires a JusteAvis account (paid service).

== Description ==

Show the reviews your customers left on your JusteAvis page, and give visitors a button to write one. Add both with blocks or shortcodes, and match the colors to your theme in the block sidebar.

**This plugin needs a JusteAvis account.** [JusteAvis](https://justeavis.com/) is a paid, hosted service where companies collect, moderate and publish customer reviews. See the [current price](https://justeavis.com/en/pricing). The plugin itself is free and has no locked features.

The plugin connects a WordPress site to a JusteAvis workspace. Site editors paste an embed code from the JusteAvis widget editor once on Settings > JusteAvis. The plugin stores only the parsed workspace host and widget ID and builds the widget feed and review form links from them.

Two server-rendered blocks and two shortcodes are included:

* JusteAvis testimonials block (`juste-avis/reviews`) and `[juste_avis_reviews]` shortcode render the display widget.
* JusteAvis review button block (`juste-avis/review-button`) and `[juste_avis_review_button]` shortcode render the review launcher button.

Every widget setting is available in the block sidebar and as a shortcode attribute. Settings left unset use the saved JusteAvis widget settings (or the default for the review button). A block can override the saved connection with its own pasted embed code.

The source code is on [GitHub](https://github.com/Geeses-Arcanum/JusteAvis-Wordpress).

== Installation ==

1. Upload the `juste-avis` folder to `/wp-content/plugins/` or upload the plugin zip through Plugins > Add New.
2. Activate the JusteAvis Testimonials plugin.
3. Go to Settings > JusteAvis and paste the embed code copied from the JusteAvis widget editor. Either the testimonials widget snippet or the review button snippet is accepted.
4. Add the JusteAvis testimonials or JusteAvis review button block in the block editor, or use `[juste_avis_reviews]` and `[juste_avis_review_button]` in the classic editor or a page builder.

The shortcodes accept the same attributes as the blocks, for example:

`[juste_avis_reviews layout="badge" count="6" light-theme="frost"]`

`[juste_avis_review_button label="Leave a review" theme-mode="auto"]`

== Frequently Asked Questions ==

= Do I need a JusteAvis account? =

Yes. The reviews are collected, moderated and stored in your JusteAvis workspace, and the plugin displays them. Without a workspace there is nothing to show.

= Are all reviews shown? =

The widget shows reviews your company has accepted. JusteAvis requires a reason for every rejected review.

= Can it show Google or Trustpilot reviews? =

No. It shows reviews collected with JusteAvis.

= Why does the widget say "Powered by JusteAvis"? =

The widget is drawn by the JusteAvis service, which adds a small credit to it. The plugin adds no links or credits of its own.

= Which attribute values are supported? =

The display widget supports `count` (1 to 12), `sort` (`latest`, `highest_justeavis`), `layout` (`list`, `badge`, `strip`), `lang` (an official EU language code), `auto-detect`, `light-theme` (`classic`, `frost`), `dark-theme` (`dusk`, `midnight`), `theme-mode` (`light`, `dark`, `auto`, `manual`), `appearance` (`light`, `dark`), `light-color-preset` and `dark-color-preset` (`default`, `high_contrast`), and the light and dark color token attributes with `#RRGGBB` values.

The review button supports `label`, `lang`, `light-theme`, `dark-theme`, `theme-mode`, `appearance`, `light-color-preset`, `dark-color-preset`, and the color token attributes.

Write `auto-detect` with a value, as in `auto-detect="true"`. Invalid attribute values are dropped on render.

= Does the plugin make requests from my WordPress server to JusteAvis? =

No. The plugin makes no server-side HTTP requests to JusteAvis and stores no credentials or visitor data. Widget scripts and public widget data are loaded by the visitor's browser as described in the External services section.

== External services ==

This plugin embeds the JusteAvis testimonial widget and review button. The visitor's browser loads scripts and public data from JusteAvis and the connected workspace domain. The WordPress server does not contact these services.

= JusteAvis widget scripts and catalogs =

* Service: JusteAvis (https://justeavis.com/)
* Scripts loaded: https://justeavis.com/widget/juste-avis-testimonials.js and https://justeavis.com/widget/juste-avis-review-button.js (or the test origin set through the `JUSTE_AVIS_SCRIPT_ORIGIN` constant in `wp-config.php`).
* Data requested: The display widget fetches the workspace's public testimonial feed JSON from `https://{workspace-domain}/api/v1/widgets/{widget-id}/testimonials`, plus the widget chrome and trust catalogs from `https://justeavis.com/widget/chrome/`. The review button fetches one chrome label catalog from the same origin unless a custom label is set. A configured test origin serves the catalogs as well.
* Data sent: Standard browser request information such as IP address, user agent, page address, and requested language code. No JusteAvis account, cookie, or visitor tracking data is sent by this plugin.
* When: On pages that contain a JusteAvis block or shortcode, and in the block editor when previewing one of the blocks.

= Review form landing =

The review button links to the connected workspace's `https://{workspace-domain}/w/{widget-id}` page in a new tab. That page belongs to the connected JusteAvis workspace.

= Terms and privacy =

* Terms of service: https://justeavis.com/en/terms
* Privacy policy: https://justeavis.com/en/privacy

== Screenshots ==

1. Customer reviews on a page, shown with sample data.
2. The testimonials block in the editor, with its settings in the sidebar.
3. Settings > JusteAvis, where you paste the embed code once.

== Changelog ==

= 0.1.0 =
* Initial release: testimonials and review button blocks, shortcodes, and a Settings > JusteAvis connection page.
