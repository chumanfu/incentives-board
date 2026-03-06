# Dev Incentives Board

A lightweight web version of the physical Dev Incentives board. Built with Laravel and Vue 3.

## Features

- **Google sign-in** – Auth via Google email addresses
- **Board tiles** – Add tiles with JIRA ticket ID; types: Bug, Tech Debt, UX/UI, Feature request, IDP, Bonus
- **Spinning wheel** – After adding a tile, spin for +1, +2, +3 bonus tiles or donuts (2 segments)
- **Admin delete** – Users listed in `ADMIN_EMAILS` can delete any tile
- **Rules** – Collapsible rules panel (from the physical board)

## Requirements

- PHP 8.2+
- Node 18+
- SQLite (or MySQL) for users/sessions
- Redis for board tiles (required)

## Setup

1. Copy `.env.example` to `.env` and run `php artisan key:generate`.
2. **Google OAuth**: Create a project in [Google Cloud Console](https://console.cloud.google.com/), enable the Google+ API (or Google Identity), create OAuth 2.0 credentials (Web application), set Authorized redirect URI to `{APP_URL}/auth/google/callback`.
3. In `.env` set:
   - `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`
   - `ADMIN_EMAILS` – comma-separated emails that can delete tiles (e.g. `lead@company.com,other@company.com`)
   - Ensure Redis is running and `REDIS_CLIENT` is `predis` or `phpredis` (board tiles are stored in Redis).
4. Run migrations: `php artisan migrate`.
5. Install frontend deps and build: `npm ci && npm run build`.
6. Serve: `php artisan serve` (and ensure `APP_URL` matches, e.g. `http://localhost:8000`).

## Rules (from the board)

1. **What earns a spin** – Each completed issue earns one spin. Eligible types: Feature Requests, Bugs, IDPs, Technical Debt, FRs with UX designs completed.
2. **Zapped issues** – Only zapped issues are eligible; selected by Development Leadership.
3. **How to play** – Complete a zapped issue → Place one magnet (tile) on the board → Spin the wheel → Add any bonus magnets won.

## Env reference

| Variable | Description |
|----------|-------------|
| `GOOGLE_CLIENT_ID` | Google OAuth client ID |
| `GOOGLE_CLIENT_SECRET` | Google OAuth client secret |
| `GOOGLE_REDIRECT_URI` | Optional; defaults to `APP_URL/auth/google/callback` |
| `ADMIN_EMAILS` | Comma-separated emails with delete-tile permission |

Board data is stored in Redis (keys under `dev_incentives:board:*`). Users and sessions use the default DB (SQLite/MySQL).
