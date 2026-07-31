<?php
/**
 * GET /api/payment/failure.php
 * eSewa redirects here if the user cancels or the payment fails.
 * We don't get a signed payload here — just redirect back with a clear message.
 */

$FRONTEND = "http://localhost/sewasathi/frontend"; // must match your actual WAMP folder name (see config/esewa.php note)
header("Location: {$FRONTEND}/payment-result.html?status=failed&message=" . urlencode("Payment was cancelled or did not complete."));
exit;
