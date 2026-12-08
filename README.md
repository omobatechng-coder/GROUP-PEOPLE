# TEAMHUB — Central Staff Management & Employee Engagement Portal

**ONE TEAM. THREE COMPANIES. ONE HUB.**

**SOL-TAYLOR INVESTMENTS** | **MEAT CONNOISSEUR** | **WARE LOG**

---

## Overview

TEAMHUB is a production-ready, multi-company HR, staff management, and employee engagement platform built with **PHP 8.3+ / Laravel**, relational **MySQL 8+ / SQLite**, server-side **Multi-Tenant RBAC**, **Official Meta WhatsApp Cloud API**, **Transactional SMTP Email**, and **NDPA / GAID & Nigeria Labour Act** compliance controls.

### Participating Group Companies
1. **Sol-Taylor Investments Limited** (`STI`)
2. **Meat Connoisseur Nigeria** (`MCN`)
3. **WARE LOG CO LTD** (`WLG`)
*(Additional companies can be registered at any time from Companies → Add Company.)*

---

## Key Capabilities

- **Central Person Profile + Multi-Company Employments**: One personal identity per employee (single DOB, NIN, NITF, contact & consent record) linked to one or more independent company employment records without duplicating personal data.
- **9-Role Enterprise RBAC & Company Isolation**: Group Super Administrator, Group HR Administrator, Group Communications Administrator, Company Administrator, Company HR Officer, Department Manager, Employee, Auditor, and Technical System Administrator. Enforced strictly on the server side.
- **Birthday & Celebration Centre**: Daily automated birthday draft generation, mandatory management approval queue (strictly prevents unapproved dispatch), and an executive **Corporate Greeting Card Studio** (HTML5 Canvas PNG export with company branding).
- **Internal Communication Centre**: Audience targeting (Group-wide, Company, Department, Selected, Individual) with live database recipient counters, WhatsApp & Email channels, scheduling, approval workflow, and click-to-acknowledge compliance tracking.
- **Complete HR Modules**: Onboarding checklists, Private Encrypted Document Vault, Leave Management & Balances, Training & Certificate Expiry, Performance Appraisals, Employee Recognition with PDF Certificates, Confidential Feedback, and Offboarding with 3-Year Nigeria Labour Act Retention Locks.
- **Group Calendar & Reports**: Month/Week/List calendar merging birthdays, work anniversaries, approved leave, and company events; 9 report categories with real **PDF**, **Excel (.xls)**, and **CSV** exports.
- **NDPA / GAID Security & Compliance**: TOTP Multi-Factor Authentication, encrypted sensitive fields (`NIN`, `NITF`, API secrets), login rate-limiting, inactivity session timeout, Data Subject Requests (enforcing 3-year Labour Act retention), 72-hour NDPC Breach Incident Register, immutable Audit Logs, and Private Database Backups.
- **Zero Persistent Node.js Server Required**: Frontend assets are static/compiled in `public/` for standard PHP hosting compatibility.

---

## Live Preview Hosting (Shareable HTTPS URL for Mobile & Desktop Testing)

### Option A: 1-Click Free HTTPS Live Preview on Render
Deploy directly from this GitHub repository (uses `Dockerfile` + `render.yaml`, auto-migrates and seeds the demo database):

[![Deploy to Render](https://render.com/images/deploy-to-render-button.svg)](https://render.com/deploy?repo=https://github.com/omobatechng-coder/GROUP-PEOPLE)

Direct link: https://render.com/deploy?repo=https://github.com/omobatechng-coder/GROUP-PEOPLE

### Option B: Instant Docker + MySQL 8 Stack (VPS / Local)
```bash
docker compose up -d --build
```

---

## Local Installation

### Prerequisites
- PHP 8.2+ with `pdo_mysql` / `pdo_sqlite`, `openssl`, `mbstring`, `gd`, `curl`, `xml`, `zip`
- Composer 2+
- MySQL 8+ (or SQLite for rapid local preview)

### Quick Start
```bash
composer install
cp .env.example .env    # or cp .env.mysql.example .env for MySQL
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### Demo Accounts (Clearly Marked DEMO)
Default password for all demo accounts: `TeamHub@2026`

| Role | Email | Access Scope |
|---|---|---|
| Group Super Administrator | `superadmin@teamhub.ng` | All 3 Companies (Full Authority) |
| Group HR Administrator | `hr.group@teamhub.ng` | All 3 Companies (HR & Compliance) |
| Group Comms Administrator | `comms@teamhub.ng` | All 3 Companies (Comms & Celebrations) |
| Company Administrator | `admin.soltaylor@teamhub.ng` | Sol-Taylor Investments Limited ONLY |
| Company HR Officer | `hr.meatconnoisseur@teamhub.ng` | Meat Connoisseur Nigeria ONLY |
| Department Manager | `manager.warelog@teamhub.ng` | WARE LOG — Warehouse Dept ONLY |
| Employee (Self-Service) | `employee@teamhub.ng` | Own Profile, Leave & Acknowledgements ONLY |
| Group Auditor | `auditor@teamhub.ng` | Read-Only Reports, Compliance & Audit Logs |

---

## Documentation
- [Deployment Guide](docs/DEPLOYMENT_GUIDE.md)
- [Administrator Guide](docs/ADMINISTRATOR_GUIDE.md)
- [Database Backup & Restoration Guide](docs/BACKUP_AND_RESTORATION_GUIDE.md)
