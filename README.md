# HONeill Visitor City Detection

An add-on for [HONeill Visitor Country Detection](https://github.com/haydenoneill/honeill-visitor-country-detection) that adds city, region, postcode, approximate area and time zone, plus two blocks that work with page caching: **Show for location** and **Nearest location**.

[![WordPress.org](https://img.shields.io/wordpress/plugin/v/honeill-visitor-city-detection?label=WordPress.org)](https://wordpress.org/plugins/honeill-visitor-city-detection/)
![Requires WordPress 6.5+](https://img.shields.io/badge/WordPress-6.5%2B-21759b)
![Requires PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4)
![License GPLv2+](https://img.shields.io/badge/license-GPLv2%2B-blue)

**Install it from WordPress.org:** <https://wordpress.org/plugins/honeill-visitor-city-detection/>

This file is for developers. Site owners: the WordPress.org description and FAQs are in [`readme.txt`](readme.txt), and the add-on has its own sections on the **Help** tab under **Settings → HONeill Visitor Country Detection**. How the add-on is put together is in [`docs/architecture.md`](docs/architecture.md).

## What it does

- **City, region, postcode, approximate area (coordinates with their accuracy radius) and time zone** for each visitor, from MaxMind's free GeoLite2 City database, which Visitor Country Detection downloads instead of the Country one while this add-on is active.
- **Show for location block** (and `[honeill_location]` shortcode): show or hide content for visitors in chosen countries, regions or cities.
- **Nearest location block:** the site's own branches, stores or offices, added on the Locations tab, listed with the closest first.
- **Works with page caching.** Pages are the same for everyone; the visitor's browser asks for their own location once per visit, so a cache never shows one visitor's city to another.
- **Honest about accuracy.** Coordinates come with their accuracy radius (Cloudflare gives none), and the Nearest location block marks no location as nearest when it can't really tell.
- **Optional analytics:** a `vcd_location_variant_shown` dataLayer event with the block's label only, off by default and consent-aware.

## Using it

In PHP, on pages that aren't cached (the full list is under Public API):

```php
// 'Newcastle upon Tyne', 'ENG' and 'Europe/London'; '' when unknown
$city = apply_filters( 'honeill_city_city', '' );
$region = apply_filters( 'honeill_city_region_code', '' );
$zone = apply_filters( 'honeill_city_time_zone', '' );
```

On cached pages, use the blocks, the shortcode or the REST endpoint from JavaScript: each asks for the visitor's own location in their browser.

```
[honeill_location countries="GB" regions="SCT"]Scottish offer[/honeill_location]

GET /wp-json/honeill-visitor-city-detection/v1/location
```

WP-CLI: `wp honeill-city status`, `wp honeill-city lookup 81.2.69.160`, `wp honeill-city log` (and `log clear`).

## How it fits together

Visitor Country Detection (1.10.0+, the version that gave its code the `honeill_vcd_` prefix) owns the MaxMind database: download, weekly updates, the 30-day licence rule, IP and proxy handling. This add-on hooks its `honeill_vcd_edition` filter to ask for `GeoLite2-City`, which contains the same country data plus city fields, and reads those fields from the same reader. Activating or deactivating the add-on switches the database straight away; the current one keeps working until the new one is in place. Its settings are a **City** tab and its saved places a **Locations** tab on Visitor Country Detection's screen, and its log is a section of the same Diagnostics tab (Visitor Country Detection's `honeill_vcd_settings_tabs` filter, `…_settings_tab_city` and `…_logs_tab_after` actions).

## Public API

Never renamed or removed in a minor release; `tests/run.php` fails if one changes (plugin standard §1).

| Kind | Name | Returns / does |
|---|---|---|
| Filter | `honeill_city_city` | `'Newcastle upon Tyne'` or `''` |
| Filter | `honeill_city_region` / `_region_code` | `'England'` / `'ENG'`, or `''` |
| Filter | `honeill_city_postcode` | Often partial (`'NE1'`), or `''` |
| Filter | `honeill_city_time_zone` | `'Europe/London'` or `''` |
| Filter | `honeill_city_coordinates` | `[ 'latitude', 'longitude', 'radius_km' ]` or `null` |
| Function | `honeill_city_lookup( $ip )` | All eight fields for any IP, uncached (nulls when unknown) |
| Function | `honeill_city_visitor()` | The same for the current visitor (cached, Cloudflare-aware) |
| Function | `honeill_city_locations()` | Published Locations with coordinates |
| Function | `honeill_city_db_ready()` | `true` once the City database is installed, readable and open |
| REST | `GET /wp-json/honeill-visitor-city-detection/v1/location` | Country, continent and `in_eu` from Visitor Country Detection plus the eight fields and `city_ready`; never cached |
| Block | `honeill-city/show-for-location` | Attributes `mode` (`show`/`hide`), `countries`, `regions`, `cities`, `label` |
| Block | `honeill-city/nearest-location` | Attribute `count` (0 = all) |
| Shortcode | `[honeill_location countries="" regions="" cities="" mode="show" label=""]…[/honeill_location]` | Same as the block |
| Event | `dataLayer`: `{ event: 'vcd_location_variant_shown', variant: '<label>' }` | When a labelled show block is revealed; off by default, and only sent with statistics consent when a WP Consent API plugin is active |
| WP-CLI | `wp honeill-city lookup <ip> \| status \| log [clear]` | |

Matching rules: every field a rule sets must match (country **and** region **and** city), comparisons ignore case, regions match by name or ISO code, and `UK` is read as `GB` (the code MaxMind gives UK visitors).

## Naming and layout

Every HONeill plugin follows the same standard (workspace `docs/wordpress-plugin-standard.md` §8):

- **One prefix:** `honeill_city_` for functions, options, transients, hooks and nonce and admin-post actions; `Honeill_City_` / `HONEILL_CITY_` for classes and constants; `honeill-city-` for CSS classes, HTML ids and script and style handles; `honeillCity` in JavaScript. Names that are URLs or stored content keep the slug or their existing form: the folder and main file, the text domain, the REST namespace (`honeill-visitor-city-detection`), the block names (`honeill-city/…`), the shortcode (`honeill_location`), the post type (`honeill_city_loc`, meta `_honeill_city_…`) and `wp honeill-city`.
- **Only Visitor Country Detection's public names are used:** its `honeill_vcd_` filters, actions and functions, including `honeill_vcd_help_sections` and the help helpers for this add-on's part of the Help tab.
- **Stored names** from before the short prefix (`honeill_visitor_city_detection_…`) are moved once per site by `includes/upgrade.php`, and `uninstall.php` removes both.
- **Layout:** a short main file, then prefixed functions with one file per area in `includes/`; the blocks in `blocks/`; front-end and admin CSS and JS in `assets/`. `includes/logger.php`, `includes/telemetry.php`, `includes/uninstall.php` and `includes/upgrade.php` are shared across the HONeill plugins and differ only in the prefix (and, for the upgrade, its list of names).

The file-by-file map is in [`docs/architecture.md`](docs/architecture.md).

## Diagnostics

The add-on's log is a section of Visitor Country Detection's Diagnostics tab, from the shared HONeill logger (`includes/logger.php`, table `{prefix}honeill_city_log`): errors and warnings by default, such as an address that couldn't be looked up, and debug detail that switches itself off after 24 hours. Entries are kept for 30 days (at most 1,000) and never contain an IP address or a location. Site Health reports a City database that hasn't been downloaded, a Visitor Country Detection too old to work with, and errors from the last 24 hours.

## Privacy

Nothing is stored about visitors. Results are cached for 10 minutes under Visitor Country Detection's salted key (only once the City database is ready, so a visitor never gets an empty city that sticks), and in the visitor's own session storage for the visit. Coordinates are shown with their accuracy radius when it is known. There is no map of visitors and no per-visitor history, in line with the GeoLite EULA's ban on identifying households or individuals. Suggested privacy-policy text is added for the site owner. The log never contains IP addresses or locations.

## Usage statistics (opt-in)

Off by default, and nothing is sent until an administrator says yes. Then, once a week, the plugin sends its author a short technical report: the plugin version, a random ID for the site, WordPress/PHP/database versions, language, whether it's a multisite or a test site, post and media counts, the web server's name (without its version) and the PHP memory limit. Neither the report nor the request's headers say which site it is. Counts of what the plugin itself has done are a separate question with their own yes, and never include content. When a version adds to those counts, a site that already agreed is asked again, with the addition named, and sends it only after a yes. Opting out asks for what was sent to be erased, retrying for up to a day; deleting the plugin asks once. Anything left is deleted after 12 months without a report. Full details: the External services section of `readme.txt`, the [privacy policy](https://plugin-telemetry.haydenoneill.co.uk/privacy?utm_source=honeill-visitor-city-detection&utm_medium=github&utm_campaign=usage-statistics) and [terms](https://plugin-telemetry.haydenoneill.co.uk/terms?utm_source=honeill-visitor-city-detection&utm_medium=github&utm_campaign=usage-statistics). The code is in `includes/telemetry.php`.

## Development

`tests/check.sh` runs every check CI runs except WordPress's Plugin Check, in one command, and stops at the first that fails:

- PHP syntax, and the logic and Public API contract checks that don't need WordPress (`php tests/run.php`, and `node tests/view.test.js` for the front-end script).
- PHPCompatibility from PHP 7.4 up, WordPress's security, database, translation and API checks (`.phpcs.xml.dist`) and PHPStan (`phpstan.neon.dist`), with the tools pinned in `tests/tools`.
- Guards on what this repository holds and what the plugin ships: the package has to be exactly the files in `tests/ships.txt`, and the version the same everywhere (`tests/guards.sh`).
- Browser tests of the plugin as it ships, on a real WordPress with Visitor Country Detection (`tests/e2e`): activation, the main journeys, the site without Visitor Country Detection, accessibility and keyboard use of every screen, also in a window 320 pixels wide, who may do what, and a clean uninstall. They need no MaxMind account: `tests/e2e/maxmind.php` stands in for MaxMind, with a database of two places made up for the tests.

`tests/check.sh --quick` leaves the browser tests out, and `tests/check.sh --help` lists the checks. It needs Git, PHP 7.4 or newer, Composer and Node (22.12 or newer for the browser tests); the browser tests also need pnpm, and a MySQL or MariaDB server that is running. They look for it at `127.0.0.1:3306` and sign in as `root` with no password unless `WP_DB_HOST`, `WP_DB_USER` and `WP_DB_PASSWORD` say otherwise, build a throwaway WordPress in `~/.cache/honeill-e2e`, and use a database of their own. The first run installs the pinned tools into `tests/tools/vendor` and `tests/e2e/node_modules`. None of this ships.

Releasing works as for the other HONeill plugins: bump `Version:` and `Stable tag:`, add the changelog entry, push to `main`, then `wp-release`. The release workflow runs the same checks as CI. After releasing, confirm the version appears on WordPress.org.

## Security

Please report a vulnerability privately: see [SECURITY.md](SECURITY.md).

## Licence

GPLv2 or later. See [LICENSE](LICENSE). This product includes GeoLite2 Data created by MaxMind, available from <https://www.maxmind.com>. It is not affiliated with MaxMind, Inc.

You're free to change it and pass it on. If you publish a changed copy, please give it a name of its own, and take out the usage statistics (`includes/telemetry.php`) or point them at a service and a privacy policy of your own: as they are, they come to me.
