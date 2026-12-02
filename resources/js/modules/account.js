import { toast } from './toast';

/**
 * Customer account bits: header account menu, show/hide password,
 * checkout saved-address picker, wishlist heart, and server flash toasts.
 */
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

function initAccountMenu() {
    const menu = document.querySelector('[data-account-menu]');
    if (!menu) return;
    const toggle = menu.querySelector('[data-account-toggle]');
    const pop = menu.querySelector('[data-account-pop]');

    const set = (open) => {
        pop.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    };

    toggle.addEventListener('click', (e) => {
        e.stopPropagation();
        set(pop.hidden);
    });
    document.addEventListener('click', (e) => {
        if (!pop.hidden && !menu.contains(e.target)) set(false);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !pop.hidden) {
            set(false);
            toggle.focus();
        }
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        const input = btn.parentElement.querySelector('input');
        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });
}

function initAddressPicker() {
    const picker = document.querySelector('[data-address-picker]');
    const fields = document.querySelector('[data-new-address]');
    if (!picker || !fields) return;

    picker.addEventListener('change', (e) => {
        if (e.target.name !== 'address_id') return;
        fields.hidden = e.target.value !== 'new';
        if (!fields.hidden) fields.querySelector('input')?.focus();
    });
}

function initWishlist() {
    document.querySelectorAll('[data-wishlist]').forEach((btn) => {
        const form = btn.closest('form');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            btn.disabled = true;
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!res.ok) throw new Error(res.status);
                const { saved } = await res.json();
                btn.classList.toggle('is-saved', saved);
                btn.setAttribute('aria-pressed', String(saved));
                toast(saved ? 'Saved to your wishlist' : 'Removed from your wishlist');
            } catch {
                form.submit();
            } finally {
                btn.disabled = false;
            }
        });
    });
}

export function initAccount() {
    initAccountMenu();
    initPasswordToggles();
    initAddressPicker();
    initWishlist();
    if (window.__flash) setTimeout(() => toast(window.__flash), 400);
}
