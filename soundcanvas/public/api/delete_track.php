<?php
// public/api/delete_track.php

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
$trackId = (int)($data['track_id'] ?? 0);

if (!$trackId) {
    http_response_code(400);
    echo json_encode(['error' => 'Не указан track_id']);
    exit;
}

$user = currentUser();

if (!trackBelongsToUser($trackId, $user['id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Нет доступа']);
    exit;
}

deleteTrack($trackId, $user['id']);
echo json_encode(['ok' => true]);
