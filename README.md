# Wooperland

Wooperland is a single-repository Laravel 10 application with a Vue 3 single-page interface. Laravel remains the MVC/backend layer; the browser uses a same-origin, session-authenticated JSON API, MySQL, and Vite. The existing Laravel domain is extended in place; no external API or frontend repository is required at runtime.

## Local setup

Requirements: PHP 8.2+, Composer, Node.js 18+, and MySQL 8+.

```sh
copy .env.example .env
composer install
php artisan key:generate
npm install
```

Set the local MySQL database values in `.env`, then initialize the schema and the three playable astronomy levels:

```sh
php artisan migrate --seed
php artisan wooperland:create-admin
```

The administrator command prompts for account details and hides password input. No users, child profiles, production records, or credentials are seeded. Start Laravel and Vite in separate terminals:

```sh
php artisan serve
npm run dev
```

Visit `http://127.0.0.1:8000`. Public family registration requires acceptance of the terms and creates a parent account. The parent sets a six-digit numeric PIN after re-entering their password; the PIN is hashed and unlock attempts are rate-limited. The administrator can promote a parent to `content_editor` in the admin API.
For an HTTPS production host, set `SESSION_SECURE_COOKIE=true`; the example keeps it disabled for local HTTP.

## Application structure

- `routes/web.php` serves the SPA and wraps `routes/wooperland.php` with Laravel's web, session, and CSRF middleware.
- `app/Http/Controllers/Wooperland` contains authentication, family profiles, learning attempts, store, image, content, and administrator endpoints.
- `app/Http/Requests/Wooperland` validates family, learning, image, and content payloads; focused services own content publishing, learning rewards, and transactional store rules, with child ownership enforced by Laravel policies.
- `resources/js/App.vue` and `resources/css/app.css` provide the responsive Vue interface.
- `database/seeders/WooperlandStarterSeeder.php` provides three progressive levels with ten questions, four choices, five hints, and a post-answer explanation per question.

The full application interface, including the family, learning, store, administration, validation, error, and terms screens, is available in Spanish, English, and Portuguese. The selected language is saved in the browser; unsupported preferences fall back to Spanish. User-authored topics and questions remain in their authored language, and starter learning content is Spanish. Child accounts are profiles owned by a parent; children do not have independent logins. The child profile stores an alias, optional short bio, avatar, and game data, not a birth date or email. The family summary reports attempts, elapsed play time, and best level scores without exposing individual answers. Editors can create and manage draft topics, levels, questions, stores, and store articles; an administrator must publish them.

Run `npm run test:i18n` to verify translation-key coverage, locale switching and persistence, API error localization, and Spanish fallback.

## Scoring and rewards

Each of ten questions is worth 10 points. A speed bonus adds 10–50 points, so a level is worth at most 150:

| Difficulty | +50 | +40 | +30 | +20 | +10 |
|---|---:|---:|---:|---:|---:|
| Easy | ≤2 min | ≤4 min | ≤6 min | ≤8 min | >8 min |
| Medium | ≤3 min | ≤6 min | ≤9 min | ≤12 min | >12 min |
| Hard | ≤4 min | ≤8 min | ≤12 min | ≤16 min | >16 min |

The timer starts when the server creates an attempt, runs during hints, and stops only when the child pauses or completes the attempt. Opening a level creates an attempt even if the player abandons it. For a completed attempt, the best score is retained. One diamond is awarded per ten score points only on a child's first completion of that level; later attempts can improve the best score without repeating rewards. Levels in a topic unlock in sequence.

Store prices are in diamonds. Purchases are transactional and idempotent; an active avatar cannot be purchased twice. An active purchase can be refunded once, which returns its diamond cost and unequips it. The child can equip an avatar only while it is owned.

## Integrations

Set integrations only in the local/server `.env`; never commit credentials.

- **Gmail API password recovery:** create a Google OAuth client authorized to use the Gmail API `gmail.send` scope. Set `GMAIL_CLIENT_ID`, `GMAIL_CLIENT_SECRET`, `GMAIL_REFRESH_TOKEN`, and `GMAIL_FROM_ADDRESS`; `GMAIL_USER` defaults to `me`. The app exchanges the refresh token server-side and sends reset mail through Gmail API. Password recovery responds with a configuration error until these values exist; the application itself does not require OAuth credentials for local development.
- **Cloudinary images:** set `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, and `CLOUDINARY_API_SECRET`. Uploads use a server-generated signature and accept JPEG, PNG, or WebP files up to 3 MiB. The secret is never sent to Vue; uploads remain unavailable until configured.

The terms page describes the current data model and clearly flags the legal language for review. Before public launch in Colombia, complete the legal contact details and have the terms and data-treatment policy reviewed for local requirements.

## API outline

All endpoints are same-origin under `/api`; browser requests use Laravel sessions and CSRF protection.

- `/auth/register`, `/auth/login`, `/auth/logout`, `/auth/me`, `/auth/parent/unlock`, `/auth/parent/pin`
- `/children` and `/children/{child}` for parent-owned profiles, profile selection, and summaries
- `/children/{child}/topics`, `/levels/{level}/attempts`, and attempt pause/resume/answer/hint/complete endpoints
- `/children/{child}/store` and purchase/equip/refund endpoints
- `/admin/users`, `/admin/children`, and `/admin/content/{topics|levels|questions|stores|articles}`

The legacy `/v1` endpoints that returned unscoped child and answer data have been removed. Correct answers are not included in a level payload; they are returned only after the associated answer is submitted.

## Verification

```sh
php artisan test
npm run build
```
