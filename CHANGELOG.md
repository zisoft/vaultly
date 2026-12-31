# Changelog

All notable changes to Vaultly are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/), and Vaultly uses
[Semantic Versioning](https://semver.org/).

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
