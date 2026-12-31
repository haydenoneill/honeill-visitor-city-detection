# HONeill Visitor City Detection: architecture

- **Stage:** Released (0.2.4) · **Last updated:** 2026-12-31
- **Covers:** the add-on, and the changes it needed in Visitor Country Detection (VCD) 1.6.0–1.6.1. Since VCD 1.10.0 gave its code the `honeill_vcd_` prefix (workspace ADR 0013), the add-on uses those names and requires VCD 1.10.0+; the names below are the current ones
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

## Files

```
honeill-visitor-city-detection.php   header, version constant, requires, boot, edition switch, activation
includes/upgrade.php                 one-time moves of names saved by earlier versions (shared HONeill file)
includes/lookup.php                  MaxMind record and Cloudflare header mapping, filters, feature counts
includes/locations.php               Locations post type, list columns, Locations tab
includes/blocks.php                  blocks, shortcode, view script registration
includes/rest.php                    GET honeill-visitor-city-detection/v1/location
includes/health.php                  Site Health test
includes/admin.php                   the City tab and log section on Visitor Country Detection's screen, privacy text
includes/help.php                    this add-on's part of the shared Help tab
includes/cli.php                     wp honeill-city
includes/logger.php, telemetry.php, uninstall.php   shared HONeill files; the last is for uninstall.php only
blocks/*/                            block.json and editor scripts (plain JS, no build step)
assets/view.js                       front-end matching and nearest-location sorting
assets/blocks.css                    minimal front-end layout, loaded only with the blocks or shortcode
assets/admin.css, assets/admin.js    the City tab; nothing inline beyond small data
uninstall.php                        removes settings, log table and Locations, under current and earlier names
tests/run.php, tests/upgrade.php, tests/telemetry.php, tests/logger.php, tests/uninstall.php, tests/view.test.js    logic, Public API, upgrade, consent, Diagnostics and uninstall checks (not shipped)
tests/check.sh                       every check in one command (the ones CI runs)
tests/guards.sh, package.sh, ships.txt   what the repository may hold, and exactly what ships
tests/companion-stubs.php            what this add-on calls in Visitor Country Detection, declared for PHPStan
tests/tools/                         PHP_CodeSniffer and PHPStan, pinned with Composer
tests/e2e/                           browser tests on a throwaway WordPress (Playwright), with a stand-in for MaxMind
```

The main file is the header, the boot and the edition switch. REST, Site Health, the City tab and WP-CLI each have a file in `includes/`; the City tab's styles and its one script are in `assets/admin.css` and `assets/admin.js`.

## What is stored

| Where | Name | Notes |
|---|---|---|
| Option | `honeill_city_cloudflare`, `_track` | The two settings: use Cloudflare's location headers; send the dataLayer event |
| Option | `honeill_city_lookups` | Daily totals of visitors located, last 8 days, sampled one in 20; written only when the site shares feature counts (`honeill_city_count_lookup()`), sent as `lookups_7d` |
| Option | `honeill_city_version` | The version the one-time upgrade last ran for |
| Option | `honeill_city_log_level`, `_log_db`, `_telemetry`, `_telemetry_counts`, `_telemetry_counts_list`, `_telemetry_counts_asked`, `_telemetry_forget`, `_install_id` | The shared logger and telemetry (`_counts_list` is which list of feature counts the site agreed to, `_counts_asked` the newest list it has answered about) |
| Table | `{prefix}honeill_city_log` | Diagnostics (the shared logger), 30 days and 1,000 rows |
| Post type | `honeill_city_loc`, meta `_honeill_city_address`, `_url`, `_latitude`, `_longitude` | The site's own Locations |
| Object cache | group `honeill_city` | Each visitor's result for 10 minutes, under Visitor Country Detection's salted key |
| Transients | `honeill_city_lookup_{user}`, `honeill_city_notice_{user}` | The test lookup's result and one-shot notices on the City tab |
| Transient | `honeill_city_lookup_failed` | Set for an hour when a lookup fails, so a damaged database adds one log entry an hour, not one per visitor |
| Transient | `honeill_city_log_refused` | Set for an hour when the database refuses the log's table, so it isn't asked for on every request |
| Cron | `honeill_city_telemetry_send`, `_telemetry_forget` | Only when usage statistics are on |

- **Stored:** nothing about visitors. Locations are the site's own data. Logs never contain IP addresses or coordinates: Debug records only whether a city was found, and MaxMind's error messages are kept without the address.
- **Privacy text:** city-level processing, no storage, MaxMind attribution, Cloudflare headers when enabled.
- **MaxMind EULA:**
  - Coordinates are only ever shown with their radius and the note "approximate area".
  - There's no map of visitors and no per-visitor history.
  - VCD's 30-day destruction rule covers the City file.

## What Visitor Country Detection provides

All additive. Without the add-on, behaviour is identical to 1.5.1, and contract tests in VCD's CI prove it.

1. **Edition filter.** `honeill_vcd_edition` returns `GeoLite2-Country` by default. Any value other than `GeoLite2-Country` or `GeoLite2-City` is ignored. Used by the download URL, the legacy `edition_id` parameter and the stored file name.
2. **File names carry their edition.** The random file name becomes `<edition>-<20 chars>.mmdb`. The validation regex accepts both editions, and `delete_database()` globs `GeoLite2-*`. Existing `GeoLite2-Country-…` names stay valid, so no migration is needed.
3. **Edition switch.** A new option records the installed edition. When the filter and the installed edition differ (add-on activated or deactivated), VCD schedules a one-off update straight away. The old database keeps serving lookups until the new one has downloaded and been swapped in atomically, and only then is the old file deleted. If the download fails, the old database stays, a warning is logged and the retry follows the normal schedule. The 30-day licence rule still applies to whichever file is installed.
4. **Streaming download.** The archive is written straight to a temporary file in VCD's protected folder (`wp_safe_remote_get` with `stream` and `filename`), then read with `gzopen` and scanned for the `.mmdb` entry in chunks. Memory use stays small for the City archive. The size ceilings stay, and the ceiling is checked against the edition's real size.
5. **Disk space check.** Before downloading the City edition, VCD checks `disk_free_space()` against three times the expected size (temporary archive, new database, old database). If there isn't room, it refuses with a clear message.
6. **Public API documented.** `reader()`, `client_ip()`, `resolve()`, `lookup()` and `visitor()` are listed in the README's Public API section with contract tests, because the add-on depends on them.
7. **Logger.** VCD becomes the first plugin with the shared logger (standard §3). It logs download outcomes, licence enforcement, edition switches and reader failures. The settings screen gains a Logs tab.

## The add-on

**Admin.** Settings are a **City** tab and saved places a **Locations** tab on VCD's settings screen (VCD's `honeill_vcd_settings_tabs` filter and `…_settings_tab_city` action); the Locations tab redirects to the CPT's list, which prints the same tabs. The log is a section of VCD's Diagnostics tab (`…_logs_tab_after`). Every form has its own nonce field name and button ID, so the forms sharing a screen never repeat an ID.

**Bootstrap.** On `plugins_loaded`, if VCD's functions are missing (or VCD is older than 1.10.0), nobody's place is known and the add-on says so: a notice on the Plugins, Updates and Visitor Country Detection settings screens only (WordPress.org guideline 11 asks for notices to be limited in scope), plus Site Health and `wp honeill-city`. The blocks, the shortcode and Locations load all the same, so that a page shows what it shows to anyone whose place isn't known: content for a place stays hidden, and no shortcode is ever printed as text. The Locations tab has gone with VCD's screen, so everyone who may edit locations has them in the menu. With VCD it hooks the edition filter to return `GeoLite2-City`. Activation and deactivation clear VCD's `honeill_vcd_switch_tried` transient (so an earlier failed attempt doesn't delay a deliberate switch by up to an hour) and call `honeill_vcd_check_edition()`; deactivation removes the filter first. Proven on staging on 11 Dec 2026 with a throwaway test add-on built exactly this way: Country → City and back each took about a second.

**Lookup.** `lookup($ip)` calls VCD's `reader()->get($ip)` and maps:

| Field | MaxMind record path |
|---|---|
| city | `city.names.<locale or en>` |
| region, region_code | `subdivisions[0].names.<locale or en>`, `subdivisions[0].iso_code` |
| postcode | `postal.code` |
| latitude, longitude, radius_km | `location.latitude`, `location.longitude`, `location.accuracy_radius` |
| time_zone | `location.time_zone` |

Names use the site locale when MaxMind has it (MaxMind ships de, en, es, fr, ja, pt-BR, ru, zh-CN), with English as the fallback. Every field may be null. Errors return nulls, never an exception, and are logged at most once an hour.

**Visitor.** `visitor()` uses VCD's `client_ip()`, a per-request static (from `init` on, like the country: until then the theme may still name a proxy to trust) and the object cache (group `honeill_city`, key from VCD's salted `wp_hash`, 10 minutes). Behind Cloudflare with the add-on's "Use Cloudflare location headers" setting on, it uses `cf-ipcity`, `cf-region`, `cf-region-code`, `cf-postal-code`, `cf-iplatitude`, `cf-iplongitude` and `cf-timezone`. Those headers come from Cloudflare's "Add visitor location headers" managed transform and are only trusted when VCD's `resolve()` saw a Cloudflare hop. The radius is null in that case, because Cloudflare doesn't supply one.

**Filters.** `honeill_city_city`, `_region`, `_region_code`, `_postcode`, `_coordinates` (latitude, longitude, radius) and `_time_zone`, matching VCD's style where an earlier value wins.

**REST.** `GET honeill-visitor-city-detection/v1/location` returns VCD's three fields plus the city fields and `city_ready`, with WordPress's no-cache headers. It's public, because it only ever describes the requester. `city_ready` is true only when the City database is open or this request's location came from trusted Cloudflare headers; the front end keeps an answer for the visit only when it is true, so a visitor never gets a blank city that sticks.

**Show for location block (cache-safe).** Each block is one rule (`mode` show or hide; countries, regions, cities; optional analytics `label`) wrapped around inner blocks. The server output is identical for every visitor: `show` blocks start `hidden`, `hide` blocks start visible. `assets/view.js` fetches `/location` once per visit (kept in `sessionStorage`), and every field the rule sets must match (country and region and city; case-insensitive; regions by name or code). So a `hide` block is the default content, and it's what visitors without JavaScript see. Every variant is in the HTML, so the docs say plainly it is for relevance, not access control. The `[honeill_location]` shortcode renders the same markup. `UK` in the country list is stored as `GB`, the code MaxMind returns. The script and the small `assets/blocks.css` (keeps `[hidden]` hidden whatever the theme sets, and puts each location's name and address on their own lines) are enqueued only by the render functions, so pages without a rule load nothing.

**Locations.** A private CPT `honeill_city_loc` (`show_ui`, not public, no archive, not in REST), with meta for address, link, latitude and longitude (opening hours come with 0.2.0). The list adds Address and Coordinates columns and flags a location with no coordinates, because the block skips it. Coordinates are entered by hand, with a link to OpenStreetMap to find them. There's no geocoding service: no cost, and no addresses sent to a third party.

**Nearest location.** The haversine distance from the visitor's coordinates to each location. If the gap between the nearest and second-nearest is smaller than the visitor's accuracy radius, or there is no radius (Cloudflare gives none), the block sorts the locations by distance and marks none as nearest. With no coordinates it shows the editor's chosen default.

**Local time (0.2.0).** Greetings and times will use the browser's `Intl` time zone, with no lookup. "Open now" will use each location's hours in the site's time zone, rendered client-side so cached pages stay correct.

**Tracking.** When the Show for location block reveals a variant and tracking is on, it pushes `{event: 'vcd_location_variant_shown', variant: '<editor label>'}` to `dataLayer`, only when consent allows (WP Consent API `statistics`, if present). No location values are sent: GA4 already knows the visitor's city, and the label is what tells you which content they saw.

**Logging.** It uses the shared logger with its own table. It logs lookups that fail, at most one entry an hour, and at Debug that a visitor was looked up and whether a city was found. A missing VCD or City database isn't logged: Site Health reports it.

## Names and upgrades

Every code name uses the `honeill_city_` prefix (`Honeill_City_` / `HONEILL_CITY_`, `honeill-city-`, `honeillCity`). Development builds stored options, the log table and cron events as `honeill_visitor_city_detection_…`; `honeill_city_upgrade()` in `includes/upgrade.php` (a routine shared across the HONeill plugins) moves them once per site, and `uninstall.php` removes both.

The routine checks before each step, so a second run, or two requests arriving together, changes nothing. `tests/upgrade.php` covers it.

## Help

The add-on has no screen of its own, so its help is added to the Help tab of VCD's settings screen through VCD's `honeill_vcd_help_sections` filter (`includes/help.php`). The City tab links there instead of carrying code samples.

## Testing

- **`tests/check.sh`:** everything below that this repository holds, in one command, stopping at the first failure; `--quick` leaves the browser tests out, and a check's name runs it alone. CI runs the same checks, one a job.
- **VCD contract tests (CI):** default edition and file pattern unchanged; every public function, filter and REST field has the same shape as 1.5.1. Plus new tests for the edition validation, switch and fallback logic, streamed tar extraction from a gz file, and the disk check.
- **Add-on `tests/run.php`:** record mapping (using a fixture of the record shapes MaxMind documents), locale fallback, nulls, Cloudflare header parsing and trust, haversine against known distances, the "near you" rule, and the Show for location rule matching.
- **Staging:** a real WordPress install with the Country to City switch and back, a page cache plugin, and Cloudflare headers. Recorded on the release issue.
- **`tests/upgrade.php`:** the one-time move of names saved by development builds, with its own WordPress stand-ins.
- **`tests/telemetry.php`:** the shared consent steps for usage statistics, with their own WordPress stand-ins: what is shared after each answer, and that a count added later waits for its own yes, and what the page says after an answer.
- **`tests/logger.php`:** the shared Diagnostics tab: what it shows, saving the level, clearing, `diagnostics` in WP-CLI and the part of Site Health, with their own WordPress stand-ins.
- **`tests/uninstall.php`:** the shared part of deleting the plugin: everything the log and the usage statistics store goes, on every site of a network, and the erase request is sent when it should be.
- **Coding standards and static analysis,** with the tools pinned in `tests/tools` (`composer.lock`): PHPCompatibilityWP from the plugin's `Requires PHP` up, WordPress's checks as `.phpcs.xml.dist` selects them, and PHPStan as `phpstan.neon.dist` sets it (level 5, read as the oldest PHP in `tests/e2e/plugin.json`, with the WordPress and WP-CLI stubs and `tests/companion-stubs.php` for VCD; `phpstan-baseline.neon` holds the findings known and not fixed yet).
- **`tests/guards.sh`:** no file is named like a confidential document, an environment file, a database export or a private key, none names a staging host, and the package is exactly the files in `tests/ships.txt`. `tests/package.sh` builds the package from this folder the way `git archive` does, through the `export-ignore` rules in `.gitattributes`.
- **`tests/e2e`:** Playwright in Chromium against a throwaway WordPress. `boot.sh` builds the site with VCD (the repository next to this one when there is one, otherwise the version on WordPress.org) and with this add-on installed from its package, and a must-use plugin (`test-site.php`) answers every request to another host itself and sends no email. `maxmind.php` answers for MaxMind, with a database of two places made up for the tests, so VCD's own download and this add-on's lookups run as they would on a live site. `plugin.json` lists the screens, admin-post actions and REST route with who may use them. The specs check that the plugin activates with nothing in the debug log; the journeys of this plugin (`specs/02-journeys.spec.js`: the City database arriving through VCD, a lookup, lookups that fail, the options, locations, the blocks and the shortcode as visitors in two places see them and without JavaScript, Cloudflare's headers, what the log holds, the site with VCD switched off or deleted, and the switch between editions); that every screen opens with no error and no axe violation of WCAG 2.0, 2.1 or 2.2 at levels A and AA, each whole screen with one `h1`, and every control reachable with Tab and showing its focus; that visitors, subscribers and editors are turned away from every screen and action they may not use, and an administrator without a valid nonce from every action; that the code registers no action or route `plugin.json` doesn't list; and that uninstalling removes everything the plugin stored (options, transients, meta, Locations, the log table, scheduled events), with no PHP error in the whole run and no request sent to another site.
- **CI (`.github/workflows/ci.yml`),** on every pull request and push to `main`, once a week, and before a release: PHP syntax and the tests on PHP 7.4 and 8.4, coding standards, static analysis, the guards, WordPress Plugin Check on the packaged build, and the browser tests on the latest WordPress with VCD as published on WordPress.org. The weekly run also tries WordPress nightly.
- **Before raising `Tested up to`,** or after changing a screen, a form or `uninstall.php`: `tests/check.sh`. A new screen, admin-post or AJAX action or REST route is added to `tests/e2e/plugin.json` in the same change, a new shipped file to `tests/ships.txt`, and a VCD function used for the first time to `tests/companion-stubs.php`.

## Releases

1. VCD 1.6.0–1.6.1: edition filter, streaming download, disk check, Public API docs, logger, contract tests, settings tabs for add-ons.
2. City add-on 0.1.0: on WordPress.org since December 2026, after a production-readiness audit on 2026-12-14 and the move to the shared naming, layout and help pattern (workspace ADR 0013) the same day.
3. City add-on 0.2.0 (20 December 2026): optional feature counts with their own yes (`honeill_city_telemetry_metrics()`, sampled lookups in `honeill_city_lookups`).

## Open risks

- WordPress.org review of an add-on that changes another plugin's behaviour through a filter: passed in December 2026 (it's VCD's documented filter, and the add-on says so in its readme). Keep it that way in later releases.
- City database size on small shared hosting. Mitigation: the disk check, the size shown before switching, and the fallback to Country.
