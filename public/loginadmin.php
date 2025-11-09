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
    $errors[] = 'Username wajib diisi.';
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
    <h1 class="card-title">Masuk</h1>
    <p class="card-subtitle">Gunakan akun yang telah terdaftar untuk melanjutkan.</p>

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
            <span>Username</span>
            <input type="text" name="username" placeholder="Username" required>
        </label>
        <label class="form-field">
            <span>Password</span>
            <input type="password" name="password" placeholder="Password" required>
        </label>
        <button type="submit" class="btn btn-primary btn-full">Masuk</button>
    </form>
    <p class="note">Butuh bantuan? Hubungi admin untuk membuat atau mereset akun Anda.</p>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>