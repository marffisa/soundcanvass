<?php
require_once __DIR__ . '/../src/auth/auth.php';
requireLogin();

$user = currentUser();

require_once __DIR__ . '/../src/tracks/tracks.php';
$tracks = getUserTracks($user['id']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOUNDCANVAS — Кабинет</title>
    <link rel="stylesheet" href="/css/app.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Special+Elite&family=Share+Tech+Mono&display=swap" rel="stylesheet">
</head>
<body>
    <div class="grain-overlay"></div>
    <div class="scanlines"></div>

    <!-- ── HEADER ── -->
    <header class="site-header">
        <div class="header-inner">
            <a href="/dashboard.php" class="header-logo">
                SOUND<span class="accent">CANVAS</span>
                <span class="header-tag">// кабинет</span>
            </a>
            <nav class="header-nav">
                <a href="/profile.php?username=<?= urlencode($user['username']) ?>" class="nav-link">
                    ◈ <?= htmlspecialchars($user['username']) ?>
                </a>
                <a href="/logout.php" class="nav-link nav-link--dim">← выйти</a>
            </nav>
        </div>
    </header>

    <main class="dashboard-main">

        <!-- ── SEARCH BLOCK ── -->
        <section class="search-section">
            <div class="section-label">// поиск трека</div>
            <div class="search-wrap">
                <div class="search-field-wrap">
                    <span class="search-icon">►</span>
                    <input
                        type="text"
                        id="search-input"
                        class="search-input"
                        placeholder="название, исполнитель..."
                        autocomplete="off"
                    >
                    <div class="search-spinner" id="search-spinner"></div>
                </div>
                <div class="search-results" id="search-results"></div>
            </div>
        </section>

        <!-- ── COLLECTION ── -->
        <section class="collection-section">
            <div class="section-header">
                <div class="section-label">// моя коллекция</div>
                <div class="track-count"><?= count($tracks) ?> трек<?= count($tracks) === 1 ? '' : (count($tracks) < 5 ? 'а' : 'ов') ?></div>
            </div>

            <?php if (empty($tracks)): ?>
                <div class="empty-state">
                    <div class="empty-reel">◎</div>
                    <p>Коллекция пуста.<br>Найди первый трек выше.</p>
                </div>
            <?php else: ?>
                <div class="tracks-grid" id="tracks-grid">
                    <?php foreach ($tracks as $track): ?>
                        <?php include __DIR__ . '/../src/tracks/track_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </main>

    <script src="/js/search.js"></script>
    <script src="/js/tracks.js"></script>
</body>
</html>