<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/room.php';

function normalizeRoomsSelection(array $rooms): array
{
    $filtered = array_values(array_filter(array_unique(array_map('intval', $rooms))));
    return array_values($filtered);
}

function getTodayVisitForUser(int $userId): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM visits WHERE user_id = :user_id AND DATE(check_in_at) = CURDATE() ORDER BY check_in_at DESC LIMIT 1');
    $stmt->execute(['user_id' => $userId]);
    $visit = $stmt->fetch();

    if (!$visit) {
        return null;
    }

    $visit['rooms'] = json_decode($visit['rooms_json'], true) ?? [];

    return $visit;
}

function getOpenVisitForUserToday(int $userId): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM visits WHERE user_id = :user_id AND status = "checked_in" AND DATE(check_in_at) = CURDATE() ORDER BY check_in_at ASC LIMIT 1');
    $stmt->execute(['user_id' => $userId]);
    $visit = $stmt->fetch();

    if (!$visit) {
        return null;
    }

    $visit['rooms'] = json_decode($visit['rooms_json'], true) ?? [];

    return $visit;
}

function getOpenVisitsForUserToday(int $userId): array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM visits WHERE user_id = :user_id AND status = "checked_in" AND DATE(check_in_at) = CURDATE() ORDER BY check_in_at ASC');
    $stmt->execute(['user_id' => $userId]);
    $visits = $stmt->fetchAll();

    foreach ($visits as &$visit) {
        $visit['rooms'] = json_decode($visit['rooms_json'], true) ?? [];
    }

    return $visits;
}

function findOpenVisitByIdForUser(int $userId, int $visitId): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM visits WHERE id = :id AND user_id = :user_id AND status = "checked_in" AND DATE(check_in_at) = CURDATE() LIMIT 1');
    $stmt->execute([
        'id'      => $visitId,
        'user_id' => $userId,
    ]);
    $visit = $stmt->fetch();

    if (!$visit) {
        return null;
    }

    $visit['rooms'] = json_decode($visit['rooms_json'], true) ?? [];

    return $visit;
}

function createVisit(array $data): int
{
    $status = $data['status'] ?? 'checked_in';

    $pdo = getPDO();
    $stmt = $pdo->prepare(
        'INSERT INTO visits (
            user_id, building_id, full_name, npk, unit, purpose, rooms_json, status,
            check_in_latitude, check_in_longitude, check_in_distance_m, check_in_at,
            check_out_latitude, check_out_longitude, check_out_distance_m, check_out_at,
            device_id
        ) VALUES (
            :user_id, :building_id, :full_name, :npk, :unit, :purpose, :rooms_json, :status,
            :check_in_latitude, :check_in_longitude, :check_in_distance_m, :check_in_at,
            :check_out_latitude, :check_out_longitude, :check_out_distance_m, :check_out_at,
            :device_id
        )'
    );

    $stmt->execute([
        'user_id'             => $data['user_id'],
        'building_id'         => $data['building_id'],
        'full_name'           => $data['full_name'],
        'npk'                 => $data['npk'],
        'unit'                => $data['unit'],
        'purpose'             => $data['purpose'],
        'rooms_json'          => json_encode($data['rooms'], JSON_THROW_ON_ERROR),
        'status'              => $status,
        'check_in_latitude'   => $data['check_in_latitude'] ?? null,
        'check_in_longitude'  => $data['check_in_longitude'] ?? null,
        'check_in_distance_m' => $data['check_in_distance_m'] ?? null,
        'check_in_at'         => $data['check_in_at'] ?? date('Y-m-d H:i:s'),
        'check_out_latitude'  => $data['check_out_latitude'] ?? null,
        'check_out_longitude' => $data['check_out_longitude'] ?? null,
        'check_out_distance_m'=> $data['check_out_distance_m'] ?? null,
        'check_out_at'        => $data['check_out_at'] ?? null,
        'device_id'           => $data['device_id'],
    ]);

    return (int) $pdo->lastInsertId();
}

function updateVisitCheckout(int $visitId, array $data): void
{
    $pdo = getPDO();
    $stmt = $pdo->prepare(
        'UPDATE visits
         SET status = :status,
             check_out_latitude = :check_out_latitude,
             check_out_longitude = :check_out_longitude,
             check_out_distance_m = :check_out_distance_m,
             check_out_at = :check_out_at
         WHERE id = :id'
    );

    $stmt->execute([
        'status'               => 'checked_out',
        'check_out_latitude'   => $data['check_out_latitude'],
        'check_out_longitude'  => $data['check_out_longitude'],
        'check_out_distance_m' => $data['check_out_distance_m'],
        'check_out_at'         => $data['check_out_at'] ?? date('Y-m-d H:i:s'),
        'id'                   => $visitId,
    ]);
}

function getVisits(array $filters = []): array
{
    $pdo = getPDO();
    $conditions = [];
    $params = [];

    if (!empty($filters['date_from'])) {
        $conditions[] = 'DATE(check_in_at) >= :date_from';
        $params['date_from'] = $filters['date_from'];
    }

    if (!empty($filters['date_to'])) {
        $conditions[] = 'DATE(check_in_at) <= :date_to';
        $params['date_to'] = $filters['date_to'];
    }

    if (!empty($filters['building_id'])) {
        $conditions[] = 'building_id = :building_id';
        $params['building_id'] = (int) $filters['building_id'];
    }

    if (!empty($filters['room_id'])) {
        $conditions[] = 'JSON_CONTAINS(rooms_json, CAST(:room_id AS JSON))';
        $params['room_id'] = (int) $filters['room_id'];
    }

    if (!empty($filters['search'])) {
        $conditions[] = '(full_name LIKE :search OR npk LIKE :search OR unit LIKE :search OR purpose LIKE :search)';
        $params['search'] = '%' . $filters['search'] . '%';
    }

    $sql = 'SELECT * FROM visits';
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY check_in_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $visits = $stmt->fetchAll();

    foreach ($visits as &$visit) {
        $visit['rooms'] = json_decode($visit['rooms_json'], true) ?? [];
    }

    return $visits;
}

function getVisitsForUser(int $userId, int $limit = 10): array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM visits WHERE user_id = :user_id ORDER BY check_in_at DESC LIMIT :limit');
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $visits = $stmt->fetchAll();

    foreach ($visits as &$visit) {
        $visit['rooms'] = json_decode($visit['rooms_json'], true) ?? [];
    }

    return $visits;
}

function findVisit(int $id): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM visits WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $visit = $stmt->fetch();

    if (!$visit) {
        return null;
    }

    $visit['rooms'] = json_decode($visit['rooms_json'], true) ?? [];

    return $visit;
}

function deleteVisit(int $id): void
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('DELETE FROM visits WHERE id = :id');
    $stmt->execute(['id' => $id]);
}


