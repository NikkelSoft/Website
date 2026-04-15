<?php
// ----------------------------------------------------
// NikkelSoft – Model Studio User Validation Form Handler
// Hosting: Hostnet (shared hosting compatible)
// ----------------------------------------------------

// CHANGE THIS IF NEEDED
$to = "eric.nikkelen@nikkelsoft.com";
$subject = "Model Studio – User Validation Submission";

// Simple sanitization
function clean($value) {
    return trim(str_replace(["\r", "\n"], " ", (string)$value));
}

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo "Method Not Allowed";
    exit;
}

// Required fields (must match form names exactly)
$requiredFields = [
    "name",
    "email",
    "robotCheck",
    "q1","q2","q3","q4","q5",
    "q6","q7","q8","q9","q10"
];

// Check for missing fields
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

// Validate email
$email = clean($_POST["email"]);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo "Invalid email address.";
    exit;
}

$name = clean($_POST["name"]);

// Build email body
$lines = [];
$lines[] = "New Model Studio user validation submission";
$lines[] = "--------------------------------------------";
$lines[] = "Name:  " . $name;
$lines[] = "Email: " . $email;
$lines[] = "";
for ($i = 1; $i <= 10; $i++) {
    $key = "q" . $i;
    $lines[] = "Question $i:";
    $lines[] = trim($_POST[$key]);
    $lines[] = "";
}

$message = implode("\n", $lines);

// Email headers
$fromDomain = $_SERVER["HTTP_HOST"];
$headers = [];
$headers[] = "From: NikkelSoft Validation <no-reply@{$fromDomain}>";
$headers[] = "Reply-To: {$name} <{$email}>";
$headers[] = "MIME-Version: 1.0";
$headers[] = "Content-Type: text/plain; charset=UTF-8";

// Send email
$sent = mail(
    $to,
    $subject,
    $message,
    implode("\r\n", $headers)
);

if ($sent) {
    // Redirect to thank-you page
    header("Location: /thank-you.html");
    exit;
} else {
    http_response_code(500);
    echo "Failed to send email.";
}
