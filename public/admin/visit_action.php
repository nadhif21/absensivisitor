<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/visit.php';

requireAuth();
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/index.php');
    exit;
}

$action = $_POST['action'] ?? '';
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    redirectWithMessage('Parameter tidak valid.', true);
}

$visit = findVisit($id);

if (!$visit) {
    redirectWithMessage('Data kunjungan tidak ditemukan.', true);
}

try {
    if ($action === 'checkout') {
        if ($visit['status'] === 'checked_out') {
            redirectWithMessage('Kunjungan sudah selesai sebelumnya.', true);
        }

        updateVisitCheckout($id, [
            'check_out_latitude'   => $visit['check_out_latitude'] ?? null,
            'check_out_longitude'  => $visit['check_out_longitude'] ?? null,
            'check_out_distance_m' => $visit['check_out_distance_m'] ?? null,
            'check_out_at'         => date('Y-m-d H:i:s'),
        ]);

        redirectWithMessage('Check-out manual berhasil diselesaikan.');
    }

    if ($action === 'delete') {
        deleteVisit($id);
        redirectWithMessage('Data kunjungan berhasil dihapus.');
    }
} catch (Throwable $throwable) {
    redirectWithMessage('Terjadi kesalahan saat memproses data kunjungan.', true);
}

redirectWithMessage('Aksi tidak dikenal.', true);

function redirectWithMessage(string $message, bool $isError = false): void
{
    $param = $isError ? 'error' : 'success';
    header('Location: /admin/index.php?' . $param . '=' . urlencode($message));
    exit;
}


