<?php
// public/edit_track.php — редактирование карточки: рецензия, цвет, коллаж

require_once __DIR__ . '/../src/auth/auth.php';
requireLogin();

require_once __DIR__ . '/../src/tracks/tracks.php';

$user    = currentUser();
$trackId = (int)($_GET['id'] ?? 0);
$track   = $trackId ? getTrack($trackId, $user['id']) : null;

if (!$track) {
    header('Location: /dashboard.php');
    exit;
}

$error   = '';
$success = '';

// ── Обработка формы ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Обновляем текст и цвет
    updateTrack($trackId, $user['id'], [
        'review_text' => trim($_POST['review_text'] ?? ''),
        'mood_color'  => $_POST['mood_color'] ?? '#e5e0d8',
    ]);

    // 2. Загружаем новые изображения
    if (!empty($_FILES['collage_images']['name'][0])) {
        $uploadDir = __DIR__ . '/uploads/collages/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $maxFiles  = 5;
        $existing  = count(getTrackImages($trackId));

        foreach ($_FILES['collage_images']['tmp_name'] as $idx => $tmpName) {
            if ($existing >= $maxFiles) break;
            if (!is_uploaded_file($tmpName)) continue;

            $origName = $_FILES['collage_images']['name'][$idx];
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowed  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (!in_array($ext, $allowed)) continue;

            // Проверяем MIME реально
            $mime = mime_content_type($tmpName);
            if (!str_starts_with($mime, 'image/')) continue;

            // Уникальное имя
            $filename  = 'c_' . $trackId . '_' . uniqid() . '.' . $ext;
            $destPath  = $uploadDir . $filename;
            $publicPath = '/uploads/collages/' . $filename;

            if (move_uploaded_file($tmpName, $destPath)) {
                addTrackImage($trackId, $publicPath);
                $existing++;
            }
        }
    }

    // 3. Удаление конкретных изображений
    if (!empty($_POST['delete_images'])) {
        foreach ((array)$_POST['delete_images'] as $imgId) {
            deleteTrackImage((int)$imgId, $trackId);
        }
    }

    // Обновляем данные после сохранения
    $track   = getTrack($trackId, $user['id']);
    $success = 'Карточка сохранена';
}

$images = getTrackImages($trackId);
$color  = $track['mood_color'] ?? '#e5e0d8';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOUNDCANVAS — <?= htmlspecialchars($track['title']) ?></title>
    <link rel="stylesheet" href="/css/app.css">
    <link rel="stylesheet" href="/css/editor.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Special+Elite&family=Share+Tech+Mono&display=swap" rel="stylesheet">
</head>
<body style="--page-accent: <?= htmlspecialchars($color) ?>;">
    <div class="grain-overlay"></div>
    <div class="scanlines"></div>

    <header class="site-header">
        <div class="header-inner">
            <a href="/dashboard.php" class="header-logo">
                SOUND<span class="accent">CANVAS</span>
                <span class="header-tag">// редактор</span>
            </a>
            <nav class="header-nav">
                <a href="/dashboard.php" class="nav-link">← коллекция</a>
            </nav>
        </div>
    </header>

    <main class="editor-main">
        <div class="editor-layout">

            <!-- ── ЛЕВАЯ КОЛОНКА: превью карточки ── -->
            <aside class="editor-preview">
                <div class="preview-label">// превью</div>
                <div id="live-preview" class="preview-card" style="--card-color: <?= htmlspecialchars($color) ?>;">
                    <div class="card-mood-bar"></div>
                    <div class="card-inner">
                        <?php if ($track['cover_url']): ?>
                            <img src="<?= htmlspecialchars($track['cover_url']) ?>" class="card-cover" alt="">
                        <?php else: ?>
                            <div class="card-cover card-cover--empty"><span>♫</span></div>
                        <?php endif; ?>
                        <div class="card-meta">
                            <div class="card-title"><?= htmlspecialchars($track['title']) ?></div>
                            <div class="card-artist">— <?= htmlspecialchars($track['artist']) ?></div>
                            <?php if ($track['genre']): ?>
                                <div class="card-genre"><?= htmlspecialchars($track['genre']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="card-review" id="preview-review">
                            <?php if ($track['review_text']): ?>
                                <span class="review-marker">❝</span>
                                <?= nl2br(htmlspecialchars($track['review_text'])) ?>
                            <?php endif; ?>
                        </div>

                        <!-- Коллаж в превью -->
                        <?php if (!empty($images)): ?>
                        <div class="card-collage" id="preview-collage">
                            <?php foreach (array_slice($images, 0, 5) as $idx => $img): ?>
                                <div class="collage-item" style="
                                    --rot: <?= (($idx % 2 === 0 ? 1 : -1) * rand(2, 7)) ?>deg;
                                    --tx:  <?= rand(-8, 8) ?>px;
                                    --ty:  <?= rand(-4, 4) ?>px;
                                    z-index: <?= $idx + 1 ?>;">
                                    <img src="<?= htmlspecialchars($img['image_path']) ?>" alt="">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>

            <!-- ── ПРАВАЯ КОЛОНКА: форма ── -->
            <div class="editor-form-wrap">
                <div class="preview-label">// редактирование</div>

                <?php if ($success): ?>
                    <div class="editor-msg editor-msg--ok">✓ <?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="editor-msg editor-msg--err">▌ <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form
                    class="editor-form"
                    method="POST"
                    enctype="multipart/form-data"
                >
                    <!-- РЕЦЕНЗИЯ -->
                    <div class="form-block">
                        <label class="form-label">_ РЕЦЕНЗИЯ</label>
                        <textarea
                            name="review_text"
                            id="review-text"
                            class="form-textarea"
                            placeholder="Напиши, что чувствуешь слушая этот трек..."
                            rows="5"
                        ><?= htmlspecialchars($track['review_text'] ?? '') ?></textarea>
                        <div class="char-counter"><span id="char-count">0</span> / 600</div>
                    </div>

                    <!-- ЦВЕТ ВАЙБА -->
                    <div class="form-block">
                        <label class="form-label">_ ЦВЕТ ВАЙБА</label>
                        <div class="color-picker-wrap">
                            <div class="color-presets">
                                <?php
                                $presets = [
                                    '#e5e0d8' => 'крем',
                                    '#c0392b' => 'красный',
                                    '#d4a843' => 'жёлтый',
                                    '#2c3e50' => 'ночь',
                                    '#1a6b4a' => 'лес',
                                    '#6c3483' => 'фиолет',
                                    '#1a5276' => 'синий',
                                    '#784212' => 'ржавчина',
                                    '#2d2d2d' => 'уголь',
                                    '#5d4037' => 'земля',
                                ];
                                foreach ($presets as $hex => $name): ?>
                                    <button
                                        type="button"
                                        class="color-preset <?= $color === $hex ? 'active' : '' ?>"
                                        data-color="<?= $hex ?>"
                                        title="<?= $name ?>"
                                        style="background: <?= $hex ?>;"
                                    ></button>
                                <?php endforeach; ?>
                            </div>
                            <div class="color-custom-wrap">
                                <input
                                    type="color"
                                    name="mood_color"
                                    id="mood-color"
                                    value="<?= htmlspecialchars($color) ?>"
                                    class="color-input-native"
                                >
                                <span id="color-hex-display"><?= htmlspecialchars($color) ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- КОЛЛАЖ -->
                    <div class="form-block">
                        <label class="form-label">_ КОЛЛАЖ-АССОЦИАЦИИ</label>

                        <?php if (!empty($images)): ?>
                            <div class="existing-images">
                                <?php foreach ($images as $img): ?>
                                    <div class="existing-img-wrap" id="imgwrap-<?= $img['id'] ?>">
                                        <img src="<?= htmlspecialchars($img['image_path']) ?>" alt="">
                                        <label class="img-delete-label" title="Удалить">
                                            <input
                                                type="checkbox"
                                                name="delete_images[]"
                                                value="<?= $img['id'] ?>"
                                                class="img-delete-cb"
                                            >
                                            <span class="img-delete-x">✕</span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <p class="form-hint">Отметь ✕ для удаления фото</p>
                        <?php endif; ?>

                        <?php if (count($images) < 5): ?>
                            <div class="upload-zone" id="upload-zone">
                                <input
                                    type="file"
                                    name="collage_images[]"
                                    id="collage-input"
                                    multiple
                                    accept="image/*"
                                    class="upload-input"
                                >
                                <div class="upload-zone-inner">
                                    <div class="upload-icon">⊕</div>
                                    <div class="upload-text">
                                        Перетащи или выбери фото<br>
                                        <span class="upload-hint">до <?= 5 - count($images) ?> шт. · jpg, png, webp</span>
                                    </div>
                                </div>
                            </div>
                            <div class="upload-preview-strip" id="upload-preview-strip"></div>
                        <?php else: ?>
                            <p class="form-hint">Коллаж заполнен (5/5). Удали фото, чтобы добавить новые.</p>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="auth-btn editor-save-btn">
                        <span class="btn-track">■</span> СОХРАНИТЬ КАРТОЧКУ
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script src="/js/editor.js"></script>
</body>
</html>
