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
| `/api/health` makes no database call; `/api/health/db` does | Our uptime monitor (UptimeRobot) calls the first, which keeps the site awake but lets Neon sleep | One combined check: simpler, but it wakes the database every time |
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
| Unique indexes on slugs, seller names and offers; normal indexes on platform, region and genre, but not on `type`; a partial index on unsold keys; a trigram index on the search text | The unique ones prevent duplicates. The others keep filters, stock counts and search fast as the catalog grows | Fewer indexes: at about 100 products it would be equally fast today |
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
| Only `/api/auth/*` and `/api/orders` use the session. The store, `/api/health` and `/api/cart/quote` do not | Products and prices load without session queries, and the health check stays independent of the database. A guest still gets one session row, because React asks `/api/auth/me` who is signed in when the page opens | Session on every route: one rule for all, but every request reads and writes the session table |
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
| Typos are tried only when nothing matches directly | `elden` never brings in "The Elder Scrolls" | Always mix both: more results, but wrong ones between the right ones |
| The function is `strict_word_similarity`, checked word by word, with a limit of 0.35 | It found more typos and made fewer mistakes than the other two functions (measurements below) | `word_similarity`: also compares with parts of words, so more unrelated words match. `similarity`: compares with the whole text, so even a small typo scores very low |
| We also try every swap of two neighbouring letters | `strict_word_similarity` finds only 44% of swapped letters. `xbxo` becomes `xbox` | The `levenshtein` function: counts changed letters, but needs another extension and counts a swap as two changes |
| A 3-letter word is guessed only next to another word, with a limit of 0.28 | `red ded` works, and `cat` does not find a Steam gift card | One limit for all words: simpler, but one of the two searches would be wrong |
| Numbers are never guessed | `witcher 4` is not a typo of `witcher 3` | Guess them too: finds `payday2`, but also offers the wrong part of a series |
| Rank: exact title or alias, starts with it, word starts, inside a word, typo. Within a rank: in stock first, then best sellers | The most likely product is on top, and it can be bought. For typos, the most similar comes before the best seller | Sort only by similarity: one rule, but `doom` could show DOOM Eternal before DOOM |
| Direct or typo is decided by the text alone, without the filters | `minecraft` with the filter GOG finds nothing. It must not start guessing typos | Decide after filtering: one query less, but the filters would change what the words mean |
| `search_text` marks titles and aliases with `\|`: `\|grand theft auto v\|gta 5\| ...` | One column and one index are enough to know "exactly this title". A search never contains `\|` | A separate table of names: cleaner, but one more table and join |
| `platforms.aliases`: `playstation` for PSN, `switch` for Nintendo | `playstation` found 1 product, now 5. `switch` found 1, now 6 | Add the words to every product: no new column, but easy to forget for a new product |
| "Best match" is the default order of a search. "Most popular" is a choice of its own | The best match should be on top | Keep popularity as the default: fewer changes, but the ranks would be invisible |
| Accents are removed. Letters of other alphabets are dropped | `pokémon` finds "pokemon". Spelling Cyrillic by sound would be a guess | Spell them by sound: finds a few more, but also wrong products |
| A text with nothing left after cleaning, such as `%`, finds nothing | Showing all products would look like a result | Ignore the search: never an empty page, but misleading |
| At most 100 characters and 12 different words. Further words are ignored. Words over 20 letters are not checked for typos | One search cannot slow down the database. Our longest product name has 12 words, so it can still be pasted | Refuse more than 12 words: stricter, but an error message for somebody who pasted a long name |
| Every word is sent as a query parameter | No text can become a part of the SQL. A test searches for quotes and regex symbols | None considered: anything else is unsafe |
| The function `strict_word_similarity(...)`, not the operator `<<%` | The limit is written in the query, where everybody can see it | The operator can use the index, but takes its limit from a connection setting. See "When it grows" |
| Suggestions and the results page use the same code for matching, order and total | "Show all 63 results" always leads to 63 results | A shorter query of its own for suggestions: a little faster, but the two could disagree |
| Suggestions are limited to 120 requests per minute and IP | Enough for fast typing. Above it, the list stays closed and Enter still works | No limit: simpler, but it is the easiest endpoint to flood |
| The migration rewrites `search_text`, not the seeder | It runs by itself when Render starts, and does not touch offers, keys or orders | Run the seeder: no migration code, but it also rewrites products and tops up keys |

### What we measured

On 2026-12-30, on the 109 seeded products.

**The three functions.** We made 2,017 typos from the words in our titles (a letter missing, doubled, wrong or swapped) and took 78 words that we do not sell, such as `zelda` or `pizza`.

| Function and limit | Typos found | Typos that also match a wrong product | Unsold words that match something |
|---|---|---|---|
| `word_similarity` ≥ 0.5 | 77% | 4.3% | 7 |
| **`strict_word_similarity` ≥ 0.35** | **82%** | **3.4%** | **2** |
| `strict_word_similarity` ≥ 0.3 | 91% | 6.9% | 9 |
| `strict_word_similarity` ≥ 0.45 | 65% | 0.6% | 0 |

With the swapped letters added, we calculate that about 95% of the typos are found.

**Is the index used? No, not at this size.** Postgres reads all 109 rows, because that is as fast as using the index. We tried the same queries on a temporary table with 10,900 rows:

| Text part of the query | 109 products | 10,900 products |
|---|---|---|
| `gta 5` | 0.08 ms, no index | 0.08 ms, index used |
| `witcer` (typo) | 0.85 ms, no index | 81 ms, no index |

A complete search takes 1 to 5 ms in Postgres. The longest one we allow, 100 characters in 12 words that all look like typos, takes about 3 ms.

**On the live site,** suggestions took 0.16 seconds in the middle of 41 requests, and at most 0.22 (measured on 2026-12-30). The 250 ms wait after the last key comes on top.

**When it grows:** with tens of thousands of products, typo search should use the `<<%` operator, which can use the index (0.1 ms in the same test).

### Known weak spots

- **Some unrelated words look similar.** `apple` finds It Takes Two, and `portal` finds Mortal Kombat. The page says "No exact matches", so it does not pretend.
- **A wrong number finds nothing:** `gta 6`, `payday2`.
- **A half-typed typo finds nothing yet.** `mincra` is empty, `mincraf` works.
- **A corrected swap is not ranked as if it were typed right.** `xbxo` finds all 22 Xbox products, but the Xbox gift card is not first.
- **Cloudflare blocks texts that look like an attack,** such as `' OR 1=1 --`, before they reach our app. The results page then says that the products could not be loaded.
- **A cancelled request is cancelled only in the browser.** The server may still finish the query.

`SearchListTest` keeps 41 real searches with their results, including these weak spots.

## Finishing touches (phase 7)

| Decision | Why | Alternative and trade-off |
|---|---|---|
| Three security headers in `docker/apache.conf`: `nosniff`, `frame-ancestors 'none'` and `Referrer-Policy`. PHP no longer tells its version | Apache sends them with every answer, also with files that never reach Laravel. No other website can show ours in a frame | A Laravel middleware: easy to test with PHPUnit, but it would miss the JavaScript, CSS and fonts. A full Content-Security-Policy that lists every allowed source: stronger, but one forgotten source breaks images or fonts |
| Files in `/assets` are kept by the browser for a year. The rule is for the folder, not for the address | Their names change with their content, so an old copy is never wrong. A file that is gone gets `index.html` instead, and that must not be kept | A rule for the address `/assets/...`: looks the same, but the browser could keep the wrong page for a year |
| GTA V sells more than Minecraft in our made-up numbers, set by a migration | The first card on the homepage has a picture. The migration changes one number of one product, and runs by itself on Render | Run the seeder: no migration, but it also rewrites products and prices and tops up keys. Our own Minecraft picture: we may not use the official one |
| The sign-in fields keep their names inside the field, as in the design, now in a lighter colour | Close to the design, and screen readers get the name from `aria-label` | A label above each field: still visible while you type, but different from the design |

## Polish after phase 7

On 2026-12-30 we compared the site with eneba.com and with another public submission for this assignment. "Other versions" and the "Best price" mark with sorting are **ideas** from that submission. No code, text or images were copied: ours is written from scratch for our own tables and components.

| Decision | Why | Alternative and trade-off |
|---|---|---|
| "Other versions" on the product page: the same title on other platforms and in other regions, with prices | 73 of our 109 products have one. A sold-out product now leads straight to one that can be bought | Only the search: no new code, but the visitor must know that other versions exist |
| Versions are found by an equal `title`. No new column | The title is already the name of the game, without platform and region | A column that groups products: needed if two different games had the same title, but one more value to keep right |
| Versions have their own address, `/products/{slug}/versions`. It always takes 4 queries | If it fails, only this part shows a message, and the price and offers still work | Send them with the product: one request less, but a mistake there would break the page |
| Offers are sorted in the browser | A product has at most 5 offers here, and all of them are already on the page. No waiting | Sort on the server: needed when the list is long and comes in pages, but every change is a new request |
| "Best price" is always the cheapest offer, however the list is sorted. Of two equal prices, the one with the lower id | The mark never jumps, and it is the same offer that the yellow button adds. With one offer there is no mark, because there is nothing to compare | Mark the first row: less code, but wrong when sorted by rating |
| With a mouse, the card buttons appear on hover or keyboard focus. On devices with a touch screen they are always visible (changed) | This is how eneba.com works. Our saved design pictures show the buttons all the time, which misled us. The picture now shows more of the cover | Always visible: simpler, but less like Eneba, and titles on covers were cut off |
| The browser remembers the public catalog answers in memory, shows them at once, and always asks again | Back returned to the top, because the page was still empty when the browser wanted to scroll. Prices are refreshed a moment later | TanStack Query does this too, but is a library to learn. `sessionStorage` would survive a reload, but could keep old prices for longer |
| Only addresses under `/home`, `/products` and `/filters` are remembered | A list of what is allowed is safe: a new private address is left out by itself. Orders, sign-in and the cart are always loaded | Remember everything except orders: shorter, but easy to forget a new private address |
| If the refresh fails, the remembered page is replaced by the error message | An old price must not stay on the screen as if it were current | Keep the old page: friendlier when the connection is bad, but it could show a wrong price |
| The product says how many other versions it has (`versions_count`), counted inside its own query | The page keeps exactly that much space free, so nothing jumps when the versions arrive. Products without versions get no gap | Always keep space for two: no change on the server, but an empty gap on 36 products |
| "View cart" appears for 5 seconds next to the button after "Added" | The next step is one click away, and the visitor can also keep shopping | Go to the cart at once: faster for one product, but annoying for several |
| Every shared link shows the same title, text and picture, written in `index.html` | Programs such as Slack do not run React. The picture is a photo of our own homepage | A preview for each product: nicer, but Laravel would have to write these lines into the page, with a database query for every visit |
| Drawn covers get one of our 8 colours and 3 shapes, chosen from the first word of the title. The value of a gift card is large | 13 products have no picture and all looked the same. The colours are ours, and there are no logos. White text has a contrast of at least 4.8 to 1 | Official pictures: nicer, but they are not ours to publish |

## Deliberate scope cuts

The brief says a few features done extensively beat many minimal ones. These are left out completely, with no dead buttons or links:

- Wishlist
- Product reviews
- Cashback and wallet
- Discount codes. They were planned as an optional last phase, and cut on 2026-12-30. They would add a table, three order columns and new rules inside the payment transaction, just before the deadline. Checkout is complete without them, and a mistake there would cost more than the feature is worth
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
- 2026-12-30 (phase 6): the "Search" section now has all decisions, measurements and known weak spots. New: the `platforms.aliases` column, a new form of `search_text`, "Best match" as the default order of a search. No new tables, indexes or libraries.
- 2026-12-30 (phase 7): added the "Finishing touches" section. Discount codes are now a deliberate scope cut. Corrected the session decision: a guest does get a session row. No new libraries.
- 2026-12-30 (after phase 7): added the "Polish after phase 7" section: other versions, offer sorting with "Best price", card buttons on hover, remembered catalog pages and new drawn covers. One new address, no new tables or libraries. Checkout is unchanged.
- 2026-12-30 (small polish): reserved space for versions, the number of offers in the link, "View cart", the demo account link in the cart, no empty filter groups, the platform on phone cards, product placeholders in the shape of the page, and previews for shared links. No new addresses, tables or libraries.
