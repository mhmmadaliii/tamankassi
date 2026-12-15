<?php
// File reset password SEMENTARA. Setelah dibuka sekali, HAPUS file ini.
require __DIR__ . '/config.php';

$passwordBaru = 'ZEsTqntmpXHT';

// Ganti password admin pertama, username dikembalikan menjadi "admin"
$st = $pdo->prepare("UPDATE admins SET username='admin', password=? WHERE id=(SELECT MIN(id) FROM admins)");
$st->execute([password_hash($passwordBaru, PASSWORD_DEFAULT)]);

// Buka kunci login (kalau tadi sempat terkunci karena salah berkali-kali)
try {
    $pdo->exec("DELETE FROM login_attempts");
} catch (Exception $e) {
}

echo 'Berhasil. Username: admin. Password: ' . $passwordBaru . ' . SEKARANG HAPUS FILE INI!';
