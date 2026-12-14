# Honeill Visitor City Detection

An add-on for [Honeill Visitor Country Detection](https://github.com/haydenoneill/honeill-visitor-country-detection) that adds city, region, postcode, approximate area and time zone, plus two blocks that work with page caching: **Show for location** and **Nearest location**.

[![WordPress.org](https://img.shields.io/wordpress/plugin/v/honeill-visitor-city-detection?label=WordPress.org)](https://wordpress.org/plugins/honeill-visitor-city-detection/)
![Requires WordPress 6.5+](https://img.shields.io/badge/WordPress-6.5%2B-21759b)
![Requires PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4)
![License GPLv2+](https://img.shields.io/badge/license-GPLv2%2B-blue)

**Install it from WordPress.org:** <https://wordpress.org/plugins/honeill-visitor-city-detection/>

## How it fits together

Visitor Country Detection (1.6.1+) owns the MaxMind database: download, weekly updates, the 30-day licence rule, IP and proxy handling. This add-on hooks its `honeill_visitor_country_detection_edition` filter to ask for `GeoLite2-City`, which contains the same country data plus city fields, and reads those fields from the same reader. Activating or deactivating the add-on switches the database straight away; the current one keeps working until the new one is in place. Its settings are a **City** tab and its saved places a **Locations** tab on Visitor Country Detection's screen, and its log is a section of the same Diagnostics tab (Visitor Country Detection's `honeill_visitor_country_detection_settings_tabs` filter, `…_settings_tab_city` and `…_logs_tab_after` actions). Requirements and architecture: [`docs/`](docs/).

## Public API

Never renamed or removed in a minor release; `tests/run.php` fails if one changes ([plugin standard](https://github.com/haydenoneill/personal-workspace/blob/main/docs/wordpress-plugin-standard.md) §1).

| Kind | Name | Returns / does |
|---|---|---|
| Filter | `honeill_visitor_city_detection_city` | `'Newcastle upon Tyne'` or `''` |
| Filter | `honeill_visitor_city_detection_region` / `_region_code` | `'England'` / `'ENG'`, or `''` |
| Filter | `honeill_visitor_city_detection_postcode` | Often partial (`'NE1'`), or `''` |
| Filter | `honeill_visitor_city_detection_time_zone` | `'Europe/London'` or `''` |
| Filter | `honeill_visitor_city_detection_coordinates` | `[ 'latitude', 'longitude', 'radius_km' ]` or `null` |
| Function | `honeill_visitor_city_detection_lookup( $ip )` | All eight fields for any IP, uncached (nulls when unknown) |
| Function | `honeill_visitor_city_detection_visitor()` | The same for the current visitor (cached, Cloudflare-aware) |
| Function | `honeill_visitor_city_detection_locations()` | Published Locations with coordinates |
| Function | `honeill_visitor_city_detection_db_ready()` | `true` once the City database is installed, readable and open |
| REST | `GET /wp-json/honeill-visitor-city-detection/v1/location` | Country, continent and `in_eu` from Visitor Country Detection plus the eight fields and `city_ready`; never cached |
| Block | `honeill-city/show-for-location` | Attributes `mode` (`show`/`hide`), `countries`, `regions`, `cities`, `label` |
| Block | `honeill-city/nearest-location` | Attribute `count` (0 = all) |
| Shortcode | `[honeill_location countries="" regions="" cities="" mode="show" label=""]…[/honeill_location]` | Same as the block |
| Event | `dataLayer`: `{ event: 'vcd_location_variant_shown', variant: '<label>' }` | When a labelled show block is revealed; off by default, and waits for statistics consent when a WP Consent API plugin is active |
| WP-CLI | `wp honeill-city lookup <ip> \| status \| log [clear]` | |

Matching rules: every field a rule sets must match (country **and** region **and** city), comparisons ignore case, regions match by name or ISO code, and `UK` is read as `GB` (the code MaxMind gives UK visitors).

## Privacy and MaxMind's terms

Nothing is stored about visitors. Results are cached for 10 minutes under Visitor Country Detection's salted key (only once the City database is ready, so a visitor never gets an empty city that sticks), and in the visitor's own session storage for the visit. Coordinates are only ever shown with their accuracy radius. There is no map of visitors and no per-visitor history, in line with the GeoLite EULA's ban on identifying households or individuals. Suggested privacy-policy text is added for the site owner. The log never contains IP addresses or locations.

## Usage statistics (opt-in)

Off by default, and nothing is sent until an administrator says yes. Then, once a week, the plugin sends its author basic site information: the plugin version, a random ID for the site, the site address, WordPress/PHP/database versions, language, whether it's a multisite, user/post/page/media counts, the web server's name (without its version), the theme name and the PHP memory limit. The site address can identify a person or business, so it's treated as personal data. Counts of what the plugin itself has done are a separate question with their own yes, and never include content. Opting out or deleting the plugin asks for the site's data to be erased, retrying for up to a day; anything left is deleted after 12 months without a report. Full details: the External services section of `readme.txt` and <https://plugin-telemetry.haydenoneill.co.uk/privacy>. The code is in `includes/telemetry.php`.

## Development

```
honeill-visitor-city-detection.php   bootstrap, edition switch, REST, privacy, Site Health, City tab, WP-CLI
includes/lookup.php                  MaxMind record and Cloudflare header mapping, filters
includes/locations.php               Locations post type, list columns, Locations tab
includes/blocks.php                  blocks, shortcode, view script registration
includes/logger.php, telemetry.php   shared Honeill files
blocks/*/                            block.json and editor scripts (plain JS, no build step)
assets/view.js                       front-end matching and nearest-location sorting
assets/blocks.css                    minimal front-end layout, loaded only with the blocks or shortcode
uninstall.php                        removes settings, log table and Locations
tests/run.php, tests/view.test.js    logic and contract checks (not shipped)
```

Checks: `php tests/run.php && node tests/view.test.js` (CI runs both). Releasing works as for the other Honeill plugins: bump `Version:` and `Stable tag:`, add the changelog entry, push to `main`, then `wp-release`. After releasing, confirm the version appears on WordPress.org.

## Licence

GPLv2 or later. See [LICENSE](LICENSE). This product includes GeoLite2 Data created by MaxMind, available from <https://www.maxmind.com>. It is not affiliated with MaxMind, Inc.
