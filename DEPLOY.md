# Put the app online

## What the host needs

- PHP 8.3 or newer with the `pdo_sqlite`, `curl`, `mbstring`, `openssl` and `fileinfo` extensions
- A persistent disk, HTTPS and SSH access
- A way to point the domain at a subfolder (often called document root or web root)

Composer and Node are not needed on the server.

## Build the package

On your computer:

```
php release.php
```

This makes `release/content-timeline.zip`. It leaves out `.env`, your database, your images and your old data.

## First install

1. Upload the zip to a new folder on the server, outside the public web folder, for example `~/content-timeline`. Unzip it there.
2. Point the domain's document root at `~/content-timeline/public`. **Never point it at the main folder:** visitors could then download your database and `.env`.
3. In the SSH terminal, open the folder and create the settings file:

   ```
   cd ~/content-timeline
   cp .env.production.example .env
   ```

4. Edit `.env` and set `APP_URL` to your address, starting with `https://`.
5. Set up the app:

   ```
   php artisan key:generate --force
   php artisan migrate --force
   php artisan optimize
   ```

6. Create the client demo account. The command prints a random password once:

   ```
   php artisan content:demo client@your-domain.example
   ```

7. Open your address and log in. Then open `https://your-address/.env` and `https://your-address/database/database.sqlite`. Both must show "Not found". If either downloads, take the site down and fix step 2.

If pages show a server error, check that PHP can write to `storage`, `bootstrap/cache` and `database`, then read the newest file in `storage/logs`.

## Update later

1. Back up `.env` and `database/database.sqlite`.
2. Build a new zip and unzip it over the same folder. It does not contain those files, so they are kept.
3. Run `php artisan migrate --force` and `php artisan optimize`.

## Settings

- Run `php artisan optimize` again after every change to `.env`.
- Visitors cannot register. To allow it, set `ALLOW_REGISTRATION=true`.
- "Forgot password" and new registrations need a mail provider that offers SMTP. Set these in `.env`: `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`. Until then, both pages tell visitors that the site cannot send email.
- The tap-to-fill demo logins never appear in production, and `php artisan db:seed` refuses to run there.
- Keep `APP_KEY` safe. Without it, saved Instagram tokens cannot be read.
