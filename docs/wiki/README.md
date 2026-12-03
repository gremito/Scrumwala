# Scrumwala Wiki

Scrumwala は、個人や小さなチームが自分たちの仕事を管理するためのセルフホスト型スクラム／アジャイルボードです。
プロジェクトごとに **スプリント** と **課題（Issue）** を持ち、ドラッグ＆ドロップで並べ替えや状態変更ができます。

![作業ボード（Work 画面）](images/15-work-board.png)

> この Wiki のスクリーンショットは、2026-12-03 時点の `master`（PHP 8.6 / Laravel 13）をローカル環境で実際に操作して撮影したものです。
> デモデータ（「Website Renewal」などのプロジェクト、`Demo User`）は撮影用に作成した架空のデータです。
> 撮り直し手順は [スクリーンショットの再撮影](10-screenshots.md) を参照してください。

## 目次

| # | ページ | 内容 |
|---|---|---|
| 1 | [はじめに（起動・ログイン・ユーザー登録）](01-getting-started.md) | ローカル起動、ログイン、ユーザー登録、パスワード再設定、ログアウト |
| 2 | [プロジェクト](02-projects.md) | プロジェクト一覧・作成・編集、入力ルール |
| 3 | [Plan 画面（スプリント計画）](03-plan.md) | 課題のクイック追加、スプリント追加・開始・完了、並べ替え、アーカイブ |
| 4 | [Work 画面（作業ボード）](04-work-board.md) | To Do / In Progress / Complete のカンバンボード |
| 5 | [課題（Issue）](05-issues.md) | 課題の作成・詳細・編集、一覧、検索 |
| 6 | [ナビゲーションとモバイル表示](06-navigation-and-mobile.md) | グローバルナビ、ドロップダウン、スマートフォン表示 |
| 7 | [締切リマインダーメール・その他の機能](07-reminders-and-misc.md) | 日次メール通知、ステータス JSON |
| 8 | [データモデルと用語](08-data-model.md) | プロジェクト／スプリント／課題の関係、ステータス・種別の一覧 |
| 9 | [既知の問題と制限事項](09-known-issues.md) | 動作確認で見つかった不具合・制限 |
| 10 | [スクリーンショットの再撮影](10-screenshots.md) | 撮影スクリプトの使い方 |

## 基本的な使い方（3 分で把握する流れ）

```mermaid
flowchart LR
    A[ユーザー登録 / ログイン] --> B[プロジェクト作成<br/>Backlog が自動作成される]
    B --> C[課題を追加<br/>まず Backlog に入る]
    C --> D[Plan 画面で<br/>スプリントを追加]
    D --> E[課題をスプリントへ<br/>ドラッグ]
    E --> F[スプリントを Activate<br/>期間を設定]
    F --> G[Work 画面で<br/>To Do → In Progress → Complete]
    G --> H[全課題が完了したら<br/>スプリントを Complete]
    H --> D
```

1. **プロジェクトを作る** — 作成と同時に、そのプロジェクト専用の `Backlog` スプリントが自動で用意されます。
2. **課題を登録する** — 新しい課題は必ず `Backlog` の末尾に追加され、ステータスは `To Do` になります。
3. **Plan 画面で計画する** — スプリントを追加し、課題をドラッグ＆ドロップでスプリントに振り分け、期間を決めて開始（Activate）します。
4. **Work 画面で進める** — アクティブなスプリントの課題がカンバン形式で並ぶので、カードをドラッグしてステータスを変えます。
5. **スプリントを締める** — すべての課題が `Complete` か `Archive` になったら、Plan 画面でスプリントを `Complete` にします。

## 画面一覧

| 画面 | URL | 解説ページ |
|---|---|---|
| ログイン | `/auth/login` | [01](01-getting-started.md#ログイン) |
| ユーザー登録 | `/auth/register` | [01](01-getting-started.md#ユーザー登録) |
| パスワード再設定（メール送信） | `/password/email` | [01](01-getting-started.md#パスワードを忘れた場合) |
| プロジェクト一覧 | `/projects` | [02](02-projects.md#プロジェクト一覧) |
| プロジェクト作成 | `/projects/create` | [02](02-projects.md#プロジェクトの作成) |
| プロジェクト編集 | `/projects/{id}/edit` | [02](02-projects.md#プロジェクトの編集) |
| Plan（スプリント計画） | `/projects/{id}/plan` | [03](03-plan.md) |
| Work（作業ボード） | `/projects/{id}` | [04](04-work-board.md) |
| 課題一覧 | `/issues` | [05](05-issues.md#課題一覧) |
| 課題作成 | `/issues/create` | [05](05-issues.md#課題の作成) |
| 課題詳細 | `/issues/{id}` | [05](05-issues.md#課題の詳細) |
| 課題編集 | `/issues/{id}/edit` | [05](05-issues.md#課題の編集) |
| 課題検索結果 | `/issues/search?query=...` | [05](05-issues.md#課題の検索) |
| 課題ステータス（JSON） | `/issuestatuses` | [07](07-reminders-and-misc.md#課題ステータス-json) |

ログインしていない状態で `/` やログインが必要な画面を開くと、`/auth/login` へリダイレクトされます。

## 関連ドキュメント

- 開発者・エージェント向けルール: [AGENTS.md](../../AGENTS.md)
- UI ルール: [DESIGN.md](../../DESIGN.md)
- アーキテクチャと技術的負債: [docs/architecture/architecture-rules.md](../architecture/architecture-rules.md)
- HTTP ルート一覧（契約）: [specs/001-platform-upgrade/contracts/http-routes.md](../../specs/001-platform-upgrade/contracts/http-routes.md)
