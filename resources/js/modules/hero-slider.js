import { prefersReducedMotion } from './smooth-scroll';

const EVERY = 7000;

/**
 * Home banner slides: crossfade on a timer and from the dots. The timer
 * rests while the pointer or keyboard focus is on the text, when the
 * visitor pauses it, and when reduced motion is preferred.
 */
export function initHeroSlider(ready = Promise.resolve()) {
    const slides = [...document.querySelectorAll('[data-hero-slide]')];
    if (slides.length < 2) return;

    const photos = [...document.querySelectorAll('[data-hero-photo]')];
    const dots = [...document.querySelectorAll('[data-hero-dot]')];
    const pause = document.querySelector('[data-hero-pause]');
    const area = document.querySelector('[data-hero-slides]');
    let current = 0;
    let paused = prefersReducedMotion();
    let resting = false;
    let timer;

    const restart = () => {
        clearInterval(timer);
        if (!paused && !resting) timer = setInterval(() => show(current + 1), EVERY);
    };

    const show = (index) => {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            slide.classList.toggle('opacity-0', i !== current);
            slide.classList.toggle('invisible', i !== current);
        });
        photos.forEach((photo, i) => photo.classList.toggle('opacity-0', i !== current));
        dots.forEach((dot, i) => (i === current ? dot.setAttribute('aria-current', 'true') : dot.removeAttribute('aria-current')));
    };

    dots.forEach((dot, i) => dot.addEventListener('click', () => { show(i); restart(); }));

    pause?.addEventListener('click', () => {
        paused = !paused;
        pause.setAttribute('aria-label', paused ? 'Play the slides' : 'Pause the slides');
        pause.querySelector('[data-icon-pause]').classList.toggle('hidden', paused);
        pause.querySelector('[data-icon-play]').classList.toggle('hidden', !paused);
        restart();
    });

    const rest = (on) => () => { resting = on; restart(); };
    area.addEventListener('pointerenter', (e) => e.pointerType === 'mouse' && rest(true)());
    area.addEventListener('pointerleave', rest(false));
    area.addEventListener('focusin', rest(true));
    area.addEventListener('focusout', rest(false));

    ready.then(restart);
}
