<?php
// src/tracks/tracks.php — все операции с треками

require_once __DIR__ . '/../db.php';

function getUserTracks(int $userId): array {
    $db = getDB();
    $stmt = $db->prepare('
        SELECT t.*, 
               GROUP_CONCAT(ti.image_path ORDER BY ti.id SEPARATOR "|||") AS images
        FROM tracks t
        LEFT JOIN track_images ti ON ti.track_id = t.id
        WHERE t.user_id = ?
        GROUP BY t.id
        ORDER BY t.created_at DESC
    ');
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    // Разбиваем строку изображений в массив
    foreach ($rows as &$row) {
        $row['images'] = $row['images']
            ? explode('|||', $row['images'])
            : [];
    }
    return $rows;
}

function getTrack(int $trackId, int $userId): ?array {
    $db = getDB();
    $stmt = $db->prepare('
        SELECT t.*,
               GROUP_CONCAT(ti.image_path ORDER BY ti.id SEPARATOR "|||") AS images
        FROM tracks t
        LEFT JOIN track_images ti ON ti.track_id = t.id
        WHERE t.id = ? AND t.user_id = ?
        GROUP BY t.id
    ');
    $stmt->execute([$trackId, $userId]);
    $row = $stmt->fetch();
    if (!$row) return null;
    $row['images'] = $row['images'] ? explode('|||', $row['images']) : [];
    return $row;
}

function addTrack(int $userId, array $data): int {
    $db = getDB();
    $stmt = $db->prepare('
        INSERT INTO tracks (user_id, title, artist, cover_url, itunes_id, preview_url, genre)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $userId,
        $data['title'],
        $data['artist'],
        $data['cover_url'] ?? null,
        $data['itunes_id'] ?? null,
        $data['preview_url'] ?? null,
        $data['genre'] ?? null,
    ]);
    return (int)$db->lastInsertId();
}

function updateTrack(int $trackId, int $userId, array $data): bool {
    $db = getDB();
    $stmt = $db->prepare('
        UPDATE tracks
        SET review_text = ?, mood_color = ?
        WHERE id = ? AND user_id = ?
    ');
    return $stmt->execute([
        $data['review_text'] ?? null,
        $data['mood_color'] ?? '#e5e0d8',
        $trackId,
        $userId,
    ]);
}

function deleteTrack(int $trackId, int $userId): bool {
    $db = getDB();

    // Удаляем физические файлы изображений
    $stmt = $db->prepare('SELECT image_path FROM track_images WHERE track_id = ?');
    $stmt->execute([$trackId]);
    foreach ($stmt->fetchAll() as $img) {
        $fullPath = __DIR__ . '/../../public/' . ltrim($img['image_path'], '/');
        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }
    }

    $stmt = $db->prepare('DELETE FROM tracks WHERE id = ? AND user_id = ?');
    return $stmt->execute([$trackId, $userId]);
}

function addTrackImage(int $trackId, string $imagePath): int {
    $db = getDB();
    $stmt = $db->prepare('INSERT INTO track_images (track_id, image_path) VALUES (?, ?)');
    $stmt->execute([$trackId, $imagePath]);
    return (int)$db->lastInsertId();
}

function getTrackImages(int $trackId): array {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM track_images WHERE track_id = ? ORDER BY id');
    $stmt->execute([$trackId]);
    return $stmt->fetchAll();
}

function deleteTrackImage(int $imageId, int $trackId): bool {
    $db = getDB();
    // Получаем путь перед удалением
    $stmt = $db->prepare('SELECT image_path FROM track_images WHERE id = ? AND track_id = ?');
    $stmt->execute([$imageId, $trackId]);
    $img = $stmt->fetch();
    if ($img) {
        $fullPath = __DIR__ . '/../../public/' . ltrim($img['image_path'], '/');
        if (file_exists($fullPath)) @unlink($fullPath);
    }
    $stmt = $db->prepare('DELETE FROM track_images WHERE id = ? AND track_id = ?');
    return $stmt->execute([$imageId, $trackId]);
}

function trackBelongsToUser(int $trackId, int $userId): bool {
    $db = getDB();
    $stmt = $db->prepare('SELECT id FROM tracks WHERE id = ? AND user_id = ?');
    $stmt->execute([$trackId, $userId]);
    return (bool)$stmt->fetch();
}
