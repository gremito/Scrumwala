# 6. ナビゲーションとモバイル表示

[← Wiki トップ](README.md)

## グローバルナビゲーションバー

ログイン中は、すべての画面の上部に黒いナビゲーションバーが表示されます。

| 場所 | 内容 |
|---|---|
| **Scrumwala**（左端） | アプリ名（`.env` の `APP_NAME`） |
| **Projects** ▼ | 最近作成したプロジェクト 3 件、Projects List、Create a Project |
| **Issues** ▼ | 最近作成した課題 3 件、Issues List、Create an Issue（プロジェクトが 1 件以上あるときだけ表示） |
| **Search Issues...** | 課題タイトルの検索 → [課題の検索](05-issues.md#課題の検索) |
| ユーザー名 ▼ | Logout |

ログインしていないときは、右側に **Login** と **Register** だけが表示されます。

### Projects メニュー

![Projects メニュー](images/30-nav-projects-menu.png)

「Most Recent」には作成日の新しい順に 3 件のプロジェクトが並び、クリックするとその [Work 画面](04-work-board.md) を開きます。

### Issues メニュー

![Issues メニュー](images/31-nav-issues-menu.png)

「Most Recent」には作成日の新しい順に 3 件の課題が並び、クリックすると課題詳細を開きます。タイトルは先頭の一部だけが表示され、末尾に `..` が付きます。

> **注意:** 日本語などのマルチバイト文字のタイトルでは、切り詰め位置で文字が壊れて `�` が表示されます（上の画像）。
> [既知の問題](09-known-issues.md#k1-issues-メニューで日本語タイトルが文字化けする) を参照してください。

### ユーザーメニュー

![ユーザーメニュー](images/32-nav-user-menu.png)

### 通知・エラーの表示位置

- 入力エラー（バリデーションエラー）は、画面右上に赤い帯で最初の 1 件が表示されます。閉じるには `×` を押します。
- 「Sprint has been added」「Issue has been updated」などの完了通知は、ナビゲーションバーの直下に水色の帯で表示されます。

## モバイル（スマートフォン）表示

画面幅が狭い場合（Bootstrap の `md` ブレークポイント未満）は、レイアウトが 1 列に切り替わります。下の画像は Pixel 7 相当の画面サイズで撮影しました。

| Work 画面 | ナビゲーションを開いた状態 | Plan 画面 |
|---|---|---|
| ![モバイルの Work 画面](images/40-mobile-work-board.png) | ![モバイルのナビゲーション](images/41-mobile-nav.png) | ![モバイルの Plan 画面](images/42-mobile-plan.png) |

- ナビゲーションバーの項目は右上の **☰（ハンバーガー）ボタン** に折りたたまれ、押すと縦に展開されます。
- Work 画面の 3 列（To Do / In Progress / Complete）は縦に積み重なります。
- Plan 画面の課題カードも 1 列になり、Edit / Archive ボタンとバッジが折り返して表示されます。
- ドラッグ＆ドロップは jQuery UI ベースのため、タッチ操作での並べ替えは端末によって動作しない場合があります（動作確認はマウス操作で実施）。

---

前へ: [5. 課題](05-issues.md) ・ 次へ: [7. 締切リマインダーメール・その他の機能](07-reminders-and-misc.md)
