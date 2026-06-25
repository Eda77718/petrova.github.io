<?php
// Petrova Database Connection

$host = getenv('PETROVA_DB_HOST') ?: 'localhost';
$db = getenv('PETROVA_DB_NAME') ?: 'petrova';
$user = getenv('PETROVA_DB_USER') ?: 'root';
$pass = getenv('PETROVA_DB_PASS') !== false ? (string)getenv('PETROVA_DB_PASS') : '';
$charset = 'utf8mb4';
$conn = null;

mysqli_report(MYSQLI_REPORT_OFF);
$candidate = @new mysqli($host, $user, $pass, $db);
if (!$candidate->connect_error) {
    $candidate->set_charset($charset);
    $conn = $candidate;
}
