# Honeill Visitor City Detection

An add-on for Honeill Visitor Country Detection (VCD 1.6.1+). VCD owns the MaxMind database; this plugin asks for the City edition through VCD's `honeill_visitor_country_detection_edition` filter and reads the extra fields.

- Read first: `README.md` (Public API, never renamed or removed in a minor release), `readme.txt`, `docs/requirements.md`, `docs/architecture.md`.
- Only VCD's public filters, actions and functions may be used. Never change VCD from this repository.
- Checks: `php tests/run.php && node tests/view.test.js` (CI also runs PHP 7.4 syntax, PHPCompatibility and Plugin Check).
- Front end: plain JS in `assets/view.js`, no build step. Pages may be cached, so the server never decides who sees what.
- Privacy: nothing stored about visitors; no IP addresses or locations in logs; coordinates are only shown with their accuracy radius (MaxMind EULA).
- `includes/logger.php` and `includes/telemetry.php` are shared across every Honeill plugin: change them from the telemetry project, not here.
- Style: match the existing code (no aligned `=`/`=>`), no explanatory comments that restate the code, British English in user-facing text.
- Releases: bump `Version:` and the constant in the main file, `Stable tag:` and the changelog in `readme.txt` in one PR; after merging, run `wp-release`.
