<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/room.php';

requireAuth();
requireAdmin();

$errors = [];
$successMessage = filter_input(INPUT_GET, 'success', FILTER_SANITIZE_SPECIAL_CHARS);
$errorMessage = filter_input(INPUT_GET, 'error', FILTER_SANITIZE_SPECIAL_CHARS);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $isActive = isset($_POST['is_active']);
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    try {
        if ($action === 'create') {
            if ($name === '') {
                $errors[] = 'Nama ruangan wajib diisi.';
            } else {
                createRoom($name, $description !== '' ? $description : null, $isActive);
                header('Location: /admin/rooms.php?success=' . urlencode('Ruangan berhasil ditambahkan.'));
                exit;
            }
        } elseif ($action === 'update' && $id > 0) {
            if ($name === '') {
                $errors[] = 'Nama ruangan wajib diisi.';
            } else {
                updateRoom($id, $name, $description !== '' ? $description : null, $isActive);
                header('Location: /admin/rooms.php?success=' . urlencode('Ruangan berhasil diperbarui.'));
                exit;
            }
        } elseif ($action === 'delete' && $id > 0) {
            deleteRoom($id);
            header('Location: /admin/rooms.php?success=' . urlencode('Ruangan berhasil dihapus.'));
            exit;
        }
    } catch (Throwable $throwable) {
        header('Location: /admin/rooms.php?error=' . urlencode('Terjadi kesalahan saat memproses data ruangan.'));
        exit;
    }
}

$rooms = getRooms(false);
$roomToEdit = null;

if (isset($_GET['edit'])) {
    $roomId = (int) $_GET['edit'];
    $roomToEdit = findRoom($roomId);
}

include __DIR__ . '/../../includes/header.php';
?>

<section class="card card-hero">
    <div class="card-header">
        <div>
            <h1 class="card-title">Pengaturan Ruangan</h1>
            <p class="card-subtitle">Daftar ruangan yang dapat dipilih pengguna saat check-in.</p>
        </div>
        <div class="card-actions">
            <span class="badge">Total: <?= count($rooms) ?></span>
            <?php if ($roomToEdit): ?>
                <a href="/admin/rooms.php" class="btn btn-secondary">Tambah Baru</a>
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
                <th>Deskripsi</th>
                <th>Status</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$rooms): ?>
                <tr>
                    <td colspan="5" class="empty-state">Belum ada ruangan terdaftar.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rooms as $room): ?>
                    <tr>
                        <td><?= htmlspecialchars($room['name']) ?></td>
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


