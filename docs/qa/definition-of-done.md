# Definition of Done

A change is done only when every applicable line is true **and evidenced** (command output, report, screenshot).
"Not run" must be stated as not run — never reported as passing.

| # | Criterion | Evidence | Fast | Std | Crit |
|---|---|---|---|---|---|
| 1 | Requirement / acceptance criteria satisfied (spec.md or issue) | criteria → test/check mapping | ✓ | ✓ | ✓ |
| 2 | New/changed behaviour covered by tests written first; none skipped/weakened | diff + PHPUnit output | bug fixes | ✓ | ✓ |
| 3 | `scripts/verify.sh` passes (only known pre-existing failures, listed by name) | pasted summary | ✓ | ✓ | ✓ |
| 4 | UI touched → `scripts/verify.sh --e2e` + screenshots desktop/360px | report | if UI | if UI | ✓ |
| 5 | No new gitleaks/semgrep findings; `composer audit` not worse | CI | ✓ | ✓ | ✓ |
| 6 | Security checklist (`security-and-hardening`) reviewed; threat notes in plan | plan.md | – | if relevant | ✓ |
| 7 | Independent review done; findings resolved or answered | PR | self-review | ✓ | ✓ + security review |
| 8 | Docs updated (DESIGN.md, architecture-rules, README, AGENTS.md, ADR) when rules/behaviour changed | diff | if needed | ✓ | ✓ + ADR |
| 9 | Migration: forward run verified, rollback plan, backup/restore rehearsed | log | – | if migration | ✓ |
| 10 | CI green (or failing only on documented pre-existing items) | Actions run link | ✓ | ✓ | ✓ |
| 11 | Human approval recorded | PR approval | – | merge | before merge & deploy |
| 12 | Open questions, skipped steps and residual risks listed in the report | report | ✓ | ✓ | ✓ |
