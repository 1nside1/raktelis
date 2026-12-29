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

## Catalog and store

| Decision | Why | Alternative and trade-off |
|---|---|---|
| Price and stock are not stored on the product. The price is the cheapest active offer with an available key | They can never disagree with the offers and keys | Stored copies: faster to read, but every sale and reservation must update them |
| A sold-out product has no price (`null`). It shows "Sold out", comes last in both price sorts, and is left out when a price filter is set | No key is available, so any price would be misleading | Hide sold-out products: a shorter list, but a visitor cannot see that we normally sell the game |
| The database checks that `price_cents` and `list_price_cents` are above zero | A mistake in any code cannot save a free or negative price | Checks only in PHP: simpler, but the seeder and manual changes in Neon would skip them |
| A discount is shown only when the list price is higher than the current price, and rounds to at least 1% | Anything else would be a false discount | Always show the list price: more like an advert, but misleading |
| A store page always takes 4 queries: total, products, platforms, regions. A test checks this | One query per product would get slower with every product on the page | Load the platform of each product separately: less to think about, but 20 products would need over 40 queries |
| Unique indexes on slugs, seller names and offers; normal indexes on the filter columns; a partial index on unsold keys; a trigram index on the search text | The unique ones prevent duplicates. The others keep filters, stock counts and search fast as the catalog grows | Fewer indexes: at about 100 products it would be equally fast today |
| The sort list is a normal `<select>`, styled with the CSS value `base-select` | It looks like the design, and the browser still handles the keyboard and screen readers | Build our own list: the same look in every browser, but much more code. Browsers without `base-select` show their own list, which works the same |
| Tables are created in the phase that uses them | Every table can be explained together with its code | All tables at once: fewer migrations, but empty tables without code |
| Filters are kept in the address, with prices in cents | Links, reload and the Back button work, and the address matches the API | React state: a cleaner address, but Back would leave the store |
| Filter counts follow the other chosen filters | The number shows what you would get by ticking the box | Fixed counts: one simple query per group, but wrong as soon as something is chosen |
| `react-router` library | Pages, links, Back and the address are its job | Our own router: no library, but more code to write and explain |
| Metropolis font through `@fontsource/metropolis`, served by our app | Same look as the design, and no requests to Google. License checked on 2026-12-29: the Unlicense (public domain), in the package's `LICENSE` file and in the Fontsource catalog. Free to use and share, no credit needed | System font: nothing to download, but visibly different |
| Cards have no buttons and are not links until the product page (phase 3) and cart (phase 4) exist | No dead buttons | Disabled buttons: closer to the design, but they do nothing |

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
- 2026-12-29 (phase 2): added the "Catalog and store" section, with two new libraries: `react-router` and `@fontsource/metropolis`.
- 2026-12-29 (phase 2): compared the store with the live site and adjusted sizes, font weights, hover and focus states.
