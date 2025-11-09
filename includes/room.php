<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

function getRooms(bool $onlyActive = false, ?int $buildingId = null): array
{
    $pdo = getPDO();
    $conditions = [];
    $params = [];

    $sql = '
        SELECT rooms.*, buildings.name AS building_name
        FROM rooms
        INNER JOIN buildings ON buildings.id = rooms.building_id
    ';

    if ($onlyActive) {
        $conditions[] = 'rooms.is_active = 1';
        $conditions[] = 'buildings.is_active = 1';
    }

    if ($buildingId !== null) {
        $conditions[] = 'rooms.building_id = :building_id';
        $params['building_id'] = $buildingId;
    }

    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= ' ORDER BY buildings.name ASC, rooms.name ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll() ?: [];
}

function getRoomsGroupedByBuilding(bool $onlyActive = false): array
{
    $rooms = getRooms($onlyActive);
    $grouped = [];

    foreach ($rooms as $room) {
        $buildingId = (int) $room['building_id'];
        if (!isset($grouped[$buildingId])) {
            $grouped[$buildingId] = [];
        }
        $grouped[$buildingId][] = $room;
    }

    return $grouped;
}

function findRoom(int $id): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT rooms.*, buildings.name AS building_name FROM rooms INNER JOIN buildings ON buildings.id = rooms.building_id WHERE rooms.id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $room = $stmt->fetch();

    return $room ?: null;
}

function findRoomsByIds(array $ids, ?int $buildingId = null, bool $onlyActive = true): array
{
    if (!$ids) {
        return [];
    }

    $pdo = getPDO();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_map('intval', $ids);

    $conditions = ['rooms.id IN (' . $placeholders . ')'];

    if ($buildingId !== null) {
        $conditions[] = 'rooms.building_id = ?';
        $params[] = (int) $buildingId;
    }

    if ($onlyActive) {
        $conditions[] = 'rooms.is_active = 1';
    }

    $sql = '
        SELECT rooms.*, buildings.name AS building_name
        FROM rooms
        INNER JOIN buildings ON buildings.id = rooms.building_id
        WHERE ' . implode(' AND ', $conditions);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll() ?: [];
}

function createRoom(int $buildingId, string $name, ?string $description, bool $isActive = true): int
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('INSERT INTO rooms (building_id, name, description, is_active) VALUES (:building_id, :name, :description, :is_active)');
    $stmt->execute([
        'building_id' => $buildingId,
        'name'        => $name,
        'description' => $description,
        'is_active'   => $isActive ? 1 : 0,
    ]);

    return (int) $pdo->lastInsertId();
}

function updateRoom(int $id, int $buildingId, string $name, ?string $description, bool $isActive): void
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('UPDATE rooms SET building_id = :building_id, name = :name, description = :description, is_active = :is_active WHERE id = :id');
    $stmt->execute([
        'id'          => $id,
        'building_id' => $buildingId,
        'name'        => $name,
        'description' => $description,
        'is_active'   => $isActive ? 1 : 0,
    ]);
}

function deleteRoom(int $id): void
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('DELETE FROM rooms WHERE id = :id');
    $stmt->execute(['id' => $id]);
}


