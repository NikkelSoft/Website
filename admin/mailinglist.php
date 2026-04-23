<?php
// ----------------------------------------------------
// NikkelSoft – Mailing list download (password protected)
// Visit: /admin/mailinglist.php
// ----------------------------------------------------

define('ADMIN_PASSWORD', 'Nr321300;NikkelSoft');

$csvFile = __DIR__ . '/../data/mailinglist.csv';

// Basic password check via query string: ?key=yourpassword
if (!isset($_GET['key']) || $_GET['key'] !== ADMIN_PASSWORD) {
    http_response_code(401);
    echo '401 Unauthorized — append ?key=yourpassword to the URL.';
    exit;
}

if (!file_exists($csvFile)) {
    echo 'No submissions yet.';
    exit;
}

// Stream the CSV as a download
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="modelstudio-mailinglist-' . date('Y-m-d') . '.csv"');
header('Pragma: no-cache');

readfile($csvFile);
exit;
