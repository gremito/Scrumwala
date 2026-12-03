# 5. 課題（Issue）

[← Wiki トップ](README.md)

課題は作業の最小単位です。必ずいずれかのプロジェクトに属し、作成直後はそのプロジェクトの **Backlog** に `To Do` として入ります。

## 課題の作成

URL: `/issues/create`（ナビゲーションバー **Issues → Create an Issue**）

![課題作成画面](images/20-issue-create.png)

| 項目 | 必須 | 説明 |
|---|---|---|
| Title | ○ | 3 文字以上 |
| Description | — | 詳細な説明 |
| Project | ○ | 所属させるプロジェクト |
| Deadline | — | 締切日。設定すると各画面に「3 days from now」のように表示され、[締切リマインダー](07-reminders-and-misc.md#締切リマインダーメール) の対象になります |
| Type | ○ | Bug / Task / Story / Improvement |

**Create Issue** を押すと、選んだプロジェクトの画面（`/projects/{id}`）へ移動します。課題は Backlog の末尾に追加されます。

> タイトルと種別だけで素早く登録したい場合は、[Plan 画面のクイック追加](03-plan.md#課題をすばやく追加するadd-issue) が便利です。

## 課題の詳細

URL: `/issues/{id}`（各画面で課題タイトルをクリック）

![課題詳細画面](images/21-issue-show.png)

タイトル、説明（Description）、ステータス（Status）、締切（Deadline）、プロジェクト（Project）が表示されます。**Edit** で編集画面に移ります。

## 課題の編集

URL: `/issues/{id}/edit`（課題詳細の **Edit**、または Plan 画面の課題カードの **Edit**）

![課題編集画面](images/22-issue-edit.png)

作成時の項目に加えて **Status**（Archive / To Do / In Progress / Complete）を直接変更できます。
**Update Issue** を押すと、その課題のプロジェクトの [Work 画面](04-work-board.md#課題を更新したとき) に戻り、更新通知が表示されます。

> 編集画面でプロジェクトを変更しても、所属スプリントは変わりません（元のプロジェクトのスプリントに残ります）。
> 別プロジェクトへ移す運用は避けるか、移した後に状態を確認してください。

## 課題一覧

URL: `/issues`（ナビゲーションバー **Issues → Issues List**）

![課題一覧](images/25-issues-list.png)

すべてのプロジェクトの課題（アーカイブ済みを含む）が **作成日の新しい順** に、1 ページ 15 件で表示されます。
列は `#`（ID）、Title、Type、Status、Project、Sprint です。ID かタイトルをクリックすると課題詳細へ移ります。

> **注意:** 現在の実装では **Type 列と Status 列の中身が入れ替わって** 表示されます（上の画像で `Type` 列に `To Do` などが出ているのはこのため）。
> 詳しくは [既知の問題](09-known-issues.md) の T12 を参照してください。

## 課題の検索

ナビゲーションバー右上の **Search Issues...** にキーワードを入力して Enter を押します（URL: `/issues/search?query=...`）。
課題の **タイトル** を部分一致で検索し、全プロジェクトから該当する課題を表示します。

![検索結果](images/26-search-results.png)

| ケース | 表示 |
|---|---|
| 該当あり | 「Search Results for: キーワード」と、課題の表（#、Title、Status、Type、Project、Sprint） |
| 該当なし | 「No Search Results found for: キーワード」 |
| キーワードが 3 文字未満 | 元の画面に戻り、右上に「The query must be at least 3 characters.」 |

![該当なしの場合](images/27-search-no-results.png)

![キーワードが短すぎる場合](images/29-search-too-short.png)

> 日本語でも 3 文字以上が必要です（例: 「修正」は 2 文字なのでエラーになります）。説明文は検索対象外です。

---

前へ: [4. Work 画面](04-work-board.md) ・ 次へ: [6. ナビゲーションとモバイル表示](06-navigation-and-mobile.md)
