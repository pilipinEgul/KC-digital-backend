# KC Platform — Backend API (Laravel 11 modular monolith)

This directory is an **architecture overlay**. It contains the KC-specific code
(modules, security layer, migrations, config) that sits on top of a standard
Laravel 11 skeleton. The generic framework files (`artisan`, `public/index.php`,
the full `config/` and `vendor/` trees) are intentionally not committed — they
are produced by Composer.

## Why an overlay

Committing the whole Laravel skeleton adds thousands of framework files that
never change. Instead we track only what we author, and reconstruct the rest
deterministically from `composer.json`.

## Bootstrap (first-time setup)

> This exact sequence has been run and verified on this machine (Laravel 11.55,
> PHP 8.2). The signed round-trip and full test suite pass — see "Verified"
> below.

```bash
cd backend

# 1. Generate the Laravel skeleton into a temp dir, then merge the parts this
#    overlay does not already provide (our files always win).
composer create-project laravel/laravel:^11.0 .laravel-skeleton --no-interaction
rm -rf .laravel-skeleton/vendor .laravel-skeleton/composer.lock
#   Linux/macOS:
rsync -a --ignore-existing .laravel-skeleton/ ./
#   Windows (Git Bash) — cp -n is no-clobber:
#   for i in artisan app bootstrap config database public resources routes storage tests \
#            phpunit.xml .editorconfig .env .env.example package.json vite.config.js; do
#     cp -rn ".laravel-skeleton/$i" ./; done
rm -rf .laravel-skeleton

# 2. Resolve our full dependency set (Sanctum, Horizon, Tinker, spatie, …).
#    On Windows, Horizon's ext-pcntl/ext-posix are Unix-only — ignore them
#    locally (production runs Horizon in the Linux container, where they exist):
composer update --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix
#    Linux/macOS after a lock exists: composer install

# 3. Environment.
cp .env.example .env      # or keep the skeleton's .env; both target SQLite by default
php artisan key:generate

# 4. Publish vendor migrations/config.
php artisan vendor:publish --tag=sanctum-migrations
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider"

# 5a. Local run WITHOUT Docker — SQLite + database cache/queue (no Redis needed):
#     .env already defaults to DB_CONNECTION=sqlite, CACHE_STORE=database.
touch database/database.sqlite
php artisan migrate --seed
php artisan serve                     # http://127.0.0.1:8000

# 5b. Production-shaped run — PostgreSQL + Redis via Docker:
#     set DB_/REDIS_ per ../docker/docker-compose.yml, then migrate --seed.
```

### Verified on this machine

```
php artisan test        # 7 passed (incl. 5 signed-request cases)
php artisan migrate:fresh --seed   # 11 migrations, seeds 3 users / 4 brands / 3 roles
```

Live HTTP round-trip (real frontend signer → running API): valid signed
`POST /api/v1/brands` → **201**, replayed nonce → **409**, tampered body → **401**.

Demo accounts (password `password`): `admin@kc.example`, `brand@kc.example`,
`creator@kc.example`.

## What this overlay provides

| Area | Path |
| --- | --- |
| Payload signature middleware | `app/Modules/Shared/Http/Middleware/VerifySignature.php` |
| Redis nonce store | `app/Modules/Shared/Security/NonceStore.php` |
| API client / secret resolver | `app/Modules/Shared/Security/ApiClientResolver.php` |
| UUID trait | `app/Modules/Shared/Concerns/HasUuid.php` |
| Reference module (full pattern) | `app/Modules/Brand/**` |
| User model (UUID + Sanctum + roles) | `app/Models/User.php` |
| Migrations | `database/migrations/**` |
| Middleware & provider wiring | `bootstrap/app.php`, `bootstrap/providers.php` |
| Argon2id hashing | `config/hashing.php` |
| Platform config | `config/kc.php` |

## Module anatomy (`Brand` as the template)

```
app/Modules/Brand/
├── Http/
│   ├── Controllers/BrandController.php   # thin; delegates to the service
│   ├── Requests/StoreBrandRequest.php    # validation (Form Request)
│   └── Resources/BrandResource.php       # API Resource (output shape)
├── Models/Brand.php                      # UUID + SoftDeletes + factory
├── Policies/BrandPolicy.php              # RBAC authorization
├── Providers/BrandServiceProvider.php    # bindings + policy + routes
├── Repositories/                         # interface + Eloquent impl
├── Routes/api.php                        # versioned resource routes
└── Services/BrandService.php             # business rules + transactions
```

Copy this shape for `Creator`, `Admin`, `Academy`, `Partner`, `Notification`.

## Signature contract

Every sensitive request must send `X-API-Key`, `X-Timestamp`, `X-Nonce`,
`X-Signature`. The signature is:

```
canonical = METHOD \n PATH \n TIMESTAMP \n NONCE \n RAW_BODY
X-Signature = hex( HMAC_SHA256(canonical, client_secret) )
```

The frontend implements the matching signer in
`apps/web/src/lib/server/signed-request.ts` (server-only). See
`../docs/api/signature.md`.

## Quality gates

```bash
composer lint      # Laravel Pint (PSR-12)
composer analyse   # PHPStan / Larastan
composer test      # PHPUnit
```
