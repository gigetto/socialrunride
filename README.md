# Tribo

**[jointribo.com](https://jointribo.com)** · Organise social runs and rides with friends: create an event with a GPX route, share the link, see who's coming, and find public meet-ups near you.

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

Any SMTP provider works; set `MAIL_*` in `.env`. Two options:

- **[Resend](https://resend.com)** (recommended for deliverability; free tier ~3,000 emails/month). Add `jointribo.com` as a sending domain in Resend, add the DNS records it gives you in Namecheap, then use the Resend SMTP settings shown commented out in `.env.example`.
- **The mailbox that comes with Stellar hosting**. Create `hello@jointribo.com` in cPanel → *Email Accounts*, then use `MAIL_HOST=mail.jointribo.com`, `MAIL_PORT=465`, `MAIL_SCHEME=smtps` and that mailbox's login. Free, but shared-hosting IPs are more likely to land in spam.

## Google sign-in

1. In Google Cloud Console create an OAuth client (type: Web application).
2. Authorised JavaScript origin: `https://jointribo.com`. Authorised redirect URI: `https://jointribo.com/auth/google/callback`.
3. Put the ID and secret in `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET`. The Google button appears only when both are set.

## Deploying to jointribo.com (Namecheap Stellar, cPanel)

1. **PHP version**: cPanel → *Select PHP Version* → 8.3 or newer. Make sure `pdo_mysql`, `mbstring`, `fileinfo`, `xml`, `openssl` are ticked.
2. **Database**: cPanel → *MySQL Databases* → create a database and user (cPanel prefixes both with your account name), give the user all privileges.
3. **Upload the code** into a folder *outside* `public_html`, i.e. `~/tribo`. Either:
   - download the `tribo-release` artifact from the latest GitHub Actions run on `main` (a zip that already contains `vendor/` and built assets), upload that zip as-is with cPanel *File Manager* and extract it inside `~/tribo`, or
   - use cPanel *Git Version Control* plus a terminal to run `composer install --no-dev` and upload `public/build` yourself.
4. **Point jointribo.com at `~/tribo/public`**: it is the main domain, so its web root is `public_html`. Open cPanel → *Terminal* (or SSH) and run:
   `mv ~/public_html ~/public_html.bak && ln -s ~/tribo/public ~/public_html`
   If Terminal isn't shown in cPanel, ask Namecheap support to enable shell access for the account.
5. **Configure** `~/tribo/.env` (copy `.env.example`):
   ```
   APP_NAME=Tribo
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://jointribo.com
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_DATABASE=cpaneluser_tribo
   DB_USERNAME=cpaneluser_tribo
   DB_PASSWORD=...
   ```
   plus the mail settings and Google keys. Then in the terminal:
   ```bash
   cd ~/tribo
   php artisan key:generate
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
6. **HTTPS**: cPanel → *SSL/TLS Status* → run AutoSSL for `jointribo.com` and `www.jointribo.com` (free certificate).
7. **Cron** (needed later for reminders): cPanel → *Cron Jobs*, every minute:
   `cd ~/tribo && php artisan schedule:run >> /dev/null 2>&1`

Uploaded GPX files live in `~/tribo/storage/app/private/gpx`.

### Backups on the base Stellar plan

The base Stellar plan only gets Namecheap's own server backups, "ideally twice a week, though not guaranteed", and doesn't include the AutoBackup tool that Stellar Plus/Business have. Until that changes, add your own nightly backup:

1. Create `~/backups` in File Manager.
2. Create `~/.my.cnf` with permissions 600 containing:
   ```
   [mysqldump]
   user=cpaneluser_tribo
   password=...
   ```
3. Add a daily cron job (cPanel → *Cron Jobs*, once per day). It keeps one copy per weekday, so a week of history:
   ```
   mysqldump cpaneluser_tribo | gzip > ~/backups/db-$(date +\%a).sql.gz && tar -czf ~/backups/gpx-$(date +\%a).tgz -C ~/tribo/storage/app/private gpx
   ```
4. Every so often, download a copy from `~/backups` (or cPanel → *Backup* → download a full account backup) so there's one off the server too.

Other base-plan limits worth knowing: 3 websites, 20 GB disk and 300,000 files. That's plenty for Tribo for a long time; GPX files are small (~100 KB each).

## Map tiles

Uses the public OpenStreetMap tile servers, which are fine for low traffic under their [usage policy](https://operations.osmfoundation.org/policies/tiles/). When traffic grows, switch `TILES` in `resources/js/maps.js` to a hosted provider (MapTiler, Stadia, Thunderforest all have free tiers).

## Not built yet

- Recurring events (weekly club runs)
- Email invites to specific people and RSVP notifications / reminders
- Strava sign-in and route import
- Paid plans and limits enforcement UI
- Email verification for password sign-ups
- Address search (geocoding) for the meeting point
