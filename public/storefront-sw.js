const storefront = new URL(self.registration.scope);
const storefrontPage = /^(?:$|(?:categories|product|policies)(?:\/[^/]+)?\/?$|(?:new-arrivals|best-products|top-rated|customer-reviews|contact|how-to-buy)\/?$)/;

self.addEventListener("fetch", (event) => {
    const { request } = event;
    if (request.method !== "GET" || request.mode !== "navigate") return;

    const url = new URL(request.url);
    if (url.origin !== storefront.origin || !url.pathname.startsWith(storefront.pathname)) return;
    if (!storefrontPage.test(url.pathname.slice(storefront.pathname.length))) return;

    // Always load current storefront data. Only show this page if the network request fails.
    event.respondWith(fetch(request).catch(() => new Response(
        `<!doctype html>
        <html lang="en">
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Store is offline</title>
        <body style="font: 1rem system-ui; max-width: 32rem; margin: 12vh auto; padding: 1rem; color: #102447">
          <h1>You’re offline</h1>
          <p>Reconnect to the internet to browse the store.</p>
          <form><button type="submit">Try again</button></form>
        </body>
        </html>`,
        { status: 503, headers: { "Content-Type": "text/html; charset=utf-8" } },
    )));
});
