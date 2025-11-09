<?php

declare(strict_types=1);

ensureSessionStarted();
$user = currentUser();
$currentPath = currentAppPath();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Visitor</title>
    <link rel="stylesheet" href="<?= assetUrl('css/style.css') ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <script>
        window.REFERENCE_LATITUDE = <?= json_encode(getReferenceLatitude()) ?>;
        window.REFERENCE_LONGITUDE = <?= json_encode(getReferenceLongitude()) ?>;
        window.ALLOWED_RADIUS_IN_METERS = <?= json_encode(getAllowedRadiusInMeters()) ?>;
    </script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="" defer></script>
</head>

<body>
    <header class="app-header">
        <div class="container header-container">
            <div class="brand">
                <span class="brand-logo">AV</span>
                <div class="brand-text">
                    <span class="brand-name">Absensi Visitor</span>
                    <span class="brand-tagline">Kelola tamu lebih mudah</span>
                </div>
            </div>
            <div class="header-right">
                <?php if (!$user && $currentPath === '/login.php'): ?>
                    <a href="<?= appUrl('loginadmin.php') ?>" class="btn btn-ghost btn-sm header-secondary-action">
                        Login Admin
                    </a>
                <?php endif; ?>
                <?php if ($user && $user['is_admin']): ?>
                    <nav class="header-nav">
                        <a href="<?= appUrl('dashboard.php') ?>" class="<?= $currentPath === '/dashboard.php' ? 'is-active' : '' ?>">Dashboard</a>
                        <a href="<?= appUrl('admin/index.php') ?>" class="<?= str_starts_with($currentPath, '/admin/index.php') ? 'is-active' : '' ?>">Admin</a>
                        <a href="<?= appUrl('admin/buildings.php') ?>" class="<?= str_starts_with($currentPath, '/admin/buildings.php') ? 'is-active' : '' ?>">Gedung</a>
                        <a href="<?= appUrl('admin/rooms.php') ?>" class="<?= str_starts_with($currentPath, '/admin/rooms.php') ? 'is-active' : '' ?>">Ruangan</a>
                        <a href="<?= appUrl('admin/manual_visit.php') ?>" class="<?= str_starts_with($currentPath, '/admin/manual_visit.php') ? 'is-active' : '' ?>">Absen Manual</a>
                    </nav>
                <?php endif; ?>
                <?php if ($user): ?>
                    <form action="<?= appUrl('logout.php') ?>" method="post">
                        <button type="submit" class="btn btn-ghost">Keluar</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <main class="container">