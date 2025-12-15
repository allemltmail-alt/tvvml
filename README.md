# Grand Palace Booking System (Monorepo)

This repository bootstraps the **Grand Palace** booking system as a monorepo with separate runtimes for the web frontend, API, and realtime WebSocket server.

## Repo structure

- `frontend/` — Alpine.js SPA powered by **Vite** + **Tailwind CSS**
- `api/` — **Laravel 10** PHP backend
- `realtime/` — Node.js WebSocket server (using `ws`)
- `docker/` — shared Docker/Nginx configuration

## Prerequisites

- Docker + Docker Compose

## Environment configuration

Copy example environment files and update values as needed:

```bash
cp .env.example .env
cp api/.env.example api/.env
cp frontend/.env.example frontend/.env
cp realtime/.env.example realtime/.env
```

Required secrets (placeholders provided in the examples):

- Database credentials: `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`
- Mailer: `MAIL_*`
- SBP integration keys: `SBP_PUBLIC_KEY`, `SBP_PRIVATE_KEY`
- JWT signing secret: `JWT_SECRET`

## Bootstrapping / running locally

Start everything:

```bash
docker compose up --build
```

### Services & ports

- API (Nginx → PHP-FPM): http://localhost:8080
  - Health endpoint: http://localhost:8080/api/health
- Frontend (Vite dev server + Tailwind build): http://localhost:5173
- Realtime (WebSocket): `ws://localhost:6001/ws`
  - Health endpoint: http://localhost:6001/health
- MySQL: localhost:3306

### How services interact

- `nginx` serves the Laravel app from `api/public` and forwards PHP requests to the `php` (PHP-FPM) container.
- `php` runs Laravel (and will run `composer install` on first boot if `api/vendor` is missing).
- `frontend` runs the Vite dev server. Tailwind is compiled via PostCSS as part of Vite.
- `realtime` provides a standalone WebSocket endpoint for realtime features.

## Common commands

### Laravel

```bash
docker compose exec php php artisan --version
docker compose exec php php artisan migrate
```

### Frontend

```bash
cd frontend
npm install
npm run dev
npm run build
```

### Realtime server

```bash
cd realtime
npm install
npm run dev
```

## Code style

Shared formatting/linting config is provided at the repo root:

- `.editorconfig`
- `.prettierrc.cjs`
- `.eslintrc.cjs`

Each Node project (`frontend/`, `realtime/`) includes `npm run lint` and `npm run format` scripts.
