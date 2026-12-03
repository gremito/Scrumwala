# Multi-agent collaboration

Read when: more than one agent/session works on the repo, or you hand work over.

## Available agents (verified 2026-12-03 on the maintainer's Mac)

| Agent | Version | Reads | Project config |
|---|---|---|---|
| Claude Code | 2.1.326 | `CLAUDE.md` → imports `AGENTS.md`; skills `.claude/skills/`; MCP `.mcp.json` | `.claude/settings.json` (permissions, guard hook, Superpowers) |
| Codex CLI | 0.164.0 | `AGENTS.md` (hierarchical, ≤32 KiB total); skills `.agents/skills/` | `.codex/config.toml` (trusted projects only) |
| OpenCode | 2.1.4 | `AGENTS.md`, Agent Skills | none (uses AGENTS.md) |

Don't claim to have run an agent or subagent that isn't available in your environment.

## Roles (activate only what the track needs)

| Role | When | Typical owner |
|---|---|---|
| Planner (spec, tasks) | Standard/Critical | Claude Code session A |
| Architect (plan, ADR) | Critical, cross-cutting | session A or human |
| Developer (TDD) | all | session A (worktree) |
| Reviewer | Standard/Critical | **different** session or agent (e.g. Codex `/review` when Claude wrote it, or vice versa) |
| QA (exploratory) | UI changes | any session with Playwright MCP |
| Security reviewer | Critical | separate session using `security-and-hardening` |
| DevOps / SRE | CI, Docker, ops docs | session with `ci-cd-and-automation` / `shipping-and-launch` |

## Rules

1. **Handover only through artifacts**: `specs/NNN-*/{spec,plan,tasks}.md`, the git branch/diff, `scripts/verify.sh`
   output, PR description. Never rely on another agent's chat context.
2. **Reviewer independence**: the reviewer starts a fresh session, reads spec + diff, and does not see the author's
   reasoning. Reviewer output is advisory; CI gates and the human decide.
3. **Parallel work** uses git worktrees: `git worktree add ../scrumwala-<task> -b <type>/<task>`; one branch per agent;
   declare the files/directories you own in the PR/tasks. Two agents never edit the same file concurrently. Note: each
   worktree runs its own Docker stack — use a distinct project name and port
   (`COMPOSE_PROJECT_NAME=sw-<task>` and edit the port mapping locally) or run tests only (`docker compose run --rm`).
4. **Shared files** (`AGENTS.md`, `composer.*`, `routes.php`, migrations, `.github/`) are edited by one agent at a time; others rebase.
5. Conflicts: rebase onto `master`, re-run `scripts/verify.sh`; never resolve by discarding someone else's changes.
6. Stop and ask the human when two sources of truth disagree (spec vs code vs AGENTS.md).
