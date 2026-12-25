# Timefold

Laravel 13 time tracker for local WAMP development. Blade loads Tailwind from the CDN, so styling needs internet access. No Node or npm step is required.

## WAMP setup

1. Start Wampserver and select PHP 8.3.37. Start MySQL on port 3306. Enable pdo_mysql. Install Composer 2 if necessary.
2. Open http://localhost/phpmyadmin/ and select MySQL. Sign in as root with an empty password for this local installation. Under Databases, create time_tracker with utf8mb4_unicode_ci collation if it does not exist.
3. Open PowerShell and run the following from the project folder.

~~~powershell
Set-Location 'D:\wamp64\www\projects\new_projects\Laravel-Projects\time-tracker'
$env:Path = "D:\wamp64\bin\php\php8.3.37;$env:Path"
php -v
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
~~~

4. Verify these local settings in .env. Laravel explicitly uses InnoDB for MySQL to support indexes, transactions and foreign keys even when WAMP defaults to MyISAM.

~~~dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=time_tracker
DB_USERNAME=root
DB_PASSWORD=
~~~

5. Run `php artisan key:generate` only if APP_KEY is empty. Then run

~~~powershell
php artisan config:clear
php artisan migrate
php artisan serve
~~~

6. Open http://127.0.0.1:8000/register and create an account. Keep the terminal open. For Apache instead, use Wampserver's Add a Virtual Host page at http://localhost/add_vhost.php with hostname time-tracker.test and path D:/wamp64/www/projects/new_projects/Laravel-Projects/time-tracker/public. Restart WAMP DNS and Apache services and open http://time-tracker.test/register. Point Apache only at public.

## Tracking rules

Dates use Asia/Kolkata in config/app.php. Weeks begin Monday. Timers persist across reloads and sign-outs. Each account can run one timer. Pause and resume as often as needed. Save finishes either a running or paused session and excludes breaks. Only saved sessions count toward the start date, including overnight sessions. Manual entries accept one minute through 24 hours for today or an earlier date.

Reports sum completed seconds before displaying whole minutes and rounded decimal hours. The inclusive range filter affects the daily table, which lists days with completed entries. Summary cards always cover the current day, week and month.

## Profile

Open Profile to edit your name, email, optional contact number and gender. Changing your password requires your current password. Use the eye button beside a password field to show or hide the text you entered.

## Checks

Run `php artisan route:list` and `php artisan test`. Tests use in-memory SQLite and require pdo_sqlite.
