=== Honeill Visitor City Detection ===
Contributors: honeill
Tags: geolocation, city, geotargeting, nearest location, maxmind
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

City, region, postcode and approximate area for Honeill Visitor Country Detection, with page-cache-safe Show for location and Nearest location blocks.

== Description ==

An add-on for [Honeill Visitor Country Detection](https://wordpress.org/plugins/honeill-visitor-country-detection/). When it's active, Visitor Country Detection downloads MaxMind's free GeoLite2 **City** database instead of the Country one, using the same licence key, and this plugin adds:

* **Show for location block** (and `[honeill_location]` shortcode): show or hide content for visitors in chosen countries, regions or cities. For example, a Scottish offer only for Scotland, or a UK delivery message hidden from everyone else.
* **Nearest location block:** add your branches, stores or offices under **Locations**, and visitors see the list with the closest first.
* **For developers:** filters for city, region, region code, postcode, time zone and approximate coordinates, a REST endpoint, and `wp honeill-city` WP-CLI commands.
* **Works with page caching.** Pages are the same for everyone; the visitor's browser asks for their own location once per visit, so a cache never shows one visitor's city to another.
* **Honest about accuracy.** IP location is accurate to an area, from a few kilometres to hundreds, never a street. Coordinates always come with their accuracy radius, and the Nearest location block says "near you" rather than "nearest" when it can't really tell.
* **Analytics (optional, on by default):** when a labelled Show for location block is shown, a `vcd_location_variant_shown` event goes to your tag manager's data layer with the label only, never the location. It respects the WP Consent API.
* **One settings screen.** Everything lives on a City tab under Settings → Honeill Visitor Country Detection, and its log sits on the same Logs tab.
* **A log** of lookup problems, with adjustable detail, and a Site Health check.

Without JavaScript, "show" content stays hidden and "hide" content stays visible, so put your default content in a "hide" block.

Deactivating the plugin switches Visitor Country Detection back to the smaller Country database straight away.

== External services ==

This plugin doesn't connect to MaxMind itself: Honeill Visitor Country Detection downloads the database, as described in its readme, and the same terms apply (https://www.maxmind.com/en/geolite2/eula).

Optional usage statistics:

* **Service:** Honeill plugin usage statistics (`https://plugin-telemetry.haydenoneill.co.uk/api/v1/report` and `/api/v1/forget`), run by the plugin's author.
* **Only if you opt in.** Nothing is sent until an administrator clicks "Allow" on the one-time notice on this plugin's own settings screen, or turns it on there. It is off by default and can be turned off at any time.
* **When it connects:** once shortly after you opt in, then once a week. When you opt out or delete the plugin, it asks for your site's data to be erased.
* **What is sent:** the plugin name and version, a random ID created for your site, your site address, WordPress/PHP/database versions, site language, whether it is a multisite, the number of users, published posts, published pages and media items, the web server software, the active theme's name and the PHP memory limit. No personal data or content is sent.
* **Privacy and terms:** https://plugin-telemetry.haydenoneill.co.uk/privacy

== Installation ==

1. Install and set up Honeill Visitor Country Detection 1.6.1 or later (it needs your free MaxMind account ID and licence key).
2. Install and activate this plugin. The City database downloads in the background within a minute or so.
3. Check the **City** tab under **Settings → Honeill Visitor Country Detection**: it shows what it detects for you and lets you look up any IP address.

== Frequently Asked Questions ==

= How accurate is it? =

City and region are usually right. The position is an area: MaxMind gives an accuracy radius for each address, which can be a few kilometres in a city or hundreds in the countryside or on mobile networks. VPNs change it completely. Use it to make content more relevant, never for access control or anything that must be correct.

= Does it work with page caching? =

Yes. That's why the blocks decide in the browser rather than on the server. If you read the filters in PHP instead, do it where pages aren't cached.

= Is the content in a hidden block secret? =

No. Every variant is in the page's HTML so caching works; the browser only shows the right one. Don't put anything private in a Show for location block.

= Can it show visitors on a map, or find a visitor's address? =

No, and MaxMind's licence doesn't allow trying to identify a household or person. The plugin only ever uses a visitor's location to choose content for that same visitor.

= How much disk space does it need? =

The City database is about 50 MB, compared with about 3 MB for Country. Visitor Country Detection checks there's room before downloading and keeps the Country database if the download fails.

= My site is behind Cloudflare. =

Turn on Cloudflare's "Add visitor location headers" managed transform, then tick "Use Cloudflare's visitor location headers" in this plugin's settings. Cloudflare's headers are only trusted on requests that really came through Cloudflare.

== Changelog ==

= 0.1.0 =
* Initial release: city, region, postcode, approximate area and time zone from MaxMind GeoLite2 City or Cloudflare's headers; Show for location block and shortcode; Nearest location block with a Locations list; filters, REST endpoint and WP-CLI; optional consent-aware analytics events; log and Site Health check.

== Upgrade Notice ==

= 0.1.0 =
Initial release.
