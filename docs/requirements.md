# Honeill Visitor City Detection: requirements

- **Stage:** Released (0.1.0) · **Requirements approved:** 2026-12-11 · **Last updated:** 2026-12-14
- **Decision:** [workspace ADR 0012](https://github.com/haydenoneill/personal-workspace/blob/main/docs/decisions/0012-plugin-suite-expansion-and-standard.md) · **Standard:** [WordPress plugin standard](https://github.com/haydenoneill/personal-workspace/blob/main/docs/wordpress-plugin-standard.md)
- **Slug:** `honeill-visitor-city-detection` · [WordPress.org](https://wordpress.org/plugins/honeill-visitor-city-detection/)

## Problem

Visitor Country Detection (VCD) tells a site which country a visitor is in. Sites often want to go further: show the nearest branch, local opening times, a region-specific offer or a pre-filled county in a form. MaxMind's free GeoLite City database has that data, but VCD only downloads the Country database, and changing VCD itself would put every site that already depends on it at risk.

## Users

- **Site owners and editors:** want to show or hide content by region or city and show local details without writing code.
- **Developers (of agency themes and starter themes):** want stable PHP functions, filters and REST fields for city-level data, alongside VCD's existing ones.
- **Visitors:** get more relevant content, without being tracked or identified.

## Comparable products

- **GeoTargetingWP / Geotargeting Pro** (paid): city and region rules, shortcodes. Often require their own API service.
- **IP2Location / GeoIP Detection** plugins: broad data, but heavy settings screens and little help with the licence rules.
- **Cloudflare headers:** free city headers (`cf-ipcity`) via a Transform Rule, but only on Cloudflare and with no accuracy radius.
- **This add-on:** builds on VCD's download, licence-enforcement and Cloudflare handling, adds nothing to sites that don't install it, and is honest about precision.

## Learning objectives

- Designing an add-on against another plugin's public API (`Requires Plugins`, additive filters, contract tests).
- Working with geospatial data and its uncertainty (accuracy radius, great-circle distance).
- Cache-safe personalisation (rendering through REST so page caches don't serve one visitor's city to another).

## Dependency on VCD

| ID | Requirement | Acceptance criteria | Priority |
|---|---|---|---|
| D1 | VCD (1.6.1+) adds an `honeill_visitor_country_detection_edition` filter | Given VCD without the add-on, when it downloads, then it fetches `GeoLite2-Country` exactly as 1.5.1 does (contract test) | Must |
| D2 | The add-on switches VCD to `GeoLite2-City` | Given both plugins active and a valid key, when the add-on is enabled, then VCD downloads the City database and all VCD functions, filters and REST fields return the same values as before | Must |
| D3 | Safe fallback | Given a failed City download, then VCD keeps the existing database and logs a warning; country detection never stops | Must |
| D4 | Clean removal | Given the add-on is deactivated, then VCD returns to the Country database at its next update and deletes the City file (MaxMind EULA) | Must |
| D5 | Declared dependency | The add-on header has `Requires Plugins: honeill-visitor-country-detection`; activating without VCD shows WordPress's dependency notice, not an error | Must |

## Functional requirements (MVP)

| ID | Requirement | Acceptance criteria | Priority |
|---|---|---|---|
| F1 | City lookup function | `honeill_visitor_city_detection_lookup($ip)` returns city, region (name and ISO code), postcode, latitude, longitude, accuracy radius (km) and time zone, or nulls when unknown | Must |
| F2 | Current visitor | `honeill_visitor_city_detection_visitor()` returns F1 for the current visitor, using VCD's IP resolution and cache | Must |
| F3 | Filters | `honeill_visitor_city_detection_city`, `_region`, `_postcode`, `_time_zone`, `_coordinates` filters, mirroring VCD's style | Must |
| F4 | REST | The add-on registers its own route, `GET /wp-json/honeill-visitor-city-detection/v1/location`, returning VCD's country fields plus the city fields; uncached (`Cache-Control: no-store`). VCD's route is unchanged | Must |
| F5 | Show for location block and shortcode | Given an editor picks countries, regions or cities to show or hide for, when a page is served from a page cache, then the right content still appears for each visitor (rendered via REST) and a fallback shows while it loads or if JS is off | Must |
| F6 | Nearest location | Given locations (name, address, link, coordinates; opening hours come with F7) stored as a private custom post type with WordPress's own list and edit screens, then the block shows the nearest one, measured from the visitor's accuracy circle; "nearest" is not claimed when the radius is larger than the distance between options | Should |
| F7 | Local time (0.2.0) | A greeting or local time uses the visitor's browser time zone (more accurate than IP data, and needs no lookup); each location shows "open now" from its opening hours in the site's time zone | Should |
| F8 | Form pre-fill (0.2.0) | Populate country and region fields in Fluent Forms (and Gravity Forms if present) as editable defaults, never hidden | Could |
| F9 | Cloudflare | When Cloudflare city headers are present and enabled, use them in place of the database, as VCD does for country | Should |
| F10 | Test lookup | The settings screen looks up any IP and shows all fields, including the radius, for checking the setup | Must |
| F11 | WP-CLI | `wp honeill-city lookup <ip>` and `status` | Should |
| F12 | Tracking | Optional consent-aware `vcd_location_variant_shown` dataLayer event when F5 shows a variant (region or city label only) | Should |

## Non-functional requirements

- **Standard:** meets every item in the WordPress plugin standard checklist.
- **Privacy (UK GDPR and MaxMind EULA):** nothing is stored about visitors; caching uses VCD's salted key. Coordinates are never shown without the accuracy radius and a note that they describe an area. No feature plots or lists individual visitors. Privacy policy text explains city-level processing.
- **Performance:** a lookup adds under 5 ms on a warm cache; the City database download checks free disk space first and shows its size in settings.
- **Accessibility:** WCAG 2.2 AA. Location-dependent changes never move focus; the Nearest location block announces how it sorted the list through a polite status message. Show for location content is revealed in place, without an announcement, as it's part of the page rather than a status update.
- **Compatibility:** WordPress 6.5+ (for `Requires Plugins`), PHP 7.4+ to match VCD, multisite.
- **Reliability:** VCD's behaviour without the add-on is protected by contract tests in VCD's own CI.

## Out of scope

- Street-level or household-level location (forbidden by the MaxMind EULA).
- Storing visitor location history or analytics dashboards of visitor locations.
- Paid MaxMind GeoIP2 databases or web services.

## Resolved questions (2026-12-11)

1. **REST:** the add-on has its own route, so VCD stays untouched apart from the edition filter.
2. **Locations:** a private custom post type, so editors get WordPress's list, edit, search and bulk screens for free and it scales to many branches.
