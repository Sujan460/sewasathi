<?php
/**
 * SewaSathi - Mail Configuration (Gmail SMTP, free, real delivery)
 *
 * Setup:
 * 1. Turn on 2-Step Verification on your Google Account.
 * 2. Google Account -> Security -> App Passwords -> generate one for "Mail".
 * 3. Paste the 16-character app password below (NOT your normal Gmail password).
 */

return [
    "host"       => "smtp.gmail.com",
    "port"       => 587,
    "encryption" => "tls",          // STARTTLS on port 587
    "username"   => "",   // <-- change this
    "password"   => "",           // <-- App Password, change this
    "from_email" => "",    // <-- change this
    "from_name"  => "SewaSathi",
];
