# Honeill Visitor City Detection

An add-on for Honeill Visitor Country Detection (VCD 1.10.0+). VCD owns the MaxMind database; this plugin asks for the City edition through VCD's `honeill_vcd_edition` filter and reads the extra fields. One of five Honeill plugins built to the same standard (workspace `docs/wordpress-plugin-standard.md`; naming, layout and help are §8 and ADR 0013).

- Read first: `README.md` (Public API, never renamed or removed in a minor release), `readme.txt`, `docs/requirements.md`, `docs/architecture.md`.
- Documents: `README.md`, `readme.txt`, the Help tab, `docs/architecture.md` and this file keep the layout every Honeill plugin uses (standard §8.3 to §8.5). Update them in the same change as the code they describe.
- Names: `honeill_city_` for every code name (functions, options, hooks, nonce and admin-post actions), `Honeill_City_` / `HONEILL_CITY_` for classes and constants, `honeill-city-` for CSS, HTML ids and handles, `honeillCity` in JavaScript. The slug `honeill-visitor-city-detection` stays for the text domain and REST namespace; blocks are `honeill-city/…`, the shortcode is `honeill_location`, the post type `honeill_city_loc`, WP-CLI `wp honeill-city`.
- Only VCD's public filters, actions and functions may be used (the `honeill_vcd_` names in its README). Never change VCD from this repository.
- Layout: a short main file, one area per file in `includes/`, CSS and JS in `assets/`, blocks in `blocks/`. No inline CSS or JS beyond small data, and no file over about 800 lines.
- Shared files: `includes/logger.php`, `includes/telemetry.php`, `includes/upgrade.php`, `tests/upgrade.php` and `tests/telemetry.php` are the same in every Honeill plugin apart from the prefix. Change them in all five together, never here alone.
- Admin forms: capability check, `check_admin_referer()`, sanitise, act, notice, `wp_safe_redirect()`, exit. Print nonces with `honeill_city_nonce_field()` and give submit buttons a unique `honeill-city-…` id, so ids never repeat on the shared screen.
- Help: this add-on has no screen of its own, so its help is added to VCD's Help tab in `includes/help.php` (the `honeill_vcd_help_sections` filter). Anything a site owner could get stuck on gets an entry there; code samples and WP-CLI live there only.
- Front end: plain JS in `assets/view.js`, no build step. Pages may be cached, so the server never decides who sees what.
- Privacy: nothing stored about visitors; no IP addresses or locations in logs; coordinates are only shown with their accuracy radius (MaxMind EULA).
- Stored names: add an option, cron hook or transient to `uninstall.php` when you add it. Renaming one needs an entry in `honeill_city_renamed()` in `includes/upgrade.php`.
- Checks: `php tests/run.php && node tests/view.test.js` (CI also runs PHP 7.4 syntax, PHPCompatibility and Plugin Check). PHP 7.4 syntax only.
- Style: match the existing code and `.editorconfig` (4 spaces in PHP and CSS, tabs in JS, no `=` or `=>` lined up in columns), no comments that restate the code, British English in user-facing text, every string translatable with the `honeill-visitor-city-detection` text domain.
- Releases: bump `Version:` and `HONEILL_CITY_VERSION` in the main file, `Stable tag:` and the changelog in `readme.txt` in one PR; after merging, Hayden runs `wp-release`. Release VCD first when both change.
