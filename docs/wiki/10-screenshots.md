# 10. スクリーンショットの再撮影

[← Wiki トップ](README.md)

この Wiki の画像（`docs/wiki/images/`）は、[`e2e/wiki/capture-screenshots.mjs`](../../e2e/wiki/capture-screenshots.mjs) で撮影しています。
スクリプトは実際の UI を操作してデモデータ（`Demo User`、3 つのプロジェクト、13 件の課題、スプリント）を作り、各画面を撮影します。
UI を変更したら、同じ手順で撮り直してください。

## 前提

- `docker compose up -d --wait` でアプリが起動していること
- `e2e/` の依存関係がインストール済みであること（`scripts/setup-ai.sh --e2e`）
- **撮影先 DB が空であること**（スクリプトがユーザー登録から始めるため）

開発用 DB（`scrumwala`）を汚さないよう、PHPUnit 用の使い捨て DB `scrumwala_test` を使い、ポート 8081 で一時サーバーを立てます。

## 手順

```bash
# 1. テスト用 DB を空にする（PHPUnit の RefreshDatabase が scrumwala_test を初期化する）
docker compose run --rm -T app php artisan test

# 2. scrumwala_test を使う一時サーバーを 127.0.0.1:8081 で起動
#    （artisan serve は子プロセスに DB_* 環境変数を渡さないため、PHP 組み込みサーバーを直接使う）
docker compose run -d --rm --name scrumwala-wiki -p 127.0.0.1:8081:8000 \
  -e DB_DATABASE=scrumwala_test -w /var/www/html/public app \
  php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php

# 3. 撮影（数分かかる。課題の並び順が作成秒に依存するため、意図的に待ち時間を入れている）
(cd e2e && WIKI_BASE_URL=http://127.0.0.1:8081 node wiki/capture-screenshots.mjs)

# 4. 一時サーバーを停止
docker stop scrumwala-wiki
```

途中で失敗した場合は、手順 1 からやり直してください（DB にデータが残っていると登録で失敗します）。

## 画像の圧縮

撮影直後の PNG はフルカラーで大きいため、256 色に減色して圧縮してからコミットします（37 枚で約 5.4MB → 約 1.8MB）。
ホストの ImageMagick 7（`magick`）を使います。圧縮後のほうが大きくなる場合は元の画像を残します。

```bash
cd docs/wiki/images
tmp=$(mktemp -d)
for f in *.png; do
  magick "$f" -strip -dither FloydSteinberg -colors 256 -define png:compression-level=9 "PNG8:$tmp/$f"
  [ "$(stat -f%z "$tmp/$f")" -lt "$(stat -f%z "$f")" ] && cp "$tmp/$f" "$f"   # macOS の stat（Linux は stat -c%s）
done
rm -r "$tmp"
```

減色するとグレーのテクスチャ背景にわずかなディザが出ますが、文字・バッジの読みやすさは変わりません。

## 締切リマインダーメールの画像

`images/50-deadline-reminder-mail.png` だけは上のスクリプトの対象外です。
`php artisan tinker` で `view('emails.issuesDeadlineReminder', [...])->render()` を実行してサンプルデータで HTML を描画し、
それを Playwright で撮影しました（メールは送信していません）。

## 画像ファイル一覧

| ファイル | 内容 | 使用ページ |
|---|---|---|
| `01-login.png` | ログイン画面 | 01 |
| `02-login-error.png` | ログイン失敗 | 01 |
| `03-password-reset-request.png` | パスワード再設定メール送信 | 01 |
| `04-register.png` | ユーザー登録 | 01 |
| `05-projects-empty.png` | プロジェクト 0 件 | 01 |
| `06-project-create.png` | プロジェクト作成 | 02 |
| `07-project-create-validation.png` | プロジェクト作成の入力エラー | 02 |
| `08-projects-list.png` | プロジェクト一覧 | 02 |
| `09-plan-overview.png` | Plan 画面全体 | 03 |
| `10-plan-add-issue.png` | 課題のクイック追加 | 03 |
| `11-plan-add-sprint.png` | スプリント追加フォーム | 03 |
| `12-plan-sprint-added.png` | スプリント追加後 | 03 |
| `13-plan-activate-sprint.png` | スプリント開始フォーム | 03 |
| `14-plan-drag-and-drop.png` | Backlog 内のドラッグ | 03 |
| `15-work-board.png` | Work 画面 | README, 04 |
| `16-work-no-active-sprint.png` | アクティブスプリント無し | 04 |
| `17-work-drag-status.png` | Work 画面のドラッグ | 04 |
| `18-plan-complete-sprint-refused.png` | スプリント完了の拒否 | 03 |
| `19-plan-complete-sprint-done.png` | スプリント完了 | 03 |
| `20-issue-create.png` | 課題作成 | 05 |
| `21-issue-show.png` | 課題詳細 | 05 |
| `22-issue-edit.png` | 課題編集 | 05 |
| `23-issue-updated-flash.png` | 課題更新の通知 | 04 |
| `24-project-edit.png` | プロジェクト編集 | 02 |
| `25-issues-list.png` | 課題一覧 | 05 |
| `26-search-results.png` | 検索結果 | 05 |
| `27-search-no-results.png` | 検索結果なし | 05 |
| `28-issuestatuses-json.png` | ステータス JSON | 07 |
| `29-search-too-short.png` | 検索語が短い | 05 |
| `30-nav-projects-menu.png` | Projects メニュー | 06 |
| `31-nav-issues-menu.png` | Issues メニュー | 06, 09 |
| `32-nav-user-menu.png` | ユーザーメニュー | 01, 06 |
| `33-after-logout.png` | ログアウト後 | 01 |
| `40-mobile-work-board.png` | モバイル Work 画面 | 06 |
| `41-mobile-nav.png` | モバイルのナビゲーション | 06 |
| `42-mobile-plan.png` | モバイル Plan 画面 | 06 |
| `50-deadline-reminder-mail.png` | 締切リマインダーメール | 07 |

---

前へ: [9. 既知の問題と制限事項](09-known-issues.md) ・ [Wiki トップへ](README.md)
