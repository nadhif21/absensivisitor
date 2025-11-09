<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/visit.php';
require_once __DIR__ . '/../../includes/room.php';

requireAuth();
requireAdmin();

$filters = [
    'date_from'   => $_GET['date_from'] ?? '',
    'date_to'     => $_GET['date_to'] ?? '',
    'room_id'     => isset($_GET['room_id']) ? (int) $_GET['room_id'] : null,
    'building_id' => isset($_GET['building_id']) ? (int) $_GET['building_id'] : null,
    'search'      => $_GET['search'] ?? '',
];

$visits = getVisits($filters);
$rooms = getRooms(false);
$roomMap = [];
foreach ($rooms as $room) {
    $roomMap[(int) $room['id']] = $room;
}
$buildings = getBuildings(false);
$buildingMap = [];
foreach ($buildings as $building) {
    $buildingMap[(int) $building['id']] = $building;
}

$successMessage = filter_input(INPUT_GET, 'success', FILTER_SANITIZE_SPECIAL_CHARS);
$errorMessage = filter_input(INPUT_GET, 'error', FILTER_SANITIZE_SPECIAL_CHARS);

include __DIR__ . '/../../includes/header.php';
?>

<section class="card card-hero">
    <div class="card-header">
        <div>
            <h1 class="card-title">Manajemen Kunjungan</h1>
            <p class="card-subtitle">Kelola data check-in dan check-out pengunjung.</p>
        </div>
        <div class="card-actions">
            <span class="badge">Data: <?= count($visits) ?></span>
            <a class="btn btn-secondary" href="<?= appUrl('admin/manual_visit.php') ?>">Absen Manual</a>
        </div>
    </div>
</section>

<section class="card">
    <form class="filter-form" method="get">
        <div class="form-grid">
            <label class="form-field">
                <span>Dari Tanggal</span>
                <input type="date" name="date_from" value="<?= htmlspecialchars($filters['date_from']) ?>">
            </label>
            <label class="form-field">
                <span>Sampai Tanggal</span>
                <input type="date" name="date_to" value="<?= htmlspecialchars($filters['date_to']) ?>">
            </label>
            <label class="form-field">
                <span>Ruangan</span>
                <select name="room_id">
                    <option value="">Semua</option>
                    <?php foreach ($rooms as $room): ?>
                        <option value="<?= (int) $room['id'] ?>" <?= $filters['room_id'] === (int) $room['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(($room['building_name'] ?? '-') . ' — ' . $room['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-field">
                <span>Gedung</span>
                <select name="building_id">
                    <option value="">Semua</option>
                    <?php foreach ($buildings as $building): ?>
                        <option value="<?= (int) $building['id'] ?>" <?= $filters['building_id'] === (int) $building['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($building['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-field">
                <span>Pencarian</span>
                <input type="search" name="search" placeholder="Nama, NPK, unit, keperluan" value="<?= htmlspecialchars($filters['search']) ?>">
            </label>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Terapkan Filter</button>
            <a class="btn btn-secondary" href="<?= appUrl('admin/index.php') ?>">Reset</a>
        </div>
    </form>

    <?php if ($successMessage): ?>
        <div class="alert alert-success"><?= htmlspecialchars($successMessage) ?></div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="alert alert-error"><?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nama</th>
                <th>NPK</th>
                <th>Unit</th>
                <th>Ruangan</th>
                <th>Gedung</th>
                <th>Status</th>
                <th>Device</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$visits): ?>
                <tr>
                    <td colspan="9" class="empty-state">Tidak ada data kunjungan sesuai filter.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($visits as $visit): ?>
                    <tr>
                        <td>
                            <div><strong>Check-in:</strong> <?= (new DateTime($visit['check_in_at']))->format('d M Y H:i') ?></div>
                            <?php if ($visit['check_out_at']): ?>
                                <div><strong>Check-out:</strong> <?= (new DateTime($visit['check_out_at']))->format('d M Y H:i') ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($visit['full_name']) ?></td>
                        <td><?= htmlspecialchars($visit['npk']) ?></td>
                        <td><?= htmlspecialchars($visit['unit']) ?></td>
                        <td>
                            <?php if (!$visit['rooms']): ?>
                                -
                            <?php else: ?>
                                <ul class="pill-list">
                                <?php foreach ($visit['rooms'] as $roomId): ?>
                                    <?php $room = $roomMap[(int) $roomId] ?? null; ?>
                                    <li><?= $room ? htmlspecialchars($room['name']) : 'Ruangan #' . (int) $roomId ?></li>
                                <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($buildingMap[(int) $visit['building_id']]['name'] ?? '-') ?></td>
                        <td>
                            <span class="badge <?= $visit['status'] === 'checked_in' ? 'badge-warning' : 'badge-success' ?>">
                                <?= $visit['status'] === 'checked_in' ? 'Check-in' : 'Check-out' ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($visit['device_id']) ?></td>
                        <td class="table-actions">
                            <?php if ($visit['status'] === 'checked_in'): ?>
                                <form method="post" action="<?= appUrl('admin/visit_action.php') ?>" class="inline-form" onsubmit="return confirm('Selesaikan check-out secara manual?');">
                                    <input type="hidden" name="action" value="checkout">
                                    <input type="hidden" name="id" value="<?= (int) $visit['id'] ?>">
                                    <button type="submit" class="btn btn-secondary btn-sm">Check-out</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= appUrl('admin/visit_action.php') ?>" class="inline-form" onsubmit="return confirm('Hapus data kunjungan ini?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $visit['id'] ?>">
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


