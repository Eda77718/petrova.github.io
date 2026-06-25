<?php
require_once __DIR__ . '/url.php';
// Petrova Database Migration Script
// Run this in your browser: http://localhost/petrova/migrate.php

$host = 'localhost';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die("Bağlantı hatası: " . $conn->connect_error);
}

$sql = file_get_contents('database.sql');

if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
    echo "<h1>Petrova Veritabanı Başarıyla Oluşturuldu!</h1>";
    echo "<p>Artık tüm veriler MySQL üzerinden yönetilebilir.</p>";
    echo "<a href='" . htmlspecialchars(petrova_url('index.php'), ENT_QUOTES, 'UTF-8') . "'>Anasayfaya Dön</a>";
} else {
    echo "Hata: " . $conn->error;
}

$conn->close();
?>
