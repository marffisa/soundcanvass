<?php
// public/api/add_track.php — сохранение трека из iTunes в коллекцию

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../src/auth/auth.php';
require_once __DIR__ . '/../../src/tracks/tracks.php';

startSecureSession();

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['title']) || empty($data['artist'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Недостаточно данных']);
    exit;
}

$user = currentUser();

// Проверяем, нет ли уже такого трека у пользователя
$db   = getDB();
$stmt = $db->prepare('SELECT id FROM tracks WHERE user_id = ? AND itunes_id = ?');
$stmt->execute([$user['id'], $data['itunes_id'] ?? null]);
if ($stmt->fetch() && $data['itunes_id']) {
    echo json_encode(['error' => 'Этот трек уже в коллекции', 'duplicate' => true]);
    exit;
}

$trackId = addTrack($user['id'], [
    'title'       => $data['title'],
    'artist'      => $data['artist'],
    'cover_url'   => $data['cover_url'] ?? null,
    'itunes_id'   => $data['itunes_id'] ?? null,
    'preview_url' => $data['preview_url'] ?? null,
    'genre'       => $data['genre'] ?? null,
]);

echo json_encode([
    'ok'       => true,
    'track_id' => $trackId,
    'message'  => 'Трек добавлен',
]);
