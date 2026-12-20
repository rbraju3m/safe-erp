# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Laravel 8 back-office ("Safe Organization" ERP) for tracking members, deposits, expenses, bank profit/expense, investments, files, and galleries. MySQL, Blade views. `composer.json` says PHP ^7.4|^8.0, but the locked `vendor/` requires **PHP ≥ 8.4.1** (`vendor/composer/platform_check.php`), so run artisan and php-fpm on 8.4+. Not an API-first app — most routes render server-side Blade under an authenticated admin dashboard.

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

Setup notes: copy `.env-sample` to `.env`, create MySQL DB matching `DB_DATABASE`, and manually create `public/uploads/{bank,expense,file,gallery,investment,member}` if missing — controllers write images there via `intervention/image` at 600×400. `public/uploads/` is gitignored, so on every machine also add `public/uploads/member/default.png`: it's the avatar fallback the dashboard (`resources/views/backend/admin/index.blade.php`) uses for missing member photos. Make `storage/`, `bootstrap/cache/` and `public/uploads/` writable by the php-fpm user (`www-data`).

Local site: `http://safe.test`, served by nginx (`/etc/nginx/sites-available/safe`, root `public/`, `php8.5-fpm.sock`) with `127.0.0.1 safe.test` in `/etc/hosts` and `APP_URL=http://safe.test` in `.env`.

## Architecture

### Modular layout (`artem-schander/l5-modular`)

The app is organized as self-contained modules under `app/Modules/{ModuleName}/`. Current modules: **Account, Bank, Deposit, Expense, File, Gallery, Guide, User, Web**. Guide is the Admin-only in-app user guide (`admin.guide.index`, `?lang=en|bn`, remembered in the session). It has an English (`guide/_en.blade.php`) and a Bangla (`guide/_bn.blade.php`) version with the same section ids; when a screen or workflow changes, update both. Each module owns:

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

Per-module routing convention: `routes/web.php` in each module is a group wrapper that `include`s finer-grained route files (e.g. `bank.php`, `profit-sharing.php`) inside a group defining `middleware => ['web','auth']` (the Web module uses only `['web']`) and the module's `namespace`.

Each module's `routes/api.php` is intentionally an empty group. The scaffolded `Route::resource(...)` entries were removed because the `api` middleware has no auth, so they exposed controllers (including `destroy`) to anyone without logging in. Do not add routes there; put new routes in the module's `web.php` group. If an API is ever needed, give it `auth:api` (or another auth guard) explicitly. Named routes follow `admin.{module}.{action}` (e.g. `admin.bank.index`). Root `routes/web.php` only registers `Auth::routes(['register' => false])` (public sign-up is off) and `/admin-dashboard` (`HomeController@index`).

### Soft-delete-by-status pattern

Models don't use Laravel's SoftDeletes trait. Instead every domain model has a `status` column (`active` / `inactive`). Controllers implement a three-stage lifecycle:
- `destroy($id)` → sets `status='inactive'` (appears in "inactive list")
- `rollback($id)` → sets `status='active'`
- `delete($id)` → hard-deletes the row and its uploaded image file

These three are **POST** routes inside the module's `Route::middleware('admin')` group, as are `create`/`store`/`edit`/`update` for financial modules (Bank, Deposit, Expense, Investment, Member, profit sharing). In views, render them with `@include('backend.layout.post_button', [...])`, never as `<a href>` links. `admin` is `App\Http\Middleware\EnsureUserIsAdmin` (`users.type === 'Admin'`); hiding a button in Blade is not access control. File and Gallery are intentionally open to members: anyone can add, but edit / inactive / restore are checked in the controller (the person who added it, or an Admin; `canChange()`), and their destroy / rollback / delete are POST too, with delete Admin-only.

When adding queries against these models, always filter `where('status','active')` for live data.

Two extra statuses exist for members who leave: `member.status = 'left'` and `deposite.status = 'refunded'`. "Permanent delete" of a member with any deposit or profit history does not delete: it writes a `member_exits` settlement row, marks their non-registration deposits `refunded`, marks the member `left` and removes their login. Deposits and `profit_distribute_member` rows reference `member` with `ON DELETE RESTRICT`, so history can't be wiped by deleting a member. Amounts are `DECIMAL(14,2)` and `ex_date` / `payment_date` are `DATE` columns: filter years with `whereYear('ex_date', …)`, not `LIKE` or the `expense_year` entry stamp. Models the dashboard reads use `App\Support\ClearsDashboardCache`; bulk `->update()` calls must `Cache::forget('dashboard_totals')` themselves.

### Audit fields via model `boot()`

Domain models override `boot()` to auto-populate `created_by` / `updated_by` from `Auth::user()->id` on `creating`/`updating` events (see `app/Modules/Bank/Models/Bank.php` for the canonical pattern). Do not set these manually in controllers — but do include them in `$fillable`.

### Auth model

Two `User` classes exist: `app/User.php` (referenced by `config/auth.php`) and `app/Modules/User/Models/User.php`. New code should reference the module version where possible; check `config/auth.php` before changing either.

### Storage

- Local uploads: `public/uploads/{module}/` — image transforms via `intervention/image`.
- Remote: `r2` disk (Cloudflare R2, S3-compatible) configured in `config/filesystems.php`. `spatie/laravel-backup` writes weekly backups to this disk (Sundays 02:00 via `App\Console\Kernel`).

### Accounts and the ledger

The Account module holds `accounts` (Bank / Cash / FDR, each with `opening_balance` at the end of `opening_date`) and `account_transfers`. Every money record (deposit, expense, bank entry, investment, member exit) has a nullable `account_id`; new entries must choose one (`resources/views/backend/layout/account_select.blade.php`). `App\Modules\Account\Services\Ledger` is the single definition of money in/out per account: balances, statements, unassigned-record checks and `netCash()` (the overall balance) all come from it, so add any new kind of money movement there. Categories: `expense.category` (Operating | Member Payout) and `bankprofitexpense.category` (`BankRequest::CATEGORIES`); profit sharing counts only Bank Interest, Investment Return and Other Income, and Operating expenses. Reconciliation (`ReconcileController`, `account_reconciliations`): an admin enters a statement balance for a date, and the page compares it with `Ledger::balanceAt()`. The book balance is never stored. The same page bulk-links unlinked records to the account with `Ledger::linkUnassigned()`, which only fills a null `account_id`. `admin.bank.bulk` enters many bank rows for one account at once, rejecting duplicates unless "allow duplicates" is ticked.

### Dashboard

`HomeController@index` (`?from=&to=` period filter) and the transactions report (`admin.report.transactions`, Account module) read every money figure from `App\Modules\Account\Services\FinanceSummary`. It turns each record into categorized movements (`FinanceSummary::CATEGORIES`; transfers between accounts are excluded). A member exit's 50% profit deduction is shown gross: it appears in Leave Fees and in the same amount in Member Withdrawals, so the balance is unaffected, and builds period summaries (opening + deposits + income − expenses − paid out = closing) and monthly/yearly series from them. Its sum up to today equals `Ledger::netCash()`. Add a new kind of money record to both `FinanceSummary::build()` and `Ledger::sources()`. The movements are cached under `dashboard_totals` (version 4, 300 s), and the `ClearsDashboardCache` trait drops that key on save. Charts use Chart.js 4 from `public/backend/js/chartjs4/`, loaded only on the dashboard. The Chart.js 1.x in `backend.layout.js` is unused.

## Conventions to preserve when editing

- New feature = new module under `app/Modules/`, with its own routes/views/models/requests. Do not add to `app/Http/Controllers/` unless it's truly cross-cutting (currently just `HomeController` and auth scaffolding).
- Use `View::make("{Module}::…")` namespaced view references, never raw paths.
- Route files inside a module must be `include`d from that module's `routes/web.php` group so middleware and namespace apply.
- Wrap create/update/destroy DB writes in `DB::beginTransaction()` / `commit` / `rollback` and use `Session::flash('message'|'danger', …)` for user feedback — this matches every existing controller.
- Layout: `body.fixed` keeps the header and left menu in place while the page scrolls (AdminLTE + slimScroll). Site-wide fixes for that and for phone screens (header title, page buttons, sideways-scrolling tables, inline forms, Select2) live in `public/backend/css/safe.css`, loaded after AdminLTE by `master.blade.php`; put new layout or mobile CSS there rather than in `AdminLTE.css`. `public/backend/js/safe.js` (also loaded by `master.blade.php`) adds a "Swipe sideways to see more" note to any table box wider than a phone screen. To show a list as one card per row on phones instead, add `table-cards` to the table and mark cells `card-head` / `data-label="…"` / `card-strong` / `card-hide` / `card-actions` (classes in `safe.css`; see the member and deposit lists). Check new screens at about 390 px wide.
- Image fallbacks: an `<img onerror>` that swaps in a default image must start with `this.onerror=null;`. Without it, a missing default makes the browser retry forever and the page never finishes loading.
- Image uploads: use `Image::make($file)->resize(600, 400)->save(public_path('uploads/{module}/'.$name))`, delete the previous file on update.
