<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';

requireAuth();
requireAdmin();

$errors = [];
$successMessage = null;

$latitude = getReferenceLatitude();
$longitude = getReferenceLongitude();
$radius = getAllowedRadiusInMeters();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $latitudeInput = filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT);
    $longitudeInput = filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT);
    $radiusInput = filter_input(INPUT_POST, 'radius', FILTER_VALIDATE_FLOAT);

    if ($latitudeInput === false || $longitudeInput === false) {
        $errors[] = 'Koordinat tidak valid.';
    }

    if ($radiusInput === false || $radiusInput <= 0) {
        $errors[] = 'Radius harus bernilai lebih besar dari 0.';
    }

    if (!$errors) {
        setAppSetting('reference_latitude', (string) $latitudeInput);
        setAppSetting('reference_longitude', (string) $longitudeInput);
        setAppSetting('allowed_radius_in_meters', (string) $radiusInput);

        $latitude = $latitudeInput;
        $longitude = $longitudeInput;
        $radius = $radiusInput;

        $successMessage = 'Pengaturan lokasi berhasil diperbarui.';
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<section class="card card-hero">
    <div class="card-header">
        <div>
            <h1 class="card-title">Pengaturan Lokasi Gedung</h1>
            <p class="card-subtitle">Atur koordinat gedung dan radius absensi yang diizinkan.</p>
        </div>
        <div class="card-actions">
            <span class="badge">Radius saat ini: <?= htmlspecialchars((string) $radius) ?> m</span>
            <a href="<?= appUrl('admin/index.php') ?>" class="btn btn-secondary">Kembali</a>
        </div>
    </div>
</section>

<section class="card">
    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($successMessage): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($successMessage) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="form">
        <div class="form-grid two-columns">
            <label class="form-field">
                <span>Latitude Gedung</span>
                <input type="number" step="0.000001" name="latitude" value="<?= htmlspecialchars((string) $latitude) ?>" required>
            </label>
            <label class="form-field">
                <span>Longitude Gedung</span>
                <input type="number" step="0.000001" name="longitude" value="<?= htmlspecialchars((string) $longitude) ?>" required>
            </label>
        </div>
        <label class="form-field">
            <span>Radius Diizinkan (meter)</span>
            <input type="number" step="1" min="1" name="radius" value="<?= htmlspecialchars((string) $radius) ?>" required>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
        </div>
    </form>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>


