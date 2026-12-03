# 7. 締切リマインダーメール・その他の機能

[← Wiki トップ](README.md)

## 締切リマインダーメール

締切が近い課題を 1 日 1 回メールで知らせる機能です。

![締切リマインダーメールの本文](images/50-deadline-reminder-mail.png)

*（上の画像はメールテンプレート `resources/views/emails/issuesDeadlineReminder.blade.php` をサンプルデータで描画したものです。実際のメールは送信していません。）*

| 項目 | 内容 |
|---|---|
| コマンド | `php artisan issuesDeadlineReminder` |
| 実行タイミング | 毎日 05:30（`routes/console.php`）。**`APP_ENV=production` のときだけ** スケジュール実行されます |
| 対象 | 締切が「今から 24 時間以内」で、ステータスが `Complete` でも `Archive` でもない課題（全プロジェクト） |
| 件名 | `Daily report: N issues with deadlines within a day` |
| 本文 | 課題 ID・タイトル（課題詳細へのリンク）・締切までの残り時間の表 |
| 送信先 | `.env` の `MAIL_TO_ADDRESS` / `MAIL_TO_NAME`（ユーザーごとではなく、1 つの宛先にまとめて送信） |
| 送信元 | `MAIL_FROM_ADDRESS`、差出人名は `APP_NAME` |
| 対象が 0 件のとき | メールは送信されません |

### 手動で実行する

```bash
docker compose exec -T app php artisan issuesDeadlineReminder
```

ローカルの既定値（`MAIL_MAILER=log`）では、メールは送信されずにアプリのログへ書き出されます。
本番で使う場合は、`MAIL_*` の設定とスケジューラ（`php artisan schedule:run` を毎分実行する cron など）の設定が必要です。
デプロイ手順は現時点で定義されていません（[docs/operations/deployment-policy.md](../operations/deployment-policy.md)）。

## 課題ステータス JSON

URL: `/issuestatuses`（ログインが必要）

課題ステータスのマスタを JSON で返します。画面からのリンクはなく、主に内部・確認用です。

![課題ステータス JSON](images/28-issuestatuses-json.png)

```json
[
  {"id":1,"machine_name":"archive","label":"Archive","sort_order":0},
  {"id":2,"machine_name":"todo","label":"To Do","sort_order":1},
  {"id":3,"machine_name":"inprogress","label":"In Progress","sort_order":2},
  {"id":4,"machine_name":"complete","label":"Complete","sort_order":3}
]
```

## 画面の裏で動いている AJAX エンドポイント

Plan / Work 画面のドラッグ＆ドロップなどは、次のエンドポイントに POST します（いずれもログインと CSRF トークンが必要）。
公開 API ではなく、画面専用の内部エンドポイントです。

| エンドポイント | 呼び出し元 | 処理 |
|---|---|---|
| `POST /issues/sortorder` | Plan 画面：同じスプリント内で並べ替え | 課題の前後リンク（並び順）を更新 |
| `POST /issues/sprintchange` | Plan 画面：別スプリントへドラッグ | 課題の所属スプリントと並び順を更新 |
| `POST /issues/statuschange` | Work 画面：別の列へドラッグ／Plan 画面：Archive | 課題のステータスを更新（Archive 時は並び順から外す） |
| `POST /issues/quickAdd` | Plan 画面：Add Issue | 課題を Backlog 末尾に追加 |
| `POST /sprints/add` | Plan 画面：Add Sprint | スプリントを追加（非アクティブ） |
| `PATCH /sprints/activate` | Plan 画面：Activate Sprint | スプリントを開始（既存のアクティブスプリントは非アクティブに） |
| `POST /sprints/complete` | Plan 画面：Complete | 全課題が Complete/Archive ならスプリントを完了 |

---

前へ: [6. ナビゲーションとモバイル表示](06-navigation-and-mobile.md) ・ 次へ: [8. データモデルと用語](08-data-model.md)
