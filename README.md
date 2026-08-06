# SewaSathi — Full Project 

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