<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

ensureSessionStarted();
if (currentUser()) {
    header('Location: /dashboard.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!$email) {
        $errors[] = 'Email tidak valid.';
    }

    if (trim($password) === '') {
        $errors[] = 'Password wajib diisi.';
    }

    if (!$errors) {
        $authenticated = attemptLogin($email, $password);

        if ($authenticated) {
            header('Location: /dashboard.php');
            exit;
        }

        $errors[] = 'Email atau password salah.';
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
            <span>Email</span>
            <input type="email" name="email" placeholder="nama@perusahaan.com" required>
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


