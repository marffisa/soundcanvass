# 🎞 SOUNDCANVAS

> Персональная витрина музыкальных предпочтений в стиле Retro-Noir / VHS

---

## Структура проекта

```
soundcanvas/
├── docker-compose.yml          # два сервиса: app (PHP) + db (MySQL)
├── docker/
│   ├── Dockerfile              # PHP 8.2 + Apache + расширения
│   └── apache.conf             # виртуальный хост, SetEnv для БД
├── db/
│   └── init.sql                # схема БД (выполняется при первом запуске)
├── public/                     # DocumentRoot (всё что видит браузер)
│   ├── index.php               # редирект → login или dashboard
│   ├── login.php               # страница входа
│   ├── register.php            # регистрация
│   ├── logout.php              # выход из сессии
│   ├── dashboard.php           # личный кабинет + поиск треков
│   ├── edit_track.php          # редактор карточки (рецензия, цвет, коллаж)
│   ├── profile.php             # публичный профиль (?username=xxx)
│   ├── api/
│   │   ├── search.php          # ← ITUNES API PROXY (поиск треков)
│   │   ├── add_track.php       # добавление трека в коллекцию
│   │   └── delete_track.php    # удаление трека
│   ├── css/
│   │   ├── auth.css            # стили страниц входа/регистрации
│   │   ├── app.css             # основные стили (dashboard, карточки)
│   │   └── editor.css          # стили редактора карточки
│   ├── js/
│   │   ├── auth.js             # микро-эффекты на страницах авторизации
│   │   ├── search.js           # живой поиск iTunes (Fetch API + debounce)
│   │   ├── tracks.js           # удаление треков + 30-сек аудио preview
│   │   └── editor.js           # живой превью цвета, загрузка коллажа
│   └── uploads/
│       └── collages/           # загруженные изображения коллажей
└── src/                        # серверная логика (недоступна из браузера)
    ├── db.php                  # PDO-подключение (Singleton)
    ├── auth/
    │   └── auth.php            # регистрация, вход, сессии, bcrypt
    └── tracks/
        ├── tracks.php          # CRUD-функции для треков и изображений
        └── track_card.php      # PHP-шаблон одной карточки трека
```

---

## Где живёт iTunes?

iTunes Search API используется в **`public/api/search.php`**.

Браузер не может обратиться к `itunes.apple.com` напрямую из-за CORS.
Поэтому схема такая:

```
Браузер → /api/search.php (наш PHP) → itunes.apple.com → ответ → Браузер
```

`search.js` отправляет запрос на `/api/search.php?term=...`,
а PHP делает запрос к Apple и возвращает нормализованный JSON.

---

## Запуск проекта

### 1. Требования
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) запущен

### 2. Клонируй / распакуй проект
```bash
cd soundcanvas
```

### 3. Запусти контейнеры
```bash
docker-compose up -d --build
```

Флаги:
- `-d` — в фоне (detached)
- `--build` — пересборка образа (нужно при первом запуске)

### 4. Подожди ~15 секунд

MySQL инициализируется. Можно проверить готовность:
```bash
docker-compose logs db
# Когда увидишь "ready for connections" — готово
```

### 5. Открой в браузере

```
http://localhost:8080
```

Тебя перекинет на `/login.php`. Нажми «ЗАПИСАТЬСЯ» → создай аккаунт.

---

## Подключение к БД через Beekeeper Studio

| Поле     | Значение          |
|----------|-------------------|
| Host     | `127.0.0.1`       |
| Port     | `3306`            |
| Database | `soundcanvas`     |
| User     | `soundcanvas_user`|
| Password | `retronoir1984`   |

---

## Как работает каждая функция

### Поиск треков (dashboard.php)
1. Вводишь название в поле поиска
2. `search.js` ждёт 380ms (debounce) и шлёт `GET /api/search.php?term=...`
3. PHP обращается к `itunes.apple.com/search`
4. Результаты отображаются в выпадающем списке: обложка + название + артист
5. Кнопка «+ добавить» → `POST /api/add_track.php` → запись в MySQL

### Редактирование карточки (edit_track.php)
1. Нажимаешь «✎ редактировать» на карточке
2. Пишешь рецензию — она сразу появляется в превью слева
3. Выбираешь цвет вайба — фон страницы плавно меняется
4. Загружаешь 1-5 изображений — превью коллажа обновляется
5. Сохраняешь форму (обычный POST с `enctype="multipart/form-data"`)

### Публичный профиль
```
http://localhost:8080/profile.php?username=твой_ник
```
Доступен без авторизации. Можно делиться ссылкой.

---

## Остановка и сброс

```bash
# Остановить (данные сохранятся)
docker-compose down

# Остановить и удалить БД (полный сброс)
docker-compose down -v
```

---

## Стек

| Уровень    | Технология                        |
|------------|-----------------------------------|
| Backend    | PHP 8.2 (без фреймворков)         |
| Database   | MySQL 8.0 + PDO                   |
| Frontend   | HTML5 + CSS3 + Vanilla JS         |
| DevOps     | Docker Desktop                    |
| Внешний API| iTunes Search API (бесплатный)    |
| Шрифты     | Special Elite + Share Tech Mono   |
