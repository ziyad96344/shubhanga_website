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
    const lenis = initSmoothScroll();
    anchors(lenis);
    bar();
    tabs();
    copyCode();
    checkout(lenis);
    motion();
});

/** In-page links glide with Lenis and land below the fixed bar. */
function anchors(lenis) {
    $$('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const target = $(link.getAttribute('href'));
            if (!target) return;
            event.preventDefault();
            lenis ? lenis.scrollTo(target, { offset: -72 }) : target.scrollIntoView({ behavior: 'smooth' });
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
 * Class tabs show one class at a time. The search box looks through every
 * class at once; clearing it goes back to the chosen tab.
 */
function tabs() {
    const list = $('[data-tabs]');
    const books = $$('[data-book]');
    const input = $('[data-search]');
    const clear = $('[data-search-clear]');
    const status = $('[data-search-status]');
    const empty = $('[data-search-empty]');
    let tab = $('[data-tab][aria-selected="true"]', list)?.dataset.tab;
    let timer = null;

    const show = (shown) => {
        books.forEach((b) => (b.hidden = !shown.includes(b)));
        ScrollTrigger.refresh();
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            gsap.fromTo(shown.slice(0, 20), { y: 28, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.6, ease: 'power3.out', stagger: 0.035, overwrite: true });
            gsap.set(shown.slice(20), { y: 0, autoAlpha: 1 });
        }
    };

    const update = () => {
        const words = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
        clear.classList.toggle('hidden', !words.length);
        clear.classList.toggle('grid', !!words.length);
        $$('[data-tab]', list).forEach((t) => t.setAttribute('aria-selected', String(!words.length && t.dataset.tab === tab)));

        if (!words.length) {
            status.classList.add('hidden');
            empty.classList.add('hidden');
            empty.classList.remove('grid');
            show(books.filter((b) => b.dataset.group === tab));
            return;
        }

        const shown = books.filter((b) => words.every((w) => b.dataset.text.includes(w)));
        status.textContent = shown.length
            ? `${shown.length} ${shown.length === 1 ? 'book' : 'books'} for “${input.value.trim()}”`
            : '';
        status.classList.toggle('hidden', !shown.length);
        empty.classList.toggle('hidden', !!shown.length);
        empty.classList.toggle('grid', !shown.length);
        show(shown);
    };

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-tab]');
        if (!button) return;
        tab = button.dataset.tab;
        input.value = '';
        button.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' });
        update();
    });

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(update, 150);
    });
    $('[data-search-form]').addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);
        update();
        input.blur();
    });
    clear.addEventListener('click', () => {
        input.value = '';
        update();
        input.focus();
    });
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
                .from('[data-hero-art]', { x: 80, autoAlpha: 0, duration: 1.4 }, 0.1);

            // The books drift up a little as the banner scrolls away.
            gsap.to('[data-hero-art]', {
                yPercent: -8,
                ease: 'none',
                scrollTrigger: { trigger: '[data-hero-art]', start: 'top top', end: 'bottom top', scrub: true },
            });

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
