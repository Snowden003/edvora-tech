# Edvora Tech

Edvora Tech is an online learning and teaching platform built with **Laravel 12**, **Inertia.js + React**, **Blade**, and **Tailwind CSS**. It supports students, teachers, and administrators with course management, live classes, quizzes, certificates, events, gamified points, an AI assistant, and a bilingual (English / Dari) interface.

## Features

### Public site
- Landing page, about, story, how we work, foundation, roadmap, FAQ, terms, and privacy pages
- Course catalog and course details, teacher directory, and events
- Books library with in-browser viewing and downloads
- Community leaderboard and scoring help
- Contact form, referral links, sitemap, and SEO-friendly dynamic pages
- English and Dari (`fa`) language switcher with RTL support

### Students
- Role-based dashboard, enrolled courses, and course learning pages
- Course enrollment and enrollment requests with teacher approval
- Wishlist, reviews, and review likes
- Live class sessions (join/leave, active session checks, class notes polling)
- Quizzes/exams: take, submit, and view results
- Points, achievements, leaderboard, and certificates
- Notifications center with unread counts
- Profile and student profile details
- Real-time course chat (Laravel Reverb / Pusher)

### Teachers
- Teacher onboarding and dashboard
- Manage courses, lessons, documents, schedules, and referral codes
- Approve, reject, ban, and unban students; view student profiles
- Start/end live class sessions, track attendance, and manage class notes
- Create, edit, publish, and delete quizzes and questions
- Award/adjust student points and view points history
- AI-assisted course translation
- Export course reports and attendance sheets to PDF

### Administrators
- Dashboard with platform statistics
- Courses, categories, students, and teachers management with bulk actions
- Enrollment status management, messaging, and exports
- Books/articles, events, and event registrations (PDF export)
- Broadcast emails to students/users (with test sending)
- Contact message inbox with email replies
- Review moderation and certificate management
- File manager (upload, folders, bulk delete)
- Company page editor with AI content generation
- Team members management with QR code generation and vCards
- Roadmap stages, foundation donations, scoring rules, and user points management
- AI chatbot proxy

### Platform capabilities
- Authentication via Laravel Breeze (email/password, registration, password reset, email verification, OTP verification) and **Google OAuth**
- Role-based access control (`student`, `teacher`, `admin`) with middleware for roles, teacher onboarding, and locale switching
- Real-time broadcasting with **Laravel Reverb** / Pusher
- AI integrations via **Google Gemini** and a configurable chatbot service (`BANSOS_*`)
- QR code generation, PDF generation, image processing, and email templates
- Telegram log channel for production monitoring
- Dark/light themed, animated UI with Tailwind CSS, Alpine.js, GSAP, and Lenis smooth scrolling

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.3+, Laravel 12 |
| Frontend | Blade, Inertia.js 3, React 19, Tailwind CSS 3, Alpine.js |
| Build | Vite 6 |
| Database | MySQL/MariaDB or SQLite |
| Real-time | Laravel Reverb, Pusher |
| Auth | Laravel Breeze, Laravel Socialite (Google) |
| PDF / QR | `spatie/laravel-pdf`, `chillerlan/php-qrcode`, `intervention/image` |
| Testing | PHPUnit 11 |
| Logging | Laravel Pail, Telegram logging channel |

## Requirements

- PHP **8.3+** with required Laravel extensions (`mbstring`, `openssl`, `pdo`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `curl`, `gd` or `imagick`)
- Composer 2
- Node.js 18+ and npm
- A database (MySQL/MariaDB or SQLite)
- Optional: Redis, Pusher/Reverb credentials, Google OAuth credentials, SMTP mail server, Gemini API key

## Getting started

### 1. Clone and install dependencies

```bash
git clone git@github.com:Snowden003/edvora-tech.git
cd edvora-tech

composer install
npm install
```

### 2. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

> If `.env.example` is not present in the repository, create a `.env` file and copy the required variables from `config/` and the list below.

Minimum `.env` values to configure:

```env
APP_NAME="Edvora Tech"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=edvora
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=local
```

Optional integrations:

- **Google OAuth:** `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`
- **Broadcasting / real-time chat:** `BROADCAST_CONNECTION=reverb`, `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET`, `PUSHER_APP_CLUSTER`, and matching `VITE_PUSHER_*` variables
- **AI features:** `GEMINI_API_KEY` (or `GENEMI_API_KEYS`), `BANSOS_BASE_URL`, `BANSOS_API_KEY`
- **Mail:** `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`
- **Telegram logging:** `TELEGRAM_LOGGER_BOT_TOKEN`, `TELEGRAM_LOGGER_CHAT_ID`, `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID`
- **Admin notifications:** `ADMIN_NOTIFICATION_EMAIL`

### 3. Set up the database

```bash
php artisan migrate
php artisan db:seed
```

### 4. Build frontend assets

```bash
npm run build
```

For development with hot reload:

```bash
npm run dev
```

### 5. Run the application

```bash
php artisan serve
```

Or run the full development stack (server, queue listener, logs, and Vite):

```bash
composer dev
```

To enable real-time course chat, also start the Reverb server:

```bash
php artisan reverb:start
```

## Available scripts

| Command | Description |
| --- | --- |
| `composer setup` | Install dependencies, generate app key, migrate, and build assets |
| `composer dev` | Run server, queue listener, Pail logs, and Vite concurrently |
| `composer test` | Clear config and run the PHPUnit test suite |
| `npm run dev` | Start Vite development server |
| `npm run build` | Build production frontend assets |
| `php artisan test` | Run tests directly |
| `php artisan migrate:fresh --seed` | Reset the database and seed sample data |

## Testing

```bash
php artisan test
```

Tests use an in-memory SQLite database and array-backed cache/session drivers (see `phpunit.xml`). The suite includes feature tests for authentication, public pages and localization, the teacher directory, the scoring system, and the mobile API (`tests/Feature/Api`).

## Mobile app API (Flutter)

The Flutter app in `../application` talks to the Sanctum-powered API under `/api/v1` (102 routes): auth, student portal, teacher portal, public catalog, notifications, quizzes, live-class, and enrollment endpoints. See [`API.md`](API.md) for the full endpoint reference.

- `routes/api.php` is registered in `bootstrap/app.php`; `EnsureJsonOnApiExceptions` keeps every API response JSON (including 401 and 422).
- Tokens are issued by `POST /api/v1/auth/login` and sent as `Authorization: Bearer <token>`.
- Run `php artisan migrate --force` on deploy to create the `personal_access_tokens` table if it does not exist yet.
- Point the app at this backend with `--dart-define=API_BASE_URL=https://edvoratech.com/api/v1`; without it the app uses the local `127.0.0.1:8000` / Android-emulator `10.0.2.2:8000` defaults.

## Project structure

```text
app/
├── Events/                # Broadcast events for course chat
├── Http/Controllers/      # Public, student, teacher, admin, auth, and API controllers
│   ├── Admin/             # Admin panel controllers (Inertia/React pages)
│   └── Api/V1/            # Flutter/mobile JSON API controllers
├── Http/Middleware/       # Role, teacher onboarding, locale, Inertia, API JSON middleware
├── Models/                # Eloquent models (courses, quizzes, events, points, etc.)
├── Services/              # AI chat, Gemini, scoring, PDF invitation, QR services
└── Support/               # Localization helpers
database/
├── migrations/            # Schema migrations
└── seeders/               # Demo data seeders
lang/
├── en/                    # English translations
└── fa/                    # Dari/Persian translations
resources/
├── js/                    # Inertia + React admin/teacher/student pages & components
└── views/                 # Blade views, layouts, emails, PDF templates
routes/
├── web.php                # Web routes
├── api.php                # Mobile app API (/api/v1, Sanctum)
├── auth.php               # Breeze auth routes
└── channels.php           # Broadcast channel authorization
public/                    # Public web root and static assets
tests/                     # PHPUnit unit and feature tests
```

## Roles and access

- **Student** (`role=student`): `/student/*` — enrolled courses, live classes, quizzes, certificates, points, notifications
- **Teacher** (`role=teacher`): `/teacher/*` — onboarding required before accessing the teacher area; course, student, quiz, attendance, and points management
- **Admin** (`role=admin`): `/admin/*` — full platform management

`/dashboard` automatically redirects authenticated users to their role-specific dashboard.

## Deployment notes

- Set `APP_ENV=production`, `APP_DEBUG=false`, and a strong `APP_KEY`.
- Run `composer install --no-dev --optimize-autoloader`, `npm run build`, then cache configuration and routes:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

- Run queue workers (`php artisan queue:work`) for emails, broadcasts, and background jobs.
- Run `php artisan reverb:start` (or configure Pusher) for real-time notifications and course chat.
- Ensure `storage/` and `bootstrap/cache/` are writable by the web server, and point the web server document root to `public/`.
- Configure a scheduler cron entry if scheduled tasks are enabled:

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

## License

This project is proprietary software for Edvora Tech. The underlying Laravel framework is open-sourced under the [MIT license](https://opensource.org/licenses/MIT).
