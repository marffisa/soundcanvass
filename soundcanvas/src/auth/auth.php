<?php
// ============================================================
// src/auth/auth.php  —  СИСТЕМА АВТОРИЗАЦИИ
// ------------------------------------------------------------
// Все функции регистрации, входа, выхода и проверки сессии.
// Используется на страницах: login.php, register.php,
// dashboard.php, edit_track.php, profile.php, и всех API.
//
// Сессии PHP — это серверное хранилище: браузер получает
// только cookie с session_id, данные хранятся на сервере.
// ============================================================

require_once __DIR__ . '/../db.php';

// ============================================================
// СЕССИИ
// ============================================================

/**
 * Запускает безопасную сессию с правильными настройками.
 * Вызывается один раз в начале каждого запроса.
 *
 * Настройки cookie:
 *   lifetime — 7 дней (пользователь остаётся залогиненным)
 *   httponly — JS не может читать cookie (защита от XSS)
 *   samesite — Strict: cookie не отправляется с чужих сайтов (CSRF)
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 86400 * 7,  // 7 дней в секундах
            'path'     => '/',
            'secure'   => false,      // true при HTTPS (на продакшене)
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

/**
 * Проверяет, вошёл ли пользователь.
 * Смотрит на наличие user_id в сессии.
 */
function isLoggedIn(): bool
{
    startSecureSession();
    return isset($_SESSION['user_id']);
}

/**
 * Редиректит на /login.php если пользователь не залогинен.
 * Вызывай в начале каждой закрытой страницы (dashboard, edit_track).
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

/**
 * Возвращает данные текущего пользователя из сессии.
 * Возвращает null если пользователь не залогинен.
 */
function currentUser(): ?array
{
    if (!isLoggedIn()) return null;
    return [
        'id'       => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
    ];
}

// ============================================================
// РЕГИСТРАЦИЯ
// ============================================================

/**
 * Регистрирует нового пользователя.
 *
 * Валидации:
 *   - Имя: 3-50 символов, только латиница/цифры/подчёркивание
 *   - Пароль: минимум 6 символов
 *   - Уникальность: проверяем через SELECT перед INSERT
 *
 * Пароль хранится как bcrypt-хеш (cost=12).
 * Никогда не хранится в открытом виде.
 *
 * Возвращает ['ok' => true] или ['ok' => false, 'error' => '...']
 */
function registerUser(string $username, string $password): array
{
    $username = trim($username);

    // --- Валидация имени ---
    if (strlen($username) < 3 || strlen($username) > 50) {
        return ['ok' => false, 'error' => 'Имя пользователя: от 3 до 50 символов'];
    }
    // Только безопасные символы для URL (profile.php?username=...)
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        return ['ok' => false, 'error' => 'Только латиница, цифры и подчёркивание'];
    }

    // --- Валидация пароля ---
    if (strlen($password) < 6) {
        return ['ok' => false, 'error' => 'Пароль: минимум 6 символов'];
    }

    $db = getDB();

    // --- Проверка уникальности ---
    $stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        return ['ok' => false, 'error' => 'Это имя уже занято'];
    }

    // --- Хешируем пароль bcrypt с cost=12 ---
    // cost=12 — компромисс: достаточно медленно для брутфорса,
    // достаточно быстро для нормальной работы (~300ms)
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = $db->prepare('INSERT INTO users (username, password) VALUES (?, ?)');
    $stmt->execute([$username, $hash]);

    return [
        'ok'       => true,
        'user_id'  => $db->lastInsertId(),
        'username' => $username,
    ];
}

// ============================================================
// ВХОД
// ============================================================

/**
 * Проверяет логин/пароль и создаёт сессию.
 *
 * password_verify() — сравниваем пароль с bcrypt-хешем из БД.
 * session_regenerate_id(true) — создаёт новый session_id после
 * входа, чтобы предотвратить Session Fixation атаку.
 *
 * Возвращает ['ok' => true] или ['ok' => false, 'error' => '...']
 */
function loginUser(string $username, string $password): array
{
    $username = trim($username);
    $db       = getDB();

    // Ищем пользователя по имени
    $stmt = $db->prepare(
        'SELECT id, username, password FROM users WHERE username = ?'
    );
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Проверяем: пользователь существует И пароль совпадает
    // Важно: одинаковое сообщение для обоих случаев —
    // чтобы не раскрывать, какое имя зарегистрировано
    if (!$user || !password_verify($password, $user['password'])) {
        return ['ok' => false, 'error' => 'Неверное имя или пароль'];
    }

    startSecureSession();
    // Новый ID сессии после входа — защита от Session Fixation
    session_regenerate_id(true);

    // Сохраняем в сессии минимум данных
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];

    return ['ok' => true, 'username' => $user['username']];
}

// ============================================================
// ВЫХОД
// ============================================================

/**
 * Уничтожает сессию и все её данные.
 * После этого вызова isLoggedIn() вернёт false.
 */
function logoutUser(): void
{
    startSecureSession();
    // Очищаем массив сессии в памяти
    $_SESSION = [];
    // Уничтожаем серверную запись сессии
    session_destroy();
}
