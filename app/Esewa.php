<?php
/**
 * SewaSathi - eSewa ePay v2 integration.
 *
 * Implements the three-step flow eSewa requires:
 *   1. INITIATE — build an HMAC-SHA256-signed form, browser auto-submits it to eSewa.
 *   2. CALLBACK — eSewa redirects back with a base64-encoded, signed JSON payload.
 *   3. VERIFY   — never trust the redirect alone; re-confirm via eSewa's status API.
 *
 * This "verify twice" pattern matters: a signed redirect proves the message
 * came from eSewa, but not that it hasn't been replayed. The status-API call
 * is what actually protects against someone re-submitting an old success URL.
 */

class Esewa
{
    private array $cfg;
    private array $env;

    public function __construct()
    {
        $this->cfg = require __DIR__ . "/../config/esewa.php";
        $this->env = $this->cfg[$this->cfg["environment"]];
    }

    /**
     * Builds the signed field set for the payment form.
     * $amount fields are the breakdown; total_amount is calculated here so
     * it can never drift from amount + charges.
     *
     * success_url/failure_url are NOT part of eSewa's signed fields, so they
     * can safely be overridden per call (e.g. a membership payment routes to
     * a different callback than a booking payment) without touching the signature.
     */
    public function buildPaymentFields(string $transactionUuid, float $amount, float $taxAmount = 0, float $serviceCharge = 0, float $deliveryCharge = 0, ?string $successUrl = null, ?string $failureUrl = null): array
    {
        // FIXED BUG: the signature must be computed from the EXACT SAME string
        // that gets sent as the total_amount form field. The previous version
        // signed PHP's raw float-to-string (e.g. "500" for a whole number)
        // but sent number_format()'d "500.00" as the actual field — eSewa
        // recomputes the signature from what it actually received ("500.00"),
        // so it could never match what was signed ("500"). This is what
        // produced the ES104 "Invalid payload signature" error. Every amount
        // field below is formatted ONCE and that same string is reused for
        // both the signature message and the returned field.
        $amountStr         = number_format($amount, 2, ".", "");
        $taxAmountStr       = number_format($taxAmount, 2, ".", "");
        $serviceChargeStr   = number_format($serviceCharge, 2, ".", "");
        $deliveryChargeStr  = number_format($deliveryCharge, 2, ".", "");
        $totalAmountStr     = number_format($amount + $taxAmount + $serviceCharge + $deliveryCharge, 2, ".", "");

        $signedFieldNames = "total_amount,transaction_uuid,product_code";
        $message = "total_amount={$totalAmountStr},transaction_uuid={$transactionUuid},product_code={$this->env['product_code']}";
        $signature = base64_encode(hash_hmac("sha256", $message, $this->env["secret_key"], true));

        return [
            "amount"                  => $amountStr,
            "tax_amount"              => $taxAmountStr,
            "total_amount"            => $totalAmountStr,
            "transaction_uuid"        => $transactionUuid,
            "product_code"            => $this->env["product_code"],
            "product_service_charge"  => $serviceChargeStr,
            "product_delivery_charge" => $deliveryChargeStr,
            "success_url"             => $successUrl ?? $this->cfg["success_url"],
            "failure_url"             => $failureUrl ?? $this->cfg["failure_url"],
            "signed_field_names"      => $signedFieldNames,
            "signature"               => $signature,
        ];
    }

    public function formUrl(): string
    {
        return $this->env["form_url"];
    }

    /** The app's own base URL (same host as success_url/failure_url) — used to build endpoint-specific callbacks. */
    public function appBaseUrl(): string
    {
        return preg_replace("#/api/payment/success\.php$#", "", $this->cfg["success_url"]);
    }

    /**
     * Decodes eSewa's base64 callback payload and verifies its signature.
     * Returns the decoded array on success, or null if the signature is invalid.
     */
    public function decodeAndVerifyCallback(string $base64Data): ?array
    {
        $json = base64_decode($base64Data, true);
        if ($json === false) return null;

        $data = json_decode($json, true);
        if (!$data || !isset($data["signature"], $data["signed_field_names"])) return null;

        $fields = explode(",", $data["signed_field_names"]);
        $parts = [];
        foreach ($fields as $field) {
            if (!isset($data[$field])) return null;
            $parts[] = "{$field}={$data[$field]}";
        }
        $message = implode(",", $parts);

        $expectedSignature = base64_encode(hash_hmac("sha256", $message, $this->env["secret_key"], true));

        // timing-safe comparison — don't use ==
        if (!hash_equals($expectedSignature, $data["signature"])) {
            return null;
        }

        return $data;
    }

    /**
     * Calls eSewa's transaction-status API. This is the defense-in-depth step —
     * a booking should only be marked paid after THIS returns status COMPLETE,
     * not just because the redirect looked right.
     */
    public function checkStatus(string $transactionUuid, float $totalAmount): ?array
    {
        $url = $this->env["status_url"] . "?" . http_build_query([
            "product_code"     => $this->env["product_code"],
            "total_amount"     => number_format($totalAmount, 2, ".", ""),
            "transaction_uuid" => $transactionUuid,
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,   // never hang forever — fall back to "pending" instead
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            error_log("eSewa status check: cURL failed for {$url} — {$curlError}");
            return null;
        }
        if ($httpCode !== 200) {
            error_log("eSewa status check: HTTP {$httpCode} from {$url} — response: " . substr($response, 0, 300));
            return null;
        }

        $data = json_decode($response, true);
        if (!$data) {
            error_log("eSewa status check: could not parse JSON response from {$url} — raw: " . substr($response, 0, 300));
        }
        return $data ?: null;
    }
}
