import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import { initSmoothScroll } from './modules/smooth-scroll';

gsap.registerPlugin(ScrollTrigger, SplitText);

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
const rupees = (n) => '₹' + Number(n).toLocaleString('en-IN');

document.addEventListener('DOMContentLoaded', () => {
    // Phones check out on their own page: just the form, native scrolling.
    if ($('[data-checkout-page]')) {
        checkout(null);
        return;
    }
    if ($('[data-track]')) {
        trackForm($('[data-track]'));
        return;
    }
    const lenis = initSmoothScroll();
    anchors(lenis);
    bar();
    deal();
    slides();
    copyCode();
    checkout(lenis);
    motion();
});

/**
 * Hero banners take turns every few seconds; the dots pick one. Turning
 * stops while the pointer is over them, and never starts with reduced motion.
 */
function slides() {
    const root = $('[data-slides]');
    if (!root) return;
    const images = $$('[data-slide]', root);
    const dots = $$('[data-dot]', root);
    let current = 0;
    let timer = null;

    const show = (next) => {
        current = (next + images.length) % images.length;
        images.forEach((img, i) => {
            img.classList.toggle('opacity-100', i === current);
            img.classList.toggle('opacity-0', i !== current);
            img.toggleAttribute('aria-hidden', i !== current);
        });
        dots.forEach((dot, i) => {
            const on = i === current;
            dot.classList.toggle('w-8', on);
            dot.classList.toggle('bg-brand', on);
            dot.classList.toggle('w-2.5', !on);
            dot.classList.toggle('bg-ink/25', !on);
            dot.toggleAttribute('aria-current', on);
        });
    };
    const stop = () => clearInterval(timer);
    const start = () => {
        stop();
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(() => show(current + 1), 4500);
    };

    dots.forEach((dot) => dot.addEventListener('click', () => {
        show(Number(dot.dataset.dot));
        start();
    }));
    root.addEventListener('pointerenter', stop);
    root.addEventListener('pointerleave', start);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
    start();
}

/**
 * Track order: checks the order number and mobile number as they are typed,
 * with the same rules as the server, and stops an empty or wrong submit.
 */
function trackForm(form) {
    const rules = {
        number: (v) => (!v ? 'Please fill in this field.' : /^[A-Z0-9-]{4,20}$/.test(v) ? '' : 'Enter the order number from your email, like SP-26-95DCFF.'),
        phone: (v) =>
            !v ? 'Please fill in this field.' : !/^[6-9]\d{9}$/.test(v) ? 'Enter a 10 digit mobile number starting with 6, 7, 8 or 9.' : /^(\d)\1{9}$/.test(v) ? 'Enter a real mobile number.' : '',
    };
    const tidy = {
        number: (v) => v.replace(/\s+/g, '').toUpperCase(),
        phone: (v) => {
            const d = v.replace(/\D/g, '');
            return /^(91|0)\d{10}$/.test(d) ? d.slice(-10) : d;
        },
    };
    const check = (input, clean) => {
        if (clean) input.value = tidy[input.name](input.value);
        const message = rules[input.name](tidy[input.name](input.value));
        const error = $('[data-error]', input.closest('[data-field]'));
        error.textContent = message;
        input.toggleAttribute('aria-invalid', !!message);
        return !message;
    };
    const inputs = [form.elements.number, form.elements.phone];
    inputs.forEach((input) => {
        input.addEventListener('blur', () => input.value && check(input, true));
        input.addEventListener('input', () => input.hasAttribute('aria-invalid') && check(input, false));
    });
    form.addEventListener('submit', (event) => {
        const bad = inputs.filter((input) => !check(input, true));
        if (bad.length) {
            event.preventDefault();
            bad[0].focus();
        }
    });
}

/** In-page links glide with Lenis and land below the fixed bar. */
function anchors(lenis) {
    $$('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const target = $(link.getAttribute('href'));
            if (!target) return;
            event.preventDefault();
            lenis ? lenis.scrollTo(target, { offset: -110 }) : target.scrollIntoView({ behavior: 'smooth' });
        });
    });
}

/** White bar once the page moves; floating Buy now after the banner. */
function bar() {
    const header = $('[data-bar]');
    const float = $('[data-float-buy]');
    const books = $('#books');
    const update = () => {
        header.toggleAttribute('data-scrolled', scrollY > 20);
        const rect = books.getBoundingClientRect();
        const inBooks = rect.top < innerHeight * 0.6 && rect.bottom > innerHeight * 0.4;
        float.toggleAttribute('data-on', scrollY > innerHeight * 0.7 && !inBooks);
    };
    addEventListener('scroll', update, { passive: true });
    update();
}

/**
 * The deal countdown. Each visitor gets an end about 1 day 14 hours away
 * (a little more or less, so it never looks fixed), kept in the browser so a
 * refresh carries on from where it was. When it runs out, a new one starts.
 */
const DEAL_KEY = 'shubhanga-cbse-deal-ends';
const DEAL_LENGTH = 38 * 60 * 60 * 1000; // 1 day 14 hours
const DEAL_SPREAD = 50 * 60 * 1000; // up to 50 minutes either way

function deal() {
    const timers = $$('[data-timer]');
    const texts = $$('[data-deal-text]');
    if (!timers.length && !texts.length) return;

    const fresh = () => Date.now() + DEAL_LENGTH + Math.round((Math.random() * 2 - 1) * DEAL_SPREAD);
    const read = () => {
        try {
            return Number(localStorage.getItem(DEAL_KEY)) || 0;
        } catch {
            return 0;
        }
    };
    const save = (end) => {
        try {
            localStorage.setItem(DEAL_KEY, String(end));
        } catch {
            // Private mode: the countdown still runs, it just starts again next visit.
        }
    };

    let end = read();
    // Missing, finished, or further away than a deal can be: start a new one.
    if (end <= Date.now() || end > Date.now() + DEAL_LENGTH + DEAL_SPREAD) {
        end = fresh();
        save(end);
    }

    const pad = (n) => String(n).padStart(2, '0');
    const tick = () => {
        let left = end - Date.now();
        if (left <= 0) {
            end = fresh();
            save(end);
            left = end - Date.now();
        }
        const total = Math.floor(left / 1000);
        const parts = { d: Math.floor(total / 86400), h: Math.floor(total / 3600) % 24, m: Math.floor(total / 60) % 60, s: total % 60 };
        timers.forEach((timer) => {
            $$('[data-t]', timer).forEach((el) => {
                const value = pad(parts[el.dataset.t]);
                if (el.textContent !== value) el.textContent = value;
            });
        });
        const text = `${parts.d}d ${pad(parts.h)}h ${pad(parts.m)}m ${pad(parts.s)}s`;
        texts.forEach((el) => (el.textContent = text));
    };
    tick();
    setInterval(tick, 1000);
}

/** The hero's Copy button puts the coupon code on the clipboard. */
function copyCode() {
    $$('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const label = $('[data-copy-label]', button);
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                label.textContent = 'Copied!';
            } catch {
                label.textContent = button.dataset.copy;
            }
            setTimeout(() => (label.textContent = 'Copy'), 1800);
        });
    });
}

/**
 * Buy now opens a short checkout for that one book: a popup on wider
 * screens, its own page on phones (a tall popup cannot scroll well there).
 * Prices come from the server (book, coupon, delivery to the PIN code), and
 * placing the order posts to the store's own checkout, which opens Razorpay next.
 */
const PHONE = '(max-width: 767px)';

function checkout(lenis) {
    const books = JSON.parse($('[data-books]').textContent);
    const dialog = $('[data-checkout]');
    const asPage = dialog.hasAttribute('data-checkout-page');
    const form = $('[data-checkout-form]');
    const input = $('[data-coupon-input]', dialog);
    const applyButton = $('[data-coupon-apply]', dialog);
    const message = $('[data-coupon-msg]', dialog);
    const suggest = $('[data-coupon-suggest]', dialog);
    const stateField = $('[data-co-state]', dialog);
    const pinField = $('[data-co-pin]', dialog);
    const pay = $('[data-co-pay]', dialog);
    const token = $('meta[name="csrf-token"]').content;
    let book = null;
    let slug = null;
    let qty = 1;
    let code = ''; // the code the customer asked for
    let quote = null; // the server's answer for the current choices
    let request = 0;
    let timer = null;

    const say = (text, ok) => {
        message.textContent = text || '';
        message.classList.toggle('hidden', !text);
        message.classList.toggle('text-leaf', !!ok);
        message.classList.toggle('text-brand', !ok);
    };

    const render = () => {
        const subtotal = quote?.subtotal ?? book.price * qty;
        const discount = quote?.discount ?? 0;
        const total = quote?.total ?? subtotal;
        $('[data-co-qty]', dialog).textContent = qty;
        $('[data-co-sub]', dialog).textContent = rupees(subtotal);
        $$('[data-co-total]', dialog).forEach((el) => (el.textContent = rupees(total)));
        $('[data-co-ship]', dialog).textContent = quote?.shipping_text ?? 'Add your state and PIN code';

        const row = $('[data-co-discount-row]', dialog);
        const applied = quote?.coupon;
        row.classList.toggle('hidden', !applied || !discount);
        row.classList.toggle('flex', !!applied && !!discount);
        if (applied) {
            $('[data-co-code]', dialog).textContent = applied;
            $('[data-co-discount]', dialog).textContent = '−' + rupees(discount);
        }
        input.readOnly = !!applied;
        applyButton.textContent = applied ? 'Remove' : 'Apply';
        suggest?.classList.toggle('hidden', !!applied);
    };

    /** Asks the server for prices. Only the newest answer counts. */
    const refresh = async () => {
        const mine = ++request;
        applyButton.disabled = true;
        try {
            const response = await fetch('/cbse/quote', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ slug, qty, code, state: stateField.value, pincode: pinField.value.trim() }),
            });
            const data = await response.json();
            if (mine !== request) return;
            if (!data.ok) {
                quote = null;
                say(data.message || 'Something went wrong. Please try again.', false);
                return;
            }
            quote = data;
            qty = data.qty;
            if (code) {
                say(data.coupon_message, data.coupon_ok);
                if (!data.coupon_ok) code = '';
            }
        } catch {
            if (mine === request) say('Could not reach the shop. Check your internet and try again.', false);
        } finally {
            if (mine === request) {
                applyButton.disabled = false;
                render();
                fields.recheckPin();
            }
        }
    };
    const refreshSoon = () => {
        clearTimeout(timer);
        timer = setTimeout(refresh, 300);
    };

    const open = (bookSlug, startQty = 1, startCode = '') => {
        if (!books[bookSlug]) return;
        slug = bookSlug;
        book = books[slug];
        qty = Math.max(1, Number(startQty) || 1);
        code = (startCode || '').toUpperCase();
        quote = null;
        input.value = code;
        say('', true);
        $('[data-co-image]', dialog).src = book.image;
        $('[data-co-image]', dialog).alt = book.name;
        $('[data-co-name]', dialog).textContent = book.name;
        $('[data-co-meta]', dialog).textContent = book.meta;
        $('[data-co-price]', dialog).textContent = rupees(book.price);
        pay.disabled = false;
        render();
        refresh();
        if (asPage) return;
        lenis?.stop();
        dialog.showModal();
        gsap.fromTo(dialog, { y: 40, autoAlpha: 0, scale: 0.97 }, { y: 0, autoAlpha: 1, scale: 1, duration: 0.5, ease: 'expo.out' });
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-buy]');
        if (!button) return;
        if (matchMedia(PHONE).matches && dialog.dataset.pageUrl) {
            location.href = dialog.dataset.pageUrl.replace('__slug__', encodeURIComponent(button.dataset.buy));
            return;
        }
        open(button.dataset.buy);
    });

    $$('[data-qty]', dialog).forEach((b) =>
        b.addEventListener('click', () => {
            const next = Math.min(Math.max(1, qty + Number(b.dataset.qty)), Math.min(book.stock, 50));
            if (next === qty) return;
            qty = next;
            quote = null;
            render();
            refreshSoon();
        }),
    );

    const applyCode = (value) => {
        code = value.trim().toUpperCase();
        input.value = code;
        if (!code) return say('Enter a coupon code.', false);
        refresh();
    };
    applyButton.addEventListener('click', () => {
        if (quote?.coupon) {
            code = '';
            input.value = '';
            say('', true);
            refresh();
            return;
        }
        applyCode(input.value);
    });
    input.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        if (!quote?.coupon) applyCode(input.value);
    });
    suggest?.addEventListener('click', () => applyCode(suggest.dataset.couponSuggest));

    stateField.addEventListener('change', refreshSoon);
    pinField.addEventListener('input', () => pinField.value.trim().length === 6 && refreshSoon());

    if (!asPage) {
        $$('[data-close]', dialog).forEach((b) => b.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', (event) => event.target === dialog && dialog.close());
        dialog.addEventListener('close', () => lenis?.start());
    }

    const fields = validation(form, () => quote);

    form.addEventListener('submit', (event) => {
        const first = fields.checkAll();
        if (first) {
            event.preventDefault();
            first.focus();
            return;
        }
        $('[data-co-slug]', form).value = slug;
        $('[data-co-qty-input]', form).value = qty;
        $('[data-co-coupon-input]', form).value = quote?.coupon || '';
        // With delivery known, the store checks the total still matches before charging.
        $('[data-co-seen]', form).value = quote && quote.shipping !== null ? quote.total : '';
        pay.disabled = true;
    });

    // The checkout page starts with its book; on the landing page, back from
    // the server with a problem: open the same book again, details kept.
    if (dialog.dataset.reopen) {
        open(dialog.dataset.reopen, dialog.dataset.oldQty, dialog.dataset.oldCoupon);
    }
}

/**
 * Checkout field rules, with the message shown under each field. A field
 * is checked when the customer leaves it, then on every key once it has
 * shown an error, and all of them when the order is placed. The server
 * checks the same rules again.
 */
const RULES = {
    name: (v) =>
        !v ? 'Please enter your name.'
        : v.length < 2 ? 'Name is too short.'
        : !/^[\p{L}][\p{L} .'-]*$/u.test(v) ? 'Use letters only, without numbers or symbols.'
        : null,
    phone: (v) => {
        const digits = v.replace(/\D/g, '').replace(/^(91|0)(?=\d{10}$)/, '');
        return !v ? 'Please enter your mobile number.'
            : digits.length !== 10 ? 'Enter a 10 digit mobile number.'
            : !/^[6-9]/.test(digits) ? 'Indian mobile numbers start with 6, 7, 8 or 9.'
            : /^(\d)\1{9}$/.test(digits) ? 'Enter a real mobile number.'
            : null;
    },
    email: (v) =>
        !v ? 'Please enter your email. We send the order details there.'
        : !/^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(v) ? 'Enter a valid email, like name@gmail.com.'
        : null,
    address: (v) =>
        !v ? 'Please enter the delivery address.'
        : v.length < 10 ? 'Add more detail: house number, street and area.'
        : !/[\p{L}]/u.test(v) ? 'Add the street or area name.'
        : null,
    city: (v) =>
        !v ? 'Please enter your city.'
        : v.length < 2 || !/^[\p{L}][\p{L} .'-]*$/u.test(v) ? 'Enter a valid city name.'
        : null,
    state: (v) => (!v ? 'Please choose your state.' : null),
    pincode: (v, quote) =>
        !v ? 'Please enter your PIN code.'
        : !/^[1-9]\d{5}$/.test(v) ? 'Enter a 6 digit PIN code.'
        : quote && quote.deliverable === false ? quote.shipping_text
        : null,
};

function validation(form, getQuote) {
    const items = Object.keys(RULES).map((name) => {
        const input = form.elements[name];
        const box = input.closest('[data-field]');
        return { name, input, error: $('[data-error]', box), shown: input.getAttribute('aria-invalid') === 'true' };
    });

    const check = (item) => {
        const value = item.input.value.trim();
        const message = RULES[item.name](value, getQuote());
        item.error.textContent = message || '';
        item.input.toggleAttribute('aria-invalid', !!message);
        if (message) item.input.setAttribute('aria-invalid', 'true');
        item.shown = !!message;
        return !message;
    };

    items.forEach((item) => {
        const { input, name } = item;
        input.addEventListener('input', () => {
            // Keep only what each field can hold.
            if (name === 'pincode') input.value = input.value.replace(/\D/g, '').slice(0, 6);
            if (name === 'phone') input.value = input.value.replace(/[^\d+ ]/g, '');
            if (item.shown) check(item);
        });
        input.addEventListener('blur', () => {
            if (name === 'phone') {
                const digits = input.value.replace(/\D/g, '').replace(/^(91|0)(?=\d{10}$)/, '');
                if (digits.length === 10) input.value = digits;
            }
            if (name === 'email') input.value = input.value.trim().toLowerCase();
            if (name === 'name' || name === 'city') input.value = input.value.replace(/\s+/g, ' ').trim();
            if (input.value.trim() || item.shown) check(item);
        });
        if (name === 'state') input.addEventListener('change', () => check(item));
    });

    return {
        /** Checks every field; returns the first one with a problem, or null. */
        checkAll: () => items.filter((item) => !check(item)).map((item) => item.input)[0] ?? null,
        /** Re-checks the PIN code once delivery for it is known. */
        recheckPin: () => {
            const pin = items.find((item) => item.name === 'pincode');
            if (pin.input.value.trim().length === 6) check(pin);
        },
    };
}

/** Load and scroll animations. Nothing moves when reduced motion is on. */
function motion() {
    const mm = gsap.matchMedia();
    mm.add('(prefers-reduced-motion: no-preference)', () => {
        document.fonts.ready.then(() => {
            const title = $('[data-hero-title]');
            const split = SplitText.create(title, { type: 'lines', mask: 'lines' });
            const intro = gsap.timeline({ defaults: { ease: 'expo.out' } });
            intro
                .from(split.lines, { yPercent: 110, duration: 1.1, stagger: 0.08 })
                .from('[data-hero]', { y: 24, autoAlpha: 0, duration: 0.9, stagger: 0.08 }, 0.25)
                .from('[data-hero-art]', { autoAlpha: 0, scale: 1.04, duration: 1.6 }, 0);


            $$('[data-reveal]').forEach((el) => {
                gsap.from(el, { y: 40, autoAlpha: 0, duration: 1, ease: 'expo.out', scrollTrigger: { trigger: el, start: 'top 88%' } });
            });

            $$('[data-count]').forEach((el) => {
                const end = Number(el.dataset.count);
                const value = { n: 0 };
                gsap.to(value, {
                    n: end,
                    duration: 1.6,
                    ease: 'power2.out',
                    scrollTrigger: { trigger: el, start: 'top 92%' },
                    onUpdate: () => (el.textContent = Math.round(value.n).toLocaleString('en-IN')),
                });
            });

            gsap.from('[data-book]:not([hidden])', {
                y: 40, autoAlpha: 0, duration: 0.8, ease: 'power3.out', stagger: 0.05,
                scrollTrigger: { trigger: '[data-grid]', start: 'top 85%' },
            });
            gsap.from('[data-benefit]', {
                y: 50, autoAlpha: 0, duration: 0.9, ease: 'expo.out', stagger: 0.1,
                scrollTrigger: { trigger: '[data-benefits]', start: 'top 80%' },
            });
            gsap.from('[data-stories]', {
                x: 120, autoAlpha: 0, duration: 1.2, ease: 'expo.out',
                scrollTrigger: { trigger: '[data-stories]', start: 'top 82%' },
            });

            ScrollTrigger.refresh();
        });
    });
}
