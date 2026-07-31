# SewaSathi — Full Project (v3)

A complete, working service-marketplace platform: customers book verified
workers (electricians, plumbers, etc.), workers manage jobs, get paid, and
grow their business; admins verify professionals, handle payments, and run
the platform. Built on plain PHP + MySQL + vanilla JS so it runs directly on
WAMP with no build step.

## Folder structure

```
SewaSathi/
├── frontend/                  public site + all app pages (plain HTML/CSS/JS)
│   ├── index.html             homepage
│   ├── login.html / register.html / register-worker.html
│   ├── verify-otp.html / forgot-password.html / reset-password.html
│   ├── services.html          worker directory + booking modal
│   ├── worker-profile.html    public profile + reviews, linked from services.html
│   ├── dashboard-customer.html / dashboard-worker.html / dashboard-admin.html
│   ├── wallet.html            worker wallet + withdrawal requests
│   ├── worker-subscription.html   Basic/Premium worker subscription plans
│   ├── membership.html        customer Free/Premium membership plans
│   ├── contact.html           contact form
│   ├── payment-result.html / membership-result.html
│   └── assets/
│       ├── css/style.css      design system (colors, type, components)
│       ├── css/app.css        forms, dashboards, tables, payment modal, nav
│       ├── js/api.js          shared fetch helper + auth guards
│       ├── js/nav.js          the login-persistence fix — see below
│       ├── js/payment-modal.js  shared QR + automated eSewa payment UI
│       ├── js/main.js         homepage-only interactions
│       └── images/esewa-qr-placeholder.png  swap for your real QR
├── api/                       PHP JSON API — the frontend talks ONLY to these
│   ├── auth/    register, register_worker, verify_otp, resend_otp, login,
│   │            logout, me, forgot_password, reset_password
│   ├── customer/  categories
│   ├── worker/    list, profile, earnings, set_availability
│   ├── booking/   create, list, respond, update_status, complete, report, cancel
│   ├── payment/   initiate, success, failure, mark_cash, submit_manual
│   ├── membership/  plans, status, subscribe, activate_free, submit_manual,
│   │                success, failure
│   ├── subscription/  plans, status, submit_manual   (worker subscriptions)
│   ├── wallet/    summary, request_withdrawal
│   ├── review/    submit
│   ├── warranty/  submit_claim
│   ├── contact/   submit
│   ├── notifications/  list, mark_read
│   └── admin/     dashboard, pending_workers, verify_worker, verify_payment,
│                  pending_payments, manage_category, manage_user, withdrawals,
│                  process_withdrawal, warranty_claims, contact_messages
├── app/           Mailer.php, Esewa.php, Session.php, Commission.php,
│                  ExpiryNotifier.php
├── config/        db.php, mail.php, esewa.php  <-- EDIT THESE
├── database/
│   ├── schema.sql                             fresh install — everything included
│   ├── upgrade_v2_membership_commission.sql   run if upgrading from v1
│   ├── upgrade_v3.sql                         run after v2 if upgrading from v1/v2
│   ├── upgrade_v4_worker_cv.sql                run if upgrading from before the CV feature
│   └── upgrade_v5_job_reports.sql              run if upgrading from before job completion reports
├── PHPMailer/     real PHPMailer library (not a stub)
└── uploads/       worker documents, profile photos, payment proof screenshots
```

## Setup (WAMP, ~10 minutes)

1. **Copy this whole folder** into `C:\wamp64\www\sewasathi\` — the folder
   name matters, it must match `API_BASE` in `frontend/assets/js/api.js`
   (defaults to `/sewasathi/api`). If you use a different folder name,
   update that one line to match.

2. **Import the database.**
   - **Fresh install**: phpMyAdmin → Import → `database/schema.sql`. Done —
     every table, all seed data, one admin account, all in one file.
   - **Upgrading an existing database**: run, in this exact order,
     whichever of these you haven't already applied:
     `upgrade_v2_membership_commission.sql` → `upgrade_v3.sql` →
     `upgrade_v4_worker_cv.sql` → `upgrade_v5_job_reports.sql`. None of
     these touch your existing users/bookings/payments — they only add
     new tables/columns.

   Seeded admin login: `admin@sewasathi.com` / `Admin@123`. There's no
   in-app "change password" yet — use the new Forgot Password flow to
   change it once you're up and running.

3. **Configure email** — `config/mail.php`. Gmail SMTP: turn on 2-Step
   Verification on the sending Gmail account, generate an App Password,
   paste the 16-character password in (not your normal login password).

4. **Configure eSewa** — `config/esewa.php` has eSewa's official public
   **test** sandbox credentials pre-filled (safe, no real money). This
   powers the *automated* payment option. Read the note below about what
   this can and can't actually do.

5. **Start WAMP**, confirm it's fully green, then open
   `http://localhost/sewasathi/frontend/index.html`.

## Two different payment paths — and why both exist

This matters enough to call out clearly, because it's easy to assume they're
the same thing:

**Automated eSewa (ePay v2 API)** — `config/esewa.php`, `app/Esewa.php`.
A real, correctly-signed integration against eSewa's API. In **test mode**
(which is what's configured), transactions always settle to eSewa's own
shared sandbox merchant — this is a rule on eSewa's side, not something this
code can route around. It's genuinely useful for demonstrating the
signature/callback/verification pattern, but it does **not** put money in
your personal eSewa account. Going live requires applying for a real eSewa
merchant account at merchant.esewa.com.np.

**Manual QR verification** — `frontend/assets/js/payment-modal.js`,
`api/*/submit_manual.php`, `api/admin/verify_payment.php`. This is how you
actually receive money at your personal eSewa ID (`9762565547`, Sujan
Khanal) right now: the customer/worker scans your QR (currently a generated
**placeholder** — swap `frontend/assets/images/esewa-qr-placeholder.png` for
your real eSewa QR export whenever you have it), pays you directly, then
submits the transaction reference (and optionally a screenshot) in the app.
An admin checks their real eSewa transaction history and approves or rejects
it. This is the default/primary path throughout the app (bookings,
membership, worker subscriptions all offer it); the automated flow is
offered alongside it where applicable, clearly labeled as a sandbox demo.

## What's built (this is now a large system — organized by area)

**Accounts & the login bug fix**
- Registration + email OTP (customer and worker), forgot/reset password
- **The reported "logs me out when I navigate" bug**: the root cause was
  that pages only checked a client-side cache (`sessionStorage`) to decide
  if you were logged in, instead of asking the server. Fixed by
  `api/auth/me.php` (asks the real PHP session) + `requireAuthServer()` in
  `api.js`, used by every dashboard page. `frontend/assets/js/nav.js` also
  now renders the header itself — Login/Register when logged out, a
  Profile menu (Dashboard/Logout) plus a notification bell when logged in —
  driven by that same server check, on every page.

**Bookings**
- Full lifecycle: request → accept/reject → on the way → in progress →
  completed → cancel (only before acceptance)
- 2% discount applied automatically to every booking, stacked with an
  active Premium membership's discount if the customer has one
- 15-day warranty window per completed booking, with a "Report Issue" flow
  that creates a claim an admin can resolve or reject
- **Job completion reports**: marking a job "completed" is no longer a
  single click — the worker must file a report first (what work was done,
  what changes were made, labour cost, material cost, total charged).
  `api/booking/complete.php` does both atomically; the old direct
  `in_progress → completed` transition in `update_status.php` was removed
  so completion can only happen through that report flow. The filed report
  is visible to the customer (their booking's "View Report" button), the
  worker (same, on their own bookings), and any admin (in the dashboard's
  Recent Bookings). This is deliberately a *transparency record*, separate
  from `bookings.amount` (the actual payment amount) — filing a report
  doesn't change what the customer is charged.

**Payments & money**
- Both payment paths described above, for bookings, customer memberships,
  and worker subscriptions
- **Commission**: `app/Commission.php` resolves the rate per-payment —
  10% by default, 0% if the worker has an active Premium subscription.
  Applied consistently whether the payment came through the automated
  eSewa flow, manual QR verification, or cash.
- **Wallet**: no stored balance (avoids drift) — `api/wallet/summary.php`
  computes Available/Pending/Withdrawn live from the payments and
  withdrawal_requests tables every time. Pending clears to Available 24
  hours after a payment completes.
- **Withdrawals**: worker requests → admin approves → admin marks paid
  (after actually sending the money via eSewa/bank outside this system) —
  or rejects, which frees the reserved balance back up.

**Memberships & subscriptions (two separate systems, don't confuse them)**
- **Customer membership** (`membership.html`) — Free / Premium (Rs 499/mo,
  10% booking discount)
- **Worker subscription** (`worker-subscription.html`) — Free / Basic
  (Rs 200/mo, visibility perks) / Premium (Rs 900/mo, all Basic perks +
  0% commission)
- Both notify the user a few days before expiry, via a "lazy cron"
  (`app/ExpiryNotifier.php`) that checks opportunistically whenever the
  relevant status endpoint is hit — no real OS-level cron needed on WAMP

**Admin**
- Worker document verification, manual payment verification (with proof
  screenshot), withdrawal processing, warranty claim resolution, contact
  message triage, full category CRUD (add/edit/deactivate/reactivate/
  delete — delete is blocked if the category has real bookings, to avoid
  a cascading data-loss surprise), account suspend/reactivate
- Dashboard stats: customers, professionals, today's + total bookings,
  active services, booking/commission/membership/subscription revenue,
  active members, pending withdrawals, open warranty claims

**Everything else**
- Reviews with a rolling worker rating average, shown publicly on
  `worker-profile.html`
- Notifications: bell icon in the nav, covers booking status changes,
  payment received (both customer and worker sides), withdrawal updates,
  warranty claim updates, expiring membership/subscription
- Contact Us page + form → admin inbox

## Deliberately not built (see the SRS's Future Scope section)
- In-app chat, live GPS tracking
- AI diagnosis, insurance, business/bulk hiring portal
- Admin "manage all bookings" table (dashboard shows the 10 most recent)

## Security notes
- Every SQL query uses PDO prepared statements — no string concatenation
- Passwords hashed with bcrypt; forgot-password OTP flow doesn't reveal
  whether an email is registered (generic response either way)
- Uploaded files (documents, proof screenshots) validated by real MIME
  type, capped at 5MB, renamed to random filenames on disk
- eSewa callback signature verified with `hash_equals()` (timing-safe);
  payment amount re-checked against the database record, not trusted from
  the redirect alone
- Category deletion is blocked (not silently cascaded) if real bookings
  reference it

## Known limitations for a production deployment (fine for a demo/capstone)
- Sessions are PHP's default file-based sessions — fine for one server
- No CSRF token on state-changing POST requests yet
- No rate-limiting on login attempts
- Cash-job commission is recorded but not automatically collected from the
  worker — see the comment in `api/payment/mark_cash.php` for why that's a
  genuinely hard problem, not an oversight
