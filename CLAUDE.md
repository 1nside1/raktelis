# Raktelis

An Eneba-style game key marketplace, built for an internship assignment. Read `docs/PLAN.md` for scope and phases, and `docs/DECISIONS.md` for the reasons behind them.

**Stack:** React + TypeScript + Vite + Tailwind in `frontend/`, Laravel 13 REST API on PHP 8.5 in `backend/`, Neon Postgres, one Docker service on Render.

## How we work

- Work on one phase at a time. Start the next only when the user says so.
- Every phase ends in this order:
  1. Run the checks and update `docs/WALKTHROUGH.md`; the user tests locally.
  2. Export the chat with `node scripts/export-chat.mjs`.
  3. Commit and push when the user says so. Render deploys.
  4. Check the live site: `/api/health`, `/api/health/db`, this phase's tests, and a quick pass over earlier phases.
- Do not walk the user through the code or ask the 3 questions at the end of a phase. Both wait until the project is submitted.
- Keep `docs/WALKTHROUGH.md` up to date in simple language. The user studies the code from it.
- The user is new to Laravel and React and must be able to explain all of the code. Prefer simple, short code over clever code.
- Ask before adding a library or changing a decision. Record changes in `docs/DECISIONS.md`.
- Commit only when the user asks.

## Code rules

- Money is always integer euro cents.
- The server decides prices, stock and totals. Never trust values from the browser.
- Controllers stay thin: validate, call a service, return JSON.
- `/api/health` must never touch the database, session or cache.
- No dead buttons or links. If a feature is not built, do not show it.
- UI text is in English. The footer says "Student demo, not affiliated with Eneba".
- Match the screenshots in `docs/design` (local only, not in git) on desktop and mobile.

## Data and secrets

- Tests run on the Neon `test` branch, never on `dev` or `production`, because they erase data. Never use SQLite.
- Never put the production database URL or `APP_KEY` in a local `.env`. Production is seeded only inside Render, with `SEED_ON_START=true`.
- Never change the production `APP_KEY` after seeding: existing product keys would become unreadable.
- No secrets in code, chat or commits. The user enters them into `.env` and Render.
- Keep the assignment PDF and `docs/design` out of git.
