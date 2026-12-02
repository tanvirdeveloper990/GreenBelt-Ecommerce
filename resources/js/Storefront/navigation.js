const storefrontPage = /^\/(?:$|(?:categories|product|policies|my-orders)(?:\/[^/]+)?\/?$|order-success\/\d+\/?$|(?:products|brands|checkout|contact|how-to-buy|track-order|new-arrivals|best-products|top-rated|customer-reviews|login|register|regiser|my-account|change-password|dashboard|vendor\/(?:login|register))\/?$)/;

export function isStorefrontVisit(url) {
    return url.origin === window.location.origin && storefrontPage.test(url.pathname);
}
