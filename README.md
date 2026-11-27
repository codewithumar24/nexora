<p align="center">
  <img src="docs/assets/banner.svg" alt="NEXORA: turn your business data into your next move" width="100%">
</p>

<p align="center">
  <b>A full-stack business-intelligence SaaS platform built with Laravel 12.</b><br>
  It connects the tools a company already uses, puts every number under one definition,<br>
  and writes a plain-language brief every morning: <i>what moved, why, and what to do next.</i>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/MySQL-8-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL 8">
  <img src="https://img.shields.io/badge/Chart.js-4-FF6384?style=flat-square&logo=chartdotjs&logoColor=white" alt="Chart.js 4">
  <img src="https://img.shields.io/badge/Stripe-billing-635BFF?style=flat-square&logo=stripe&logoColor=white" alt="Stripe">
  <img src="https://img.shields.io/badge/tests-47%20passing-0F9D74?style=flat-square" alt="47 tests passing">
  <img src="https://img.shields.io/badge/languages-5%20(incl.%20RTL)-3346D3?style=flat-square" alt="5 languages">
</p>

<p align="center">
  <a href="#-the-problem">The problem</a> ·
  <a href="#-the-solution">The solution</a> ·
  <a href="#-features">Features</a> ·
  <a href="#-tech-stack">Tech stack</a> ·
  <a href="#-architecture">Architecture</a> ·
  <a href="#-getting-started">Getting started</a> ·
  <a href="#-demo-accounts">Demo accounts</a>
</p>

---

## 🧩 The problem

Most growing companies keep their numbers in five to ten different tools: payments in **Stripe**, orders in **Shopify**, deals in **HubSpot** or **Salesforce**, traffic in an analytics tool, and the rest in spreadsheets. That causes the same problems every time:

| Pain | What it looks like in practice |
|---|---|
| **Scattered data** | Someone spends Monday morning exporting CSVs from every tool and pasting them into one sheet. |
| **Numbers don't agree** | "Revenue" or "active customer" means something different in each tool, so two reports never match. |
| **Dashboards show *what*, not *why*** | A chart shows revenue fell 8%. It doesn't say which region or channel caused it, or whether to worry. |
| **Problems are found late** | A spike in churn or a failed payment run only gets noticed at the end of the month. |
| **No view of what's coming** | Planning is guesswork because nobody has a forecast they trust. |
| **Analytics tools are hard to adopt** | Expensive BI suites need a data team, and non-technical managers don't use them. |

## 💡 The solution

**NEXORA** is one workspace that does that work automatically:

1. **Connect:** link the systems you already run (Stripe, Shopify, HubSpot, Salesforce and more). Data syncs every hour.
2. **Unify:** every source feeds **one shared set of metric definitions**, so "revenue" means the same thing everywhere.
3. **Explain:** every morning NEXORA writes a **plain-language brief** covering what changed, by how much, how confident it is, and what it implies.
4. **Warn:** **alert rules** watch your metrics around the clock and notify you by email or SMS when something crosses a line.
5. **Predict:** a **90-day forecast** with an upper and lower band, so planning starts from data.
6. **Share:** scheduled **reports** and **exports** (CSV, XLSX, PDF, JSON) go to the right people automatically.

> **In short:** stop compiling numbers and start acting on them. NEXORA turns raw business data into the next move.

---

## ✨ Features

### For customers (the workspace)
- 📊 **Live dashboard:** KPI cards with count-up animation, revenue by region, forecast band, auto-refreshing every 60 s
- 📰 **Daily insights ("Morning Brief"):** generated narratives with a confidence score and the evidence behind them
- 💬 **In-product assistant:** ask *"How is revenue trending?"* or *"Show me the forecast"* and get answers built **only from your own data**, with no invented figures
- 📈 **Forecasting:** a linear trend fit with weekday seasonality and a residual-based confidence band, rebuilt nightly
- 🔔 **Alerts:** threshold rules evaluated every 30 minutes, with acknowledge and resolve workflow
- 📑 **Reports:** revenue, funnel, cohort and summary reports, generated on demand or on a schedule and emailed
- 👥 **Team workspaces:** multiple organisations per user, invitations, member management
- 💳 **Subscription billing:** plans, trials, seats, coupons, upgrades with proration, invoices as PDF, refunds, Stripe webhooks
- 🔑 **Public REST API:** scoped, rate-limited personal access tokens (`Bearer nx_…`)

### Security and authentication
- **Five ways to sign in:** password, email code, SMS code, magic link, and social login (Google, GitHub, LinkedIn)
- **Two-factor authentication:** authenticator-app TOTP **implemented in-house to RFC 6238** (tested against the official reference vectors), plus email/SMS codes, recovery codes and trusted devices
- **Device awareness:** new-device sign-in alerts, session list with remote sign-out, login history
- **Account protection:** lockout after failed attempts, idle session timeout, password expiry, forced password change
- **Full audit trail:** an audit log for every sensitive change and an activity log for requests

### For the team running the platform (admin console)
- 🛡️ **Custom role-based access control (RBAC)** built from scratch (no Spatie package):
  roles with an **authority level**, plus per-user **grant and deny overrides**
- 👤 User management that respects the hierarchy (you can't edit someone ranked above you)
- 💰 Billing overview, plans, subscriptions, invoices, coupons
- 📝 CMS: blog posts with scheduled publishing, case studies, FAQs, careers, team, testimonials, pages
- 🎫 Support desk: tickets, contact messages, demo requests, newsletter subscribers
- ⚙️ System: feature flags, announcements, languages, email log, exports, maintenance mode, live health check

### Marketing website
Home, product, solutions and case studies, pricing (multi-currency), integrations, about, careers, blog, contact, and an XML sitemap. All of it is translatable and fully responsive.

### Global by default
- 🌍 **5 languages:** English, French, Spanish, **Arabic (RTL)** and **Urdu (RTL)**, with full right-to-left layout support
- 💱 **Multi-currency:** USD, EUR, GBP, AED, PKR, INR, with per-currency symbols, decimals and conversion rates

---

## 🛠 Tech stack

| Layer | Technology |
|---|---|
| **Backend** | Laravel 12, PHP 8.2+ |
| **Database** | MySQL 8 (SQLite in-memory for tests) |
| **Frontend** | Blade templates, vanilla JavaScript (ES2020), Chart.js 4, with **no React, Vue or Livewire** |
| **Styling** | Hand-written CSS design system with custom properties (Sora and Figtree typefaces) |
| **Queues & scheduling** | Laravel queues (database driver) and the Laravel scheduler |
| **Payments** | Stripe (`stripe/stripe-php`) |
| **Auth extras** | Laravel Socialite (OAuth), in-house TOTP, Twilio-compatible SMS gateway |
| **Documents** | DomPDF (invoices and reports), Laravel Excel (XLSX exports) |
| **Testing** | PHPUnit 11, with 47 tests and 84 assertions |

---

## 🏗 Architecture

```mermaid
flowchart LR
    subgraph Sources["Connected sources"]
        S1[Stripe]
        S2[Shopify]
        S3[HubSpot / Salesforce]
        S4[REST API · POST /metrics/values]
    end

    subgraph Core["NEXORA core (Laravel)"]
        SYNC[SyncDataSource job<br/>hourly]
        MV[(Metric fact table<br/>one shared definition per metric)]
        INS[InsightService<br/>daily brief]
        FC[BuildForecasts<br/>trend + seasonality]
        AL[EvaluateAlertRules<br/>every 30 min]
        RP[Reports & exports]
    end

    subgraph Out["What people see"]
        D[Dashboard & assistant]
        E[Email / SMS alerts]
        R[Scheduled reports · CSV/XLSX/PDF]
        A[Public API]
    end

    S1 & S2 & S3 --> SYNC --> MV
    S4 --> MV
    MV --> INS --> D
    MV --> FC --> D
    MV --> AL --> E
    MV --> RP --> R
    MV --> A
```

**Design principles**

- **Thin controllers, rich services.** Business logic lives in 13 focused services under `app/Services` (billing, metrics, insights, auth, exports and others), so it is testable in isolation.
- **Explainable over magical.** Insight and forecast rules are deliberately explicit, so an analyst can reproduce any generated insight by hand.
- **Everything heavy runs on a queue.** Syncs, exports, reports and emails never block a request.
- **Configurable without code changes.** Product settings live in `config/nexora.php`, and runtime settings are editable in the admin console.

### By the numbers

| | |
|---|---|
| Eloquent models | **62** |
| Services | **13** |
| Custom middleware | **11** (locale, feature flags, API tokens, permissions, 2FA…) |
| Scheduled commands | **10** |
| Notifications | **18** |
| Translation files | **29 per language × 5 languages** |

---

## 🚀 Getting started

### Requirements
- PHP **8.2+** with `pdo_mysql`, `mbstring`, `openssl`, `gd`, `bcmath`, `intl`
- Composer 2
- MySQL 8.0 (or MariaDB 10.6+)
- Node 18+ *(optional: only needed to build assets through Vite)*

### Installation

```bash
# 1. Clone and install dependencies
git clone https://github.com/<your-username>/nexora.git
cd nexora
composer install

# 2. Environment
cp .env.example .env
php artisan key:generate
```

Set your database credentials in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nexora
DB_USERNAME=root
DB_PASSWORD=
```

Create the database and run the installer:

```bash
mysql -u root -e "CREATE DATABASE nexora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan nexora:install --fresh --demo
```

`nexora:install` runs the migrations and seeds roles, permissions, plans, metrics and reference data. With `--demo` it also creates **eight fictional companies with two years of daily metric history**, invoices, blog content and support tickets, so every screen has realistic data. It takes a minute or two.

### Run it

```bash
php artisan serve          # http://127.0.0.1:8000
php artisan queue:work     # exports, reports, emails, syncs
php artisan schedule:work  # scheduled jobs (development)
```

> 💡 With `SMS_DRIVER=log`, every SMS code is written to `storage/logs` and the `sms_logs` table, so you can test the full sign-in flow offline with no Twilio account.

---

## 👤 Demo accounts

After seeding with `--demo`, every account uses the password **`Nexora#2026`**:

| Role | Email | What you can explore |
|---|---|---|
| Super admin | `admin@nexora.io` | Everything |
| Administrator | `tomas.lindqvist@nexora.io` | Users, roles, content, system |
| Finance | `priya.raghunathan@nexora.io` | Billing, invoices, refunds |
| Editor | `marcus.bellweather@nexora.io` | Blog and site content |
| Support | `yusuf.demirci@nexora.io` | Tickets and messages |
| **Customer** | `dana.whitfield@meridianretail.com` | The customer dashboard, insights, reports |

> ⚠️ These are demo credentials. Change them before deploying anywhere public.

---

## 🔐 Access control in detail

Permissions resolve in a fixed, predictable order:

1. A **direct denial** on the user always wins.
2. A **direct grant** on the user.
3. The union of permissions from the user's **roles**.

Roles also carry a numeric `level`, so nobody can edit, suspend or delete a person ranked above them. A super admin passes every check through `Gate::before`.

```blade
@permission('billing.refund') … @endpermission
@anypermission('users.view', 'roles.manage') … @endanypermission
@role('admin', 'finance') … @endrole
@feature('assistant_v2') … @endfeature
```

```php
Route::get('/invoices', …)->middleware('permission:billing.view');
Route::get('/settings', …)->middleware('permission:settings.view|settings.update'); // any of
Route::post('/refund',  …)->middleware('permission:billing.view&billing.refund');   // all of
```

---

## 🔌 Public API

Create a token under **Account → Security → API tokens**, then:

```bash
curl https://your-host/api/v1/metrics \
  -H "Authorization: Bearer nx_your_token_here"

curl "https://your-host/api/v1/metrics/revenue/series?range=90d" \
  -H "Authorization: Bearer nx_your_token_here"
```

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/metrics` | List metrics |
| `GET` | `/api/v1/metrics/{metric}` | Metric summary |
| `GET` | `/api/v1/metrics/{metric}/series` | Time series (`range=7d\|30d\|90d\|1y`) |
| `GET` | `/api/v1/metrics/{metric}/forecast` | 90-day forecast with bands |
| `POST` | `/api/v1/metrics/{metric}/values` | Push your own data points |
| `GET` | `/api/v1/insights` | Generated insights |
| `GET` | `/api/v1/me` | Current user and workspace |

Tokens carry scoped abilities (`metrics.read`, `metrics.write`) and are rate-limited per token.

---

## ⏰ Scheduled jobs

| When | Command | Purpose |
|---|---|---|
| Hourly | `nexora:sync-sources` | Pull fresh rows from connected data sources |
| Every 30 min | `EvaluateAlertRules` job | Check alert rules and raise alerts |
| Every 15 min | `nexora:run-scheduled-reports` | Build and email due report schedules |
| Every 5 min | `nexora:publish-posts` | Publish scheduled blog posts |
| 02:00 daily | `nexora:process-renewals` | Renew subscriptions, close expired trials |
| 03:15 daily | `nexora:prune-records` | Delete expired codes, old logs, stale exports |
| 05:30 daily | `nexora:generate-insights` | Write the daily narrative insights |
| 06:00 daily | `nexora:build-forecasts` | Rebuild 90-day projections |
| 09:00 daily | `nexora:invoice-reminders` | Chase overdue invoices |
| Mondays 08:00 | `nexora:weekly-digest` | Email each customer their week in numbers |

---

## ✅ Testing

```bash
php artisan test
```

```
Tests:    47 passed (84 assertions)
```

The suite covers permission resolution, the TOTP implementation against the **RFC 6238 reference vectors**, every authentication path, admin authorisation boundaries, the marketing pages and the billing lifecycle. It runs against an in-memory SQLite database and never touches your MySQL data.

---

## 📦 Deploying to production

<details>
<summary><b>Show production checklist</b></summary>

<br>

**1. One cron entry drives every scheduled job:**

```cron
* * * * * cd /path-to-nexora && php artisan schedule:run >> /dev/null 2>&1
```

**2. Run the queue under Supervisor:**

```ini
[program:nexora-queue]
command=php /path-to-nexora/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
numprocs=2
user=www-data
```

**3. Cache configuration and link storage:**

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

**4. Point the web server's document root at `public/`.**

**Optional services:** each one switches on a single feature, and the platform runs without them:

```env
# Social sign-in
GOOGLE_CLIENT_ID=    GOOGLE_CLIENT_SECRET=
GITHUB_CLIENT_ID=    GITHUB_CLIENT_SECRET=
LINKEDIN_CLIENT_ID=  LINKEDIN_CLIENT_SECRET=

# SMS codes and alerts (keep "log" in development)
SMS_DRIVER=log
TWILIO_SID=          TWILIO_TOKEN=          TWILIO_FROM=

# Payments
STRIPE_KEY=          STRIPE_SECRET=         STRIPE_WEBHOOK_SECRET=
```

</details>

---

## 📁 Project structure

<details>
<summary><b>Show folder layout</b></summary>

```
app/
├── Console/Commands/   10 scheduled commands (sync, insights, forecasts, renewals…)
├── Http/
│   ├── Controllers/    Marketing, Auth, Account, Admin, Api
│   ├── Middleware/     11 custom middleware
│   └── Requests/       Form request validation
├── Jobs/               Exports, reports, syncs, alerts, campaigns
├── Models/             62 Eloquent models
├── Notifications/      18 notifications
├── Policies/           User, Organization, Post, Report
├── Services/           13 services (the business logic lives here)
└── Support/
    ├── Concerns/       HasRoles (the RBAC engine), Auditable
    └── helpers.php     Global helpers
config/nexora.php       All product-specific configuration
database/
├── migrations/         Schema grouped by domain (RBAC, auth, billing, analytics…)
└── seeders/            CoreSeeder (required), DemoSeeder (optional)
lang/                   en, fr, es, ar, ur
public/assets/          Design system: nexora.css, nexora.js, media
resources/views/        layouts, components, marketing, auth, account, admin, reports
routes/                 web, account, admin, api, schedule
tests/                  Unit and Feature tests
```

</details>

---

## 🎨 Design system

The UI follows a light **"Morning Brief"** theme defined once as CSS custom properties in `public/assets/css/nexora.css`:

| Token | Colour | Use |
|---|---|---|
| `--brand` | ![#3346D3](https://img.shields.io/badge/-%233346D3-3346D3?style=flat-square) | Ultramarine: product and primary actions |
| `--dawn` | ![#FF8A3D](https://img.shields.io/badge/-%23FF8A3D-FF8A3D?style=flat-square) | Sunrise amber: "something changed" |
| `--positive` | ![#0F9D74](https://img.shields.io/badge/-%230F9D74-0F9D74?style=flat-square) | Growth, success |
| `--signal` | ![#E5484D](https://img.shields.io/badge/-%23E5484D-E5484D?style=flat-square) | Risk, errors |
| `--ink` | ![#152036](https://img.shields.io/badge/-%23152036-152036?style=flat-square) | Body text |

Typefaces are **Sora** for headings and **Figtree** for body text. The images and hero video in `public/assets` are generated placeholders, ready to swap for real photography.

---

## 🗺 Roadmap

- [ ] Replace the stubbed transport in each data-source connector with live API clients (the shared write path is already in place)
- [ ] Upgrade the assistant from keyword intent matching to an LLM grounded in the workspace's own metrics
- [ ] Dark theme through a `prefers-color-scheme` override of the design tokens
- [ ] Complete the French, Spanish, Arabic and Urdu translations for the newest screens

---

## 📄 License

This project is proprietary. All rights reserved. The source is published for portfolio and evaluation purposes.

<p align="center">
  <img src="docs/assets/logo.svg" alt="NEXORA logo" width="56"><br>
  <sub>Built with Laravel · Designed for people who'd rather act on numbers than compile them.</sub>
</p>
