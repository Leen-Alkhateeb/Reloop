<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## RELOOP setup

This Laravel application provides RELOOP's public pages, registration, OAuth hooks, marketplace, AI inspection workflow, wallet, communities, messaging and protected admin tools.

Required setup:

- Requirements: PHP 8.2+, Composer, Node.js/npm, and MySQL 8+. Copy `.env.example` to `.env`, set `APP_KEY`, `APP_URL`, and MySQL credentials. Create the configured database before migrating (for example, `CREATE DATABASE reloop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`).
- Install dependencies with `composer install` and `npm ci`, then run `php artisan key:generate`.
- Build local frontend assets with `npm run build`; page styling is bundled locally instead of fetched from the Tailwind CDN.
- Run `php artisan migrate` only against your configured development database. Never use `migrate:fresh` against real or shared data. Automated tests use the separate in-memory SQLite database configured in `phpunit.xml`; tests do not use the project MySQL database.
- Google OAuth: in Google Cloud Console, configure the OAuth consent screen, create an OAuth Client ID of type **Web application**, and add `http://127.0.0.1:8000` as an authorized JavaScript origin plus `http://127.0.0.1:8000/auth/google/callback` as an authorized redirect URI. Put the issued Client ID and Client Secret only in `.env` as `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`; set `GOOGLE_REDIRECT_URI` to that exact callback. For another host, register the exact `${APP_URL}/auth/google/callback` URI. Google sign-in is integrated but cannot be verified until valid project credentials are configured.
- Email: configure `MAIL_*` and set `ADMIN_EMAIL` to receive inspection review notifications.
- AI: the default provider is local Ollama at `http://127.0.0.1:11434` using the vision model `qwen3-vl:2b`; run `ollama pull qwen3-vl:2b` and keep Ollama running. Exact provider and model identifiers are stored on each real analysis. To use OpenAI, set `AI_PROVIDER=openai`, `AI_API_KEY`, `AI_MODEL`, and `AI_ENDPOINT` (base API URL). Failed/unavailable analyses keep the original photos for review and an authorized retry; they are not replaced with mock results.
- Language/theme: the header switcher stores Arabic/English and light/dark choices in the guest session and the signed-in user's profile. New profiles default to English/light.
- Community safety: purchase activity is private by default and becomes visible only after a user opts in; only the buyer's display name and item name are shown. Messaging requires an accepted friendship on every request.
- Payment: set `PAYMENT_PROVIDER`, `PAYMENT_PUBLIC_KEY`, and `PAYMENT_SECRET` only when an implementation/provider SDK is added. The application does not claim a real payment occurred without provider confirmation.
- Seed fictional development content with `php artisan db:seed`. Seeded demo accounts and content are for local review only; remove or disable them before deployment. For a private admin account, register with your own credentials and promote that account using `php artisan tinker`:

  ```php
  $user = App\Models\User::where('email', 'your-admin@example.com')->firstOrFail();
  $user->forceFill(['role' => 'admin', 'is_active' => true, 'email_verified_at' => now()])->save();
  ```

- Start the application with `php artisan serve`. Admins use the existing `/login` and `/logout` routes; admin pages require an active, verified account with the `admin` role. Do not commit `.env` files, credentials, or private uploads.
- Run `php artisan view:cache` and `php artisan test`.

### Admin dashboard and API

The responsive admin UI is served from `/admin/dashboard` and its related `/admin/*` pages. It uses same-origin JSON endpoints under `/api/admin/*`; requests use the existing authenticated web session and Laravel CSRF token. Every endpoint requires an authenticated, active, verified admin account. The frontend sends `Accept: application/json`, and authorization and validation are enforced on the server.

| API resource | Endpoints |
| --- | --- |
| Dashboard | `GET /api/admin/dashboard` |
| Categories | `GET/POST /api/admin/categories`, `GET/PUT/PATCH/DELETE /api/admin/categories/{id}` |
| Listings | `GET/POST /api/admin/listings`, `GET/PUT/PATCH/DELETE /api/admin/listings/{id}` |
| Hubs | `GET/POST /api/admin/hubs`, `GET/PUT/PATCH/DELETE /api/admin/hubs/{id}` |
| Rewards | `GET/POST /api/admin/rewards`, `GET/PUT/PATCH/DELETE /api/admin/rewards/{id}` |
| Inspections | `GET /api/admin/inspections`, `GET /api/admin/inspections/{id}`, `PATCH /api/admin/inspections/{id}/review` |
| Users | `GET /api/admin/users`, `PATCH /api/admin/users/{id}/role`, `PATCH /api/admin/users/{id}/active` |
| Orders and sales | `GET /api/admin/orders`, `GET /api/admin/sales` |
| Reports | `GET /api/admin/reports`, `PATCH /{id}` |
| Audited corrections | `POST /api/admin/wallet-adjustments`, `POST /api/admin/sales/{id}/adjustments` |

Pagination and search are supported on list endpoints. Wallet transactions and completed sale records are immutable; authorized corrections are appended as separate audited adjustment records. Admins can update role/access status but cannot edit personal profiles, community content, notifications, or existing wallet transactions.

Configure database, session, mail, OAuth, AI, and payment integration through the corresponding variables in `.env.example`. The test database remains isolated from those project database settings.

### Demo device photos

The repeatable demo seeder uses distinct local JPEG files in `public/images/devices/`. The photos are downloaded from Unsplash and are assigned one photo per seeded category/listing:

- Unsplash source photos are remote originals used to generate the local demo JPEG files.
- Local files: `phone.jpg`, `laptop.jpg`, `tablet.jpg`, `router.jpg`, `tv.jpg`, `monitor.jpg`, `camera.jpg`, `gaming.jpg`, `console.jpg`, `headphones.jpg`, `cables.jpg`, `accessories.jpg`, and `battery.jpg`.
- Unsplash license: https://unsplash.com/license
- The SVG illustrations remain available only as legacy fallbacks and are not used by the demo seeder.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
