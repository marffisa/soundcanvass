# ============================================================
# docker/Dockerfile  —  ОБРАЗ PHP + APACHE
# ------------------------------------------------------------
# Базовый образ: PHP 8.2 с встроенным Apache.
# Добавляем расширения для MySQL и обработки изображений.
# ============================================================

FROM php:8.2-apache

# ----------------------------------------------------------
# Устанавливаем системные зависимости для PHP-расширений:
#   libpng-dev, libjpeg-dev, libfreetype6-dev — для GD
#   (работа с изображениями: изменение размера и т.п.)
# ----------------------------------------------------------
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    # pdo_mysql — подключение к MySQL через PDO (src/db.php)
    # gd — работа с изображениями коллажа
    && docker-php-ext-install pdo pdo_mysql gd \
    && rm -rf /var/lib/apt/lists/*

# ----------------------------------------------------------
# Включаем mod_rewrite для .htaccess (чистые URL).
# ----------------------------------------------------------
RUN a2enmod rewrite

# ----------------------------------------------------------
# Копируем конфиг виртуального хоста Apache.
# Он настраивает DocumentRoot и SetEnv для переменных БД.
# ----------------------------------------------------------
COPY apache.conf /etc/apache2/sites-available/000-default.conf

# ----------------------------------------------------------
# Создаём папку для загрузок и выдаём права www-data.
# www-data — пользователь от имени которого работает Apache.
# Без этого move_uploaded_file() будет падать с ошибкой.
# ----------------------------------------------------------
RUN mkdir -p /var/www/html/uploads/collages \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 755 /var/www/html/uploads
