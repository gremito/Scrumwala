# Feature Specification: AI development foundation (laravel/boost + laravel/ai)

**Feature Branch**: `feat/ai-sdk-setup`

**Created**: 2026-12-03

**Status**: Draft (Standard track — light spec agreed with the owner)

**Input**: Owner request: "Install laravel/boost (dev) and laravel/ai, run their install commands, add AI provider
key placeholders, and add one minimal laravel/ai sample with a faked test so AI features can be built next."

Owner decisions (2026-12-03): keys go to `.env.example` only (`.env` stays untouched by agents); Boost installs the
MCP server + skills only, **no** guideline block in `AGENTS.md`/`CLAUDE.md`; laravel/ai conversation migrations are
published and run on the dev and test databases.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Developers get Laravel-aware agent tooling (Priority: P1)

A developer opening the repo with Claude Code/Codex gets the `laravel-boost` MCP server (app info, docs search, schema,
logs) alongside the existing Playwright MCP, without the project's agent rules being rewritten.

**Acceptance Scenarios**:

1. **Given** the dev container, **When** `php artisan boost:mcp` is started by the agent, **Then** it answers MCP requests.
2. **Given** the install, **Then** `AGENTS.md` and `CLAUDE.md` are unchanged except for a short pointer to Boost.
3. **Given** a production install (`composer install --no-dev`), **Then** Boost is absent (dev dependency).

### User Story 2 - The app can call an AI provider through laravel/ai (Priority: P1)

Code can call a small agent class that summarises an issue's text; provider and keys come from environment variables.

**Acceptance Scenarios**:

1. **Given** the agent is faked, **When** the sample is prompted with an issue text, **Then** it returns the faked text
   and the prompt contains the issue text.
2. **Given** no API keys configured, **Then** the test suite still passes (no network calls in tests).
3. **Given** `config/ai.php`, **Then** each provider's `key` reads its `*_API_KEY` env var and the default provider is
   env-configurable.

### Edge Cases

- Missing API key at runtime → the provider call fails; no key value is ever logged or committed.
- Issue text is user data: the sample must not log prompts or responses.

## Requirements *(mandatory)*

- **FR-001**: `laravel/boost` installed as `require-dev`; `laravel/ai` as `require`; versions locked in `composer.lock`.
- **FR-002**: `.env.example` lists empty `OPENAI_API_KEY`, `ANTHROPIC_API_KEY`, `GEMINI_API_KEY` (+ default provider).
- **FR-003**: One sample agent in `app/Ai/Agents/` with a feature/unit test using laravel/ai's fake.
- **FR-004**: Packages registered in `docs/ai/oss-registry.md`; README/AGENTS.md pointer updated.
- **FR-005**: No real provider is called by tests or CI.

## Success Criteria

- `php artisan test` green with the new test; `scripts/verify.sh` green.
