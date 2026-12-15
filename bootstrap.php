<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/db.php';
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function require_user(): int {
    if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
    return (int)$_SESSION['user_id'];
}
function verify_csrf(): void {
    $token = (string)($_POST['csrf'] ?? '');
    if (!hash_equals(csrf_token(), $token)) { http_response_code(403); exit('Недействительный CSRF-токен'); }
}
