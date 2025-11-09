<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

/**
 * Memulai sesi jika belum dimulai.
 */
function ensureSessionStarted(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Mencari pengguna berdasarkan email.
 *
 * @param string $email
 * @return array|null
 */
function findUserByEmail(string $email): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    return $user ?: null;
}

/**
 * Mengecek kredensial login dan mengatur sesi.
 *
 * @param string $email
 * @param string $password
 * @return bool
 */
function attemptLogin(string $email, string $password): bool
{
    $user = findUserByEmail($email);

    if (!$user) {
        return false;
    }

    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }

    ensureSessionStarted();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['is_admin'] = (bool) ($user['is_admin'] ?? false);

    return true;
}

/**
 * Mendapatkan data pengguna yang sedang login.
 *
 * @return array|null
 */
function currentUser(): ?array
{
    ensureSessionStarted();

    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    return [
        'id'       => (int) $_SESSION['user_id'],
        'name'     => $_SESSION['user_name'],
        'email'    => $_SESSION['user_email'] ?? null,
        'is_admin' => (bool) ($_SESSION['is_admin'] ?? false),
    ];
}

/**
 * Middleware sederhana untuk melindungi halaman.
 */
function requireAuth(): void
{
    if (!currentUser()) {
        header('Location: /login.php');
        exit;
    }
}

function isAdmin(): bool
{
    $user = currentUser();
    return $user !== null && ($user['is_admin'] ?? false);
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        header('Location: /dashboard.php');
        exit;
    }
}

/**
 * Menghapus sesi pengguna.
 */
function logout(): void
{
    ensureSessionStarted();
    session_unset();
    session_destroy();
}


