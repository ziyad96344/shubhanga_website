/**
 * Shopping steps for Meta and Google, so ads can find people likely to buy.
 * The tags load only when their ids are set in Admin > Settings, and never for
 * staff; without them these calls do nothing. No name or contact detail is sent.
 * The order itself is reported by partials/track-purchase.
 */
const NAMES = {
    view: ['ViewContent', 'view_item'],
    cart: ['AddToCart', 'add_to_cart'],
    checkout: ['InitiateCheckout', 'begin_checkout'],
};

/** @param {'view'|'cart'|'checkout'} step  @param {{slug: string, name: string, price: number, qty: number}[]} items */
export function adEvent(step, items) {
    if (!items.length) return;
    const [meta, google] = NAMES[step];
    const value = items.reduce((n, i) => n + i.price * i.qty, 0);
    window.fbq?.('track', meta, {
        value,
        currency: 'INR',
        content_type: 'product',
        content_ids: items.map((i) => i.slug),
        contents: items.map((i) => ({ id: i.slug, quantity: i.qty })),
        num_items: items.reduce((n, i) => n + i.qty, 0),
    });
    window.gtag?.('event', google, {
        value,
        currency: 'INR',
        items: items.map((i) => ({ item_id: i.slug, item_name: i.name, price: i.price, quantity: i.qty })),
    });
}

/** The same step for the same books counts once a visit, so a form sent back with a mistake is not a second checkout. */
export function adEventOnce(step, items) {
    const key = `sp-ad-${step}`;
    const now = JSON.stringify(items.map((i) => [i.slug, i.qty]));
    try {
        if (sessionStorage.getItem(key) === now) return;
        sessionStorage.setItem(key, now);
    } catch {
        // Private mode: the step may be counted again.
    }
    adEvent(step, items);
}
