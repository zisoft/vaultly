# Changelog

All notable changes to Vaultly are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/), and Vaultly uses
[Semantic Versioning](https://semver.org/).

## [1.7.1] — 2027-01-01

### Fixed

- Pagination on a bundle page no longer resets to the unfiltered `/bookmarks` list
- Edit and view pages return to the previously filtered list (bundle, tags, search) instead of the full list; saving an edit returns to the filtered list too
- The bundle back URL preserves user-selected tags and page when combining a bundle with tag narrowing

## [1.7.0] — 2027-01-01

### Changed

- The sidebar tag list now shows only tags of the currently displayed bookmarks (e.g. only the tags of a bundle's bookmarks), instead of all of the user's tags
- Clicking a tag narrows the current view further (AND semantics, multiple tags supported); selected tags appear at the top of the tag list in red with a `-` prefix, and clicking one removes it
- Entry tag links (`#tag`) preserve the current view (bundle, search, sort) instead of resetting to `/bookmarks`

## [1.6.0] — 2026-12-31

### Added

- About section at the bottom of Settings (version, GitHub, Changelog)
- `CHANGELOG.md` and a `Version` constant as the single source of truth for the release version
- Integration test suite (`scripts/integration-test.php`, `make integration`) covering CSRF handling and bundle PATCH field preservation

### Fixed

- Tag create/rename/merge no longer execute after a failed CSRF check
- Installer writes `.env` only after the schema and admin account succeed, and validates DSN components; the install form now has a CSRF token
- API bundle PATCH no longer wipes `is_read`/`shared`/`sort`
- SSRF guard resolves once and connects to the validated IP (DNS-rebinding resistant); relative redirects resolve correctly
- MySQL session time zone pinned to UTC (best effort) so token expiry and imported dates are consistent on non-UTC hosts
- `GROUP_CONCAT` truncation on MySQL (tag lists with many long tags)
- Tag suggestions are HTML-escaped in the script block; description/notes, token names, and bundle names have length caps (400 instead of 500)
- `save_default` no longer erases the read/unread default; `login_attempts` rows are pruned opportunistically

## [1.5.1] — 2026-12-31

### Fixed

- `.miss` favicon markers were served as icons instead of retrying, permanently hiding favicons
- JPEG favicons are now recognized (previously rejected)
- Protocol-relative icon URLs (`//host/...`) resolve correctly
- `isPublicHost()` falls back to `dns_get_record(DNS_A)` when `gethostbynamel()` fails
- `Auth::logout()` uses the `setcookie` options array with `SameSite=Lax`

### Added

- `scripts/check-favicon.php` diagnostic for favicon fetch failures

## [1.5.0] — 2026-12-30

### Added

- Background favicon fetching: placeholders first, then a time-boxed warm-up endpoint, so pages never block on missing icons
- Favicon modes in Settings: local cache (default), local cache with DuckDuckGo fallback, or none
- Database migrations (`database/migrations/`, `scripts/migrate.php`) for upgrading existing installs

### Fixed

- Favicon fetch tries all declared icons, raster first (sites with an SVG first icon now resolve)
- Bulk "Refresh from Website" also refreshes favicons
- PNG favicon fallbacks for Safari

## [1.4.1] — 2026-12-29

### Fixed

- `#tag` searches keep the typed query visible in the search input after submitting
- Stale suggestion state in the search popup could intercept Enter

### Changed

- Opening the site root (`/`) redirects to `/bookmarks` (logged in) or `/login` (logged out)

## [1.4.0] — 2026-12-28

### Added

- Search suggestion popup: recent searches and matching bookmarks, keyboard navigable
- Tag autocomplete, per comma-separated token, with arrow-key navigation
- Linkding-compatible API: `Token` auth, list envelopes, `unread`/`tag_names`/`date_added` fields, `/api/bookmarks/check/`, archive/unarchive actions, tags and bundles CRUD, user profile endpoint

## [1.3.0] — 2026-12-28

### Added

- MySQL-backed sessions (30 days, sliding)
- Numbered pagination with ellipsis
- Mobile header with hamburger menu

### Fixed

- Blank pages now log to `storage/php-errors.log` and show a generic 500 page
- `setcookie()` arity bug in session activity refresh

## [1.2.0] — 2026-12-27

### Added

- Bookmarklet (draggable Settings button, prefilled add form)
- Responsive/mobile layout

## [1.1.0] — 2026-12-27

### Added

- First-run web installer, release packaging (`make package`), production HTTPS/HSTS hardening

## [1.0.0] — 2026-12-26

First release: session login, admin user management, bookmark CRUD, Netscape import/export, REST API with tokens, public share links, bundles, tags management, archiving, bulk edit, and a Linkding-inspired GUI.
