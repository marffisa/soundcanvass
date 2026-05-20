// ============================================================
// public/js/editor.js  —  ЖИВОЙ РЕДАКТОР КАРТОЧКИ
// ------------------------------------------------------------
// Подключается только к edit_track.php.
//
// Три независимых модуля:
//   1. Рецензия → живое обновление превью + счётчик символов
//   2. Цвет вайба → мгновенное изменение превью и фона страницы
//   3. Загрузка коллажа → drag&drop + превью + добавление в коллаж
// ============================================================

(function () {

    // ==========================================================
    // МОДУЛЬ 1: РЕЦЕНЗИЯ — ЖИВОЙ ПРЕВЬЮ
    // ==========================================================

    const reviewInput   = document.getElementById('review-text');
    const previewReview = document.getElementById('preview-review');
    const charCount     = document.getElementById('char-count');
    const MAX_CHARS     = 600;

    if (reviewInput) {
        // Инициализируем счётчик при загрузке страницы
        // (поле может быть уже заполнено из БД)
        updateCharCount();
        updateReviewPreview();

        reviewInput.addEventListener('input', () => {
            updateCharCount();
            updateReviewPreview();
        });
    }

    // ----------------------------------------------------------
    // Обновляем счётчик символов под textarea.
    // При превышении MAX_CHARS добавляем класс .over (красный).
    // Форма всё равно отправится — ограничение только визуальное,
    // реальный максимум — в поле TEXT в MySQL (64KB).
    // ----------------------------------------------------------
    function updateCharCount() {
        const len = reviewInput.value.length;
        charCount.textContent = len;
        charCount.parentElement.classList.toggle('over', len > MAX_CHARS);
    }

    // ----------------------------------------------------------
    // Синхронизируем текст рецензии с превью карточки слева.
    // escHtml защищает от XSS — вдруг кто введёт <script>.
    // nl2br — заменяем переносы строк на <br> для отображения.
    // ----------------------------------------------------------
    function updateReviewPreview() {
        if (!previewReview) return;
        const text = reviewInput.value.trim();
        if (text) {
            previewReview.innerHTML =
                `<span class="review-marker">❝</span>` +
                escHtml(text).replace(/\n/g, '<br>');
        } else {
            previewReview.innerHTML = '';
        }
    }

    // ==========================================================
    // МОДУЛЬ 2: ЦВЕТ ВАЙБА
    // ==========================================================

    const colorInput  = document.getElementById('mood-color');
    const hexDisplay  = document.getElementById('color-hex-display');
    const previewCard = document.getElementById('live-preview');
    const presets     = document.querySelectorAll('.color-preset');

    if (colorInput) {
        // Нативный color picker — событие input срабатывает
        // при каждом движении курсора внутри палитры браузера
        colorInput.addEventListener('input', () => {
            applyColor(colorInput.value);
        });

        // Клик на цветной кнопке-пресете
        presets.forEach(btn => {
            btn.addEventListener('click', () => {
                const color   = btn.dataset.color;
                colorInput.value = color; // синхронизируем нативный picker
                applyColor(color);
            });
        });
    }

    // ----------------------------------------------------------
    // Применяем цвет сразу в трёх местах:
    //   1. CSS-переменная --card-color в превью-карточке
    //      (меняет полосу сверху, цвет жанра, линию рецензии)
    //   2. CSS-переменная --page-accent на <html>
    //      (плавно меняет акцентный фон страницы)
    //   3. Текстовый HEX-дисплей рядом с picker'ом
    //   4. Визуальное выделение активного пресета
    // ----------------------------------------------------------
    function applyColor(hex) {
        if (previewCard) {
            previewCard.style.setProperty('--card-color', hex);
        }
        // Меняем фон всей страницы — CSS transition делает плавно
        document.documentElement.style.setProperty('--page-accent', hex);

        if (hexDisplay) hexDisplay.textContent = hex;

        // Снимаем .active со всех пресетов, ставим на нужный
        presets.forEach(b => {
            b.classList.toggle('active', b.dataset.color === hex);
        });
    }

    // ==========================================================
    // МОДУЛЬ 3: ЗАГРУЗКА КОЛЛАЖА
    // ==========================================================

    const uploadZone   = document.getElementById('upload-zone');
    const uploadInput  = document.getElementById('collage-input');
    const previewStrip = document.getElementById('upload-preview-strip');

    if (uploadZone && uploadInput) {

        // ----------------------------------------------------------
        // Drag & Drop поддержка.
        // dragover должен вызывать preventDefault() — иначе
        // браузер обработает drop сам (откроет файл в новой вкладке).
        // ----------------------------------------------------------
        uploadZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadZone.classList.add('drag-over'); // подсветка зоны
        });

        uploadZone.addEventListener('dragleave', () => {
            uploadZone.classList.remove('drag-over');
        });

        uploadZone.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadZone.classList.remove('drag-over');
            if (e.dataTransfer.files.length) {
                // Переносим файлы из drag event в <input type="file">
                // чтобы они отправились с формой при submit
                transferFilesToInput(e.dataTransfer.files);
            }
        });

        // Обычный выбор через диалог файлов
        uploadInput.addEventListener('change', () => {
            renderUploadPreviews(uploadInput.files);
        });
    }

    // ----------------------------------------------------------
    // Переносим файлы из DataTransfer в <input type="file">.
    // Это нужно чтобы drag&drop файлы тоже отправились с формой.
    // DataTransfer API позволяет программно задать files у input.
    // ----------------------------------------------------------
    function transferFilesToInput(fileList) {
        const dt = new DataTransfer();
        Array.from(fileList).forEach(f => dt.items.add(f));
        uploadInput.files = dt.files;
        renderUploadPreviews(uploadInput.files);
    }

    // ----------------------------------------------------------
    // Показываем превью выбранных файлов под зоной загрузки.
    // FileReader читает файл локально (без отправки на сервер).
    // Одновременно добавляем изображение в превью коллажа слева.
    // ----------------------------------------------------------
    function renderUploadPreviews(files) {
        if (!previewStrip) return;
        previewStrip.innerHTML = ''; // очищаем старые превью

        Array.from(files).forEach(file => {
            const reader    = new FileReader();
            reader.onload   = (e) => {
                // Маленький thumbnail под зоной загрузки
                const img       = document.createElement('img');
                img.src         = e.target.result; // base64 data URL
                img.className   = 'upload-thumb';
                img.title       = file.name;
                previewStrip.appendChild(img);

                // Добавляем в живой коллаж на превью-карточке
                addToPreviewCollage(e.target.result);
            };
            reader.readAsDataURL(file); // читаем как base64
        });
    }

    // ----------------------------------------------------------
    // Добавляем изображение в коллаж на превью-карточке.
    // Каждое фото получает случайный поворот (--rot) и смещение
    // (--tx, --ty) — создаётся эффект «набросанных снимков».
    //
    // Если блок коллажа ещё не существует — создаём его.
    // Максимум 5 фото (как в PHP).
    // ----------------------------------------------------------
    function addToPreviewCollage(src) {
        let collage = document.getElementById('preview-collage');

        if (!collage) {
            collage    = document.createElement('div');
            collage.className = 'card-collage';
            collage.id = 'preview-collage';
            previewCard?.querySelector('.card-inner')?.appendChild(collage);
        }

        const count = collage.querySelectorAll('.collage-item').length;
        if (count >= 5) return; // не больше 5 фото

        // Случайный угол: чётные — вправо, нечётные — влево
        const sign = count % 2 === 0 ? 1 : -1;
        const rot  = sign * (2 + Math.floor(Math.random() * 5));
        const tx   = Math.floor(Math.random() * 17) - 8;  // от -8 до +8px
        const ty   = Math.floor(Math.random() * 9)  - 4;  // от -4 до +4px

        const wrap = document.createElement('div');
        wrap.className = 'collage-item';
        wrap.style.cssText =
            `--rot: ${rot}deg; --tx: ${tx}px; --ty: ${ty}px; z-index: ${count + 1};`;

        const img = document.createElement('img');
        img.src   = src;
        img.alt   = '';
        wrap.appendChild(img);
        collage.appendChild(wrap);
    }

    // ==========================================================
    // ВСПОМОГАТЕЛЬНЫЕ
    // ==========================================================

    // Экранируем HTML-спецсимволы перед вставкой в innerHTML
    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

})();
