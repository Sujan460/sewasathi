<?php
/**
 * SewaSathi - eSewa payment configuration
 *
 * TWO payment methods exist in this codebase:
 *
 * 1. "manual" (ACTIVE / default) — the customer pays your real eSewa ID
 *    directly in their own eSewa app (scan the QR or send to the ID below),
 *    then submits the reference number they received. An admin verifies it
 *    manually before the booking/membership/subscription is marked paid.
 *    This works TODAY with a personal eSewa account — no merchant approval
 *    needed. See api/payment/submit_manual.php and api/admin/verify_payment.php.
 *
 * 2. "automated" (also wired in, as the second tab in the payment modal) —
 *    eSewa's ePay v2 signed API integration. In TEST mode this settles to
 *    eSewa's shared sandbox merchant, not a personal ID — real money only
 *    reaches YOUR account once you have a registered MERCHANT product_code
 *    + secret_key from eSewa (a personal eSewa ID can't be used here). The
 *    code is a correct, standard ePay v2 implementation, cross-checked
 *    against eSewa's own docs and several independently-maintained
 *    integrations — but the actual sandbox login/payment flow itself needs
 *    to be run through a real browser to fully confirm end-to-end, which
 *    wasn't possible to do from where this was built. If something in this
 *    flow errors, check the PHP error log first — see README for what each
 *    likely error message points to.
 */

return [
    "manual" => [
        "esewa_id"     => "9762565547",
        "account_name" => "Sujan Khanal",
        "qr_image"     => "assets/images/esewa-qr-placeholder.png",
        // NOTE: this QR encodes informational text only (not a functional
        // eSewa scan-to-pay code) — replace assets/images/esewa-qr-placeholder.png
        // with your real eSewa app's QR export whenever you have it.
    ],

    "environment" => "test",   // "test" or "production" — only affects the AUTOMATED flow below

    "test" => [
        "product_code" => "EPAYTEST",
        "secret_key"   => "8gBm/:&EnhH.1/q",
        "form_url"     => "https://rc-epay.esewa.com.np/api/epay/main/v2/form",
        // FIXED: this was pointing at rc.esewa.com.np, which is wrong.
        // eSewa's own developer docs (developer.esewa.com.np/pages/Epay-V2)
        // specify uat.esewa.com.np for the test-mode status-check API.
        // Getting this wrong doesn't break the initial redirect to eSewa —
        // it breaks the step AFTER payment, where this app tries to confirm
        // the transaction really completed. A wrong/dead domain here means
        // checkStatus() always fails, and every payment gets stuck showing
        // "pending" even though it succeeded on eSewa's side.
        "status_url"   => "https://uat.esewa.com.np/api/epay/transaction/status/",
    ],

    "production" => [
        "product_code" => "YOUR_LIVE_PRODUCT_CODE",
        "secret_key"   => "YOUR_LIVE_SECRET_KEY",
        "form_url"     => "https://epay.esewa.com.np/api/epay/main/v2/form",
        "status_url"   => "https://epay.esewa.com.np/api/epay/transaction/status/",
    ],

    // Where eSewa redirects the browser after payment (AUTOMATED flow only).
    // Must match your actual WAMP folder name.
    "success_url" => "http://localhost/sewasathi/api/payment/success.php",
    "failure_url" => "http://localhost/sewasathi/api/payment/failure.php",
];
