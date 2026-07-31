<?php
/** GET /api/membership/failure.php — eSewa redirects here on cancel/failure. */
$FRONTEND = "http://localhost/sewasathi/frontend"; // must match your WAMP folder name
header("Location: {$FRONTEND}/membership-result.html?status=failed&message=" . urlencode("Payment was cancelled or did not complete."));
exit;
