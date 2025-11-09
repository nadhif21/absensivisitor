<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/visit.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/room.php';

requireAuth();
requireAdmin();

$pdo = getPDO();
$usersStmt = $pdo->query('SELECT id, full_name FROM users ORDER BY full_name ASC');
$users = $usersStmt->fetchAll();

$rooms = getRooms(false);
$buildings = getBuildings(false);

$errors = [];
$successMessage = null;
$userId = 0;
$fullName = '';
$npk = '';
$unit = '';
$purpose = '';
$roomsSelected = [];
$status = 'checked_in';
$checkInAt = date('Y-m-d\TH:i');
$checkOutAt = '';
$deviceId = '';
$buildingId = 0;
$checkInLatitude = '';
$checkInLongitude = '';
$checkOutLatitude = '';
$checkOutLongitude = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) ($_POST['user_id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $npk = trim($_POST['npk'] ?? '');
    $unit = trim($_POST['unit'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');
    $roomsSelected = $_POST['rooms'] ?? [];
    $status = $_POST['status'] === 'checked_out' ? 'checked_out' : 'checked_in';
    $checkInAt = $_POST['check_in_at'] ?? '';
    $checkOutAt = $_POST['check_out_at'] ?? '';
    $deviceId = trim($_POST['device_id'] ?? '');
    $buildingId = isset($_POST['building_id']) ? (int) $_POST['building_id'] : 0;
    $checkInLatitude = $_POST['check_in_latitude'] !== '' ? (float) $_POST['check_in_latitude'] : null;
    $checkInLongitude = $_POST['check_in_longitude'] !== '' ? (float) $_POST['check_in_longitude'] : null;
    $checkOutLatitude = $_POST['check_out_latitude'] !== '' ? (float) $_POST['check_out_latitude'] : null;
    $checkOutLongitude = $_POST['check_out_longitude'] !== '' ? (float) $_POST['check_out_longitude'] : null;

    if ($userId <= 0) {
        $errors[] = 'Pilih akun pengguna.';
    }

    if ($fullName === '' || $npk === '' || $unit === '' || $purpose === '') {
        $errors[] = 'Lengkapi data kunjungan (nama, NPK, unit kerja, keperluan).';
    }

    $roomsNormalized = normalizeRoomsSelection(is_array($roomsSelected) ? $roomsSelected : []);
    if (!$roomsNormalized) {
        $errors[] = 'Pilih minimal satu ruangan.';
    }

    if ($deviceId === '') {
        $errors[] = 'Isi device ID.';
    }

    $building = $buildingId > 0 ? findBuilding($buildingId) : null;
    if (!$building) {
        $errors[] = 'Pilih gedung yang valid.';
    }

    if ($checkInAt === '') {
        $errors[] = 'Isi waktu check-in.';
    }

    if ($status === 'checked_out' && $checkOutAt === '') {
        $errors[] = 'Isi waktu check-out.';
    }

    if (!$errors) {
        try {
            createVisit([
                'user_id'             => $userId,
                'building_id'         => $building['id'],
                'full_name'           => $fullName,
                'npk'                 => $npk,
                'unit'                => $unit,
                'purpose'             => $purpose,
                'rooms'               => $roomsNormalized,
                'status'              => $status,
                'check_in_latitude'   => $checkInLatitude,
                'check_in_longitude'  => $checkInLongitude,
                'check_in_distance_m' => null,
                'check_in_at'         => $checkInAt ? (new DateTime($checkInAt))->format('Y-m-d H:i:s') : date('Y-m-d H:i:s'),
                'check_out_latitude'  => $status === 'checked_out' ? $checkOutLatitude : null,
                'check_out_longitude' => $status === 'checked_out' ? $checkOutLongitude : null,
                'check_out_distance_m'=> null,
                'check_out_at'        => $status === 'checked_out' && $checkOutAt ? (new DateTime($checkOutAt))->format('Y-m-d H:i:s') : null,
                'device_id'           => $deviceId,
            ]);

            header('Location: /admin/index.php?success=' . urlencode('Kunjungan manual berhasil ditambahkan.'));
            exit;
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'Data kunjungan untuk tanggal tersebut sudah ada dengan pengguna atau perangkat yang sama.';
            } else {
                $errors[] = 'Gagal menyimpan data kunjungan manual.';
            }
        } catch (Throwable $throwable) {
            $errors[] = 'Terjadi kesalahan: ' . $throwable->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<section class="card card-hero">
    <div class="card-header">
        <div>
            <h1 class="card-title">Absen Manual</h1>
            <p class="card-subtitle">Catat kunjungan secara manual untuk pengguna tertentu.</p>
        </div>
        <div class="card-actions">
            <span class="badge">Gedung tersedia: <?= count($buildings) ?></span>
            <a href="/admin/index.php" class="btn btn-secondary">Kembali</a>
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

    <form method="post" class="form manual-visit-form">
        <div class="form-grid">
            <label class="form-field">
                <span>Pilih Pengguna</span>
                <select name="user_id" required>
                    <option value="">-- Pilih pengguna --</option>
                    <?php foreach ($users as $userItem): ?>
                        <option value="<?= (int) $userItem['id'] ?>" <?= isset($userId) && $userId === (int) $userItem['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($userItem['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-field">
                <span>Nama Lengkap</span>
                <input type="text" name="full_name" value="<?= htmlspecialchars($fullName ?? '') ?>" required>
            </label>
            <label class="form-field">
                <span>NPK</span>
                <input type="text" name="npk" value="<?= htmlspecialchars($npk ?? '') ?>" required>
            </label>
            <label class="form-field">
                <span>Unit Kerja</span>
                <input type="text" name="unit" value="<?= htmlspecialchars($unit ?? '') ?>" required>
            </label>
            <label class="form-field full-width">
                <span>Keperluan</span>
                <textarea name="purpose" rows="2" required><?= htmlspecialchars($purpose ?? '') ?></textarea>
            </label>
            <label class="form-field">
                <span>Gedung</span>
                <?php if (!$buildings): ?>
                    <p class="empty-state">Belum ada data gedung. Tambahkan gedung terlebih dahulu.</p>
                <?php else: ?>
                    <select name="building_id" required>
                        <option value="">-- Pilih gedung --</option>
                        <?php foreach ($buildings as $buildingItem): ?>
                            <option value="<?= (int) $buildingItem['id'] ?>" <?= ($buildingId ?? 0) === (int) $buildingItem['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($buildingItem['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </label>
            <div class="form-field full-width">
                <span>Ruangan</span>
                <?php if (!$rooms): ?>
                    <p class="empty-state">Belum ada data ruangan. Tambahkan ruangan terlebih dahulu.</p>
                <?php else: ?>
                    <div class="checkbox-list">
                        <?php foreach ($rooms as $room): ?>
                            <label class="checkbox-item">
                                <input type="checkbox" name="rooms[]" value="<?= (int) $room['id'] ?>" <?= !empty($roomsSelected) && in_array((string) $room['id'], (array) $roomsSelected, true) ? 'checked' : '' ?>>
                                <span>
                                    <strong><?= htmlspecialchars($room['name']) ?></strong>
                                    <?php if (!empty($room['description'])): ?>
                                        <small><?= htmlspecialchars($room['description']) ?></small>
                                    <?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-grid two-columns">
            <label class="form-field">
                <span>Device ID</span>
                <input type="text" name="device_id" value="<?= htmlspecialchars($deviceId ?? '') ?>" required>
            </label>
            <label class="form-field">
                <span>Status</span>
                <select name="status">
                    <option value="checked_in" <?= ($status ?? '') === 'checked_in' ? 'selected' : '' ?>>Check-in</option>
                    <option value="checked_out" <?= ($status ?? '') === 'checked_out' ? 'selected' : '' ?>>Langsung selesai (check-out)</option>
                </select>
            </label>
        </div>

        <div class="form-grid two-columns">
            <label class="form-field">
                <span>Waktu Check-in</span>
                <input type="datetime-local" name="check_in_at" value="<?= htmlspecialchars($checkInAt ?? date('Y-m-d\TH:i')) ?>" required>
            </label>
            <label class="form-field">
                <span>Waktu Check-out (opsional)</span>
                <input type="datetime-local" name="check_out_at" value="<?= htmlspecialchars($checkOutAt ?? '') ?>">
            </label>
        </div>

        <div class="form-grid two-columns">
            <label class="form-field">
                <span>Latitude Check-in</span>
                <input type="number" step="0.000001" name="check_in_latitude" value="<?= htmlspecialchars((string) ($checkInLatitude ?? '')) ?>">
            </label>
            <label class="form-field">
                <span>Longitude Check-in</span>
                <input type="number" step="0.000001" name="check_in_longitude" value="<?= htmlspecialchars((string) ($checkInLongitude ?? '')) ?>">
            </label>
            <label class="form-field">
                <span>Latitude Check-out</span>
                <input type="number" step="0.000001" name="check_out_latitude" value="<?= htmlspecialchars((string) ($checkOutLatitude ?? '')) ?>">
            </label>
            <label class="form-field">
                <span>Longitude Check-out</span>
                <input type="number" step="0.000001" name="check_out_longitude" value="<?= htmlspecialchars((string) ($checkOutLongitude ?? '')) ?>">
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Kunjungan</button>
        </div>
    </form>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>


