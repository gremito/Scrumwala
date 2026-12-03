# 2. プロジェクト

[← Wiki トップ](README.md)

プロジェクトは課題とスプリントをまとめる単位です。作成すると、そのプロジェクト専用の **Backlog** スプリントが自動的に作られます。

## プロジェクト一覧

URL: `/projects`（ナビゲーションバー **Projects → Projects List**）

![プロジェクト一覧](images/08-projects-list.png)

プロジェクトは **作成日の新しい順** にカードで並びます（1 行に 3 枚）。カードには次の情報が表示されます。

| 表示 | 内容 |
|---|---|
| プロジェクト名 | クリックすると [Work 画面](04-work-board.md) を開きます |
| Created on | 作成日 |
| Deadline | プロジェクトの締切（設定した場合のみ）。「1 month from now」のような相対表記です |
| Active Sprint | 現在アクティブなスプリント名と期間（From / To） |
| To Do / In Progress / Complete | アクティブなスプリント内の、ステータス別の課題数 |
| Edit | [プロジェクト編集](#プロジェクトの編集) へ |

上の例では、`Internal Tools` はアクティブなスプリントが無いため統計エリアが空になっています。

> 現在の実装では、ログインしているユーザーに関係なく **すべてのプロジェクトが表示されます**（所有者による絞り込みは未実装。[既知の問題](09-known-issues.md) の T3）。

## プロジェクトの作成

URL: `/projects/create`（ナビゲーションバー **Projects → Create a Project**）

![プロジェクト作成画面](images/06-project-create.png)

| 項目 | 必須 | 入力ルール |
|---|---|---|
| Name | ○ | 3〜100 文字、他のプロジェクトと重複不可 |
| Slug | ○ | 英数字・`-`・`_` のみ、4〜50 文字、重複不可（例: `website-renewal`） |
| Issue Prefix | ○ | 英字のみ、3〜10 文字、重複不可（例: `WEB`） |
| Deadline | — | 日付（任意） |

**Create Project** を押すと、プロジェクト一覧に戻ります。

### 入力エラー

ルールに合わない値を送信すると、フォームの下に項目ごとのエラーが一覧表示され、画面右上には最初のエラーが表示されます。

![プロジェクト作成のバリデーションエラー](images/07-project-create-validation.png)

上の例では、Name が 2 文字、Slug に空白が含まれ 3 文字、Issue Prefix に数字が含まれ 2 文字のため、5 件のエラーになっています。

## プロジェクトの編集

URL: `/projects/{id}/edit`（プロジェクトカードの **Edit**）

![プロジェクト編集画面](images/24-project-edit.png)

Name・Slug・Issue Prefix・Deadline を変更できます。入力ルールは作成時と同じです（重複チェックでは自分自身は除外されます）。
**Update Project** を押すとプロジェクト一覧に戻ります。

> プロジェクトの削除機能はありません。

## プロジェクトを開いたあとの 2 つの画面

各プロジェクトには 2 つのモードがあり、画面左上の **NAVIGATE** ボタンで行き来します。

| モード | URL | 用途 |
|---|---|---|
| **Plan** | `/projects/{id}/plan` | スプリントの計画。課題の追加・並べ替え・スプリントへの振り分け → [3. Plan 画面](03-plan.md) |
| **Work** | `/projects/{id}` | アクティブなスプリントのカンバンボード → [4. Work 画面](04-work-board.md) |

---

前へ: [1. はじめに](01-getting-started.md) ・ 次へ: [3. Plan 画面](03-plan.md)
