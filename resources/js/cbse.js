import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import { adEvent, adEventOnce } from './modules/ad-events';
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
    // A book page: no banner, just the photos, the shop and the price bar on phones.
    if ($('[data-book-page]')) {
        deal();
        gallery();
        buyBar();
        checkout(lenis);
        reviews(lenis);
        const slug = $('[data-book-page]').dataset.bookPage;
        const book = JSON.parse($('[data-books]').textContent)[slug];
        if (book) adEvent('view', [{ slug, name: book.name, price: book.price, qty: 1 }]);
        return;
    }
    bar();
    buyBar();
    deal();
    slides();
    copyCode();
    checkout(lenis);
    reviews(lenis);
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
    root.addEventListener('pointerenter', (event) => event.pointerType === 'mouse' && stop());
    root.addEventListener('pointerleave', (event) => event.pointerType === 'mouse' && start());

    // Phones: swipe the banner left or right to change it.
    const art = $('[data-hero-art]', root);
    let from = null;
    art.addEventListener('touchstart', (event) => (from = { x: event.touches[0].clientX, y: event.touches[0].clientY }), { passive: true });
    art.addEventListener('touchend', (event) => {
        if (!from) return;
        const dx = event.changedTouches[0].clientX - from.x;
        const dy = event.changedTouches[0].clientY - from.y;
        from = null;
        if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(dy)) return;
        show(current + (dx < 0 ? 1 : -1));
        start();
    });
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

/**
 * Book page photos: a strip that swipes on phones, with arrows, a counter,
 * a caption (the set names each book) and thumbnails that follow along.
 */
function gallery() {
    const root = $('[data-gallery]');
    if (!root) return;
    const track = $('[data-gallery-track]', root);
    const slides = $$('[data-gallery-slide]', root);
    const thumbs = $$('[data-gallery-thumb]', root);
    const count = $('[data-gallery-count]', root);
    const caption = $('[data-gallery-caption]', root);
    const steps = $$('[data-gallery-step]', root);
    let current = 0;

    const go = (i) => track.scrollTo({ left: slides[i].offsetLeft, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    const show = (i) => {
        current = i;
        if (count) count.textContent = `${i + 1} / ${slides.length}`;
        if (caption) caption.textContent = thumbs[i]?.dataset.caption || '';
        thumbs.forEach((t, n) => {
            t.classList.toggle('border-ink', n === i);
            t.classList.toggle('border-transparent', n !== i);
            t.toggleAttribute('aria-current', n === i);
        });
        thumbs[i]?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        steps.forEach((b) => (b.disabled = Number(b.dataset.galleryStep) < 0 ? i === 0 : i === slides.length - 1));
    };

    // Whichever photo fills most of the strip is the current one.
    const seen = new IntersectionObserver(
        (entries) => entries.forEach((e) => e.isIntersecting && show(slides.indexOf(e.target))),
        { root: track, threshold: 0.6 },
    );
    slides.forEach((s) => seen.observe(s));
    thumbs.forEach((t) => t.addEventListener('click', () => go(Number(t.dataset.galleryThumb))));
    steps.forEach((b) => b.addEventListener('click', () => go(Math.min(Math.max(0, current + Number(b.dataset.galleryStep)), slides.length - 1))));
    track.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight') go(Math.min(current + 1, slides.length - 1));
        if (event.key === 'ArrowLeft') go(Math.max(current - 1, 0));
    });
    show(0);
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

/** Price and Buy now along the bottom on phones, away while the page's own Buy button or the book list is on screen. */
function buyBar() {
    const el = $('[data-buy-bar]');
    if (!el) return;
    const { buy: slug } = $('[data-buy]', el).dataset;
    const seen = new Set();
    const watch = new IntersectionObserver((entries) => {
        entries.forEach((entry) => (entry.isIntersecting ? seen.add(entry.target) : seen.delete(entry.target)));
        el.toggleAttribute('data-away', seen.size > 0);
    }, { rootMargin: '-110px 0px 0px 0px' }); // the fixed header covers the top
    [...$$(`[data-buy="${slug}"]`).filter((b) => !el.contains(b)), $('#books')].filter(Boolean).forEach((target) => watch.observe(target));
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
const MAX_QTY = 50;

/** Posts JSON to the page's routes with the CSRF token; returns the answer. */
async function post(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content },
        body: JSON.stringify(body),
    });
    return response.json();
}

/** Fills a list from a <template>, one copy per line. */
function lines(list, template, rows, fill) {
    list.replaceChildren(
        ...rows.map((row) => {
            const node = template.content.firstElementChild.cloneNode(true);
            fill(node, row);
            return node;
        }),
    );
}

/**
 * The page's cart, kept on the server for this visit. The header button
 * shows how many books are in it; the drawer lists them, with quantities,
 * and its Checkout opens the same checkout as Buy now, with every line.
 */
function cart(lenis, openCheckout) {
    const drawer = $('[data-cart]');
    if (!drawer) return null;
    const list = $('[data-cart-lines]', drawer);
    const template = $('[data-cart-line]', drawer);
    let rows = JSON.parse($('[data-cart-json]').textContent);

    const render = () => {
        const count = rows.reduce((n, r) => n + r.qty, 0);
        $$('[data-cart-count]').forEach((el) => (el.textContent = count || ''));
        $('[data-cart-empty]', drawer).classList.toggle('hidden', !!rows.length);
        $('[data-cart-empty]', drawer).classList.toggle('flex', !rows.length);
        list.classList.toggle('hidden', !rows.length);
        $('[data-cart-foot]', drawer).classList.toggle('hidden', !rows.length);
        const total = rows.reduce((n, r) => n + r.price * r.qty, 0);
        const save = rows.reduce((n, r) => n + Math.max(0, r.mrp - r.price) * r.qty, 0);
        $('[data-cart-total]', drawer).textContent = rupees(total);
        $('[data-cart-save]', drawer).textContent = save ? 'You save ' + rupees(save) : '';
        lines(list, template, rows, (node, r) => {
            $('[data-l-image]', node).src = r.image;
            $('[data-l-image]', node).alt = r.name;
            $('[data-l-name]', node).textContent = r.name;
            $('[data-l-price]', node).textContent = rupees(r.price);
            $('[data-l-mrp]', node).textContent = r.mrp > r.price ? rupees(r.mrp) : '';
            $('[data-l-qty]', node).textContent = r.qty;
            $('[data-l-step="1"]', node).disabled = r.qty >= Math.min(r.stock, MAX_QTY);
            node.dataset.slug = r.slug;
        });
    };

    /** Changes one line on the server, then shows the cart it sends back. */
    const change = async (slug, qty, add = false) => {
        try {
            const data = await post('/cbse/cart', { slug, qty, add });
            if (data.ok) rows = data.lines;
        } catch {
            /* the cart stays as it was; the next change tries again */
        }
        render();
        return rows;
    };

    const open = () => {
        lenis?.stop();
        drawer.showModal();
        gsap.fromTo(drawer, { xPercent: 100 }, { xPercent: 0, duration: 0.5, ease: 'expo.out' });
    };
    const close = () => drawer.close();

    $$('[data-cart-open]').forEach((b) => b.addEventListener('click', open));
    $$('[data-cart-close]', drawer).forEach((b) => b.addEventListener('click', close));
    drawer.addEventListener('click', (event) => event.target === drawer && close());
    drawer.addEventListener('close', () => lenis?.start());

    list.addEventListener('click', (event) => {
        const line = event.target.closest('li');
        if (!line) return;
        const row = rows.find((r) => r.slug === line.dataset.slug);
        if (event.target.closest('[data-l-remove]')) change(row.slug, 0);
        const step = event.target.closest('[data-l-step]');
        if (step) change(row.slug, row.qty + Number(step.dataset.lStep));
    });

    // Add to cart: the button says so for a moment, then the cart opens.
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-add]');
        if (!button) return;
        button.disabled = true;
        await change(button.dataset.add, 1, true);
        button.disabled = false;
        const added = rows.find((r) => r.slug === button.dataset.add);
        if (added) adEvent('cart', [{ slug: added.slug, name: added.name, price: added.price, qty: 1 }]);
        button.toggleAttribute('data-added', true);
        const label = $('[data-add-label]', button);
        const was = label?.textContent;
        if (label) label.textContent = 'Added';
        setTimeout(() => {
            button.removeAttribute('data-added');
            if (label) label.textContent = was;
        }, 1600);
        gsap.fromTo('[data-cart-count]', { scale: 1.6 }, { scale: 1, duration: 0.5, ease: 'back.out(3)' });
        open();
    });

    $('[data-cart-checkout]', drawer).addEventListener('click', () => {
        close();
        openCheckout(Object.fromEntries(rows.map((r) => [r.slug, r.qty])), true);
    });

    render();
    return { change };
}

/**
 * The checkout: a popup on wider screens, its own page on phones (a tall
 * popup cannot scroll well there). It takes a list of books, slug =>
 * quantity: one book or the set from Buy now, or everything in the cart.
 * Prices come from the server (books, coupon, delivery to the PIN code), and
 * placing the order posts to the store's own checkout, which opens Razorpay next.
 */
function checkout(lenis) {
    const books = JSON.parse($('[data-books]').textContent);
    const dialog = $('[data-checkout]');
    const asPage = dialog.hasAttribute('data-checkout-page');
    const form = $('[data-checkout-form]');
    const list = $('[data-co-lines]', dialog);
    const template = $('[data-co-line]', dialog);
    const input = $('[data-coupon-input]', dialog);
    const applyButton = $('[data-coupon-apply]', dialog);
    const message = $('[data-coupon-msg]', dialog);
    const suggest = $('[data-coupon-suggest]', dialog);
    const stateField = $('[data-co-state]', dialog);
    const pinField = $('[data-co-pin]', dialog);
    const pay = $('[data-co-pay]', dialog);
    let items = {}; // slug => quantity
    let fromCart = false; // changes here also change the cart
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
        const slugs = Object.keys(items);
        const estimate = slugs.reduce((n, s) => n + books[s].price * items[s], 0);
        const subtotal = quote?.subtotal ?? estimate;
        const discount = quote?.discount ?? 0;
        const total = quote?.total ?? subtotal;
        lines(list, template, slugs, (node, slug) => {
            const book = books[slug];
            $('[data-l-image]', node).src = book.image;
            $('[data-l-image]', node).alt = book.name;
            $('[data-l-meta]', node).textContent = book.meta;
            $('[data-l-name]', node).textContent = book.name;
            $('[data-l-qty]', node).textContent = items[slug];
            $('[data-l-total]', node).textContent = rupees(book.price * items[slug]);
            $('[data-l-step="-1"]', node).disabled = items[slug] <= 1;
            $('[data-l-step="1"]', node).disabled = items[slug] >= Math.min(book.stock, MAX_QTY);
            $('[data-l-remove]', node).classList.toggle('hidden', slugs.length < 2);
            node.dataset.slug = slug;
        });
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
            const data = await post('/cbse/quote', { items, code, state: stateField.value, pincode: pinField.value.trim() });
            if (mine !== request) return;
            if (!data.ok) {
                quote = null;
                say(data.message || 'Something went wrong. Please try again.', false);
                return;
            }
            quote = data;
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

    const open = (wanted, cartLines = false, startCode = '') => {
        items = Object.fromEntries(
            Object.entries(wanted || {})
                .filter(([slug]) => books[slug])
                .map(([slug, qty]) => [slug, Math.min(Math.max(1, Number(qty) || 1), books[slug].stock, MAX_QTY)]),
        );
        if (!Object.keys(items).length) return;
        fromCart = cartLines;
        code = (startCode || '').toUpperCase();
        quote = null;
        input.value = code;
        say('', true);
        pay.disabled = false;
        render();
        refresh();
        adEventOnce('checkout', Object.entries(items).map(([slug, qty]) => ({ slug, name: books[slug].name, price: books[slug].price, qty })));
        if (asPage) return;
        lenis?.stop();
        if (!dialog.open) dialog.showModal();
        gsap.fromTo(dialog, { y: 40, autoAlpha: 0, scale: 0.97 }, { y: 0, autoAlpha: 1, scale: 1, duration: 0.5, ease: 'expo.out' });
    };

    /** Phones go to the checkout page; wider screens get the popup. */
    const start = (wanted, cartLines = false) => {
        if (!asPage && matchMedia(PHONE).matches && dialog.dataset.pageUrl) {
            const slug = cartLines ? 'cart' : Object.keys(wanted)[0];
            location.href = dialog.dataset.pageUrl.replace('__slug__', encodeURIComponent(slug));
            return;
        }
        open(wanted, cartLines);
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-buy]');
        if (button) start({ [button.dataset.buy]: 1 });
    });

    const theCart = asPage ? null : cart(lenis, start);

    list.addEventListener('click', (event) => {
        const line = event.target.closest('li');
        if (!line) return;
        const slug = line.dataset.slug;
        let next = items[slug];
        const step = event.target.closest('[data-l-step]');
        if (step) next = Math.min(Math.max(1, next + Number(step.dataset.lStep)), Math.min(books[slug].stock, MAX_QTY));
        if (event.target.closest('[data-l-remove]')) next = 0;
        if (next === items[slug]) return;
        if (next) items[slug] = next;
        else delete items[slug];
        quote = null;
        render();
        refreshSoon();
        if (fromCart) theCart ? theCart.change(slug, next) : post('/cbse/cart', { slug, qty: next }).catch(() => {});
    });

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
        $('[data-co-items]', form).replaceChildren(
            ...Object.entries(items).map(([slug, qty]) => Object.assign(document.createElement('input'), { type: 'hidden', name: `items[${slug}]`, value: qty })),
        );
        $('[data-co-coupon-input]', form).value = quote?.coupon || '';
        // With delivery known, the store checks the total still matches before charging.
        $('[data-co-seen]', form).value = quote && quote.shipping !== null ? quote.total : '';
        pay.disabled = true;
    });

    // The checkout page starts with its books; on the landing page, back from
    // the server with a problem: open the same books again, details kept.
    if (dialog.dataset.reopen) {
        try {
            open(JSON.parse(dialog.dataset.reopen), !!dialog.dataset.fromCart, dialog.dataset.oldCoupon);
        } catch {
            /* nothing to reopen */
        }
    }
}

/**
 * Write a review: the popup, its live checks, the word count, and "Show
 * more reviews". The server checks the same things again.
 */
function reviews(lenis) {
    $('[data-more-reviews]')?.addEventListener('click', (event) => {
        $$('[data-more-review]').forEach((el) => (el.hidden = false));
        event.currentTarget.remove();
    });

    const dialog = $('[data-review]');
    if (!dialog) return;
    const form = $('[data-review-form]', dialog);
    const text = form.elements.review_text;
    const counter = $('[data-review-count]', dialog);
    const count = () => (counter.textContent = `${text.value.length} / 1000`);

    const open = () => {
        lenis?.stop();
        dialog.showModal();
        gsap.fromTo(dialog, { y: 40, autoAlpha: 0, scale: 0.97 }, { y: 0, autoAlpha: 1, scale: 1, duration: 0.5, ease: 'expo.out' });
    };
    $$('[data-review-open]').forEach((b) => b.addEventListener('click', open));
    $('[data-review-close]', dialog).addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => event.target === dialog && dialog.close());
    dialog.addEventListener('close', () => lenis?.start());

    const rules = {
        review_rating: () => (form.elements.review_rating.value ? '' : 'Please pick a star rating.'),
        review_book: () => (form.elements.review_book.value ? '' : 'Please choose the book you used.'),
        review_name: () => RULES.name(form.elements.review_name.value.trim()) || '',
        review_text: () => {
            const v = text.value.trim();
            return !v ? 'Please write a few words about the book.'
                : v.length < 15 ? 'Please write a little more (at least 15 characters).'
                : !/\p{L}{2}/u.test(v) ? 'Please write your review in words.'
                : '';
        },
    };
    const check = (name) => {
        const message = rules[name]();
        const box = $(`[data-field="${name}"]`, form);
        $('[data-error]', box).textContent = message;
        const field = name === 'review_rating' ? null : form.elements[name];
        field?.toggleAttribute('aria-invalid', !!message);
        return !message;
    };
    Object.keys(rules).forEach((name) => {
        const field = form.elements[name];
        const each = field instanceof RadioNodeList ? [...field] : [field];
        each.forEach((el) => {
            el.addEventListener(el.type === 'radio' || el.tagName === 'SELECT' ? 'change' : 'blur', () => check(name));
            el.addEventListener('input', () => el.hasAttribute('aria-invalid') && check(name));
        });
    });
    text.addEventListener('input', count);
    count();

    form.addEventListener('submit', (event) => {
        const bad = Object.keys(rules).filter((name) => !check(name));
        if (bad.length) {
            event.preventDefault();
            const first = form.elements[bad[0]];
            (first instanceof RadioNodeList ? first[0] : first).focus();
            return;
        }
        $('button[type="submit"]', form).disabled = true;
    });

    // Back from the server with a problem: open the form again, as typed.
    if (dialog.hasAttribute('data-open-now')) open();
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
