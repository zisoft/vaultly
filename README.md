# Vaultly

A personal bookmark manager for PHP + MySQL, designed to run on ordinary shared
web hosting.

## Why Vaultly?

Most popular self-hosted bookmark managers (e.g. [Linkding](https://linkding.link),
Shiori, Wallabag) ship as Docker containers. That works great on a VPS you own,
but many webhosting providers — the kind most people actually have — do not allow
Docker at all. They offer PHP, a MySQL/MariaDB database, and nothing else.

Vaultly is my answer to that: a dependency-free PHP application that runs on any
host with PHP 8.2+ and MySQL, installed by unzipping a file and opening a setup
page in the browser. No Composer, no build step, no cron jobs, no custom services.

It was **heavily inspired by [Linkding](https://linkding.link)** (by Simon
Sissbruecker) — the layout, bundles, auto-tagging, sharing model and many of the
settings borrow directly from it. If you have a Docker-capable server, please
consider Linkding first; Vaultly exists for everyone else.

## Features

- **Bookmarks** — save URLs with title, description, notes and tags; mark as
  read/unread; archive instead of deleting; duplicate URLs blocked per user
- **Bundles** — saved filter sets (search terms, tag rules, read/shared state,
  sort order) with a live preview, reordered by ↑/↓ buttons
- **Search suggestions** — a popup under the search input with recent searches
  and matching bookmarks (keyboard navigable); the tags input autocompletes
  from your existing tags, per comma-separated token
- **Tags** — per-user tag ownership, manage/merge/rename page, optional
  alphabetical grouping, strict/lax tag search
- **Import / Export** — Netscape HTML format (Chrome, Firefox, Linkding),
  preserving dates, read state (`TOREAD`), tags and descriptions; `PRIVATE`
  round-trips with share state
- **Auto tagging** — URL-pattern rules stored in settings, applied on creation
  and import
- **Sharing** — per-bookmark public share links (hash-only tokens), a public
  `/shared` listing, and per-user toggles for sharing, public sharing, and
  unread/shared-by-default creation
- **Bulk edit** — select multiple bookmarks and archive, unarchive, delete,
  mark read/unread, refresh title/description/favicon, or add/remove tags
- **Favicons** — fetched and cached locally per user, in the background so
  pages never block on missing icons; three modes in Settings: local cache
  (default), local cache with DuckDuckGo fallback, or none
- **Bookmarklet** — a draggable browser button (in Settings) that opens the
  add form prefilled from the current page, with title/description detected
  on the server or in the browser; the window closes itself after saving
- **Responsive** — mobile layout with a drawer sidebar, compact header, and
  touch-sized controls
- **REST API** (`/api/...`, Linkding-compatible) — `Token`/`Bearer` auth,
  list envelopes, bookmarks/tags/bundles CRUD, check endpoint, archive actions,
  and a user profile endpoint. Because the API follows Linkding's contract,
  Linkding-compatible browser extensions work with Vaultly too — including
  [linkding-safari](https://github.com/zisoft/linkding-safari) for Safari
- **Accounts** — session login with CSRF protection and brute-force throttling;
  no public self-registration, admins create accounts. Sessions live in MySQL
  with a 30-day sliding expiry, and a password change locks out other devices
- **Settings** — themes (auto/light/dark), date format, description layout,
  per-user items per page, sticky pagination, collapsible side panel, etc.
- **First-run installer** — a setup wizard that creates the database schema and
  the first admin account

## Requirements

- PHP 8.2+ (with `pdo_mysql`)
- MySQL 8 or MariaDB 10.4+ (InnoDB, `utf8mb4`)
- Apache with `mod_rewrite`, or nginx with try-files fallback to `index.php`
- HTTPS strongly recommended (the app enforces it where the host supports it)

## Installation

1. Download the release zip and unpack it into a directory **outside** your web
   root's parent (e.g. `~/vaultly`), so only the `public/` folder is reachable.
2. Point your domain/subdomain's document root at `public/`.
3. Create an empty database and a database user in your hosting panel (the
   usual first step on shared hosts).
4. Open the site in your browser — since no `.env` exists yet, you are taken to
   the installer. Enter the base URL, the database credentials, and create the
   first admin account. The installer verifies the connection, creates the
   schema, and redirects you to the login page.
5. Log in and import your existing bookmarks from Settings → Import.

### Upgrading an existing install

Unpack the new release over the old files (`.env` and `storage/` survive a
plain overwrite), then apply pending schema changes:

```sh
php scripts/migrate.php   # or: make migrate
```

Migrations live in `database/migrations/` and are applied once each, in
order, recorded in a `schema_migrations` table. Fresh installs get the full
schema from the installer and need no migration run.

### Apache

The shipped `public/.htaccess` rewrites all requests to `index.php`. If your
host uses nginx, use this in the server block:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

## Development

```sh
# Local database (macOS/Homebrew)
make db-start
# Apply the schema (reads credentials from ./.env)
make db-schema
# Run the dev server at http://localhost:8080
make serve
# Lint all PHP files
make lint
# Run the assert-based self-test (validate, SSRF guard, import/export)
make test
# Build a release zip into dist/
make package
```

Create an admin account from the CLI:

```sh
ADMIN_PASSWORD='pick-a-strong-password' php scripts/create-admin.php admin
```

Configuration lives in a non-committed `.env` file (see `.env.example`):

```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=vaultly
DB_USER=vaultly
DB_PASS=change-me
APP_ENV=local
APP_URL=http://localhost:8080
```

## REST API

The API follows [Linkding's API](https://linkding.link/api/) closely, so
clients written for Linkding mostly work unchanged. Endpoints live under
`/api/v1/...`; the unversioned form `/api/...` is an identical alias, and
trailing slashes are accepted.

Create a token in Settings → API tokens (shown exactly once). Pass it as
`Authorization: Token <token>` (or `Bearer <token>` — both are accepted):

```sh
curl -H "Authorization: Token $TOKEN" http://localhost:8080/api/bookmarks/
```

List responses use the envelope `{count, next, previous, results}` with
`?limit=` (default 100) and `?offset=` pagination. Bookmark resources carry
both Vaultly's fields (`is_read`, `tags`, `created_at`, `updated_at`) and
Linkding's (`unread`, `tag_names`, `date_added`, `date_modified`); input
accepts either spelling.

**Endpoints**

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/bookmarks/` | List (filters below) |
| GET | `/api/bookmarks/archived/` | List archived only |
| GET | `/api/bookmarks/check/?url={url}` | `{bookmark, metadata, auto_tags}` — `bookmark` is `null` when not saved |
| GET | `/api/bookmarks/{id}/` | Retrieve |
| POST | `/api/bookmarks/` | Create (see below) |
| PUT, PATCH | `/api/bookmarks/{id}/` | Update (PUT requires `url`) |
| POST | `/api/bookmarks/{id}/archive/` , `…/unarchive/` | Archive / unarchive |
| DELETE | `/api/bookmarks/{id}/` | Delete |
| GET, POST | `/api/tags/`, `/api/tags/{id}/` | Tag list / create / retrieve / delete |
| GET, POST | `/api/bundles/`, `/api/bundles/{id}/` | Bundle CRUD (`name`, `search`, `any_tags`, `all_tags`, `excluded_tags`, `order`) |
| GET | `/api/user/profile/` | User preferences |
| GET | `/api/health` | Liveness check |

**List filters:** `q` (search phrase), `tag`, `is_read=0|1`, `shared=all|shared|not_shared`,
`sort=newest|oldest|title`, `archived=active|archived|all`, `untagged=1`,
`added_since` / `modified_since` (ISO 8601), `bundle={id}` (apply a bundle's
filter criteria).

**Create a bookmark** (`POST /api/bookmarks/`, JSON — only `url` is required):

```sh
curl -X POST http://localhost:8080/api/bookmarks/ \
  -H "Authorization: Token $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "url": "https://example.com/article",
    "title": "An interesting article",
    "description": "Optional summary",
    "notes": "Optional private notes",
    "unread": false,
    "shared": false,
    "tag_names": ["reading", "tech"]
  }'
```

Like Linkding, posting a URL that is already saved silently updates the
existing bookmark instead of erroring (use `/check` first if you want to
distinguish). If `title` or `description` is missing, metadata is scraped
from the website unless `?disable_scraping=1` is passed. `shared: true`
creates a public share link (if sharing is enabled). Responses: `201` when
created, `200` when an existing bookmark was updated, `400` for invalid input.

Errors use the shape `{"error": {"code": "...", "message": "..."}}` with
semantic status codes (`400`, `401`, `403`, `404`, `409`, `500`).

## Browser extensions

Because the REST API follows [Linkding's API](https://linkding.link/api/),
any browser extension built for Linkding works with Vaultly unchanged —
just point it at your Vaultly instance and use an API token from
Settings → API tokens.

- **Safari:** [linkding-safari](https://github.com/zisoft/linkding-safari)
  — save the current page to Vaultly from the Safari toolbar.
- **Chrome / Firefox / Edge:** use any Linkding extension from the browser
  extension store and set the server URL to your Vaultly install.

If you build an extension for Vaultly, please open an issue — it will be
listed here.

## Security notes

- Passwords are stored with `password_hash()`; API tokens and share links are
  stored only as SHA-256 hashes
- All SQL goes through PDO prepared statements; all user input is validated
- Outbound fetches (metadata/favicon) are SSRF-guarded: http/https only,
  public IPs only, with size and time limits
- Sessions use `HttpOnly`, `SameSite=Lax`, `Secure` cookies, regenerate the
  session ID on login, and are stored in MySQL with a 30-day sliding expiry;
  changing a password invalidates all other sessions and API tokens

## Project layout

```
vaultly/
├── public/          # Web root: index.php (single entry point), assets/
├── src/             # Application code (repositories, views, fetchers)
├── database/        # schema.sql (single source of truth)
├── scripts/         # CLI helpers (create-admin, self-test, packaging)
├── storage/         # Locally cached favicons
└── .env.example     # Configuration template
```

## License

MIT — see [LICENSE](LICENSE). Free to use, modify and redistribute, with or
without attribution. (Linkding itself is also MIT-licensed; Vaultly is an
independent implementation, not a port of its code.)
