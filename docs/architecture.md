# Honeill Visitor City Detection: architecture

- **Stage:** Released (0.1.0) · **Last updated:** 2026-12-14
- **Covers:** the add-on, and the changes it needed in Visitor Country Detection (VCD) 1.6.0–1.6.1 (the add-on requires 1.6.1+)
- **Requirements:** [requirements.md](requirements.md) · **Standard:** workspace `docs/wordpress-plugin-standard.md`

## Overview

```
                      ┌──────────────────────────── VCD 1.6.0 ───────────────────────────┐
 MaxMind ──download──▶│ update_database()  ── edition filter ──▶ GeoLite2-Country|City   │
 (weekly cron)        │ resolve() / client_ip()  (proxy + Cloudflare handling, unchanged) │
                      │ reader()  ──▶ one MaxMind\Db\Reader per request                   │
                      │ country / continent / in_eu filters + REST /country (unchanged)   │
                      └──────────────▲───────────────────────────▲──────────────────────────┘
                                     │ edition = City            │ reader(), client_ip(), resolve()
                      ┌──────────────┴────────── City add-on ────┴─────────────────────────┐
                      │ lookup($ip) / visitor()  ──▶ city, region, postcode, lat/lng,      │
                      │                              radius, time zone                     │
                      │ filters · REST /location · blocks · locations CPT · WP-CLI          │
                      └─────────────────────────────────────────────────────────────────────┘
```

VCD stays the only thing that downloads, stores, ages and deletes MaxMind data. The add-on asks for the City edition and reads extra fields from the same database.

## VCD 1.6.0 changes

All additive. Without the add-on, behaviour is identical to 1.5.1, and contract tests in VCD's CI prove it.

1. **Edition filter.** `honeill_visitor_country_detection_edition` returns `GeoLite2-Country` by default. Any value other than `GeoLite2-Country` or `GeoLite2-City` is ignored. Used by the download URL, the legacy `edition_id` parameter and the stored file name.
2. **File names carry their edition.** The random file name becomes `<edition>-<20 chars>.mmdb`. The validation regex accepts both editions, and `delete_database()` globs `GeoLite2-*`. Existing `GeoLite2-Country-…` names stay valid, so no migration is needed.
3. **Edition switch.** A new option records the installed edition. When the filter and the installed edition differ (add-on activated or deactivated), VCD schedules a one-off update straight away. The old database keeps serving lookups until the new one has downloaded and been swapped in atomically, and only then is the old file deleted. If the download fails, the old database stays, a warning is logged and the retry follows the normal schedule. The 30-day licence rule still applies to whichever file is installed.
4. **Streaming download.** The archive is written straight to a temporary file in VCD's protected folder (`wp_safe_remote_get` with `stream` and `filename`), then read with `gzopen` and scanned for the `.mmdb` entry in chunks. Memory use stays small for the City archive. The size ceilings stay, and the ceiling is checked against the edition's real size.
5. **Disk space check.** Before downloading the City edition, VCD checks `disk_free_space()` against three times the expected size (temporary archive, new database, old database). If there isn't room, it refuses with a clear message.
6. **Public API documented.** `reader()`, `client_ip()`, `resolve()`, `lookup()` and `visitor()` are listed in the README's Public API section with contract tests, because the add-on depends on them.
7. **Logger.** VCD becomes the first plugin with the shared logger (standard §3). It logs download outcomes, licence enforcement, edition switches and reader failures. The settings screen gains a Logs tab.

## The add-on

**Files**

```
honeill-visitor-city-detection.php   bootstrap, edition switch, REST /location, privacy text, Site Health,
                                     City tab and log section, WP-CLI wp honeill-city
includes/lookup.php                  lookup(), visitor(), Cloudflare headers, filters
includes/locations.php               CPT, meta box, list columns, Locations tab
includes/blocks.php                  block and shortcode registration and server render
includes/logger.php, telemetry.php   shared Honeill files (prefixed)
blocks/show-for-location/            block.json, index.js (editor), index.asset.php
blocks/nearest-location/
assets/view.js                       front end: matching and nearest sorting
assets/blocks.css                    minimal front-end layout
tests/run.php, tests/view.test.js
```

**Admin.** Settings are a **City** tab and saved places a **Locations** tab on VCD's settings screen (VCD's `honeill_visitor_country_detection_settings_tabs` filter and `…_settings_tab_city` action); the Locations tab redirects to the CPT's list, which prints the same tabs. The log is a section of VCD's Diagnostics tab (`…_logs_tab_after`). Every form has its own nonce field name and button ID, so the forms sharing a screen never repeat an ID.

**Bootstrap.** On `plugins_loaded`, if VCD's functions are missing (or VCD is older than 1.6.0), the add-on shows an admin notice and does nothing else. Otherwise it hooks the edition filter to return `GeoLite2-City`. Activation and deactivation clear VCD's `honeill_visitor_country_detection_switch_tried` transient (so an earlier failed attempt doesn't delay a deliberate switch by up to an hour) and call `honeill_visitor_country_detection_check_edition()`; deactivation removes the filter first. Proven on staging on 11 Dec 2026 with a throwaway test add-on built exactly this way: Country → City and back each took about a second.

**Lookup.** `lookup($ip)` calls VCD's `reader()->get($ip)` and maps:

| Field | MaxMind record path |
|---|---|
| city | `city.names.<locale or en>` |
| region, region_code | `subdivisions[0].names.<locale or en>`, `subdivisions[0].iso_code` |
| postcode | `postal.code` |
| latitude, longitude, radius_km | `location.latitude`, `location.longitude`, `location.accuracy_radius` |
| time_zone | `location.time_zone` |

Names use the site locale when MaxMind has it (MaxMind ships de, en, es, fr, ja, pt-BR, ru, zh-CN), with English as the fallback. Every field may be null. Errors are logged and return nulls, never an exception.

**Visitor.** `visitor()` uses VCD's `client_ip()`, a per-request static and the object cache (group `honeill_visitor_city_detection`, key from VCD's salted `wp_hash`, 10 minutes). Behind Cloudflare with the add-on's "Use Cloudflare location headers" setting on, it uses `cf-ipcity`, `cf-region`, `cf-region-code`, `cf-postal-code`, `cf-iplatitude`, `cf-iplongitude` and `cf-timezone`. Those headers come from Cloudflare's "Add visitor location headers" managed transform and are only trusted when VCD's `resolve()` saw a Cloudflare hop. The radius is null in that case, because Cloudflare doesn't supply one.

**Filters.** `honeill_visitor_city_detection_city`, `_region`, `_region_code`, `_postcode`, `_coordinates` (latitude, longitude, radius) and `_time_zone`, matching VCD's style where an earlier value wins.

**REST.** `GET honeill-visitor-city-detection/v1/location` returns VCD's three fields plus the city fields and `city_ready`, with WordPress's no-cache headers. It's public, because it only ever describes the requester. `city_ready` is true only when the City database is open or this request's location came from trusted Cloudflare headers; the front end keeps an answer for the visit only when it is true, so a visitor never gets a blank city that sticks.

**Show for location block (cache-safe).** Each block is one rule (`mode` show or hide; countries, regions, cities; optional analytics `label`) wrapped around inner blocks. The server output is identical for every visitor: `show` blocks start `hidden`, `hide` blocks start visible. `assets/view.js` fetches `/location` once per visit (kept in `sessionStorage`), and every field the rule sets must match (country and region and city; case-insensitive; regions by name or code). So a `hide` block is the default content, and it's what visitors without JavaScript see. Every variant is in the HTML, so the docs say plainly it is for relevance, not access control. The `[honeill_location]` shortcode renders the same markup. `UK` in the country list is stored as `GB`, the code MaxMind returns. The script and the small `assets/blocks.css` (keeps `[hidden]` hidden whatever the theme sets, and puts each location's name and address on their own lines) are enqueued only by the render functions, so pages without a rule load nothing.

**Locations.** A private CPT `honeill_city_loc` (`show_ui`, not public, no archive, not in REST), with meta for address, link, latitude and longitude (opening hours come with 0.2.0). The list adds Address and Coordinates columns and flags a location with no coordinates, because the block skips it. Coordinates are entered by hand, with a link to OpenStreetMap to find them. There's no geocoding service: no cost, and no addresses sent to a third party.

**Nearest location.** The haversine distance from the visitor's coordinates to each location. If the gap between the nearest and second-nearest is smaller than the visitor's accuracy radius, the block shows the nearest few, labelled "near you", instead of claiming one is nearest. With no coordinates it shows the editor's chosen default.

**Local time (0.2.0).** Greetings and times will use the browser's `Intl` time zone, with no lookup. "Open now" will use each location's hours in the site's time zone, rendered client-side so cached pages stay correct.

**Tracking.** When the Show for location block reveals a variant and tracking is on, it pushes `{event: 'vcd_location_variant_shown', variant: '<editor label>'}` to `dataLayer`, only when consent allows (WP Consent API `statistics`, if present). No location values are sent: GA4 already knows the visitor's city, and the label is what tells you which content they saw.

**Logging.** It uses the shared logger with its own table. It logs lookup failures, missing VCD, edition mismatches, Cloudflare header problems and REST errors.

## Data and privacy

- **Stored:** nothing about visitors. Locations are the site's own data. Logs never contain IP addresses (Debug stores a salted hash) or coordinates.
- **Privacy text:** city-level processing, no storage, MaxMind attribution, Cloudflare headers when enabled.
- **MaxMind EULA:**
  - Coordinates are only ever shown with their radius and the note "approximate area".
  - There's no map of visitors and no per-visitor history.
  - VCD's 30-day destruction rule covers the City file.

## Testing

- **VCD contract tests (CI):** default edition and file pattern unchanged; every public function, filter and REST field has the same shape as 1.5.1. Plus new tests for the edition validation, switch and fallback logic, streamed tar extraction from a gz file, and the disk check.
- **Add-on `tests/run.php`:** record mapping (using a fixture of the record shapes MaxMind documents), locale fallback, nulls, Cloudflare header parsing and trust, haversine against known distances, the "near you" rule, and the Show for location rule matching.
- **Staging:** a real WordPress install with the Country to City switch and back, a page cache plugin, and Cloudflare headers. Recorded on the release issue.

## Releases

1. VCD 1.6.0–1.6.1: edition filter, streaming download, disk check, Public API docs, logger, contract tests, settings tabs for add-ons.
2. City add-on 0.1.0: submitted to WordPress.org on 2026-12-11; production-readiness audit on 2026-12-14 before the first release.

## Open risks

- WordPress.org review of an add-on that changes another plugin's behaviour through a filter. Mitigation: it's VCD's documented filter, and the add-on says so in its readme.
- City database size on small shared hosting. Mitigation: the disk check, the size shown before switching, and the fallback to Country.
