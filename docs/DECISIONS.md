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
| Laravel's built-in cookie sessions, email + password. No Sanctum | Our site and API share one address, so Laravel's normal session is enough: no extra package, and page scripts cannot read the session cookie | Sanctum: also gives tokens for mobile apps and supports a frontend on another address. We have neither, and would need to add it if we did. Bearer token in localStorage: simpler requests, but an injected script could steal it |
| Laravel Herd locally | Light, and PHP 8.5 and Composer are already installed | Docker Desktop: matches production, but needs WSL 2 and more memory |
| PHP 8.5 with Apache in Docker | Same PHP version as Herd, and one process to configure | Nginx + PHP-FPM: lighter under load, but two processes |
| Separate Neon branches for dev and test | Tests erase their data and need real Postgres features | SQLite: faster, but no `pg_trgm` or real row locks |
| Production is seeded inside Render | Product keys are encrypted with `APP_KEY`, so the app that decrypts them must also encrypt them | Seeding from a PC: no redeploy, but the production key and database URL would sit on that PC |
| `/api/health` makes no database call; `/api/health/db` does | An uptime monitor can call the first without keeping Neon awake | One combined check: simpler, but it wakes the database every time |
| One endpoint per homepage block | A slow or broken block does not affect the others | One `/home` response: fewer requests, but blocks fail together |
| Rate limits count in a file cache on the server. We accept that requests at exactly the same moment are sometimes not counted (about 1 in 20 in our live test) | Simple, and does not wake the database. A visitor gets a few requests more than the limit, never unlimited ones | Database cache: counts survive a restart, but every limited request queries Neon. Redis: counts exactly, but is another service to run |
| The visitor's IP address comes from Cloudflare's `CF-Connecting-IP` header, and the `X-Forwarded-For` that arrives is thrown away | Cloudflare writes this header and answers 403 if a visitor sends it (checked on the live site), so it cannot be faked | The first address in `X-Forwarded-For`: works on any host, but a visitor can write anything there. Our choice depends on Cloudflare being in front: without it, visitors could fake the header, so moving to another host means changing it |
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
| `Model::preventLazyLoading()` is on everywhere except production | Reading a relation that was not loaded with `with()` gives an error locally and in tests, so we find "one query per row" mistakes before a deploy. In production visitors get a slower page instead of an error | Off everywhere: no surprise errors, but slow pages go unnoticed. On in production too: the strictest, but one missed relation breaks a live page. Either way it only reports relations read from a list of 2 or more rows, so tests need at least 2 rows to find a mistake |
| Unique indexes on slugs, seller names and offers; normal indexes on the filter columns; a partial index on unsold keys; a trigram index on the search text | The unique ones prevent duplicates. The others keep filters, stock counts and search fast as the catalog grows | Fewer indexes: at about 100 products it would be equally fast today |
| The sort list is a normal `<select>`, styled with the CSS value `base-select` | It looks like the design, and the browser still handles the keyboard and screen readers | Build our own list: the same look in every browser, but much more code. Browsers without `base-select` show their own list, which works the same |
| Tables are created in the phase that uses them | Every table can be explained together with its code | All tables at once: fewer migrations, but empty tables without code |
| Filters are kept in the address, with prices in cents | Links, reload and the Back button work, and the address matches the API | React state: a cleaner address, but Back would leave the store |
| Filter counts follow the other chosen filters | The number shows what you would get by ticking the box | Fixed counts: one simple query per group, but wrong as soon as something is chosen |
| `react-router` library | Pages, links, Back and the address are its job | Our own router: no library, but more code to write and explain |
| Metropolis font through `@fontsource/metropolis`, served by our app | Same look as the design, and no requests to Google. License checked on 2026-12-29: the Unlicense (public domain), in the package's `LICENSE` file and in the Fontsource catalog. Free to use and share, no credit needed | System font: nothing to download, but visibly different |
| The card buttons add the cheapest offer to the cart. The server sends its id as `offer_id` | The offer you add is the one whose price you see | Always go to the product page to choose an offer: less code, but an extra step for every purchase |

## Homepage and product page

| Decision | Why | Alternative and trade-off |
|---|---|---|
| Titles, order, visibility and "Show all" links come from `home_blocks` | The homepage can be changed in the database, without a deploy. The frontend only knows how each type looks | Fixed in React: simpler, but every change needs a deploy, and the assignment asks for no hardcoded content |
| `type` is unique, so each block type can appear only once | The type is also the address of the content (`/home/blocks/{type}`), so one row, one service and one address belong together. That is enough for now: the homepage needs five different blocks and none of them twice | Several blocks of one type, such as two rows of banners: more flexible, but each needs its own settings, and the address must use an id instead of the type |
| Each block has its own small service class with one method, `items()`. `HomeController` lists which class belongs to which type | Each class can be read and changed alone. A new block needs one class, one line in the controller and one line in React | One class with a big `switch`: fewer files, but all blocks change together |
| A failed block shows a message with "Try again", which reloads only that block. An unknown type is skipped with a warning in the browser console | One broken block or a typing mistake in the database must not hide the rest of the page | One error for the whole page: less code, but a small problem looks like a broken site |
| `ErrorBoundary` around each block, our only class component | If a block crashes while being drawn, React would otherwise remove the whole page. React offers this only for classes | The `react-error-boundary` library: no class of our own, but a library for about 20 lines |
| `HomeSeeder` only adds missing blocks, and adds banners only when there are none. `SEED_CLASS=HomeSeeder` in Render runs it alone | Production gets the new rows without touching products, offers or keys, and edits made in the database are kept | Rows in the migration: no setting needed, but content mixes with table changes. The full seeder: also works, but rewrites products and tops up keys |
| Banners use wide Steam artwork, or our own drawing of the logo's key when there is no image. The page writes the title | Never Eneba's images. Titles stay readable text, and a missing or broken image still looks intended | Finished pictures with text inside: closer to the design, but every text change needs a new picture |
| A sold-out product keeps its page, without a price, and links to similar products | Links from outside keep working, and the visitor has somewhere to go | Return 404: simpler, but the product still exists and may be back in stock |
| Offers without an available key are left out, and each offer shows its stock | Every offer in the list can really be bought | Show them as sold out: shows more sellers, but adds rows nobody can use |
| Activation steps are a frontend file, by platform | They are fixed help text, like the labels | A column on `platforms`: editable in the database, but another table change for text that rarely changes |

## Accounts and cart

| Decision | Why | Alternative and trade-off |
|---|---|---|
| Only `/api/auth/*` uses the session. The store, `/api/health` and `/api/cart/quote` do not | Visitors who only look around create no session rows, and the health check stays independent of the database | Session on every route: one rule for all, but every request reads and writes the session table |
| Every POST that uses the session has CSRF protection. Without a valid token or the browser's own "same site" mark, the answer is 419 | Another website cannot sign a visitor in or out | Trust `SameSite=Lax` alone: no token code, but only one layer of protection |
| Signing in makes a new session id and deletes the old session. Signing out ends the session. On Render the cookie is Secure, HttpOnly and SameSite=Lax | An id that someone knew before sign-in is worthless afterwards | Keep the id: less code, but open to session fixation |
| 5 sign-in attempts per minute for each email and IP together, and 20 per IP for all emails | A stranger who guesses wrong locks out only themselves, not the owner of the account | Per email only: stops an attack from many addresses, but anyone could lock another person out. Ours does not stop a guesser who has many addresses |
| After sign-in you return to the page you came from. It travels in the router's state, and only addresses on our own site are allowed | A link cannot send someone to a fake copy of the site after sign-in | A `?next=` address: survives being shared, but anyone can write into it |
| The cart is in localStorage. It is not merged at sign-in, because it stays in the same browser | Works for guests and in all tabs, with no tables. The server supplies all prices and checks every id and quantity | Cart in the database: follows the user to other devices, but needs guest carts and merging |
| The cart also remembers the price you saw when adding, only to show "Price changed". It is never sent | The buyer notices a change before paying | Leave it out: less data, but the total could change without a word |
| Signing out empties the cart | On a shared computer, the next person does not see it | Keep it: handy for one person, but shows their choices to others |
| A sold-out line stays in the cart, greyed out and outside the total. If fewer keys are left, the quantity goes down with a message | The buyer sees what happened. The number in the header still counts the sold-out line until it is removed | Remove it automatically: a shorter list, but things vanish without a reason |
| The demo account has a random password that nobody knows. The button is the only way in | No password in the code, and nobody can change the shared account | A public password: works in the normal form too, but would be written down in the repository |
| Emails are stored in lowercase, and the database refuses anything else | `Jonas@…` and `jonas@…` cannot become two accounts | The `citext` column type: the database compares without case itself, but it is one more extension |

## Checkout

| Decision | Why | Alternative and trade-off |
|---|---|---|
| Creating an order reserves its keys for 15 minutes | A buyer cannot lose the key while paying | Assign at payment: no stock held by abandoned orders, but "sold out" can appear at the last moment |
| Decline or cancel releases the keys at once; "Try again" makes a new order | Stock is never stuck behind a failed payment | Keep the reservation for a retry: safer for that buyer, but blocks others |
| Unique checkout token per user | A double click returns the first order. A new attempt gets a new token | Disable the button only: simpler, but does not cover retries by the network or a second request |
| Lock offer rows, in id order | Two buyers cannot take the same key, and the fixed order avoids deadlocks | `FOR UPDATE SKIP LOCKED` on keys: more simultaneous buyers, but harder to explain and can wrongly report "sold out" |
| At most 10 offers per order and 5 keys per offer per user; `POST /orders` limited to 5 per minute and 20 per hour | One user cannot easily reserve all the stock | No limits: simpler, but easy to abuse. Several accounts can still hold more |
| "Expired" is calculated from `expires_at` | Needs no scheduled job, which free Render does not offer | Stored status: easier to query, but needs a job to update it |
| Simulated payment behind a small `PaymentProvider` interface | Reviewers can test success and decline without an outside account | Stripe test mode: more realistic, but needs keys, webhooks and refunds |
| Provider called inside the database transaction | Simple, and safe only because payment is simulated | Pending charge confirmed by webhook: needed for a real provider, but adds delayed states and recovery code |
| No separate checkout page: "Place order" in the cart reserves the keys (changed from the plan) | It matches the three steps of the design: Cart, Payment, Get your product | A checkout page in between: one more step to think, and keys reserved one click later. Ours can hold stock for abandoned orders a little more often |
| Three demo methods: "Demo card", "Demo wallet" and "Demo card, always declined" (changed) | Reviewers see at once how to test both results. No brand logos and no card fields, so nobody types a real card number | Fake card numbers, as in Stripe's test mode: more realistic, but reviewers must look them up |
| Cancelling makes no payment record (changed) | No payment was tried. The order itself says "Cancelled" | A payment row with status "cancelled": every ended order would have one, but it would record something that never happened |
| Node's built-in test runner for the checkout token (changed from Vitest) | No new library. Node 26 runs TypeScript files directly | Vitest: can also test components, but it is one more library to install and explain |
| `sold_count` does not change after a purchase (changed) | Best sellers keep their seeded numbers. An order has no extra row to lock | Count every sale: true numbers, but all buyers of one product would wait for each other, and the seeder would overwrite the count |
| The time is read in PHP after the locks | The wait for a lock can be long. Postgres's `now()` keeps the time when the transaction **began**, so an order that expired during the wait would still look payable | `clock_timestamp()` in Postgres: one clock for all servers, but the tests could not move it. If we ever run several servers, their clocks must agree |
| The same token with a different cart gives 409, never the old order | The buyer must not pay for something else than what is in the cart | Always return the old order: simpler, but it hides the difference |
| The browser saves the token together with the cart it was made for, in localStorage | It survives a reload and all tabs share it. A changed cart gets a new token by itself | Keep it in memory: simpler, but a reload after a lost connection could make a second order |
| The cart first asks `GET /orders/by-token/{token}` whether its order already exists | After a lost connection the buyer's own reservation would otherwise look like "sold out" | Only repeat the request: no extra endpoint, but the page would show a wrong cart until the buyer presses the button |
| Before charging, the order must hold exactly the right number of keys. If not, everything is undone | A wrong state should stop loudly, not deliver too few keys | Trust the reservation: one query less, but a mistake would only be noticed by the buyer |
| The database itself refuses a sold or reserved key without an order | A second safety net under the PHP code | Rely on PHP only: simpler migration, but a wrong query could lose a key without a trace |
| The migration frees keys that were marked by hand before orders existed | Otherwise the new rule would make the migration fail, and the site would not start. No order existed, so nobody can have bought them | Stop and ask: safer in a shop with real sales, but here it only blocks the deploy |
| Keys leave the server only from `GET /orders/{id}` of a paid order | One place to check. The history, the payment answer, logs and errors never contain them | Send them with the payment answer too: one request less, but two places to protect |
| Every answer under `/api/orders` has `Cache-Control: no-store`, set by one middleware on the route group | One rule, also for errors and for order routes we add later | Only on the answer that contains keys: enough for the keys, but easy to forget on a new route |
| Race tests start real separate PHP processes | Only separate connections can wait for each other's locks | Two requests in one process: faster, but they run one after the other and prove nothing |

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

## Known limitations

- **Registration shows that an email is already used.** Someone can check whether a person has an account. Hiding it needs a confirmation email. The limit of 5 registrations per minute and IP only slows this down. Sign-in gives the same message for a wrong email and a wrong password, but does not try to hide the small difference in response time.
- **Emails are not verified.** Anyone can register with an address that is not theirs.
- **No password reset.** Someone who forgets the password must make a new account.

These three need an email service, which we left out on purpose.

- **The cart does not come back after you sign out and in again.** It is kept in the browser, not in the account, and signing out empties it so that the next person on a shared computer does not see it. For the same reason, it does not follow you to another device. A cart saved in the account would solve both: a `cart_items` table with the user, offer and quantity, loaded at sign-in. The cost is more requests, and a rule for merging it with what you added as a guest. We keep the simple version on purpose.

## Change log

- 2026-12-29: first version, approved with the plan.
- 2026-12-29 (phase 1): added the file cache, `TEST_DB_URL` and migration-on-start decisions.
- 2026-12-29 (phase 2): added the "Catalog and store" section, with two new libraries: `react-router` and `@fontsource/metropolis`.
- 2026-12-29 (phase 2): compared the store with the live site and adjusted sizes, font weights, hover and focus states.
- 2026-12-29 (phase 3): added the `preventLazyLoading` decision.
- 2026-12-29 (phase 3): added the "Homepage and product page" section. New: the `link` column on `home_blocks`, the `SEED_CLASS` setting and the `ErrorBoundary` class. No new libraries. Product cards are now links.
- 2026-12-29 (after phase 3): the code walkthroughs and the 3 questions wait until the project is submitted. `docs/WALKTHROUGH.md` is still updated in every phase.
- 2026-12-29 (phase 4): added the visitor IP decision, which fixes the rate limit. No new libraries.
- 2026-12-29 (phase 4): built-in sessions replace Sanctum. Added the "Accounts and cart" and "Known limitations" sections, and the accepted weakness of the rate limit. Cards, price box and offers now have cart buttons. No new libraries.
- 2026-12-29 (phase 4, after the live test): listed the emptied cart after sign-out as a known limitation. The decision itself stays.
- 2026-12-30 (phase 5): five changes to the plan, marked "changed" in the "Checkout" section, and the decisions on time, tokens, key counts and old keys. No new libraries.
- 2026-12-30 (phase 5, after the live test): `no-store` now covers all order answers, not only a single order.
