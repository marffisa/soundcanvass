// ============================================================
// public/js/search.js  ЖИВОЙ ПОИСК ТРЕКОВ (iTunes API)
// ------------------------------------------------------------
// Подключается только к dashboard.php.
//
// Полный цикл работы:
//   1. Пользователь вводит текст в #search-input
//   2. Debounce ждёт 380ms после последнего нажатия
//   3. Fetch уходит на /api/search.php?term=...
//   4. PHP-прокси спрашивает itunes.apple.com и отвечает JSON
//   5. Результаты отрисовываются в выпадающем блоке
//   6. Клик + добавить - POST /api/add_track.php - reload
//
// Почему через PHP-прокси, а не напрямую к Apple?
//   itunes.apple.com не отдаёт заголовок Access-Control-Allow-Origin,
//   поэтому браузер блокирует прямой Fetch (CORS-политика).
//   Наш PHP делает запрос на стороне сервера — там CORS не действует.
// ============================================================

(function () {

    // ----------------------------------------------------------
    // Находим элементы на странице.
    // Если #search-input не найден (например, на profile.php),
    // сразу выходим - этот скрипт там не нужен.
    // ----------------------------------------------------------
    const input   = document.getElementById('search-input');
    const results = document.getElementById('search-results');
    const spinner = document.getElementById('search-spinner');
    if (!input) return;

    // debounceTimer — хранит ID таймера setTimeout,
    // чтобы сбрасывать его при каждом новом нажатии клавиши
    let debounceTimer = null;

    // ==========================================================
    // DEBOUNCE - ЗАДЕРЖКА ПЕРЕД ПОИСКОМ
    // ==========================================================

    // ----------------------------------------------------------
    // Слушаем каждое нажатие в поле ввода.
    //
    // Зачем debounce?
    //   Без него запрос улетал бы на каждую букву, при вводе
    //   "Radiohead" это 9 запросов вместо одного. Debounce ждёт
    //   паузу в 380ms: если пользователь не нажал ничего за это
    //   время только тогда шлём запрос.
    // ----------------------------------------------------------
    input.addEventListener('input', () => {
        // Сбрасываем предыдущий таймер и начинаем отсчёт заново
        clearTimeout(debounceTimer);

        const term = input.value.trim();

        // Меньше 2 символов — закрываем дропдаун и ничего не ищем
        if (term.length < 2) {
            closeResults();
            return;
        }

        // Показываем спиннер сразу, пользователь видит что "что-то происходит"
        spinner.classList.add('active');

        // Через 380ms (если не было новых нажатий) запускаем поиск
        debounceTimer = setTimeout(() => doSearch(term), 380);
    });

    // ----------------------------------------------------------
    // Закрываем дропдаун при клике в любом месте страницы
    // кроме самого блока поиска (.search-wrap).
    // ----------------------------------------------------------
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.search-wrap')) closeResults();
    });

    // Закрываем по нажатию Escape
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeResults();
    });

    // ==========================================================
    // ЗАПРОС К API
    // ==========================================================

    // ----------------------------------------------------------
    // Отправляем GET-запрос на наш PHP-прокси.
    // encodeURIComponent экранирует спецсимволы в строке поиска:
    //   "AC/DC" → "AC%2FDC", пробелы → "%20" и т.д.
    //
    // Ответ: { "results": [...] } или { "error": "..." }
    // ----------------------------------------------------------
    async function doSearch(term) {
        try {
            const res  = await fetch(
                '/api/search.php?term=' + encodeURIComponent(term)
            );
            const data = await res.json();

            spinner.classList.remove('active');

            if (data.error) {
                showError(data.error);
                return;
            }

            renderResults(data.results || []);

        } catch (err) {
            // Сетевая ошибка (офлайн, контейнер упал и т.п.)
            spinner.classList.remove('active');
            showError('Ошибка сети. Проверь подключение.');
        }
    }

    // ==========================================================
    // ОТРИСОВКА РЕЗУЛЬТАТОВ
    // ==========================================================

    // ----------------------------------------------------------
    // Строим HTML для каждого результата:
    //   - обложка альбома (или заглушка ♫ если нет URL)
    //   - название трека, исполнитель, жанр
    //   - кнопка «+ добавить»
    //
    // data-track хранит весь объект трека в JSON — при клике
    // «добавить» мы его достанем и отправим на сервер.
    //
    // ВАЖНО: escHtml() вокруг всех данных от Apple —
    // название трека может содержать кавычки и < >.
    // ----------------------------------------------------------
    function renderResults(items) {
        results.innerHTML = '';

        if (items.length === 0) {
            results.innerHTML = '<div class="search-empty">Ничего не найдено</div>';
            results.classList.add('open');
            return;
        }

        items.forEach(item => {
            const el         = document.createElement('div');
            el.className     = 'result-item';
            // Сохраняем весь объект трека в data-атрибуте
            el.dataset.track = JSON.stringify(item);

            el.innerHTML = `
                ${item.cover_url
                    ? `<img
                            class="result-cover"
                            src="${escHtml(item.cover_url)}"
                            alt=""
                            loading="lazy">`
                    : `<div class="result-cover result-cover--empty">♫</div>`
                }
                <div class="result-info">
                    <div class="result-title">${escHtml(item.title)}</div>
                    <div class="result-artist">${escHtml(item.artist)}</div>
                    ${item.genre
                        ? `<div class="result-genre">${escHtml(item.genre)}</div>`
                        : ''
                    }
                </div>
                <button class="result-add-btn" data-itunes="${item.itunes_id}">
                    + добавить
                </button>
            `;

            results.appendChild(el);
        });

        // Открываем дропдаун (display: block через CSS класс .open)
        results.classList.add('open');

        // ----------------------------------------------------------
        // Вешаем обработчики на кнопки «+ добавить».
        // stopPropagation() — чтобы клик не всплыл до document
        // и не закрыл дропдаун через обработчик выше.
        // ----------------------------------------------------------
        results.querySelectorAll('.result-add-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                // Достаём данные трека из ближайшего .result-item
                const trackData = JSON.parse(
                    btn.closest('.result-item').dataset.track
                );
                addTrack(trackData, btn);
            });
        });
    }

    // ==========================================================
    // ДОБАВЛЕНИЕ ТРЕКА В КОЛЛЕКЦИЮ
    // ==========================================================

    // ----------------------------------------------------------
    // Отправляем данные трека на /api/add_track.php.
    // PHP сохраняет в MySQL и возвращает { ok: true, track_id: N }.
    //
    // Три возможных ответа:
    //   ok: true      → трек добавлен → перезагружаем страницу
    //   duplicate: true → уже есть в коллекции → показываем "◈ уже есть"
    //   error: "..."  → что-то пошло не так → показываем ошибку
    //
    // Перезагрузка (location.reload) нужна чтобы новая карточка
    // появилась в сетке — это проще чем строить карточку на лету в JS.
    // ----------------------------------------------------------
    async function addTrack(trackData, btn) {
        // Блокируем кнопку чтобы не добавить дважды
        btn.disabled    = true;
        btn.textContent = '...';

        try {
            const res  = await fetch('/api/add_track.php', {
                method:  'POST',
                headers: { 'Content-Type': 'application/json' },
                // Отправляем весь объект трека (title, artist, cover_url,
                // itunes_id, preview_url, genre)
                body:    JSON.stringify(trackData),
            });
            const data = await res.json();

            if (data.ok) {
                // Успех — визуально подтверждаем, потом обновляем страницу
                btn.textContent = '✓ добавлен';
                btn.classList.add('added');
                setTimeout(() => location.reload(), 900);

            } else if (data.duplicate) {
                // Трек уже есть — не ошибка, просто информируем
                btn.textContent = '◈ уже есть';
                btn.disabled    = false;

            } else {
                // Неизвестная ошибка — даём попробовать снова
                btn.textContent = '✕ ошибка';
                btn.disabled    = false;
                setTimeout(() => {
                    btn.textContent = '+ добавить';
                }, 1500);
            }

        } catch {
            // Сетевая ошибка
            btn.textContent = '✕ ошибка сети';
            btn.disabled    = false;
        }
    }

    // ==========================================================
    // ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
    // ==========================================================

    // ----------------------------------------------------------
    // Закрываем дропдаун и сбрасываем состояние.
    // ----------------------------------------------------------
    function closeResults() {
        results.classList.remove('open');
        results.innerHTML = '';
        spinner.classList.remove('active');
    }

    // ----------------------------------------------------------
    // Показываем сообщение об ошибке внутри дропдауна.
    // ----------------------------------------------------------
    function showError(msg) {
        results.innerHTML =
            `<div class="search-empty">⚠ ${escHtml(msg)}</div>`;
        results.classList.add('open');
    }

    // ----------------------------------------------------------
    // Экранирование HTML — защита от XSS.
    // Данные приходят от Apple и могут содержать любые символы.
    // Например: название трека "It's <You> & Me" без экранирования
    // сломает HTML или позволит вставить произвольный тег.
    // ----------------------------------------------------------
    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g,  '&amp;')
            .replace(/</g,  '&lt;')
            .replace(/>/g,  '&gt;')
            .replace(/"/g,  '&quot;');
    }

})();
