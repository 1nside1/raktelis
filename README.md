# Raktelis

A game key marketplace in the style of Eneba, built as an internship assignment.
Student demo, not affiliated with Eneba.

**Stack:** React, TypeScript, Vite and Tailwind (`frontend/`), Laravel 13 REST API on PHP 8.5 (`backend/`), Neon Postgres, one Docker service on Render.

The plan is in [docs/PLAN.md](docs/PLAN.md), the reasons behind it in [docs/DECISIONS.md](docs/DECISIONS.md), and the AI chat history in [docs/ai-chat-history.md](docs/ai-chat-history.md).

## Run it locally

You need PHP 8.5 with `pdo_pgsql`, Composer, Node 26, and a Neon project with a `dev` and a `test` branch.

1. In `backend/`: run `composer install` and copy `.env.example` to `.env`.
2. Run `php artisan key:generate`, then fill in `DB_URL` and `TEST_DB_URL` in `.env`.
3. Run `php artisan migrate --seed` to create the tables and the demo catalog, then `php artisan serve`.
4. In a second terminal, in `frontend/`: run `npm install`, then `npm run dev`.
5. Open http://localhost:5173.

## Checks

- `backend/`: `php artisan test`. This erases the `test` branch, and stops if `TEST_DB_URL` is missing or has the same host as `DB_URL`.
- `frontend/`: `npm run lint`, `npm test` and `npm run build`.

## Known limitations

- **The cart is empty after you sign out and in again.** It is kept in the browser, and signing out clears it so that the next person on a shared computer does not see it. Saving the cart in the account would solve this, and would also show it on other devices, but needs a database table and a rule for merging it with a guest cart.
- **No email service:** registration shows that an email is already used, emails are not verified, and a password cannot be reset.

The reasons are in [docs/DECISIONS.md](docs/DECISIONS.md#known-limitations).

## Seed production

1. In Render, set `SEED_ON_START=true` and save. Render deploys again and seeds when the container starts.
2. Check the log for "CatalogSeeder ... DONE" and "HomeSeeder ... DONE", then open the store.
3. Set `SEED_ON_START=false`.

To run only one seeder, without touching products and keys, also set `SEED_CLASS` in step 1 and remove it in step 3:

- `HomeSeeder` fills the homepage.
- `DemoUserSeeder` creates the demo account. Until it exists, "Use demo account" shows an error.
