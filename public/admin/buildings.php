<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';

requireAuth();
requireAdmin();

$errors = [];
$successMessage = filter_input(INPUT_GET, 'success', FILTER_SANITIZE_SPECIAL_CHARS);
$errorMessage = filter_input(INPUT_GET, 'error', FILTER_SANITIZE_SPECIAL_CHARS);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($action === 'delete') {
        if ($id > 0) {
            try {
                $pdo = getPDO();
                $stmt = $pdo->prepare('DELETE FROM buildings WHERE id = :id');
                $stmt->execute(['id' => $id]);
                redirectTo('admin/buildings.php?success=' . urlencode('Gedung berhasil dihapus.'));
            } catch (Throwable $throwable) {
                $errorMessage = 'Terjadi kesalahan saat menghapus gedung.';
            }
        } else {
            $errorMessage = 'Gedung tidak valid.';
        }
    } else {
        $name = trim($_POST['name'] ?? '');
        $latitude = filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT);
        $longitude = filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT);
        $radius = filter_input(INPUT_POST, 'radius_in_meters', FILTER_VALIDATE_FLOAT);
        $isActive = isset($_POST['is_active']);

        if ($name === '') {
            $errors[] = 'Nama gedung wajib diisi.';
        }
        if ($latitude === false || $longitude === false) {
            $errors[] = 'Koordinat gedung tidak valid.';
        }
        if ($radius === false || $radius <= 0) {
            $errors[] = 'Radius harus lebih besar dari 0.';
        }

        if (!$errors) {
            try {
                $pdo = getPDO();

                if ($action === 'create') {
                    $stmt = $pdo->prepare('INSERT INTO buildings (name, latitude, longitude, radius_in_meters, is_active) VALUES (:name, :latitude, :longitude, :radius, :is_active)');
                    $stmt->execute([
                        'name'      => $name,
                        'latitude'  => $latitude,
                        'longitude' => $longitude,
                        'radius'    => $radius,
                        'is_active' => $isActive ? 1 : 0,
                    ]);
                    redirectTo('admin/buildings.php?success=' . urlencode('Gedung berhasil ditambahkan.'));
                }

                if ($action === 'update' && $id > 0) {
                    $stmt = $pdo->prepare('UPDATE buildings SET name = :name, latitude = :latitude, longitude = :longitude, radius_in_meters = :radius, is_active = :is_active WHERE id = :id');
                    $stmt->execute([
                        'name'      => $name,
                        'latitude'  => $latitude,
                        'longitude' => $longitude,
                        'radius'    => $radius,
                        'is_active' => $isActive ? 1 : 0,
                        'id'        => $id,
                    ]);
                    redirectTo('admin/buildings.php?success=' . urlencode('Gedung berhasil diperbarui.'));
                }
            } catch (Throwable $throwable) {
                $errors[] = 'Terjadi kesalahan saat memproses data gedung.';
            }
        }
    }
}

$buildings = getBuildings(false);
$buildingToEdit = null;

if (isset($_GET['edit'])) {
    $buildingId = (int) $_GET['edit'];
    $buildingToEdit = findBuilding($buildingId);
}

include __DIR__ . '/../../includes/header.php';
?>

<section class="card card-hero">
    <div class="card-header">
        <div>
            <h1 class="card-title">Pengaturan Gedung</h1>
            <p class="card-subtitle">Kelola koordinat gedung arsip dan radius absensi.</p>
        </div>
        <div class="card-actions">
            <span class="badge">Total: <?= count($buildings) ?></span>
            <?php if ($buildingToEdit): ?>
                <a href="<?= appUrl('admin/buildings.php') ?>" class="btn btn-secondary">Tambah Gedung</a>
            <?php endif; ?>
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

    <?php if ($errorMessage): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="form">
        <input type="hidden" name="action" value="<?= $buildingToEdit ? 'update' : 'create' ?>">
        <?php if ($buildingToEdit): ?>
            <input type="hidden" name="id" value="<?= (int) $buildingToEdit['id'] ?>">
        <?php endif; ?>
        <div class="form-grid two-columns">
            <label class="form-field">
                <span>Nama Gedung</span>
                <input type="text" name="name" value="<?= htmlspecialchars($buildingToEdit['name'] ?? '') ?>" required>
            </label>
            <label class="form-field">
                <span>Status</span>
                <label class="switch">
                    <input type="checkbox" name="is_active" <?= ($buildingToEdit['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <span>Aktif</span>
                </label>
            </label>
        </div>
        <div class="form-grid two-columns">
            <label class="form-field">
                <span>Latitude</span>
                <input type="number" name="latitude" step="0.000001" value="<?= htmlspecialchars((string) ($buildingToEdit['latitude'] ?? '')) ?>" required>
            </label>
            <label class="form-field">
                <span>Longitude</span>
                <input type="number" name="longitude" step="0.000001" value="<?= htmlspecialchars((string) ($buildingToEdit['longitude'] ?? '')) ?>" required>
            </label>
        </div>
        <label class="form-field">
            <span>Radius (meter)</span>
            <input type="number" name="radius_in_meters" step="1" min="1" value="<?= htmlspecialchars((string) ($buildingToEdit['radius_in_meters'] ?? '1000')) ?>" required>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $buildingToEdit ? 'Simpan Perubahan' : 'Tambah Gedung' ?></button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Koordinat</th>
                    <th>Radius (m)</th>
                    <th>Status</th>
                    <th>Diperbarui</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$buildings): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Belum ada data gedung.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($buildings as $building): ?>
                        <tr>
                            <td><?= htmlspecialchars($building['name']) ?></td>
                            <td><?= $building['latitude'] ?>, <?= $building['longitude'] ?></td>
                            <td><?= number_format((float) $building['radius_in_meters'], 2) ?></td>
                            <td>
                                <span class="badge <?= $building['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $building['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td><?= (new DateTime($building['updated_at']))->format('d M Y H:i') ?></td>
                            <td class="table-actions">
                                <a class="btn btn-secondary btn-sm" href="<?= appUrl('admin/buildings.php?edit=' . (int) $building['id']) ?>">Edit</a>
                                <form method="post" action="<?= appUrl('admin/buildings.php') ?>" class="inline-form" onsubmit="return confirm('Hapus data gedung ini?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $building['id'] ?>">
                                    <button type="submit" class="btn btn-secondary btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>