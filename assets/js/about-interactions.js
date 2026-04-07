(function () {
    const isMobile = window.matchMedia('(max-width: 768px)').matches;
    if (!isMobile) {
        return;
    }

    const pretextRoot = document.getElementById('hero-pretext-root');
    const visualCards = Array.from(document.querySelectorAll('.about-visual-card'));

    function toggleActive(element) {
        if (!(element instanceof HTMLElement)) {
            return;
        }

        element.classList.toggle('is-active');
    }

    if (pretextRoot instanceof HTMLElement) {
        pretextRoot.addEventListener('pointerdown', function () {
            toggleActive(pretextRoot);
        }, { passive: true });
    }

    visualCards.forEach(function (card) {
        if (!(card instanceof HTMLElement)) {
            return;
        }

        card.addEventListener('pointerdown', function () {
            visualCards.forEach(function (item) {
                if (item !== card) {
                    item.classList.remove('is-active');
                }
            });
            toggleActive(card);
        }, { passive: true });
    });
})();
