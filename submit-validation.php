<?php
// ----------------------------------------------------
// NikkelSoft – Ludinity User Validation Form Handler
// Hosting: Hostnet (shared hosting compatible)
// Mailer:  PHPMailer via SMTP
// ----------------------------------------------------

require_once __DIR__ . '/vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/vendor/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ── SMTP configuration ──────────────────────────────────
// Fill in your Hostnet (or other provider) SMTP credentials.
// Hostnet outgoing SMTP: smtp.hostnet.nl, port 587, STARTTLS
define('SMTP_HOST',     'smtp.hostnet.nl');
define('SMTP_PORT',     587);
define('SMTP_SECURE',   PHPMailer::ENCRYPTION_STARTTLS);
define('SMTP_USERNAME', 'eric.nikkelen@nikkelsoft.com');  // your full email address
define('SMTP_PASSWORD', 'Nr321300;NikkelSoft');       // replace with your SMTP password

define('MAIL_FROM',     'eric.nikkelen@nikkelsoft.com');
define('MAIL_FROM_NAME','Eric at NikkelSoft');
define('ADMIN_TO',      'eric.nikkelen@nikkelsoft.com');
// ───────────────────────────────────────────────────────

function clean($value) {
    return trim(str_replace(["\r", "\n"], " ", (string)$value));
}

function sendMail(string $to, string $toName, string $subject, string $body): bool {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($to, $toName);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->isHTML(false);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer error to {$to}: " . $mail->ErrorInfo);
        return false;
    }
}

// ── Request validation ──────────────────────────────────

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo "Method Not Allowed";
    exit;
}

// Honeypot: bots that fill the hidden field get a silent redirect
if (!empty($_POST["website"])) {
    header("Location: /thank-you.html");
    exit;
}

$requiredFields = [
    "name", "email", "message"
];

$missing = [];
foreach ($requiredFields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === "") {
        $missing[] = $field;
    }
}
if (!empty($missing)) {
    http_response_code(400);
    echo "Missing required fields: " . implode(", ", $missing);
    exit;
}

$email = clean($_POST["email"]);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo "Invalid email address.";
    exit;
}

$name = clean($_POST["name"]);
// Message is free text — keep line breaks, just trim.
$message = trim((string)$_POST["message"]);

// Optional extras sent by the /contribute/ form; absent on the
// early-access form, so both keep working against this one handler.
$isContribute = (($_POST["source"] ?? "") === "contribute");
$interest = [];
if (isset($_POST["interest"]) && is_array($_POST["interest"])) {
    foreach ($_POST["interest"] as $item) {
        $item = clean($item);
        if ($item !== "") $interest[] = $item;
    }
}

$sep = str_repeat("-", 56);

// ── Admin notification ───────────────────────────────────

$adminLines = [
    $isContribute ? "New Ludinity contribution offer" : "New Ludinity early-access / contact message",
    $sep,
    "Name:  $name",
    "Email: $email",
];
if (!empty($interest)) {
    $adminLines[] = "";
    $adminLines[] = "Wants to contribute by:";
    foreach ($interest as $item) {
        $adminLines[] = "- $item";
    }
}
$adminLines[] = "";
$adminLines[] = "Message:";
$adminLines[] = $message;
$adminBody = implode("\n", $adminLines);

$adminSubject = $isContribute ? "Ludinity – New Contribution Offer" : "Ludinity – New Early-Access Message";
$sentAdmin = sendMail(ADMIN_TO, "Eric Nikkelen", $adminSubject, $adminBody);

// ── Mailing list ─────────────────────────────────────────
$csvFile = __DIR__ . '/data/mailinglist.csv';
$isNew   = !file_exists($csvFile);
$fh      = fopen($csvFile, 'a');
if ($fh) {
    if ($isNew) {
        fputcsv($fh, ['Date', 'Name', 'Email']);
    }
    fputcsv($fh, [date('Y-m-d H:i:s'), $name, $email]);
    fclose($fh);
}

// ── Participant confirmation ─────────────────────────────

if ($isContribute) {
    $confirmBody = implode("\n", [
        "Hi $name,",
        "",
        "Thanks for offering to help build Ludinity — that genuinely",
        "means a lot at this stage.",
        "",
        "We'll get back to you personally to follow up on your offer.",
        "",
        "Below is a copy of your message for your own reference.",
        "",
        $sep,
        $message,
        $sep,
        "",
        "Have questions or thoughts to add? Just reply to this email.",
        "",
        "Eric Nikkelen",
        "NikkelSoft · nikkelsoft.com",
    ]);
    sendMail($email, $name, "Ludinity – Thanks for offering to contribute!", $confirmBody);
} else {
    $confirmBody = implode("\n", [
        "Hi $name,",
        "",
        "Thanks for reaching out about Ludinity.",
        "",
        "You're now on the early access list. We'll reach out personally",
        "when Ludinity is ready to launch — no spam, just the launch.",
        "",
        "Below is a copy of your message for your own reference.",
        "",
        $sep,
        $message,
        $sep,
        "",
        "Have questions or thoughts to add? Just reply to this email.",
        "",
        "Eric Nikkelen",
        "NikkelSoft · nikkelsoft.com",
    ]);
    sendMail($email, $name, "Ludinity – Thanks for your message!", $confirmBody);
}

// ── Respond ──────────────────────────────────────────────

if ($sentAdmin) {
    header("Location: /thank-you.html");
    exit;
} else {
    http_response_code(500);
    echo "Failed to process submission. Please try again.";
}
