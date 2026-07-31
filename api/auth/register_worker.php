<?php
/**
 * POST /api/auth/register_worker.php
 * multipart/form-data fields:
 *   name, email, phone, password, profession, experience_years, hourly_rate,
 *   bio, service_area, category_ids[] (one or more service_categories.id)
 * Files:
 *   citizenship_doc (required), cv (required)
 *
 * Matches SRS FR-1.3 / FR-1.4: worker account is created 'pending' and stays
 * invisible to customers until an admin approves the documents.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Mailer.php";

function fail(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(["success" => false, "message" => $message]);
    exit;
}

$name       = trim($_POST["name"] ?? "");
$email      = trim($_POST["email"] ?? "");
$phone      = trim($_POST["phone"] ?? "");
$password   = $_POST["password"] ?? "";
$profession = trim($_POST["profession"] ?? "");
$experience = (int)($_POST["experience_years"] ?? 0);
$rate       = (float)($_POST["hourly_rate"] ?? 0);
$bio        = trim($_POST["bio"] ?? "");
$area       = trim($_POST["service_area"] ?? "");
$categoryIds = $_POST["category_ids"] ?? [];   // array, e.g. category_ids[]=1&category_ids[]=3

if (!$name || !$email || !$password || !$profession) {
    fail(422, "Name, email, password, and profession are required.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail(422, "Please enter a valid email address.");
}
if (strlen($password) < 6) {
    fail(422, "Password must be at least 6 characters.");
}
/**
 * Turns PHP's raw upload error code into something the person can actually
 * act on. Without this, "file too big" and "no file chosen" both produced
 * the same generic "is required" message, which is genuinely confusing —
 * you did choose a file, PHP just silently rejected it before this script
 * ever saw its contents.
 */
function uploadErrorMessage(string $label, int $errorCode): string
{
    return match ($errorCode) {
        UPLOAD_ERR_NO_FILE  => "Please choose a {$label}.",
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
            "That {$label} is too large for this server's current upload limit. Try a smaller file, or ask whoever set up WAMP to raise upload_max_filesize and post_max_size in php.ini (WAMP's default is often just 2MB).",
        UPLOAD_ERR_PARTIAL => "The {$label} upload was interrupted. Please try again.",
        default => "Could not upload the {$label}. Please try again.",
    };
}

if (empty($_FILES["citizenship_doc"]) || $_FILES["citizenship_doc"]["error"] !== UPLOAD_ERR_OK) {
    fail(422, uploadErrorMessage("citizenship document", $_FILES["citizenship_doc"]["error"] ?? UPLOAD_ERR_NO_FILE));
}
if (empty($_FILES["cv"]) || $_FILES["cv"]["error"] !== UPLOAD_ERR_OK) {
    fail(422, uploadErrorMessage("CV/resume", $_FILES["cv"]["error"] ?? UPLOAD_ERR_NO_FILE));
}
if (empty($categoryIds)) {
    fail(422, "Select at least one service category.");
}

$stmt = $pdo->prepare("SELECT id, status FROM users WHERE email = ?");
$stmt->execute([$email]);
$existing = $stmt->fetch();
if ($existing && $existing["status"] === "active") {
    fail(409, "An account with this email already exists.");
}

// ---- File upload handling ----
function saveUpload(array $file, string $folder, array $allowed): ?string
{
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    if (!array_key_exists($ext, $allowed)) return null;
    if ($file["size"] > 5 * 1024 * 1024) return null; // 5MB cap

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file["tmp_name"]);
    finfo_close($finfo);
    if ($mime !== $allowed[$ext]) return null; // don't trust the extension alone

    $filename = bin2hex(random_bytes(16)) . "." . $ext;
    $destDir = __DIR__ . "/../../uploads/{$folder}/";
    if (!is_dir($destDir)) mkdir($destDir, 0755, true);

    if (!move_uploaded_file($file["tmp_name"], $destDir . $filename)) return null;
    return "uploads/{$folder}/{$filename}";
}

$imageOrPdf = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png", "pdf" => "application/pdf"];
$cvTypes = [
    "pdf"  => "application/pdf",
    "doc"  => "application/msword",
    "docx" => "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
];

$citizenshipPath = saveUpload($_FILES["citizenship_doc"], "documents", $imageOrPdf);
if (!$citizenshipPath) {
    fail(422, "Citizenship document must be a JPG, PNG, or PDF under 5MB.");
}

$cvPath = saveUpload($_FILES["cv"], "documents", $cvTypes);
if (!$cvPath) {
    fail(422, "CV must be a PDF, DOC, or DOCX under 5MB.");
}

$passwordHash = password_hash($password, PASSWORD_BCRYPT);

$pdo->beginTransaction();
try {
    if ($existing) {
        $userId = $existing["id"];
        $stmt = $pdo->prepare("UPDATE users SET name=?, phone=?, password_hash=?, role='worker' WHERE id=?");
        $stmt->execute([$name, $phone, $passwordHash, $userId]);

        // clear any previous worker row so we don't get duplicate category rows on re-registration
        $pdo->prepare("DELETE FROM workers WHERE user_id = ?")->execute([$userId]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'worker', 'pending')");
        $stmt->execute([$name, $email, $phone, $passwordHash]);
        $userId = $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare("
        INSERT INTO workers (user_id, profession, experience_years, hourly_rate, bio, service_area, citizenship_doc, cv_document, verification_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$userId, $profession, $experience, $rate, $bio, $area, $citizenshipPath, $cvPath]);
    $workerId = $pdo->lastInsertId();

    $catStmt = $pdo->prepare("INSERT IGNORE INTO worker_services (worker_id, category_id) VALUES (?, ?)");
    foreach ((array)$categoryIds as $catId) {
        $catStmt->execute([$workerId, (int)$catId]);
    }

    // OTP for email verification (same flow as customer)
    $otp = str_pad((string) random_int(0, 999999), 6, "0", STR_PAD_LEFT);
    $expiresAt = date("Y-m-d H:i:s", strtotime("+10 minutes"));
    $pdo->prepare("INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at) VALUES (?, ?, 'registration', ?)")
        ->execute([$userId, $otp, $expiresAt]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Worker registration failed: " . $e->getMessage());
    fail(500, "Registration failed. Please try again.");
}

$mailer = new Mailer();
$error = null;
$mailer->send($email, $name, "Verify your SewaSathi professional account", Mailer::otpTemplate($name, $otp), $error);
if ($error) error_log("OTP email failed for worker {$userId}: {$error}");

echo json_encode([
    "success" => true,
    "message" => "Account created. Verify your email, then wait for admin approval of your documents before you appear to customers.",
    "user_id" => $userId
]);
