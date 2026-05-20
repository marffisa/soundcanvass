-- ============================================================
-- db/init.sql  —  ИНИЦИАЛИЗАЦИЯ БАЗЫ ДАННЫХ
-- ------------------------------------------------------------
-- Выполняется автоматически при первом запуске контейнера MySQL
-- (через механизм docker-entrypoint-initdb.d/).
-- Если БД уже существует — повторно НЕ выполняется.
--
-- Сброс БД: docker-compose down -v && docker-compose up -d
-- ============================================================

CREATE DATABASE IF NOT EXISTS soundcanvas
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE soundcanvas;

-- ============================================================
-- users — аккаунты пользователей
-- ------------------------------------------------------------
-- password хранится ТОЛЬКО как bcrypt-хеш (см. auth.php).
-- username должен быть URL-safe — это проверяется в PHP
-- перед записью: только [a-zA-Z0-9_].
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- tracks — треки в коллекции пользователя
-- ------------------------------------------------------------
-- iTunes-данные (title, artist, cover_url, itunes_id, preview_url)
-- заполняются при добавлении через поиск и НЕ меняются.
--
-- Творческие поля (mood_color, review_text) заполняет
-- пользователь в редакторе (edit_track.php).
--
-- ON DELETE CASCADE: при удалении юзера все его треки уйдут.
-- ============================================================
CREATE TABLE IF NOT EXISTS tracks (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL,
    title       VARCHAR(255) NOT NULL,
    artist      VARCHAR(255) NOT NULL,
    cover_url   TEXT,
    itunes_id   BIGINT,
    preview_url TEXT,
    genre       VARCHAR(100),
    mood_color  VARCHAR(7)   DEFAULT '#e5e0d8',
    review_text TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- track_images — изображения коллажа для трека
-- ------------------------------------------------------------
-- image_path = публичный путь "/uploads/collages/xxx.jpg"
-- Физический файл: /var/www/html/uploads/collages/xxx.jpg
-- Максимум 5 изображений на трек (ограничено в PHP).
--
-- ON DELETE CASCADE: при удалении трека фото-записи уйдут.
-- Физические файлы удаляет deleteTrack() в tracks.php.
-- ============================================================
CREATE TABLE IF NOT EXISTS track_images (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    track_id   INT  NOT NULL,
    image_path TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (track_id) REFERENCES tracks(id) ON DELETE CASCADE
);
