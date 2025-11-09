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
 * Mencari pengguna berdasarkan username.
 *
 * @param string $username
 * @return array|null
 */
function findUserByUsername(string $username): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    return $user ?: null;
}

/**
 * Mengecek kredensial login dan mengatur sesi.
 *
 * @param string $username
 * @param string $password
 * @return bool
 */
function attemptLogin(string $username, string $password): bool
{
    $user = findUserByUsername($username);

    if (!$user) {
        return false;
    }

    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }

    ensureSessionStarted();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_username'] = $user['username'];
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
        'username' => $_SESSION['user_username'] ?? null,
        'is_admin' => (bool) ($_SESSION['is_admin'] ?? false),
    ];
}

/**
 * Middleware sederhana untuk melindungi halaman.
 */
function requireAuth(): void
{
    if (!currentUser()) {
        redirectTo('login.php');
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
        redirectTo('dashboard.php');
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
