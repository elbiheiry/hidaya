<p align="center"><img src="https://laravel.com/assets/img/components/logo-laravel.svg"></p>

<p align="center">
<a href="https://travis-ci.org/laravel/framework"><img src="https://travis-ci.org/laravel/framework.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://poser.pugx.org/laravel/framework/d/total.svg" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://poser.pugx.org/laravel/framework/v/stable.svg" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://poser.pugx.org/laravel/framework/license.svg" alt="License"></a>
</p>

## About Laravel

### Libya branch deployment

The `libya` branch retains phone-number login, DigiMatrix/Connex subscription
checks and token expiry, checkout/SMS and notification callbacks, 30-day guest
behavior, Libya push targets, CORS configuration, app version responses, and the
database connection-limit handling described below.
The merged home response adds `quranPdfUrl` while continuing to use DigiMatrix
for `is_plan_purchase`. The new master `is_subscribed_before` field is deferred
until a reliable Libya carrier subscription-history source is confirmed;
app-store purchase records must not be treated as Libya carrier history.

New `/app` deep links and the well-known Apple association endpoint are enabled
using master's main Hidaya app identifiers and store links, as explicitly chosen
for this merge. Existing Libya-specific API association endpoints are unchanged.
These new links do not target the Libya app.

After backing up the database, deploy using the existing Libya environment:

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan verses:populate-search-fields
php artisan optimize:clear
php artisan optimize
php artisan queue:restart
```

The new Quran search requires the verse search columns, MySQL FULLTEXT indexes,
and populated search fields. The merge retains Libya's public storage link;
verify that its target matches the deployment. Libya's valid dependency lockfile
is retained rather than replacing its deployed dependency versions with master's.

With development dependencies installed, run the isolated regressions:

```sh
php vendor/bin/phpunit --bootstrap vendor/autoload.php tests/Unit
```

The Libya merge tests use in-memory SQLite, a process-isolated DigiMatrix test
double, and fake radio HTTP requests. They do not contact carriers, send SMS,
or modify deployment data. Carrier-backed staging checks are still required
before production deployment.

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel attempts to take the pain out of development by easing common tasks used in the majority of web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, yet powerful, providing tools needed for large, robust applications. A superb combination of simplicity, elegance, and innovation give you tools you need to build any application with which you are tasked.

## MySQL connection exhaustion during API login

MySQL error 1040 (`Too many connections`) means the database server has
reached its connection limit; error 1203 indicates a per-user connection limit.
API request-log writes are best-effort and warn in the application log if they
fail. Passwords, authentication tokens, and OTPs are excluded from new API
request-log records. If login itself cannot acquire a connection, the API
returns HTTP 503 rather than exposing SQL and request data. This does not
restore database capacity.

On the affected database server, have an administrator inspect:

```sql
SHOW GLOBAL VARIABLES WHERE Variable_name IN
    ('max_connections', 'max_user_connections', 'wait_timeout');
SHOW GLOBAL STATUS WHERE Variable_name IN
    ('Threads_connected', 'Threads_running', 'Max_used_connections',
     'Connection_errors_max_connections');
SHOW FULL PROCESSLIST;
```

Identify which applications, PHP-FPM pools, queue workers, or scheduled jobs
are consuming connections. Investigate long-running queries/transactions and
overlapping jobs, and size their total concurrency against the database's
available connection budget (including other applications). Release only
confirmed abandoned sessions; do not indiscriminately kill connections.
Increase connection limits only after checking server memory and workload,
with the hosting provider/DBA if this is a shared database. Changing Laravel's
configuration cache or skipping API logging alone will not fix saturation.

Use `APP_DEBUG=false` in production. If the password shown in an error report
is real, rotate it and restrict/remove historical request logs containing
credentials according to your retention policy. Existing log rows are not
modified by this change.

## Learning Laravel

Laravel has the most extensive and thorough documentation and video tutorial library of any modern web application framework. The [Laravel documentation](https://laravel.com/docs) is thorough, complete, and makes it a breeze to get started learning the framework.

If you're not in the mood to read, [Laracasts](https://laracasts.com) contains over 900 video tutorials on a range of topics including Laravel, modern PHP, unit testing, JavaScript, and more. Boost the skill level of yourself and your entire team by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for helping fund on-going Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](http://patreon.com/taylorotwell):

- **[Vehikl](http://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[British Software Development](https://www.britishsoftware.co)**
- **[Styde](https://styde.net)**
- [Fragrantica](https://www.fragrantica.com)
- [SOFTonSOFA](https://softonsofa.com/)

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](http://laravel.com/docs/contributions).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell at taylor@laravel.com. All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](http://opensource.org/licenses/MIT).
