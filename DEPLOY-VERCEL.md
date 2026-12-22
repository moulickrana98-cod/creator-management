# Put the app on Vercel

Vercel runs the app as a container built from the `Dockerfile`. Accounts, content and Instagram images live in a hosted Postgres database, because Vercel does not keep files.

## Before you start

- Vercel's free Hobby plan is for personal, non-commercial use. For client or business work, use a paid plan.
- Vercel's container support is in beta.
- You need Node on your computer. You do not need Docker or Git.
- The setup commands need a PHP with a recent Postgres library. On this computer that is `C:\php85\php.exe`. The WAMP PHP is too old to connect to Neon.

Run every command in `C:\content_creator`.

## 1. Create the project

```
npx vercel@latest login
npx vercel@latest link
```

Accept the suggested answers and create a new project.

## 2. Add the database

1. In the Vercel dashboard, open the project, then Storage, and add **Neon** (Postgres).
2. Choose Singapore. The app runs there too, as set by `regions` in `vercel.json`. If you choose another place, change that value to match: the app is very slow when they are far apart.
3. Connect the database to the project's Production environment. Do not set a custom prefix.

This gives the app its database address (`DATABASE_URL_UNPOOLED`) automatically.

## 3. Add the app key

Print a new key, then paste it when the second command asks for the value:

```
php artisan key:generate --show
npx vercel@latest env add APP_KEY production
```

Keep a private copy of the key. Without it, saved Instagram tokens cannot be read.

## 4. Set up the database

1. Copy `.env.vercel.example` to `.env.vercel`.
2. In Neon, copy the connection string with connection pooling turned **off**. Paste it after `DB_URL=`, inside double quotes.
3. Create the tables, then the client's login. The second command prints a random password once:

```
C:\php85\php.exe artisan migrate --force --env=vercel
C:\php85\php.exe artisan content:demo client@your-domain.example --env=vercel
```

## 5. Deploy

```
npx vercel@latest deploy --prod
```

Open the address it prints and log in.

## Update later

Run the deploy command again. If the update adds a file in `database/migrations`, run the `migrate` command from step 4 first.

## If something goes wrong

- **Server error on every page:** check that `APP_KEY` is set for Production and the database is connected, then deploy again. Settings only apply to new deployments.
- **Details of an error:** open the project's Logs in the Vercel dashboard.

## Settings

- Visitors cannot register. To allow it, add `ALLOW_REGISTRATION` with the value `true` in the project's environment variables and deploy again.
- "Forgot password" and new registrations need a mail provider that offers SMTP. Add these in the project's environment variables and deploy again: `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`. Until then, both pages tell visitors that the site cannot send email.
- The tap-to-fill demo logins never appear online.
