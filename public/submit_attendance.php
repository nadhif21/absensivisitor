<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/visit.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /dashboard.php');
    exit;
}

$user = currentUser();
$action = $_POST['type'] ?? '';
$latitude = filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT);
$longitude = filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT);
$deviceId = trim($_POST['device_id'] ?? '');
$buildingId = isset($_POST['building_id']) ? (int) $_POST['building_id'] : 0;
$checkoutVisitId = isset($_POST['checkout_visit_id']) ? (int) $_POST['checkout_visit_id'] : 0;

if (!in_array($action, ['check_in', 'check_out'], true)) {
    redirectsWithError('Jenis absensi tidak valid.');
}

if ($latitude === false || $longitude === false) {
    redirectsWithError('Koordinat tidak valid atau tidak tersedia.');
}

if ($deviceId === '') {
    redirectsWithError('Identitas perangkat tidak ditemukan. Muat ulang halaman dan izinkan penyimpanan.');
}

if ($action === 'check_in') {
    handleCheckIn($user, $buildingId, $latitude, $longitude, $deviceId);
} else {
    handleCheckOut($user, $latitude, $longitude, $checkoutVisitId);
}

function handleCheckIn(array $user, int $buildingId, float $latitude, float $longitude, string $deviceId): void
{
    if ($buildingId <= 0) {
        redirectsWithError('Pilih gedung terlebih dahulu.');
    }

    $building = findBuilding($buildingId);

    if (!$building || !(bool) $building['is_active']) {
        redirectsWithError('Gedung tidak valid atau sedang nonaktif.');
    }

    $distance = haversineDistance($latitude, $longitude, (float) $building['latitude'], (float) $building['longitude']);

    if ($distance > (float) $building['radius_in_meters']) {
        redirectsWithError('Anda berada di luar radius gedung yang diizinkan.');
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $npk = trim($_POST['npk'] ?? '');
    $unit = trim($_POST['unit'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');
    $roomsSelected = $_POST['rooms'] ?? [];

    if ($fullName === '' || $npk === '' || $unit === '' || $purpose === '') {
        redirectsWithError('Lengkapi data kunjungan (nama, NPK, unit kerja, keperluan).');
    }

    if (!is_array($roomsSelected) || count($roomsSelected) === 0) {
        redirectsWithError('Pilih minimal satu ruangan yang akan dikunjungi.');
    }

    $rooms = normalizeRoomsSelection($roomsSelected);

    if (!$rooms) {
        redirectsWithError('Pilih minimal satu ruangan yang akan dikunjungi.');
    }

    $validRooms = findRoomsByIds($rooms, (int) $building['id'], true);
    if (count($validRooms) !== count($rooms)) {
        redirectsWithError('Pilihan ruangan tidak valid untuk gedung yang dipilih.');
    }

    $roomIds = array_map(static fn ($room) => (int) $room['id'], $validRooms);

    try {
        createVisit([
            'user_id'             => $user['id'],
            'building_id'         => $building['id'],
            'full_name'           => $fullName,
            'npk'                 => $npk,
            'unit'                => $unit,
            'purpose'             => $purpose,
            'rooms'               => $roomIds,
            'check_in_latitude'   => $latitude,
            'check_in_longitude'  => $longitude,
            'check_in_distance_m' => $distance,
            'check_in_at'         => date('Y-m-d H:i:s'),
            'device_id'           => $deviceId,
        ]);
    } catch (PDOException $exception) {
        redirectsWithError('Terjadi kesalahan saat menyimpan data kunjungan.');
    } catch (JsonException $exception) {
        redirectsWithError('Data ruangan tidak valid.');
    }

    redirectsWithSuccess('Check-in berhasil dicatat.');
}

function handleCheckOut(array $user, float $latitude, float $longitude, int $checkoutVisitId): void
{
    if ($checkoutVisitId <= 0) {
        redirectsWithError('Pilih data check-in yang akan di-check-out.');
    }

    $existingVisit = findOpenVisitByIdForUser($user['id'], $checkoutVisitId);

    if (!$existingVisit) {
        redirectsWithError('Belum ada data check-in hari ini yang bisa di-check-out.');
    }

    $building = findBuilding((int) $existingVisit['building_id']);

    if (!$building) {
        redirectsWithError('Data gedung tidak ditemukan untuk kunjungan ini.');
    }

    $distance = haversineDistance($latitude, $longitude, (float) $building['latitude'], (float) $building['longitude']);

    if ($distance > (float) $building['radius_in_meters']) {
        redirectsWithError('Anda berada di luar radius gedung yang diizinkan untuk check-out.');
    }

    updateVisitCheckout((int) $existingVisit['id'], [
        'check_out_latitude'   => $latitude,
        'check_out_longitude'  => $longitude,
        'check_out_distance_m' => $distance,
        'check_out_at'         => date('Y-m-d H:i:s'),
    ]);

    redirectsWithSuccess('Check-out berhasil dicatat.');
}

function redirectsWithError(string $message): void
{
    header('Location: /dashboard.php?error=' . urlencode($message));
    exit;
}

function redirectsWithSuccess(string $message): void
{
    header('Location: /dashboard.php?success=' . urlencode($message));
    exit;
}

function haversineDistance(float $latFrom, float $lonFrom, float $latTo, float $lonTo): float
{
    $earthRadius = 6371000;

    $latFromRad = deg2rad($latFrom);
    $latToRad = deg2rad($latTo);
    $deltaLat = deg2rad($latTo - $latFrom);
    $deltaLon = deg2rad($lonTo - $lonFrom);

    $a = sin($deltaLat / 2) ** 2 +
        cos($latFromRad) * cos($latToRad) *
        sin($deltaLon / 2) ** 2;

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earthRadius * $c;
}

