# ReclamNet

A 100% open-source, self-hostable web application for recording internet outages, storing customer-service tickets and private evidence, calculating policy-based bill fee deductions, and exporting formal English or French PDF reclamation dossiers (and complete ZIP evidence bundles) for your ISP recovery service.

> **100% Feature Parity (AGPL-3.0):** Every feature in ReclamNet is open-source and free to self-host. There is no open-core paywall or locked enterprise tier.

## Features

- **Account & Household Isolation:** Login, registration, password reset, rate-limited auth, profile & household contact settings, active session management, and safe account deletion.
- **Provider Policies & Subscriptions:** Configure provider compensation rules (defaulting to **Proportional monthly · Day · Floor**), billing cycles, and ISO 4217 currencies with exact integer arithmetic.
- **Outage & Evidence Log:** Record actual outage start, first provider report time, restoration time, customer-service ticket contacts, and private evidence files (PNG, JPEG, WebP, PDF, TXT) with delete controls.
- **Claims & Day-Based Bill Deductions:** Group outages by **Last 30 days**, **Current billing month**, **Previous billing month**, or custom dates; accumulate eligible restored days across the period; detect 30-day / full-month thresholds; and track claim statuses (`draft` → `submitted` → `approved` / `applied`).
- **PDF Dossier & Complete ZIP Export (EN / FR):** Export an A4 formal reclamation dossier in **English** or **French**, or download a complete `.zip` archive containing the PDF dossier, summary manifest, and all original evidence files.
- **Modern UI:** Light / Dark / System theme synced to your account, Comfortable / Compact density, responsive mobile-to-desktop layout, and English / French navigation.

## Local Development

### Prerequisites

- PHP 8.2+ with SQLite (`pdo_sqlite`), `mbstring`, `bcmath` (enable `gd` for inline PNG/WebP images in PDFs; JPEG images embed natively without `gd`)
- Composer 2
- Node.js 20+ and npm

### Setup

```bash
composer run setup
```

### Run Locally

For built assets:

```bash
php artisan serve --port=8001
```

For live CSS/JS reload (run in two terminals):

```bash
php artisan serve --port=8001
npm run dev
```

Open `http://127.0.0.1:8001` and create your first account at `/register`.

## Docker Deployment (FrankenPHP + SQLite)

The included multi-stage `Dockerfile` uses `dunglas/frankenphp:php8.3-alpine` with `pdo_sqlite`, `gd`, `zip`, `bcmath`, `intl`, and `opcache` enabled, and persists SQLite data and private evidence files on volumes.

1. Generate an application key:

```bash
php artisan key:generate --show
```

2. Run with Docker Compose:

```bash
APP_KEY="base64:YOUR_GENERATED_KEY" docker compose up -d --build
```

3. Open `http://localhost:8080`.

`docker-compose.yml` also starts a `scheduler` service (`php artisan schedule:work`) sharing the database and evidence volumes for automatic uptime monitoring.

For Coolify or reverse-proxy hosting, deploy directly from `Dockerfile`, set `APP_KEY`, `APP_URL`, `SERVER_NAME=:8080`, `TRUSTED_PROXIES=*` (or your reverse proxy IP/CIDR), and `SESSION_SECURE_COOKIE=true` (when served over HTTPS), and mount persistent volumes at `/app/storage/app/database` and `/app/storage/app/evidence`.

### Production Mail (Password Reset & Email Verification)

Password recovery (`/forgot-password`) and optional email verification (`/email/verify`) use Laravel's mail settings. Locally, `MAIL_MAILER=log` writes emails to `storage/logs/laravel.log`. In production, configure SMTP environment variables:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your-user
MAIL_PASSWORD=your-secret
MAIL_FROM_ADDRESS=noreply@example.com
```

### Public Cloud Guardrails

Both self-hosted and hosted instances run the exact same codebase. Two optional environment variables control public-instance limits:

```env
# Per-household evidence storage cap in MB (0 disables the quota; docker-compose defaults to 0)
EVIDENCE_STORAGE_QUOTA_MB=50

# Require verified email addresses before opening dashboard/outages/claims (requires working SMTP)
REQUIRE_EMAIL_VERIFICATION=true
```

### Automatic Uptime Monitoring

To automatically check subscriptions with monitoring enabled every 5 minutes (opening an outage after 2 consecutive failed HTTP checks and auto-restoring when reachable again), run Laravel's scheduler (included automatically via the `scheduler` service in `docker-compose.yml`):

```bash
php artisan schedule:work
```

Or run a single check on demand:

```bash
php artisan monitor:check
```

## Testing

```bash
php artisan test --compact
```

## License

ReclamNet is free and open-source software licensed under the [GNU Affero General Public License v3.0](LICENSE) (`AGPL-3.0`).
