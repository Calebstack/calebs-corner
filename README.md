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
- Replace placeholder images in `public/images/caleb.jpg`, `public/images/about-1.jpg`, and `public/images/about-2.jpg`.
- Edit footer links in `config/links.php` (or set `FREELANCE_PORTFOLIO_URL` in `.env`).

## Running Tests

Tests run against an in-memory SQLite database (`phpunit.xml`) so your MySQL database is never modified:

```sh
php artisan test
```
