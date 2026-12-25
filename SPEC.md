# Vaultly — SPEC

Status: Draft (v0.1) — living document, changes possible.

## Goal

A personal bookmark manager as a PHP web application: save URLs with metadata,
organize them with tags, track which ones have been read, and access the data
from outside via a REST API.

## Users

- **Normal user:** manages their own private bookmark collection.
- **Admin:** manages user accounts; never sees other users' bookmarks.
- No public self-registration — only an admin creates accounts.

## Must (MVP)

- [ ] Web application in PHP with CSS styling (no frontend framework decided).
- [ ] Store data in MySQL.
- [ ] Configuration via `.env` file: DB name, DB user, DB password
      (plus host/driver). `.env` is never committed; commit `.env.example`.
- [ ] Session-based login (see `AGENTS.md` for auth rules).
- [ ] User management: admin and normal users (distinct roles). Only admins
      create accounts; no self-registration.
- [ ] Bookmark CRUD (create, list, view, edit, delete).
- [ ] Bookmark fields: URL, title, description, notes, read/unread flag, tags.
- [ ] Filter bookmarks by read/unread state and by tag; search by text
      (title, description, URL).
- [ ] REST API for external access (`/api/v1/...`, JSON, Bearer API tokens).
- [ ] Users only ever see and modify their own bookmarks.
- [ ] Duplicate URLs are blocked per user (same URL twice for one user is
      rejected).
- [ ] Export/import of bookmarks in netscape HTML format.

## Should (later)

- Import/export (e.g. browser bookmark formats).
- Sharing bookmarks via public links.
- Richer search and sorting.

## Non-goals (MVP)

- Browser extension, mobile app, sync across devices.
- Public self-registration (admin-only account creation).
- Admin reading other users' bookmarks.

## Constraints

- Runs on shared web hosting: PHP 8.2+, MySQL (InnoDB, `utf8mb4`), no root,
  no custom services.
- Access to the database only via PDO with prepared statements.
- HTTPS enforced where the host supports it.
- SQLite: MySQL is priority 1 and the only target for the MVP. SQLite may be
  considered later, after the MySQL version works — do not design around
  dual-database support now.

## Data model (draft)

- `users`: id, username, password hash, role (`admin` / `user`), active flag,
  timestamps.
- `bookmarks`: id, `user_id` (owner), URL, title, description, notes,
  `is_read` flag, timestamps, unique (`user_id`, URL).
- `tags`: id, name.
- `bookmark_tags`: bookmark ↔ tag association (many-to-many).
- `api_tokens`: id, `user_id`, token hash, expiry, revocation flag.

## REST API (draft)

- `GET /api/v1/bookmarks` — list own bookmarks (filters: `tag`, `is_read`,
  `q` for text search).
- `POST /api/v1/bookmarks` — create.
- `GET /api/v1/bookmarks/{id}` — view one.
- `PATCH /api/v1/bookmarks/{id}` — edit (including toggling `is_read`).
- `DELETE /api/v1/bookmarks/{id}` — delete.
- Auth: `Authorization: Bearer <token>`. See `AGENTS.md` for status codes and
  error format.

## Acceptance criteria

- A user can log in, create a bookmark with all fields, and find it again via
  list, tag filter, read/unread filter, and text search.
- Editing a bookmark (incl. marking it read/unread) persists; deleting removes
  it.
- Saving the same URL twice for the same user is rejected (`409 Conflict`).
- User A cannot read, edit, or delete User B's bookmarks (via UI or API),
  including admins.
- An admin can create, list, and deactivate user accounts; a normal user
  cannot access user management. New accounts are created only by admins.
- The API returns the documented status codes and error format for valid,
  missing, and unauthorized requests.
- Changing DB credentials in `.env` is sufficient — no secrets in code.

## Open questions

None — all decisions are recorded above.
