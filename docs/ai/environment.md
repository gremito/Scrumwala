# AI-native development environment

Read when: setting up a machine, updating/removing agent tooling, or onboarding an agent. Decision record:
`docs/architecture/adr/0001-ai-native-development-environment.md`. Tool versions: `docs/ai/oss-registry.md`.

## Layout

```
AGENTS.md                 shared agent rules (source of truth) — Codex/OpenCode read it directly
CLAUDE.md                 "@AGENTS.md" + Claude-only notes
DESIGN.md                 UI design system
.claude/settings.json     Claude: permissions (deny/ask/allow), PreToolUse guard hook, Superpowers enabled, telemetry off
.claude/hooks/guard.sh    technical backstop for prohibited actions (tests: scripts/test-guard-hook.sh)
.claude/skills/           speckit-* (generated) + symlinks → .agents/skills/<agent-skill>
.agents/skills/           Codex skills: speckit-* (generated) + canonical agent-skills copies
skills-lock.json          agent-skills source/ref/commit/hash
.specify/                 Spec Kit templates, scripts, constitution (.specify/memory/constitution.md)
specs/                    created by /speckit-specify per feature
.mcp.json / .codex/config.toml   Playwright MCP (same pin) · Codex sandbox settings
compose.yaml, docker/    PHP 8.6 + MariaDB 13.1 dev/test stack, test DB init (also used by CI)
e2e/                      Playwright + axe smoke tests (own package.json/lock)
scripts/                  setup-ai, verify-ai, update-ai, uninstall-ai, verify, test-guard-hook, ai-pins.sh
.github/                  CI (ci.yml, nightly.yml), PR template, CODEOWNERS
```

## New machine

Prereqs: Docker (compose v2), git, jq, Node ≥ 22.20, `uv` (only for Spec Kit updates), Claude Code and/or Codex.

```bash
git clone <repo> && cd Scrumwala
scripts/setup-ai.sh --e2e
claude            # approve the "playwright" MCP server once; Superpowers prompt (project-enabled) → accept
codex             # trust the project once so .codex/config.toml applies
scripts/verify-ai.sh && scripts/verify.sh
```

## Using it day to day

- Ask the agent for work in plain language; it picks Fast/Standard/Critical from AGENTS.md.
- Standard/Critical: `/speckit-specify <what and why>` → review/approve `spec.md` → `/speckit-plan` → `/speckit-tasks` →
  implement (Superpowers TDD) → `scripts/verify.sh` → review in a **new** session (`/code-review` or Codex `/review`).
- UI QA: `docker compose up -d --wait`, migrate, then ask the agent to explore with Playwright MCP.

## Update / rollback / uninstall

| Action | Command |
|---|---|
| See what's new upstream | `scripts/update-ai.sh check` |
| Spec Kit | `scripts/update-ai.sh speckit vX.Y.Z` then update `SPECKIT_REF` in `scripts/ai-pins.sh` |
| agent-skills | edit `AGENT_SKILLS_REF`/`AGENT_SKILLS` in `scripts/ai-pins.sh` → `scripts/update-ai.sh skills` |
| Superpowers | `scripts/update-ai.sh superpowers` |
| Playwright MCP | change the version in `.mcp.json`, `.codex/config.toml`, `scripts/ai-pins.sh` |
| CI actions / images | Renovate PRs (after installing the app) or manual SHA/digest bump |
| Rollback | every update is an uncommitted diff → `git restore <paths>` (or `git revert <commit>` after merge), then `scripts/setup-ai.sh` |
| Uninstall agent tooling | `scripts/uninstall-ai.sh --yes` (keeps app, Docker, tests, CI, docs) |

Always read the diff of an update before committing — skills and hooks are code that runs with the agent's permissions.

## Agent compatibility

| | Claude Code 2.1.326 | Codex 0.164.0 | OpenCode 2.1.4 |
|---|---|---|---|
| Rules | `CLAUDE.md` → `@AGENTS.md` | `AGENTS.md` (hierarchical; ≤32 KiB) | `AGENTS.md` |
| Spec Kit | `/speckit-*` (`.claude/skills`) | `$speckit-*` (`.agents/skills`) | via `.agents/skills` (not verified) |
| agent-skills | `.claude/skills` symlinks | `.agents/skills` | `.agents/skills` (not verified) |
| Superpowers | project plugin | optional user install | — |
| Guard rails | permissions + hook | sandbox `workspace-write`, no network, approvals on request | its own permission prompts |
| MCP | `.mcp.json` | `.codex/config.toml` | not configured |

Only one root `AGENTS.md` is used: the repo is a single app, so nested AGENTS.md files would add no rules that aren't
already path-specific in the linked docs. Add `e2e/AGENTS.md` etc. only if a sub-tree gains its own rules.
