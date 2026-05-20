<?php
// public/profile.php — публичный профиль ?username=xxx

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/tracks/tracks.php';
require_once __DIR__ . '/../src/auth/auth.php';

$username = trim($_GET['username'] ?? '');
if (!$username) {
    header('Location: /');
    exit;
}

// Найдём пользователя
$db   = getDB();
$stmt = $db->prepare('SELECT id, username FROM users WHERE username = ?');
$stmt->execute([$username]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><body style="background:#1a1a1a;color:#e5e0d8;font-family:monospace;padding:4rem;text-align:center"><h1>404 — профиль не найден</h1><a href="/" style="color:#d4a843">← на главную</a></body></html>';
    exit;
}

$tracks = getUserTracks($profileUser['id']);

// Проверим, свой ли профиль
startSecureSession();
$me = currentUser();
$isOwn = $me && $me['id'] === $profileUser['id'];

$readonly = true; // карточки без кнопок редактирования
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOUNDCANVAS — <?= htmlspecialchars($profileUser['username']) ?></title>
    <meta property="og:title" content="SoundCanvas · <?= htmlspecialchars($profileUser['username']) ?>">
    <meta property="og:description" content="Музыкальная витрина: <?= count($tracks) ?> треков">
    <link rel="stylesheet" href="/css/app.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Special+Elite&family=Share+Tech+Mono&display=swap" rel="stylesheet">
</head>
<body>
    <div class="grain-overlay"></div>
    <div class="scanlines"></div>

    <header class="site-header">
        <div class="header-inner">
            <a href="/" class="header-logo">
                SOUND<span class="accent">CANVAS</span>
            </a>
            <nav class="header-nav">
                <?php if ($isOwn): ?>
                    <a href="/dashboard.php" class="nav-link">← мой кабинет</a>
                <?php else: ?>
                    <a href="/register.php" class="nav-link">создать витрину</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="dashboard-main">

        <!-- ── ШАПКА ПРОФИЛЯ ── -->
        <section class="profile-hero">
            <div class="profile-handle">
                <span class="handle-sigil">◈</span>
                <?= htmlspecialchars($profileUser['username']) ?>
            </div>
            <div class="profile-stats">
                <span class="stat-item"><?= count($tracks) ?> записей в коллекции</span>
                <span class="stat-sep">·</span>
                <span class="stat-item">soundcanvas</span>
            </div>
            <div class="profile-url">
                <span class="url-label">// ссылка:</span>
                <input
                    type="text"
                    class="url-input"
                    value="<?= htmlspecialchars('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/profile.php?username=' . urlencode($profileUser['username'])) ?>"
                    readonly
                    onclick="this.select(); document.execCommand('copy'); showCopied(this);"
                    title="Нажми, чтобы скопировать"
                >
            </div>
        </section>

        <!-- ── КОЛЛЕКЦИЯ ── -->
        <section class="collection-section">
            <div class="section-label">// коллекция</div>

            <?php if (empty($tracks)): ?>
                <div class="empty-state">
                    <div class="empty-reel">◎</div>
                    <p>Коллекция пуста.</p>
                </div>
            <?php else: ?>
                <div class="tracks-grid">
                    <?php foreach ($tracks as $track): ?>
                        <?php include __DIR__ . '/../src/tracks/track_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </main>

    <script>
    function showCopied(el) {
        const orig = el.value;
        el.style.borderColor = 'var(--yellow)';
        setTimeout(() => { el.style.borderColor = ''; }, 1200);
    }
    </script>
    <script src="/js/tracks.js"></script>
</body>
</html>
