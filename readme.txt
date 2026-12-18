=== Global Time Ghost – Local Timezone Converter for Events & UTC ===
Contributors: aacers
Donate link: https://pluginjoy.com/plugins/global-time-ghost/
Tags: timezone, timezone-converter, local-time, utc, event-time
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 2.6.3
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatic UTC to local time zone converter for webinars, events, and sales. Handles daylight saving time via Gutenberg block or shortcode (~2 KB).

== Description ==

**Global Time Ghost** is an automatic **local timezone converter** for WordPress. Insert the **Local Time** Gutenberg block or drop a `[gtg_time]` / `[local_time]` shortcode with any UTC date and time, and every visitor instantly sees your webinars, live events, flash sales, and deadlines in **their own local time zone** — with automatic Daylight Saving Time (DST) transitions.

Built with a zero-jQuery ~2 KB vanilla JavaScript engine (`Intl.DateTimeFormat`) that works on the very first visit behind full-page caching and CDNs, and loads **only** on pages that actually display an event time.

`[gtg_time date="2026-12-25 15:00:00"]` → December 25, 2026 at 4:00 PM CET (automatically localized per visitor)
`[gtg_time date="2026-08-20 14:00:00" format="g:i A (T)"]` → 4:00 PM CEST
`[gtg_time date="2026-08-20 14:00:00" style="plain"]` → August 20, 2026 at 4:00 PM CEST (inline plain text)

= Perfect for =

* Webinars, live streams, and product launches
* Flash sales, limited-time promotions, and store deadlines
* Online courses, live workshops, and coaching cohorts
* International conferences, podcasts, and community events
* Global WooCommerce stores and SaaS release schedules

= What is included in Global Time Ghost Free =

* **Gutenberg "Local Time" Block (`apiVersion: 3`)** — search for **Local Time** in the block inserter for live local-time preview, custom PHP date format, and Purple Badge or Plain Text display styles.
* **`[gtg_time]` and `[local_time]` Shortcodes** — place automatic UTC-to-local time conversion inside posts, pages, widgets, templates, or page builders, with custom `format`, `style="badge|plain"`, and `class` attributes.
* **Automatic Daylight Saving Time (DST)** — relies on official IANA timezone identifiers (e.g., `Europe/Amsterdam`, `America/New_York`) via browser `Intl.DateTimeFormat` and PHP `DateTimeZone`.
* **Full-Page Cache & CDN Safe on First Visit** — renders clean UTC inside a semantic `<time datetime="..." data-utc="...">` element on the server and formats immediately in the browser on page load (compatible with Cloudflare, WP Rocket, LiteSpeed Cache, Kinsta, and SiteGround).
* **Zero-jQuery ~2 KB Conditional Frontend Assets** — script and tiny badge CSS are enqueued strictly on pages where a shortcode or Local Time block is present; zero overhead on all other pages.
* **Privacy-Focused Architecture** — stores only a functional first-party cookie (`gtg_user_tz`, `SameSite=Lax`, strict IANA allowlist validated) plus anonymous aggregate conversion and unique-timezone counters in wp-admin; sends zero data to external servers.
* **Admin Dashboard & Shortcode Copy Helper** — track Active Conversions, Unique Timezones, and Days Active with one-click copy examples.
* **Multilingual Ready** — ships with 24 languages (English plus 23 compiled `.l10n.php` and `.mo` translations).

= Global Time Ghost Pro =

[Global Time Ghost Pro](https://pluginjoy.com/plugins/global-time-ghost/) adds AI-powered scheduling and deep plugin integrations:

* **AI Optimal Posting Times** — per-timezone publish recommendations based on your audience mix.
* **AI Smart Scheduling** — auto-schedule content and launches for each global region.
* **WooCommerce, The Events Calendar & LearnDash** — automatic local-time conversion on product sales, events, deadlines, and courses.
* **Custom Badge Themes & Visitor Timezone Switcher Widget** — match your brand styling and let visitors switch timezones on demand.
* **Shared PluginJoy AI Credit Pool** — credits work across [Clarity SEO](https://wordpress.org/plugins/clarity-seo/), [SiteFix](https://wordpress.org/plugins/a11y-enhancer/), [MediaSpark](https://wordpress.org/plugins/mediaspark/), and [HealthSpark](https://wordpress.org/plugins/healthspark/).
* **Priority Support & 30-Day Money-Back Guarantee.**

[View Pro Features & Pricing →](https://pluginjoy.com/plugins/global-time-ghost/)

== Installation ==

1. Go to **Plugins → Add New**, search for **Global Time Ghost**, click **Install Now**, and **Activate**.
2. Add `[gtg_time date="2026-12-25 15:00:00"]` (in UTC) to any post or page, or insert the **Local Time** block in the WordPress Block Editor.
3. Open **Global Time Ghost** in wp-admin to copy ready-made shortcode examples and view anonymous conversion and unique-timezone counters.

== Frequently Asked Questions ==

= How do I convert a UTC event or webinar time to every visitor's local time zone? =

Enter your event date and time in UTC using either the **Local Time** Gutenberg block or the shortcode `[gtg_time date="2026-12-25 15:00:00"]` (alias `[local_time]`). Global Time Ghost automatically detects each visitor's IANA time zone in the browser and converts the UTC timestamp into their local date and time on load.

= Does this timezone converter work with full-page caching and CDNs? =

Yes. Every timestamp is rendered cleanly on the server in UTC inside a semantic `<time datetime="..." data-utc="...">` element, and the ~2 KB vanilla JavaScript script immediately converts it to the visitor's local time zone on the very first visit — even when the HTML page is served from Cloudflare, WP Rocket, LiteSpeed Cache, SiteGround, or Kinsta full-page caches.

= Does it handle Daylight Saving Time (DST) transitions automatically? =

Yes. Both the browser's native `Intl.DateTimeFormat` API and PHP's `DateTimeZone` use official IANA timezone names (such as `America/New_York`, `Europe/London`, or `Australia/Sydney`) rather than static UTC offsets, so summer/winter Daylight Saving Time shifts are calculated accurately for any future or past date.

= Can I customize the date format or display plain text instead of a badge? =

Yes. Pass `style="plain"` to render inline plain text without the purple badge (`[gtg_time date="2026-08-20 14:00:00" style="plain"]`), and pass any standard PHP date format via `format` (for example `format="g:i A (T)"` for time-only output). You can also add custom CSS classes with `class="my-time"` or choose **Plain Text** and enter a custom format directly in the **Local Time** Gutenberg block.

= Does it load jQuery or slow down pages that don't have event times? =

No. Global Time Ghost uses zero jQuery — its frontend script is ~2 KB of dependency-free vanilla JavaScript — and both the script and the small inline badge CSS are conditionally loaded only on pages where a `[gtg_time]`/`[local_time]` shortcode or **Local Time** block is actually rendered.

= Is this plugin GDPR-friendly? What visitor data is stored? =

Global Time Ghost is designed with privacy in mind and collects zero personal data, IP addresses, or tracking identifiers, and makes zero external API requests. It sets only a single functional first-party cookie (`gtg_user_tz`, `SameSite=Lax`, strictly validated against PHP's IANA timezone allowlist) to remember the browser's timezone name, plus anonymous aggregate conversion and unique-timezone counters in your local WordPress options table.

== Screenshots ==

1. Frontend local timezone badge and plain inline text automatically converted from UTC to each visitor's local time zone.
2. Admin dashboard with active conversions, unique timezones, days active counters, and one-click shortcode copy helper.
3. Gutenberg "Local Time" block in the WordPress Block Editor with live local-time preview, date format field, and style selector.

== Changelog ==

= 2.6.3 =
* **Improved:** Aligned plugin header title with directory listing, expanded FAQ and documentation, and replaced outdated screenshots with accurate Free v2.6.3 screenshots.
* **Improved:** Added zero-nag Support Forum and Rate links in Plugins list row meta and the Global Time Ghost admin footer, and removed pre-selected rating query parameters from review links.
* **Improved:** Reduced plugin package size by removing raw `.po` source files from `languages/` while keeping compiled `.l10n.php`, `.mo`, and `.pot` translation files intact.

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

= 2.6.3 =
Slimmer package size, refreshed documentation, Support & Review links, and updated Free v2.6.3 screenshots.

= 2.6.0 =
Major reliability, security, and performance upgrade: restores and modernizes the Gutenberg block and zero-jQuery ~2 KB instant timezone script, hardens timezone validation, and adds full WordPress 7.2 compatibility.
