let intro = document.querySelector('.introduction');
let logo = document.querySelector('.logo-intro');
let logoSpan = document.querySelectorAll('.logo-parts');

function dismissIntro() {
    if (!intro || intro.dataset.dismissed === '1') return;
    intro.dataset.dismissed = '1';
    intro.style.top = '-120vh';
    intro.style.opacity = '0';
    intro.style.pointerEvents = 'none';
    setTimeout(() => {
        intro.style.display = 'none';
    }, 1000);
}

window.addEventListener('DOMContentLoaded', () => {
    if (intro) {
        // Permitir cerrar la cortinilla con un toque/clic en dispositivos móviles
        intro.addEventListener('click', dismissIntro);

        setTimeout(() => {
            logoSpan.forEach((span, index) => {
                setTimeout(() => {
                    span.classList.add('active');
                }, (index + 1) * 100);
            });

            setTimeout(() => {
                logoSpan.forEach((span, index) => {
                    setTimeout(() => {
                        span.classList.remove('active');
                        span.classList.add('fade');
                    }, (index + 1) * 50);
                });
            }, 1800);

            setTimeout(dismissIntro, 2300);
        }, 50);
    }

    // Habilitar toque (tap) en tarjetas con hover para iPhone / dispositivos táctiles
    const touchCards = document.querySelectorAll('.con, .elemento');
    touchCards.forEach((card) => {
        card.addEventListener('click', () => {
            const wasActive = card.classList.contains('is-active');
            touchCards.forEach((c) => c.classList.remove('is-active'));
            if (!wasActive) {
                card.classList.add('is-active');
            }
        });
    });
});
