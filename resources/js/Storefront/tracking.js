// Purchase customer details use dedicated matching fields, separate from ecommerce data.
import axios from 'axios';
let config = {};
let lastPage = null;
const purchases = new Set();
const enabled = value => value === true || value === 1 || value === '1';
const safe = fn => { try { return fn(); } catch { return false; } };
const active = () => !window.location.pathname.startsWith('/admin');
function script(id, src) {
    if (document.getElementById(id)) return;
    const element = document.createElement('script');
    element.id = id; element.async = true; element.src = src; document.head.appendChild(element);
}
export function configureTracking(settings = {}, customer = {}) {
    return safe(() => {
        config = {
            pixel: enabled(settings.meta_pixel_enabled) && /^\d{5,25}$/.test(String(settings.meta_pixel_id || '')) ? String(settings.meta_pixel_id) : null,
            gtm: enabled(settings.gtm_enabled) && /^GTM-[A-Z0-9]{4,20}$/.test(settings.gtm_container_id || '') ? settings.gtm_container_id : null,
            capi: enabled(settings.meta_capi_enabled),
        };
        if (!active()) { config = {}; return config; }
        if (config.pixel) {
            if (!window.fbq) {
                const fbq = function (...args) { fbq.callMethod ? fbq.callMethod(...args) : fbq.queue.push(args); };
                fbq.push = fbq; fbq.loaded = true; fbq.version = '2.0'; fbq.queue = [];
                window.fbq = fbq; window._fbq = fbq;
            }
            // Inertia changes history without a document reload. The app owns PageView;
            // disable the SDK's automatic history PageView before initializing/loading it.
            window.fbq.disablePushState = true;
            window.__storePixels ||= new Set();
            if (!window.__storePixels.has(config.pixel)) {
                window.fbq('set', 'autoConfig', false, config.pixel);
                window.fbq('init', config.pixel, customer);
                window.__storePixels.add(config.pixel);
            }
            script('store-meta-pixel', 'https://connect.facebook.net/en_US/fbevents.js');
        }
        if (config.gtm) {
            window.dataLayer ||= [];
            if (!document.getElementById('store-gtm-' + config.gtm)) {
                window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
                script('store-gtm-' + config.gtm, 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(config.gtm));
            }
        }
        return config;
    });
}
export function trackingItem(product, quantity = 1) {
    return {
        item_id: String(product.product_id ?? product.id),
        item_name: String(product.product_name ?? product.name ?? ''),
        ...(typeof product.category === 'string' ? { item_category: product.category } : {}),
        ...(typeof product.brand === 'string' ? { item_brand: product.brand } : {}),
        ...(product.variant_name || product.variant_label ? { item_variant: product.variant_name || product.variant_label } : {}),
        price: Math.max(0, Number(product.unit_price ?? product.price ?? 0)), quantity: Number(quantity),
    };
}
const validItems = items => items.length && items.every(item => item.item_id !== 'undefined' && Number.isFinite(item.price) && Number.isInteger(item.quantity) && item.quantity > 0);
const valueOf = items => items.reduce((total,item) => total + item.price * item.quantity,0);
// Current page details travel with every event, so GTM / Tag Assistant shows
// which page each event happened on (the store changes pages without reloading).
let currentPage = {};
function pageContext() {
    const path = window.location.pathname;
    return {
        page_location: window.location.origin + path + window.location.search,
        page_path: path,
        page_title: currentPage.title || document.title || currentPage.page_type || '',
        page_type: currentPage.page_type || '',
    };
}
function push(event, ecommerce, userData = null) {
    if (!config.gtm || !active()) return;
    window.dataLayer.push({ ecommerce: null, user_data: null });
    window.dataLayer.push({ event, ...pageContext(), ecommerce, user_data: userData });
}
// Server-side tracking: the same event (same event_id) also goes to Meta from our server.
// Meta matches the browser and server copies by event_id and counts the event once.
const newEventId = event => `${event}-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
function readCookie(name) {
    const match = document.cookie.split('; ').find(row => row.startsWith(name + '='));
    return match ? decodeURIComponent(match.split('=').slice(1).join('=')) : null;
}
function server(event, eventId, customData = {}) {
    if (!config.pixel || !config.capi || !active() || event === 'Purchase') return;
    axios.post('/tracking/meta', {
        event_name: event, event_id: eventId, source_url: window.location.href,
        fbp: readCookie('_fbp'), fbc: readCookie('_fbc'), custom_data: customData,
    }, { adapter: 'fetch', fetchOptions: { keepalive: true } }).catch(() => {});
}
function metaEvent(event, data = {}, eventId = newEventId(event), custom = false) {
    if (!config.pixel || !active()) return;
    window.fbq(custom ? 'trackSingleCustom' : 'trackSingle', config.pixel, event, data, { eventID: eventId });
    server(event, eventId, data);
}
function pixel(event, items, value, extras = {}, eventId) {
    metaEvent(event, {
        currency: 'BDT', value: Number(value), content_type: 'product',
        content_ids: items.map(item => item.item_id),
        contents: items.map(item => ({ id: item.item_id, quantity: item.quantity, item_price: item.price })),
        num_items: items.reduce((sum,item) => sum + item.quantity,0), ...extras,
    }, eventId || newEventId(event));
}
export function trackCartChange(event, product, quantity) {
    return safe(() => {
        if (!['add_to_cart', 'remove_from_cart'].includes(event)) return;
        const items = [trackingItem(product, quantity)]; if (!validItems(items)) return;
        push(event, { currency:'BDT', value:valueOf(items), items });
        if (event === 'add_to_cart') pixel('AddToCart', items, valueOf(items));
    });
}
export function trackPaymentInfo(cart, paymentType) {
    return safe(() => {
        const items = cart.map(item => trackingItem(item,item.qty)); if (!validItems(items)) return;
        push('add_payment_info', {currency:'BDT',value:valueOf(items),payment_type:paymentType,items});
        pixel('AddPaymentInfo',items,valueOf(items));
    });
}
function alreadyPurchased(key) {
    if (purchases.has(key)) return true;
    try { return window.localStorage.getItem(key) === '1'; } catch { return false; }
}
function remember(key) {
    purchases.add(key); try { window.localStorage.setItem(key,'1'); } catch { /* In-memory deduplication remains available. */ }
}
function purchaseCustomer(order) {
    const clean = value => String(value ?? '').trim();
    const name = clean(order.customer_name).split(/\s+/);
    let phone = clean(order.phone).replace(/\D/g, '').replace(/^00/, '');
    if (/^01\d{9}$/.test(phone)) phone = '88' + phone;
    const address = {
        first_name: name.shift() || '', last_name: name.join(' '),
        street: clean(order.address), country: 'BD',
    };
    const email = clean(order.email).toLowerCase();
    const present = object => Object.fromEntries(Object.entries(object).filter(([, value]) => value !== ''));
    return {
        google: { ...present({ email, phone_number: phone ? '+' + phone : '' }), address: present(address) },
        meta: present({ em: email, ph: phone, fn: address.first_name.toLowerCase(), ln: address.last_name.toLowerCase(),
            zp: clean(order.address).match(/\b\d{4}\b/)?.[0] || '', country: 'bd' }),
    };
}
export function trackPurchase(order, fresh) {
    return safe(() => {
        if (!active() || !fresh || !order || order.status === 'cancelled' || (order.payment_method !== 'cash_on_delivery' && order.payment_status !== 'paid')) return;
        const items = (order.items || []).map(item => trackingItem(item,item.quantity));
        if (!validItems(items) || !Number.isFinite(Number(order.total)) || !Number.isInteger(Number(order.id))) return;
        const transaction = String(10000 + Number(order.id));
        for (const target of ['gtm','pixel']) {
            if (!config[target]) continue;
            const key = `store-purchase-v1:${target}:${config[target]}:${transaction}`;
            if (alreadyPurchased(key)) continue;
            if (target === 'gtm') push('purchase', {transaction_id:transaction,currency:'BDT',value:Number(order.subtotal)-Number(order.discount_amount||0),shipping:Number(order.delivery_fee),items}, purchaseCustomer(order).google);
            else pixel('Purchase', items, Number(order.total), {order_id:transaction}, 'purchase-' + transaction);
            remember(key);
        }
    });
}
export function trackPage(page) {
    return safe(() => {
        if (page.url.startsWith('/admin') || page.props?.admin) { config = {}; return; }
        const isPurchase = page.component.split('/').pop() === 'OrderSuccess' && page.props?.clearCart && page.props?.order;
        const order = isPurchase ? page.props.order : null;
        const eligible = order && order.status !== 'cancelled' && (order.payment_method === 'cash_on_delivery' || order.payment_status === 'paid');
        const matching = eligible ? (page.props.purchaseMatching || purchaseCustomer(order).meta) : {};
        // The success page is a full document load: supply matching before the first Pixel init.
        const metaCustomer = Object.fromEntries(Object.entries(matching).filter(([, value]) => value != null).map(([key, value]) => [key, Array.isArray(value) ? value[0] : value]));
        configureTracking(page.props?.storeSettings, metaCustomer);
        if (!config.pixel && !config.gtm) return;
        const pageType = page.component.split('/').pop();
        const key = `${page.component}:${page.url}:${config.pixel}:${config.gtm}`;
        if (lastPage === key) return;
        lastPage = key;
        currentPage = { page_type: pageType, title: page.props?.productSeo?.title };
        // page_view fires on every storefront page (each navigation counts as a new page).
        if (config.gtm) window.dataLayer.push({ event: 'page_view', ...pageContext() });
        if (config.pixel) metaEvent('PageView');
        const props = page.props || {};
        if (pageType === 'ProductDetails') {
            const items = [trackingItem(props.product)]; if (!validItems(items)) return;
            push('view_item',{currency:'BDT',value:valueOf(items),items});
            pixel('ViewContent',items,valueOf(items),{content_name:props.product.name});
        } else if (['Home','Category','NewArrivals'].includes(pageType)) {
            const products = Array.isArray(props.products) ? props.products : props.products?.data || [];
            const name = props.category?.name || (pageType === 'Home' ? 'Home products' : 'New arrivals');
            const items = products.slice(0,200).map((item,index) => ({...trackingItem(item),index}));
            if (validItems(items)) push('view_item_list',{item_list_name:name,items});
            if (pageType === 'Category' && config.pixel) metaEvent('ViewCategory', {content_name:name,content_category:name}, undefined, true);
        } else if (pageType === 'Checkout') {
            let cart = []; try { cart = JSON.parse(window.sessionStorage.getItem('storefront-cart') || '[]'); } catch { return; }
            if (!Array.isArray(cart)) return;
            const items = cart.map(item=>trackingItem(item,item.qty)); if (!validItems(items)) return;
            push('begin_checkout',{currency:'BDT',value:valueOf(items),items}); pixel('InitiateCheckout',items,valueOf(items));
        } else if (pageType === 'OrderSuccess') trackPurchase(props.order,props.clearCart);
    });
}
