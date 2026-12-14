# HelpConnect — Initial Project Inspection

## 1. Runtime & Toolchain
- **PHP**: `8.2.12` (`C:\xampp\php\php.exe`)
- **Framework**: `laravel/framework` `^12.0`
- **Database Server**: XAMPP MySQL / MariaDB (`10.4.32-MariaDB` on `127.0.0.1:3306`, schema `helpconnect`, `utf8mb4_unicode_ci`)
- **Testing**: `pestphp/pest` `^3.8`, `pestphp/pest-plugin-laravel` `^3.2`

## 2. Initial Folder Structure (Pre-Modification Baseline)
- `app/Http/Controllers/Controller.php` — Base controller
- `app/Models/User.php` — Default authenticatable Eloquent model
- `app/Providers/AppServiceProvider.php` — Default service provider
- `bootstrap/app.php`, `bootstrap/providers.php` — Laravel 12 application bootstrap
- `config/` — `app.php`, `auth.php`, `cache.php`, `database.php`, `filesystems.php`, `logging.php`, `mail.php`, `queue.php`, `services.php`, `session.php`
- `database/factories/UserFactory.php` — Default user factory
- `database/migrations/` — `0001_01_01_000000_create_users_table.php`, `0001_01_01_000001_create_cache_table.php`, `0001_01_01_000002_create_jobs_table.php`
- `database/seeders/DatabaseSeeder.php` — Default seeder
- `resources/views/welcome.blade.php`, `resources/css/app.css`, `resources/js/app.js`, `resources/js/bootstrap.js`
- `routes/web.php`, `routes/console.php`
- `tests/` — `Pest.php`, `TestCase.php`, `Feature/ExampleTest.php`, `Unit/ExampleTest.php`

## 3. Installed Dependencies

### Composer (`composer.json`)
- **Production (`require`)**:
  - `php`: `^8.2`
  - `laravel/framework`: `^12.0`
  - `laravel/tinker`: `^2.10.1`
- **Development (`require-dev`)**:
  - `fakerphp/faker`: `^1.23`
  - `laravel/boost`: `^2.2`
  - `laravel/pail`: `^1.2.2`
  - `laravel/pint`: `^1.24`
  - `laravel/sail`: `^1.41`
  - `mockery/mockery`: `^1.6`
  - `nunomaduro/collision`: `^8.6`
  - `pestphp/pest`: `^3.8`
  - `pestphp/pest-plugin-laravel`: `^3.2`

### NPM (`package.json`)
- `axios`: `^1.11.0`
- `concurrently`: `^9.0.1`
- `laravel-vite-plugin`: `^2.0.0`
- `vite`: `^7.0.7`
- `@tailwindcss/vite` / `tailwindcss`: `^4.0.0` *(replaced at the Blade/UI layer with Bootstrap 5.3 + Bootstrap Icons via Blade layout `resources/views/layouts/app.blade.php`; no React, Vue, or Node.js backend services introduced)*.
