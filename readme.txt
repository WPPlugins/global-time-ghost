=== Global Time Ghost – Local Time Converter ===
Contributors: aacers
Donate link: https://pluginjoy.com/plugins/global-time-ghost/
Tags: timezone, local time, time converter, event time, utc
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 2.6.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show every visitor your event, webinar, sale, and deadline times in their own local timezone automatically. Gutenberg block + shortcode. ~2 KB.

== Description ==

**Global Time Ghost** is the lightest, fastest local-time converter for WordPress. Drop one shortcode or Gutenberg block and every visitor instantly sees your UTC date and time in **their own local timezone** — including automatic daylight-saving handling.

`[gtg_time date="2026-12-25 15:00:00"]` → December 25, 2026 at 4:00 PM CET (automatically localized per visitor)
`[gtg_time date="2026-08-20 14:00:00" format="g:i A (T)"]` → 4:00 PM CEST

= Perfect for =

* Webinars, live streams, and product launches
* Flash sales and limited-time promotions
* Online courses and coaching cohorts
* International events and conferences
* Global WooCommerce stores

= Free features =

* **`[gtg_time]` and `[local_time]` shortcodes** with custom PHP date format and `badge` or `plain` display styles
* **Gutenberg "Local Time" block** (API v3) with live local-time preview in the editor
* **Zero-jQuery ~2 KB frontend script** — only loads on pages that actually render a local time
* **Instant client-side localization** via `Intl.DateTimeFormat` + first-party `SameSite=Lax` cookie so full-page caches and CDNs (WP Rocket, LiteSpeed, Cloudflare, Kinsta, SiteGround) work seamlessly on the very first visit
* **Semantic `<time datetime="...">` HTML output** for accessibility and SEO
* **Real conversion and unique-timezone counters** on the admin dashboard
* **Zero configuration** — works out of the box

= Global Time Ghost Pro =

[Global Time Ghost Pro](https://pluginjoy.com/plugins/global-time-ghost/) adds AI-powered scheduling and deep integrations:

* **AI Optimal Posting Times** — per-timezone publish recommendations
* **AI Smart Scheduling** — auto-schedule content and launches for each region
* **WooCommerce, The Events Calendar & LearnDash** — automatic local-time conversion on product sales, events, deadlines, and courses
* **Custom badge themes & visitor timezone selector widget**
* **Shared PluginJoy AI credit pool** — credits work across [Clarity SEO](https://wordpress.org/plugins/clarity-seo/), [SiteFix](https://wordpress.org/plugins/a11y-enhancer/), [MediaSpark](https://wordpress.org/plugins/mediaspark/), [SafeSnap](https://wordpress.org/plugins/safesnap/), and [HealthSpark](https://wordpress.org/plugins/healthspark/)
* **Priority support & 30-day money-back guarantee**

[View Pro Features & Pricing →](https://pluginjoy.com/plugins/global-time-ghost/)

== Installation ==

1. Upload the `global-time-ghost` folder to `/wp-content/plugins/` or install from **Plugins → Add New**.
2. Activate the plugin.
3. Add `[gtg_time date="2026-12-25 15:00:00"]` to any post or page, or insert the **Local Time** Gutenberg block.

== Frequently Asked Questions ==

= Does this work with full-page caching and CDNs? =

Yes. Times are rendered cleanly on the server in UTC inside a `<time data-utc="...">` element, and our tiny ~2 KB vanilla JavaScript immediately formats each element in the visitor's browser timezone on first load. Works seamlessly with Cloudflare, WP Rocket, LiteSpeed Cache, SiteGround, and Kinsta.

= Does it handle daylight saving time (DST)? =

Yes. Both the browser's `Intl.DateTimeFormat` API and PHP's `DateTimeZone` use official IANA timezone identifiers (e.g. `Europe/Amsterdam`, `America/New_York`), handling DST transitions automatically.

= Does it load jQuery or slow down pages without shortcodes? =

No. Version 2.6.0 uses zero jQuery, and both the script and tiny badge CSS load exclusively on pages where a shortcode or Local Time block is rendered.

= How do I display plain text instead of a purple badge? =

Pass `style="plain"` to the shortcode: `[gtg_time date="2026-08-20 14:00:00" style="plain"]`, or select **Plain Text** in the Local Time block settings.

= What data is stored? =

Only a first-party cookie (`gtg_user_tz`, `SameSite=Lax`) storing the visitor's IANA timezone name, plus anonymous aggregate counters in WordPress options. Zero personal data is collected or sent externally.

== Screenshots ==

1. Purple local-time badge automatically localized in the visitor's timezone.
2. Admin dashboard with conversion counts, unique timezones, and shortcode copy helper.
3. Gutenberg "Local Time" block with live preview and style selector.

== Changelog ==

= 2.6.2 =
* **Compatibility:** Tested and verified compatible with WordPress 7.2.

= 2.6.1 =
* **New:** Complete native translations for 23 languages (24 incl. English: NL, DE, FR, ES, IT, PT-BR, JA, PL, KO, ZH-CN, ZH-TW, TR, SV, DA, NB, FI, CS, ID, VI, RU, RO, UK, AR) with fast WordPress 6.5+ `.l10n.php` files and updated `.pot` catalog.
* **Improved:** Full WordPress 7.2 i18n compatibility (`Domain Path: /languages` and `init` textdomain loading).

= 2.6.0 =
* **Fixed:** Restored missing `assets/timezone.js`, Gutenberg `block/` files, and translation files in `languages/`.
* **New:** Rewrote frontend script in ~2 KB vanilla JavaScript (removed jQuery dependency) with instant client-side `Intl.DateTimeFormat` localization on first visit — 100% compatible with full-page caching and CDNs.
* **New:** Upgraded Gutenberg "Local Time" block (`apiVersion: 3`) with live editor preview, style selector (`badge` / `plain`), proper `index.asset.php` dependencies, and PHP `render_callback`.
* **New:** Semantic `<time datetime="...">` HTML output and conditional CSS loading (zero CSS/JS on pages without times).
* **Security:** Strict IANA timezone allowlist validation against `timezone_identifiers_list()` on both AJAX and cookie reads; added `SameSite=Lax` + `Secure` cookie flags.
* **Security:** Moved `ABSPATH` guard above all `require_once` statements and added missing `current_user_can( 'manage_options' )` checks to review dismissal endpoints.
* **Improved:** Automatically hides all Free upgrade links and cards when Global Time Ghost Pro is active; added `gtg_after_dashboard` and `gtg_shortcode_output` hooks.
* **Improved:** Removed post-editor review injection for full WordPress.org Guideline #11 compliance; added `uninstall.php`.
* **Improved:** Full WordPress 7.2 and PHP 8.4 compatibility.

= 2.5.2 =
* Readme metadata cleanup — fix contributors order; optimized search tags.

= 2.5.1 =
* Hotfix: align readme Stable tag with main PHP Version header.

= 2.4.0 =
* Added real conversion + unique-timezone tracking on admin dashboard.

== Upgrade Notice ==

= 2.6.0 =
Major reliability, security, and performance upgrade: restores and modernizes the Gutenberg block and zero-jQuery ~2 KB instant timezone script, hardens timezone validation, and adds full WordPress 7.2 compatibility.
