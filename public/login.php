<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

ensureSessionStarted();
if (currentUser()) {
    redirectTo('dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '') {
        $errors[] = 'Username tidak valid.';
    }

    if (trim($password) === '') {
        $errors[] = 'Password wajib diisi.';
    }

    if (!$errors) {
        $authenticated = attemptLogin($username, $password);

        if ($authenticated) {
            redirectTo('dashboard.php');
        }

        $errors[] = 'Username atau password salah.';
    }
}

include __DIR__ . '/../includes/header.php';
?>

<section class="card card-auth">
    <h1 class="card-title">Absensi Visitor</h1>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="form">
        <label class="form-field">
            <input type="hidden" name="username" value="user" required>
        </label>
        <label class="form-field">
            <input type="hidden" name="password" value="password123" required>
        </label>
        <button type="submit" class="btn btn-primary btn-full">Lanjutkan</button>
    </form>
</section>