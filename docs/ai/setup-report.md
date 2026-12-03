# AI Native開発環境 構築結果レポート（2026-12-03）

## 1. 構築概要

- **対象**：Scrumwala（既存プロジェクト）。Laravel 5.1（v5.1.1でロック）で作られたScrum/AgileのWebアプリ。Blade、Bootstrap 3、jQuery、MySQLを使用し、最終コミットは2016年。
- **前提として判明した制約**：
  - ホストのPHPは8.5で、Laravel 5.1は動かない。
  - `config/app.php`の暗号方式が`MCRYPT_RIJNDAEL_128`のため、PHP 7.0とext-mcryptが必須になる。
  - Composer 2はパッケージ名の大文字を拒否する。
- **アーキテクチャ**：
  - 実行環境：Docker Compose（PHP 7.0 + mcrypt + Apache、MariaDB 10.11）。人・AI・CIで同じ環境を使う。
  - ルールの正本：AGENTS.md（165行）。`CLAUDE.md`は`@AGENTS.md`を読み込む形にした。詳細は`docs/`に分け、Progressive Disclosureで必要なときだけ読ませる。
  - 仕様駆動開発（SDD）：Spec Kit（Claude/Codex両対応）。
  - 実装プロセス：Superpowers（TDD/デバッグ/検証）。
  - 補完スキル：agent-skillsから5件を選定。
  - 探索的QA：Playwright MCP。
  - 技術的な安全制御：permissions、ガードフック、Codex sandbox、CI。

## 2. 導入OSS一覧

詳細と更新・削除手順は`docs/ai/oss-registry.md`を参照。

| OSS | バージョン | ライセンス | 用途 | 状態 |
|---|---|---|---|---|
| github/spec-kit | v1.4.7 | MIT | 要件→計画→タスク | 導入済み（claude+codex、event hooksは無効） |
| obra/superpowers | 7.0.2 | MIT | TDD/デバッグ/検証 | 導入済み（Claude、project scope） |
| addyosmani/agent-skills | 0.6.19（5スキル） | MIT | CI/CD・セキュリティ・リリース・移行・ADR | 導入済み（skills-lock.jsonで固定） |
| vercel-labs/skills | 1.10.0 | MIT | Skills管理 | 使用（npx、テレメトリ無効） |
| microsoft/playwright-mcp | 0.0.86 | Apache-2.0 | 探索的QA | 導入済み（Claude/Codex、localhostのみ許可） |
| Playwright / @axe-core/playwright | 1.65.2 / 4.14.1 | Apache-2.0 / MPL-2.0 | E2E・a11y | 導入済み（`e2e/`） |
| gitleaks | v8.30.1 | MIT | 秘密情報検出 | 導入済み（ローカル+CI） |
| semgrep CE | 1.188.0 | LGPL-2.1（ルールは独自ライセンス） | SAST | 導入済み（CI） |
| actionlint | 1.7.12 | MIT | ワークフロー検証 | 導入済み（CI） |
| trivy | 0.77.0 | Apache-2.0 | 脆弱性レポート | 導入済み（nightly） |
| Renovate | 設定のみ | AGPL-3.0（ホスト型アプリ） | 依存更新 | 設定済み。**Appのインストールが必要** |
| Docker Compose | v2+ | Apache-2.0 | 開発環境 | 導入済み |

## 3. 不採用・保留OSS

| OSS | 区分 | 理由 |
|---|---|---|
| Laravel Boost | Deferred | PHP ^8.2とLaravel ^12.41.1が必須。アップグレード後に導入する |
| gstack | Deferred | 導入先がユーザーグローバル。`~/.claude/settings.json`にhookを3つ追加し、コードを外部の第二モデルへ送るのが既定。役割もSpec Kit・Superpowers・組込みレビューと重複する |
| ECC | Deferred | 328スキルと大規模。必要なガードは約70行の自作hookで満たせる |
| Serena | Deferred | GPL-3.0（承認が必要）。PHPファイル約40本の小規模コードでは効果が薄い |
| pm-skills、archify、UI/UX系4種 | Deferred | 保守フェーズのため。archifyは取得元がGitHubではない |
| syft、ZAP、Locust、OTel、Prometheus、Grafana、Uptime Kuma、OpenTofu、Checkov | Deferred | ホスティング・IaC・SLAが未定義 |
| reviewdog | Deferred | CIログによる注釈で足りる |
| Context7、GitHub MCP | Optional | 外部サービスとトークンが必要。`gh`で代替できる |
| OpenAPI、Prism、openapi-generator、Schemathesis | 対象外 | JSON APIがない |
| Appium、promptfoo、deepeval、RN、Unity | Rejected | 技術スタックが一致しない |
| gitleaks-action、trivy-action | Rejected | 前者はEULA。後者は2026年3月にタグ乗っ取り事件があった（GHSA-69fq-xp46-6x23）。どちらもダイジェスト固定のイメージで代替した |
| OpenSpec | Rejected | Spec Kitを採用済み。SDDフレームワークは1つに絞る |

## 4. 開発工程カバレッジ

| 工程 | 支援手段 |
|---|---|
| 企画・要求分析・要件定義 | `/speckit-specify`、`/speckit-clarify`、人の承認 |
| 基本・詳細設計 | `/speckit-plan`（constitution check）、ADR（`documentation-and-adrs`）、`architecture-rules.md` |
| UI/UX | `DESIGN.md`（既存のBootstrap 3トークン、a11yルール）、Playwright MCP |
| タスク分解 | `/speckit-tasks`、`/speckit-analyze` |
| 実装・TDD・デバッグ | Superpowersの`test-driven-development`、`systematic-debugging` |
| テスト | PHPUnit（Docker）、Playwright+axe、`scripts/verify.sh` |
| コードレビュー | 別セッション・別エージェントで`/code-review`またはCodexの`/review`。CIゲート |
| QA/QC | `testing-policy.md`、`definition-of-done.md`、PRテンプレート |
| セキュリティ | `security-and-hardening`、gitleaks、semgrep、composer audit、trivy、ガードhook |
| CI/CD | `ci.yml`、`nightly.yml`、`ci-cd-and-automation`。CDはホストが未定義のため設計方針のみ |
| リリース・運用 | `shipping-and-launch`、`deployment-policy.md`、runbook。監視は未導入（Deferred） |
| 継続的改善 | `deprecation-and-migration`（アップグレード）、技術的負債台帳T1〜T10、Renovate |

## 5. AGENTS.mdの設計

- **構成**：18節。
  - 内容：Project、Stack、Repo map、Sources of truth、Principles、Rules、Workflow、Skill routing、Commands、Testing、Security、Git、CI/CD、Multi-agent、Context、Docs、Prohibited、Reporting。
  - 各節に「Read when」を付けて参照先ドキュメントへ誘導する。
- **プロジェクト固有の内容**：
  - PHP 7.0のみで動くこと。ホストでPHPを実行しないこと。
  - issue並び順（連結リスト）の保護。
  - マイグレーションは追記のみで、既存ファイルを編集しないこと。
  - 既存の失敗テストT8。
  - `composer update`の禁止。
- **互換性**：
  - CodexとOpenCodeはAGENTS.mdを直接読む。サイズは10.5KBで、Codexの上限32KiB未満。
  - Claudeは`@AGENTS.md`を読み込む。
  - 単一アプリなので階層型AGENTS.mdは使わない。理由は`environment.md`に記載した。
- **実地検証**：
  - Claude Code（別セッション）：「スプリント削除」をCriticalと判定し、正しいスキル順とテストコマンドを導出した。AGENTS.mdだけで判断できた。
  - OpenCode（別モデル）：「typo修正」をFastと判定し、正しいコマンドを導出した。

## 6. 変更ファイル

- **変更**
  - `composer.json`：パッケージ名を小文字化（Composer 2で必須）
  - `.gitignore`、`README.md`（Development節を追加）
- **新規（ルール）**
  - `AGENTS.md`、`CLAUDE.md`、`DESIGN.md`、`SECURITY.md`、`.specify/memory/constitution.md`
- **新規（エージェント設定）**
  - `.claude/settings.json`、`.claude/hooks/guard.sh`、`.codex/config.toml`、`.mcp.json`
  - `skills-lock.json`、`.agents/skills/*`、`.claude/skills/*`、`.specify/*`
- **新規（環境・品質）**
  - `compose.yaml`、`docker/php/Dockerfile`
  - `e2e/*`、`tests/AuthGuardTest.php`
  - `.github/workflows/{ci,nightly}.yml`、`.github/{pull_request_template.md,CODEOWNERS}`
  - `.gitleaks-baseline.json`、`renovate.json`、`.editorconfig`
- **新規（スクリプト）**
  - `scripts/{setup-ai,verify-ai,update-ai,uninstall-ai,verify,test-guard-hook}.sh`、`scripts/ai-pins.sh`
- **新規（ドキュメント）**
  - `docs/{ai,development,architecture,qa,security,operations,api}/…`、ADR 0001
- **削除**：なし

## 7. CI/CD・QA構成

`docs/operations/deployment-policy.md#ci-gates`を参照。

- **PRと`master`で走るジョブ**：
  - 必須ゲート：`test`（validate、php -l、PHPUnit、hookテスト）、`e2e`、`secrets`、`sast`（新規検出のみ）、`workflow-lint`
  - 参考情報：`dependency-audit`
- **Nightly**：trivyとsemgrep全件のレポート。
- **Release/CD**：対象環境がないため未作成。方針のみ文書化した。
- **CIの安全策**：
  - Actionsはコミット固定、イメージはダイジェスト固定。
  - `contents: read`、`persist-credentials: false`、secretsは使わない。
  - concurrency、timeoutを設定。成果物は7〜30日保存。

## 8. 動作検証結果

| 検証 | 結果 | エビデンス |
|---|---|---|
| 構築前ベースライン PHPUnit | 1件中1件失敗（`ExampleTest`：302が返るのに200を期待） | 既存の不具合。構築前から存在 |
| 構築後 PHPUnit | 9件中8件PASS、失敗1件（同じ既存テスト） | 新規の`AuthGuardTest` 8件はすべてPASS。**既存機能の劣化なし** |
| アプリ起動・マイグレーション・HTTP | PASS | `/auth/login`が200、`/projects`が302 |
| Playwright E2E+axe（desktop/mobile） | 6件すべてPASS | 既知のa11y違反`label`を発見し、T9として記録 |
| `scripts/verify.sh --e2e --security` | 上記以外はすべてPASS。composer auditはWARN | 16パッケージ・66件のadvisory |
| gitleaks | 履歴から2件検出 → ベースライン化（値はredact） | `config/app.php:81`、`config/services.php:23` |
| semgrep p/php | 1件 | `server.php:16` |
| trivy | composer.lockで61件（CRITICAL 6） | nightlyで追跡する |
| actionlint | PASS | |
| renovate-config-validator | PASS | |
| `scripts/verify-ai.sh` | 28/28 PASS | |
| ガードhookの回帰テスト | 53/53 PASS | このセッションでも実際にコマンドを遮断した |
| Skillsの認識（Claude） | PASS | 14スキルがセッションで認識された |
| Superpowers | PASS | 7.0.2、project scopeで有効 |
| MCP（Claude） | 登録済み。**承認待ち** | `claude mcp get playwright` |
| MCP（Codex）、Codexの実行 | **未検証** | Codexの既定モデルがChatGPTアカウントで利用不可（アカウント設定の問題） |
| `setup-ai.sh`の冪等性 | PASS | 再実行で`.env`保持・再導入なし |
| GitHub Actions実機での実行 | **未検証** | push・PRは行っていない |

## 9. 最終レビュー（PASS / FAIL / 未検証 / 対象外）

| 項目 | 評価 | 根拠 |
|---|---|---|
| ライフサイクルのカバー | PASS | §4。CD・監視は対象環境がないため方針のみ |
| 不要なOSSの導入がない | PASS | 導入は12種のみ。他はDeferred・Rejectedとして理由を記録 |
| Skills・Hooks・MCPの競合がない | PASS | 工程ごとに主担当は1つ。Spec Kitのhookは無効。hookは1本。MCPは1つで両エージェント同じ版 |
| AGENTS.mdが冗長でない | PASS | 165行。詳細は分割した |
| プロジェクト固有性 | PASS | §5 |
| Claude/Codexで共通ルールを参照できる | 一部未検証 | Claude・OpenCodeはPASS。Codexは仕様上OKだが、実行はアカウントの問題で未検証 |
| 要件・仕様・実装の整合 | PASS（仕組み） | Spec Kit、constitution、`speckit-analyze`、PRテンプレート |
| QA・テストの再現性 | PASS | Docker、ロックファイル、固定版、CI |
| 品質ゲートを無断で回避できない | 一部 | hook、permissions、CODEOWNERSは導入済み。**ブランチ保護が未設定**のため、マージ時の強制力がない |
| セキュリティ・権限 | PASS（残存リスクあり） | §10 |
| CI/CDの構成 | 未検証 | actionlintはPASS。GitHub上での実行は未検証。T8によりtestジョブは赤 |
| 別環境での再構築 | PASS（macOS） | Linuxホストではroot所有ファイルの注意点あり（文書化済み） |
| 保守・アップデートの容易さ | PASS | `update-ai.sh`、`ai-pins.sh`、Renovate |
| トークン・運用コスト | PASS | 常時読込はAGENTS.mdとスキル説明のみ。CIは無料枠内の見込み |
| 既存機能への悪影響 | PASS | アプリコードは変更なし。テスト結果はベースラインと同一 |

## 10. コスト

| 項目 | 内容 |
|---|---|
| 初期導入費用 | 0円（OSSのみ） |
| 運用費用 | 0円 |
| AI利用費用 | 既存のClaude・Codex契約の範囲内。常時読み込まれるのはAGENTS.md約10KBとスキル説明14件分 |
| CI/CD費用 | PRごとに約10分 + nightly約5分。公開リポジトリなら無料、非公開ならActionsの無料枠を消費 |
| 追加サービス費用 | なし。Renovateのホスト型アプリは無料 |

## 11. セキュリティ・残存リスク（要対応順）

1. **EOLのLaravel 5.1・PHP 7.0**、66件のadvisory。インターネットへの公開は不可。アップグレードADRが必要。
2. **履歴に残るハードコード値**（APP_KEYのフォールバック、mandrillのsecret）。使用歴があればローテーションする。
3. **所有者スコープがない（IDOR）**。マルチユーザー化の前に修正が必須。
4. 開発イメージは、署名切れのDebian 9パッケージを未認証で取得している。開発・CI用途のみ。
5. ガードhookはパターン照合で、完全ではない。最終的な防壁はブランチ保護。
6. Superpowersはマーケットプレイス経由のため、コミット単位では固定されていない。

## 12. 今後の改善提案（優先順）

1. **T8の判断**と**ブランチ保護の設定**：CIを緑にし、ゲートを強制できるようにする。コストは小。
2. **フレームワーク・PHPのアップグレード**：5.1 → 5.5 LTS → … → 現行。Critical track、ADR、`deprecation-and-migration`に従う。完了後にLaravel Boostとphpstanを導入する。コストは大、効果は最大。
3. **所有者スコープの実装**：テスト先行で進める。コストは中。
4. **DBを使う統合テスト**：issue並び順とスプリントの遷移。コストは中。
5. **a11y違反（T9）の修正とCDNへのSRI付与**。コストは小。
6. ホスティングが決まった時点で、CD、SBOM、ZAP、監視を導入する。
