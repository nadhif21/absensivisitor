<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/room.php';
require_once __DIR__ . '/../includes/visit.php';
requireAuth();

$user = currentUser();

if ($user['is_admin']) {
    include __DIR__ . '/../includes/header.php';
    ?>
    <section class="card card-hero">
        <h1 class="card-title">Halo, <?= htmlspecialchars($user['name']) ?></h1>
        <p class="card-subtitle">Form absensi hanya ditampilkan untuk akun pengguna biasa. Silakan gunakan menu admin untuk mengelola kunjungan, ruangan, dan pengaturan lokasi.</p>
        <div class="card-actions">
            <a class="btn btn-primary" href="/admin/index.php">Buka Panel Admin</a>
            <a class="btn btn-secondary" href="/admin/rooms.php">Atur Ruangan</a>
        </div>
    </section>
    <?php
    include __DIR__ . '/../includes/footer.php';
    return;
}

$rooms = getRooms(true);
$allRooms = getRooms(false);
$roomMap = [];
foreach ($allRooms as $roomItem) {
    $roomMap[(int) $roomItem['id']] = $roomItem;
}
$buildings = getBuildings(true);
$defaultBuilding = $buildings[0] ?? null;
$todayVisit = getTodayVisitForUser($user['id']);
$openVisitToday = getOpenVisitForUserToday($user['id']);
$openVisits = getOpenVisitsForUserToday($user['id']);
$isCurrentlyCheckedIn = $todayVisit && $todayVisit['status'] === 'checked_in';
$hasOpenVisit = $openVisitToday !== null;

$prefillNpk = '';
$prefillUnit = '';
$prefillPurpose = '';
$selectedBuildingId = $defaultBuilding['id'] ?? null;
if ($openVisits) {
    $selectedBuildingId = (int) $openVisits[0]['building_id'];
}
$initialLatitude = $defaultBuilding['latitude'] ?? getReferenceLatitude();
$initialLongitude = $defaultBuilding['longitude'] ?? getReferenceLongitude();
$initialRadius = $defaultBuilding['radius_in_meters'] ?? getAllowedRadiusInMeters();

$successMessage = filter_input(INPUT_GET, 'success', FILTER_SANITIZE_SPECIAL_CHARS);
$errorMessage = filter_input(INPUT_GET, 'error', FILTER_SANITIZE_SPECIAL_CHARS);

include __DIR__ . '/../includes/header.php';
?>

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

<section class="card card-hero">
    <h1 class="card-title">Halo, <?= htmlspecialchars($user['name']) ?></h1>
    <p class="card-subtitle">Pastikan Anda berada di dalam radius gedung sebelum melakukan check-in atau check-out.</p>
    <div class="card-actions">
        <span class="badge">Hari ini: <?= date('d M Y') ?></span>
        <?php if ($hasOpenVisit): ?>
            <span class="badge badge-warning">Kunjungan aktif: <?= count($openVisits ?? []) ?></span>
        <?php endif; ?>
    </div>

    <?php if ($todayVisit): ?>
        <div class="status-card <?= $isCurrentlyCheckedIn ? 'status-active' : 'status-complete' ?>">
            <div>
                <strong>Status Hari Ini:</strong>
                <span><?= $isCurrentlyCheckedIn ? 'Sedang Check-in' : 'Sudah Check-out' ?></span>
            </div>
            <div>
                <strong>Check-in:</strong>
                <span><?= (new DateTime($todayVisit['check_in_at']))->format('d M Y H:i') ?></span>
            </div>
            <?php if (!$isCurrentlyCheckedIn && $todayVisit['check_out_at']): ?>
                <div>
                    <strong>Check-out:</strong>
                    <span><?= (new DateTime($todayVisit['check_out_at']))->format('d M Y H:i') ?></span>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="grid">
        <div class="grid-item">
            <div class="map-container">
                <div id="map" class="map"></div>
            </div>
        </div>
        <div class="grid-item">
            <div class="card card-secondary">
                <h2 class="card-title-sm">Detail Lokasi</h2>
                <ul class="info-list">
                    <li>
                        <span class="info-label">Gedung</span>
                        <span class="info-value" id="reference-building-name"><?= $defaultBuilding ? htmlspecialchars($defaultBuilding['name']) : '-' ?></span>
                    </li>
                    <li>
                        <span class="info-label">Koordinat Acuan</span>
                        <span class="info-value" id="reference-coordinates"><?= $initialLatitude ?>, <?= $initialLongitude ?></span>
                    </li>
                    <li>
                        <span class="info-label">Radius Diizinkan</span>
                        <span class="info-value" id="reference-radius"><?= $initialRadius ?> meter</span>
                    </li>
                    <li>
                        <span class="info-label">Koordinat Anda</span>
                        <span class="info-value" id="current-coordinates">-</span>
                    </li>
                    <li>
                        <span class="info-label">Jarak ke Gedung</span>
                        <span class="info-value" id="distance-info">Mengukur...</span>
                    </li>
                    <li>
                        <span class="info-label">Status</span>
                        <span class="badge" id="status-badge">Menunggu lokasi...</span>
                    </li>
                </ul>
                <form
                    id="attendance-form"
                    method="post"
                    action="/submit_attendance.php"
                    class="form"
                    data-has-rooms="<?= $rooms ? '1' : '0' ?>"
                    data-has-open="<?= $hasOpenVisit ? '1' : '0' ?>"
                    data-open-visits='<?= htmlspecialchars(json_encode($openVisits, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>'
                    data-buildings='<?= htmlspecialchars(json_encode($buildings, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>'
                >
                    <input type="hidden" name="latitude" id="latitude-field">
                    <input type="hidden" name="longitude" id="longitude-field">
                    <input type="hidden" name="distance" id="distance-field">
                    <input type="hidden" name="device_id" id="device-id-field">
                    <div class="form-grid" id="checkin-fields">
                        <label class="form-field">
                            <span>Jenis Absensi</span>
                            <select name="type" id="attendance-type">
                                <option value="check_in">Check In</option>
                                <option value="check_out">Check Out</option>
                            </select>
                        </label>
                        <div class="form-field">
                            <span>Gedung</span>
                            <?php if (!$buildings): ?>
                                <p class="empty-state">Data gedung belum tersedia. Hubungi admin.</p>
                            <?php else: ?>
                                <select name="building_id" id="building-select" data-required-input="1" required>
                                    <?php foreach ($buildings as $building): ?>
                                        <option value="<?= (int) $building['id'] ?>" <?= $selectedBuildingId === (int) $building['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($building['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                        <div class="form-field hidden" id="checkout-select-wrapper">
                            <span>Pilih Data Check-in</span>
                            <select name="checkout_visit_id" id="checkout-visit-select">
                                <option value="">-- Pilih data check-in --</option>
                                <?php foreach ($openVisits as $visit): ?>
                                    <option value="<?= (int) $visit['id'] ?>">
                                        <?= htmlspecialchars($visit['full_name'] . ' - ' . (new DateTime($visit['check_in_at']))->format('H:i')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <label class="form-field">
                            <span>Nama Lengkap</span>
                            <input type="text" name="full_name" value="" data-required-input="1" required>
                        </label>
                        <label class="form-field">
                            <span>NPK</span>
                            <input type="text" name="npk" placeholder="Masukkan NPK" value="<?= htmlspecialchars($prefillNpk) ?>" data-required-input="1" required>
                        </label>
                        <label class="form-field">
                            <span>Unit Kerja/Perusahaan</span>
                            <input type="text" name="unit" placeholder="Masukkan unit kerja" value="<?= htmlspecialchars($prefillUnit) ?>" data-required-input="1" required>
                        </label>
                        <label class="form-field">
                            <span>Keperluan</span>
                            <textarea name="purpose" rows="2" placeholder="Tuliskan keperluan kunjungan" data-required-input="1" required><?= htmlspecialchars($prefillPurpose) ?></textarea>
                        </label>
                        <div class="form-field" data-rooms-wrapper="1">
                            <span>Ruangan yang dikunjungi</span>
                            <div class="checkbox-list">
                                <?php if (!$rooms): ?>
                                    <p class="empty-state">Data ruangan belum tersedia. Hubungi admin.</p>
                                <?php else: ?>
                                    <?php foreach ($rooms as $room): ?>
                                        <?php
                                        $roomId = (int) $room['id'];
                                        $checked = $todayVisit && in_array($roomId, (array) ($todayVisit['rooms'] ?? []), true);
                                        ?>
                                        <label class="checkbox-item">
                                            <input type="checkbox" name="rooms[]" value="<?= $roomId ?>" <?= $checked ? 'checked' : '' ?>>
                                            <span>
                                                <strong><?= htmlspecialchars($room['name']) ?></strong>
                                                <?php if (!empty($room['description'])): ?>
                                                    <small><?= htmlspecialchars($room['description']) ?></small>
                                                <?php endif; ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" id="attendance-button" disabled>
                        Kirim
                    </button>
                </form>
                <div class="permission-hint hidden" id="permission-hint">
                    <p class="permission-text">
                        Untuk melanjutkan, izinkan akses lokasi di browser Anda. Jika sebelumnya ditolak, klik tombol di bawah lalu ubah izin lokasi pada dialog yang muncul.
                    </p>
                    <button type="button" class="btn btn-secondary btn-full" id="enable-location-button">
                        Aktifkan Izin Lokasi
                    </button>
                </div>
                <div class="note">
                    <strong>Tips:</strong> Aktifkan GPS dan izinkan akses lokasi untuk mempercepat proses.
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>

