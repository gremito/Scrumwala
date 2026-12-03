# Implementation Plan: AI development foundation

**Branch**: `feat/ai-sdk-setup` | **Spec**: `specs/002-ai-sdk-setup/spec.md`

## Technical context

PHP 8.6 / Laravel 13.45 (Docker only). `laravel/ai` v1.x requires `illuminate/* ^12|^13`, PHP ^8.3;
`laravel/boost` v2.x requires Laravel ^12.41.1|^13, PHP ^8.2 — both verified with `composer show -a` on 2026-12-03.

## Approach

1. `composer require laravel/ai` and `composer require --dev laravel/boost` inside the container (no `composer update`).
2. `php artisan vendor:publish` for laravel/ai config + migrations (new migration files only; append-only rule kept).
3. `php artisan boost:install` with MCP + skills only (no guidelines) — writes `.mcp.json` entry and `boost.json`.
4. `.env.example`: provider key placeholders (empty values).
5. Sample: `App\Ai\Agents\IssueSummarizer` (Agent + Promptable), stateless; test with `IssueSummarizer::fake()`.
6. Migrate dev DB and test DB (tests use RefreshDatabase/migrations as already configured).

## Constitution / rules check

- New dependency → registered in `docs/ai/oss-registry.md` (Boost moves Deferred → Adopted).
- Protected files touched with human confirmation: `.mcp.json`, `AGENTS.md` (pointer only), `database/migrations/` (new files).
- No secrets: `.env` untouched; `.env.example` gets empty values.
- Sample does not log user data.

## Risks

- Boost MCP exposes DB query/tinker-like tools to agents on the dev DB only (dev dependency, local container).
- laravel/ai pulls new transitive packages; `composer audit` must stay clean.
