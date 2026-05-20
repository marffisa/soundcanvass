<?php
// public/api/search.php — проксируем iTunes Search API
// Клиент не может напрямую вызвать itunes.apple.com из-за CORS, поэтому делаем это на сервере

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../src/auth/auth.php';
startSecureSession();

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$term = trim($_GET['term'] ?? '');
if (strlen($term) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$url = 'https://itunes.apple.com/search?' . http_build_query([
    'term'       => $term,
    'media'      => 'music',
    'entity'     => 'song',
    'limit'      => 12,
    'lang'       => 'ru_ru',
]);

$ctx = stream_context_create([
    'http' => [
        'timeout' => 5,
        'user_agent' => 'SoundCanvas/1.0',
    ],
    'ssl' => [
        'verify_peer' => true,
    ],
]);

$raw = @file_get_contents($url, false, $ctx);

if ($raw === false) {
    http_response_code(502);
    echo json_encode(['error' => 'iTunes API недоступен']);
    exit;
}

$data = json_decode($raw, true);
if (!$data) {
    http_response_code(502);
    echo json_encode(['error' => 'Ошибка разбора ответа iTunes']);
    exit;
}

// Очищаем и нормализуем данные
$results = array_map(function($item) {
    $cover = $item['artworkUrl100'] ?? '';
    // Просим обложку побольше — 300×300
    $cover = str_replace('100x100bb', '300x300bb', $cover);

    return [
        'itunes_id'   => $item['trackId'] ?? null,
        'title'       => $item['trackName'] ?? 'Unknown',
        'artist'      => $item['artistName'] ?? 'Unknown',
        'album'       => $item['collectionName'] ?? '',
        'genre'       => $item['primaryGenreName'] ?? '',
        'cover_url'   => $cover,
        'preview_url' => $item['previewUrl'] ?? null,
        'year'        => isset($item['releaseDate'])
            ? substr($item['releaseDate'], 0, 4)
            : '',
    ];
}, $data['results'] ?? []);

echo json_encode(['results' => $results]);
