<?php
// includes/config.php
// Konfigurasi koneksi database EVOTIX.ID

define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // default XAMPP
define('DB_PASS', '');            // default XAMPP kosong
define('DB_NAME', 'evotix_db');

define('SITE_NAME', 'EVOTIX.ID');
define('SITE_URL', 'http://localhost/evotix');

// Koneksi ke MySQL
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:40px;background:#1a0a08;color:#FE7F42;text-align:center;">
        <h2>⚠️ Koneksi Database Gagal</h2>
        <p>Pastikan XAMPP sudah aktif dan database <strong>evotix_db</strong> sudah dibuat.</p>
        <p style="color:#7A4B47;font-size:14px;">Error: ' . $conn->connect_error . '</p>
    </div>');
}

$conn->set_charset("utf8mb4");

// =============================================
// FUNGSI HELPER
// =============================================

// Format rupiah
function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Bersihkan input
function clean($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($data))));
}

// Cek login
function isLogin() {
    return isset($_SESSION['user_id']);
}

// Cek admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// Generate kode booking unik
function generateKodeBooking() {
    return 'EVX-' . strtoupper(substr(uniqid(), -6)) . '-' . rand(100, 999);
}

session_start();
?>
