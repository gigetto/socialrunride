# SocialRunRide

Organise social runs and rides with friends: create an event with a GPX route, share the link, see who's coming, and find public meet-ups near you.

## Stack

- **Laravel 13 (PHP 8.3+)** with Blade templates. Runs on ordinary cPanel shared hosting, no Node.js server needed.
- **MySQL** in production, SQLite for local dev and tests.
- **Tailwind CSS 4 + Vite** for the mobile-first UI (built once, served as static files).
- **Leaflet + OpenStreetMap** for maps (free, no API key).
- **Laravel Socialite** for Google sign-in.

## Features in this version

- Sign up / sign in with **email + password**, an **emailed one-time link** (no password), or **Google**. Password reset.
- **Create a run or ride**: date/time (in the organiser's time zone), meeting point picked on a map, distance, pace, public or private, optional max people, details, optional **GPX route** (previewed on the map before upload; distance worked out automatically).
- **Shareable event page** at `/e/{code}`: map with route and meeting pin, RSVP ("I'm in!"), who's going, spots left, share button (native share sheet on phones), directions, add-to-calendar (.ics), GPX download. Private events are reachable only by link and are never listed.
- **Feed** (home page): upcoming public events near your home area (or your current location via "Near me"), filtered by run/ride and radius, plus "From people you follow" and "Your upcoming".
- **One-way follows** and simple profile pages.
- Plan limits are wired in (`config/plans.php`) but everything is unlimited for now.

## Local development

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # demo user: demo@example.com / password
npm run build                   # or `npm run dev` while editing
php artisan serve
```

Emails go to `storage/logs/laravel.log` locally (`MAIL_MAILER=log`), so you can copy sign-in links from there.

Run the tests with `php artisan test`.

## Email

Any SMTP provider works; set `MAIL_*` in `.env`. Suggested: **[Resend](https://resend.com)** (free tier ~3,000 emails/month) using its SMTP settings, shown commented out in `.env.example`. Namecheap Private Email or another SMTP service also works with no code changes.

## Google sign-in

1. In Google Cloud Console create an OAuth client (type: Web application).
2. Authorised redirect URI: `https://your-domain/auth/google/callback`.
3. Put the ID and secret in `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET`. The Google button appears only when both are set.

## Deploying to Namecheap shared hosting (cPanel)

1. **PHP version**: cPanel → *Select PHP Version* → 8.3 or newer. Make sure `pdo_mysql`, `mbstring`, `fileinfo`, `xml`, `openssl` are ticked.
2. **Database**: cPanel → *MySQL Databases* → create a database and user, give the user all privileges.
3. **Upload the code** into a folder *outside* `public_html`, e.g. `~/socialrunride`. Either:
   - download the `socialrunride-release` zip from the latest GitHub Actions run on `main` (already contains `vendor/` and built assets) and extract it with File Manager, or
   - use cPanel *Git Version Control* plus SSH to run `composer install --no-dev` and upload `public/build` yourself.
4. **Point the domain at `public/`**: for an addon domain or subdomain, set its document root to `socialrunride/public`. For the main domain, replace `public_html` with a symlink over SSH:
   `mv ~/public_html ~/public_html.bak && ln -s ~/socialrunride/public ~/public_html`.
5. **Configure** `~/socialrunride/.env` (copy `.env.example`): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, `DB_CONNECTION=mysql` with the DB details, mail settings, Google keys. Then over SSH:
   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
6. **HTTPS**: enable the free SSL in cPanel (*SSL/TLS Status* / AutoSSL).
7. **Cron** (optional now, needed later for reminders): cPanel → *Cron Jobs*, every minute:
   `cd ~/socialrunride && php artisan schedule:run >> /dev/null 2>&1`

Uploaded GPX files live in `storage/app/private/gpx` and are included in cPanel backups.

## Map tiles

Uses the public OpenStreetMap tile servers, which are fine for low traffic under their [usage policy](https://operations.osmfoundation.org/policies/tiles/). When traffic grows, switch `TILES` in `resources/js/maps.js` to a hosted provider (MapTiler, Stadia, Thunderforest all have free tiers).

## Not built yet

- Recurring events (weekly club runs)
- Email invites to specific people and RSVP notifications / reminders
- Strava sign-in and route import
- Paid plans and limits enforcement UI
- Email verification for password sign-ups
- Address search (geocoding) for the meeting point
