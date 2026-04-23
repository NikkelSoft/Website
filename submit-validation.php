<?php
// ----------------------------------------------------
// NikkelSoft – Model Studio User Validation Form Handler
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
    "name", "email",
    "q1","q2","q3","q4","q5","q7","q8","q9"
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

// ── Build Q&A block ─────────────────────────────────────

$questions = [
    1  => "What is your role — and in what context do you work or learn?",
    2  => "What types of interactive learning content do you currently use or create, and which do you find most effective?",
    3  => "Which tools or platforms do you currently use for interactive learning?",
    4  => "What are your biggest frustrations with your current tools?",
    5  => "How many separate tools or subscriptions do you rely on, and what does this cost you per year?",
    6  => "How do your learners access interactive content, and what barriers get in the way?",
    7  => "If you could design your ideal interactive learning tool from scratch, what would it look like?",
    8  => "Would you want to create and share — or even sell — your own interactive learning material?",
    9  => "How would you prefer to pay for a tool like this?",
    10 => "Would you be willing to financially support the development of Model Studio?",
    11 => "Anything else you'd like to share?",
];

$sep = str_repeat("-", 56);
$qaLines = [];
for ($i = 1; $i <= 11; $i++) {
    $qaLines[] = "Q$i. " . $questions[$i];
    $qaLines[] = "A:  " . trim(clean($_POST["q$i"]));
    $qaLines[] = "";
}
$qaBlock = implode("\n", $qaLines);

// ── Admin notification ───────────────────────────────────

$adminBody = implode("\n", [
    "New Model Studio validation submission",
    $sep,
    "Name:  $name",
    "Email: $email",
    "",
    $qaBlock,
]);

$sentAdmin = sendMail(ADMIN_TO, "Eric Nikkelen", "Model Studio – New Validation Submission", $adminBody);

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

$confirmBody = implode("\n", [
    "Hi $name,",
    "",
    "Thank you for sharing your experience with us.",
    "Your input directly shapes what we build in Model Studio.",
    "",
    "You're now on the early access list. We'll reach out personally",
    "when Model Studio is ready to launch — no spam, just the launch.",
    "",
    "Below is a copy of your answers for your own reference.",
    "",
    $sep,
    $qaBlock,
    $sep,
    "",
    "Have questions or thoughts to add? Just reply to this email.",
    "",
    "Eric Nikkelen",
    "NikkelSoft · modelstudio.io",
]);

sendMail($email, $name, "Model Studio – Thank you for your input!", $confirmBody);

// ── Respond ──────────────────────────────────────────────

if ($sentAdmin) {
    header("Location: /thank-you.html");
    exit;
} else {
    http_response_code(500);
    echo "Failed to process submission. Please try again.";
}
