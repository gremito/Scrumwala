# 1. はじめに（起動・ログイン・ユーザー登録）

[← Wiki トップ](README.md)

## ローカルで起動する

Scrumwala は Docker Compose で動かします（PHP はホストではなくコンテナ内で実行します）。

```bash
scripts/setup-ai.sh                                     # 初回のみ（冪等）
docker compose up -d --wait                             # アプリ → http://127.0.0.1:8080
docker compose exec -T app php artisan migrate --force  # DB は tmpfs のため、起動のたびに実行
```

ブラウザで <http://127.0.0.1:8080> を開くと、ログイン画面にリダイレクトされます。
停止は `docker compose down` です（DB は tmpfs なので **停止するとデータは消えます**）。

## ログイン

URL: `/auth/login`

![ログイン画面](images/01-login.png)

| 項目 | 説明 |
|---|---|
| E-Mail Address | 登録時のメールアドレス |
| Password | パスワード |
| Remember Me | チェックするとブラウザを閉じてもログイン状態を保持します |
| Forgot Your Password? | [パスワード再設定](#パスワードを忘れた場合)画面へ |

ログインに成功するとプロジェクト一覧（`/projects`）に移動します。

### ログインに失敗した場合

メールアドレスまたはパスワードが一致しないと、フォーム上部と画面右上の 2 か所にエラーが表示されます。
入力したメールアドレスは残り、パスワード欄は空に戻ります。

![ログイン失敗時のエラー表示](images/02-login-error.png)

## ユーザー登録

URL: `/auth/register`（ナビゲーションバー右上の **Register**）

![ユーザー登録画面](images/04-register.png)

| 項目 | 説明 |
|---|---|
| Name | 表示名。ログイン後、画面右上に表示されます |
| E-Mail Address | ログイン ID になるメールアドレス |
| Password / Confirm Password | パスワード（確認用と一致させる） |

**Register** を押すと、そのままログインした状態でプロジェクト一覧に移動します。
まだプロジェクトが無い場合は次のように表示されるので、**Create your first project** から最初のプロジェクトを作成します。

![プロジェクトが無いときのプロジェクト一覧](images/05-projects-empty.png)

> プロジェクトが 1 件も無い間は、ナビゲーションバーに **Issues** メニューが表示されません（課題はプロジェクトに属するため）。

## パスワードを忘れた場合

URL: `/password/email`（ログイン画面の **Forgot Your Password?**）

![パスワード再設定メールの送信画面](images/03-password-reset-request.png)

登録済みのメールアドレスを入力して **Send Password Reset Link** を押すと、再設定用リンクがメールで送信されます。
ローカル環境では `.env.example` の既定値が `MAIL_MAILER=log` のため、メールは送信されずにアプリのログ（`storage/logs/`）に出力されます。

> 再設定後のリダイレクト先にルートが無いという既知の問題があります（[既知の問題](09-known-issues.md) の T12）。

## ログアウト

画面右上のユーザー名をクリックし、**Logout** を選びます。

![ユーザーメニュー](images/32-nav-user-menu.png)

ログアウトするとログイン画面に戻ります。

![ログアウト後](images/33-after-logout.png)

---

次へ: [2. プロジェクト](02-projects.md)
