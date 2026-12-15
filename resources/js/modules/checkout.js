/**
 * Checkout: keep the summary's shipping and total in step with the chosen
 * payment method (cash on delivery carries a delivery charge). The server
 * recalculates everything on submit; this is display only.
 */
export function initCheckout() {
    const form = document.querySelector('[data-checkout]');
    if (!form) return;

    const summary = form.querySelector('[data-summary]');
    const shippingEl = summary.querySelector('[data-summary-shipping]');
    const totalEl = summary.querySelector('[data-summary-total]');
    const subtotal = Number(summary.dataset.subtotal);
    let quotes = JSON.parse(form.dataset.quotes);
    const rupees = (n) => '₹' + n.toLocaleString('en-IN');

    const update = () => {
        const method = form.querySelector('[name="payment_method"]:checked')?.value || 'cod';
        const shipping = quotes[method]?.fee ?? 0;
        shippingEl.textContent = shipping ? rupees(shipping) : 'Free';
        totalEl.textContent = rupees(subtotal + shipping);
        form.elements.seen_total.value = subtotal + shipping;
        form.querySelectorAll('[data-quote]').forEach((el) => {
            el.textContent = quotes[el.dataset.quote]?.text ?? '';
        });
    };

    // The delivery charge can depend on the state and PIN code.
    let asked = 0;
    const ask = async () => {
        const turn = ++asked;
        const query = new URLSearchParams({
            state: form.elements.state?.value ?? '',
            pincode: form.elements.pincode?.value ?? '',
            address_id: form.querySelector('[name="address_id"]:checked')?.value.replace('new', '') ?? '',
        });
        try {
            const response = await fetch(`${form.dataset.quoteUrl}?${query}`, { headers: { Accept: 'application/json' } });
            if (!response.ok || turn !== asked) return;
            quotes = await response.json();
            update();
        } catch {
            // The server checks the charge again when the order is placed.
        }
    };

    form.addEventListener('change', (e) => {
        if (e.target.name === 'payment_method') update();
        if (['state', 'pincode', 'address_id'].includes(e.target.name)) ask();
    });

    // Stop double orders from a double click.
    form.addEventListener('submit', () => {
        const btn = form.querySelector('.checkout-submit');
        btn.disabled = true;
        btn.firstChild.textContent = 'Placing order… ';
    });

    update();
}
