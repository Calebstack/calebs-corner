# Caleb's Corner

Caleb's Corner is a personal, single-user web application built for Caleb to manage work, outreach, and AI-assisted daily operations from one place.

The product has two public pages and a private application area.

## Public pages

- **Home** — introduces Caleb's Corner, Caleb, and the personal platform behind the app.
- **About** — shares Caleb's background, education, work experience, timeline, interests, tools, and public photo/video presentation.

The public site is read-only. It has no sign-up or public account creation flow.

## Private application

The owner-only application includes:

- a dashboard and assistant experience;
- Gmail account connection and switching;
- email reading, drafting, approval, and sending workflows;
- lead discovery and lead management;
- pasted-link lead extraction;
- job discovery and job tracking;
- outreach history and follow-up reminders;
- PDF lead exports and stored-file management;
- settings, AI provider status, password changes, and email signatures;
- light, responsive interfaces for desktop and mobile.

## AI and integrations

The assistant uses an AI router that can prioritize and fall back between providers:

- Google Gemini;
- Groq;
- OpenRouter;
- Cloudflare Workers AI.

Provider cooldowns and chat history are handled on the server, with API keys kept out of the browser and source-controlled project files.

Google OAuth and Gmail APIs power connected Gmail accounts. Google account access is separate from the application's own single owner login.

Lead discovery uses OpenStreetMap/Nominatim/Overpass, while pasted public business pages can be analyzed for lead details. Job discovery is backed by public job sources, with optional web-search providers available for broader searches.

The public About experience includes Caleb's photo and video assets.

## Technology

- Laravel;
- Blade;
- Bootstrap and Bootstrap Icons;
- Vanilla JavaScript;
- MySQL/MariaDB;
- Database queues and scheduled jobs;
- Laravel Socialite and Gmail REST integration;
- PDF generation for lead exports.

## Testing

The project includes automated feature tests covering owner login behavior, AI provider fallback/cooldowns, Gmail account switching, lead deduplication, approval-gated actions, reminders, public pages, redesign routes/views, job search/import, and other core workflows.

Tests are designed to run independently of the local application database.

## Repository and privacy

This project is intended for private use and can be kept in a private GitHub repository.

Sensitive local configuration, environment values, installed dependencies, build output, and the application database should not be committed. The project `.gitignore` and Git history should be reviewed before each push.

## V2 roadmap

- Expand provider options and model configuration.
- Improve AI fit scoring and tailored application materials for jobs.
- Add chat attachments and vision support for screenshots and images.
- Expand open-web job search providers and de-duplication.
- Improve dashboards, saved views, analytics, and reminders.
- Improve Gmail draft/reply and account management workflows.
- Add optional container-based deployment support.

## Scheduled tasks and free external cron setup

Inside Docker, `docker/start.sh` runs `php artisan schedule:work` in the background as `www-data` so scheduled commands (`app:check-replies` every 15 minutes and `app:process-followups` hourly) run automatically while the container is awake.

If your free host puts the web service to sleep when idle, you can trigger reply checks and follow-up drafts from any free external cron service (such as [cron-job.org](https://cron-job.org)):

1. Generate a long random secret (for example `openssl rand -hex 32`) and set `CRON_TOKEN` to that value in your host environment variables (or `.env`). Never commit `CRON_TOKEN` to Git.
2. In your cron service, create a **GET** job every **15 minutes** pointing to:
   `https://your-app-domain.com/cron/<YOUR_CRON_TOKEN>`
3. The endpoint validates the token with `hash_equals` (returning `404` if missing or wrong), runs `app:check-replies` and `app:process-followups` directly, and uses cache locks so overlapping runs do not create duplicate drafts.
