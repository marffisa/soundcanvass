// ============================================================
// public/js/tracks.js  —  УДАЛЕНИЕ ТРЕКОВ + АУДИО PREVIEW
// ------------------------------------------------------------
// Подключается к dashboard.php и profile.php.
//
// Две независимые функции:
//   1. Удаление трека — модальное окно подтверждения →
//      POST /api/delete_track.php → анимация исчезновения карточки
//   2. Аудио preview — воспроизведение 30-сек MP3 от Apple
//      по клику на кнопку ▶ на обложке трека
// ============================================================

(function () {

    // ==========================================================
    // ЧАСТЬ 1: УДАЛЕНИЕ ТРЕКОВ
    // ==========================================================

    // Создаём модальное окно программно (не в PHP-шаблоне),
    // чтобы оно было одно на всю страницу, а не по одному
    // на каждую карточку.
    const modal        = createDeleteModal();
    let pendingTrackId = null; // ID трека, который хотим удалить

    document.body.appendChild(modal.backdrop);

    // ----------------------------------------------------------
    // Делегирование событий: слушаем клики на уровне document.
    // Так работает и для карточек, добавленных динамически.
    // Кнопка удаления имеет атрибут data-delete="<track_id>".
    // ----------------------------------------------------------
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-delete]');
        if (!btn) return;

        pendingTrackId      = btn.dataset.delete;
        const title         = btn.dataset.title || 'этот трек';
        modal.title.textContent = 'Удалить трек?';
        modal.body.textContent  = `«${title}» будет удалён из коллекции безвозвратно.`;
        modal.backdrop.classList.add('open'); // показываем модалку
    });

    // Закрытие по кнопке «Отмена» или клику на фон
    modal.cancelBtn.addEventListener('click', closeModal);
    modal.backdrop.addEventListener('click', (e) => {
        if (e.target === modal.backdrop) closeModal();
    });

    // ----------------------------------------------------------
    // Подтверждение удаления:
    //   1. Блокируем кнопку чтобы не кликнули дважды
    //   2. Шлём POST на API
    //   3. При успехе — анимируем исчезновение карточки
    //   4. Обновляем счётчик треков в шапке коллекции
    // ----------------------------------------------------------
    modal.confirmBtn.addEventListener('click', async () => {
        if (!pendingTrackId) return;

        modal.confirmBtn.disabled    = true;
        modal.confirmBtn.textContent = '...';

        try {
            const res  = await fetch('/api/delete_track.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ track_id: parseInt(pendingTrackId) }),
            });
            const data = await res.json();

            if (data.ok) {
                // Плавно убираем карточку из DOM
                const card = document.querySelector(
                    `.track-card[data-id="${pendingTrackId}"]`
                );
                if (card) {
                    card.style.transition = 'opacity 0.3s, transform 0.3s';
                    card.style.opacity    = '0';
                    card.style.transform  = 'scale(0.95)';
                    setTimeout(() => card.remove(), 320);
                }
                closeModal();
                updateTrackCount(-1); // уменьшаем счётчик на 1
            }
        } catch {
            modal.confirmBtn.textContent = '✕ ошибка сети';
            setTimeout(() => {
                modal.confirmBtn.textContent = 'Удалить';
                modal.confirmBtn.disabled    = false;
            }, 1500);
        }
    });

    function closeModal() {
        modal.backdrop.classList.remove('open');
        modal.confirmBtn.disabled    = false;
        modal.confirmBtn.textContent = 'Удалить';
        pendingTrackId               = null;
    }

    // ----------------------------------------------------------
    // Обновляем счётчик "N треков" в шапке коллекции.
    // delta = -1 при удалении.
    // Русские окончания: 1 трек, 2-4 трека, 5+ треков.
    // ----------------------------------------------------------
    function updateTrackCount(delta) {
        const counter = document.querySelector('.track-count');
        if (!counter) return;
        const match = counter.textContent.match(/\d+/);
        if (!match) return;
        const n    = Math.max(0, parseInt(match[0]) + delta);
        const word = n === 1 ? 'трек' : n < 5 ? 'трека' : 'треков';
        counter.textContent = `${n} ${word}`;
    }

    // ----------------------------------------------------------
    // Строим DOM модального окна программно.
    // Возвращаем ссылки на нужные элементы для управления.
    // ----------------------------------------------------------
    function createDeleteModal() {
        const backdrop   = document.createElement('div');
        backdrop.className = 'modal-backdrop';

        const box        = document.createElement('div');
        box.className    = 'modal-box';

        const title      = document.createElement('div');
        title.className  = 'modal-title';

        const body       = document.createElement('div');
        body.className   = 'modal-body';

        const actions    = document.createElement('div');
        actions.className = 'modal-actions';

        const cancelBtn  = document.createElement('button');
        cancelBtn.className   = 'modal-btn modal-btn--cancel';
        cancelBtn.textContent = 'Отмена';

        const confirmBtn = document.createElement('button');
        confirmBtn.className   = 'modal-btn modal-btn--confirm';
        confirmBtn.textContent = 'Удалить';

        actions.append(cancelBtn, confirmBtn);
        box.append(title, body, actions);
        backdrop.appendChild(box);

        return { backdrop, title, body, cancelBtn, confirmBtn };
    }

    // ==========================================================
    // ЧАСТЬ 2: АУДИО PREVIEW (30 секунд от Apple)
    // ==========================================================

    // Храним текущий аудио-объект, чтобы можно было
    // остановить предыдущий при клике на другой трек.
    let currentAudio = null;

    // ----------------------------------------------------------
    // Кнопка ▶ на обложке имеет атрибут data-preview="<url>".
    // URL — это 30-секундный MP3 от Apple iTunes.
    // При повторном клике — останавливаем воспроизведение.
    // ----------------------------------------------------------
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.preview-btn');
        if (!btn) return;

        const url = btn.dataset.preview;
        if (!url) return;

        // Тот же трек играет → стоп
        if (currentAudio && !currentAudio.paused
            && currentAudio._previewUrl === url) {
            currentAudio.pause();
            btn.textContent = '▶';
            btn.classList.remove('playing');
            return;
        }

        // Другой трек играл → останавливаем его
        if (currentAudio) {
            currentAudio.pause();
            document.querySelectorAll('.preview-btn.playing').forEach(b => {
                b.textContent = '▶';
                b.classList.remove('playing');
            });
        }

        // Создаём новый Audio и запускаем
        const audio        = new Audio(url);
        audio._previewUrl  = url; // сохраняем URL для сравнения
        currentAudio       = audio;

        btn.textContent = '■'; // квадрат = стоп
        btn.classList.add('playing');

        // audio.play() возвращает Promise — ловим ошибку
        // (браузер может заблокировать автовоспроизведение)
        audio.play().catch(() => {
            btn.textContent = '▶';
            btn.classList.remove('playing');
        });

        // Когда трек закончился — возвращаем кнопку в исходное
        audio.addEventListener('ended', () => {
            btn.textContent = '▶';
            btn.classList.remove('playing');
        });
    });

})();
