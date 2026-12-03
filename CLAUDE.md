@AGENTS.md

## Claude Code specifics

- 言語: AGENTS.md §0 に従い、ユーザーへの応答・質問・報告はすべて**日本語**で行う（Respond to the user in Japanese）。

- Settings: `.claude/settings.json` (shared). Personal overrides go in `.claude/settings.local.json` (git-ignored) —
  never loosen the shared deny rules or remove the guard hook there.
- The PreToolUse hook `.claude/hooks/guard.sh` may deny or ask. A denial is a rule, not an obstacle: don't
  rephrase the command to slip past it — tell the user what you need and why.
- Superpowers is enabled at project scope. Its process skills run *inside* the Spec Kit `tasks.md`; do not let
  `brainstorming`/`writing-plans` create a second spec or plan when `specs/<feature>/` exists.
- Independent review: prefer `/code-review` in a fresh session (or Codex `/review`) over reviewing your own diff in the
  authoring session.
- Playwright MCP needs the app running (`docker compose up -d --wait`); it is restricted to `127.0.0.1:8080`.
