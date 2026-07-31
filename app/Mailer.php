<?php
/**
 * SewaSathi - Mailer wrapper around PHPMailer + Gmail SMTP.
 * Keeps every other file from needing to know PHPMailer's API directly.
 */

require_once __DIR__ . "/../PHPMailer/src/Exception.php";
require_once __DIR__ . "/../PHPMailer/src/PHPMailer.php";
require_once __DIR__ . "/../PHPMailer/src/SMTP.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    private array $cfg;

    public function __construct()
    {
        $this->cfg = require __DIR__ . "/../config/mail.php";
    }

    /**
     * Sends an HTML email. Returns true on success, false on failure.
     * $error is filled with the reason when it fails (log it, don't show it to users).
     */
    public function send(string $toEmail, string $toName, string $subject, string $htmlBody, ?string &$error = null): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = $this->cfg["host"];
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->cfg["username"];
            $mail->Password   = $this->cfg["password"];
            $mail->SMTPSecure = $this->cfg["encryption"] === "tls" ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = $this->cfg["port"];

            $mail->setFrom($this->cfg["from_email"], $this->cfg["from_name"]);
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = strip_tags($htmlBody);

            $mail->send();
            return true;
        } catch (Exception $e) {
            $error = $mail->ErrorInfo;
            return false;
        }
    }

    /** Builds the branded OTP email body. */
    public static function otpTemplate(string $name, string $otp): string
    {
        return "
        <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:24px;border:1px solid #eee;border-radius:16px;'>
            <h2 style='color:#1565D8;margin-bottom:0;'>SewaSathi</h2>
            <p style='color:#6B7280;margin-top:4px;'>सेवा घर-घरमै</p>
            <p>Hi {$name},</p>
            <p>Your verification code is:</p>
            <p style='font-size:32px;font-weight:bold;letter-spacing:6px;color:#111827;background:#F8FAFC;padding:16px;border-radius:12px;text-align:center;'>{$otp}</p>
            <p style='color:#6B7280;font-size:13px;'>This code expires in 10 minutes. If you didn't request this, you can ignore this email.</p>
        </div>";
    }
}
