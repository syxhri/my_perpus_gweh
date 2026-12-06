<?php

require_once __DIR__ . '/helpers.php';

function pengguna_saat_ini(): ?array
{
    mulai_sesi_aman();
    return $_SESSION['user'] ?? null;
}

function wajib_login(): array
{
    $user = pengguna_saat_ini();
    if (!$user) {
        header('Location: login.php', true, 303);
        exit;
    }
    return $user;
}

function csrf_token(): string
{
    mulai_sesi_aman();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . aman(csrf_token()) . '">';
}

function verifikasi_csrf(): void
{
    mulai_sesi_aman();
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid (CSRF token tidak cocok).');
    }
}
