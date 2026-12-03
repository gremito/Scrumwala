# 8. データモデルと用語

[← Wiki トップ](README.md)

## 用語

| 用語 | 意味 |
|---|---|
| プロジェクト（Project） | 課題とスプリントをまとめる単位。名前・スラッグ・課題プレフィックスはそれぞれ全体で一意 |
| スプリント（Sprint） | 課題を期間で区切った作業のまとまり。プロジェクトごとにアクティブなものは最大 1 つ |
| Backlog | プロジェクト作成時に自動で作られる特別なスプリント（`machine_name = backlog`）。新しい課題の入口で、開始・完了はできない |
| 課題（Issue） | 作業の最小単位。必ず 1 つのプロジェクトと 1 つのスプリントに属する |
| Plan / Work | プロジェクトの 2 つの画面モード。Plan は計画（[3 章](03-plan.md)）、Work は実行（[4 章](04-work-board.md)） |

## 関係図

```mermaid
erDiagram
    USER ||--o{ PROJECT : "作成する"
    USER ||--o{ ISSUE : "作成する"
    PROJECT ||--|{ SPRINT : "持つ（Backlog を含む）"
    PROJECT ||--o{ ISSUE : "持つ"
    SPRINT ||--o{ ISSUE : "含む"
    SPRINT_STATUS ||--o{ SPRINT : "状態"
    ISSUE_STATUS ||--o{ ISSUE : "状態"
    ISSUE_TYPE ||--o{ ISSUE : "種別"

    PROJECT {
        int id
        string name "一意"
        string slug "一意"
        string issue_prefix "一意"
        timestamp deadline "任意"
    }
    SPRINT {
        int id
        string name
        string machine_name "プロジェクト内で一意"
        timestamp from_date
        timestamp to_date
        int sort_order
    }
    ISSUE {
        int id
        string title
        text description
        timestamp deadline "任意"
        int sort_prev "前の課題 ID"
        int sort_next "次の課題 ID"
    }
```

スキーマの正は [`database/migrations/`](../../database/migrations/) です。

## 課題のステータス

| machine_name | 表示名 | 意味 | どこに表示されるか |
|---|---|---|---|
| `todo` | To Do | 未着手（作成直後はこれ） | Plan、Work の To Do 列 |
| `inprogress` | In Progress | 作業中 | Plan、Work の In Progress 列 |
| `complete` | Complete | 完了（タイトルに取り消し線） | Plan、Work の Complete 列 |
| `archive` | Archive | アーカイブ（不要になった課題） | 課題一覧・検索・詳細のみ（Plan / Work には出ない） |

## 課題の種別

| machine_name | 表示名 | 用途の目安 | バッジの色 |
|---|---|---|---|
| `bug` | Bug | 不具合 | 赤 |
| `task` | Task | 作業 | ベージュ |
| `story` | Story | ユーザーストーリー（機能要求） | 青 |
| `improvement` | Improvement | 改善 | こげ茶 |

## スプリントのステータス

```mermaid
stateDiagram-v2
    [*] --> inactive: Add Sprint
    inactive --> active: Activate（期間を設定）
    active --> inactive: 別のスプリントを Activate
    active --> complete: Complete（全課題が Complete / Archive のとき）
    complete --> [*]: Plan 画面に表示されなくなる
```

| machine_name | 表示名 | 意味 |
|---|---|---|
| `inactive` | Inactive | 追加直後・開始前（Backlog もこの状態） |
| `active` | Active | 実施中。Work 画面とプロジェクト一覧に表示される |
| `complete` | Complete | 完了。Plan 画面に表示されなくなる |
| `archive` | Archive | 定義のみ（画面から設定する操作はない） |

## 課題の並び順の仕組み

スプリント内の課題の順序は、各課題が「前の課題 ID（`sort_prev`）」と「次の課題 ID（`sort_next`）」を持つ **双方向リンクリスト** で表現されています。
ドラッグ＆ドロップ・スプリント移動・アーカイブのたびに、関係する前後の課題のリンクが 1 つのトランザクションでつなぎ直されます。

> 画面表示はこのリンクではなくデータベース上の順序で行われるため、並べ替えの結果が再読み込み後に反映されない既知の制限があります（[既知の問題](09-known-issues.md) の T11）。

---

前へ: [7. 締切リマインダーメール・その他の機能](07-reminders-and-misc.md) ・ 次へ: [9. 既知の問題と制限事項](09-known-issues.md)
