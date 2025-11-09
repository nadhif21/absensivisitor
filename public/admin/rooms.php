<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/room.php';

requireAuth();
requireAdmin();

$buildings = getBuildings(false);
$buildingFilterParam = $_GET['building_id'] ?? '0';
if (!is_numeric($buildingFilterParam)) {
    $buildingFilterParam = '0';
}
$selectedBuildingId = (int) $buildingFilterParam;

$errors = [];
$successMessage = filter_input(INPUT_GET, 'success', FILTER_SANITIZE_SPECIAL_CHARS);
$errorMessage = filter_input(INPUT_GET, 'error', FILTER_SANITIZE_SPECIAL_CHARS);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $isActive = isset($_POST['is_active']);
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $buildingId = isset($_POST['building_id']) ? (int) $_POST['building_id'] : 0;
    $building = $buildingId > 0 ? findBuilding($buildingId) : null;

    if ($buildingId > 0) {
        $selectedBuildingId = $buildingId;
    }

    try {
        if ($action === 'create') {
            if ($name === '') {
                $errors[] = 'Nama ruangan wajib diisi.';
            } elseif (!$building) {
                $errors[] = 'Pilih gedung untuk ruangan ini.';
            } else {
                createRoom($building['id'], $name, $description !== '' ? $description : null, $isActive);
                header('Location: /admin/rooms.php?building_id=' . $building['id'] . '&success=' . urlencode('Ruangan berhasil ditambahkan.'));
                exit;
            }
        } elseif ($action === 'update' && $id > 0) {
            if ($name === '') {
                $errors[] = 'Nama ruangan wajib diisi.';
            } elseif (!$building) {
                $errors[] = 'Pilih gedung untuk ruangan ini.';
            } else {
                updateRoom($id, $building['id'], $name, $description !== '' ? $description : null, $isActive);
                header('Location: /admin/rooms.php?building_id=' . $building['id'] . '&success=' . urlencode('Ruangan berhasil diperbarui.'));
                exit;
            }
        } elseif ($action === 'delete' && $id > 0) {
            $room = findRoom($id);
            if ($room) {
                $selectedBuildingId = (int) $room['building_id'];
            }
            deleteRoom($id);
            header('Location: /admin/rooms.php?building_id=' . ($selectedBuildingId ?: 0) . '&success=' . urlencode('Ruangan berhasil dihapus.'));
            exit;
        }
    } catch (Throwable $throwable) {
        header('Location: /admin/rooms.php?building_id=' . ($selectedBuildingId ?: 0) . '&error=' . urlencode('Terjadi kesalahan saat memproses data ruangan.'));
        exit;
    }
}

$roomToEdit = null;

$formBuildingId = 0;
if (isset($_GET['edit'])) {
    $roomId = (int) $_GET['edit'];
    $roomToEdit = findRoom($roomId);
    if ($roomToEdit) {
        $selectedBuildingId = (int) $roomToEdit['building_id'];
    }
}

$rooms = $selectedBuildingId > 0 ? getRooms(false, $selectedBuildingId) : getRooms(false);
$formBuildingId = (int) ($roomToEdit['building_id'] ?? ($selectedBuildingId > 0 ? $selectedBuildingId : ($buildings[0]['id'] ?? 0)));

include __DIR__ . '/../../includes/header.php';
?>

<section class="card card-hero">
    <div class="card-header">
        <div>
            <h1 class="card-title">Pengaturan Ruangan</h1>
            <p class="card-subtitle">Daftar ruangan yang dapat dipilih pengguna saat check-in.</p>
        </div>
        <div class="card-actions">
            <?php if ($buildings): ?>
                <form method="get" class="inline-form">
                    <?php if ($roomToEdit): ?>
                        <input type="hidden" name="edit" value="<?= (int) $roomToEdit['id'] ?>">
                    <?php endif; ?>
                    <label class="form-field" style="margin: 0">
                        <span style="display: none">Gedung</span>
                        <select name="building_id" onchange="this.form.submit()">
                            <option value="0" <?= $selectedBuildingId === 0 ? 'selected' : '' ?>>Semua Gedung</option>
                            <?php foreach ($buildings as $buildingItem): ?>
                                <option value="<?= (int) $buildingItem['id'] ?>" <?= $selectedBuildingId === (int) $buildingItem['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($buildingItem['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </form>
            <?php endif; ?>
            <span class="badge">Total: <?= count($rooms) ?></span>
            <?php if ($roomToEdit): ?>
                <a href="/admin/rooms.php?building_id=<?= $selectedBuildingId ?: 0 ?>" class="btn btn-secondary">Tambah Baru</a>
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
        <input type="hidden" name="action" value="<?= $roomToEdit ? 'update' : 'create' ?>">
        <?php if ($roomToEdit): ?>
            <input type="hidden" name="id" value="<?= (int) $roomToEdit['id'] ?>">
        <?php endif; ?>
        <div class="form-grid two-columns">
            <label class="form-field">
                <span>Gedung</span>
                <?php if (!$buildings): ?>
                    <p class="empty-state">Belum ada gedung terdaftar. Tambahkan gedung terlebih dahulu.</p>
                <?php else: ?>
                    <select name="building_id" required>
                        <option value="">-- Pilih gedung --</option>
                        <?php foreach ($buildings as $buildingItem): ?>
                            <option value="<?= (int) $buildingItem['id'] ?>" <?= $formBuildingId === (int) $buildingItem['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($buildingItem['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </label>
            <label class="form-field">
                <span>Nama Ruangan</span>
                <input type="text" name="name" value="<?= htmlspecialchars($roomToEdit['name'] ?? '') ?>" required>
            </label>
            <label class="form-field">
                <span>Status</span>
                <label class="switch">
                    <input type="checkbox" name="is_active" <?= ($roomToEdit['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <span>Aktif</span>
                </label>
            </label>
        </div>
        <label class="form-field">
            <span>Deskripsi (opsional)</span>
            <textarea name="description" rows="2"><?= htmlspecialchars($roomToEdit['description'] ?? '') ?></textarea>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $roomToEdit ? 'Simpan Perubahan' : 'Tambah Ruangan' ?></button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Nama</th>
                <th>Gedung</th>
                <th>Deskripsi</th>
                <th>Status</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$rooms): ?>
                <tr>
                    <td colspan="6" class="empty-state">Belum ada ruangan terdaftar.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rooms as $room): ?>
                    <tr>
                        <td><?= htmlspecialchars($room['name']) ?></td>
                        <td><?= htmlspecialchars($room['building_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($room['description'] ?? '-') ?></td>
                        <td>
                            <span class="badge <?= $room['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                                <?= $room['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td><?= (new DateTime($room['created_at']))->format('d M Y H:i') ?></td>
                        <td class="table-actions">
                            <a class="btn btn-secondary btn-sm" href="/admin/rooms.php?edit=<?= (int) $room['id'] ?>">Edit</a>
                            <form method="post" action="/admin/rooms.php" class="inline-form" onsubmit="return confirm('Hapus ruangan ini?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $room['id'] ?>">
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


