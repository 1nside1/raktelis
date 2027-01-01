# Raktelis

A game key marketplace in the style of Eneba, built for the Eneba internship assignment 2027.
Student demo, not affiliated with Eneba. No real money, and the keys are made up.

**Live site: https://raktelis.onrender.com**

> The site runs on a free server that sleeps after 15 minutes without visitors. An UptimeRobot monitor calls `/api/health` to keep it awake. If it is asleep anyway, for example after a restart, the first page takes about a minute.

![The Raktelis homepage](docs/images/home.jpg)

## Try it in 5 minutes

You do not need to register: choose **Log in**, then **Use demo account**. Everyone who uses the button shares that account, so you may see orders of other visitors.

1. Search for `minecrft`, `red ded` or `gta 5`, with the arrow keys and Enter if you like.
2. In the store, combine a few filters, then press Back.
3. Open a product and compare the sellers.
4. Buy something with **Demo card, always declined**, then press **Try again** and pay with **Demo card**. You get a key.
5. Find the key again under **My orders**.

## Main features

I put the most work into checkout and search.

- **Checkout:** placing an order reserves the keys for 15 minutes. The server decides every price. A double click never makes a second order, two buyers can never get the same key, and a declined or cancelled order gives its keys back at once.
- **Search:** suggestions while you type, typos, partial names, other names such as `gta 5`, and the best match first.
- **Store:** filters by type, platform, genre, region and price, sorting and pages. All of it is in the address, so links and Back work.
- **Homepage:** five blocks. Their order, titles and content come from the database, each through its own endpoint.
- **Product page:** details, activation steps, the same game on other platforms and in other regions, and offers from several sellers. You can sort them by price, rating or sales, and the cheapest is marked.
- **Accounts:** register, sign in, order history. Only the owner can see an order and its keys.

## Architecture

```
Browser: React + TypeScript + Tailwind (frontend/)
   |  JSON, same address, session cookie
Laravel 13 REST API, PHP 8.5 (backend/)      one Docker service on Render,
   |                                         which also serves the built React app
Neon Postgres
```

- **Controllers are thin.** They check the input, call a service and return JSON. The rules are in `backend/app/Services`.
- **Money is whole euro cents.** The browser sends only offer ids and quantities.
- **Stock is counted from the keys,** never stored as a number, so the two cannot disagree.
- **Tests use real Postgres,** including separate processes that try to buy the last key at the same moment.

More to read: [DECISIONS.md](docs/DECISIONS.md) (every choice, with an alternative), [WALKTHROUGH.md](docs/WALKTHROUGH.md) (how the code works), [PLAN.md](docs/PLAN.md) and the [AI chat history](docs/ai-chat-history.md).

## What I left out

The assignment says that a few features done extensively beat many minimal ones. So there is no wishlist, reviews, cashback, discount codes, social login, seller or admin panel, and only one language and currency. Nothing on the site pretends to have them. The reasons are in [DECISIONS.md](docs/DECISIONS.md#deliberate-scope-cuts).

## Known limitations

- **No email service:** registration shows that an email is already used, emails are not verified, and a password cannot be reset.
- **The cart stays in the browser.** Signing out empties it, so the next person on a shared computer does not see it.
- **Payment is simulated.** A real provider would also need webhooks and refunds.
- **Search sometimes guesses wrong:** `portal` finds Mortal Kombat. The page then says "No exact matches".

More in [DECISIONS.md](docs/DECISIONS.md#known-limitations).

## How I used AI

**Claude Code wrote the code** in this repository, along with the tests and most of the documentation. I am new to Laravel and React.

- **Decisions:** Claude recommended options for the scope and the architecture. I checked and adjusted the recommendations, and I made the decisions.
- **Two ideas from elsewhere:** "Other versions" and the "Best price" mark with sorting came from looking at another public submission for this assignment. Only the ideas: no code was copied.
- **Testing:** I tried every phase myself, and also asked Claude Code to test it in more detail.
- **A separate Claude chat** helped me with planning, with writing prompts for Claude Code, and with reviewing its plans. The full chat, in Lithuanian and English, is in [Web_chat.md](docs/Web_chat.md).
- **Questions about the code:** after phases 1 and 2, Claude Code asked me questions to check that I understood it. My answers were drafted with the help of that separate chat. I moved the remaining questions to after the submission, and study the code from [WALKTHROUGH.md](docs/WALKTHROUGH.md).
- **The full Claude Code history** is in [ai-chat-history.md](docs/ai-chat-history.md), made by [export-chat.mjs](scripts/export-chat.mjs). It has every prompt and response. Tool calls are shortened, and secrets are removed.

## Run it locally

You need PHP 8.5 with `pdo_pgsql`, Composer, Node 26, and a free [Neon](https://neon.com) project with a `dev` and a `test` branch.

1. In `backend/`: run `composer install` and copy `.env.example` to `.env`.
2. Run `php artisan key:generate`, then fill in `DB_URL` and `TEST_DB_URL` in `.env`.
3. Run `php artisan migrate --seed` to create the tables and the demo catalog, then `php artisan serve`.
4. In a second terminal, in `frontend/`: run `npm install`, then `npm run dev`.
5. Open http://localhost:5173.

## Checks

- `backend/`: `php artisan test`. **This can take 15 minutes,** because every query travels to Neon. It has not frozen. It erases the `test` branch, and stops if `TEST_DB_URL` is missing or has the same host as `DB_URL`.
- `frontend/`: `npm run lint`, `npm test` and `npm run build`. A few seconds each.

## Seed production

1. In Render, set `SEED_ON_START=true` and save. Render deploys again and seeds when the container starts.
2. Check the log for "CatalogSeeder ... DONE" and "HomeSeeder ... DONE", then open the store.
3. Set `SEED_ON_START=false`.

To run only one seeder, without touching products and keys, also set `SEED_CLASS` in step 1 and remove it in step 3:

- `HomeSeeder` fills the homepage.
- `DemoUserSeeder` creates the demo account. Until it exists, "Use demo account" shows an error.
