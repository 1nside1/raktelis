# Decisions

Why Raktelis is built the way it is: each choice, one alternative, and what the alternative would cost or gain.
The full plan is in [PLAN.md](PLAN.md). When a decision changes, update it here and add a line to the change log.

## Product

| Decision | Why | Alternative and trade-off |
|---|---|---|
| English only, prices in EUR, no working language selector | The brief is in English, and any reviewer can follow it. "English \| EUR" is plain text, not a button | English and Lithuanian: closer to the design, but every label and database title needs two versions |
| Name and logo: Raktelis ("little key") | Eneba's logo is its trademark, and this site is public | Eneba's logo: closer match, but looks like the real company |
| Footer: "Student demo, not affiliated with Eneba" | Visitors must not mistake this for a real shop | None considered: a public lookalike needs it |
| Steam cover URLs stored in the database, generated cover as fallback | Real covers make the store look right, and the fallback handles missing or broken ones | Copying images into the app: no dependence on Steam, but we would store and republish the artwork |
| Shared demo account behind a "Use demo account" button | Reviewers reach checkout in one click. `/api/auth/demo` signs them in, so no password sits in frontend code | Registration only: no shared history, but more effort to review. With the demo account, reviewers see each other's orders and share its stock limit |
| Checkout is built before search | The purchase flow matters most, so it is safe earliest | Search first: more time for it, but a delay would hit checkout |

## Architecture

| Decision | Why | Alternative and trade-off |
|---|---|---|
| One Render service: Laravel serves the built React app | One origin, so cookies work without CORS | React on Vercel: faster page loads during cold starts, but cross-site cookies and two deployments |
| Sanctum cookie sessions, email + password | Page scripts cannot read the session cookie. No email service needed | Bearer token in localStorage: simpler requests, but an injected script could steal it |
| Laravel Herd locally | Light, and PHP 8.5 and Composer are already installed | Docker Desktop: matches production, but needs WSL 2 and more memory |
| PHP 8.5 with Apache in Docker | Same PHP version as Herd, and one process to configure | Nginx + PHP-FPM: lighter under load, but two processes |
| Separate Neon branches for dev and test | Tests erase their data and need real Postgres features | SQLite: faster, but no `pg_trgm` or real row locks |
| Production is seeded inside Render | Product keys are encrypted with `APP_KEY`, so the app that decrypts them must also encrypt them | Seeding from a PC: no redeploy, but the production key and database URL would sit on that PC |
| `/api/health` makes no database call; `/api/health/db` does | An uptime monitor can call the first without keeping Neon awake | One combined check: simpler, but it wakes the database every time |
| One endpoint per homepage block | A slow or broken block does not affect the others | One `/home` response: fewer requests, but blocks fail together |
| Rate limits count in a file cache on the server | Simple, and does not wake the database | Database cache: counts survive a restart, but every limited request queries Neon |
| Tests have their own `TEST_DB_URL` and stop if it is missing or has the same host as `DB_URL` | Tests erase data, so they must never reach `dev` by mistake | A separate `.env.testing` file: Laravel supports it, but without the file tests would silently use `dev` |
| Migrations run when the container starts, and a failed migration stops the start | Free Render has no pre-deploy step, and code never runs on outdated tables | Start anyway: the site stays up if Neon is down during a restart, but it could run on the wrong tables |
| Small `useApi` hook and React Context | Little code, and all of it explainable | TanStack Query: caching and retries, but another library to learn |

## Checkout

| Decision | Why | Alternative and trade-off |
|---|---|---|
| Cart in the browser, priced by the server | Works for guests, and the browser is never trusted for prices | Cart in the database: follows the user across devices, but needs guest carts and merging |
| Creating an order reserves its keys for 15 minutes | A buyer cannot lose the key while paying | Assign at payment: no stock held by abandoned orders, but "sold out" can appear at the last moment |
| Decline or cancel releases the keys at once; "Try again" makes a new order | Stock is never stuck behind a failed payment | Keep the reservation for a retry: safer for that buyer, but blocks others |
| Unique checkout token per user | A double click returns the first order. A new attempt gets a new token | Disable the button only: simpler, but does not cover retries by the network or a second request |
| Lock offer rows, in id order | Two buyers cannot take the same key, and the fixed order avoids deadlocks | `FOR UPDATE SKIP LOCKED` on keys: more simultaneous buyers, but harder to explain and can wrongly report "sold out" |
| At most 10 offers per order and 5 keys per offer per user; `POST /orders` limited to 5 per minute and 20 per hour | One user cannot easily reserve all the stock | No limits: simpler, but easy to abuse. Several accounts can still hold more |
| "Expired" is calculated from `expires_at` | Needs no scheduled job, which free Render does not offer | Stored status: easier to query, but needs a job to update it |
| Simulated payment behind a small `PaymentProvider` interface | Reviewers can test success, decline and cancel without an outside account | Stripe test mode: more realistic, but needs keys, webhooks and refunds |
| Provider called inside the database transaction | Simple, and safe only because payment is simulated | Pending charge confirmed by webhook: needed for a real provider, but adds delayed states and recovery code |

## Search

| Decision | Why | Alternative and trade-off |
|---|---|---|
| Postgres with `pg_trgm` | Handles typos and partial names without another service | Meilisearch: better typo handling built in, but a second service to host and keep in sync |

## Discount codes (optional, last phase)

- Percentage or fixed amount, expiry date, minimum order and usage limit.
- The server validates the code and calculates the total in integer cents, never below zero.
- The limit is checked inside the payment transaction, with the code row locked, so two buyers cannot both take the last use.
- A failed payment does not use up the code.
- No code field is shown until this works.

## Deliberate scope cuts

The brief says a few features done extensively beat many minimal ones. These are left out completely, with no dead buttons or links:

- Wishlist
- Product reviews
- Cashback and wallet
- Social login
- Password reset and all emails
- Seller and admin panels
- Other languages and currencies

## Change log

- 2026-12-29: first version, approved with the plan.
- 2026-12-29 (phase 1): added the file cache, `TEST_DB_URL` and migration-on-start decisions.
