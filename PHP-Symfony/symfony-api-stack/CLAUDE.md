# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Infrastructure-first boilerplate for **Symfony 7 / API Platform 3** APIs. The repo provides a production-ready Docker stack; application code (`src/`, `config/`, `public/`, etc.) is scaffolded on top of it.

**Stack:** PHP 8.3-FPM · Nginx · PostgreSQL 16 · Redis 7 · RabbitMQ 3 · Symfony Messenger (async)

## Common Commands

All commands run via `make`. Run `make help` for the full list.

```bash
make init              # First-time setup: build → up → migrate → cache:clear
make up                # Start all services (background)
make down              # Stop containers (data preserved)
make down-v            # Stop + delete volumes (full reset, data lost)
make bash              # Shell into PHP container
make console CMD="..." # Run any bin/console command
```

**Database & migrations:**
```bash
make migrate           # doctrine:migrations:diff + migrate
make migrate-run       # Run existing migrations only
make schema-validate   # Validate Doctrine schema
make fixtures          # Load fixtures (resets DB)
```

**Tests & quality:**
```bash
make test                         # PHPUnit suite
make test-coverage                # HTML coverage report → var/coverage/
make lint                         # php-cs-fixer (requires composer lint script)
make analyse                      # PHPStan (requires composer analyse script)
```

**Messenger:**
```bash
make consume           # Start consumer manually (foreground, async transport)
make messenger-stats   # Queue statistics
```

**Logs:**
```bash
make logs              # All services
make logs-php          # PHP-FPM only
make logs-nginx        # Nginx only
make logs-consumer     # Messenger consumer only
```

## Architecture

### Docker Services

| Service | Purpose | Dev port |
|---------|---------|----------|
| `php` | PHP 8.3-FPM (app runtime) | 9000 (internal) |
| `nginx` | Reverse proxy → PHP-FPM | `NGINX_HTTP_PORT` (default 80) |
| `postgres` | PostgreSQL 16 | `POSTGRES_PORT` (default 5432) |
| `redis` | Cache & sessions | `REDIS_PORT` (default 6379) |
| `rabbitmq` | Message broker | 5672 / UI: `RABBITMQ_UI_PORT` (default 15672) |
| `consumer` | Dedicated Messenger worker | — |

`docker-compose.yml` = production config. `docker-compose.override.yml` = dev overrides (bind-mounts, exposed ports, `APP_DEBUG=1`).

### Multi-stage Dockerfile

- **`builder` stage** (dev): includes Composer, all PHP extensions compiled
- **`prod` stage** (production): runtime only, no build tools, optimized autoloader

### Async Processing

RabbitMQ is the transport for Symfony Messenger. The `consumer` container runs `messenger:consume async` with a 1-hour time limit (prevents memory leaks via automatic restart). Dispatch messages to the `async` transport to route them there.

### PHP Configuration

- `docker/php/php.ini` — production (OPcache timestamps off, errors off, `expose_php=Off`)
- `docker/php/php.dev.ini` — dev overrides (OPcache timestamps on, `display_errors=On`, optional Xdebug on port 9003)
- Timezone: `Europe/Paris`; `memory_limit=256M`; `max_execution_time=30s`

### Nginx

- Serves `/var/www/html/public/` only; all requests → `index.php` (Symfony front controller)
- Static assets: 1-year cache + `immutable` header
- Non-`index.php` files return 404; `.env`/`.git`/`.ht*` blocked

## Environment Variables

Copy `.env.docker` to `.env` (`make init` does this automatically). Key variables:

```
APP_ENV=dev
APP_SECRET=change_me_in_production
POSTGRES_DB=app
POSTGRES_USER=app
POSTGRES_PASSWORD=app_secret
RABBITMQ_USER=app
RABBITMQ_PASSWORD=app_secret
NGINX_HTTP_PORT=80
```

Never commit `.env` with real secrets; `.env` is git-ignored.

## Scaffolding Application Code

The `src/`, `config/`, `public/`, `bin/` directories are **not present** — this is intentional. To add a Symfony 7 + API Platform 3 application:

```bash
# Inside the PHP container after make up
make bash
composer create-project symfony/skeleton . --no-interaction
composer require api
```

Then add API Platform entities with `#[ApiResource]`, configure `config/packages/doctrine.yaml` for the PostgreSQL DSN, and run `make migrate`.
