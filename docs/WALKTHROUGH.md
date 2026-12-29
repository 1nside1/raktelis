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

A page that is already open shows the old price until it loads again. That is why the server must calculate the price again at checkout, which is built in a later phase.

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
