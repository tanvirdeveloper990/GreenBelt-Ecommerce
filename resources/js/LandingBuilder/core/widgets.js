// Widget registry: defaults + content controls for every element type, and the library
// entries shown in the editor's left panel (some entries insert ready-made blocks).
import { clone, uid } from "./schema";

const C = (key) => `var(--lp-color-${key})`;

/** Build a node quickly (used by presets and templates). */
export function make(type, props = {}, desktop = {}, children, extra = {}) {
    const base = definitions[type];
    const node = {
        id: uid(),
        type,
        props: { ...clone(base?.props || {}), ...props },
        style: { ...clone(base?.responsive || {}), desktop: { ...clone(base?.style || {}), ...desktop } },
        advanced: extra.advanced || {},
    };
    if (extra.name) node.name = extra.name;
    if (extra.style) Object.assign(node.style, extra.style);
    if (base?.container) node.children = children || [];
    return node;
}

// ---- Shared control sets -------------------------------------------------------------
const productControl = { key: "productId", label: "Product", type: "product", help: "Leave empty to use the page's product." };
const linkControls = [
    { key: "link", label: "Link", type: "url", placeholder: "https:// or #order" },
    { key: "newTab", label: "Open in new tab", type: "toggle" },
];
const buttonLook = [
    { key: "variant", label: "Style", type: "select", options: [["primary", "Filled"], ["outline", "Outline"], ["ghost", "Text only"], ["dark", "Dark"]] },
    { key: "size", label: "Size", type: "select", options: [["sm", "Small"], ["md", "Medium"], ["lg", "Large"], ["xl", "Extra large"]] },
    { key: "fullWidth", label: "Full width", type: "toggle" },
    { key: "icon", label: "Icon", type: "icon" },
    { key: "iconPosition", label: "Icon position", type: "select", options: [["before", "Before text"], ["after", "After text"]], when: (p) => p.icon },
];
const tags = (list) => list.map((tag) => [tag, tag.toUpperCase()]);

export const definitions = {
    // ---- Layout ----
    section: {
        label: "Section", icon: "RectangleHorizontal", container: true,
        props: { tag: "section", boxed: true, contentWidth: "" },
        style: { display: "flex", flexDirection: "column", gap: "20px", paddingTop: "60px", paddingBottom: "60px", paddingLeft: "20px", paddingRight: "20px" },
        controls: [
            { key: "boxed", label: "Boxed content (centered)", type: "toggle" },
            { key: "contentWidth", label: "Content width", type: "dimension", when: (p) => p.boxed, help: "Empty = global container width" },
            { key: "tag", label: "HTML tag", type: "select", options: tags(["section", "header", "footer", "div", "article", "aside", "main"]) },
        ],
    },
    container: {
        label: "Container", icon: "SquareDashed", container: true,
        props: { tag: "div", boxed: false, contentWidth: "" },
        style: { display: "flex", flexDirection: "column", gap: "16px", paddingTop: "10px", paddingRight: "10px", paddingBottom: "10px", paddingLeft: "10px" },
        controls: [
            { key: "boxed", label: "Boxed content (centered)", type: "toggle" },
            { key: "contentWidth", label: "Content width", type: "dimension", when: (p) => p.boxed },
            { key: "tag", label: "HTML tag", type: "select", options: tags(["div", "section", "article", "aside", "nav", "ul", "header", "footer"]) },
        ],
    },
    global: { label: "Global component", icon: "Component", props: { componentId: null }, controls: [] },

    // ---- Basic ----
    heading: {
        label: "Heading", icon: "Heading1", text: true,
        props: { text: "Add your heading text", tag: "h2", link: "" },
        style: {},
        controls: [
            { key: "text", label: "Title", type: "textarea" },
            { key: "tag", label: "HTML tag", type: "select", options: tags(["h1", "h2", "h3", "h4", "h5", "h6", "p", "div", "span"]) },
            { key: "link", label: "Link", type: "url" },
        ],
    },
    text: {
        label: "Text editor", icon: "Type", text: true,
        props: { html: "<p>Write something people will love to read. Click here to edit the text.</p>" },
        controls: [{ key: "html", label: "Text", type: "rich" }],
    },
    image: {
        label: "Image", icon: "Image",
        props: { src: "", alt: "", caption: "", link: "", newTab: false, lightbox: false },
        style: { width: "100%" },
        controls: [
            { key: "src", label: "Image", type: "image" },
            { key: "alt", label: "Alt text (SEO)", type: "text" },
            { key: "caption", label: "Caption", type: "text" },
            ...linkControls,
            { key: "lightbox", label: "Open larger on click", type: "toggle", when: (p) => !p.link },
        ],
    },
    video: {
        label: "Video", icon: "Video",
        props: { url: "", poster: "", autoplay: false, muted: false, loop: false, controls: true },
        style: { width: "100%", aspectRatio: "16 / 9" },
        controls: [
            { key: "url", label: "YouTube / Vimeo / video file URL", type: "video" },
            { key: "poster", label: "Cover image (video files)", type: "image" },
            { key: "autoplay", label: "Autoplay", type: "toggle" },
            { key: "muted", label: "Muted", type: "toggle" },
            { key: "loop", label: "Loop", type: "toggle" },
            { key: "controls", label: "Show controls", type: "toggle" },
        ],
    },
    button: {
        label: "Button", icon: "MousePointerClick",
        props: { text: "Order now", link: "#order", newTab: false, variant: "primary", size: "md", fullWidth: false, icon: "", iconPosition: "after" },
        style: {},
        controls: [{ key: "text", label: "Text", type: "text" }, ...linkControls, ...buttonLook],
    },
    icon: {
        label: "Icon", icon: "Smile",
        props: { icon: "star", view: "default", link: "" },
        style: { iconSize: "48px", iconColor: C("primary"), textAlign: "center" },
        controls: [
            { key: "icon", label: "Icon", type: "icon" },
            { key: "view", label: "View", type: "select", options: [["default", "Default"], ["stacked", "Stacked (filled circle)"], ["framed", "Framed (outline circle)"]] },
            { key: "link", label: "Link", type: "url" },
        ],
    },
    divider: {
        label: "Divider", icon: "SeparatorHorizontal",
        props: { lineStyle: "solid", weight: "1px", color: "#e5e7eb", length: "100%", align: "center", text: "" },
        style: { paddingTop: "10px", paddingBottom: "10px" },
        controls: [
            { key: "lineStyle", label: "Line style", type: "select", options: [["solid", "Solid"], ["dashed", "Dashed"], ["dotted", "Dotted"], ["double", "Double"]] },
            { key: "weight", label: "Weight", type: "dimension" },
            { key: "color", label: "Color", type: "color" },
            { key: "length", label: "Width", type: "dimension" },
            { key: "align", label: "Alignment", type: "select", options: [["flex-start", "Left"], ["center", "Center"], ["flex-end", "Right"]] },
            { key: "text", label: "Text in the middle", type: "text" },
        ],
    },
    spacer: { label: "Spacer", icon: "MoveVertical", props: {}, style: { height: "40px" }, controls: [{ type: "note", text: "Set the height in Style → Size. You can use a different height on each device." }] },
    html: {
        label: "HTML", icon: "Code",
        props: { code: "<div style=\"padding:20px;text-align:center\">Custom HTML</div>" },
        controls: [{ key: "code", label: "HTML code", type: "code", help: "Scripts are removed. Embeds from YouTube, Vimeo, Google Maps and Facebook are allowed." }],
    },
    "icon-box": {
        label: "Icon box", icon: "BadgeCheck", text: true,
        props: { icon: "truck", title: "Fast delivery", text: "Delivered to your door in 24–72 hours anywhere in the country.", link: "", position: "top" },
        style: { textAlign: "center", iconSize: "44px", iconColor: C("primary"), gap: "12px" },
        controls: [
            { key: "icon", label: "Icon", type: "icon" },
            { key: "title", label: "Title", type: "text" },
            { key: "text", label: "Description", type: "textarea" },
            { key: "link", label: "Link", type: "url" },
            { key: "position", label: "Icon position", type: "select", options: [["top", "Top"], ["left", "Left"], ["right", "Right"]] },
        ],
    },
    "image-box": {
        label: "Image box", icon: "Images", text: true,
        props: { src: "", title: "Beautiful title", text: "A short description that explains this item.", link: "", position: "top" },
        style: { textAlign: "center", gap: "12px" },
        controls: [
            { key: "src", label: "Image", type: "image" },
            { key: "title", label: "Title", type: "text" },
            { key: "text", label: "Description", type: "textarea" },
            { key: "link", label: "Link", type: "url" },
            { key: "position", label: "Image position", type: "select", options: [["top", "Top"], ["left", "Left"], ["right", "Right"]] },
        ],
    },
    progress: {
        label: "Progress bar", icon: "Gauge",
        props: { label: "Customer satisfaction", percent: 92, showPercent: true, barColor: C("primary"), trackColor: "#e5e7eb", thickness: "10px" },
        controls: [
            { key: "label", label: "Label", type: "text" },
            { key: "percent", label: "Percentage", type: "slider", min: 0, max: 100 },
            { key: "showPercent", label: "Show percentage", type: "toggle" },
            { key: "barColor", label: "Bar color", type: "color" },
            { key: "trackColor", label: "Track color", type: "color" },
            { key: "thickness", label: "Thickness", type: "dimension" },
        ],
    },
    "star-rating": {
        label: "Star rating", icon: "Star",
        props: { rating: 5, max: 5, label: "", starColor: "#f59e0b", starSize: "22px" },
        controls: [
            { key: "rating", label: "Rating", type: "number", step: 0.1, min: 0, max: 10 },
            { key: "max", label: "Scale", type: "select", options: [[5, "0–5"], [10, "0–10"]] },
            { key: "label", label: "Text after stars", type: "text", placeholder: "4.9 (1,200 reviews)" },
            { key: "starColor", label: "Star color", type: "color" },
            { key: "starSize", label: "Star size", type: "dimension" },
        ],
    },
    accordion: {
        label: "Accordion", icon: "ListChecks",
        props: { items: [{ title: "First question", html: "<p>The answer goes here.</p>" }, { title: "Second question", html: "<p>Another helpful answer.</p>" }], openFirst: true, multiple: false, icon: "plus" },
        controls: [
            { key: "items", label: "Items", type: "items", fields: [{ key: "title", label: "Title", type: "text" }, { key: "html", label: "Content", type: "rich" }], add: { title: "New item", html: "<p>Content</p>" } },
            { key: "openFirst", label: "First item open", type: "toggle" },
            { key: "multiple", label: "Allow several open", type: "toggle" },
            { key: "icon", label: "Icon", type: "select", options: [["plus", "Plus / minus"], ["chevron", "Chevron"]] },
        ],
    },
    toggle: {
        label: "Toggle", icon: "ToggleLeft",
        props: { items: [{ title: "Click to show more", html: "<p>Hidden content shown on click.</p>" }], openFirst: false, multiple: true, icon: "chevron" },
    },
    tabs: {
        label: "Tabs", icon: "PanelsTopLeft",
        props: { items: [{ title: "Description", html: "<p>Tab content.</p>" }, { title: "Details", html: "<p>More content.</p>" }], layout: "horizontal" },
        controls: [
            { key: "items", label: "Tabs", type: "items", fields: [{ key: "title", label: "Title", type: "text" }, { key: "html", label: "Content", type: "rich" }], add: { title: "New tab", html: "<p>Content</p>" } },
            { key: "layout", label: "Layout", type: "select", options: [["horizontal", "Horizontal"], ["vertical", "Vertical"]] },
        ],
    },
    counter: {
        label: "Counter", icon: "Hash",
        props: { from: 0, to: 5000, duration: 2000, prefix: "", suffix: "+", label: "Happy customers", separator: true },
        style: { textAlign: "center" },
        controls: [
            { key: "from", label: "Start number", type: "number" },
            { key: "to", label: "End number", type: "number" },
            { key: "duration", label: "Duration (ms)", type: "number", min: 100, max: 10000 },
            { key: "prefix", label: "Prefix", type: "text" },
            { key: "suffix", label: "Suffix", type: "text" },
            { key: "separator", label: "Thousands separator", type: "toggle" },
            { key: "label", label: "Label", type: "text" },
        ],
    },
    testimonial: {
        label: "Testimonial", icon: "Quote",
        props: {
            source: "custom", layout: "grid", limit: 6,
            items: [
                { name: "Ayesha Rahman", role: "Dhaka", text: "Excellent quality and very fast delivery. I will order again!", avatar: "", rating: 5 },
                { name: "Tanvir Hasan", role: "Chattogram", text: "Exactly as shown in the pictures. Highly recommended.", avatar: "", rating: 5 },
                { name: "Nusrat Jahan", role: "Sylhet", text: "Great service and good packaging. Thank you!", avatar: "", rating: 5 },
            ],
        },
        style: { gridColumns: "3", gap: "20px" },
        responsive: { tablet: { gridColumns: "2" }, mobile: { gridColumns: "1" } },
        controls: [
            { key: "source", label: "Source", type: "select", options: [["custom", "Write my own"], ["reviews", "Customer reviews from the store"]] },
            { key: "limit", label: "How many", type: "number", min: 1, max: 30, when: (p) => p.source === "reviews" },
            { key: "items", label: "Testimonials", type: "items", when: (p) => p.source !== "reviews", fields: [{ key: "name", label: "Name", type: "text" }, { key: "role", label: "Role / city", type: "text" }, { key: "text", label: "Text", type: "textarea" }, { key: "avatar", label: "Photo", type: "image" }, { key: "rating", label: "Stars", type: "number", min: 0, max: 5 }], add: { name: "Customer", role: "", text: "Great!", avatar: "", rating: 5 } },
            { key: "layout", label: "Layout", type: "select", options: [["grid", "Grid"], ["slider", "Slider"]] },
        ],
    },
    "social-icons": {
        label: "Social icons", icon: "Share2",
        props: { items: [{ network: "facebook", url: "https://facebook.com" }, { network: "instagram", url: "https://instagram.com" }, { network: "youtube", url: "https://youtube.com" }], shape: "circle", colorMode: "brand", color: C("primary"), iconBox: "40px" },
        style: { justifyContent: "center", gap: "10px" },
        controls: [
            { key: "items", label: "Profiles", type: "items", fields: [{ key: "network", label: "Network", type: "brand" }, { key: "url", label: "Profile URL", type: "url" }], add: { network: "facebook", url: "" } },
            { key: "shape", label: "Shape", type: "select", options: [["circle", "Circle"], ["rounded", "Rounded"], ["square", "Square"]] },
            { key: "colorMode", label: "Colors", type: "select", options: [["brand", "Official colors"], ["custom", "Custom color"]] },
            { key: "color", label: "Color", type: "color", when: (p) => p.colorMode === "custom" },
            { key: "iconBox", label: "Size", type: "dimension" },
        ],
    },
    countdown: {
        label: "Countdown", icon: "Timer",
        props: { mode: "evergreen", date: "", minutes: 180, showDays: true, showHours: true, showMinutes: true, showSeconds: true, labels: { days: "দিন", hours: "ঘণ্টা", minutes: "মিনিট", seconds: "সেকেন্ড" }, expiredText: "অফার শেষ হয়েছে", boxBg: C("secondary"), numberColor: "#ffffff", labelColor: "#cbd5e1" },
        style: { justifyContent: "center", gap: "12px" },
        controls: [
            { key: "mode", label: "Type", type: "select", options: [["date", "Ends at a date"], ["evergreen", "Evergreen (per visitor)"]] },
            { key: "date", label: "End date & time", type: "datetime", when: (p) => p.mode === "date" },
            { key: "minutes", label: "Minutes per visitor", type: "number", min: 1, when: (p) => p.mode === "evergreen" },
            { key: "showDays", label: "Show days", type: "toggle" },
            { key: "showHours", label: "Show hours", type: "toggle" },
            { key: "showMinutes", label: "Show minutes", type: "toggle" },
            { key: "showSeconds", label: "Show seconds", type: "toggle" },
            { key: "labels.days", label: "Days label", type: "text" },
            { key: "labels.hours", label: "Hours label", type: "text" },
            { key: "labels.minutes", label: "Minutes label", type: "text" },
            { key: "labels.seconds", label: "Seconds label", type: "text" },
            { key: "expiredText", label: "Text when finished", type: "text" },
            { key: "boxBg", label: "Box color", type: "color" },
            { key: "numberColor", label: "Number color", type: "color" },
            { key: "labelColor", label: "Label color", type: "color" },
        ],
    },
    "icon-list": {
        label: "Icon list", icon: "List", text: true,
        props: { items: [{ icon: "check", text: "100% original product" }, { icon: "check", text: "Cash on delivery" }, { icon: "check", text: "7 days easy return" }], layout: "vertical" },
        style: { iconColor: C("primary"), iconSize: "20px", gap: "10px" },
        controls: [
            { key: "items", label: "Items", type: "items", fields: [{ key: "icon", label: "Icon", type: "icon" }, { key: "text", label: "Text", type: "text" }, { key: "link", label: "Link", type: "url" }], add: { icon: "check", text: "New item" } },
            { key: "layout", label: "Layout", type: "select", options: [["vertical", "Vertical"], ["inline", "Inline"], ["grid", "Two columns"]] },
        ],
    },
    badge: {
        label: "Badge", icon: "BadgePercent",
        props: { text: "৩০% ছাড়", shape: "pill", bg: C("danger"), color: "#ffffff" },
        style: { textAlign: "center" },
        controls: [
            { key: "text", label: "Text", type: "text" },
            { key: "shape", label: "Shape", type: "select", options: [["pill", "Pill"], ["rounded", "Rounded"], ["circle", "Circle"], ["ribbon", "Ribbon"]] },
            { key: "bg", label: "Background", type: "color" },
            { key: "color", label: "Text color", type: "color" },
        ],
    },
    specs: {
        label: "Specifications", icon: "Table",
        props: { items: [{ label: "Material", value: "100% Cotton" }, { label: "Size", value: "M, L, XL" }, { label: "Origin", value: "Bangladesh" }], striped: true, title: "" },
        controls: [
            { key: "title", label: "Title", type: "text" },
            { key: "items", label: "Rows", type: "items", fields: [{ key: "label", label: "Name", type: "text" }, { key: "value", label: "Value", type: "text" }], add: { label: "Name", value: "Value" } },
            { key: "striped", label: "Striped rows", type: "toggle" },
        ],
    },
    gallery: {
        label: "Image gallery", icon: "LayoutGrid",
        props: { images: [], lightbox: true },
        style: { gridColumns: "3", gap: "12px" },
        responsive: { mobile: { gridColumns: "2" } },
        controls: [{ key: "images", label: "Images", type: "images" }, { key: "lightbox", label: "Open larger on click", type: "toggle" }],
    },

    // ---- E-commerce ----
    "product-single": {
        label: "Single product", icon: "Package",
        props: { productId: 0, showGallery: true, showDescription: false, showVariations: true, showQuantity: true, showAddToCart: true, showBuyNow: true, buyNowText: "এখনই কিনুন", addToCartText: "কার্টে যোগ করুন" },
        style: { gap: "32px" },
        controls: [productControl, ...["showGallery", "showDescription", "showVariations", "showQuantity", "showAddToCart", "showBuyNow"].map((key) => ({ key, label: key.replace("show", "Show ").replace(/([A-Z])/g, " $1").trim(), type: "toggle" })), { key: "buyNowText", label: "Buy now text", type: "text" }, { key: "addToCartText", label: "Add to cart text", type: "text" }],
    },
    "product-gallery": {
        label: "Product gallery", icon: "Images",
        props: { productId: 0, thumbs: "bottom", zoom: true },
        controls: [productControl, { key: "thumbs", label: "Thumbnails", type: "select", options: [["bottom", "Below"], ["left", "Left"], ["none", "Hidden"]] }, { key: "zoom", label: "Zoom on hover", type: "toggle" }],
    },
    "product-title": { label: "Product title", icon: "Heading1", text: true, props: { productId: 0, tag: "h1" }, controls: [productControl, { key: "tag", label: "HTML tag", type: "select", options: tags(["h1", "h2", "h3", "h4", "p"]) }] },
    "product-price": {
        label: "Product price", icon: "Tag", text: true,
        props: { productId: 0, showOld: true, showDiscount: true, currency: "৳" },
        style: { fontSize: "28px", fontWeight: "700", color: C("primary") },
        controls: [productControl, { key: "showOld", label: "Show regular price", type: "toggle" }, { key: "showDiscount", label: "Show discount %", type: "toggle" }, { key: "currency", label: "Currency symbol", type: "text" }],
    },
    "product-discount": {
        label: "Discount price", icon: "BadgePercent",
        props: { productId: 0, format: "percent", prefix: "", suffix: " ছাড়", shape: "pill", bg: C("danger"), color: "#ffffff" },
        controls: [productControl, { key: "format", label: "Show", type: "select", options: [["percent", "Percentage"], ["amount", "Amount saved"], ["both", "Both"]] }, { key: "prefix", label: "Before", type: "text" }, { key: "suffix", label: "After", type: "text" }, { key: "bg", label: "Background", type: "color" }, { key: "color", label: "Text color", type: "color" }],
    },
    "product-description": { label: "Product description", icon: "FileText", text: true, props: { productId: 0 }, controls: [productControl] },
    "product-rating": {
        label: "Product rating", icon: "Star",
        props: { productId: 0, rating: 4.9, label: "(১২০+ রিভিউ)", starColor: "#f59e0b" },
        controls: [productControl, { key: "rating", label: "Rating", type: "number", step: 0.1, min: 0, max: 5 }, { key: "label", label: "Text", type: "text" }, { key: "starColor", label: "Star color", type: "color" }],
    },
    "product-sku": { label: "Product SKU", icon: "Hash", text: true, props: { productId: 0, label: "SKU:" }, controls: [productControl, { key: "label", label: "Label", type: "text" }] },
    "product-stock": {
        label: "Stock status", icon: "Boxes", text: true,
        props: { productId: 0, inText: "In stock", outText: "Out of stock", lowText: "Only {count} left!", lowThreshold: 5, showCount: false },
        controls: [productControl, { key: "inText", label: "In stock text", type: "text" }, { key: "lowText", label: "Low stock text ({count})", type: "text" }, { key: "lowThreshold", label: "Low stock below", type: "number" }, { key: "outText", label: "Out of stock text", type: "text" }, { key: "showCount", label: "Show quantity", type: "toggle" }],
    },
    "product-variations": { label: "Product variations", icon: "Palette", props: { productId: 0, display: "buttons", label: "অপশন বাছাই করুন" }, controls: [productControl, { key: "label", label: "Label", type: "text" }, { key: "display", label: "Display", type: "select", options: [["buttons", "Buttons"], ["dropdown", "Dropdown"]] }] },
    "product-quantity": { label: "Quantity selector", icon: "Plus", props: { productId: 0, label: "পরিমাণ" }, controls: [productControl, { key: "label", label: "Label", type: "text" }] },
    "add-to-cart": {
        label: "Add to cart", icon: "ShoppingCart",
        props: { productId: 0, text: "কার্টে যোগ করুন", after: "stay", variant: "outline", size: "lg", fullWidth: false, icon: "shopping-cart", iconPosition: "before" },
        controls: [productControl, { key: "text", label: "Text", type: "text" }, { key: "after", label: "After adding", type: "select", options: [["stay", "Stay on page"], ["checkout", "Go to checkout"]] }, ...buttonLook],
    },
    "buy-now": {
        label: "Buy now", icon: "Zap",
        props: { productId: 0, text: "এখনই অর্ডার করুন", action: "scroll", target: "#order", variant: "primary", size: "lg", fullWidth: false, icon: "arrow-right", iconPosition: "after" },
        controls: [productControl, { key: "text", label: "Text", type: "text" }, { key: "action", label: "On click", type: "select", options: [["scroll", "Scroll to the order form"], ["checkout", "Add to cart and open checkout"]] }, { key: "target", label: "Order form anchor", type: "text", when: (p) => p.action === "scroll" }, ...buttonLook],
    },
    "product-reviews": {
        label: "Customer reviews", icon: "MessageCircle",
        props: { limit: 6, layout: "grid" },
        style: { gridColumns: "3", gap: "20px" },
        responsive: { tablet: { gridColumns: "2" }, mobile: { gridColumns: "1" } },
        controls: [{ key: "limit", label: "How many", type: "number", min: 1, max: 30 }, { key: "layout", label: "Layout", type: "select", options: [["grid", "Grid"], ["slider", "Slider"]] }, { type: "note", text: "Shows approved reviews from Customers → Customer reviews." }],
    },
    "product-collection": {
        label: "Product grid", icon: "LayoutGrid",
        props: { source: "latest", categoryId: 0, productIds: [], productId: 0, limit: 8, layout: "grid", showPrice: true, showButton: true, buttonText: "অর্ডার করুন", buttonAction: "checkout", title: "" },
        style: { gridColumns: "4", gap: "20px" },
        responsive: { tablet: { gridColumns: "3" }, mobile: { gridColumns: "2", gap: "12px" } },
        controls: [
            { key: "title", label: "Title", type: "text" },
            { key: "source", label: "Products", type: "select", options: [["latest", "Latest products"], ["featured", "Featured (best products)"], ["best_selling", "Best selling"], ["top_rated", "Top rated"], ["new_arrival", "New arrivals"], ["category", "From a category"], ["related", "Related to a product"], ["manual", "Choose products"]] },
            { key: "categoryId", label: "Category", type: "category", when: (p) => p.source === "category" },
            { key: "productId", label: "Related to", type: "product", when: (p) => p.source === "related" },
            { key: "productIds", label: "Products", type: "products", when: (p) => p.source === "manual" },
            { key: "limit", label: "How many", type: "number", min: 1, max: 48 },
            { key: "layout", label: "Layout", type: "select", options: [["grid", "Grid"], ["carousel", "Carousel"]] },
            { key: "showPrice", label: "Show price", type: "toggle" },
            { key: "showButton", label: "Show button", type: "toggle" },
            { key: "buttonText", label: "Button text", type: "text", when: (p) => p.showButton },
            { key: "buttonAction", label: "Button action", type: "select", when: (p) => p.showButton, options: [["checkout", "Order now (checkout)"], ["cart", "Add to cart"], ["view", "Open product page"]] },
        ],
    },
    "product-categories": {
        label: "Product categories", icon: "Boxes",
        props: { limit: 8, showCount: true },
        style: { gridColumns: "4", gap: "16px" },
        responsive: { tablet: { gridColumns: "3" }, mobile: { gridColumns: "2" } },
        controls: [{ key: "limit", label: "How many", type: "number", min: 1, max: 48 }, { key: "showCount", label: "Show product count", type: "toggle" }],
    },
    "product-tabs": {
        label: "Product tabs", icon: "PanelsTopLeft",
        props: { productId: 0, showDescription: true, showSpecs: true, showReviews: false, specs: [{ label: "Material", value: "Premium" }], descriptionTitle: "বিস্তারিত", specsTitle: "স্পেসিফিকেশন", reviewsTitle: "রিভিউ" },
        controls: [productControl, { key: "showDescription", label: "Description tab", type: "toggle" }, { key: "descriptionTitle", label: "Description title", type: "text" }, { key: "showSpecs", label: "Specifications tab", type: "toggle" }, { key: "specsTitle", label: "Specifications title", type: "text" }, { key: "specs", label: "Specifications", type: "items", fields: [{ key: "label", label: "Name", type: "text" }, { key: "value", label: "Value", type: "text" }], add: { label: "Name", value: "Value" } }, { key: "showReviews", label: "Reviews tab", type: "toggle" }, { key: "reviewsTitle", label: "Reviews title", type: "text" }],
    },
    bundle: {
        label: "Product bundle", icon: "Boxes",
        props: { bundleId: 0, buttonText: "কম্বো অর্ডার করুন" },
        controls: [{ key: "bundleId", label: "Bundle ID", type: "number", help: "Create bundles in Smart Generator → Bundles." }, { key: "buttonText", label: "Button text", type: "text" }, { type: "note", text: "Adds all bundle products to the cart. The combo discount is checked and applied by the server at checkout." }],
    },
    "product-comparison": {
        label: "Product comparison", icon: "Columns3",
        props: { productIds: [], rows: ["image", "price", "stock", "category", "brand", "sku"], buttonText: "অর্ডার করুন" },
        controls: [{ key: "productIds", label: "Products to compare", type: "products" }, { key: "rows", label: "Rows", type: "multiselect", options: [["image", "Image"], ["price", "Price"], ["stock", "Stock"], ["category", "Category"], ["brand", "Brand"], ["sku", "SKU"], ["description", "Description"]] }, { key: "buttonText", label: "Button text", type: "text" }],
    },

    // ---- Marketing ----
    faq: {
        label: "FAQ", icon: "Info",
        props: { source: "custom", items: [{ title: "ডেলিভারি কতদিনে পাবো?", html: "<p>ঢাকার ভিতরে ১-২ দিন, ঢাকার বাইরে ২-৪ দিন।</p>" }, { title: "পণ্য হাতে পেয়ে টাকা দেওয়া যাবে?", html: "<p>হ্যাঁ, ক্যাশ অন ডেলিভারি সুবিধা আছে।</p>" }], openFirst: true, multiple: false, icon: "plus", schema: true },
        controls: [
            { key: "source", label: "Questions", type: "select", options: [["custom", "Write my own"], ["store", "Use store FAQs"]] },
            { key: "items", label: "Questions", type: "items", when: (p) => p.source !== "store", fields: [{ key: "title", label: "Question", type: "text" }, { key: "html", label: "Answer", type: "rich" }], add: { title: "New question", html: "<p>Answer</p>" } },
            { key: "openFirst", label: "First open", type: "toggle" },
            { key: "multiple", label: "Allow several open", type: "toggle" },
            { key: "schema", label: "Add FAQ rich results (SEO)", type: "toggle" },
        ],
    },
    form: {
        label: "Form", icon: "ClipboardList",
        props: { formType: "lead", title: "", showName: true, showEmail: true, showPhone: true, showMessage: false, nameLabel: "আপনার নাম", emailLabel: "ইমেইল", phoneLabel: "মোবাইল নম্বর", messageLabel: "মেসেজ", buttonText: "সাবমিট করুন", layout: "stacked" },
        controls: [
            { key: "formType", label: "Saves as", type: "select", options: [["lead", "Lead"], ["contact", "Contact message"], ["newsletter", "Newsletter signup"]] },
            { key: "title", label: "Title", type: "text" },
            { key: "showName", label: "Name field", type: "toggle" }, { key: "nameLabel", label: "Name label", type: "text", when: (p) => p.showName },
            { key: "showEmail", label: "Email field", type: "toggle" }, { key: "emailLabel", label: "Email label", type: "text", when: (p) => p.showEmail },
            { key: "showPhone", label: "Phone field", type: "toggle" }, { key: "phoneLabel", label: "Phone label", type: "text", when: (p) => p.showPhone },
            { key: "showMessage", label: "Message field", type: "toggle" }, { key: "messageLabel", label: "Message label", type: "text", when: (p) => p.showMessage },
            { key: "buttonText", label: "Button text", type: "text" },
            { key: "layout", label: "Layout", type: "select", options: [["stacked", "Stacked"], ["inline", "Inline (one row)"]] },
            { type: "note", text: "Entries appear in Landing Pages → Form submissions." },
        ],
    },
    "order-form": {
        label: "Order form", icon: "ClipboardList",
        props: {
            productId: 0, productIds: [], title: "অর্ডার করতে নিচের ফর্মটি পূরণ করুন", subtitle: "", showVariations: true, showQuantity: true,
            showEmail: false, showNote: false, showCoupon: false, payment: "both", nameLabel: "আপনার নাম", phoneLabel: "মোবাইল নম্বর",
            addressLabel: "সম্পূর্ণ ঠিকানা", buttonText: "অর্ডার কনফার্ম করুন", layout: "split",
        },
        style: { paddingTop: "24px", paddingRight: "24px", paddingBottom: "24px", paddingLeft: "24px", bgType: "color", bgColor: "#ffffff", radiusTopLeft: "16px", radiusTopRight: "16px", radiusBottomRight: "16px", radiusBottomLeft: "16px", shadowX: "0", shadowY: "10px", shadowBlur: "30px", shadowSpread: "0", shadowColor: "rgba(15,23,42,.10)" },
        controls: [
            productControl,
            { key: "productIds", label: "More products the customer can choose", type: "products" },
            { key: "title", label: "Title", type: "text" },
            { key: "subtitle", label: "Subtitle", type: "text" },
            { key: "layout", label: "Layout", type: "select", options: [["split", "Form + order summary side by side"], ["stacked", "Stacked"]] },
            { key: "showVariations", label: "Variation choice", type: "toggle" },
            { key: "showQuantity", label: "Quantity", type: "toggle" },
            { key: "showEmail", label: "Email field", type: "toggle" },
            { key: "showNote", label: "Order note", type: "toggle" },
            { key: "showCoupon", label: "Coupon code", type: "toggle" },
            { key: "payment", label: "Payment", type: "select", options: [["cod", "Cash on delivery only"], ["both", "Cash on delivery + online (if enabled)"]] },
            { key: "nameLabel", label: "Name label", type: "text" },
            { key: "phoneLabel", label: "Phone label", type: "text" },
            { key: "addressLabel", label: "Address label", type: "text" },
            { key: "buttonText", label: "Button text", type: "text" },
            { type: "note", text: "Orders go to Orders → All orders through the normal checkout (stock, price and shipping are checked on the server)." },
        ],
    },
    "sticky-buy": {
        label: "Sticky buy button", icon: "StickyNote",
        props: { productId: 0, text: "এখনই অর্ডার করুন", action: "scroll", target: "#order", showPrice: true, showOn: "all", showAfter: 300 },
        controls: [productControl, { key: "text", label: "Button text", type: "text" }, { key: "action", label: "On click", type: "select", options: [["scroll", "Scroll to order form"], ["checkout", "Add to cart and checkout"]] }, { key: "target", label: "Anchor", type: "text", when: (p) => p.action === "scroll" }, { key: "showPrice", label: "Show product & price", type: "toggle" }, { key: "showOn", label: "Show on", type: "select", options: [["all", "All devices"], ["mobile", "Mobile & tablet only"]] }, { key: "showAfter", label: "Show after scrolling (px)", type: "number" }],
    },
    whatsapp: {
        label: "WhatsApp button", icon: "MessageCircle",
        props: { phone: "", message: "আসসালামু আলাইকুম, আমি অর্ডার করতে চাই।", position: "right", label: "" },
        controls: [{ key: "phone", label: "WhatsApp number (with country code)", type: "text", placeholder: "8801XXXXXXXXX", help: "Empty = store WhatsApp from Settings" }, { key: "message", label: "Pre-filled message", type: "textarea" }, { key: "position", label: "Position", type: "select", options: [["right", "Bottom right"], ["left", "Bottom left"]] }, { key: "label", label: "Label next to the button", type: "text" }],
    },
    announcement: {
        label: "Announcement bar", icon: "Megaphone",
        props: { text: "🔥 সীমিত সময়ের অফার — আজই অর্ডার করুন, ডেলিভারি চার্জ ফ্রি!", linkText: "", link: "", dismissible: false, marquee: false },
        style: { bgType: "color", bgColor: C("secondary"), color: "#ffffff", textAlign: "center", paddingTop: "10px", paddingBottom: "10px", paddingLeft: "16px", paddingRight: "16px", fontSize: "14px" },
        controls: [{ key: "text", label: "Text", type: "text" }, { key: "linkText", label: "Link text", type: "text" }, { key: "link", label: "Link", type: "url" }, { key: "marquee", label: "Scrolling text", type: "toggle" }, { key: "dismissible", label: "Can be closed", type: "toggle" }],
    },
    "before-after": {
        label: "Before / after", icon: "ChevronsLeftRight",
        props: { before: "", after: "", beforeLabel: "Before", afterLabel: "After", start: 50 },
        style: { aspectRatio: "4 / 3", width: "100%" },
        controls: [{ key: "before", label: "Before image", type: "image" }, { key: "after", label: "After image", type: "image" }, { key: "beforeLabel", label: "Before label", type: "text" }, { key: "afterLabel", label: "After label", type: "text" }, { key: "start", label: "Start position %", type: "slider", min: 0, max: 100 }],
    },
    "site-header": {
        label: "Header", icon: "PanelTop",
        props: { logo: "", logoWidth: "140px", menu: [{ label: "হোম", link: "/" }, { label: "বিস্তারিত", link: "#details" }, { label: "রিভিউ", link: "#reviews" }], showCart: false, ctaText: "অর্ডার করুন", ctaLink: "#order", phone: "", transparent: false, sticky: true },
        style: { bgType: "color", bgColor: "#ffffff", paddingTop: "12px", paddingBottom: "12px", paddingLeft: "20px", paddingRight: "20px", shadowX: "0", shadowY: "1px", shadowBlur: "0", shadowSpread: "0", shadowColor: "rgba(15,23,42,.08)" },
        controls: [
            { key: "logo", label: "Logo (empty = store logo)", type: "image" },
            { key: "logoWidth", label: "Logo width", type: "dimension" },
            { key: "menu", label: "Menu", type: "items", fields: [{ key: "label", label: "Label", type: "text" }, { key: "link", label: "Link", type: "url" }], add: { label: "Link", link: "#" } },
            { key: "phone", label: "Phone (shown on desktop)", type: "text", help: "Empty + toggle below = business phone" },
            { key: "showPhone", label: "Show business phone", type: "toggle" },
            { key: "ctaText", label: "Button text", type: "text" },
            { key: "ctaLink", label: "Button link", type: "url" },
            { key: "showCart", label: "Cart icon", type: "toggle" },
            { key: "sticky", label: "Sticky on scroll", type: "toggle" },
            { key: "transparent", label: "Transparent (over the hero)", type: "toggle" },
        ],
    },
    "site-footer": {
        label: "Footer", icon: "PanelBottom",
        props: {
            logo: "", about: "আমরা দিচ্ছি সেরা মানের পণ্য, দ্রুত ডেলিভারি এবং ক্যাশ অন ডেলিভারি সুবিধা।",
            columns: [{ title: "Quick links", links: [{ label: "Home", link: "/" }, { label: "Track order", link: "/track-order" }, { label: "Contact", link: "/contact" }] }, { title: "Policies", links: [{ label: "Return policy", link: "/policies/return-policy" }, { label: "Privacy policy", link: "/policies/privacy-policy" }] }],
            social: [{ network: "facebook", url: "" }, { network: "youtube", url: "" }], showContact: true, copyright: "",
        },
        style: { bgType: "color", bgColor: C("secondary"), color: "#cbd5e1", paddingTop: "48px", paddingBottom: "24px", paddingLeft: "20px", paddingRight: "20px", gridColumns: "4", gap: "32px" },
        responsive: { tablet: { gridColumns: "2" }, mobile: { gridColumns: "1" } },
        controls: [
            { key: "logo", label: "Logo (empty = store logo)", type: "image" },
            { key: "about", label: "About text", type: "textarea" },
            { key: "columns", label: "Link columns", type: "items", fields: [{ key: "title", label: "Title", type: "text" }, { key: "links", label: "Links", type: "items", fields: [{ key: "label", label: "Label", type: "text" }, { key: "link", label: "Link", type: "url" }], add: { label: "Link", link: "#" } }], add: { title: "Column", links: [] } },
            { key: "social", label: "Social links (empty = store links)", type: "items", fields: [{ key: "network", label: "Network", type: "brand" }, { key: "url", label: "URL", type: "url" }], add: { network: "instagram", url: "" } },
            { key: "showContact", label: "Show store phone, email & address", type: "toggle" },
            { key: "copyright", label: "Copyright text", type: "text" },
        ],
    },
};
// Toggle shares the accordion controls.
definitions.toggle.controls = definitions.accordion.controls;

export const definitionOf = (type) => definitions[type] || { label: type, controls: [] };

// ---- Ready-made blocks ---------------------------------------------------------------
const H = (text, tag = "h2", style = {}) => make("heading", { text, tag }, style);
const P = (text, style = {}) => make("text", { html: `<p>${text}</p>` }, style);
const row = (children, style = {}) => make("container", {}, { flexDirection: "row", flexWrap: "wrap", gap: "24px", paddingTop: "0", paddingRight: "0", paddingBottom: "0", paddingLeft: "0", ...style }, children);
const col = (children, style = {}) => make("container", {}, { flexBasis: "0", flexGrow: "1", minWidth: "260px", paddingTop: "0", paddingRight: "0", paddingBottom: "0", paddingLeft: "0", ...style }, children);
const section = (children, style = {}, props = {}, extra = {}) => make("section", props, style, children, extra);

export const presets = {
    "columns-2": () => section([col([]), col([])], { flexDirection: "row", flexWrap: "wrap", gap: "24px" }, {}, { name: "2 columns" }),
    "columns-3": () => section([col([]), col([]), col([])], { flexDirection: "row", flexWrap: "wrap", gap: "24px" }, {}, { name: "3 columns" }),
    "columns-4": () => section([col([]), col([]), col([]), col([])], { flexDirection: "row", flexWrap: "wrap", gap: "24px" }, {}, { name: "4 columns" }),
    "grid-container": () => make("container", {}, { display: "grid", gridColumns: "3", gap: "20px" }, [], { name: "Grid" }),
    "full-width": () => section([], { paddingLeft: "0", paddingRight: "0" }, { boxed: false }, { name: "Full width section" }),
    hero: () => section([
        col([
            make("badge", { text: "নতুন কালেকশন" }, { textAlign: "left" }),
            H("আপনার পণ্যের আকর্ষণীয় শিরোনাম এখানে লিখুন", "h1", { color: "#ffffff" }),
            P("সংক্ষেপে বলুন কেন গ্রাহক এই পণ্যটি কিনবে। সুবিধাগুলো এক নজরে তুলে ধরুন।", { color: "#e2e8f0", fontSize: "18px" }),
            row([make("button", { text: "এখনই অর্ডার করুন", link: "#order", size: "lg" }), make("button", { text: "বিস্তারিত দেখুন", link: "#details", variant: "outline", size: "lg" }, { color: "#ffffff" })], { gap: "12px" }),
        ], { justifyContent: "center", gap: "20px" }),
        col([make("image", { src: "", alt: "Product" }, { radiusTopLeft: "20px", radiusTopRight: "20px", radiusBottomRight: "20px", radiusBottomLeft: "20px" })], { justifyContent: "center" }),
    ], { flexDirection: "row", flexWrap: "wrap", gap: "40px", alignItems: "center", paddingTop: "90px", paddingBottom: "90px", bgType: "gradient", bgGradientFrom: "#0f172a", bgGradientTo: "#16745b", bgGradientAngle: "135", minHeight: "70vh" }, {}, { name: "Hero banner" }),
    "promo-banner": () => section([
        H("মেগা সেল — ৫০% পর্যন্ত ছাড়!", "h2", { color: "#ffffff", textAlign: "center" }),
        P("শুধুমাত্র এই সপ্তাহে। স্টক শেষ হওয়ার আগেই অর্ডার করুন।", { color: "#fef3c7", textAlign: "center" }),
        make("button", { text: "অফার দেখুন", link: "#products", variant: "dark", size: "lg" }, { alignSelf: "center" }),
    ], { alignItems: "center", bgType: "gradient", bgGradientFrom: "#dc2626", bgGradientTo: "#f59e0b", bgGradientAngle: "90", paddingTop: "50px", paddingBottom: "50px", radiusTopLeft: "0" }, {}, { name: "Promotional banner" }),
    "offer-countdown": () => section([
        H("অফার শেষ হতে বাকি", "h3", { textAlign: "center", color: "#ffffff" }),
        make("countdown", { mode: "evergreen", minutes: 360, boxBg: "#ffffff", numberColor: C("danger"), labelColor: "#475569" }),
        make("button", { text: "এখনই অর্ডার করুন", link: "#order", size: "lg", variant: "dark" }, { alignSelf: "center" }),
    ], { alignItems: "center", bgType: "color", bgColor: C("danger"), paddingTop: "40px", paddingBottom: "40px" }, {}, { name: "Offer countdown" }),
    "trust-badges": () => section([
        make("container", {}, { display: "grid", gridColumns: "4", gap: "16px", paddingTop: "0", paddingRight: "0", paddingBottom: "0", paddingLeft: "0" }, [
            make("icon-box", { icon: "truck", title: "দ্রুত ডেলিভারি", text: "সারা দেশে ২-৪ দিনে" }),
            make("icon-box", { icon: "wallet", title: "ক্যাশ অন ডেলিভারি", text: "পণ্য হাতে পেয়ে মূল্য দিন" }),
            make("icon-box", { icon: "rotate-ccw", title: "সহজ রিটার্ন", text: "৭ দিনের রিটার্ন সুবিধা" }),
            make("icon-box", { icon: "shield", title: "১০০% অরিজিনাল", text: "মান নিয়ে নিশ্চিন্ত থাকুন" }),
        ], { style: { tablet: { gridColumns: "2" }, mobile: { gridColumns: "1" } } }),
    ], { paddingTop: "40px", paddingBottom: "40px", bgType: "color", bgColor: C("surface") }, {}, { name: "Trust badges" }),
    cta: () => section([
        H("আজই আপনার অর্ডার নিশ্চিত করুন", "h2", { textAlign: "center", color: "#ffffff" }),
        P("সীমিত স্টক। ক্যাশ অন ডেলিভারি এবং দ্রুত ডেলিভারি সুবিধা।", { textAlign: "center", color: "#d1fae5" }),
        make("button", { text: "অর্ডার করুন", link: "#order", size: "xl", variant: "dark" }, { alignSelf: "center" }),
    ], { alignItems: "center", bgType: "color", bgColor: C("primary"), paddingTop: "64px", paddingBottom: "64px" }, {}, { name: "Call to action" }),
    "product-hero": () => section([
        col([make("product-gallery")]),
        col([
            make("product-discount", {}, {}),
            make("product-title"),
            make("product-rating"),
            make("product-price"),
            make("icon-list", { items: [{ icon: "check", text: "ক্যাশ অন ডেলিভারি" }, { icon: "check", text: "সারা দেশে হোম ডেলিভারি" }, { icon: "check", text: "৭ দিনের রিটার্ন সুবিধা" }] }),
            make("product-variations"),
            make("product-quantity"),
            row([make("buy-now"), make("add-to-cart")], { gap: "12px" }),
            make("product-stock"),
        ], { gap: "14px" }),
    ], { flexDirection: "row", flexWrap: "wrap", gap: "40px" }, {}, { name: "Product hero" }),
    "product-features": () => make("icon-list", { items: [{ icon: "sparkles", text: "প্রিমিয়াম কোয়ালিটি ম্যাটেরিয়াল" }, { icon: "sparkles", text: "আরামদায়ক ও টেকসই" }, { icon: "sparkles", text: "আধুনিক ডিজাইন" }, { icon: "sparkles", text: "সহজে পরিষ্কার করা যায়" }], layout: "grid" }, {}, undefined, { name: "Product features" }),
    "product-benefits": () => section([
        H("কেন এই পণ্যটি আপনার জন্য সেরা?", "h2", { textAlign: "center" }),
        make("container", {}, { display: "grid", gridColumns: "3", gap: "20px", paddingTop: "0", paddingRight: "0", paddingBottom: "0", paddingLeft: "0" }, [
            make("icon-box", { icon: "award", title: "সেরা মান", text: "উন্নত মানের উপকরণে তৈরি" }),
            make("icon-box", { icon: "heart", title: "গ্রাহকদের পছন্দ", text: "হাজারো সন্তুষ্ট গ্রাহক" }),
            make("icon-box", { icon: "badge-percent", title: "সাশ্রয়ী দাম", text: "বাজারের সেরা মূল্যে" }),
        ], { style: { mobile: { gridColumns: "1" } } }),
    ], {}, {}, { name: "Product benefits" }),
    "product-specifications": () => make("specs", { title: "স্পেসিফিকেশন" }, {}, undefined, { name: "Product specifications" }),
    "delivery-info": () => make("container", {}, { display: "grid", gridColumns: "2", gap: "16px", paddingTop: "20px", paddingRight: "20px", paddingBottom: "20px", paddingLeft: "20px", bgType: "color", bgColor: C("surface"), radiusTopLeft: "12px", radiusTopRight: "12px", radiusBottomRight: "12px", radiusBottomLeft: "12px" }, [
        make("icon-box", { icon: "truck", title: "ঢাকার ভিতরে", text: "১-২ দিনে ডেলিভারি", position: "left" }, { textAlign: "left" }),
        make("icon-box", { icon: "package", title: "ঢাকার বাইরে", text: "২-৪ দিনে ডেলিভারি", position: "left" }, { textAlign: "left" }),
    ], { name: "Delivery information", style: { mobile: { gridColumns: "1" } } }),
    "warranty-info": () => make("icon-box", { icon: "shield", title: "ওয়ারেন্টি", text: "পণ্যে কোনো সমস্যা থাকলে ৭ দিনের মধ্যে পরিবর্তন করে দেওয়া হবে।", position: "left" }, { textAlign: "left", paddingTop: "16px", paddingRight: "16px", paddingBottom: "16px", paddingLeft: "16px", borderStyle: "solid", borderWidth: "1px", borderColor: "#e5e7eb", radiusTopLeft: "12px", radiusTopRight: "12px", radiusBottomRight: "12px", radiusBottomLeft: "12px" }, undefined, { name: "Warranty information" }),
    "order-section": () => section([H("অর্ডার করতে নিচের ফর্মটি পূরণ করুন", "h2", { textAlign: "center" }), make("order-form", { title: "" })], { bgType: "color", bgColor: C("surface") }, {}, { name: "Order section", advanced: { cssId: "order" } }),
    newsletter: () => make("form", { formType: "newsletter", title: "অফারের খবর সবার আগে পেতে সাবস্ক্রাইব করুন", showName: false, showPhone: false, layout: "inline", buttonText: "সাবস্ক্রাইব" }, {}, undefined, { name: "Newsletter" }),
    "contact-form": () => make("form", { formType: "contact", title: "যোগাযোগ করুন", showMessage: true }, {}, undefined, { name: "Contact form" }),
    "lead-form": () => make("form", { formType: "lead", title: "ফ্রি পরামর্শ পেতে তথ্য দিন", showEmail: false }, {}, undefined, { name: "Lead form" }),
    "featured-products": () => make("product-collection", { source: "featured", title: "ফিচার্ড পণ্য" }, {}, undefined, { name: "Featured products" }),
    "best-selling": () => make("product-collection", { source: "best_selling", title: "বেস্ট সেলিং" }, {}, undefined, { name: "Best selling products" }),
    "latest-products": () => make("product-collection", { source: "latest", title: "নতুন পণ্য" }, {}, undefined, { name: "Latest products" }),
    "related-products": () => make("product-collection", { source: "related", title: "আরও দেখুন", limit: 4 }, {}, undefined, { name: "Related products" }),
    "product-carousel": () => make("product-collection", { source: "latest", layout: "carousel", limit: 10 }, {}, undefined, { name: "Product carousel" }),
    "discount-badge": () => make("product-discount", {}, {}, undefined, { name: "Discount badge" }),
};

// ---- The library shown in the editor ------------------------------------------------
export const library = [
    { key: "layout", label: "Layout", items: [
        { type: "section", label: "Section", icon: "RectangleHorizontal" },
        { type: "container", label: "Container", icon: "SquareDashed" },
        { preset: "columns-2", label: "2 Columns", icon: "Columns2" },
        { preset: "columns-3", label: "3 Columns", icon: "Columns3" },
        { preset: "columns-4", label: "4 Columns", icon: "Columns4" },
        { preset: "grid-container", label: "Grid", icon: "Grid3x3" },
        { preset: "full-width", label: "Full width", icon: "Maximize" },
    ] },
    { key: "basic", label: "Basic", items: ["heading", "text", "image", "video", "button", "icon", "divider", "spacer", "html", "icon-box", "image-box", "icon-list", "progress", "star-rating", "accordion", "tabs", "toggle", "counter", "testimonial", "social-icons", "countdown", "gallery", "specs", "badge"].map((type) => ({ type })) },
    { key: "ecommerce", label: "E-commerce", items: [
        { type: "product-single" }, { preset: "product-hero", label: "Product hero", icon: "Sparkles" }, { type: "product-gallery" }, { type: "product-title" },
        { type: "product-price" }, { type: "product-discount", label: "Discount price" }, { type: "product-description" }, { type: "product-rating" },
        { type: "product-sku" }, { type: "product-stock" }, { type: "product-variations" }, { type: "product-quantity" }, { type: "add-to-cart" },
        { type: "buy-now" }, { preset: "product-features", label: "Product features", icon: "ListChecks" }, { preset: "product-specifications", label: "Product specifications", icon: "Table" },
        { preset: "product-benefits", label: "Product benefits", icon: "Award" }, { type: "product-reviews", label: "Product reviews" },
        { preset: "related-products", label: "Related products", icon: "Boxes" }, { preset: "featured-products", label: "Featured products", icon: "Star" },
        { preset: "best-selling", label: "Best selling", icon: "Flame" }, { preset: "latest-products", label: "Latest products", icon: "Clock" },
        { type: "product-categories" }, { preset: "product-carousel", label: "Product carousel", icon: "ChevronsLeftRight" }, { type: "product-collection", label: "Product grid" },
        { type: "product-tabs" }, { type: "product-comparison" }, { type: "bundle" },
        { preset: "delivery-info", label: "Delivery info", icon: "Truck" }, { preset: "warranty-info", label: "Warranty info", icon: "ShieldCheck" },
    ] },
    { key: "marketing", label: "Marketing", items: [
        { preset: "hero", label: "Hero banner", icon: "Sparkles" }, { preset: "promo-banner", label: "Promo banner", icon: "Megaphone" },
        { preset: "offer-countdown", label: "Offer countdown", icon: "Timer" }, { preset: "discount-badge", label: "Discount badge", icon: "BadgePercent" },
        { preset: "trust-badges", label: "Trust badges", icon: "ShieldCheck" }, { type: "product-reviews", label: "Customer reviews" }, { type: "faq", label: "FAQ section" },
        { preset: "newsletter", label: "Newsletter", icon: "Mail" }, { preset: "contact-form", label: "Contact form", icon: "Send" }, { preset: "lead-form", label: "Lead form", icon: "ClipboardList" },
        { type: "order-form" }, { preset: "order-section", label: "Order section", icon: "ShoppingCart" }, { type: "sticky-buy" }, { type: "whatsapp", label: "WhatsApp button" },
        { type: "announcement" }, { preset: "cta", label: "CTA section", icon: "MousePointerClick" }, { type: "before-after" },
    ] },
    { key: "site", label: "Header & footer", items: [{ type: "site-header" }, { type: "site-footer" }] },
];

/** Create the node(s) a library entry inserts. */
export function createFromLibrary(entry) {
    if (entry.preset) return presets[entry.preset]();
    return make(entry.type);
}
export const entryLabel = (entry) => entry.label || definitions[entry.type]?.label || entry.type;
export const entryIcon = (entry) => entry.icon || definitions[entry.type]?.icon || "Square";

/** Read / write "a.b" style keys used by some controls. */
export function getPath(object, path) {
    return String(path).split(".").reduce((value, key) => (value == null ? undefined : value[key]), object);
}
export function setPath(object, path, value) {
    const keys = String(path).split(".");
    let target = object;
    keys.slice(0, -1).forEach((key) => {
        if (typeof target[key] !== "object" || target[key] === null) target[key] = {};
        target = target[key];
    });
    target[keys.at(-1)] = value;
}
