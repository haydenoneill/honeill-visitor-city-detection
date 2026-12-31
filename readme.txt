=== HONeill Visitor City Detection ===
Contributors: honeill
Tags: geolocation, city, geotargeting, nearest location, maxmind
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.2.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An add-on for HONeill Visitor Country Detection: city, region and postcode, plus Show for location and Nearest location blocks that work with caching.

== Description ==

An add-on for [HONeill Visitor Country Detection](https://wordpress.org/plugins/honeill-visitor-country-detection/). When it's active, Visitor Country Detection downloads MaxMind's free GeoLite2 **City** database instead of the Country one, using the same licence key, and this plugin adds:

* **Show for location block** (and `[honeill_location]` shortcode): show or hide content for visitors in chosen countries, regions or cities. For example, a Scottish offer only for Scotland, or a UK delivery message hidden from everyone else. Countries use two-letter codes (GB or UK for the United Kingdom).
* **Nearest location block:** add your branches, stores or offices on the **Locations** tab (Settings → HONeill Visitor Country Detection), and visitors see the list with the closest first.
* **Works with page caching.** Pages are the same for everyone; the visitor's browser asks for their own location once per visit, so a cache never shows one visitor's city to another.
* **Honest about accuracy.** IP location is accurate to an area, from a few kilometres to hundreds, never a street. Coordinates come with their accuracy radius (Cloudflare gives none), and the Nearest location block marks no location as nearest when it can't really tell.
* **Analytics (optional, off by default):** when a labelled Show for location block is shown, a `vcd_location_variant_shown` event goes to your tag manager's data layer with the label only, never the location. With a consent plugin that supports the WP Consent API, it's only sent with consent to statistics.
* **One settings screen.** Everything lives on a City tab under Settings → HONeill Visitor Country Detection, and its log sits on the same Diagnostics tab.
* **A log** of lookup problems, with adjustable detail, a Site Health check, and its own section on the Help tab.

Without JavaScript, "show" content stays hidden and "hide" content stays visible, so put your default content in a "hide" block.

Deactivating the plugin switches Visitor Country Detection back to the smaller Country database straight away.

**An example**

A bakery chain with four shops adds each one on the Locations tab and puts a Nearest location block on its home page: a visitor in Durham sees the Durham shop first. A "Free delivery in Tyne and Wear" banner sits inside a Show for location block, so only people there see it.

This product includes GeoLite2 Data created by MaxMind, available from https://www.maxmind.com. This plugin is an independent project and is not affiliated with, endorsed, or sponsored by MaxMind, Inc. GeoIP and GeoLite2 are trademarks of MaxMind, Inc.

**Disclaimer:** This plugin is free software, provided as is and with no warranty, as its GPL licence says. Locations come from IP address databases and are approximate, so don't rely on them alone for legal or compliance decisions. Try it on a staging site first and keep current backups. To the extent the law allows, the author accepts no liability for any loss or damage from using it.

== How to use it ==

1. Set up HONeill Visitor Country Detection first: it needs your free MaxMind account ID and licence key.
2. Activate this plugin. The City database downloads by itself; the **City** tab under **Settings → HONeill Visitor Country Detection** says when it's ready and shows what it detects for you.
3. To show content only to some places, add a **Show for location** block to a page, choose the countries, regions or cities, and put the content inside it.
4. To list your branches nearest first, add them on the **Locations** tab, then add a **Nearest location** block to a page.

Every setting is explained on the **Help** tab of the same screen, along with fixes for the common problems.

== For developers ==

There are filters for the city, region, region code, postcode, time zone and approximate coordinates, a REST route that is never cached, a `[honeill_location]` shortcode and `wp honeill-city` commands for WP-CLI. Examples are on the Help tab, and the full reference is in the [developer documentation on GitHub](https://github.com/haydenoneill/honeill-visitor-city-detection#readme).

== External services ==

This plugin doesn't connect to MaxMind itself: HONeill Visitor Country Detection downloads the database, as described in its readme, and the same terms apply (https://www.maxmind.com/en/geolite2/eula).

Optional usage statistics:

* **Service:** HONeill plugin usage statistics (`https://plugin-telemetry.haydenoneill.co.uk/api/v1/report` and `/api/v1/forget`), run by the plugin's author, Hayden O'Neill.
* **Only if you opt in.** HONeill Visitor City Detection sends nothing until an administrator clicks "Allow" on the one-time notice (or turns it on in the plugin settings). It is off by default and can be turned off at any time.
* **When it connects:** shortly after you opt in, again about an hour later, then once a week, and when you change what you share. When you opt out, it asks for what it sent about your site to be erased, and keeps asking for up to a day if the request fails; when you delete the plugin, it asks once. Anything not erased that way is deleted automatically after 12 months without a report.
* **What is sent:** the plugin name and version, a random ID created for your site, WordPress/PHP/database versions, site language, whether it is a multisite, whether it is a test site (a staging or local copy), the number of published posts and media items, the web server type (for example Apache or nginx, without its version) and the PHP memory limit. Your site's address is not sent, and neither is any content, password or information about your users or visitors. Like every request, it comes from your server's IP address, which is not stored with the report; the company that hosts the service may keep it in its request logs.
* **Feature counts, only with a separate yes (asked as its own question after you allow usage statistics):** how many locations the site has, whether the Show for location and Nearest location blocks and the shortcode are used, whether the City database is installed and Cloudflare's location is used, and roughly how many visitors were located in the past week. That last figure is a sampled count kept as daily totals for 8 days; no IP address, location or visitor detail is ever stored or sent.
* **Privacy policy:** https://plugin-telemetry.haydenoneill.co.uk/privacy?utm_source=honeill-visitor-city-detection&utm_medium=wordpress-org&utm_campaign=usage-statistics
* **Terms of use:** https://plugin-telemetry.haydenoneill.co.uk/terms?utm_source=honeill-visitor-city-detection&utm_medium=wordpress-org&utm_campaign=usage-statistics

== Installation ==

1. Install and set up HONeill Visitor Country Detection 1.10.0 or later (it needs your free MaxMind account ID and licence key).
2. In your WordPress dashboard, go to **Plugins → Add New**, search for "HONeill Visitor City Detection", then click **Install Now** and **Activate**. The City database downloads in the background within a minute or so.
3. Check the **City** tab under **Settings → HONeill Visitor Country Detection**: it shows what it detects for you and lets you look up any IP address.

== Frequently Asked Questions ==

= What do I need to use it? =

HONeill Visitor Country Detection, set up with your free MaxMind licence key. Once this add-on is active, it switches that plugin to MaxMind's City database automatically. There's nothing else to download.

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

= Does it store anything in the visitor's browser? =

One thing, on pages with one of the blocks or the shortcode: the location it worked out is kept in that browser's session storage until the tab is closed, so the blocks don't ask again on every page. No cookie is set and nothing else is stored. Depending on where your visitors are and how you use their location, your cookie notice or consent tool may need to cover this. The plugin can't decide that for you.

= How much disk space does it need? =

About 65 MB for the City database, compared with about 10 MB for the Country one. Visitor Country Detection checks there's room before downloading, and keeps the Country database if the download fails.

= I use Cloudflare. Do I need to do anything? =

Optionally. In Cloudflare, turn on the "Add visitor location headers" managed transform, then tick "Use Cloudflare's visitor location headers" in this plugin's settings. Visitors coming through Cloudflare are then located by Cloudflare instead of the database.

= Where do I find help? =

On the Help tab under Settings → HONeill Visitor Country Detection, which covers this add-on too: getting started, every setting explained, and fixes for common problems. If you're still stuck, ask on the plugin's support forum on WordPress.org.

== Screenshots ==

1. The City tab: whether the City database is installed, the location the plugin works out, and a look-up for any IP address.
2. The Locations tab: your branches or stores, each with an address and coordinates, for the Nearest location block.
3. The Show for location block in the editor: choose the countries, regions or cities whose visitors see what is inside it.
4. The Nearest location block on a page: your locations with the one nearest the visitor first.

== Changelog ==

= 0.2.4 =
* Fixed: if the site's database refused to create the table for the Diagnostics tab, the plugin took it for made and never tried again. It now tries again after an hour, and the Diagnostics tab says so meanwhile.

= 0.2.3 =
* Fixed: with HONeill Visitor Country Detection switched off, pages showed the Show for location shortcode as plain text, and its blocks showed everybody everything. Visitors now see what somebody whose place isn't known sees.
* Fixed: with Visitor Country Detection switched off, administrators couldn't find their locations. Locations is then in the menu.
* Fixed: a theme that asked for the visitor's city while WordPress was still starting, before it had named a proxy to trust, was given the same answer for the rest of that page. Such a question is now worked out afresh, as Visitor Country Detection does. The usual way of asking, once the page is being built, was never affected.
* Fixed: after a location is saved, published or deleted, the message speaks of a location instead of a post.
* Fixed: pressed before the page had finished loading, or with JavaScript off, "Clear diagnostics" went ahead without asking. The question now comes whatever happens.
* Fixed: beside another plugin that makes a certain mistake with WordPress's lists, every page of the admin stopped with a critical error in this one.
* The plugin's name is now written HONeill. Nothing else about it changes: its address, settings and code names stay as they were.

= 0.2.2 =
* Fixed: with Cloudflare's visitor location headers switched on, the Nearest location block marked one location as nearest even though Cloudflare doesn't say how accurate a position is. It now sorts them by distance and marks none.
* Fixed: editors may add and change locations, but had no way to find them, because the Locations tab is on a screen only administrators can open. They now have Locations in the menu, without the tabs they can't use.
* A Show for location block with a country's name instead of its two-letter code says that it matches nobody. It used to say "Only shown to visitors in: United Kingdom", and nobody saw it.
* The suggested privacy policy text says that the visitor's browser keeps the approximate location until the tab is closed, and how to change it for a site that uses Cloudflare's headers.
* If the City database can't be read, the log now gets one entry an hour about it instead of one for every visitor, and MaxMind's error message is kept without the address that was looked up.
* Fixed: on a multisite network, only the main site's log was cleaned up. Entries on every other site now go after 30 days too.
* The readme now credits MaxMind's data, and says what the blocks keep in the visitor's browser.
* Usage statistics (only if you allowed them) hold less: your site's address, the theme's name and the numbers of users and pages are no longer sent, and those already stored have been deleted. Instead of the address they say whether it is a test site. The question names the plugin's author, and opening "What is sent and why" no longer tells that page which site you came from.
* The Diagnostics tab is now the same in every HONeill plugin: entries can be filtered by level, "Clear log" is called "Clear diagnostics", and "Copy for support" is there before anything has been recorded. `wp honeill-city diagnostics` does the same as `wp honeill-city log`.
* After you turn usage statistics on or off, the page says at the top what holds now, and screen readers hear it.

= 0.2.1 =
* The External services section now links to the terms of use as well as the privacy policy, and a short disclaimer is added to the description. Links to the usage statistics pages say which plugin they came from. No other changes.

= 0.2.0 =
* New, and only with its own yes: feature counts with the optional usage statistics. How many locations the site has, which of the plugin's blocks and its shortcode are used, whether the City database is installed and Cloudflare's location is used, and roughly how many visitors were located in the past week (a sampled count, never who or where). Sites that allow usage statistics are asked about these separately; nothing is sent without that yes.

= 0.1.0 =
* Initial release: city, region, postcode, approximate area and time zone from MaxMind GeoLite2 City or Cloudflare's headers; Show for location block and shortcode; Nearest location block with a Locations list; filters, REST endpoint and WP-CLI; optional consent-aware analytics events; log and Site Health check; its own section on the Help tab.

== Upgrade Notice ==

= 0.2.4 =
For sites whose database refused the plugin its Diagnostics table. Nothing changes for others.

= 0.2.3 =
Pages stay right for visitors when Visitor Country Detection is switched off for a while. Nothing needs doing.

= 0.2.2 =
A quieter log if the City database can't be read: one entry an hour instead of one for every visitor. With Cloudflare's location headers on, no location is marked as nearest unless there is only one.

= 0.2.1 =
Readme and link updates only. Nothing else changes.

= 0.2.0 =
Optional feature counts, asked as their own question. Nothing changes unless you say yes.

= 0.1.0 =
Initial release.
