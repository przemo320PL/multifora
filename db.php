<?php
if (session_status() === PHP_SESSION_NONE) {
    // Blokada Session Hijacking oraz dostępności ciasteczek dla JavaScriptu (XSS)
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Strict');
    session_start();
}

$host = 'localhost';
$db   = 'retro_groups';
$user = 'root'; // Wpisz użytkownika bazy danych na serwerze docelowym
$pass = '';     // Wpisz hasło bazy danych

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false, // Bezwarunkowa ochrona przed SQL Injection
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     error_log($e->getMessage()); // Logowanie błędów na serwerze, ukryte przed użytkownikiem
     die("Błąd krytyczny systemu. Spróbuj ponownie później.");
}

// System ochrony przed Cross-Site Request Forgery (CSRF)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function check_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>