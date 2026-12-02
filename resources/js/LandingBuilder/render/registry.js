import BasicWidget from "./widgets/BasicWidget.vue";
import InteractiveWidget from "./widgets/InteractiveWidget.vue";
import CardsWidget from "./widgets/CardsWidget.vue";
import ProductWidget from "./widgets/ProductWidget.vue";
import CollectionWidget from "./widgets/CollectionWidget.vue";
import FormWidget from "./widgets/FormWidget.vue";
import OrderForm from "./widgets/OrderForm.vue";
import FloatingWidget from "./widgets/FloatingWidget.vue";
import SiteWidget from "./widgets/SiteWidget.vue";
import BundleWidget from "./widgets/BundleWidget.vue";

const map = (component, types) => Object.fromEntries(types.map((type) => [type, component]));

export const widgetComponents = {
    ...map(BasicWidget, ["heading", "text", "image", "video", "button", "icon", "divider", "spacer", "html", "icon-box", "image-box", "progress", "star-rating", "icon-list", "badge", "specs", "gallery", "announcement", "before-after", "unknown"]),
    ...map(InteractiveWidget, ["accordion", "toggle", "faq", "tabs", "counter", "countdown"]),
    ...map(CardsWidget, ["testimonial", "product-reviews", "social-icons"]),
    ...map(ProductWidget, ["product-single", "product-gallery", "product-title", "product-price", "product-discount", "product-description", "product-rating", "product-sku", "product-stock", "product-variations", "product-quantity", "add-to-cart", "buy-now", "product-tabs"]),
    ...map(CollectionWidget, ["product-collection", "product-categories", "product-comparison"]),
    form: FormWidget,
    "order-form": OrderForm,
    ...map(FloatingWidget, ["sticky-buy", "whatsapp"]),
    ...map(SiteWidget, ["site-header", "site-footer"]),
    bundle: BundleWidget,
};
