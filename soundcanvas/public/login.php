<?php
// public/login.php

require_once __DIR__ . '/../src/auth/auth.php';

startSecureSession();
if (isLoggedIn()) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $result = loginUser($username, $password);
    if ($result['ok']) {
        header('Location: /dashboard.php');
        exit;
    } else {
        $error = $result['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOUNDCANVAS — Вход</title>
    <link rel="stylesheet" href="/css/auth.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Special+Elite&family=Share+Tech+Mono&display=swap" rel="stylesheet">
</head>
<body>
    <div class="grain-overlay"></div>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="vhs-label">— VHS —</div>
                <h1 class="logo-title">SOUND<span class="accent">CANVAS</span></h1>
                <p class="logo-sub">// персональная витрина звука</p>
            </div>

            <div class="tape-line"></div>

            <form class="auth-form" method="POST">
                <div class="form-group">
                    <label for="username">_НИКНЕЙМ</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="your_handle"
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">_ПАРОЛЬ</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="••••••••"
                        required
                    >
                </div>

                <?php if ($error): ?>
                    <div class="auth-error">▌ <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <button type="submit" class="auth-btn">
                    <span class="btn-track">►</span> ВОСПРОИЗВЕСТИ СЕАНС
                </button>
            </form>

            <div class="auth-footer">
                <p>Нет аккаунта? <a href="/register.php">ЗАРЕГИСТРИРОВАТЬСЯ</a></p>
            </div>
        </div>

        <div class="side-decor">
            <div class="reel reel--left"></div>
            <div class="film-strip">
                <?php for ($i = 0; $i < 8; $i++): ?>
                    <div class="film-frame"></div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <script src="/js/auth.js"></script>
</body>
</html>