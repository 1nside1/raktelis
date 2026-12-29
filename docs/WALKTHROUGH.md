# Code walkthrough

How the code works, phase by phase, in the order things happen.

## Phase 1: from React to the database and back

The page shows one line, "Database: connected". This is everything that happens to produce it.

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

### Known problem

The rate limit does not count correctly on Render yet. The fix is the first task of phase 4 in [PLAN.md](PLAN.md).
