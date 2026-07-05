# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Laravel 8 back-office ("Safe Organization" ERP) for tracking members, deposits, expenses, bank profit/expense, investments, files, and galleries. PHP ^7.4|^8.0, MySQL, Blade views. Not an API-first app — most routes render server-side Blade under an authenticated admin dashboard.

## Common commands

Backend:
- `composer install` — install PHP deps
- `php artisan serve` — dev server (or serve via Apache/nginx at project root; `.htaccess` present)
- `php artisan migrate` — apply migrations from `database/migrations/`
- `php artisan key:generate` — first-time setup
- `php artisan schedule:run` — trigger scheduled tasks (weekly R2 backup via `spatie/laravel-backup`)
- `php artisan backup:run` / `backup:clean` — manual backup / cleanup
- `vendor/bin/phpunit` — full test suite
- `vendor/bin/phpunit --filter TestName` — single test
- `vendor/bin/phpunit --testsuite Feature` (or `Unit`) — one suite

Frontend (Laravel Mix / webpack):
- `npm run dev` / `npm run watch` — dev build
- `npm run prod` — production build
- Entry points: `resources/js/app.js` → `public/js`, `resources/sass/app.scss` → `public/css`

Setup notes: copy `.env-sample` to `.env`, create MySQL DB matching `DB_DATABASE`, and manually create `public/uploads/{bank,expense,file,gallery,investment,member}` if missing — controllers write images there via `intervention/image` at 600×400.

## Architecture

### Modular layout (`artem-schander/l5-modular`)

The app is organized as self-contained modules under `app/Modules/{ModuleName}/`. Current modules: **Bank, Deposit, Expense, File, Gallery, User, Web**. Each module owns:

```
app/Modules/{Name}/
  Controllers/    routes/         Views/ (Blade)
  Models/         Translations/   Requests/ (FormRequests)
  helper.php      (auto-included)
```

`ModuleServiceProvider` (vendor package, registered in `config/app.php`) boots each module by:
- Including `routes/web.php` and `routes/api.php` from every module directory (no manual registration in `routes/web.php`).
- Loading views under a per-module namespace: reference as `Module::view.subview`, e.g. `view('Bank::bank.index')`.
- Loading translations under the module namespace.
- Auto-`include_once`ing `helper.php`.

To disable specific modules, set `modules.enable` in a `config/modules.php` file (not present by default — all directories under `app/Modules/` load).

Per-module routing convention: `routes/web.php` in each module is a group wrapper that `include`s finer-grained route files (e.g. `bank.php`, `profit-sharing.php`) inside a group defining `middleware => ['web','auth']` and the module's `namespace`. Named routes follow `admin.{module}.{action}` (e.g. `admin.bank.index`). Root `routes/web.php` only registers `Auth::routes()` and `/admin-dashboard` (`HomeController@index`).

### Soft-delete-by-status pattern

Models don't use Laravel's SoftDeletes trait. Instead every domain model has a `status` column (`active` / `inactive`). Controllers implement a three-stage lifecycle:
- `destroy($id)` → sets `status='inactive'` (appears in "inactive list")
- `rollback($id)` → sets `status='active'`
- `delete($id)` → hard-deletes the row and its uploaded image file

When adding queries against these models, always filter `where('status','active')` for live data.

### Audit fields via model `boot()`

Domain models override `boot()` to auto-populate `created_by` / `updated_by` from `Auth::user()->id` on `creating`/`updating` events (see `app/Modules/Bank/Models/Bank.php` for the canonical pattern). Do not set these manually in controllers — but do include them in `$fillable`.

### Auth model

Two `User` classes exist: `app/User.php` (referenced by `config/auth.php`) and `app/Modules/User/Models/User.php`. New code should reference the module version where possible; check `config/auth.php` before changing either.

### Storage

- Local uploads: `public/uploads/{module}/` — image transforms via `intervention/image`.
- Remote: `r2` disk (Cloudflare R2, S3-compatible) configured in `config/filesystems.php`. `spatie/laravel-backup` writes weekly backups to this disk (Sundays 02:00 via `App\Console\Kernel`).

### Dashboard

`HomeController@index` caches aggregate totals (`Cache::remember('dashboard_totals', 300, …)`) — member/deposit/expense/investment/bank sums. When adding new dashboard metrics, add them inside the cached closure or bust the `dashboard_totals` key.

## Conventions to preserve when editing

- New feature = new module under `app/Modules/`, with its own routes/views/models/requests. Do not add to `app/Http/Controllers/` unless it's truly cross-cutting (currently just `HomeController` and auth scaffolding).
- Use `View::make("{Module}::…")` namespaced view references, never raw paths.
- Route files inside a module must be `include`d from that module's `routes/web.php` group so middleware and namespace apply.
- Wrap create/update/destroy DB writes in `DB::beginTransaction()` / `commit` / `rollback` and use `Session::flash('message'|'danger', …)` for user feedback — this matches every existing controller.
- Image uploads: use `Image::make($file)->resize(600, 400)->save(public_path('uploads/{module}/'.$name))`, delete the previous file on update.
