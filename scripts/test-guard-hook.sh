#!/usr/bin/env bash
# Regression tests for .claude/hooks/guard.sh. Run: scripts/test-guard-hook.sh
set -u
cd "$(dirname "$0")/.."
H=.claude/hooks/guard.sh
fail=0
bash_in() { jq -cn --arg c "$1" '{tool_name:"Bash",tool_input:{command:$c}}'; }
edit_in() { jq -cn --arg p "$PWD/$1" --arg s "$2" '{tool_name:"Edit",tool_input:{file_path:$p,new_string:$s}}'; }
check() { # $1=json $2=expected(deny|ask|none) $3=label
  got="$(printf '%s' "$1" | "$H" | jq -r '.hookSpecificOutput.permissionDecision // empty')"
  got="${got:-none}"
  if [[ "$got" == "$2" ]]; then echo "ok    $3"; else echo "FAIL  $3 (expected $2, got $got)"; fail=1; fi
}
F="-""f"  # keep literal force flags out of this file's command lines
check "$(bash_in "git push $F origin master")"                deny "force push (short)"
check "$(bash_in "git push --force-with-lease")"              deny "force-with-lease"
check "$(bash_in "git push origin +master")"                  deny "refspec force push"
check "$(bash_in "git commit --no-verify -m x")"              deny "--no-verify"
check "$(bash_in "php artisan migrate:fresh")"                deny "migrate:fresh"
check "$(bash_in "docker compose exec -T app php artisan migrate:rollback")" deny "migrate:rollback in container"
check "$(bash_in "cat .env")"                                 deny "read .env"
check "$(bash_in "printenv")"                                 deny "printenv"
check "$(bash_in "rm -r${F#-} .")"                                deny "rm -rf ."
check "$(bash_in "git push origin feature/x")"                ask  "plain push"
check "$(bash_in "git reset --hard HEAD")"                    ask  "reset --hard"
check "$(bash_in "gh pr merge 3")"                            ask  "pr merge"
check "$(bash_in "docker compose down -v")"                   ask  "compose down -v"
check "$(bash_in "cat .env.example")"                         none "read .env.example"
check "$(bash_in "rm -r${F#-} storage/framework/cache/x")"        none "scoped rm"
check "$(bash_in "docker compose run --rm -T app vendor/bin/phpunit")" none "phpunit"
check "$(bash_in "git status")"                               none "git status"
check "$(edit_in .env x)"                                     deny "edit .env"
check "$(edit_in .env.testing x)"                             deny "edit .env.testing"
check "$(edit_in .env.example x)"                             none "edit .env.example"
check "$(edit_in tests/FooTest.php '$this->markTestSkipped();')" ask "skip a test"
check "$(edit_in tests/FooTest.php 'assertEquals(1, 1)')"     none "normal test edit"
check "$(edit_in .github/workflows/ci.yml x)"                 ask  "edit CI workflow"
check "$(edit_in database/migrations/x.php x)"                ask  "edit migration"
check "$(edit_in app/Issue.php x)"                            none "edit app code"

# --- bypass attempts found in independent review (2026-12-03) ---
NV="--no-""verify"; R="r${F#-}"
check "$(bash_in "git -C . push $F")"                         deny "git -C push -f"
check "$(bash_in "git --no-pager push --force origin x")"     deny "git global opt push --force"
check "$(bash_in "git push origin :master")"                  deny "delete refspec"
check "$(bash_in "git commit -n -m x")"                       deny "commit -n"
check "$(bash_in "git config core.hooksPath /dev/null")"      deny "core.hooksPath"
check "$(bash_in "rm -$R ./")"                                deny "rm -rf ./"
check "$(bash_in "rm -$R ..")"                                deny "rm -rf .."
check "$(bash_in "rm -${F#-}r ~/")"                           deny "rm -fr ~/"
check "$(bash_in "rm -$R /*")"                                deny "rm -rf /*"
check "$(bash_in "rm -r $F .")"                               deny "rm -r -f ."
check "$(bash_in "grep KEY .env")"                            deny "grep .env"
check "$(bash_in "cp .env /tmp/x")"                           deny "cp .env"
check "$(bash_in "cat \"./.env\"")"                           deny "cat quoted .env"
check "$(bash_in "export -p")"                                deny "export -p"
check "$(bash_in "git checkout .")"                           ask  "checkout . (discard)"
check "$(bash_in "git clean -d $F")"                          ask  "git clean"
check "$(bash_in "sed -i s/x/y/ .claude/hooks/guard.sh")"     ask  "shell edit of guard hook"
check "$(bash_in "echo x > .gitleaks-baseline.json")"         ask  "redirect into gitleaks baseline"
check "$(edit_in .claude/settings.local.json x)"              ask  "edit settings.local.json"
check "$(edit_in .gitleaks-baseline.json x)"                  ask  "edit gitleaks baseline"
check "$(edit_in scripts/verify.sh x)"                        ask  "edit verify.sh"
check "$(edit_in AGENTS.md x)"                                ask  "edit AGENTS.md"
check "$(edit_in e2e/tests/smoke.spec.ts 'test.skip(')"       ask  "skip e2e test"
# --- false positives that must NOT trigger ---
check "$(bash_in "git commit -m 'docs: never use $NV'")"      none "--no-verify inside a commit message"
check "$(bash_in "git restore --staged app/Issue.php")"       none "restore --staged"
check "$(bash_in "scripts/verify.sh > /tmp/out.txt")"         none "redirect verify output"
check "$(bash_in "cat scripts/ai-pins.sh")"                   none "file named *.sh with env-like text"
check "$(bash_in "docker compose run --rm -T app composer validate")" none "compose run"
exit $fail
