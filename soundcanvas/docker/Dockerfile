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
# Build context is soundcanvas/ (rootDirectory), so paths are relative to it
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Copy application source code into the image
COPY public/ /var/www/html/
COPY src/ /var/www/src/

# ----------------------------------------------------------
# Создаём папку для загрузок и выдаём права www-data.
# www-data — пользователь от имени которого работает Apache.
# Без этого move_uploaded_file() будет падать с ошибкой.
# ----------------------------------------------------------
RUN mkdir -p /var/www/html/uploads/collages \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/uploads

# Configure Apache to listen on Railway's dynamic PORT
RUN sed -i 's/Listen 80/Listen ${PORT}/g' /etc/apache2/ports.conf

# At startup: update VirtualHost port to $PORT, then start Apache
CMD ["sh", "-c", "sed -i \"s/\\*:80/*:${PORT:-80}/g\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
