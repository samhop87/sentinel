# Sentinel

Self-hosted Laravel issue monitoring for private apps. It captures grouped exceptions, keeps hourly rollups for `1h`, `24h`, and `7d` views, shows issue detail with recent events, and sends Slack or Discord webhook alerts.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan sentinel:create-admin "Your Name" "you@example.com" "password"
npm install
npm run build
php artisan serve
```

## Core routes

- `GET /login`
- `GET /projects`
- `GET /issues`
- `GET /issues/{issue}`
- `POST /ingest/events`
- `GET /settings/webhooks`

## Laravel client package

This repo includes a local Composer package at `packages/sentinel-laravel` for monitored Laravel apps.

```env
SENTINEL_ENDPOINT=https://sentinel.example.com
SENTINEL_PROJECT_KEY=sentinel_your_project_key
SENTINEL_ENVIRONMENT=production
SENTINEL_SERVICE_NAME=my-app
```

```php
use Sentinel\LaravelClient\Facades\Sentinel;

Sentinel::report($exception, [
    'tags' => ['tenant' => 'acme'],
    'context' => ['order_id' => 1234],
]);
```

The package auto-registers a reportable exception callback and listens for failed queue jobs.

## Docker deployment

Use `docker-compose.yml` to run:

- `nginx`
- `php-fpm`
- queue worker
- scheduler
- PostgreSQL
