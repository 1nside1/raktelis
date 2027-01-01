# Code walkthrough

How the code works, phase by phase, in the order things happen.

## Phase 1: from React to the database and back

The page shows one line, "Database: connected". This is everything that happens to produce it.

> This describes the code as it was in phase 1. In phase 2 the store replaced this page, and `useEffect` moved from `App.tsx` to [useApi.ts](../frontend/src/hooks/useApi.ts). The way from React to the database and back is still the same.

### Going there

1. **React starts.** [main.tsx](../frontend/src/main.tsx) finds the empty `<div id="root">` in `index.html` and puts `<App />` inside it.
2. **First display.** In [App.tsx](../frontend/src/App.tsx), `useState('checking…')` creates a value React remembers. `database` is the value, and `setDatabase` changes it. The page first shows "Database: checking…".
3. **The request starts.** `useEffect` runs after the page appears. The empty `[]` means "only once". It calls `getJson('/health/db')`.
4. **The browser sends it.** [client.ts](../frontend/src/api/client.ts) adds `/api` and calls `fetch`. On Render, React and Laravel share one address. Locally, Vite forwards `/api` from port 5173 to Laravel on port 8000 ([vite.config.ts](../frontend/vite.config.ts)).
5. **Laravel receives it.** On Render, Apache passes the request to `public/index.php`, which starts Laravel using [bootstrap/app.php](../backend/bootstrap/app.php). That file lists the route files and makes API errors JSON.
6. **The route picks the code.** [api.php](../backend/routes/api.php) connects `/health/db` to the `database` method of `HealthController`. The `throttle` middleware, which limits requests, runs before it.
7. **The controller asks the database.** [HealthController.php](../backend/app/Http/Controllers/HealthController.php) checks whether `pg_trgm` is in Postgres's list of installed extensions. Laravel only connects at this moment, using `DB_URL` from [config/database.php](../backend/config/database.php).

### Coming back

8. **Success:** the controller returns JSON with status 200.
9. **Failure:** `catch` writes the details to the log and returns status 503 with only "unavailable", so visitors never see internal details.
10. **React updates.** `getJson` turns the JSON into an object, or throws an error if the status is not a success. Then `.then` or `.catch` calls `setDatabase`. React runs `App` again and changes only the text that differs.

When the request fails, the word "unavailable" on the page comes from `App.tsx`, not from the server: `getJson` throws before it reads the JSON.

### If the database is down

- **While the app is running:** the page still loads and shows "Database: unavailable". `/api/health` still returns 200, because it never uses the database, session or cache.
- **While the container is starting:** the migration in [start.sh](../docker/start.sh) fails and the app does not start, so code never runs on outdated tables.

### Opening an address such as `/store` directly

1. Apache looks for a real file with that name in `public/`. There is none, so the rules in `public/.htaccess` send the request to Laravel.
2. The route in [web.php](../backend/routes/web.php) matches every address outside `/api`. [FrontendController.php](../backend/app/Http/Controllers/FrontendController.php) returns React's `index.html` with status 200.
3. React decides what to show. In phase 1 it shows the same page for every address, because there is only one.

`/api/nope` is different. The route above excludes `/api`, and nothing in `api.php` matches, so Laravel returns a 404. `bootstrap/app.php` makes it JSON, which is what `getJson` expects.

### How the tests protect the `dev` database

Tests erase their database, so there are two layers of protection:

1. [phpunit.xml](../backend/phpunit.xml) switches to the `pgsql_test` connection, which reads `TEST_DB_URL` instead of `DB_URL`.
2. [TestCase.php](../backend/tests/TestCase.php) stops the tests if that switch did not happen, if `TEST_DB_URL` is missing, or if both strings have the same host. It ignores `-pooler`, so the pooled and direct addresses of one branch count as the same.

The check cannot tell which branch a host belongs to. Swapped strings, or the production string in `TEST_DB_URL`, would pass it. That is why the production string never goes into a local `.env`.

### A problem found after phase 1

On Render, the rate limit did not count each visitor correctly. The fix is explained at the start of phase 4 below.

## Phase 2: the store

### What happens when you tick "Steam"

1. **The address changes** to `/store?platform=steam`. The filters are kept in the address and nowhere else, so reload, Back and shared links work.
2. **React asks the API.** [StorePage.tsx](../frontend/src/pages/StorePage.tsx) passes the address on to `/api/products` and `/api/filters`. [useApi.ts](../frontend/src/hooks/useApi.ts) loads the data, and cancels the old request so that a slow old answer cannot replace a newer one.
3. **Laravel checks the values.** [ProductListRequest.php](../backend/app/Http/Requests/ProductListRequest.php) answers with status 422 if one is not valid.
4. **The controller calls a service.** [ProductController.php](../backend/app/Http/Controllers/ProductController.php) has one line per method. [ProductSearch.php](../backend/app/Services/Catalog/ProductSearch.php) finds the products, and [FilterOptions.php](../backend/app/Services/Catalog/FilterOptions.php) counts them for each choice.
5. **Laravel answers.** [ProductCardResource.php](../backend/app/Http/Resources/ProductCardResource.php) lists exactly which fields leave the server.
6. **React draws the page.** [ProductCard.tsx](../frontend/src/components/product/ProductCard.tsx) only displays what it gets. It never calculates a price or a discount.

### The tables

- A **product** is one listing: "Elden Ring Steam Key EUROPE".
- An **offer** is one seller's price for a product.
- A **product key** is one code that can be sold. It is stored encrypted.

They are created in [one migration](../backend/database/migrations/2026_12_30_000000_create_catalog_tables.php). The database itself refuses prices of zero or less.

### Where the price comes from

The price is not stored on the product. On every request, `ProductSearch` takes the cheapest active offer that has an available key. `available()` in [ProductKey.php](../backend/app/Models/ProductKey.php) is the only rule for "in stock": not sold, and not reserved right now.

Example: seller A asks €10 and seller B €12. When A's last key is sold, only that key changes. The next request skips A's offer and finds €12. If the key is only reserved and the reservation expires, the next request finds €10 again. No scheduled job is needed, because the time is compared on every request.

**Sold out:** a left join keeps products without an available key, with `null` as the price. They come last in both price sorts, and a price filter leaves them out, because comparing with `null` is never true.

A page that is already open shows the old price until it loads again. That is why the server calculates the price again at checkout (see phase 5).

### Why one page takes 4 queries

`with(['platform', 'region'])` is called eager loading. The queries are: the total count, the products, all their platforms, all their regions.

Without it, Laravel would load each platform and region when `ProductCardResource` reads it. For 20 products that is 20 × 2 + 2 = 42 queries, and each one travels over the network to Neon. This is the N+1 problem.

A test in [ProductListTest.php](../backend/tests/Feature/ProductListTest.php) protects this. It counts the queries for 1 product and for 5: the number must be the same, and it must be 4.

### Filter counts

Each group ignores its own filter. Otherwise, ticking Steam would show 0 next to Xbox Live, although both can be chosen together.

### The quick-click bug

Choosing a sorting and ticking Steam right after it lost the sorting. In [useStoreFilters.ts](../frontend/src/hooks/useStoreFilters.ts), `params` is a copy of the address from the last time React drew the page. The second click came before the redraw, started from the old copy and overwrote the first click. This is called stale state.

Now each change starts from `window.location.search`. Both are needed:

- **`params` is for drawing.** React redraws when it changes, also after Back. React does not watch `window.location`.
- **`window.location.search` is for changing the filters.** It always has the newest value.

This works because the router updates the address at the moment of the click, before React redraws. That is true while our routes have no `loader`. With a loader, the router waits for the data before it changes the address, so the bug could return.

### Seed data

[CatalogSeeder.php](../backend/database/seeders/CatalogSeeder.php) writes the catalog from `data/catalog.php`. It uses `upsert`, which updates rows that exist and adds those that do not, so it is safe to run again. On Render it runs only while `SEED_ON_START=true` ([start.sh](../docker/start.sh)).

## Phase 3: the homepage and the product page

### What happens when you open the homepage

1. **React asks which blocks to show.** [HomePage.tsx](../frontend/src/pages/HomePage.tsx) calls `/api/home/blocks`. [HomeController.php](../backend/app/Http/Controllers/HomeController.php) reads the active rows of `home_blocks`, sorted by `position`, and returns type, title and link.
2. **Each type gets its component.** [HomeBlock.tsx](../frontend/src/components/home/HomeBlock.tsx) looks the type up in the `COMPONENTS` object. A type it does not know is skipped, with a warning in the browser console.
3. **Each block loads its own content.** For example, `ProductsBlock` calls `/api/home/blocks/deals`. The controller finds `DealsBlock` in its `SERVICES` list, and `app()` creates it together with the `ProductSearch` it needs. Every service has the same method, `items()`, which the `BlockContent` interface requires.
4. **"Show all" appears only when the list sent a link.** [BlockSection.tsx](../frontend/src/components/home/BlockSection.tsx) draws the frame of every block.

### If something goes wrong

| Problem | Who handles it | What you see |
|---|---|---|
| One block's request fails | `failed` from [useApi.ts](../frontend/src/hooks/useApi.ts) | A message in that block, with "Try again" |
| One block crashes while React draws it | [ErrorBoundary.tsx](../frontend/src/components/ui/ErrorBoundary.tsx) | A message in that block, without a button: the same data would crash again |
| The block list fails or is empty | `HomePage.tsx` | A message with a link to the store |

"Try again" calls `retry()`, which adds 1 to `attempt`. `useEffect` depends on it, so only this block's request runs again. The other blocks have their own `useApi`, and nothing changes for them.

### The product page

1. The route `/products/:slug` gives [ProductPage.tsx](../frontend/src/pages/ProductPage.tsx) the slug. It makes two requests: the details and the offers. If only the offers fail, the rest of the page still works.
2. `ProductSearch::find()` uses the same price rule as the store, so both always show the same price.
3. [ProductOffers.php](../backend/app/Services/Catalog/ProductOffers.php) keeps active offers with an available key, counts those keys as `stock`, and sorts by price.
4. **An unknown address** gets a 404 from the API. `useApi` tells it apart from other errors with `notFound`, and the page shows the same "Page not found" screen as any wrong address.
5. **A sold-out product** has `price_cents: null`. [PriceBox.tsx](../frontend/src/components/product/PriceBox.tsx) then shows "Sold out" and a link to similar products.

### The carousel

[Carousel.tsx](../frontend/src/components/home/Carousel.tsx) is a row that scrolls sideways. On phones there are no arrows: the products are in a list, one below the other.

- **`useRef`** gives our code the real row on the page, as `row.current`. We need it to read how far the row has scrolled and to scroll it.
- **`checkEnds()`** compares the scroll position with the row's width. An arrow is shown only if there is more to see on that side.
- **`ResizeObserver`** is a browser tool that calls `checkEnds()` at the start and whenever the row changes size.

**A bug we fixed:** leaving the homepage sometimes wrote an error in the browser console. React removes the row first and stops the observer a moment later. In between, the observer could call `checkEnds()` when `row.current` was already `null`. Now `checkEnds()` starts with `if (!row.current) return`.

### Protection against slow queries

`Model::preventLazyLoading()` in [AppServiceProvider.php](../backend/app/Providers/AppServiceProvider.php) stops the N+1 problem from phase 2 from coming back. If the code reads a relation, such as a product's platform, that was not loaded with `with()`, Laravel throws an error. This is on only outside production: we find the mistake while developing or testing, and visitors never see an error because of it.

### Seeding only the homepage

[HomeSeeder.php](../backend/database/seeders/HomeSeeder.php) writes to `home_blocks` and `banners` and nowhere else. `insertOrIgnore` skips a type that is already there, so titles and positions changed in Neon are kept. In Render, `SEED_CLASS=HomeSeeder` tells [start.sh](../docker/start.sh) to run only this seeder.

## Phase 4: accounts, the demo button and the cart

### First: counting each visitor by their real IP address

`throttle:30,1` keeps one counter per IP address, which it gets from `$request->ip()`.

**The problem:** a request reaches us through Cloudflare and Render's proxy. Laravel saw the address of a Cloudflare server instead of the visitor's. Cloudflare has many servers, so one visitor got several counters, and two visitors could share one.

**The fix** is a small middleware, [UseVisitorIp.php](../backend/app/Http/Middleware/UseVisitorIp.php). A middleware is code that runs before the controller.

1. Cloudflare writes the visitor's address in the `CF-Connecting-IP` header.
2. `UseVisitorIp` deletes the `X-Forwarded-For` header that arrived and puts the address from Cloudflare there instead.
3. Laravel's own `trustProxies` step reads `X-Forwarded-For`, so `$request->ip()` is now the visitor's address everywhere in the app.

The order matters. In [bootstrap/app.php](../backend/bootstrap/app.php), `prepend` puts our middleware first, before `trustProxies`.

**Why a visitor cannot fake it:** anyone can send `X-Forwarded-For`, so we never use the one that arrives. If a visitor sends `CF-Connecting-IP`, Cloudflare answers with 403 and the request never reaches us.

**If the Cloudflare header is missing**, for example locally, Laravel uses the address of the computer that connected to it. Visitors could then share a counter, but nobody could get around the limit.

[RateLimitTest.php](../backend/tests/Feature/RateLimitTest.php) checks all of this except Cloudflare's own 403, which can only be tested on the live site.

### What happens when you sign in

1. **You send the form.** [AuthPage.tsx](../frontend/src/components/auth/AuthPage.tsx) draws both the sign-in and the register page. It calls `signIn('login', form)` from [AuthProvider.tsx](../frontend/src/context/AuthProvider.tsx).
2. **`postJson` sends it** ([client.ts](../frontend/src/api/client.ts)), together with a token that proves the request comes from our page.
3. **Three checks run on the server**, in this order: the token, the rate limit, and the rules in [LoginRequest.php](../backend/app/Http/Requests/LoginRequest.php), which also makes the email lowercase.
4. **[SignIn.php](../backend/app/Services/Account/SignIn.php) compares the password** with the stored hash. A hash cannot be turned back into the password. A wrong email and a wrong password give the same message.
5. **A new session starts**, and the answer contains only the name, the email and whether it is the demo account ([UserResource.php](../backend/app/Http/Resources/UserResource.php)).
6. **React updates.** `setUser` changes the header, and you return to the page you came from.

### Sessions and cookies

HTTP forgets you after every request. A **session** is a row in the `sessions` table that says who you are. The browser keeps only its id, in a cookie, and sends it with every request.

| Cookie setting | What it does |
|---|---|
| `HttpOnly` | JavaScript cannot read the cookie, so an injected script cannot steal it |
| `Secure` | Sent only over HTTPS. On in the [Dockerfile](../Dockerfile), off locally, because localhost has no HTTPS |
| `SameSite=Lax` | Not sent with POST requests that come from other websites |

- **Signing in** makes a new id and deletes the old session (`regenerate(destroy: true)`). If an attacker had planted an id they knew, it is worthless now. That attack is called session fixation.
- **Signing out** deletes the session on the server (`invalidate()`), so a copied cookie stops working too.
- **After a reload** React has forgotten everything. `AuthProvider` asks `/api/auth/me` who is signed in.

In [api.php](../backend/routes/api.php), only the `/auth` and `/orders` routes have the `web` middleware, which starts sessions. The routes for products and `/api/health` never touch them. A guest still gets a session row, because `AuthProvider` asks `/api/auth/me` when the page opens.

### CSRF: why a POST needs a token

The browser adds our cookie to requests by itself. Without protection, another website could make your browser send a request to us in your name. This is called CSRF.

1. Laravel puts a random token in the `XSRF-TOKEN` cookie. JavaScript on our page can read this one, but other websites cannot.
2. `csrfToken()` in `client.ts` copies it into the `X-XSRF-TOKEN` header.
3. Laravel compares the header with the session. If they differ, the answer is 419 and the controller never runs.

Laravel 13 also accepts a request that the browser itself marks as coming from our own site (`Sec-Fetch-Site: same-origin`). A website cannot fake this header.

Laravel switches this check off during tests. Our CSRF tests in [AuthTest.php](../backend/tests/Feature/AuthTest.php) turn it back on, otherwise they would prove nothing.

### Limits on sign-in

`limitRequests()` in [AppServiceProvider.php](../backend/app/Providers/AppServiceProvider.php) allows 5 attempts per minute for each email **and** IP together. If it counted by email alone, anyone could lock you out by typing wrong passwords for your address. A second limit, 20 per IP, stops one visitor from trying one password on many accounts.

### Back to the page you came from

The "Log in" link puts the current page in the router's `state`. This is not in the address, so nobody can set it with a link. [returnPath.ts](../frontend/src/returnPath.ts) still checks it: `new URL()` works out where the text really leads, and anything outside our site becomes `/`. For example, `//evil.com` looks like a path but leads to another website.

### The demo button

`/api/auth/demo` signs you in to one shared account. [DemoUserSeeder.php](../backend/database/seeders/DemoUserSeeder.php) creates it with a random password that is not saved anywhere, so the button is the only way in. If the account does not exist yet, the server answers 503 and the page shows an error.

### The cart

**Context** lets many components share one value without passing it through every component in between. [CartProvider.tsx](../frontend/src/context/CartProvider.tsx) holds the cart. The header, the cards and the cart page all read it with `useCart()`.

1. **You click "Add to cart".** [AddToCartButton.tsx](../frontend/src/components/cart/AddToCartButton.tsx) calls `add(offerId, price)`. The cart is saved in `localStorage`, which survives a reload.
2. **The cart page asks for prices.** [useCartQuote.ts](../frontend/src/hooks/useCartQuote.ts) sends only ids and quantities to `/api/cart/quote`, and asks again after every change.
3. **The server checks them.** [CartQuoteRequest.php](../backend/app/Http/Requests/CartQuoteRequest.php) allows at most 10 offers and 5 keys of each. A negative number, text or a double id gives 422.
4. **The server calculates.** [CartPricer.php](../backend/app/Services/Checkout/CartPricer.php) reads the price and stock of each offer now and adds up the total in cents.
5. **React draws the lines.** It compares, but never calculates a total.

| What changed | What you see |
|---|---|
| The price | "Price changed from €11.74 to €12.99", because the cart remembers the price you saw |
| Fewer keys than you want | The quantity goes down, with "Only 3 left" |
| Sold out | A grey line that is not in the total. You can remove it |
| The offer was deleted | "This offer no longer exists", also not in the total |

**Signing in keeps the cart**, because it is in the browser and not in the account. Nothing has to be merged. Signing out empties it, so it is also empty when you sign in again. This is a [known limitation](DECISIONS.md#known-limitations) that we chose.

### If someone edits localStorage

`readCart()` in [cart.ts](../frontend/src/context/cart.ts) trusts nothing. Broken text gives an empty cart, and an item with a wrong id, quantity or price is left out. An edited price changes only the "Price changed" message, because it is never sent to the server.

### Two open tabs

- **Reading:** when one tab changes `localStorage`, the browser sends a `storage` event to the other tabs. `CartProvider` listens and reads the cart again, so the header count and the cart page follow.
- **Writing:** every change starts from `readCart()`, not from what React remembers. Otherwise an old tab could overwrite what you just added in another one. It is the same idea as the quick-click bug in phase 2.

Only the cart follows between tabs. If you sign out in one tab, another tab shows your name until it is reloaded, but the server already treats it as a guest.

### A bug we fixed: the build needed a database

The first deploy of phase 4 failed while Render was building the image: `Undefined array key "database"`. The old version stayed online.

**What happened:**

1. During the build, Composer runs `php artisan package:discover`, which starts Laravel.
2. When Laravel starts, it runs `boot()` in [AppServiceProvider.php](../backend/app/Providers/AppServiceProvider.php). There we set the limits with `RateLimiter::for(...)`, so Laravel created the rate limiter at once.
3. The rate limiter keeps its counts in the cache. `CACHE_STORE=file` is set later in the [Dockerfile](../Dockerfile), so during the build Laravel used its default: a cache in the database.
4. Laravel prepared a database connection, but there is no `DB_URL` during the build.

**Why the tests did not see it:** they set their own values in [phpunit.xml](../backend/phpunit.xml): a cache in memory and a test database. The local `.env` hid it too. The mistake only appears when both are missing.

**The fix:** `callAfterResolving` means "run this once somebody asks for the rate limiter". The limits are now set at the first request that needs them, so Laravel starts without a cache or a database.

**The check:** [StartupTest.php](../backend/tests/Feature/StartupTest.php) starts Laravel in a separate process, with an empty `DB_URL` and Laravel's default settings, and runs the same command as the build. It fails on the old code.

## Phase 5: checkout, payment and keys

The buyer sees three steps: **Cart**, **Payment** and **Get your product**. The hard part is behind them: two people must never get the same key, and nobody may pay twice.

### The words you need

| Word | Meaning here |
|---|---|
| **Transaction** | Several database changes that count as one. Either all of them are saved, or none |
| **Lock** | "This row is mine until I am done." Others who want to lock the same row wait |
| **Reservation** | A key put aside for one order for 15 minutes. It has `order_item_id` and `reserved_until`, but no `sold_at` |
| **Token** | A long random text that the browser sends with "Place order". It means "this is the same attempt as before" |
| **409** | The status "conflict": your request is fine, but something has changed in the meantime |

### The tables

- **`orders`**: who, how much, the state, and until when it can be paid. The id is a UUID, a long random id, so nobody can guess the next one.
- **`order_items`**: what was bought. Name, seller and price are **copied**, so an old order stays true when the catalog changes.
- **`payments`**: at most one per order. The database refuses a second one.
- **`product_keys.order_item_id`**: which order a key belongs to.

An order starts as `pending` and ends as `paid`, `failed` or `cancelled`. **"Expired" is never saved.** `currentStatus()` in [Order.php](../backend/app/Models/Order.php) works it out: still pending, but the time is over. That is why no scheduled job is needed.

### What happens when you press "Place order"

1. **The browser sends** ids, quantities, the token and the total you saw ([PlaceOrderButton.tsx](../frontend/src/components/cart/PlaceOrderButton.tsx)). The total is not used as the price. The server only compares it, to notice a change.
2. **[OrderController.php](../backend/app/Http/Controllers/OrderController.php) is short.** The rules are checked in [PlaceOrderRequest.php](../backend/app/Http/Requests/PlaceOrderRequest.php), and the work is done by [OrderPlacer.php](../backend/app/Services/Checkout/OrderPlacer.php).
3. **A transaction starts and locks the offers** (`lockForUpdate()`). Another buyer of the same offer waits here.
4. **Does this token already have an order?** Then that order is returned and nothing new is made.
5. **The limit:** at most 5 keys of one offer, counting your other unpaid orders.
6. **Price and stock are read again,** after the lock. If something changed, the answer is 409 and the cart loads again with a message.
7. **The order is saved and the keys are reserved.** The transaction ends, the locks open, and the next buyer continues.

### Two buyers and the last key

| Time | Anna | Ben |
|---|---|---|
| 1 | locks the offer | wants to lock it, and waits |
| 2 | sees 1 key, reserves it, finishes | still waits |
| 3 | | gets the lock, counts again and sees 0 keys |
| 4 | goes to payment | "has just sold out" |

Without the lock, both would see 1 key at time 1.

**Why the offers are always locked in the order of their ids:** imagine Anna locks offer 1 and wants 2, while Ben locks 2 and wants 1. Both wait forever. This is a **deadlock**. If everybody starts with the lowest id, it cannot happen.

### What happens when you press "Pay"

[OrderPayer.php](../backend/app/Services/Checkout/OrderPayer.php), again in one transaction:

1. **Lock the order, then its offers.**
2. **Check that the order is still pending and not expired.** If not, nothing changes and you get the order as it is. This is why a second click is harmless.
3. **Count the keys.** The order must hold exactly the ordered number. If not, an error undoes everything and nobody is charged.
4. **Ask the payment provider.** [PaymentProvider.php](../backend/app/Services/Payment/PaymentProvider.php) is an **interface**: it only says that there is a method `charge()`. [SimulatedPaymentProvider.php](../backend/app/Services/Payment/SimulatedPaymentProvider.php) is our version, which says yes or no and moves no money.
5. **Yes:** the keys get `sold_at` and the order becomes paid. **No:** the keys are free again and the order becomes failed.

Cancelling does the same without step 3 and 4. It saves no payment, because none was tried.

**With a real bank this would be different.** You cannot undo a real charge by undoing a transaction. The order would first be marked "payment started", and the bank would later confirm it with its own request, called a webhook.

### Why it matters when we look at the clock

A payment can wait for a lock. Suppose it starts one second before the 15 minutes are over and waits for three seconds. It must then be refused.

Postgres has a function `now()`, but inside a transaction it always gives the time when the transaction **began**. It would say "one second left". So we use PHP's `now()`, and only **after** all locks. A test holds the lock until the order has expired, and fails if someone changes this.

### The token: why there is never a second order

A disabled button is not enough. The connection can break after the server has saved the order but before you see the answer.

[checkoutToken.ts](../frontend/src/checkoutToken.ts) makes the token at the first click and saves it in `localStorage`, together with a short description of the cart, such as `12x1,40x2`.

| What happens | Token | Result |
|---|---|---|
| Double click, or a second tab | the same | the same order |
| No answer, you press again | the same | the same order |
| You change the cart | new | a new order |
| Declined, cancelled or expired, then "Try again" | new | a new order |
| Same token, different cart (only with a changed request) | the same | 409, no order |

The database has the last word: `user_id` and `checkout_token` together must be unique. If two requests arrive at the same moment, the second one fails to save. `OrderPlacer` catches this error and returns the first order.

### If the connection breaks

- **After "Place order":** press again, or reload. On a reload, [UnfinishedOrder.tsx](../frontend/src/components/checkout/UnfinishedOrder.tsx) asks the server "is there an order for this token?" before it shows the cart. If there is one, you see "You have already placed this order". Without this question, the last key, which is reserved **for you**, would look sold out.
- **After "Pay":** the page does not guess. It loads the order again and shows what the server says.

### The payment page and the countdown

[Countdown.tsx](../frontend/src/components/checkout/Countdown.tsx) starts from the seconds the **server** sends, because the clock of your computer may be wrong. At 0:00 the page asks the server again. The countdown only informs you. The server decides.

[PayPage.tsx](../frontend/src/pages/PayPage.tsx) shows only pending orders. Every other order is shown by [OrderPage.tsx](../frontend/src/pages/OrderPage.tsx).

### Who can see the keys

- **Only you.** Every query starts with `$request->user()->orders()`, so it searches only in your own orders. Another user's order gives 404, the same answer as for an order that does not exist.
- **Only when paid,** and only in one place: [OrderWithKeysResource.php](../backend/app/Http/Resources/OrderWithKeysResource.php). The history uses [OrderResource.php](../backend/app/Http/Resources/OrderResource.php), which has no keys.
- **No copies.** `Cache-Control: no-store` tells the browser not to save the answer. [NeverStore.php](../backend/app/Http/Middleware/NeverStore.php) adds it to every answer under `/api/orders`. It is a **middleware**: code that runs around the controller. It runs around all the others, so it also covers errors such as 401 and 404. Laravel sorts middleware by its own list and first put the sign-in check in front of it. A test found this, and one line in [bootstrap/app.php](../backend/bootstrap/app.php) fixes the order. Keys are encrypted in the database, and error messages contain only ids and numbers.
- **The demo account is shared.** Everyone who uses the demo button sees the same orders and demo keys. The page says so.

### Keys that were marked before there were orders

The new rule in the database says: a sold or reserved key must belong to an order. If someone had marked a key by hand earlier, for example to test "sold out", the [migration](../backend/database/migrations/2027_01_01_000000_create_order_tables.php) would fail and the site would not start.

So it first makes such keys free again. This is safe, because before this migration nobody could buy anything. It all runs in one transaction: if one step fails, nothing is changed.

### How the tests prove it

- [OrderTest.php](../backend/tests/Feature/OrderTest.php): prices, limits, tokens, all endings, other users' orders, and that no key appears in lists, errors or logs.
- [CheckoutRaceTest.php](../backend/tests/Feature/CheckoutRaceTest.php): starts **separate PHP programs** that act at the same time. The test holds a lock until Postgres says that both are waiting, and then lets go. Nothing depends on lucky timing.
- [OrderMigrationTest.php](../backend/tests/Feature/OrderMigrationTest.php): goes back to the old tables, adds the demo catalog, marks some keys by hand and runs the migration.
- [checkoutToken.test.ts](../frontend/tests/checkoutToken.test.ts): when the token stays and when it changes. Run it with `npm test`.

A test that can never fail proves nothing. So we also made seven mistakes on purpose, one at a time, such as no lock or Postgres's `now()`. Each time a test failed, as it should.

## Phase 6: search

You type `mincraft`, and the shop finds Minecraft. This part explains how.

### The words you need

| Word | Meaning here |
|---|---|
| **Direct match** | The product's text contains every word you typed |
| **Similar match** | Nothing matches directly, but something looks almost the same. You probably made a typo |
| **Trigram** | A piece of three letters. `gta` gives `··g`, `·gt`, `gta` and `ta·`, where `·` is a space. Words with many equal pieces look alike |
| **Threshold** | The lowest score that still counts. Ours is 0.35, where 1 means "the same word" |
| **Debounce** | Wait until somebody stops typing, and only then ask the server |
| **Query parameter** | A value that is sent next to the SQL, never inside it. In the code it is a `?` |

### Step 1: clean the text

`normalise()` in [SearchText.php](../backend/app/Services/Catalog/SearchText.php) makes texts comparable:

| You type | It becomes |
|---|---|
| `Baldur's Gate!` | `baldurs gate` |
| `Pokémon žaidimas` | `pokemon zaidimas` |
| `%` or `Майнкрафт` | nothing |

If nothing is left, nothing is found. It must never mean "show everything".

The product names go through the same function. The result is saved in the column `search_text`:

```
|grand theft auto v|gta 5|gta v|gta5| grand theft auto v steam key europe
```

The title and each alias stand between two `|`. So `|gta 5|` means "exactly this name", and `|gta` means "a name that starts with this". You cannot type a `|` yourself, because `normalise()` removes it.

### Step 2: direct or typo?

[TextMatch.php](../backend/app/Services/Catalog/TextMatch.php) does the real work. One object stands for one search text.

1. **Is there any product that contains every word?** Then it is a direct match, and we are done.
2. **If not, does any product look similar?** A word is similar if one of these is true:
   - `strict_word_similarity`, a function of the `pg_trgm` extension, gives at least 0.35. It counts how many trigrams the two words share.
   - Swapping two neighbouring letters gives the start of a real word: `xbxo` → `xbox`. Swaps change many trigrams at once, so the first check often misses them.
3. **If not, nothing is found.**

The answer is a `MatchKind`: `Direct`, `Similar` or `None`. The page uses it to choose its message.

**Why typos come second:** `elden` also looks like "elder". If we always looked for typos, "The Elder Scrolls" would appear between the Elden Ring products.

**Why the filters do not count here:** `minecraft` with the filter GOG finds nothing, because we do not sell it there. The word is still right, so the shop must not start guessing.

Some small rules, each for a reason:

| Rule | Reason |
|---|---|
| 1 or 2 letters must start a word | `a` is inside almost every name: 106 products before, 9 now |
| Numbers are never guessed | `witcher 4` is not a typo of `witcher 3` |
| 3 letters are guessed only next to another word | `red ded` works, and `cat` does not find a gift card |
| At most 12 words and 100 characters | A very long search cannot slow down the database |

### Step 3: put the best on top

`sort()` in `TextMatch` gives every product a rank:

| Rank | Meaning | Example |
|---|---|---|
| 1 | Exactly a title or alias | `doom` → DOOM |
| 2 | A title or alias starts with it | `doom` → DOOM Eternal |
| 3 | Every word starts a word | `war` → God of War |
| 4 | Inside a word | `war` → Hogwarts |
| 5 | Similar | `witcer` → The Witcher 3 |

Within one rank, products in stock come first, and then the best sellers. DOOM Eternal sells more than DOOM, but DOOM has the better rank.

In SQL this is a `case`: a list of questions, and the first "yes" gives the number.

### Why your text can never become SQL

Look for the `?` in `TextMatch`:

```php
$query->whereRaw('products.search_text ~ ?', ['\m'.$word]);
```

Postgres receives the command and the word separately, so a word cannot change the command. `~ '\m...'` means "a word starts with". Symbols with a special meaning there, such as `(` or `.*`, are already gone after `normalise()`. A test types them all.

### The list under the search box

`GET /api/search/suggest?q=gta` returns up to 5 titles, 6 products and the total. [Suggestions.php](../backend/app/Services/Catalog/Suggestions.php) uses the same `ProductSearch` as the results page. So "Show all 3 results" always leads to 3 results.

It needs 6 queries, or 7 for a typo. The number does not grow with the products, and a test checks that.

**In the browser there are three files:**

- [SearchBox.tsx](../frontend/src/components/layout/SearchBox.tsx): the text field and the keyboard.
- [useSuggestions.ts](../frontend/src/hooks/useSuggestions.ts): when to ask the server.
- [SearchSuggestions.tsx](../frontend/src/components/layout/SearchSuggestions.tsx): how the list looks.

### Why a slow old answer cannot win

You type `gta`, and then change it to `hades`. The answer for `gta` is slow and would arrive last. Without care, the list would show GTA although the box says "hades".

`useSuggestions` prevents this with one `useEffect`:

1. The text changes, and a timer of 250 ms starts.
2. If you press another key, React first runs the **cleanup function**, the one after `return`. It stops the timer and cancels the request, whichever is running.
3. Only the last text can bring an answer.

So typing `minecraft` quickly makes one request, not eight.

**If the request fails,** the list stays closed. There is no error message, because Enter still searches.

### Keyboard and screen readers

| Key | What it does |
|---|---|
| ↓ ↑ | Marks a row. After the last one it goes back to the box |
| Enter | Opens the marked row. Without one, it searches for your text |
| Esc | Closes the list. On a phone, a second Esc closes the search |
| Tab | Closes the list and goes on |

The cursor **stays in the text field** the whole time. The field only says which row is marked, with `aria-activedescendant`. Screen readers know this pattern as a **combobox** and read out the marked row. A hidden text with `role="status"` tells them how many products were found.

One detail: a mouse click starts by moving the focus away from the field, which closes the list. The row would disappear before the click arrives. That is why the list has `onMouseDown` with `preventDefault()`.

On phones, the search covers the header, and the list uses the whole screen.

### The results page

It is the store page with `?q=` in the address, so filters, pages, reload and Back work as before. New are:

- **"Best match"**, the default order of a search ([sorts.ts](../frontend/src/sorts.ts)).
- **"No exact matches for 'mincraft'. Showing similar products."**
- **Two different empty pages.** If only the filters are in the way, there is a link that clears them and keeps the search. If the text matches nothing, the page shows best sellers ([NothingFound.tsx](../frontend/src/components/store/NothingFound.tsx)).

### The migration

[prepare_search.php](../backend/database/migrations/2027_01_02_000000_prepare_search.php) does two things: it adds `platforms.aliases` (`playstation` for PSN, `switch` for Nintendo) and writes every `search_text` in the new form. Render runs it at the next start. It does not touch prices, offers, keys or orders.

The seeder writes the same text for new products, because both use `SearchText::forProduct()`. A test compares them.

### Is the index used?

No, and that is fine. We have an index for `search_text`, but Postgres prefers to read all 109 rows, because that takes less than a millisecond. In a test with 10,900 rows it used the index for normal searches. Typo searches did not use it and took 81 ms. The numbers and the next step are in [DECISIONS.md](DECISIONS.md#search).

### How the tests prove it

- [SearchTest.php](../backend/tests/Feature/SearchTest.php): ranks, sold-out products, accents, dangerous symbols, the longest text and the number of queries.
- [SearchListTest.php](../backend/tests/Feature/SearchListTest.php): 41 real searches with the results they must give, including words that must find nothing. If you change the threshold, this list shows what got better or worse.

We changed ten rules on purpose, one at a time. At first, a threshold of 0.40 instead of 0.35 passed the list unnoticed. So we added `stem gift card` and `dark sols 3`, which work only with a threshold below 0.40. Now the list notices every one of the ten changes.

## Phase 7: finishing touches

No new features. These are small fixes from a review of the whole project.

### Security headers

A **header** is a line of information that the server sends along with a page. [apache.conf](../docker/apache.conf) adds three to every answer:

| Header | What it tells the browser |
|---|---|
| `X-Content-Type-Options: nosniff` | A file is only what its type says. A text is never run as a script |
| `Content-Security-Policy: frame-ancestors 'none'` | No other website may show ours inside a frame. Otherwise it could put our "Pay" button under a button of its own. That trick is called clickjacking |
| `Referrer-Policy: strict-origin-when-cross-origin` | When the browser loads an image from Steam, Steam sees only our domain, not which page you are on |

They are in Apache and not in Laravel, because Apache sends the JavaScript, CSS and fonts without asking Laravel.

The [Dockerfile](../Dockerfile) also sets `expose_php = Off`, so answers no longer name our PHP version.

### Files the browser keeps

Vite gives each built file a name made from its content, such as `index-CylNaxt_.js`. If the content changes, so does the name. So the browser may keep a file for a year (`max-age=31536000`) and never ask again (`immutable`). `index.html` is always checked, and it names the newest files.

There is one trap. An address whose file is gone, such as `/assets/old.js`, gets `index.html` (see "Opening an address such as `/store` directly" in phase 1). With a rule for the **address**, the browser would keep that wrong page for a year. Our rule is for the **folder** on the disk, so it counts only for files that are really there.

### The first card has a picture

Minecraft was the best seller but has no cover image. The migration [put_a_cover_first.php](../backend/database/migrations/2027_01_03_000000_put_a_cover_first.php) sets the `sold_count` of one GTA V product to 9900, which is more than Minecraft's 9800.

Render runs it by itself at the next deploy. It is one `UPDATE` on one row of `products`, so offers, keys and orders are not touched. The seeder is **not** needed. A test in [HomeTest.php](../backend/tests/Feature/HomeTest.php) compares all catalog tables before and after.

### Small fixes in React

- **Tab titles.** The homepage, the store, a search and "Page not found" now have their own `<title>`. React moves it to the top of the document by itself.
- **"Skip to content"** in [Layout.tsx](../frontend/src/components/layout/Layout.tsx). It is hidden until you press Tab. Then Enter jumps over the menu. `tabIndex={-1}` lets the link move the focus to `<main>`, without making it a stop for the Tab key.
- **`/store?page=999`** says that the page does not exist and links to page 1. The search and filters stay.
- **One list of filters** in [filterGroups.ts](../frontend/src/filterGroups.ts), instead of three copies.
- **Lighter text** where the contrast was below 4.5 to 1, the limit for normal text in the accessibility guidelines (WCAG AA).

### Why `useEffect` has a list at the end

```tsx
useEffect(() => {
  if (order && order.status !== 'pending') orderEnded(order)
}, [order, orderEnded])
```

The list says **when** the effect runs: after the first display, and when something in the list has changed. Without it, the effect runs every time the page is drawn. That worked here, because `orderEnded` does nothing the second time, but it was extra work and hard to explain.

The rule: everything the effect uses from the component belongs in the list. [CartPage.tsx](../frontend/src/pages/CartPage.tsx) and [UnfinishedOrder.tsx](../frontend/src/components/checkout/UnfinishedOrder.tsx) follow it too.

## After phase 7: polish and two new ideas

We compared the site with eneba.com and with another public submission for this assignment. "Other versions" and "Best price" are ideas from that submission. The code is our own. Checkout did not change.

### Card buttons that wait below the edge

With a mouse, a product card shows its picture, name and price. When you point at it, the text moves up and two buttons appear. The rules are under `.card` in [index.css](../frontend/src/index.css).

1. The buttons are always there, but the text block sits 95px lower, so they are below the edge of the card. `overflow-clip` cuts them off.
2. On hover, the block moves up by 95px.
3. **Why the card never changes its size:** the block has a margin of 95px above and **minus** 95px below. Together that is zero. On hover both become 0, which is also zero.

| Who | When the buttons are visible |
|---|---|
| Mouse | While you point at the card |
| Keyboard | When the Tab key reaches the card or one of its buttons (`:focus-visible`) |
| Touch screen | Always, because a finger cannot point. `any-pointer: coarse` means "this device has a touch screen" |

### Why Back lost your place

You scrolled down the homepage, opened a product and pressed Back. You landed at the top.

**The reason:** the router wanted to scroll to where you were, but React had just started and had no data. The page was almost empty, and an empty page cannot scroll down.

**The fix:** [catalogMemory.ts](../frontend/src/catalogMemory.ts) keeps the last answers in a `Map`, a list of pairs: address and answer. [useApi.ts](../frontend/src/hooks/useApi.ts) uses it like this:

1. An answer arrives and is remembered under its address.
2. You press Back. `recall(path)` finds the old answer, so the page has its full height at once, and the router can scroll.
3. **The request is still sent.** When the new answer arrives, it replaces the old one. If a price changed, you see the new price a moment later.
4. If the request fails, the old answer is forgotten and you see the error message. An old price never stays.

**What is remembered:** only `/home`, `/products` and `/filters`, which are the same for everybody. Orders, sign-in and the cart are not on the list, so they are never kept. The `Map` is only a variable, so a reload empties it.

**A link still starts at the top.** The router gives every click a new key, and a new key has no saved position. Back uses the old key.

### Drawn covers

13 products have no picture. [coverStyle.ts](../frontend/src/coverStyle.ts) decides how their cover looks, and it needs only the title:

- **Colour and shape:** it adds up the numbers of the letters in the first word. The remainder after dividing by 8 chooses one of 8 colours. So all Steam cards look related, and a product looks the same in the store, the cart and an order.
- **The value:** `Steam Gift Card 20 EUR` is split into a name and `20 EUR`, which is shown large. The pattern asks for a number of at least two digits **and one word after it**, so `Farming Simulator 25` stays whole.

[ProductCover.tsx](../frontend/src/components/product/ProductCover.tsx) draws it. The shapes are rings, stripes and squares, no logos.

### Other versions

Elden Ring is sold for Steam and Xbox, in several regions. Each is its own product, so each has its own page. They share the `title`.

1. [ProductPage.tsx](../frontend/src/pages/ProductPage.tsx) now makes three requests at the same time: details, offers and versions.
2. `versions()` in [ProductSearch.php](../backend/app/Services/Catalog/ProductSearch.php) takes the normal store list, sorted by price, and keeps the same title without the product itself. So a version always has the same price here as on its card, and sold-out ones come last.
3. [ProductVersions.tsx](../frontend/src/components/product/ProductVersions.tsx) draws the links. A product without other versions shows nothing.

**It always takes 4 queries:** the product, its versions, their platforms, their regions. A test compares 1 version with 5.

**Why nothing jumps:** the versions can arrive later than the rest. The product itself already says how many there are (`versions_count`), so the page draws that many grey blocks, each as high as a real one. If the number is 0, it draws nothing.

**If this request fails,** only this part shows "could not be loaded" with "Try again". You can still buy.

### Sorting offers and "Best price"

All offers are already in the browser, so [offers.ts](../frontend/src/offers.ts) sorts them there, without a new request.

- `toSorted` makes a **copy**. React's data must never be changed directly, or React may not notice.
- `a || b` in the sorting means "if the first comparison gives 0, use the second". Sellers with the same rating are sorted by price, and equal prices by id. The order is therefore never random.
- `bestOfferId` always sorts by price, whatever you have chosen, and takes the first one. The server uses the same rule for the yellow button, and a test checks that both choose the same offer.

The sort list looks like the one in the store, because both use [SortMenu.tsx](../frontend/src/components/ui/SortMenu.tsx).

### How the tests prove it

- [ProductPageTest.php](../backend/tests/Feature/ProductPageTest.php): the right versions in the right order, the number of queries, and equal prices.
- [offers.test.ts](../frontend/tests/offers.test.ts): every order, equal values, and that the mark stays on the same offer.
- [catalogMemory.test.ts](../frontend/tests/catalogMemory.test.ts): public answers are remembered. Orders, sign-in and the cart never are.
- [coverStyle.test.ts](../frontend/tests/coverStyle.test.ts): which titles have a value, and that related products look alike.

### Small polish

- **"View cart".** [AddToCartButton.tsx](../frontend/src/components/cart/AddToCartButton.tsx) shows the link for 5 seconds after "Added". It lies above the button with `absolute`, so it takes no space and nothing moves. A card stays open as long as it has such a message: `:has(.cart-message)` in `index.css`.
- **"See all 4 offers".** The offers arrive after the product. Until then, or if they fail, the link has no number (`offersLabel` in [offers.ts](../frontend/src/offers.ts)).
- **No empty filter groups.** `usefulOptions` in [filterGroups.ts](../frontend/src/filterGroups.ts) keeps the choices that have products or are ticked. If none is left, the whole group is hidden, such as "Genre" for gift cards.
- **Loading.** [ProductSkeleton.tsx](../frontend/src/components/product/ProductSkeleton.tsx) uses the same `.product-layout` as the real page, so the grey blocks are where the picture, price and offers will be.
- **Shared links.** The `og:` lines in [index.html](../frontend/index.html) are read by programs such as Slack. They do not run React, so these lines must already be in the file. The picture is `frontend/public/share.jpg`.

## The final review: nine small bugs

Before submitting, the whole project was reviewed once more. These bugs were found by trying them out, and each got the smallest possible fix. The code for orders, payments and keys did not change.

### In the browser

- **Fast clicks on "+" were lost.** The cart showed the number from the server's last answer, so three quick clicks all started from the same number. [CartLine.tsx](../frontend/src/components/cart/CartLine.tsx) now uses `Math.min(item.quantity, line.max_quantity)` everywhere. `item` is the cart in the browser, which changes at once. `line` is the server's answer, which says how many can be bought.
- **A very quick sign-in could be undone.** When the sign-in page opens, React asks `/auth/me` who you are. If you signed in before that answer came, the late answer said "guest", and its old cookie replaced the new one. [AuthPage.tsx](../frontend/src/components/auth/AuthPage.tsx) now disables both buttons while `loading` is true.
- **"My orders" did not work after the session had ended.** The server said 401, but the page still showed your name, and "Try again" never helped. `reloadOnce()` in [useApi.ts](../frontend/src/hooks/useApi.ts) now reloads the page. React then asks again who is signed in, `RequireUser` opens the sign-in page, and after signing in you are back.
  - **Why it cannot become a loop:** the time of the reload is saved in `sessionStorage`, which survives a reload. There is no second reload within a minute. If the browser does not allow saving, there is no reload at all. You then see the error message as before.

### On the server

- **Addresses with a slash at the end did not open.** Laravel's standard `.htaccess` redirects `/store/` to `/store`. Apache runs behind Render's proxy and knows only its own port, so it sent visitors to `http://...:10000/store`, which nobody can reach. The redirect is gone. Laravel and React Router both accept the slash.
- **Two registrations with the same email at the same moment.** Both passed the check "is this email free?", and then the database refused the second one. That was a 500. [SignIn.php](../backend/app/Services/Account/SignIn.php) now catches this error and gives the normal message. The check before saving is for a friendly answer; the unique rule in the database is what really protects us.
- **Strange characters.** Postgres cannot store a null byte, and bcrypt refuses it. The rule `CLEAN_TEXT` in [LoginRequest.php](../backend/app/Http/Requests/LoginRequest.php) allows no control characters. `\P{Cc}` means "any character that is not a control character". The `u` at the end makes PHP read the text as UTF-8, and broken UTF-8 never matches. Signing in uses the rule only for the email: a wrong password is simply wrong.
- **72 bytes, not 72 letters.** bcrypt reads only the first 72 bytes of a password, and "€" needs 3. So a password of 72 "€" could be opened with its first 24. [RegisterRequest.php](../backend/app/Http/Requests/RegisterRequest.php) now counts with `strlen()`, which counts bytes.
- **An impossible page in the order history.** `?page=9223372036854775807` gave a 500, because the number became too large when it was multiplied by 10. The history now has the same limit as the store: 1 to 10000.
- **A cart with thousands of lines.** Laravel checked every line before it said "too many", which took seconds and a lot of memory. [CartQuoteRequest.php](../backend/app/Http/Requests/CartQuoteRequest.php) now counts first. `PlaceOrderRequest` builds on the same rules, so it is covered too.

### How the tests prove it

- [AuthTest.php](../backend/tests/Feature/AuthTest.php): strange characters, 72 bytes, and an email that another request saves between our check and our save.
- [CartQuoteTest.php](../backend/tests/Feature/CartQuoteTest.php) and [OrderTest.php](../backend/tests/Feature/OrderTest.php): a cart where every line is wrong too. Only the number of lines is reported, so the lines were not checked.
- [OrderTest.php](../backend/tests/Feature/OrderTest.php): impossible pages, and two rules that had no test. An order can still be paid after the seller changes the price or switches the offer off, and the amount stays the same.
- [StartupTest.php](../backend/tests/Feature/StartupTest.php): `.htaccess` contains no redirect.
