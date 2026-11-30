document.addEventListener('DOMContentLoaded', function () {
    var slider = document.getElementById('testimonialSlider');
    if (!slider || slider.dataset.initialized === 'true') return;
    slider.dataset.initialized = 'true';

    var cards = Array.from(slider.querySelectorAll('.testimonial-card'));
    var dots = Array.from(slider.querySelectorAll('.testimonial-dot'));
    var prevButton = slider.querySelector('.testimonial-prev');
    var nextButton = slider.querySelector('.testimonial-next');
    if (!cards.length) return;

    var current = 0;
    var timer = null;
    var hoverPaused = false;
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var AUTOPLAY_DELAY = 3000;

    function show(index, direction) {
        var nextIndex = (index + cards.length) % cards.length;
        if (nextIndex === current && cards[current].classList.contains('active')) return;

        current = nextIndex;
        cards.forEach(function (card, cardIndex) {
            var active = cardIndex === current;
            card.classList.remove('is-entering-next', 'is-entering-prev');
            card.classList.toggle('active', active);
            card.setAttribute('aria-hidden', active ? 'false' : 'true');

            if (active && !reduceMotion) {
                void card.offsetWidth;
                card.classList.add(direction === 'prev' ? 'is-entering-prev' : 'is-entering-next');
            }
        });

        dots.forEach(function (dot, dotIndex) {
            var active = dotIndex === current;
            dot.classList.toggle('active', active);
            dot.setAttribute('aria-current', active ? 'true' : 'false');
        });
    }

    function next() { show(current + 1, 'next'); }
    function previous() { show(current - 1, 'prev'); }

    function stop() {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    }

    function start() {
        stop();
        if (reduceMotion || cards.length < 2 || hoverPaused || document.hidden) return;
        timer = window.setInterval(next, AUTOPLAY_DELAY);
    }

    function resetAfterManualNavigation(callback) {
        callback();
        start();
    }

    if (prevButton) prevButton.addEventListener('click', function () { resetAfterManualNavigation(previous); });
    if (nextButton) nextButton.addEventListener('click', function () { resetAfterManualNavigation(next); });
    dots.forEach(function (dot, index) {
        dot.addEventListener('click', function () {
            resetAfterManualNavigation(function () { show(index, index < current ? 'prev' : 'next'); });
        });
    });

    slider.addEventListener('mouseenter', function () { hoverPaused = true; stop(); });
    slider.addEventListener('mouseleave', function () { hoverPaused = false; start(); });

    var touchStartX = 0;
    var touchStartY = 0;
    slider.addEventListener('touchstart', function (event) {
        if (!event.changedTouches[0]) return;
        touchStartX = event.changedTouches[0].clientX;
        touchStartY = event.changedTouches[0].clientY;
        stop();
    }, { passive: true });

    slider.addEventListener('touchend', function (event) {
        if (!event.changedTouches[0]) return;
        var deltaX = event.changedTouches[0].clientX - touchStartX;
        var deltaY = event.changedTouches[0].clientY - touchStartY;
        if (Math.abs(deltaX) > 45 && Math.abs(deltaX) > Math.abs(deltaY)) {
            deltaX < 0 ? next() : previous();
        }
        start();
    }, { passive: true });

    slider.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') resetAfterManualNavigation(previous);
        if (event.key === 'ArrowRight') resetAfterManualNavigation(next);
    });

    document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });

    cards.forEach(function (card) {
        card.addEventListener('animationend', function () {
            card.classList.remove('is-entering-next', 'is-entering-prev');
        });
    });

    show(0, 'next');
    start();
});