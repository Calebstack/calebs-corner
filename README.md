# Caleb's Corner

Personal, single-user Laravel web app for AI assistance, multi-account Gmail, lead finding (OpenStreetMap & pasted links), job tracking, PDF exports, and scheduled follow-ups — plus a read-only public landing site (`/` and `/about`).

## Stack
- Laravel 13, PHP 8.3+, MySQL / MariaDB (XAMPP supported)
- Blade templates, Bootstrap 5, Bootstrap Icons, vanilla JS (`fetch`)
- Database queue driver + Laravel Scheduler
- `laravel/socialite` + Laravel HTTP client for Gmail REST API (no `google/apiclient`)
- `barryvdh/laravel-dompdf` for lead PDF exports
- Manual single-user authentication (no public registration, no forgot-password/reset routes, no `laravel/breeze`)

## Setup

1. Install dependencies:
   ```sh
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```

2. Create a MySQL database named `calebs_corner` (e.g. via XAMPP phpMyAdmin) and confirm `DB_*` values in `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=calebs_corner
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. Run migrations:
   ```sh
   php artisan migrate
   ```

4. Create your single login account:
   ```sh
   php artisan app:create-user
   ```

5. Build frontend assets and start the server:
   ```sh
   npm run build
   php artisan serve
   ```

## Queues & Scheduler

- Queue worker:
  ```sh
  php artisan queue:work --tries=1
  ```
- Local scheduler (runs `app:process-followups` hourly):
  ```sh
  php artisan schedule:work
  ```
- Production cron (every minute):
  ```cron
  * * * * * cd /path/to/caleb && php artisan schedule:run >> /dev/null 2>&1
  ```

## AI Providers (AiRouter)

Configure provider keys, priority order, and models in `.env` (read through `config/ai.php`):
- **Google Gemini**: create a key in Google AI Studio → `GEMINI_API_KEY`, `GEMINI_MODEL`
- **Groq**: create a key in Groq Console (OpenAI-compatible) → `GROQ_API_KEY`, `GROQ_MODEL`
- **OpenRouter**: create a key on OpenRouter (free models only) → `OPENROUTER_API_KEY`, `OPENROUTER_MODEL=openrouter/free`
- **Cloudflare Workers AI**: create a token + Account ID in Cloudflare dashboard → `CLOUDFLARE_API_TOKEN`, `CLOUDFLARE_ACCOUNT_ID`, `CLOUDFLARE_MODEL`

Optional controls: `AI_PROVIDER_ORDER=gemini,groq,openrouter,cloudflare`, `AI_COOLDOWN_MINUTES=60`, `AI_DAILY_COOLDOWN_MINUTES=1440`, `AI_TIMEOUT_SECONDS=30`.

> Note: Confirm current model names and free-tier quotas against each provider's official documentation before production use. All keys stay server-side in `.env`.

## Google OAuth / Gmail Setup

1. Create a project in Google Cloud Console and enable the **Gmail API**.
2. Configure the OAuth consent screen (add your Gmail addresses as test users while in Testing mode).
3. Create an OAuth 2.0 Web Client with redirect URI:
   `http://localhost:8000/auth/google/callback` (match `GOOGLE_REDIRECT_URI` in `.env`).
4. Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` in `.env`.
5. Sign in to Caleb's Corner, go to **Settings → Add Gmail account**, and authorize. Tokens are stored encrypted (`encrypted` cast) and refreshed automatically.

## Public Site & Photos

- `/` and `/about` are read-only public pages with no database access and no sign-up/forgot-password links.
- `PUBLIC_NOINDEX=true` adds `<meta name="robots" content="noindex,nofollow">`.
- Home photo is at `public/images/caleb.jpg` and About video is at `public/videos/about.mp4`.
- Edit footer links directly in `config/links.php`.

## Job Search & Optional Web Search APIs

`/jobs` searches three free, no-key public job APIs in parallel (**Remotive**, **Jobicy**, and **Arbeitnow**), caches results for 15 minutes, deduplicates by URL, and lets you bulk-save matches or extract details from any pasted job URL.

To also search the open web (Glassdoor, Indeed, Greenhouse, Lever, company career pages, etc.), add either or both optional keys to `.env`:
```env
SERPER_API_KEY=   # Google Search results via serper.dev
TAVILY_API_KEY=   # Web search results via tavily.com
```
When unset, both providers are silently skipped in **All active sources**.

## Running Tests

Tests run against an in-memory SQLite database (`phpunit.xml`) so your MySQL database is never modified:

```sh
php artisan test
```

## Pushing Safely to a Private Repository

`.env`, `vendor/`, `node_modules/`, and `public/build/` are already gitignored, so secrets are not committed. Create an empty **private** repository on GitHub, then:

```sh
git remote add origin <your-private-repo-url>
git push -u origin main
```

## V2 Roadmap

- Add Claude (Anthropic) / Cloudflare Workers AI keys and expand AI provider options
- Add `SERPER_API_KEY` and/or `TAVILY_API_KEY` for live open-web job search
- Add image/attachment upload toggle in Chats so vision-capable models can inspect screenshots and pictures
- Add deeper Jobs workflow (AI fit scoring, tailored application emails/cover letters)
- Package app with Docker (`Dockerfile` + `docker-compose.yml` for PHP, MySQL, queue worker, and scheduler) for portable one-command deployment
