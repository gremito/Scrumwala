# Laravel Rust 移行調査

- 調査日: 2026-12-04（すべての出典の参照日）
- 対象: Scrumwala（Laravel 13.45 / PHP 8.6 / MariaDB、`master` 時点）
- 位置付け: **調査資料**（決定ではない）。移行を決めた場合は Critical トラック（spec + ADR + 人間の承認）で進める
  （AGENTS.md §7）。

---

## 1. はじめに

### 1.1 目的

Laravel 公式が 2026-12-01 に公開した **Laravel Rust**（"Laravel for Rust" とも呼ばれる）について、次の 4 点を調べた。

1. Laravel Rust そのものの詳細
2. Laravel PHP から Rust への移行について、公式が出している情報
3. 本リポジトリ（Scrumwala）を Laravel Rust に移行する方法
4. 移行の課題

### 1.2 情報源の扱い

| 区分 | 内容 | 本書での表記 |
|---|---|---|
| 一次情報 | laravel.com のブログ、laravel.com/rust/docs（0.x）、GitHub `laravel/rust-framework` | 無印 |
| 二次情報 | 技術ブログ、ニュースサイト、Spatie などのサードパーティ | 「（二次情報）」と明記 |
| 本リポジトリ | ソースコード、`specs/`、`docs/` | ファイルパスを明記 |
| 推測・未確認 | 公式に記載がなく、検証もしていないもの | 「**要検証**」「**公式に記載なし**」と明記 |

### 1.3 注意

- Laravel Rust は**ベータ版（0.x）** である。公式は「1.0 より前のリリースには、API や設定の破壊的変更が入りうる」と明記しており、
  安定版の宣言は「6〜8 週間のフィードバックの後」を予定している。本書の内容は短期間で古くなる可能性が高い。
- 本書のコード例・API 名は、調査時点の公式ドキュメントから引用した。

---

## 2. Laravel Rust の詳細

### 2.1 概要と位置付け

| 項目 | 内容 |
|---|---|
| 公開 | 2026-12-01、最初のベータ版（Taylor Otwell 氏のブログ "Introducing Laravel Rust"） |
| 定義 | 「Laravel を Rust にそのまま移植したものではない。モダンで高性能なスタックのために、Laravel を慣用的な Rust で再構想したもの」 |
| 設計思想 | 「人間がアプリケーションのコードを大規模に書くことも読むこともしなくなっていく」という前提で、厳格なコンパイラと規約による強いガードレールを重視する。新規アプリには、コーディングエージェント向けのスキルが最初から入っている |
| 機能の網羅度 | 公式の表現は「Laravel PHP とほぼ同等の機能。残る小さな差は今後数週間で埋める」。ただし、**その差の具体的な一覧は公開されていない** |
| ライセンス / リポジトリ | MIT、`github.com/laravel/rust-framework`（`0.x` ブランチ）、crate は `laravel-rust` |
| 状態 | ベータ版。約 6〜8 週間のフィードバックを経て安定版とする予定 |
| 開発経緯 | Otwell 氏が約 2 か月で、クラウドエージェントを多用して開発。API・規約・ドキュメントは本人が手で整えたとしている |

### 2.2 動作要件とインストール

- **Rust 1.99 以上**（rustup で導入）、Node.js（フロントエンドのビルド用）、Git
- 新しい **Laravel CLI** を入れる: `curl -fsSL https://laravel.com/install.sh | sh`（`~/.laravel/bin` に入る。
  Herd や Composer 版の `laravel` コマンドと名前が衝突するので、PATH の順序に注意）
- アプリの作成: `laravel new example-app` で Rust を選ぶ（または `--rust` を付ける）。
  初期構成は Inertia + React + TypeScript + Tailwind + Vite Plus。`APP_KEY` は自動で生成される
- DB の初期値は PostgreSQL。`Cargo.toml` で `laravel-rust` の feature を `database-mysql` などに切り替えられる
- 開発: `laravel dev`（アプリ、キューワーカー、Vite をまとめて起動し、Rust の変更で再ビルドする）
- 本番: `npm run build` → `cargo run --release`（**単一バイナリ**）。ヘルスチェック用に `/up` がある。
  デプロイ先は自前のサーバーでも Laravel Cloud でもよい

### 2.3 アーキテクチャ

- **Axum と Tokio の上に構築**されていて、全体が非同期で動く。HTTP ハンドラ、ミドルウェア、DB クエリ、HTTP クライアント、Redis、
  キュー、S3/SQS、WebSocket はすべてノンブロッキング。bcrypt のハッシュ計算やローカルのディスク I/O は、
  Tokio のブロッキング用スレッドプールに逃がす
- アプリはひとつのバイナリにコンパイルされる。マイグレーションもバイナリに埋め込まれるため、本番にソースを置く必要がない
- ディレクトリ: `src/routes/web.rs` / `api.rs`、`src/http/handlers/`、`src/models/`、`src/config/`、
  `resources/views/`、`database/migrations/*.rs`。ライブラリ名は常に `app`
- 型で守られる点: カラム名、リレーション、検証済みのフォーム入力、認可の宣言、秘密値は、コンパイル時に検査される
  （例: 入力の構造体で認可を宣言しないとコンパイルが通らない）

### 2.4 機能一覧（公式ドキュメントの目次とブログから）

| 分野 | 主な機能 | 補足 |
|---|---|---|
| ルーティング | `route.get/post/...`、グループ、`resource!` マクロ（7 アクション）、ルートモデルバインディング（見つからなければ 404）、`_method` による HTTP メソッドの偽装、fallback | URL はハンドラから生成する（`route!`、`redirect!`）ので、コンパイル時に検査される |
| 入力検証 | `#[laravel::input]` の構造体と `#[validate(...)]`。失敗するとブラウザには「エラーを付けてリダイレクトで戻す」、JSON には 422 を返す | `fills = Model` で、宣言したカラムだけを埋める（mass assignment を防ぐ） |
| セッション | `database` / `redis` / `file` / `cookie` / `memory` の各ドライバ、flash、再生成 | 新規アプリの既定は `database` |
| CSRF | `PreventRequestForgery`（まず `Sec-Fetch-Site` を見て、なければトークンを照合。失敗は 419）。トークンは `_token` フィールド、`X-CSRF-TOKEN`、`X-XSRF-TOKEN` で受け付ける | |
| 認証 | セッションガード、remember me（400 日）、`Auth::attempt`、ログイン試行の制限、パスワードリセット、メール確認、ソーシャルログイン | **ログイン画面などの雛形は付かず**、ルートとフォームはアプリ側で書く |
| 認可 | ポリシー | |
| DB | SQLx ベース。PostgreSQL / MySQL / **MariaDB**（`mariadb://`）/ SQLite。`db::query!`（値はすべてバインド変数になる）、トランザクション、デッドロック時のリトライ、読み書きの分離 | MariaDB は `mariadb://` で指定すると、MariaDB 向けの SQL が生成される |
| モデル | `#[model]` の構造体、`#[belongs_to]` / `#[has_many]`、`with` による事前読み込み（暗黙の遅延読み込みはない）、ファクトリ、検索 | |
| マイグレーション | Rust ファイル、スキーマビルダ。**前方向のみで、down（ロールバック）はない**。`schema:dump`（squash） | MySQL/MariaDB では DDL の途中で暗黙にコミットされる |
| ビュー | **Jinja 構文（MiniJinja）**。レイアウト、マクロのコンポーネント、`csrf_field()`、`old()`、`error()`、`session()`、自動エスケープ（`|safe` で解除） | **Blade ではない** |
| フロントエンド | Inertia（React / Vue / Svelte、SSR）、Vite | |
| キュー / ワークフロー | database / Redis / SQS / Cloud のキュー、チェーン、バッチ、永続的なワークフロー（新機能） | |
| メール | Mailable 構造体。トランスポートは **Resend、Amazon SES、log、failover** | **SMTP は同梱されていない**（自前のトランスポートで追加は可能） |
| 通知 | メール、SMS、Slack | |
| スケジューラ | `#[schedule::tasks]`、`daily_at`、`environments([...])`、`schedule:run` を cron で毎分呼ぶ | **時刻はすべて UTC で評価される** |
| その他 | キャッシュ、ストレージ、HTTP クライアント、レート制限、イベント、ブロードキャスト、Reverb（Rust 実装を同梱）、機能フラグ、OpenTelemetry による自動トレース | |
| テスト | `#[laravel::test]`、HTTP テスト（`acting_as`、`assert_redirect_to`、`assert_session_has` など）、DB をテストごとに分離（並列実行）、mail/queue/http などのフェイク、時刻の操作 | `cargo test` で実行する |
| AI | **公式ドキュメントの目次に、AI SDK に当たる項目はない**（Laravel PHP の `laravel/ai` に相当するものは見当たらない） | |

### 2.5 Laravel PHP との主な違い（Scrumwala に関係する点）

| 項目 | Laravel PHP | Laravel Rust |
|---|---|---|
| テンプレート | Blade（`@extends`、`{{ }}`、`{!! !!}`） | Jinja（`{% extends %}`、`{{ }}`、`|safe`） |
| ルートの宣言 | `Route::resource`、コントローラクラス | `resource!(module)`、ハンドラ関数のモジュール |
| 入力検証 | FormRequest、文字列で書くルール | 構造体と属性。認可の宣言が必須 |
| モデル | Eloquent（動的、アクセサ、遅延読み込み） | `#[model]` の構造体（静的型、事前読み込みのみ） |
| マイグレーション | PHP、`down()` あり | Rust、前方向のみ |
| メール | SMTP ほか多数 | Resend / SES / log と、自前のトランスポート |
| パスワードリセットのトークン | `password_reset_tokens` テーブル（旧版は `password_resets`） | **キャッシュストアに保存する** |
| スケジュールのタイムゾーン | アプリのタイムゾーン | UTC で評価 |
| 実行形態 | PHP-FPM などとソースコード | 単一バイナリ |
| ビルド | ほぼ不要 | Cloud でのコールドビルドの中央値は約 3 分（PHP は 27 秒） |

### 2.6 性能について公式が主張していること

公式のベンチマーク記事（Sam Rose 氏、2026-12-01、12-03 に追記）より:

- 負荷を 1 から 2,000 RPS まで上げていく試験で、失敗のない最良の 10 秒間は **Laravel Rust 1,774 RPS、Laravel PHP 97 RPS**（約 18 倍）
- 50 RPS で一定の負荷では、レイテンシはどのフレームワークもほぼ同じ。違いは CPU 使用率で、**Rust 4.2% に対し PHP 52.4%**
- スリープからの復帰時間の中央値は、Rust 154ms、PHP 712ms
- 公式自身が挙げている注意点:
  - 試験したのは「意図的に単純な」2 エンドポイントの API（読み取りのみ、MySQL に 200 行）であり、
    「より複雑なアプリでは結果が異なる」
  - Cloud でのコールドビルドは Rust の方がかなり遅い（中央値 3 分 1 秒）
- （二次情報）複数の技術ブログが、ベンチマークの条件（PHP 側の実行方式など）について留保を付けている

### 2.7 エコシステム

- **Laravel Cloud**: Laravel Rust アプリをデプロイでき、マネージドキューと scale-to-zero が使える。
  Axum / Actix Web / Rocket / Warp のアプリも動くが、マネージドキューに対応するのは Laravel Rust だけ
- （二次情報）**Spatie** が 27 個のパッケージを Rust に移植して公開した（いずれも 0.1.0 で、「安定版ではない」と明記）。
  移植は AI が既存の PHP 実装・ドキュメント・テストを元に行い、人は主に公開 API を確認したとしている。
  Freek Van der Herten 氏のブログ（freek.dev）は、公開当日に Laravel Rust へ移行した
- **Laravel Go**: Laravel は同じ時期に Go 版も公開した（ベンチマーク記事の 12-03 の追記で言及されている）

---

## 3. Laravel PHP → Rust 移行の公式情報

### 3.1 公式が示していること

| 内容 | 出典 |
|---|---|
| **Laravel PHP は終わらない**。「Laravel PHP is not going anywhere, and it is not entering maintenance mode.」 毎週のリリースと新機能は続き、2 つのフレームワークを並行して開発する | "A letter to the Laravel community"（Otwell 氏、2026-12-01） |
| 「PHP を書いているなら、何も変わらない。Laravel PHP は完全に保守・サポートされる」 | "Laravel Rust is here…"（Aaron Francis 氏、2026-12-01） |
| **段階的な移行の道筋**: Laravel Cloud では、同じ組織・同じリージョン内であれば、PHP アプリと Rust アプリを並べて動かし、**同じデータベースに接続できる**。「アプリの大部分は PHP のままにして、負荷の高い部分だけ Rust に移す」ことも、「時間の許す範囲で少しずつ移行する」こともできる | ベンチマーク記事（Sam Rose 氏、2026-12-01） |
| PHP の資産を活かし続けたいと考えるのは不合理ではない、という姿勢（移行を強く勧めてはいない） | ベンチマーク記事 |
| Laravel の考え方・規約はそのまま引き継がれる（「言語は実装の詳細」） | Otwell 氏の書簡 |

### 3.2 公式情報からは分からないこと

次の点は、調査時点の公式ブログ・公式ドキュメント（0.x）の範囲では**見つからなかった**。

- **移行ガイド**（「Laravel PHP から移行する」「アップグレード」といった章）。ドキュメントの目次にそのような項目はない
- **自動変換ツール**（PHP → Rust のコード変換や、Blade → Jinja の変換）。（二次情報）技術ブログでも「発表されていない」とされている
- **PHP 版との互換性**:
  - 暗号化 Cookie やセッションの共有（同じ `APP_KEY` で PHP と Rust が互いの値を読めるか）
  - セッションの中身の形式
  - remember me の Cookie の互換性
  - いずれも明記がない
  - （暗号方式は、両方とも既定が AES-256-CBC で、`APP_KEY` も同じ `base64:` 形式である）
- **既存のスキーマを引き継ぐ方法**（Laravel PHP の `migrations` テーブルを Rust 版がどう扱うか）
- 「残る小さな機能の差」の具体的な一覧

> 結論として、公式の移行情報は「PHP 版のサポートは続く」と「同じ DB で並べて動かし、段階的に移行できる」の 2 点だけである。
> 具体的な手順や互換性は、利用者が検証する必要がある。

---

## 4. 本リポジトリ（Scrumwala）を Laravel Rust に移行する方法

### 4.1 現行で使っている Laravel 機能と、Laravel Rust での対応状況

対応状況の凡例: ○ 公式ドキュメントに同等の機能あり / △ あるが書き換えや作業が必要 / × なし（自作が必要） / ? 公式に記載なし（要検証）

| # | Scrumwala での使い方（ファイル） | Laravel Rust | 対応 | 移行時の作業 |
|---|---|---|---|---|
| 1 | ルート約 30 本（`routes/web.php`）、`Route::resource`、`auth` / `guest` のグループ | `route.get/post`、`resource!`、`Authenticate` / `RedirectIfAuthenticated` | ○ | URL とメソッドを `specs/001-platform-upgrade/contracts/http-routes.md` のとおりに再現する |
| 2 | 非 AJAX のゲストは 302 で `/auth/login`、AJAX のゲストは 401 | `Authenticate`: ブラウザはログイン画面へリダイレクト、JSON を期待する要求には 401 | △ | jQuery の要求が「JSON を期待する」と判定されるかを確認する（判定は Accept ヘッダによる。**要検証**） |
| 3 | コントローラ 5 つ（`app/Http/Controllers/`） | ハンドラ関数のモジュール | △ | 書き直し |
| 4 | FormRequest（`app/Http/Requests/`）、空文字を NULL にしない設定（`ConvertEmptyStringsToNull` を無効化） | `#[laravel::input]` + `#[validate]` | △ | ルールを移す。空文字の扱いを揃える（**要検証**） |
| 5 | Eloquent モデル 7 つ（`app/*.php`）、日付のアクセサ（`23:55:55` / `01:01:01` への補正） | `#[model]`、newtype、`laravel::time` | △ | アクセサを明示的な変換に置き換える |
| 6 | issue の並び順: 双方向リンクリストを `DB::transaction()` の中で更新（`IssuesController`） | `db::transaction`、`transaction_with_attempts`、生 SQL | △ | ロジックを移植する。行ロック（`SELECT … FOR UPDATE`）は `db::query!` で書ける。クエリビルダにロック用の API があるかは**要検証** |
| 7 | Blade ビュー約 37 個、自前の `Form::` ヘルパ（`app/Support/Html/FormBuilder.php`） | MiniJinja テンプレート、マクロ | △ | **全テンプレートを Jinja 構文に書き直す**。`Form::` はマクロで作り直す |
| 8 | jQuery の AJAX が `_token` を POST の本文で送る（`resources/views/projects/*/js.blade.php`） | `_token` フィールドを受け付ける | ○ | テンプレートの中の `{{ csrf_token() }}` はそのまま使える |
| 9 | ビューから DB を直接参照（T13） | テンプレートからはクエリを書けない | △ | ハンドラでデータを組み立てて渡す（T13 は自然に解消される） |
| 10 | 認証 UI（`laravel/ui` のトレイト）: login / register / logout（GET） | `Auth::attempt`、`auth.logout()`。画面とルートは自分で書く | △ | 画面を移植する。ログアウトは現行が GET なので、CSRF の扱いを確認する |
| 11 | パスワードリセット（`password_resets` テーブル、独自のメール文面） | `Passwords<User>`。**トークンはキャッシュに保存**し、メールはキューで送る | △ | キャッシュストア（database）とキューワーカーが必要になる。切替時に発行済みのトークンは引き継げない |
| 12 | `users` テーブル（`increments` の id、`password` 60 文字、`remember_token`、`email_verified_at` なし） | `#[derive(Authenticatable)]`。既定のモデルは `id: i64` と `email_verified_at` を持つ | △ | モデルを既存テーブルに合わせて定義する。INT UNSIGNED と `i64` の対応、NULL を許すタイムスタンプは**要検証** |
| 13 | bcrypt のパスワードハッシュ（`$2y$`） | bcrypt（cost 12） | ? | Rust 側で `$2y$` のハッシュを検証できるかは**公式に記載なし**（基盤のライブラリでは一般に可能。要検証） |
| 14 | セッション（`SESSION_DRIVER=file`） | `database` / `redis` / `file` など | △ | 互換性は記載がないため、**切替時に全員再ログインする**前提にする |
| 15 | メール: 締切リマインダーとパスワードリセット。SMTP を想定（`.env.example` の `MAIL_HOST` / `MAIL_PORT`） | Resend / SES / log | × | SMTP を使い続けるなら自前でトランスポートを実装する（`laravel::mail::Transport` + `lettre` など）。または Resend / SES に移る |
| 16 | Artisan コマンド `issuesDeadlineReminder` を本番のみ毎日 05:30 に実行（`routes/console.php`） | `#[command]` + `#[schedule::tasks]`、`daily_at`、`environments` | △ | **スケジュールは UTC で評価される**ため、時刻の換算が必要 |
| 17 | MariaDB（`sql_mode` はサーバの設定のまま） | `mariadb://` | ○ | 接続時の SQL で `sql_mode` とタイムゾーンを揃える（**要検証**） |
| 18 | マイグレーション 11 本（PHP、追記のみ） | Rust のマイグレーション、`schema:dump` | △ | 既存スキーマを `schema:dump` で取り込み、ベースラインにする。PHP 版の `migrations` テーブルとの関係は**公式に記載なし** |
| 19 | `laravel/ai`（`app/Ai/Agents/IssueSummarizer.php`、サンプルのみ） | 相当する機能なし | × | HTTP クライアントで自作するか、Rust の LLM クレートを使う。テストでは HTTP のフェイクを使う |
| 20 | `laravel/boost`（開発用の MCP） | なし（新規アプリにはエージェント向けスキルが付く） | × | 開発環境の構成を見直す |
| 21 | PHPUnit Feature 約 60 ケース（`tests/Feature/`） | `#[laravel::test]` の HTTP テスト | △ | Rust で書き直す。PHP と Rust の両方に流せる契約テスト（Playwright）を別に用意する |
| 22 | Playwright と axe（`e2e/`） | 言語に依存しない | ○ | そのまま使える（`BASE_URL` を切り替える） |
| 23 | Docker Compose（`compose.yaml`、PHP 8.6 のイメージ）、GitHub Actions | Rust 1.99 以上でビルド | △ | ビルドステージとキャッシュを追加する。CI の時間が延びる |

### 4.2 移行方式の候補

#### 方式 A: 一括移行（並行開発 → 一度に切り替え）

Rust 版を別ディレクトリ（または別リポジトリ）で作り、契約テストで同等であることを確かめてから、一度に切り替える。

1. 契約を固める: `http-routes.md` を Playwright の HTTP テストにし、**現行の Laravel PHP で全件が通る**状態にする
2. `laravel new --rust` で雛形を作り、`database-mysql` に切り替えて `mariadb://` で既存 DB に接続する
3. 既存スキーマを `schema:dump` で取り込み、以後のスキーマ変更は Rust のマイグレーションで行う
   （移行期間中は PHP 側のスキーマ変更を止める）
4. モデル → issue の並び順のロジック → ハンドラ → テンプレートの順に移植する。
   並び順は、`tests/Feature/IssueOrderingTest.php` のケースを `#[laravel::test]` に移す
5. メール（SMTP のトランスポートか Resend / SES）、スケジューラ（UTC に換算）、認証画面を実装する
6. ステージングで、同じ DB のコピーに対して PHP 版と Rust 版の結果を比べる
7. 切り替え: バックアップ → メンテナンス → 新しいバイナリで起動 → 全セッションの無効化（再ログイン）→ スモークテスト
8. 切り戻し: スキーマを変えていなければ、PHP 版を起動し直すだけで戻せる

#### 方式 B: 段階移行（同じ DB で PHP と Rust を並べて動かす）— 公式が示す方式

公式が示す「同じ DB に接続して並べて動かす」構成。リバースプロキシで URL ごとに振り分け、少しずつ Rust 側へ移していく。

1. 前段にリバースプロキシ（nginx など。Laravel Cloud なら同じ組織・同じリージョンの 2 アプリ）を置く
2. 移す単位を決める（例: 状態を持たない `GET issuestatuses` → AJAX の `issues/*` → 画面）
3. **認証状態の共有が必須**: どちらで発行したセッションでも、両方がログイン状態を認識できなければならない。
   セッションと暗号化 Cookie の互換性は公式に記載がないため、検証するか、共有の仕組みを自作する必要がある（§5.3）
4. スキーマ変更は片方だけで管理する（両方からマイグレーションを流さない）
5. すべて移し終えたら PHP 版を外す

#### 方式 C: 一部だけ移行（ハイブリッドのまま運用）

公式の「負荷の高い部分だけ Rust に移す」に当たる。例: 締切リマインダー（バッチ処理）や、
将来の JSON API だけを Rust で作り、画面は PHP のまま残す。
画面を共有しない部分（バッチ、認証不要の API、トークン認証の API）なら、セッション互換の問題を避けられる。

#### 方式の比較

| 観点 | A 一括移行 | B 段階移行 | C 一部だけ移行 |
|---|---|---|---|
| 公式の推奨との整合 | 公式に記載なし（禁止もされていない） | 公式が示す道筋 | 公式が示す道筋 |
| Scrumwala の規模（ルート約 30、ビュー約 37）との相性 | 良い（二重運用の期間が短い） | 小さいアプリには割に合わない | 対象が少ない（現状、負荷の高い部分がない） |
| 最大の技術リスク | 切り替えの日にリスクが集まる | **セッションと Cookie の互換性**（公式に記載なし） | 二つのスタックを保守し続けること |
| 切り戻し | 容易（スキーマを変えていなければ） | URL ごとに戻せる | 容易 |
| 二重保守の期間 | 短い | 長い | 無期限 |

---

## 5. 移行の課題

### 5.1 フレームワークの成熟度

- **ベータ版（0.x）であり、破壊的変更が入りうる**と公式が明記している。安定版は 6〜8 週間後の予定
- 「残る小さな機能の差」は一覧が公開されていない。実際に作ってみないと、足りない機能が分からない
- エコシステムがまだ若い（Spatie のクレートも 0.1.0 で「安定版ではない」）。Laravel PHP のサードパーティパッケージの多くは、
  まだ Rust 版がない
- 本リポジトリは「将来の商用製品」として品質とセキュリティの基準を課している（AGENTS.md §1）。
  ベータ版のフレームワークを本番の土台にするなら、それを受け入れる判断と ADR が必要になる

### 5.2 機能の差（Scrumwala 固有）

| 課題 | 内容 | 対策の候補 |
|---|---|---|
| メール（SMTP） | 標準のトランスポートは Resend / SES / log だけ | 自前の `Transport` を実装する（`lettre` で SMTP）/ Resend か SES に移る（**外部サービスへのデータ送信になるため、AGENTS.md §11 に従い人間の承認が必要**） |
| パスワードリセット | トークンがキャッシュに保存される。メールはキュー経由で送られる | database のキャッシュとキューのテーブルを追加し、キューワーカーを常に動かす。発行済みのトークンは切替時に失効させる |
| スケジューラ | UTC で評価される | 05:30 をサーバのタイムゾーンから UTC に換算する。夏時間がある場合は `when` で判定する |
| AI SDK | `laravel/ai` に相当する機能がない | HTTP クライアントで自作する。テストではフェイクを使う（実際のプロバイダは呼ばない方針を守る） |
| 開発ツール | `laravel/boost` が使えない | Laravel Rust に付属するエージェント向けスキルを確認し、`docs/ai/oss-registry.md` を見直す |

### 5.3 互換性（データ・認証）

- **パスワード**: 既存の `$2y$` ハッシュを Rust 側の `hash::check` で検証できるかは**公式に記載なし**。
  移行の前に、実データの形式で確認する（できない場合は、全ユーザーにパスワードを再設定してもらう必要がある）
- **セッションと Cookie**: 互換性は公式に記載なし。方式 A では「切替時に全員再ログイン」で避けられる。
  方式 B では避けられないため、最も大きな検証項目になる
- **remember me**: Rust 側はパスワードハッシュの指紋を Cookie に含める方式である。PHP 版の Cookie は引き継げない前提にする
- **スキーマ**: 既存のテーブル定義（`increments` = INT UNSIGNED、`users.password` が 60 文字、NULL を許すタイムスタンプ、
  `email_verified_at` がない）を Rust のモデル型に対応させられるか（**要検証**）。
  PHP 版の `migrations` テーブルの扱いも**公式に記載なし**

### 5.4 issue の並び順（Critical）

- 並び順の不整合は「決して起きてはならない」（AGENTS.md §1）。移植で挙動が変わるのは最大のリスクである
- 現行の 5 つの操作（`store`、`quickAdd`、`sortorder`、`sprintchange`、`statuschange`）を、
  `IssueOrderingTest` と同じケースで検証する
- T11（同じ秒に追加すると、同じ前要素を指してしまう問題）は、移行の段階では**現行と同じ結果を再現する**。
  修正は別の spec で扱う（移行と挙動の変更を混ぜない）

### 5.5 テストと品質ゲート

- PHPUnit 約 60 ケースは Rust で書き直す必要がある。書き直したテストで書き直したコードを検証することになるので、
  **言語に依存しない契約テスト**（Playwright の HTTP テストと既存の E2E）を先に作り、現行の PHP 版で全件が通る状態にしておく
- CI（`ci.yml`）の `test` ジョブを Rust 向け（`cargo test`、MariaDB のサービスコンテナ）に変える。
  SAST（semgrep）と依存の監査（`cargo audit` / `cargo deny`）も追加する
- 静的解析の状況は改善する（現状は PHP に型検査がない。Rust ではコンパイラが型を検査する）

### 5.6 既知の技術的負債の扱い

| ID | 移行時の方針案 |
|---|---|
| T3 所有者・テナントのスコープがない | 移行では現行どおり再現し、直後に Critical の変更として修正する |
| T11 並び順 | 現行どおり再現する（§5.4） |
| T12 `{!! !!}` による XSS | Jinja の自動エスケープで解消される（`|safe` を禁止事項にする） |
| T12 存在しないリダイレクト先、列の入れ替わり | 契約に合わせて修正する |
| T13 ビューからの DB 参照 | 構造上、解消される |

### 5.7 運用・体制

- ホスティングが未定義である（AGENTS.md §2）。単一バイナリと、マイグレーション・スケジューラ・キューワーカーの運用方法を新しく決める必要がある
- ビルドが遅くなる（Cloud でのコールドビルドの中央値は約 3 分）。CI の時間とキャッシュの設計が必要
- Rust に詳しい保守担当が必要。AI による実装を前提にしても、レビューする側に Rust の知識が要る
- 関係するドキュメント（AGENTS.md、`docs/architecture/architecture-rules.md`、README、`DESIGN.md`、`docs/ai/oss-registry.md`）の全面的な更新

### 5.8 工数の目安（参考。PoC での検証はしていない）

| 作業 | 目安 |
|---|---|
| 契約テストの整備（現行の PHP 版で全件が通る状態まで） | 1〜2 人週 |
| PoC（ログイン、プロジェクト一覧、`issues/sortorder`、メール 1 通） | 1 人週 |
| 本実装（ハンドラ、モデル、並び順、テンプレート約 37、認証、メール、スケジューラ） | 3〜5 人週 |
| 並行稼働での比較、切り替え、ドキュメント | 1〜2 人週 |

---

## 6. まとめ（結論）

1. **Laravel Rust は Laravel 公式の新しいフルスタックフレームワークである**。Axum / Tokio の上に、Laravel の規約を
   型安全な Rust で作り直したもの。機能は「Laravel PHP とほぼ同等」とされるが、**2026-12-01 に出たばかりのベータ版（0.x）** である。
2. **公式の移行情報は限られている**。示されているのは次の 2 点だけで、移行ガイド・自動変換ツール・PHP 版とのセッション互換は、
   いずれも公式に記載がない。
   - 「Laravel PHP は保守モードに入らず、並行して開発が続く」
   - 「同じ DB で PHP 版と Rust 版を並べて動かし、少しずつ移行できる」
3. **Scrumwala を移行することは技術的には可能だが、作業の大部分は書き直しになる**。主な理由は次のとおり。
   - テンプレートを Blade から Jinja に変える必要がある
   - SMTP でのメール送信がない
   - パスワードリセットの仕組みが変わる
   - スケジューラが UTC で動く
   - `laravel/ai` に相当する機能がない
   - テストを書き直す必要がある
4. **推奨: 今すぐは移行せず、安定版（1.0）を待ちながら、移行の前提を整える**。
   - 今やること（移行するかどうかに関係なく価値がある）:
     - `http-routes.md` を言語に依存しない契約テストにする
     - issue の並び順を独立したテストで固める
   - 1.0 が出た後に PoC を行う。対象はログイン、`issues/sortorder`、メール 1 通。次の 3 点を実データの形式で確かめる。
     - bcrypt の互換性
     - MariaDB のスキーマとの対応
     - SMTP の自作トランスポート
5. **移行する場合の方式は「A 一括移行」を推奨する**。Scrumwala は小さく、公式が示す段階移行（B）では
   セッション互換という最も不確かな問題を抱えることになるため。負荷の高い部分が出てきたときに限り、
   C（一部だけ Rust 化）を検討する。
6. **移行を始める判断基準**（いずれかに当てはまったら、Critical トラックで spec と ADR を起こす）:
   - Laravel Rust 1.0 が出て、移行ガイドか PHP 版との互換性の情報が公開された
   - 商用化で、単一バイナリの配布や、実行コスト（CPU・メモリ・起動時間）の削減が要件になった
   - 保守体制の主な言語が Rust に移った

### 未解決事項

- bcrypt（`$2y$`）の互換性、既存スキーマとモデル型の対応、`sql_mode` とタイムゾーン（いずれも要検証）
- メールの送信手段をどうするか（SMTP を自作するか、外部サービスに移るか）
- ホスティング（自前のサーバーか Laravel Cloud か）
- 切替時に、全セッションと発行済みのリセットトークンを失効させてよいか

---

## 7. 出典一覧（参照日: 2026-12-04）

### 一次情報（Laravel 公式）

- [Introducing Laravel Rust](https://laravel.com/blog/introducing-laravel-for-rust) — Taylor Otwell、2026-12-01
- [Laravel Rust is here, and Laravel Cloud now runs your framework](https://laravel.com/blog/laravel-rust-and-laravel-cloud-for-every-framework) — Aaron Francis、2026-12-01
- [A letter to the Laravel community](https://laravel.com/blog/a-letter-to-the-laravel-community) — Taylor Otwell、2026-12-01
- [Laravel Rust: 18× the throughput of Laravel PHP](https://laravel.com/blog/laravel-rust-benchmark) — Sam Rose、2026-12-01（2026-12-03 追記）
- [Laravel Rust ドキュメント（0.x）目次](https://laravel.com/rust/docs)。参照したページ:
  [Installation](https://laravel.com/rust/docs/installation) ·
  [Routing](https://laravel.com/rust/docs/0.x/routing.md) ·
  [Templates](https://laravel.com/rust/docs/0.x/templates.md) ·
  [Session](https://laravel.com/rust/docs/0.x/session.md) ·
  [CSRF](https://laravel.com/rust/docs/0.x/csrf.md) ·
  [Database](https://laravel.com/rust/docs/0.x/database.md) ·
  [Migrations](https://laravel.com/rust/docs/0.x/migrations.md) ·
  [Authentication](https://laravel.com/rust/docs/0.x/authentication.md) ·
  [Resetting Passwords](https://laravel.com/rust/docs/0.x/passwords.md) ·
  [Hashing](https://laravel.com/rust/docs/0.x/hashing.md) ·
  [Encryption](https://laravel.com/rust/docs/0.x/encryption.md) ·
  [Mail](https://laravel.com/rust/docs/0.x/mail.md) ·
  [Task Scheduling](https://laravel.com/rust/docs/0.x/scheduling.md) ·
  [Testing](https://laravel.com/rust/docs/0.x/testing.md)
- [laravel/rust-framework（GitHub）](https://github.com/laravel/rust-framework)

### 二次情報（補足。内容は一次情報で確認していない）

- [This blog now runs on Laravel Rust](https://freek.dev/3244-this-blog-now-runs-on-laravel-rust) — Freek Van der Herten、2026-12-01
- [spatie-laravel-csp（docs.rs）](https://docs.rs/spatie-laravel-csp/latest/spatie_csp/)
- [What Laravel Rust means for a PHP developer](https://albertoarena.it/posts/what-laravel-rust-means-for-a-php-developer/)
- [Laravel Rust: What It Is, How to Install It, and Is It 18x Faster?](https://markodenic.com/laravel-rust/)

### 本リポジトリ

- `routes/web.php`、`routes/console.php`、`app/*.php`、`app/Http/Controllers/IssuesController.php`、`app/Ai/Agents/IssueSummarizer.php`
- `specs/001-platform-upgrade/contracts/http-routes.md`（HTTP の契約）
- `docs/architecture/architecture-rules.md`（技術的負債 T3〜T13）、`docs/wiki/08-data-model.md`
- `database/migrations/`、`config/mail.php`、`.env.example`、`composer.json`
