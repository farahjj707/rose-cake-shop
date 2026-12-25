# Rosé Cake Shop

A full-stack educational e-commerce application for browsing desserts, creating custom cakes, managing carts and orders, and administering products. An intelligent assistant matches text and image features to catalog items.

![Application architecture](docs/architecture.svg)

## Features

- Product browsing, customizable cakes and shopping cart
- Account registration, login and password recovery
- Order management and administrative dashboard
- Text and image similarity recommendations
- Optional OAuth login and SMTP integration

## Technologies

PHP 8.3, MySQL, HTML, CSS, JavaScript and AJAX.

## Local setup

1. Install PHP with mysqli, curl and mbstring, and MySQL.
2. Create a local database and grant a local account permission to initialize it. Set environment variables `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`.
3. To provision an administrator, set `ADMIN_EMAIL` and `ADMIN_PASSWORD` (at least 12 characters) before first run; there is no built-in admin password.
4. Optionally configure OAuth and SMTP variables (see the environment-variable-only configuration files). Do not commit credentials.
5. Start locally:
```sh
php -S localhost:8000 -t rose_cakeshop_database_fixed_v2/cakeshop
```
Open http://localhost:8000/welcome.php. Add catalog products through the admin dashboard using images you are authorized to publish.

## Tests

Run PHP lint and `php tests/smoke.php` against an **isolated empty local test database**. The smoke test checks schema initialization, escaping, pricing and the absence of a default administrator. CI runs lint and tests against disposable MySQL. No external email, OAuth, or payment services are contacted by these tests.

## Security and limitations

This is an academic demo, not a production shop. Card payments are simulated; no real card details are requested. Rotate any previously exposed SMTP/OAuth credentials. OAuth callbacks and production hardening require deployment-specific security review. Custom cake editor files were restored from the supplied project archive; integration should be checked with a local application database.
