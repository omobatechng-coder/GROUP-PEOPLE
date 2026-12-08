# TEAMHUB — Central Staff Management & Employee Engagement Portal

**ONE TEAM. THREE COMPANIES. ONE HUB.**

**SOL-TAYLOR INVESTMENTS LIMITED** | **MEAT CONNOISSEUR NIGERIA** | **WARE LOG CO LTD**

---

## Overview

TEAMHUB is a clean, production-ready, multi-company staff management and employee communication portal built with **PHP 8.3+ / Laravel**, relational **MySQL 8+ / SQLite**, server-side **Multi-Tenant RBAC**, **Official Meta WhatsApp Cloud API**, **Independent SMS Gateway (Termii / Custom HTTP)**, **Transactional SMTP Email**, and **NDPA / Nigeria Labour Act** compliance controls.

### Participating Group Companies
1. **SOL-TAYLOR INVESTMENTS LIMITED** (`STI`)
2. **MEAT CONNOISSEUR NIGERIA** (`MCN`)
3. **WARE LOG CO LTD** (`WLG`)

*(Additional companies can be registered at any time from More → Companies.)*

---

## Core Design Principles

- **Zero Demo Data or Shared Passwords**: TEAMHUB ships with zero fictional employees, zero sample portraits, and zero pre-created administrator accounts. The directory starts completely clean (`"No staff records yet. Add your first employee to get started."`).
- **One Login Only — Protected First-Time Owner Setup**: When zero accounts exist, TEAMHUB redirects to `/setup` where the owner creates the sole **Group Super Administrator** account using the server-configured `TEAMHUB_SETUP_SECRET`. Once created, `/setup` is permanently closed and public registration is disabled. Additional logins are only created when the owner deliberately adds them under **More → Users & Access**.
- **Focused 5-Item Navigation**: `Overview`, `Staff`, `Messages`, `More`, and `Settings`. Secondary HR modules (Birthdays, Greeting Card Studio, Onboarding, Documents, Leave, Training, Performance, Recognition, Feedback, Offboarding, Calendar, Reports, Companies, Users & Access) live cleanly under **More**.
- **Real Messaging with Honest Delivery Tracking**:
  - **Official Meta WhatsApp Cloud API** with encrypted credentials, webhook delivery receipts (`sent`, `delivered`, `read`, `failed`), automatic `STOP` opt-out handling, and direct **Send WhatsApp Test** / **Send WhatsApp Message** actions on every employee profile.
  - **Independent SMS Provider** (pluggable adapter architecture supporting **Termii** for Nigerian phone numbers and **Custom HTTP JSON** gateways) with encrypted API keys, DLR webhook support, and direct **Send SMS Test** / **Send SMS** actions on every employee profile.
  - **Honest Status Reporting**: API acceptance is recorded as `submitted` — never falsely marked `delivered` until the provider confirms delivery via webhook. Unconfigured channels fail honestly with exact error reasons.
- **Mandatory Birthday Approval**: Birthday greetings remain blocked from dispatch until explicitly approved by management.
- **Record-Category Retention (Labour Act s. 75 & NDPA)**: Differentiates statutory 3-year employment/wage records from NDPA consent-based records (marketing/WhatsApp opt-ins, portraits, feedback) which can be erased immediately upon lawful request.

---

## Live Hosting & Deployment

### Live Portal (Render)
Deployed automatically from `main` using `Dockerfile` and `render.yaml`:
- Configure or retrieve `TEAMHUB_SETUP_SECRET` in **Render Dashboard → Environment**.
- Visit `/setup` once to create the sole owner account.

### Docker + MySQL 8 Stack (VPS / Local)
```bash
docker compose up -d --build
```

---

## Local Installation

### Prerequisites
- PHP 8.2+ with `pdo_mysql` / `pdo_sqlite`, `openssl`, `mbstring`, `gd`, `curl`, `xml`, `zip`
- Composer 2+
- MySQL 8+ (or SQLite for local verification)

### Quick Start
```bash
composer install
cp .env.example .env    # or cp .env.mysql.example .env for MySQL
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

> `php artisan migrate --seed` seeds **only** the 3 genuine companies, baseline departments, 9 RBAC role definitions, and 6 retention policies — zero fake staff and zero login accounts. Open `/setup` to create your sole administrator login.

---

## Documentation
- [Deployment Guide](docs/DEPLOYMENT_GUIDE.md)
- [Administrator Guide](docs/ADMINISTRATOR_GUIDE.md)
- [Database Backup & Restoration Guide](docs/BACKUP_AND_RESTORATION_GUIDE.md)
