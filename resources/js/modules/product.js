/** Book page: photo thumbnails and the PIN code check. */
export function initProduct() {
    const gallery = document.querySelector('[data-gallery]');
    const view = document.querySelector('[data-gallery-view]');
    gallery?.addEventListener('click', (e) => {
        const button = e.target.closest('[data-photo]');
        if (!button) return;
        // The cover itself sits underneath, so choosing it only hides the photo.
        view.hidden = !button.dataset.photo;
        if (button.dataset.photo) view.src = button.dataset.photo;
        gallery.querySelectorAll('[data-photo]').forEach((other) => {
            const on = other === button;
            other.setAttribute('aria-pressed', on);
            other.classList.toggle('border-brand', on);
            other.classList.toggle('border-ink/15', !on);
        });
    });

    const form = document.querySelector('[data-delivery-check]');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const result = form.querySelector('[data-delivery-result]');
        const query = new URLSearchParams({ pincode: form.elements.pincode.value.trim(), slug: form.dataset.slug });
        let answer = { ok: false, message: 'Could not check right now. Please try again.' };
        try {
            const response = await fetch(`${form.dataset.url}?${query}`, { headers: { Accept: 'application/json' } });
            if (response.ok) answer = await response.json();
        } catch {
            // Keep the message above.
        }
        result.hidden = false;
        result.textContent = answer.message;
        result.classList.toggle('text-brand', !answer.ok);
    });
}
