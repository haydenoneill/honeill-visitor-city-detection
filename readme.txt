=== Honeill Visitor City Detection ===
Contributors: honeill
Tags: geolocation, city, geotargeting, nearest location, maxmind
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An add-on for Honeill Visitor Country Detection: city, region and postcode, plus Show for location and Nearest location blocks that work with caching.

== Description ==

An add-on for [Honeill Visitor Country Detection](https://wordpress.org/plugins/honeill-visitor-country-detection/). When it's active, Visitor Country Detection downloads MaxMind's free GeoLite2 **City** database instead of the Country one, using the same licence key, and this plugin adds:

* **Show for location block** (and `[honeill_location]` shortcode): show or hide content for visitors in chosen countries, regions or cities. For example, a Scottish offer only for Scotland, or a UK delivery message hidden from everyone else. Countries use two-letter codes (GB or UK for the United Kingdom).
* **Nearest location block:** add your branches, stores or offices on the **Locations** tab (Settings → Honeill Visitor Country Detection), and visitors see the list with the closest first.
* **Works with page caching.** Pages are the same for everyone; the visitor's browser asks for their own location once per visit, so a cache never shows one visitor's city to another.
* **Honest about accuracy.** IP location is accurate to an area, from a few kilometres to hundreds, never a street. Coordinates always come with their accuracy radius, and the Nearest location block says "near you" rather than "nearest" when it can't really tell.
* **Analytics (optional, off by default):** when a labelled Show for location block is shown, a `vcd_location_variant_shown` event goes to your tag manager's data layer with the label only, never the location. With a consent plugin that supports the WP Consent API, it's only sent with consent to statistics.
* **One settings screen.** Everything lives on a City tab under Settings → Honeill Visitor Country Detection, and its log sits on the same Diagnostics tab.
* **A log** of lookup problems, with adjustable detail, a Site Health check, and its own section on the Help tab.

Without JavaScript, "show" content stays hidden and "hide" content stays visible, so put your default content in a "hide" block.

Deactivating the plugin switches Visitor Country Detection back to the smaller Country database straight away.

**An example**

A bakery chain with four shops adds each one on the Locations tab and puts a Nearest location block on its home page: a visitor in Durham sees the Durham shop first. A "Free delivery in Tyne and Wear" banner sits inside a Show for location block, so only people there see it.

**Disclaimer:** This plugin is free software, provided as is and with no warranty, as its GPL licence says. Locations come from IP address databases and are approximate, so don't rely on them alone for legal or compliance decisions. Try it on a staging site first and keep current backups. To the extent the law allows, the author accepts no liability for any loss or damage from using it.

== How to use it ==

1. Set up Honeill Visitor Country Detection first: it needs your free MaxMind account ID and licence key.
2. Activate this plugin. The City database downloads by itself; the **City** tab under **Settings → Honeill Visitor Country Detection** says when it's ready and shows what it detects for you.
3. To show content only to some places, add a **Show for location** block to a page, choose the countries, regions or cities, and put the content inside it.
4. To list your branches nearest first, add them on the **Locations** tab, then add a **Nearest location** block to a page.

Every setting is explained on the **Help** tab of the same screen, along with fixes for the common problems.

== For developers ==

There are filters for the city, region, region code, postcode, time zone and approximate coordinates, a REST route that is never cached, a `[honeill_location]` shortcode and `wp honeill-city` commands for WP-CLI. Examples are on the Help tab, and the full reference is in the [developer documentation on GitHub](https://github.com/haydenoneill/honeill-visitor-city-detection#readme).

== External services ==

This plugin doesn't connect to MaxMind itself: Honeill Visitor Country Detection downloads the database, as described in its readme, and the same terms apply (https://www.maxmind.com/en/geolite2/eula).

Optional usage statistics:

* **Service:** Honeill plugin usage statistics (`https://plugin-telemetry.haydenoneill.co.uk/api/v1/report` and `/api/v1/forget`), run by the plugin's author.
* **Only if you opt in.** Nothing is sent until an administrator clicks "Allow" on the one-time notice on this plugin's own settings screen, or turns it on there. It is off by default and can be turned off at any time.
* **When it connects:** once shortly after you opt in, then once a week. When you opt out or delete the plugin, it asks for your site's data to be erased, and keeps asking for up to a day if the request fails; anything not erased that way is deleted automatically after 12 months without a report.
* **What is sent:** the plugin name and version, a random ID created for your site, your site address, WordPress/PHP/database versions, site language, whether it is a multisite, the number of users, published posts, published pages and media items, the web server type (for example Apache or nginx, without its version), the active theme's name and the PHP memory limit. Your site address can identify you or your business, so it is treated as personal data; no content, passwords or anything about your visitors is sent.
* **Feature counts, only with a separate yes (asked as its own question after you allow usage statistics):** how many locations the site has, whether the Show for location and Nearest location blocks and the shortcode are used, whether the City database is installed and Cloudflare's location is used, and roughly how many visitors were located in the past week. That last figure is a sampled count kept as daily totals for 8 days; no IP address, location or visitor detail is ever stored or sent.
* **Privacy policy:** https://plugin-telemetry.haydenoneill.co.uk/privacy?utm_source=honeill-visitor-city-detection&utm_medium=wordpress-org&utm_campaign=usage-statistics
* **Terms of use:** https://plugin-telemetry.haydenoneill.co.uk/terms?utm_source=honeill-visitor-city-detection&utm_medium=wordpress-org&utm_campaign=usage-statistics

== Installation ==

1. Install and set up Honeill Visitor Country Detection 1.10.0 or later (it needs your free MaxMind account ID and licence key).
2. In your WordPress dashboard, go to **Plugins → Add New**, search for "Honeill Visitor City Detection", then click **Install Now** and **Activate**. The City database downloads in the background within a minute or so.
3. Check the **City** tab under **Settings → Honeill Visitor Country Detection**: it shows what it detects for you and lets you look up any IP address.

== Frequently Asked Questions ==

= What do I need to use it? =

Honeill Visitor Country Detection, set up with your free MaxMind licence key. Once this add-on is active, it switches that plugin to MaxMind's City database automatically. There's nothing else to download.

= How accurate is it? =

City and region are usually right, but a location is an area, never an address: it can be a few kilometres across in a city, or hundreds in the countryside or on mobile networks. VPNs change it completely. Use it to make content more relevant, never for anything that has to be correct, such as access control.

= Does it work with page caching? =

Yes. The blocks choose what to show in the visitor's browser, so every visitor sees the right content even when the page is cached.

= Why doesn't a location show in the Nearest location block? =

It needs a latitude and longitude, and it must be published. The Locations list shows "Missing: not shown to visitors" next to any location without coordinates.

= Is the content in a hidden block secret? =

No. Every version is in the page so that caching works; the browser just shows the right one. Don't put anything private in a Show for location block.

= Can it find a visitor's address or show visitors on a map? =

No. MaxMind's licence doesn't allow identifying a household or person, and the plugin only ever uses a visitor's location to choose content for that same visitor.

= How much disk space does it need? =

About 65 MB for the City database, compared with about 10 MB for the Country one. Visitor Country Detection checks there's room before downloading, and keeps the Country database if the download fails.

= I use Cloudflare. Do I need to do anything? =

Optionally. In Cloudflare, turn on the "Add visitor location headers" managed transform, then tick "Use Cloudflare's visitor location headers" in this plugin's settings. Visitors coming through Cloudflare are then located by Cloudflare instead of the database.

= Where do I find help? =

On the Help tab under Settings → Honeill Visitor Country Detection, which covers this add-on too: getting started, every setting explained, and fixes for common problems. If you're still stuck, ask on the plugin's support forum on WordPress.org.

== Screenshots ==

1. The City tab: whether the City database is installed, the location the plugin works out, and a look-up for any IP address.
2. The Locations tab: your branches or stores, each with an address and coordinates, for the Nearest location block.
3. The Show for location block in the editor: choose the countries, regions or cities whose visitors see what is inside it.
4. The Nearest location block on a page: your locations with the one nearest the visitor first.

== Changelog ==

= 0.2.1 =
* The External services section now links to the terms of use as well as the privacy policy, and a short disclaimer is added to the description. Links to the usage statistics pages say which plugin they came from. No other changes.

= 0.2.0 =
* New, and only with its own yes: feature counts with the optional usage statistics. How many locations the site has, which of the plugin's blocks and its shortcode are used, whether the City database is installed and Cloudflare's location is used, and roughly how many visitors were located in the past week (a sampled count, never who or where). Sites that allow usage statistics are asked about these separately; nothing is sent without that yes.

= 0.1.0 =
* Initial release: city, region, postcode, approximate area and time zone from MaxMind GeoLite2 City or Cloudflare's headers; Show for location block and shortcode; Nearest location block with a Locations list; filters, REST endpoint and WP-CLI; optional consent-aware analytics events; log and Site Health check; its own section on the Help tab.

== Upgrade Notice ==

= 0.2.1 =
Readme and link updates only. Nothing else changes.

= 0.2.0 =
Optional feature counts, asked as their own question. Nothing changes unless you say yes.

= 0.1.0 =
Initial release.
