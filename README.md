# ECHS Polyclinic — Daily Patient Count

A small Laravel app for the ECHS Polyclinic to record **patients treated** each day. Staff tap a
counter on their own panel and send it to the admin, who gets a live daily report card for every
staff member plus an automatic weekly report (Thursday → Wednesday) every Wednesday night.

## Who can do what

| Role | Can do |
| --- | --- |
| **Admin** (1) | Live dashboard with one card per staff member, counter on/off switch, daily report + CSV/print, weekly reports + CSV/print, notifications inbox, manage users (add, edit, deactivate, reset password, delete), calendar holidays |
| **Staff** (8 seeded) | Own counter panel (`+`, `−`, set total), submit the day, request more time, view last 14 days, change own password |

Seeded accounts (created only when the `users` table is empty):

| Username | Password | Role |
| --- | --- | --- |
| `admin` | `admin123` | Admin |
| `medical1`, `medical2`, `medical3` | `staff123` | Medical |
| `dental1`, `dental2` | `staff123` | Dental |
| `lab1` | `staff123` | Laboratory |
| `physio1` | `staff123` | Physiotherapy |
| `pharmacy1` | `staff123` | Pharmacy |

Override with `SEED_ADMIN_PASSWORD` / `SEED_STAFF_PASSWORD` before the first deploy and change the
admin password after signing in (Account → Change password). Staff can be added or removed any time
from **Users**.

## Rules

- Workday: **Monday–Friday, 08:30–17:30, Asia/Kathmandu**. Weekends and holidays are closed.
- **Counter switch (admin)**: on the Today dashboard the admin can turn the counter **on** or **off**
  at will on a workday (it cannot be switched on weekends or holidays). Turning it on opens the
  staff panel immediately — even before 08:30 or after 17:30 — and reopens any day that was marked
  `not_submitted` (submitted and absent days stay locked); it stays open until the admin turns it
  off. Turning it off closes the day on the spot: staff with entries are submitted, everyone else
  is marked `not_submitted`.
- Staff pick a **disease type** from the dropdown (DM, HTN, Cad and Cardiac Diseases, CKD and Renal
  Diseases, BPH and URO Genital Diseases, Cancer, Surgical Diseases, Ortho Cases, Gyn Disease, Resp
  Disease, Infectious Disease, Eye Diseases, Psychiatric Disorders, SHT, Neurology, Pediatrics, Skin,
  ENT, Others, Covid-19, TB) and tap **Add patient** for each patient treated (every tap is recorded
  as a ledger entry tagged with that disease). Tick **Referred patient** to mark a referral — referred
  patients still count as a patient too. Mistakes can be corrected with **Set total** (stored as a
  manual correction). Today's disease and referral breakdown appears on the staff panel and in the
  admin daily report (including CSV).
- **Submit today's count** before 17:30 → status `submitted`, locked, admin notified immediately.
- **Need more time** (visible before submitting) → status `extended`: the panel stays open past 17:30
  and only the admin can close that day or mark the staff member absent.
- At **17:30** the day auto-closes: staff who recorded entries are auto-submitted (admin notified),
  staff with no entries are marked `not_submitted`, and `extended` days are left open. A catch-up
  job closes any missed workday from the last 3 days on every cron ping. If the admin turned the
  counter on and left it on, the auto-close skips that day until it ends; the next day's catch-up
  closes it.
- On the admin dashboard, after 17:30 any still-open day can be closed at its current total, and
  `extended` / `not_submitted` / missing days can be marked **absent**. Days with nothing counted
  cannot be submitted; only marked absent.
- Marking a date as a **holiday** (Calendar) deletes any counts recorded on that date and refreshes
  the weekly report if it already exists.
- Totals include `submitted`, `extended`, and live `open` (today, in progress) counts. `absent`,
  `not_submitted`, and holiday/weekend days are excluded.
- **Weekly report**: every **Wednesday at 20:00** the week just ended (Thursday → Wednesday) is
  snapshotted: per-staff total, days counted, department subtotals, grand total. Re-runs are
  idempotent and admins are notified only when the report is created or its numbers change. Admins
  can also press **Refresh current week** on the Weekly page at any time (no notification).
- Notifications are in-app cards on the admin dashboard (submitted, more time, auto-submitted,
  weekly report). Opening the dashboard marks the shown cards as read.
- Deleting a user with count history is blocked — deactivate them instead; history is kept.
- Exports: every daily/weekly report has **CSV** and **Print** (print stylesheet included).

## Local development

Requirements: PHP 8.3 with `pdo_sqlite` (and `pdo_pgsql` for Postgres), Composer 2, Node 22 (Vite 8
needs Node ≥ 20.19).

```bash
composer install
npm install
npm run build            # or: npm run dev

cp .env.example .env
php artisan key:generate
touch database/database.sqlite

php artisan migrate:fresh --seed
php artisan serve        # http://127.0.0.1:8000
```

Local cron emulation: set `CRON_TOKEN=dev-token` in `.env` and call
`curl "http://127.0.0.1:8000/cron/run?token=dev-token"` any time (it runs the scheduler, the 3-day
auto-close catch-up, and weekly generation due).

Scheduled commands (registered in `routes/console.php`, timezone `Asia/Kathmandu`):

- `php artisan workday:close` — weekdays at 17:30 (also accepts `--date=YYYY-MM-DD`)
- `php artisan weekly:generate` — Wednesdays at 20:00 (also accepts `--week=YYYY-MM-DD`)

## Tests

```bash
php artisan test
```

83 feature tests cover auth/roles, the staff panel, the admin counter switch, admin closing/absent
flows, auto-close, holidays, weekly aggregation/notifications, user management, CSV exports, the
cron endpoint, and that every page renders.

## Deploy on Render + Neon (free)

1. **Database (Neon)** — create a free Postgres project and copy the connection string
   (`postgresql://USER:PASSWORD@HOST/DATABASE?sslmode=require`).
2. **Push this project to GitHub** (the repo includes `Dockerfile`, `docker-entrypoint.sh`,
   `.dockerignore`, `render.yaml`).
3. **Render** — *New → Blueprint* and pick the repo (`render.yaml` creates the web service), or
   create a Docker web service manually with Dockerfile path `./Dockerfile`, health check `/up`.
   Fill in the `sync: false` environment variables:
   - `APP_URL` — the Render URL (e.g. `https://echs-patient-count.onrender.com`)
   - `DB_URL` — the Neon connection string (`DB_CONNECTION=pgsql` is already set)
   - `CRON_TOKEN` — a long random string (e.g. `openssl rand -hex 24`)
   - `SEED_ADMIN_PASSWORD`, `SEED_STAFF_PASSWORD` — initial passwords for the first boot
   - `APP_KEY` is generated by the blueprint (or set `php artisan key:generate --show`)
4. On boot the container configures Apache to listen on `$PORT`, caches config, runs
   `migrate --force` and `db:seed --force` (the seeder exits if users already exist, so restarts are
   safe), then starts Apache.
5. **Cron (cron-job.org or any uptime pinger)** — the endpoint also runs catch-up and weekly
   generation directly, so exact scheduler minutes do not matter:
   - Job 1: `GET https://YOUR-APP.onrender.com/cron/run?token=YOUR_TOKEN` — every 10 minutes,
     Monday–Friday, 08:25–17:45 (keeps the free service awake during the workday and closes the day
     after 17:30).
   - Job 2: same URL — every Wednesday at 20:05 (generates the weekly report).
   - Optional: any extra ping keeps the free instance warm; a cold Render free instance takes
     ~30–60 s to answer the first request.
6. Sign in as `admin`, change the password, open **Users** to set real staff names/passwords, and
   add any clinic holidays in **Calendar**.

> Render's free tier sleeps after ~15 minutes without traffic; the cron pings above wake it. No
> background worker is required — `QUEUE_CONNECTION=sync`, sessions and cache use the database.

### Custom domain: subdomain vs `/appointment` subpath

- **Subdomain (recommended)** — e.g. `appointment.rahulbashyal.com.np`: add a `CNAME` record to the
  Render hostname, add the custom domain in Render (TLS is automatic), and set
  `APP_URL=https://appointment.rahulbashyal.com.np`. No path changes are needed.
- **Subpath (`https://rahulbashyal.com.np/appointment`)** — the app must still be served from its
  own `public/` root, so the subpath needs a reverse proxy in front of the container (e.g. a
  Cloudflare Worker on the `/appointment*` route, or a server `location /appointment/`). The proxy
  strips the `/appointment` prefix before forwarding and sends `X-Forwarded-Prefix: /appointment`
  (plus `X-Forwarded-Host`/`Proto`); the app already trusts proxies in `bootstrap/app.php`. Then set
  `APP_URL=https://rahulbashyal.com.np/appointment` and `SESSION_PATH=/appointment`. A static host
  cannot run Laravel directly from a folder on the same domain. The 17:30 auto-close cron must call
  `https://rahulbashyal.com.np/appointment/cron/run?token=...`.

## Project map

- `app/Services/Workday.php` — timezone, workday window helpers
- `app/Services/CountService.php` — counting, submit, more time, auto-close, admin close/absent, day overview
- `app/Services/WeeklyReportService.php` — Thu→Wed weeks, snapshot, idempotent generation, notifications
- `app/Services/NotificationService.php` — creates one notification row per active admin
- `app/Casts/DateOnly.php` — stores date-only columns as `YYYY-MM-DD`
- `app/Console/Commands/*` — `workday:close`, `weekly:generate`
- `routes/web.php`, `routes/console.php` — routes and schedule
- `resources/views/` — Blade UI (Tailwind CSS v4 via Vite)
