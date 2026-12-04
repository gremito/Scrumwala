> **このリポジトリについて**
>
> 本リポジトリは [modestkdr/Scrumwala](https://github.com/modestkdr/Scrumwala)（2015〜2016 年開発、Laravel 5.1）の fork です。
> 元の機能（プロジェクト・スプリント・課題管理、ドラッグ＆ドロップでの並べ替え、期限リマインドメール）はそのまま引き継ぎ、
> 将来の商用利用も見据えて保守・近代化を進めています。fork 後に対応した主な内容は次のとおりです。
>
> - **プラットフォーム刷新**: PHP 7.0 → 8.6、Laravel 5.1 → 13、PHPUnit 4.7 → 13、Bootstrap 5.3 / jQuery 4.1 に更新
>   （[ADR 0002](docs/architecture/adr/0002-platform-upgrade-php86-laravel13.md)）。廃止された `illuminate/html` はリポジトリ内の Form ヘルパーに置き換え
> - **開発環境**: Docker Compose（PHP 8.6 + MariaDB）で開発・テストを統一
> - **品質保証**: 認証・プロジェクト・課題の並び順・スプリント・期限リマインドの特性テスト（PHPUnit）と、Playwright + axe による E2E／アクセシビリティテストを追加
> - **CI/セキュリティ**: GitHub Actions でテスト・E2E・シークレットスキャン・SAST・ワークフロー lint を実行し、nightly で trivy / semgrep を実行
> - **AI 機能・AI 駆動開発**: `laravel/ai`（AI SDK）と `laravel/boost`（開発用 MCP）を導入。Spec Kit による仕様駆動の開発フローと、
>   Claude Code / Codex 向けのエージェントルール（[AGENTS.md](AGENTS.md)）を整備
> - **ドキュメント**: 日本語のユーザーガイド（[docs/wiki](docs/wiki/README.md)）、設計ルール・ADR・セキュリティ／テスト方針（`docs/`）を追加

### Scrumwala
Laravel で作られた、あなた専用の Scrum/アジャイル Web アプリ

### 機能
* プラン（計画）ビューとワーク（作業）ビューでプロジェクトを作成・管理
* プロジェクト内の課題（issue）をスプリントにまとめる
* 課題・アクティブなスプリント・プロジェクトに期限を設定
* 期限が近づいた課題の一覧をメールでリマインド
* レスポンシブ UI（*Bootstrap のおかげです*）

### スクリーンショット

*プロジェクト: プランビュー*
![alt tag](https://raw.githubusercontent.com/modestkdr/Scrumwala/master/screenshots/project-plan-view.png)


*プロジェクト: ワークビュー*
![alt tag](https://raw.githubusercontent.com/modestkdr/Scrumwala/master/screenshots/project-show-view.png)

### インストール手順
Scrumwala をインストールするには、リポジトリをクローンします:

```
$ git clone https://github.com/modestkdr/scrumwala.git.
```


次に、プロジェクトのルートディレクトリに移動し、依存パッケージをインストールします:

```
$ composer install
```

続いて、`.env` ファイル（ルートディレクトリ）とデータベース設定（`config/database.php`）を構成します。その後、データベースを作成してマイグレーションを実行します:

```
$ php artisan migrate
```

### 開発（Docker — 推奨）
Scrumwala は PHP 8.6 + Laravel 13 で動作します（ADR 0002）。全員が同じランタイムと MariaDB を使えるよう、開発とテストは
Docker 上で実行します:

```
$ scripts/setup-ai.sh            # .env, image, composer install, app key, agent tooling (idempotent)
$ docker compose up -d --wait    # http://127.0.0.1:8080
$ docker compose exec -T app php artisan migrate --force
$ docker compose run --rm -T app php artisan test   # PHPUnit 13 (scrumwala_test database)
$ scripts/verify.sh              # lint + tests + secret scan (same as CI)
```

Laravel 5.1 版の既存チェックアウトからアップグレードする場合: 暗号化キーの形式が変わったため、
`docker compose run --rm -T app php artisan key:generate` を一度実行してください（全員の再ログインが必要になります）。

AI 機能（`laravel/ai`）: ローカルの `.env` に、使用するプロバイダーのキー（`OPENAI_API_KEY`・`ANTHROPIC_API_KEY`・
`GEMINI_API_KEY` のいずれか）と、必要に応じて `AI_DEFAULT_PROVIDER` を設定してください（`.env.example` を参照）。
テストではキーは不要です — `Agent::fake()` を使用します。コーディングエージェントは `.mcp.json` から Laravel Boost MCP
サーバーを利用します。これは `app` コンテナ内で動作するため、先に Docker を起動してください。

Laravel Rust 版（移行作業中・本番未使用。spec 003 / ADR 0003）: `rust/` にあり、Docker だけでビルド・起動できます
（ホストに Rust は不要）。既定の `docker compose up` では起動しません:

```
$ docker compose --profile rust up -d --wait rust   # http://127.0.0.1:8081/up（初回はビルドに数分かかります）
$ docker compose --profile rust run --rm -T rust cargo test
```

ユーザーガイド（日本語・スクリーンショット付き）: [docs/wiki](docs/wiki/README.md) ·
コントリビューターおよび AI エージェント向けルール: [AGENTS.md](AGENTS.md) · UI ルール: [DESIGN.md](DESIGN.md) ·
環境の詳細: [docs/ai/environment.md](docs/ai/environment.md)

### ライセンス
Scrumwala は MIT ライセンスで提供されています。コードの誤りや改善点を見つけた場合は、ぜひ <a href="https://github.com/modestkdr/scrumwala/issues">issue</a> を作成するか、プルリクエストを送ってください！
