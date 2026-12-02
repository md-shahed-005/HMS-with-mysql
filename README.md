# Core Foundation

A ready-made **multi-client (SaaS-style) Laravel 13 admin starter**. Many companies ("clients") share one installation, and each client only ever sees its own users, roles and activity. One **super client** (the platform owner) can monitor and manage every client.

It also gives you login, roles and permissions per client, per-client branding (logo and primary color), an audit log, database backups, notifications, Excel/PDF export, English and Bangla (বাংলা) translations, and a versioned REST API using Sanctum tokens. Use it as the base for new business applications, then add your own features as modules on top.

---

## Table of Contents

- [Tech Stack](#tech-stack)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Running the App](#running-the-app)
- [Clients (Multi-Tenancy)](#clients-multi-tenancy)
- [Default Accounts, Roles & Permissions](#default-accounts-roles--permissions)
- [Admin Panel](#admin-panel)
- [REST API (v1)](#rest-api-v1)
- [Backups & Restore](#backups--restore)
- [Localization](#localization)
- [Reusable Building Blocks](#reusable-building-blocks)
- [Extending with Modules](#extending-with-modules)
- [Project Structure](#project-structure)
- [Testing](#testing)
- [Code Style](#code-style)
- [Deployment Notes](#deployment-notes)
- [Troubleshooting](#troubleshooting)
- [License](#license)

---

## Tech Stack

| Layer          | Technology                                                                 |
| -------------- | -------------------------------------------------------------------------- |
| Language       | PHP 8.3+ (developed on PHP 8.5)                                            |
| Framework      | Laravel 13                                                                 |
| Auth (web)     | Laravel Breeze (Blade), with required email verification                   |
| Auth (API)     | Laravel Sanctum 4 (personal access tokens)                                 |
| Authorization  | spatie/laravel-permission 8 (roles & permissions)                          |
| Audit trail    | spatie/laravel-activitylog 5                                               |
| Backups        | spatie/laravel-backup 10                                                   |
| Exports        | maatwebsite/excel 4 (XLSX), barryvdh/laravel-dompdf 3 (PDF)                |
| Frontend       | Blade, Tailwind CSS 3 (+ `@tailwindcss/forms`, a per-client `brand` color, and extra `text-2xs`/`text-3xs`/`shadow-xs`/`shadow-2xs` utilities in `tailwind.config.js`), Alpine.js 3, Vite 8 |
| Testing        | PHPUnit 12                                                                 |
| Tooling        | Laravel Pint, Laravel Pail, Laravel Boost (AI guidelines + MCP)            |

---

## Features

- **Clients (tenants)**: every user, role and activity entry belongs to a client. Data from other clients is never shown, and other clients' records answer `404`.
- **Super client**: its users can see all clients, or narrow the view to one client with the switcher in the header. Only they can manage clients and backups.
- **Client management**: the super client creates clients together with their default roles and first admin account, and can deactivate or delete them.
- **Per-client branding**: each client sets its own company profile, logo and primary color. The whole admin panel takes on that color.
- **Authentication**: login, password reset and password confirmation, with required email verification (Breeze). Public sign-up is turned off.
- **Account status**: users are logged out, and cannot get an API token, when their account or their client is disabled.
- **User management**: create, edit and soft-delete users within the client. You can search, filter by role and status, sort, and upload an avatar. Users cannot delete their own account.
- **Roles & permissions per client**: each client has its own roles and can create, edit and delete them. Permissions are grouped by prefix. The `super-admin` role of the super client passes every permission check.
- **Activity log**: user changes, logins (with IP and user agent), branding changes and backups are recorded under the client they concern. The log can be filtered by log name and searched.
- **Settings**: the client settings page edits the client's profile and branding. A cached key/value store with a `setting()` helper is still available for your own app-wide values.
- **Backups**: create a database backup from the UI, download it, and schedule it to run daily. A `backup:restore` command loads a backup back in.
- **Notifications**: in-app database notifications (for example, admins are told when a new user is created), with mark-as-read and mark-all-read.
- **Exports**: export the user list as Excel or PDF. The export uses the same filters as the list.
- **Localization**: English and Bangla. Users can switch language, and their choice is saved on their profile.
- **REST API v1**: token login and logout, a `me` endpoint, and full CRUD for users. Responses use JSON API Resources, and errors are always returned as JSON under `api/*`.
- **Module-ready**: the menu registry, the `Modules\` namespace and the seeder chain are set up so new features can be added as modules without editing core code.

---

## Requirements

- PHP **8.3+** with these extensions: `pdo_mysql` (or `pdo_sqlite`), `mbstring`, `zip`, `gd`, `xml`, `fileinfo`
- Composer 2
- Node.js 20+ and npm
- MySQL / MariaDB (recommended, and required by `backup:restore`), or SQLite for quick local use
- The `mysqldump` / `mysql` command-line tools on your `PATH` (for backups and restore)

> **Laragon users:** add Laragon's MySQL `bin` folder to `PATH` so that `mysqldump` and `mysql` can be found.

---

## Installation

```bash
# 1. Install dependencies, create .env, generate key, migrate, build assets
composer run setup

# 2. Configure your database in .env (MySQL example)
#    DB_CONNECTION=mysql
#    DB_HOST=127.0.0.1
#    DB_PORT=3306
#    DB_DATABASE=core_foundation
#    DB_USERNAME=root
#    DB_PASSWORD=

# 3. Set APP_URL to the address you open the site on (used in emails, e.g. password reset)
#    APP_URL=http://core-foundation.test      # Laragon virtual host
#    APP_URL=http://localhost:8000            # php artisan serve
#
#    (Optional) set the owner account credentials before seeding
#    ADMIN_EMAIL=you@example.com
#    ADMIN_PASSWORD=a-strong-password

# 4. Run migrations and seed the super client, its owner account, permissions and demo clients
php artisan migrate --seed

#    Upgrading a database created before multi-client support? It has to be rebuilt
#    (this DELETES all data):  php artisan migrate:fresh --seed

# 5. Make uploaded files (avatars, logos) publicly reachable
php artisan storage:link

# 6. Build the CSS/JS (again after every change to Blade classes or Tailwind config)
npm run build
```

> ⚠️ **Always rebuild the assets after changing views.** The CSS only contains the Tailwind classes it found at build time. If the build is out of date, buttons that use the client color (`bg-brand-600`, …), including **Log in** and **Save**, have no background and look invisible. Use `npm run dev` while developing so this happens automatically.

If you'd rather run each step yourself:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
```

---

## Running the App

```bash
composer run dev
```

This starts the app's development processes (web server, Vite and so on) through `php artisan dev`. Run `php artisan dev:list` to see which processes it starts.

You can also start them yourself:

```bash
php artisan serve      # http://localhost:8000
npm run dev            # Vite dev server with hot reload
php artisan queue:work # only needed if you queue jobs or notifications
```

Laragon users can open the site through its virtual host (for example `http://core-foundation.test`) without `php artisan serve`. Set `APP_URL` in `.env` to that address too, so links in emails (password reset, email verification) point to the right place. Page images such as logos and avatars always use the address you opened the site on, whatever `APP_URL` says.

After you log in, `/dashboard` sends you to the admin panel at **`/admin`**.

---

## Clients (Multi-Tenancy)

All clients share one database. Tenant-owned tables have a `client_id` column.

| Piece | What it does |
| ----- | ------------ |
| `clients` table / `App\Models\Client` | Name, contact person, email, phone, website, address, logo, primary color, timezone, `is_active`, `is_super`. Soft-deletes. |
| `App\Support\ClientContext` | Knows the client of the current request. A normal user is always locked to their own client. A super client user sees every client, or the one picked in the switcher. |
| `ResolveClientContext` middleware | Sets the context on every web request and on the protected API routes. It runs **before route model binding**, so a bound `{user}` from another client is a `404`. |
| `BelongsToClient` trait + `ClientScope` | Global scope that limits queries to the current client, and fills in `client_id` on create. Used by `User` and `Activity`. |
| Roles | spatie/laravel-permission **teams** mode with `client_id` as the team key, so every client can have its own `admin` role. `App\Models\Role` has `inClientContext()` and `forClient()` scopes. |

**Super client.** Exactly one client has `is_super = true` and is created by the seeder. Its users:

- see all clients' data, or pick one client with the **client switcher** in the header (stored in the session; on the API, send an `X-Client-Id` header),
- are the only ones who can hold the **platform permissions** `clients.manage` and `backups.manage`. `Gate::before` refuses these to everyone else, even if a role somehow has them,
- must pick a client before creating users or roles, because each new record has to belong to one client.

**Assigning roles.** Use `$user->syncClientRoles('manager')` instead of Spatie's `syncRoles()`. It looks the role up inside the user's own client. `User::roles()` is overridden to drop Spatie's "current team" filter, because a user only ever has roles of their own client.

**Branding.** Each client edits its own company profile, logo and primary color under **Settings**. The super client edits any client under **Clients → Edit**, or under **Settings** after picking the client in the switcher.

- **Color.** The primary color (a hex value like `#0f766e`) becomes the `brand` Tailwind color (`bg-brand-600`, `text-brand-700`, …). `App\Support\BrandPalette` turns it into a 50–950 shade scale, which the layout prints as CSS variables. The chosen color is shade 600. Invalid values are rejected by validation and never reach the CSS. Login pages use the default indigo palette from `resources/css/app.css`. To use the client color in new views, write `brand-*` classes instead of a fixed color such as `indigo-*`.
- **Logo.** PNG, JPG or WEBP, up to **2 MB**, recommended 240×60. Choosing a file only shows a preview; it is uploaded when you click **Save**. The form warns about files over 2 MB before you save, and a rejected upload is explained in a red box at the top of the page. Files are stored on the `public` disk under `storage/app/public/clients/{client id}/`, and a new logo replaces and deletes the old one. They're served from `/storage/...`, so `php artisan storage:link` is required.

---

## Default Accounts, Roles & Permissions

### Seeded accounts

| Account | Email | Password | Client | Role |
| ------- | ----- | -------- | ------ | ---- |
| Platform owner | `ADMIN_EMAIL` (default `admin@example.com`) | `ADMIN_PASSWORD` (default `ChangeMe!123`) | Super client (named after `APP_NAME`) | `super-admin` |
| Demo client admin* | `admin@acme.test` | `password` | Acme Corporation | `admin` |
| Demo client admin* | `admin@globex.test` | `password` | Globex Limited | `admin` |

\* Only outside production. Each demo client also gets 10 demo users with the `manager` or `user` role.

> ⚠️ **Change the default password straight away**, or set `ADMIN_EMAIL` and `ADMIN_PASSWORD` before seeding in production.

### Default roles (created for every client)

| Role          | Permissions                                                                   |
| ------------- | ----------------------------------------------------------------------------- |
| `super-admin` | Super client only. Passes every permission check (via `Gate::before`). Cannot be edited or deleted. |
| `admin`       | Every permission the client may hold (the super client's admin also gets the platform permissions) |
| `manager`     | `users.view`, `users.create`, `users.update`, `users.export`, `activity.view` |
| `user`        | None (can log in and manage their own profile)                                |

After they're created, the roles belong to the client, which can edit or delete them. Re-seeding never overwrites a client's changes. A role cannot be deleted while users are still assigned to it.

### Core permissions

```
users.view   users.create   users.update   users.delete   users.export
roles.manage
activity.view
settings.manage
backups.manage   clients.manage        (platform permissions: super client only)
```

These are defined in `app/Support/PermissionCatalog.php`, along with the default roles. Re-run the permission seeder after you add new permissions:

```bash
php artisan db:seed --class=RolesAndPermissionsSeeder
```

---

## Admin Panel

Every admin route is under `/admin` and uses the `auth`, `verified` and `active` middleware. The sidebar only shows the sections the current user has permission to see.

| Section       | URL                     | Permission        |
| ------------- | ----------------------- | ----------------- |
| Dashboard     | `/admin`                | –                 |
| Users         | `/admin/users`          | `users.*`         |
| User export   | `/admin/users/export/{xlsx\|pdf}` | `users.export` |
| Roles         | `/admin/roles`          | `roles.manage`    |
| Clients       | `/admin/clients`        | `clients.manage` (super client) |
| Client switcher | `POST /admin/clients/switch` | super client users |
| Activity log  | `/admin/activity`       | `activity.view`   |
| Settings (profile & branding) | `/admin/settings` | `settings.manage` |
| Backups       | `/admin/backups`        | `backups.manage` (super client) |
| Notifications | `/admin/notifications`  | – (own only)      |
| Language      | `/locale/{en\|bn}`      | –                 |

The dashboard shows the total number of users, how many are active, how many roles exist, and the 8 most recent activity entries. All of these are counted for the current client only (or every client, for a super user viewing "All clients").

**Using the client switcher (super client users):**

- The dropdown in the header (in the sidebar on phones) starts on **All clients**. Pick a client to see only its data; the choice is kept for your session. Clients → **View** does the same from the client list.
- If you switch while on a record page, such as editing a user, you're taken to the dashboard, because that record belongs to the previous client.
- In **All clients** mode, *New user* and *New role* send you back with "Select a client in the client switcher first."
- Normal client users see their client's name in the header instead of the switcher.

**Forms.** If a form is rejected, a red box at the top of the page lists every problem, and each message also appears next to its field.

---

## REST API (v1)

Base URL: `/api/v1`. Every response is JSON, including validation errors and exceptions.

### Authentication

```http
POST /api/v1/auth/login
Content-Type: application/json

{ "email": "admin@example.com", "password": "ChangeMe!123", "device": "my-laptop" }
```

```json
{
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxx",
  "user": { "id": 1, "name": "Super Admin", "email": "admin@example.com", "roles": ["super-admin"], "...": "..." }
}
```

Login is limited to **6 attempts per minute**. Inactive accounts, and accounts of inactive clients, are rejected. Send the token on every later request:

```http
Authorization: Bearer 1|xxxxxxxxxxxxxxxxxxxxxxxx
Accept: application/json
X-Client-Id: 3        # optional, super client users only: limit the request to one client
```

Each user only sees users of their own client. Super client users see every client unless they send `X-Client-Id`, and they must send it to create users.

### Endpoints

| Method      | Endpoint              | Description                         | Permission     |
| ----------- | --------------------- | ----------------------------------- | -------------- |
| `POST`      | `/auth/login`         | Get a token                         | public         |
| `POST`      | `/auth/logout`        | Revoke the current token            | authenticated  |
| `GET`       | `/me`                 | Get the current user                | authenticated  |
| `GET`       | `/users`              | List users (paginated)              | `users.view`   |
| `GET`       | `/users/{id}`         | Get one user                        | `users.view`   |
| `POST`      | `/users`              | Create a user (`name`, `email`, `password`, `role`) | `users.create` |
| `PUT/PATCH` | `/users/{id}`         | Update `name`, `email`, `is_active` | `users.update` |
| `DELETE`    | `/users/{id}`         | Soft-delete a user                  | `users.delete` |

Query parameters for `GET /users`:

- `q`: search by name, email or phone
- `sort`: one of `id`, `name`, `email`, `created_at`
- `dir`: `asc` or `desc`
- `per_page`: up to 100 (default 15)

### User resource

```json
{
  "id": 1,
  "client_id": 1,
  "name": "Super Admin",
  "email": "admin@example.com",
  "phone": null,
  "avatar": "https://ui-avatars.com/api/?...",
  "locale": "en",
  "is_active": true,
  "roles": ["super-admin"],
  "created_at": "2026-10-04T12:00:00+00:00"
}
```

---

## Backups & Restore

Backups use [spatie/laravel-backup](https://spatie.be/docs/laravel-backup). They are saved on the `local` disk in a folder named after `APP_NAME`.

```bash
php artisan backup:run --only-db   # create a database backup
php artisan backup:list            # list backups
php artisan backup:clean           # delete old backups according to the retention policy
php artisan backup:monitor         # check backup health
```

**Scheduled** in `routes/console.php`:

- `backup:clean` runs every day at 01:00
- `backup:run` runs every day at 01:30

**Restore** (MySQL/MariaDB only). ⚠️ This overwrites the current database:

```bash
php artisan backup:restore 2026-11-22-01-30-00.zip          # asks for confirmation
php artisan backup:restore 2026-11-22-01-30-00.zip --force  # no confirmation
```

The command unpacks the zip, finds the `.sql` dump inside it and imports it with the `mysql` client.

---

## Localization

- Supported languages are set in `config/app.php` under `supported_locales` (`en` and `bn`).
- Admin panel text is in `lang/en/admin.php` and `lang/bn/admin.php`.
- The `SetLocale` middleware picks the language in this order: the **session**, then the **user's `locale` column**, then `APP_LOCALE`.
- To switch language, go to `/locale/{locale}`. This updates both the session and the user's profile.

To add a language, add it to `supported_locales` and create `lang/{code}/admin.php`.

> **PDF note:** dompdf cannot lay out Bangla text correctly (joined letters come out broken). If you need Bangla PDFs, switch to `mpdf/mpdf` or `spatie/browsershot`.

---

## Reusable Building Blocks

| Piece                                  | Purpose                                                                                           |
| -------------------------------------- | ------------------------------------------------------------------------------------------------- |
| `App\Models\Concerns\Searchable`       | `->search($term)` and `->sortBy($col, $dir)` scopes. Declare `$searchable` and `$sortable` on the model to use them. |
| `App\Models\Concerns\HasAttachments`   | Adds a polymorphic `attachments()` relation to any model.                                         |
| `App\Models\Attachment`                | Stores file details. Deleting the record also deletes the file from disk.                         |
| `App\Services\FileUploadService`       | `store()`, `replace()` and `attach()` for uploads. Also provides `IMAGE_RULES` and `FILE_RULES` validation presets. |
| `App\Models\Setting` / `setting()`     | Cached key/value settings: `Setting::set('key', $v)`, then `setting('key', $default)`.            |
| `App\Models\Concerns\BelongsToClient`  | Makes a model client-owned: adds the client global scope and fills in `client_id` on create.      |
| `App\Support\ClientContext`            | `scopedClientId()`, `isSuper()`, `isViewingAll()`, `canAccess($clientId)`, `brandingClient()` for the current request. |
| `App\Services\ClientProvisioner`       | `provisionRoles($client)` and `create($clientData, $adminData)` for setting up new clients.       |
| `with_permissions_team($clientId, fn)` | Runs Spatie role lookups or assignments inside another client's roles.                            |
| `App\Support\MenuRegistry`             | A singleton that modules use to add sidebar links.                                                |
| `active` middleware                    | `EnsureUserIsActive` logs out disabled users.                                                     |
| `role` / `permission` / `role_or_permission` | Spatie middleware aliases for routes.                                                       |

Example of using the shared pieces in a new model:

```php
class Invoice extends Model
{
    use BelongsToClient, Searchable, HasAttachments; // add a client_id column (foreignId('client_id')->constrained())

    protected array $searchable = ['number', 'customer_name'];
    protected array $sortable = ['id', 'number', 'created_at'];
}

// Controller
Invoice::search($request->q)->sortBy($request->sort, $request->dir)->paginate();
$files->attach($invoice, $request->file('document'));
```

---

## Extending with Modules

The base is ready for features to be added as modules:

1. **Namespace**: `Modules\` is mapped to the `Modules/` folder in `composer.json`. Create the folder when you add your first module.
2. **Menu**: register sidebar links from the module's service provider:

   ```php
   app(\App\Support\MenuRegistry::class)->add([
       'label' => 'Invoices',
       'route' => 'admin.invoices.index',
       'permission' => 'invoices.view',   // optional
       'active' => 'admin.invoices.*',    // optional, used to highlight the active link
   ]);
   ```

3. **Seeders**: `DatabaseSeeder` runs `Modules\{Name}\Database\Seeders\{Name}DatabaseSeeder` for every module listed in `config('modules.enabled')`. Add a `config/modules.php` file that returns `['enabled' => ['Invoices' => ...]]` to turn this on.
4. **Permissions**: create the module's permissions in its own seeder, following the `{area}.{action}` pattern (for example `invoices.view`).
5. **Client data**: give every module table a `client_id` column and use the `BelongsToClient` trait on its models, so each client only sees its own records.

---

## Project Structure

```
app/
├── Console/Commands/RestoreBackup.php     # backup:restore
├── Exports/UsersExport.php                # Excel export (respects filters)
├── Http/
│   ├── Controllers/
│   │   ├── Admin/                         # Dashboard, Clients, Users, Roles, Activity, Settings, Backups, Notifications, Locale
│   │   ├── Api/V1/                        # AuthController, UserController
│   │   └── Auth/                          # Breeze auth controllers
│   ├── Middleware/                        # EnsureUserIsActive, SetLocale, ResolveClientContext
│   ├── Requests/                          # UserRequest, LoginRequest, ProfileUpdateRequest
│   └── Resources/UserResource.php
├── Models/                                # Client, User, Role, Activity, Setting, Attachment (+ Concerns/, Scopes/)
├── Notifications/UserCreatedNotification.php
├── Providers/AppServiceProvider.php       # Gate::before (super-admin + platform permissions), login audit, branding composer
├── Services/                              # FileUploadService, ClientProvisioner
├── Support/                               # ClientContext, PermissionCatalog, BrandPalette, MenuRegistry, helpers.php
└── View/Composers/ClientBrandingComposer.php
database/
├── migrations/                            # clients, users (+client_id, profile fields, soft deletes), permissions (teams), activity log (+client_id), notifications, settings, attachments, tokens
└── seeders/                               # DatabaseSeeder, RolesAndPermissionsSeeder
lang/{en,bn}/admin.php                     # admin translations
resources/views/admin/                     # admin panel Blade views (clients/partials/fields.blade.php = shared profile & branding form)
routes/
├── web.php                                # home, dashboard redirect, profile
├── auth.php                               # Breeze auth routes (no public sign-up)
├── admin.php                              # /admin/* and /locale/{locale}
├── api.php                                # /api/v1/*
└── console.php                            # scheduled backups
tests/Feature/                             # AdminPages, Auth, Profile, UserManagement, ClientIsolation, ClientManagement, ClientBranding, Api
tests/Unit/BrandPaletteTest.php
```

---

## Testing

The tests use PHPUnit 12, with an in-memory SQLite database by default (see `phpunit.xml`).

```bash
composer test                                   # clears config, then runs the full suite
php artisan test --compact                      # run all tests
php artisan test --compact tests/Feature/ApiTest.php
php artisan test --compact --filter=test_admin_can_create_user_with_role
```

What the tests cover (104 tests):

- **AdminPages**: every admin page opens for a client admin, and for a super admin both in "All clients" mode and while viewing one client. It also covers record edit pages, escaping of client names in the layout, and the switcher's redirect from record pages
- **Auth**: login, email verification, password reset, password confirmation, password update, and that public registration is disabled
- **UserManagement**: guests are redirected, plain users are blocked, admins can search and filter and create users, managers cannot delete, changes are recorded in the activity log, inactive users and users of inactive clients are logged out, and the Excel export downloads
- **ClientIsolation**: users, roles, activity and API results never cross clients, other clients' records answer `404`, session tampering cannot widen access, platform pages and permissions are refused to client admins, and super admins can view everything, switch clients and create users in the selected client
- **ClientManagement**: creating a client sets up its roles and first admin, logo upload on create and on edit (the old file is deleted), the 2 MB limit, validation, deactivation, users of deleted clients are signed out, and the super client cannot be switched off or deleted
- **ClientBranding**: changing color and logo, hex validation, the palette reaching the page, permission checks, and super admins editing the selected client
- **Api**: login returns a token, bad logins and inactive clients are rejected, and the users endpoint requires permission

- **BrandPalette** (unit): shade generation and the fallback for invalid colors

> If your PHP CLI has `pdo_sqlite` switched off (the default in Laragon's `php.ini`), the tests fail with *could not find driver*. Either enable `extension=pdo_sqlite` in `php.ini`, or run PHPUnit directly: `php -d extension=pdo_sqlite vendor/bin/phpunit`. `php artisan test` won't pass the `-d` flag on to PHPUnit.

---

## Code Style

The project uses [Laravel Pint](https://laravel.com/docs/pint). Run it after you change any PHP file:

```bash
vendor/bin/pint --dirty          # changed files only (needs a git repository)
vendor/bin/pint app/Models       # or pass paths explicitly
```

Coding guidelines for AI agents (Laravel Boost) are in `CLAUDE.md` and `AGENTS.md`.

---

## Deployment Notes

- Set `APP_ENV=production` and `APP_DEBUG=false`, and use a real `MAIL_*` configuration (email verification needs it).
- Set `APP_URL` to the real public address.
- Run `php artisan migrate --force` and `php artisan db:seed --force`. In production the seeder creates only the super client and its owner account, not the demo clients and users. Then create real clients under **Clients**.
- Build the assets on the server or in CI: `npm ci && npm run build`. Install the packages on the same operating system as the server, because Vite's bundler uses a native binary for each OS.
- Run `php artisan storage:link`, then `php artisan optimize`.
- **Scheduler** (needed for the daily backups):
  - Linux cron: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
  - Windows Task Scheduler, every minute: `php.exe C:\path\to\app\artisan schedule:run`
- Make sure `mysqldump` and `mysql` are on the server's `PATH`. You can also set an off-site backup disk (such as `s3`) in `config/backup.php`.
- Run a queue worker (`php artisan queue:work`) if you make notifications or exports queued.

---

## Troubleshooting

| Symptom | Cause | Fix |
| ------- | ----- | --- |
| **Log in / Save buttons are invisible**, selected text turns white, colors missing | The compiled CSS is older than the views, so `brand-*` classes don't exist yet | `npm run build` (or keep `npm run dev` running), then hard-refresh the browser (Ctrl+F5) |
| `npm run build` fails with *Cannot find native binding* or *'vite' is not recognized* | `node_modules` was installed on another OS (e.g. copied from a Mac) | `npm install` on this machine, then `npm run build` |
| Uploaded **logo or avatar doesn't appear** | `public/storage` link missing, or the file was never saved | `php artisan storage:link`. Remember to click **Save** after choosing a file, and check the red error box (PNG/JPG/WEBP, max 2 MB) |
| Links in emails point to the wrong host | `APP_URL` doesn't match the address you use | Set `APP_URL` in `.env` (e.g. `http://core-foundation.test`), then `php artisan config:clear` |
| A super user sees **"Select a client in the client switcher first"** | Creating users or roles while viewing *All clients* | Pick a client in the header switcher first |
| A client's users are sent back to login with *Your organization account is disabled* | The client is deactivated or deleted | Re-activate it under **Clients → Edit** (super client) |
| Tests fail with *could not find driver* | `pdo_sqlite` is disabled in the PHP CLI | See [Testing](#testing) |
| Errors after pulling multi-client changes into an old database | The old schema has no `client_id` columns | `php artisan migrate:fresh --seed` (**deletes all data**) |

---

## License

Open-source software licensed under the [MIT license](https://opensource.org/licenses/MIT).
