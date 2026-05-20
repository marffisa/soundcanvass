<?php
// public/register.php

require_once __DIR__ . '/../src/auth/auth.php';

startSecureSession();
if (isLoggedIn()) {
    header('Location: /dashboard.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if ($password !== $confirm) {
        $error = 'Пароли не совпадают';
    } else {
        $result = registerUser($username, $password);
        if ($result['ok']) {
            // Автовход после регистрации
            loginUser($username, $password);
            header('Location: /dashboard.php');
            exit;
        } else {
            $error = $result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOUNDCANVAS — Регистрация</title>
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
                        placeholder="only_latin_chars"
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        autocomplete="off"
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

                <div class="form-group">
                    <label for="confirm">_ПОВТОРИТЬ ПАРОЛЬ</label>
                    <input
                        type="password"
                        id="confirm"
                        name="confirm"
                        placeholder="••••••••"
                        required
                    >
                </div>

                <?php if ($error): ?>
                    <div class="auth-error">▌ <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <button type="submit" class="auth-btn">
                    <span class="btn-track">►</span> СОЗДАТЬ ПРОФИЛЬ
                </button>
            </form>

            <div class="auth-footer">
                <p>Уже есть аккаунт? <a href="/login.php">ВОЙТИ</a></p>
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