# TEAMHUB — Administrator Guide

## 1. Sole Owner Control & Navigation
TEAMHUB serves **SOL-TAYLOR INVESTMENTS LIMITED**, **MEAT CONNOISSEUR NIGERIA**, and **WARE LOG CO LTD** under one unified portal with strict server-side company isolation.

The main navigation is intentionally streamlined to five items:
- **Overview** — Live headcount across the 3 companies, upcoming birthdays, recent additions, recent messages, and pending approvals.
- **Staff** — Central employee directory, Add Staff, employee profiles, multi-company assignments, and direct WhatsApp/SMS messaging.
- **Messages** — Group Broadcasts composer and Delivery & Test History log.
- **More** — Secondary modules (Birthdays, Greeting Card Studio, Onboarding, Documents, Leave, Training, Performance, Recognition, Feedback, Offboarding, Calendar, Reports, Companies, Users & Access).
- **Settings** — Integration Status dashboard, WhatsApp API, SMS Gateway, Email (SMTP), NDPA Privacy & Retention Policies, Audit Logs, and Database Backups.

Only the sole administrator created during `/setup` can sign in until you deliberately invite additional users under **More → Users & Access**.

## 2. Managing Staff & Multi-Company Assignments
1. Go to **Staff → Add Staff**.
2. Enter the employee's full name, company, optional department, job title, employment date, status, phone number, WhatsApp number, SMS number, optional email, and optional date of birth.
3. To assign the same person to another group company, click **+ Add Company Assignment** — personal details are stored once without duplication.
4. Adding an employee **never** automatically creates a portal login account.
5. Company staff IDs are generated automatically if left blank.

## 3. Direct & Group Messaging (WhatsApp & SMS)
- **Test Messaging**: Open any employee profile and click **Send WhatsApp Test** or **Send SMS Test**. The pre-filled test message (`"Hello {Staff Name}, this is a test message from TEAMHUB. Your staff profile has been added successfully."`) can be edited before sending.
- **Direct Messaging**: Click **Send WhatsApp Message** or **Send SMS** on the employee profile to send a real individual message.
- **Group Broadcasts**: Open **Messages → Send Message**, select company/recipients and channels (WhatsApp, SMS, Email), verify the live recipient count and preview, and confirm before dispatching.
- **Honest Delivery Statuses**: Every message records real states: `pending`, `submitted` (accepted by gateway), `sent`, `delivered`, `read`, or `failed` (with exact failure reason).

## 4. Birthday Approval Governance
- Open **More → Birthdays** to review upcoming birthdays.
- Every birthday greeting starts in `Pending Approval` status and is strictly blocked from dispatch until explicitly approved by management.

## 5. NDPA / GAID & Nigeria Labour Act Compliance
- Enable **TOTP Multi-Factor Authentication** under your profile menu → **MFA & Security**.
- Review the **Record-Category Retention Schedule** under **Settings → NDPA & Retention**: statutory employment/wage records follow Section 75 of the Nigeria Labour Act (3-year retention), while consent-based NDPA records (marketing/WhatsApp opt-ins, portraits, feedback) may be erased immediately upon request.
- Check **Settings → Integration Status** anytime to verify live WhatsApp, SMS, Database, and SMTP readiness.
