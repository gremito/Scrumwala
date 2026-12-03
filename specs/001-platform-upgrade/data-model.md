# Data model: Platform upgrade

**No schema change.** Source of truth stays `database/migrations/` (10 files, untouched).

| Entity | Table | Notes for the upgrade |
|---|---|---|
| User | users | bcrypt `password` (60 chars) must verify; `remember_token` reused |
| Password reset | password_resets (email, token, created_at) | Laravel 13 broker pointed at this table; tokens stored hashed from now on |
| Project | projects | `deadline` nullable timestamp; accessor returns `false` when empty (kept) |
| Sprint | sprints | `machine_name` unique per project; `backlog` sprint per project; `from_date`/`to_date` accessors return `false` when empty (kept) |
| Issue | issues | ordering = doubly linked list `sort_prev`/`sort_next` within a sprint; `deadline` accessor returns `null` when empty (kept) |
| IssueStatus / SprintStatus / IssueType | lookup tables seeded by migrations | looked up by `machine_name` |

## Ported model behaviour to preserve

- `$dates` (removed in Laravel 10) is replaced by the existing custom accessors/mutators, which already return Carbon;
  `deadline`/`from_date`/`to_date` casts are **not** added because the accessors define the observable values
  (`false`/`null` for empty), which views rely on.
- `Model::lists()` → `pluck()` (same key/value array).
- String relation class names (`'App\Project'`) keep working.

## Integrity checks (run before/after on any real data)

```sql
SELECT COUNT(*) FROM users; SELECT COUNT(*) FROM projects; SELECT COUNT(*) FROM sprints; SELECT COUNT(*) FROM issues;
-- broken forward links: next issue must point back
SELECT a.id FROM issues a JOIN issues b ON b.id = a.sort_next WHERE b.sort_prev <> a.id OR b.sprint_id <> a.sprint_id;
-- broken backward links: previous issue must point forward
SELECT b.id FROM issues b JOIN issues a ON a.id = b.sort_prev
 WHERE a.sort_next IS NULL OR a.sort_next <> b.id OR a.sprint_id <> b.sprint_id;
```

Both queries must return the same rows before and after the upgrade (the upgrade must not add or repair links).
Known pre-existing corruption: two issues added to one sprint within the same second can both point back to the same
predecessor (the "latest issue" is chosen by `created_at`, 1-second resolution) — reproduced on the 5.1 app during the
rehearsal (2026-12-03); follow-up in ADR 0002.
