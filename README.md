# Caleb's Corner

Personal, single-user Laravel application for job and lead tracking.

## Setup

1. Install dependencies:
   ```sh
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```
2. Create/configure the MySQL database `calebs_corner`, then set `DB_*` values in `.env`.
3. Run `php artisan migrate`.
4. Create the sole account:
   ```sh
   php artisan app:create-user
   ```
5. Build assets and start the application:
   ```sh
   npm run build
   php artisan serve
   ```

## Queues and scheduler

Run `php artisan queue:work --tries=1` for queued work and `php artisan schedule:work` for scheduled follow-ups. The scheduler normally runs hourly in production via a system cron entry for `php artisan schedule:run`.

## AI providers

Set provider keys and models in `.env`: Gemini, Groq, OpenRouter, and Cloudflare Workers AI. Provider endpoints/models are assumptions and should be confirmed against current official documentation before production use. Never expose keys to the frontend.

## Google OAuth/Gmail

Create a Google Cloud OAuth client, enable Gmail API access, and set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI`. The app uses Laravel Socialite and Gmail REST calls without `google/apiclient`. Gmail sending can require a verified published OAuth app; test-user restrictions apply while an app is in testing.

## Public site

`PUBLIC_NOINDEX=true` emits `noindex,nofollow`. Replace `public/images/caleb.jpg`, `about-1.jpg`, and `about-2.jpg`. Edit public/footer URLs in `config/links.php`; the freelance URL is a placeholder until supplied.
