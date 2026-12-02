// Live-page actions: they reuse the storefront cart (sessionStorage) and tracking,
// so Add to cart / Buy now behave exactly like the rest of the shop.
import { readCart, saveCart } from "../../Storefront/storefrontContext";
import { trackCartChange } from "../../Storefront/tracking";
import { notify } from "../../Storefront/notify";
import { stockOf, unitPrice } from "./context";

export function validateChoice(product, variant, qty) {
    if (!product) return "This product is not available.";
    if (product.variants?.length && !variant) return "অনুগ্রহ করে একটি অপশন বাছাই করুন।";
    const stock = stockOf(product, variant);
    if (stock < 1) return "দুঃখিত, এই পণ্যটি স্টকে নেই।";
    if (qty > stock) return `মাত্র ${stock}টি স্টকে আছে।`;
    return null;
}

export function addToCart(product, variant, qty = 1, { checkout = false, silent = false } = {}) {
    const error = validateChoice(product, variant, qty);
    if (error) {
        notify(error, "warning");
        return false;
    }
    const cart = readCart();
    const key = product.id + "-" + (variant?.id || "default");
    const price = unitPrice(product, variant);
    const stock = stockOf(product, variant);
    const existing = cart.find((item) => item.key === key);
    if (existing) {
        existing.qty = Math.min(stock, checkout ? Math.max(existing.qty, qty) : existing.qty + qty);
    } else {
        cart.push({
            id: product.id, key, name: product.name, image: variant?.image || product.image, category: product.category,
            variant_id: variant?.id || null, variant_label: variant?.label || "", stock, price, oldPrice: product.oldPrice || 0, qty,
            variants: product.variants || [],
        });
    }
    saveCart(cart);
    trackCartChange("add_to_cart", { ...product, price, variant_label: variant?.label }, qty);
    if (checkout) {
        window.location.assign("/checkout");
    } else if (!silent) {
        notify("কার্টে যোগ হয়েছে ✓", "success");
    }
    return true;
}

export const cartCount = () => readCart().reduce((total, item) => total + item.qty, 0);

/** Add every product of a bundle (first in-stock option) and open checkout. */
export function addBundleToCart(products) {
    for (const product of products) {
        const variant = product.variants?.length ? product.variants.find((v) => v.stock > 0) || null : null;
        const error = validateChoice(product, variant, 1);
        if (error) {
            notify(`${product.name}: ${error}`, "warning");
            return false;
        }
    }
    products.forEach((product) => {
        const variant = product.variants?.length ? product.variants.find((v) => v.stock > 0) : null;
        addToCart(product, variant, 1, { silent: true });
    });
    window.location.assign("/checkout");
    return true;
}
