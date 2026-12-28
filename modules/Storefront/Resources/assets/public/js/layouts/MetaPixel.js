// Report every successful "add to cart" (product page, cards, quick view, buy now) to the Meta Pixel.
// `fbq` only exists when a pixel ID is set and the visitor has not declined cookies.
function requestData({ url, data }) {
    const params = new URL(url, window.location.origin).searchParams;
    const body = typeof data === "string" && data ? JSON.parse(data) : data || {};

    return (key) => body[key] ?? params.get(key);
}

function trackAddToCart(response) {
    const { method, url } = response.config;

    if (!window.fbq || method !== "post" || !/\/cart\/items(\?|$)/.test(url)) return;

    const get = requestData(response.config);
    const variantId = get("variant_id");
    const item = Object.values(response.data.items || {}).find(
        ({ product, variant }) =>
            product.id == get("product_id") && (!variantId || variant?.id == variantId)
    );

    if (!item) return;

    const quantity = Number(get("qty")) || 1;
    const price = Number(item.unitPrice.inCurrentCurrency.amount);
    const id = String(item.product.id);

    window.fbq("track", "AddToCart", {
        content_type: "product",
        content_ids: [id],
        content_name: item.product.name,
        contents: [{ id, quantity, item_price: price }],
        value: Math.round(price * quantity * 100) / 100,
        currency: FleetCart.currency,
    });
}

axios.interceptors.response.use((response) => {
    try {
        trackAddToCart(response);
    } catch (e) {
        // Tracking must never break the cart.
    }

    return response;
});
