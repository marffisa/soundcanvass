// ============================================================
// public/js/auth.js  —  МИКРО-ЭФФЕКТЫ СТРАНИЦ АВТОРИЗАЦИИ
// ------------------------------------------------------------
// Подключается к login.php и register.php.
// Никакой логики авторизации здесь нет — только визуал:
//   - VHS-глитч на заголовке при фокусе поля
//   - Индикатор силы пароля (только register.php)
//   - Проверка совпадения паролей в реальном времени
//   - Имитация VHS-треска при загрузке страницы
// ============================================================

document.addEventListener('DOMContentLoaded', () => {

    // ----------------------------------------------------------
    // VHS-глитч: при фокусе на любом поле заголовок
    // получает класс glitch-active (можно использовать в CSS
    // для анимации хроматической аберрации через keyframes).
    // ----------------------------------------------------------
    const title  = document.querySelector('.logo-title');
    const inputs = document.querySelectorAll('.auth-form input');

    inputs.forEach(input => {
        input.addEventListener('focus', () => {
            title?.classList.add('glitch-active');
        });
        input.addEventListener('blur', () => {
            title?.classList.remove('glitch-active');
        });
    });

    // ----------------------------------------------------------
    // Chromatic aberration: записываем текст в data-text,
    // CSS использует его для псевдоэлемента ::before со сдвигом
    // (создаёт эффект «расщепления» цвета как на VHS).
    // ----------------------------------------------------------
    const accent = document.querySelector('.logo-title .accent');
    if (accent) {
        accent.setAttribute('data-text', accent.textContent);
    }

    // ----------------------------------------------------------
    // Индикатор силы пароля — только на странице регистрации.
    // Проверяем длину, наличие заглавных, цифр, спецсимволов.
    // Рисуем цветную полоску под полем пароля.
    // ----------------------------------------------------------
    const passInput    = document.getElementById('password');
    const confirmInput = document.getElementById('confirm');

    if (passInput && confirmInput) {

        passInput.addEventListener('input', () => {
            updatePasswordStrength(passInput.value);
        });

        // Подсвечиваем поле confirm: зелёный если совпадает, красный если нет
        confirmInput.addEventListener('input', () => {
            const match = passInput.value === confirmInput.value;
            confirmInput.style.borderColor = confirmInput.value.length > 0
                ? (match ? '#2ecc71' : 'var(--red)')
                : '';
        });
    }

    function updatePasswordStrength(password) {
        // Набираем «очки» за каждое выполненное условие
        let strength = 0;
        if (password.length >= 6)               strength++; // минимальная длина
        if (password.length >= 10)              strength++; // хорошая длина
        if (/[A-Z]/.test(password))             strength++; // заглавные буквы
        if (/[0-9]/.test(password))             strength++; // цифры
        if (/[^a-zA-Z0-9]/.test(password))      strength++; // спецсимволы

        // Создаём полоску если её ещё нет
        let bar = document.getElementById('strength-bar');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'strength-bar';
            bar.style.cssText = `
                height: 2px; margin-top: 4px;
                transition: width 0.3s, background 0.3s;
                width: 0%;
            `;
            passInput.parentNode.appendChild(bar);
        }

        // Цвет: красный → оранжевый → жёлтый → зелёный → тёмно-зелёный
        const colors = ['#c0392b', '#e67e22', '#d4a843', '#2ecc71', '#27ae60'];
        bar.style.width      = `${(strength / 5) * 100}%`;
        bar.style.background = colors[strength - 1] || 'transparent';
    }

    // ----------------------------------------------------------
    // VHS-треск при загрузке: карточка несколько раз
    // моргает с разной непрозрачностью, имитируя помехи кассеты.
    // ----------------------------------------------------------
    const card = document.querySelector('.auth-card');
    if (card) {
        let flickers = 0;
        const flicker = setInterval(() => {
            card.style.opacity = Math.random() > 0.3 ? '1' : '0.85';
            flickers++;
            if (flickers > 5) {
                clearInterval(flicker);
                card.style.opacity = '1';
            }
        }, 60); // каждые 60ms — быстро, незаметно, но атмосферно
    }

});
