# Content timeline

A Laravel app for planning and tracking blog posts, Instagram posts, videos and newsletters in date order. People register and log in, and each person sees only their own content.

## Start

Needs PHP 8.3 or newer with SQLite. In a fresh copy, run `composer run setup` once.

```
php artisan serve
```

Open http://localhost:8000.

## Sample logins

Four ready-made accounts with sample content, for local use only. Their logins are in `database/seeders/DatabaseSeeder.php`. To add them:

```
php artisan db:seed
```

Running it again adds nothing twice. The login page lists them for one-tap filling, except when `APP_ENV=production`. Delete these accounts before you put the app online.

## Connect Instagram

Instagram only allows this for professional accounts (Business or Creator). You can switch for free in the Instagram app settings.

1. Go to https://developers.facebook.com/apps and create an app with the Instagram product.
2. Open the Instagram "API setup with Instagram login" page, add your account, and generate an access token. It needs the `instagram_business_basic` permission.
3. In this app, open Instagram, paste the token and choose Connect Instagram.

Tokens last 60 days. Syncing renews the token when it is more than a week old, so sync at least once every 60 days.

Sync only reads from Instagram. It never posts, and scheduled items are not published for you.

## Import from the first version

The first (Node) version kept its content in `data/content.db`. Register, then copy its items into your account:

```
php artisan content:import you@example.com
```

## Your data

- Accounts, content and Instagram images: `database/database.sqlite`
- `.env` holds `APP_KEY`, which decrypts the stored Instagram tokens. Keep it private and back it up with the database.

## Passwords and email

- New passwords need at least 8 characters, with upper and lower case letters, a number and a symbol. Older passwords keep working until they are changed.
- **Forgot password** on the login page emails a link that works for 60 minutes. Until you set up email, the message is written to `storage/logs/laravel.log`. To send real emails, set the `MAIL_` values in `.env` to your mail provider's SMTP details, with `MAIL_MAILER=smtp`.
- New accounts must enter a 6-digit code sent to their email before they can use the app. A code works for 10 minutes and 5 tries. People can ask for up to 5 new codes an hour. Sample and `content:demo` accounts skip this.
- **Change password** is in the header after login. It logs out your other devices.

## Put it online

On Vercel, follow [DEPLOY-VERCEL.md](DEPLOY-VERCEL.md). On a normal PHP host, follow [DEPLOY.md](DEPLOY.md).

## Test

```
composer test
```
