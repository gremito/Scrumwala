---
description: "Task list for the AI development foundation (laravel/boost + laravel/ai)"
---

# Tasks: AI development foundation

**Input**: `specs/002-ai-sdk-setup/` (spec.md, plan.md)

## Phase 1: Setup

- [x] T001 `composer require laravel/ai` (container) → composer.json, composer.lock
- [x] T002 `composer require --dev laravel/boost` (container) → composer.json, composer.lock
- [x] T003 Publish laravel/ai config + migrations; verify env bindings in config/ai.php
- [x] T004 `boost:install` (MCP + skills, no guidelines) → .mcp.json, boost.json, skills
- [x] T005 Add provider key placeholders to .env.example

## Phase 2: User Story 2 — sample agent (TDD)

- [x] T006 [US2] Write failing test tests/Feature/Ai/IssueSummarizerTest.php using `IssueSummarizer::fake()`
- [x] T007 [US2] Implement app/Ai/Agents/IssueSummarizer.php until the test passes

## Phase 3: Verify & docs

- [x] T008 Run migrations on dev DB; run `php artisan test`, `composer audit`, `scripts/verify.sh`
- [x] T009 Update docs/ai/oss-registry.md, README.md, AGENTS.md pointer
