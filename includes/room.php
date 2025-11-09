<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

function getRooms(bool $onlyActive = false): array
{
    $pdo = getPDO();
    $query = 'SELECT * FROM rooms';
    if ($onlyActive) {
        $query .= ' WHERE is_active = 1';
    }
    $query .= ' ORDER BY name ASC';

    return $pdo->query($query)->fetchAll();
}

function findRoom(int $id): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $room = $stmt->fetch();

    return $room ?: null;
}

function createRoom(string $name, ?string $description, bool $isActive = true): int
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('INSERT INTO rooms (name, description, is_active) VALUES (:name, :description, :is_active)');
    $stmt->execute([
        'name'        => $name,
        'description' => $description,
        'is_active'   => $isActive ? 1 : 0,
    ]);

    return (int) $pdo->lastInsertId();
}

function updateRoom(int $id, string $name, ?string $description, bool $isActive): void
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('UPDATE rooms SET name = :name, description = :description, is_active = :is_active WHERE id = :id');
    $stmt->execute([
        'id'          => $id,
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


