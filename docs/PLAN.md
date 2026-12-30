# Raktelis: an Eneba-style marketplace (plan)

## Context

This is the Eneba 2027 internship assignment, with 6-7 days left. It needs a marketplace with a store, homepage, search, product page, checkout and sign-in, in Eneba's style. Without a GitHub link, a public URL and the full AI chat history it is not evaluated.

Every required part works end to end, and the extra effort goes into **checkout** and **search**. You are new to Laravel and React and must explain all the code, so when two designs both work, this plan takes the one with fewer moving parts.

The repo currently holds only `docs/`, `.gitignore` and `scripts/export-chat.mjs`, which we reuse for the chat history.

## Where your decisions changed my plan

All eight are included. These four conflicted with the first version or have a cost:

| Your decision | What conflicted | What the plan does now | Trade-off |
|---|---|---|---|
| Failed payments release the reserved keys | I assigned keys only at payment, so nothing was ever reserved | Creating an order reserves its keys for 15 minutes. Decline or cancel releases them at once | A buyer who reaches payment cannot lose the key while paying. In return, abandoned orders hold stock for up to 15 minutes, and retrying after a decline needs a new order, so someone else could take the last key in between |
| `PaymentProvider` interface | I had one plain class | A small interface with one simulated implementation | One more file to explain, but checkout no longer depends on the fake. A real provider would still need webhooks and refunds, so it is not a drop-in swap |
| Demo account | I planned that a new order cancels the user's older pending one. Two reviewers sharing the demo account would cancel each other's orders | That rule is gone. Double clicks are handled by a unique checkout token instead | Reviewers on the demo account see each other's orders and fake keys. The login page will say it is shared |
| Checkout before search | I had search first | Checkout is phase 5, search is phase 6 | The purchase flow is safe earlier, but a delay now hits search. As protection, the store gets simple name search in phase 2, and search keeps a full day |

No conflict: English and EUR, Herd, separate Neon branches, covers, logo and footer, optional discount codes, and the walkthroughs. Phase 1 deploys an app with no features, plus one database status line to prove that Render reaches Neon.

## Scope

| Part | What gets built |
|---|---|
| Store | All products. Filters: platform, region, type, genre, price range. Sorting, pagination, search by name. Filters live in the URL, so links and the Back button work |
| Homepage | Banner, best sellers, deals, gift cards and categories. Order and titles come from the database, and each block loads from its own endpoint |
| Product page | Details, activation info, and seller offers sorted by price with rating and stock |
| **Checkout (deep)** | Guest cart, server-side pricing, key reservation, simulated payment (success, decline, cancel), exactly-once key delivery, order history |
| **Search (deep)** | Header search on every shopping page, live dropdown, typos, partial words, aliases such as "gta 5", ranking, keyboard control, results page with filters |
| Sign-in | Register, sign in, sign out, "Use demo account". Checkout and orders require it |
| Styling | Eneba-like colours, type and spacing on desktop and mobile. Raktelis logo ("little key"): a yellow key with a mint tooth beside the lowercase name. Footer: "Student demo, not affiliated with Eneba" |
| Discount codes | Cut on 2026-12-30, see [DECISIONS.md](DECISIONS.md#deliberate-scope-cuts). There is no code field |

- **Language and currency:** "English | EUR" is plain text in the header, not a button.
- **Deliberate cuts, listed in `docs/DECISIONS.md`:** wishlist, reviews, cashback, social login, password reset and emails, seller/admin panel, other languages and currencies. These get no dead buttons or links.
- **Screens without a design:** desktop filters, results page, registration, key delivery and order history. I will design these from the existing components. Screenshots from eneba.com before phase 2 would make them match better.

## Data model

All money is stored as integer euro cents.

| Table | Main columns |
|---|---|
| `users` | name, email (unique, lowercase), password (hashed) |
| `platforms`, `regions`, `genres` | name, slug. Platforms also have aliases |
| `products` | title ("Minecraft"), name (full listing name), slug, type (game / gift card / top-up), platform, region, genre, description, cover_url (Steam URL, may be empty), developer, publisher, release_date, list_price_cents, sold_count, aliases, search_text |
| `sellers` | name, rating, sales_count, is_verified |
| `offers` | product, seller, price_cents, is_active; one per product and seller |
| `product_keys` | offer, code (encrypted), order_item, reserved_until, sold_at |
| `home_blocks` | type (unique), title, link (optional, for "Show all"), position, is_active |
| `banners` | title, subtitle, image_url, link, position |
| `orders` | public UUID, user, checkout_token (unique per user), status (pending / paid / failed / cancelled), total_cents, expires_at, paid_at |
| `order_items` | order, offer, quantity, and copies of product name, seller name and unit price |
| `payments` | order (unique), method, status (approved / declined), amount_cents. A cancelled order has none |
| `discount_codes` (cut, never built) | code, type (percent / fixed), value, min_order_cents, expires_at, usage_limit, used_count. `orders` also gains subtotal_cents, discount_cents and discount_code |

- **"Expired" is worked out, not stored:** a pending order past `expires_at` is returned by the API as `expired`. One method on `Order` decides this, so history, order page and payment always agree.
- **A key is available when it is unsold and has no active reservation.** This one rule is used everywhere, so expired reservations free themselves without a scheduled job, which free Render does not offer.
- **Order items copy names and prices**, so later catalog changes never alter an old order.
- **Seed data:** about 60 real titles in about 90 listings, 2-5 fictional sellers each, made-up prices, fake `DEMO-` keys and the demo user. Steam URLs are checked while preparing the data. A missing or broken cover shows a generated one with the title and platform. Some products are sold out or have one key left, for testing.

## API

All routes are under `/api`. Errors share one JSON shape.

| Endpoint | Purpose |
|---|---|
| `GET /health` | Uptime monitor and Render health check. No database, session or cache |
| `GET /health/db` | Database status, rate-limited |
| `GET /home/blocks` | Which blocks to show, in what order |
| `GET /home/blocks/{type}` | One block's content |
| `GET /products` | Store and search results: `q, platform, region, type, genre, min_price, max_price, sort, page` |
| `GET /filters` | Available filter options |
| `GET /products/{slug}`, `GET /products/{slug}/offers`, `GET /products/{slug}/versions` | Product details; its offers; the same game on other platforms and in other regions (added after phase 7) |
| `GET /search/suggest?q=` | Dropdown: up to 5 titles, 6 products and the total |
| `POST /auth/register`, `/auth/login`, `/auth/demo`, `/auth/logout`; `GET /auth/me` | Accounts, rate-limited. `/auth/demo` signs in the demo user, so no password sits in frontend code |
| `POST /cart/quote` | Current prices and stock for the cart; open to guests |
| `POST /orders` (signed in) | Create an order and reserve its keys. Limited to 5 per minute and 20 per hour, per user and IP |
| `GET /orders/by-token/{token}` (owner) | Does the order of this checkout token exist? Used after a lost connection or a reload |
| `POST /orders/{id}/pay`, `/orders/{id}/cancel` (owner) | Simulated payment, or cancel |
| `GET /orders`, `GET /orders/{id}` (owner) | History; one order with its keys once paid |

## The two deep parts

### Checkout
1. The browser cart holds offer ids, quantities and the price seen when adding, which only serves to show a change. The browser sends just ids and quantities. The server always supplies prices.
2. "Place order" in the cart sends `POST /orders` with a random token. In one transaction the server locks the offers in id order, recalculates the total and reserves the keys. If the total differs from what the buyer saw, it returns 409 with the new price.
3. **A double click creates one order:** the token is unique per user, so a repeated request returns the first order.
   - **The same token with a different cart** gives 409.
   - **A new attempt needs a new token.** The browser replaces it after a decline, cancel or expiry, and whenever the cart changes. Reusing the old one would only return the dead order.
   - **Stock limits:** at most 10 different offers per order, and 5 keys per offer per user. The 5 counts that user's other active reservations and is checked after the offers are locked, so parallel orders cannot get round it.
4. `pay` runs in one transaction: lock the order, lock its offers, check that it is pending, not expired and holds the right number of keys, then call `PaymentProvider`.
   - **Success:** keys become sold, the order becomes paid, and the cart is cleared.
   - **Decline:** the order becomes failed and its keys are released. "Try again" makes a new order, with a new token, from the kept cart.
   - **Cancel:** the order becomes cancelled, its keys are released and the cart is kept.
5. Paying an already-paid order returns that same order, so nothing is charged or delivered twice.
6. Keys are shown only on the owner's paid order. Other users get 404.

**Discount codes (cut, never built):** the server calculates `total = max(0, subtotal - discount)`, rounding percentage discounts down to a whole cent. Inside the payment transaction the code row is locked and its limit and expiry are rechecked before charging. The use is counted only on success. Two buyers therefore cannot both take the last use, and a failed payment never uses up the code.

### Search
1. Normalise the query and product text the same way: lowercase, no accents or punctuation.
2. Match when every word appears in the product text (partial names). Only if nothing does, try what Postgres `pg_trgm` finds similar enough (typos). Queries under 3 letters use word beginnings only.
3. Rank exact, then starts-with, then contains, then similar. Ties go to products in stock, then to the best seller.
4. If only similar names matched, the page says so.
5. The dropdown waits briefly while you type and cancels outdated requests.

The similarity cut-off is tuned against a written list of queries, including "minecrft", "red ded", "gta 5" and nonsense that must return nothing. The store and results page share one query class.

## Folder structure

```
backend/                    Laravel 13, PHP 8.5
  app/Http/Controllers/     thin: validate, call a service, return JSON
  app/Http/Requests/  Resources/    input rules / JSON shapes
  app/Models/
  app/Services/
    Catalog/ProductSearch.php       filters, search, ranking
    Home/                           one class per homepage block
    Checkout/CartPricer.php  OrderPlacer.php  OrderPayer.php
    Payment/PaymentProvider.php  SimulatedPaymentProvider.php
  database/migrations/  seeders/    catalog data in one readable file
  routes/api.php   tests/Feature/
frontend/src/
  api/        fetch wrapper, response types
  components/ layout/ product/ search/ checkout/ ui/
  context/    AuthContext, CartContext
  hooks/      useApi, useDebounce
  pages/      Home, Store, Product, Cart, Pay, Order, Orders, Login, Register
frontend/tests/     the checkout token
Dockerfile    1) build React  2) PHP + Apache serving both
CLAUDE.md   README.md
docs/PLAN.md   docs/DECISIONS.md   docs/ai-chat-history.md
```

## Major decisions

| Decision | Alternative | Trade-off of the alternative |
|---|---|---|
| One service: Laravel serves the built React app | React on Vercel, API on Render | Faster page loads during cold starts, but needs cross-site cookies, CORS and two deployments |
| Reserve keys when the order is created | Assign keys at payment | No stock held by abandoned orders, but a buyer can lose the item while paying |
| Simulated payment behind `PaymentProvider` | Stripe test mode | More realistic, but needs an account, keys, webhooks and refund handling |
| Provider called inside the transaction, safe only because it is simulated | Pending charge confirmed by webhook | Needed for a real provider, but adds delayed states and recovery code |
| Lock offer rows while reserving | `FOR UPDATE SKIP LOCKED` on keys | Handles more simultaneous buyers, but is harder to explain and can wrongly report "sold out" |
| Cart in the browser, priced by the server | Cart in the database | Follows the user across devices, but needs guest carts and merging at sign-in |
| Search in Postgres with `pg_trgm` | Meilisearch | Better typo handling built in, but a second service to host and keep in sync |
| Laravel's built-in cookie session (changed from Sanctum in phase 4) | Bearer token in localStorage | Simpler requests, but any injected script could steal the token |
| Steam cover URLs in the database | Copy the images into our app | No dependence on Steam's servers, but we would store and republish the artwork ourselves |
| One endpoint per homepage block | One combined `/home` response | Fewer requests, but one slow or broken block affects the page |
| Small `useApi` hook and React Context | TanStack Query | Adds caching and retries, but it is another library to learn and explain |
| Laravel Herd | Docker Desktop | Matches production locally, but needs WSL 2 and more memory |
| Seed production from inside Render | Seed from your PC with Render's APP_KEY copied over | No redeploy needed, but the production key and database URL would sit on your PC, where one mistake hits live data |
| Tests on a separate Neon branch | SQLite | Faster, but cannot run `pg_trgm` or real row locks |
| PHP 8.5 Apache image, matching Herd | Nginx + PHP-FPM | Lighter under load, but two processes to configure |

## Build phases

Every phase ends the same way:
1. I run the checks and update [WALKTHROUGH.md](WALKTHROUGH.md), and you test locally.
2. We export the chat. When you say so, I commit and push, and Render deploys.
3. **We check the live site:** both health endpoints, this phase's tests, and a quick pass over earlier phases.
4. I start the next phase only when you tell me.

The code walkthroughs and the 3 questions per phase wait until the project is submitted.

**Status:** phases 1 to 4 (2026-12-29) and phases 5 to 7 (2026-12-30) are done and tested on the live site, with a full purchase on desktop and on a phone. Phase 8 is cut.

**The features are finished (2026-12-30).** After phase 7 came a round of polish, with "Other versions" and offer sorting with "Best price". It is live and tested at 1440px and 390px. **From now on, only bugs are fixed.** No new features are planned; the idea of a "Similar games" row was not built.

| # | Day | Result | How you test it |
|---|---|---|---|
| 1 | 1 | Both projects, Neon branches, Docker, **empty app live on Render** | The public URL shows a plain React page; `/api/health` works without the database; `/api/health/db` reports it connected; `pg_trgm` is enabled |
| 2 | 1-2 | Tables, seed data, header/footer, product card, store, "Page not found" screen with a link back to the store | Combine filters and sorting, reload, press Back, search a partial name, check mobile width; open `/nope`, see "Page not found" and follow its link to the store |
| 3 | 3 | Homepage and product page | Change a block's title or order in Neon and refresh; compare offers; break a cover URL and see the fallback |
| 4 | 3-4 | **First: the rate limit fix below.** Then accounts, demo button, cart | Fill the cart as a guest, go to checkout, sign in, and the cart is still there |
| 5 | 4-5 | Checkout: reservation, payment, keys, order history | Try success, decline and cancel, each followed by "Try again"; see stock return; ask for 6 of one item; see an unpaid order become "Expired"; double-click both buttons; open another user's order and get 404 |
| 6 | 5-6 | Search: dropdown, typos, ranking, results | Try "minecrft", "red ded", "gta 5" and nonsense, using only the keyboard |
| 7 | 6 | Responsive polish, error and empty states, README | Full purchase on the live URL, on desktop and phone. **This version is ready to submit** |
| 8 | 7 | Cut: discount codes | Valid, expired, below-minimum and used-up codes; a declined payment leaves the use count unchanged |

### Start of phase 4: fix the rate limit

Found on the live site after phase 1: 34 quick requests to `/api/health/db` all passed, although the limit is 30 per minute. The server counted one computer under several IP addresses, probably those of the proxies in front of Render. One person can exceed a limit, and strangers can share one counter.

1. Before any sign-in code, make Laravel use the visitor's real IP address. Likely source: the header Cloudflare sets (`CF-Connecting-IP` or `True-Client-IP`). First check that Render passes it on and that a visitor cannot fake it.
2. Test it live: requests from one computer count down on a single counter, request 31 within a minute gets 429, and sending a fake IP header does not reset the count.

## Production seeding

The rule: **product keys are only ever encrypted by the app that will decrypt them.** Production is seeded inside Render, never from your PC.

1. **Once, in phase 1:** you run `php artisan key:generate --show`, paste the result into Render as `APP_KEY`, and keep a copy in your password manager. Local `.env` keeps its own different key.
2. **To seed:** set `SEED_ON_START=true` in Render and deploy. The start script runs migrations, then the seeder, then the web server.
3. **The seeder protects itself:** it first decrypts one existing key and stops without writing if that fails. It runs in one transaction and finishes by decrypting a key it wrote.
4. **Check** the Render log and the live store, then set `SEED_ON_START=false`.

- **Safe to rerun:** products are matched by slug and unsold stock is topped up. Users, orders and sold keys are never touched, except that the demo user is created if missing.
- **Only one part:** `SEED_CLASS` chooses one seeder. Phase 3 uses `SEED_CLASS=HomeSeeder`, which leaves products and keys alone. Set it only after the deploy that added it, because an older `start.sh` ignores it and runs everything.
- **When:** in every phase that adds seed data (2, 3, 4 and 8).
- **Never change the production `APP_KEY`** after seeding, or existing keys become unreadable. The production database URL never goes into a local `.env`.

## Verification

- **Backend tests** (`php artisan test`, on the Neon test branch): filters, search query list, prices tampered with in the browser, changed prices, repeated checkout token, the limit of 5 (also across two orders), the order rate limit, "Expired" status, decline and cancel releasing keys, expired reservations, double payment, order ownership. Two overlapping buyers for the last key, and later the last code use, are tested with separate database connections.
- **"Try again" test**, once each for decline, cancel and expiry: the old token returns the old order, and a new token creates a new pending order with fresh reservations. The token itself is made in the browser, so a small test with Node's own test runner (`npm test`) also checks that it stays the same on a double click and changes after each of the three outcomes.
- **Health test:** `/api/health` still succeeds when the database connection is broken.
- **Safety check:** tests stop immediately unless the test branch is configured, because they erase its data.
- **Frontend:** `npm run build` with strict TypeScript, plus a browser check of every phase against the screenshots at desktop and mobile widths.
- **Live:** check the deployed site after every phase, including a full purchase from phase 5 on.
- **Before submitting:** review the chat export for secrets, and open the GitHub and app links in a private window.

## Right after you approve

1. Save this plan to `docs/PLAN.md`.
2. Save the decisions, alternatives, trade-offs and scope cuts to `docs/DECISIONS.md`.
3. Create `CLAUDE.md` with our working rules:
   - Work on one phase at a time, and stop for you after each.
   - End each phase with checks and an updated `docs/WALKTHROUGH.md`.
   - Prefer simple code you can explain. Ask before adding a library or changing a decision, and record changes in `docs/DECISIONS.md`.
   - Money is integer cents, and the server decides prices, stock and totals.
   - Tests use the Neon test branch, never dev or production.
   - No secrets in code, chat or commits.
   - No dead buttons.
   - Export the chat after each phase, and commit only when you ask.
4. Add `docs/*.pdf` to `.gitignore`, so the assignment stays out of the public repo.
5. **Stop and wait for you before phase 1.** These files stay uncommitted until you say otherwise.

## What I need from you for phase 1

- **Accounts:** a Neon project with `production`, `dev` and `test` branches; an empty public GitHub repo; a Render account connected to it. Enter connection strings into `.env` and Render yourself, never in chat.

## Known limits

- **Cold starts:** a free Render service sleeps after 15 minutes without traffic and takes about a minute to wake. The README will say so. Neon also pauses when idle, but wakes in under a second.
- **Uptime monitor:** set up on 2026-12-30. UptimeRobot calls `/api/health`. Keeping the service awake all month uses up to 744 of the 750 free hours, so it must be the only free service in that Render workspace. `/api/health` skips the database so Neon can still sleep.
- **Stock limits are per account:** someone with several accounts could still hold more, and a single buyer can reserve all of an offer with 5 or fewer keys, for up to 15 minutes. Reviewers on the demo account share its limit of 5 per offer.
- **No local Docker:** the image is first built on Render, which is why deployment is in phase 1.
- **Migrations:** Render's guides indicate pre-deploy commands and shell access need a paid plan, so migrations run when the container starts. Seeding is switched on separately, as described above.
- **`pg_trgm` on Neon:** I expect it to be available, but the pages I found did not confirm it. Phase 1 checks this before search depends on it.
- **PHP versions:** Herd has 8.5.14, and Docker will use the official PHP 8.5 Apache image. The last digit may differ slightly. Phase 1 confirms that the image builds with `pdo_pgsql`.

Sources: [Render cold starts](https://render.com/articles/do-render-apps-sleep-or-have-cold-starts), [Render Rails guide on paid-only features](https://render.com/docs/deploy-rails-8), [Laravel 13 release notes](https://laravel.com/docs/13.x/releases), [Neon plans](https://neon.com/docs/introduction/plans)
