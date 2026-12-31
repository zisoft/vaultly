# AGENTS.md — Vaultly

Rules for AI agents working on this project. This file takes precedence, unless the user explicitly says otherwise.

## Project

- **Vaultly:** PHP web application hosted on a traditional web host (shared hosting, no dedicated server).
- **Stack:** PHP, MySQL, REST API (JSON), session-based login + API tokens.
- **Goal:** Runs without root access, systemd, or custom services. Everything must work through the web server (Apache/nginx) + PHP + MySQL.
- No **framework** and **no external dependencies** have been decided yet — do not introduce any without asking first.

## Environment / Host

- The web root is `public/`; the only entry point is `public/index.php`. Everything else lives outside the web root (`src/`, `config/`, `database/`).
- PHP version: local dev = **8.6.1** (Homebrew, verified 2026-12-25); production host: verify (panel/phpinfo) before writing production code and record it here. Minimum: **8.2+**.
- Do not assume CLI cron jobs, Composer updates on the host, or write access outside defined directories — ask instead of guessing.
- Configuration (DB credentials, secrets) **only** via a non-committed config file or environment variables, never hardcoded. Commit `*.example` templates.

## Directory structure

```
vaultly/
├── AGENTS.md
├── SPEC.md                # Requirements (if present, read first)
├── public/                # Web root
│   ├── index.php          # Single entry point (router)
│   └── .htaccess          # Rewrite rules (Apache)
├── src/                   # Application code (not web-accessible)
├── config/                # Configuration (never commit secrets)
├── database/
│   └── schema.sql         # MySQL schema (single source of truth)
└── storage/               # Uploads / logs, not web-accessible
```

## Database (MySQL)

- **PDO with prepared statements only** — never concatenate strings into SQL.
- Engine `InnoDB`, charset `utf8mb4`, explicit primary keys and sensible indexes (especially on foreign keys and token hashes).
- Any schema change must be reflected in `database/schema.sql`; no silent divergence between code and schema.
- Use transactions where consistency matters (e.g. login flows, token creation).

## REST API

- Base path: `/api/v1/...`, responses strictly JSON (`Content-Type: application/json; charset=utf-8`).
- Semantic status codes: `200` OK, `201` Created, `400` invalid input, `401` unauthenticated, `403` forbidden, `404` not found, `409` conflict (e.g. duplicate username), `500` server error.
- Uniform error format: `{"error": {"code": "...", "message": "..."}}` — never leak stack traces, SQL errors, or paths to clients.
- Validate all input (type, length, format) and report problems with `400` instead of failing silently.
- Version changes only via a new path version (`/api/v2/...`); never silently break old versions.

## Authentication

### Login (session)

- Passwords only via `password_hash()` / `password_verify()` (`PASSWORD_DEFAULT`) — never hash them yourself, never store them in plain text.
- Session cookie: `HttpOnly`, `SameSite=Lax` (or `Strict`), `Secure` when HTTPS is active; regenerate the session ID after login (`session_regenerate_id(true)`).
- Brute-force protection: at least a simple delay / rate limit on login endpoints.
- State-changing session endpoints: verify a CSRF token.

### API tokens

- Generate tokens randomly (at least 256 bits, `random_bytes()`), store **only the hash** in the DB, and show the plain text exactly once at creation.
- Transmit as `Authorization: Bearer <token>`; accept tokens only over HTTPS.
- Tokens have an expiry date; revoking deletes the token outright. Invalid or expired tokens → `401`.
- Tokens belong to a user — always verify ownership on endpoints (never expose other users' data).

## Security (non-negotiable)

- Enforce HTTPS where the host supports it (redirect + `Strict-Transport-Security`).
- Escape output (`htmlspecialchars`), validate input, restrict uploads to `storage/` with type and size checks.
- No secrets, passwords, or tokens in code, commits, or error messages.
- Log errors generically in production; never display them.

## Code style

- `declare(strict_types=1);`, type hints, PSR-12-like formatting.
- Small, focused functions; one responsibility per class/file.
- No shortcuts that weaken security, validation, or error handling.
- Comments only for *why*, not *what*.

## Releases & schema updates

- v1 ships as a zip (unpacked on the host, first-run installer creates the
  schema). No migrations exist yet — `database/schema.sql` is the single
  source of truth and is only applied on fresh installs.
- **Future schema changes must use versioned migration files**, not ad-hoc
  `ALTER` blocks: `database/migrations/001_initial.sql` (frozen copy of the
  v1 schema), then one numbered file per change (`002_...sql`), each applied
  once and recorded in a `schema_migrations` table.
- A migration runner (`scripts/migrate.php`, `make migrate`) applies only
  pending files, in order, recording each in `schema_migrations`. MySQL DDL
  commits implicitly, so migrations are not transactional: files must be
  idempotent (guarded `CREATE TABLE IF NOT EXISTS` / `information_schema`
  checks). Releases ship the migrations folder; updating = upload new
  version, run the runner.
- Never edit an already-applied migration file.

## Working method

1. Before coding: read `SPEC.md` if it exists. If it is missing or something is unclear → ask first, then implement.
2. One feature/slice per step: implement → verify → commit.
3. Verify: `php -l` on changed files; test endpoints with `curl` against a local/staging instance.
4. Introduce new dependencies, frameworks, or host assumptions only after asking.
5. Update this file once the host and stack are fixed (PHP version, web server type, cron availability).
