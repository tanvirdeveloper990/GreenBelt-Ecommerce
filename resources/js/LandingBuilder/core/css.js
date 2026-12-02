// Turns a design tree into CSS. Used by the editor canvas AND the public page, so both
// render the same rules (desktop-first; each smaller device overrides the larger one).
import { DEVICES, isContainer } from "./schema";

export const DEFAULT_BREAKPOINTS = { laptop: 1366, tablet: 1024, mobileLandscape: 767, mobile: 480 };

const LENGTH_KEYS = new Set([
    "width", "minWidth", "maxWidth", "height", "minHeight", "maxHeight", "paddingTop", "paddingRight", "paddingBottom",
    "paddingLeft", "marginTop", "marginRight", "marginBottom", "marginLeft", "top", "right", "bottom", "left", "gap",
    "rowGap", "columnGap", "fontSize", "letterSpacing", "wordSpacing", "borderWidth", "borderTopWidth", "borderRightWidth",
    "borderBottomWidth", "borderLeftWidth", "radiusTopLeft", "radiusTopRight", "radiusBottomRight", "radiusBottomLeft",
    "outlineWidth", "outlineOffset", "shadowX", "shadowY", "shadowBlur", "shadowSpread", "translateX", "translateY", "flexBasis",
    "iconSize",
]);
const DIRECT = {
    width: "width", minWidth: "min-width", maxWidth: "max-width", height: "height", minHeight: "min-height", maxHeight: "max-height",
    paddingTop: "padding-top", paddingRight: "padding-right", paddingBottom: "padding-bottom", paddingLeft: "padding-left",
    marginTop: "margin-top", marginRight: "margin-right", marginBottom: "margin-bottom", marginLeft: "margin-left",
    position: "position", top: "top", right: "right", bottom: "bottom", left: "left", alignSelf: "align-self", overflow: "overflow",
    zIndex: "z-index", flexGrow: "flex-grow", flexShrink: "flex-shrink", flexBasis: "flex-basis", order: "order",
    aspectRatio: "aspect-ratio", fontSize: "font-size", fontWeight: "font-weight", fontStyle: "font-style", color: "color",
    textAlign: "text-align", textTransform: "text-transform", textDecoration: "text-decoration", lineHeight: "line-height",
    letterSpacing: "letter-spacing", wordSpacing: "word-spacing", textShadow: "text-shadow", borderStyle: "border-style",
    borderColor: "border-color", outlineStyle: "outline-style", outlineWidth: "outline-width", outlineColor: "outline-color",
    outlineOffset: "outline-offset", opacity: "opacity", cursor: "cursor", gridColumn: "grid-column", gridRow: "grid-row",
};
// Flex/grid keys belong to the element that holds the children (the inner box of a boxed container).
const LAYOUT_KEYS = new Set(["display", "flexDirection", "justifyContent", "alignItems", "alignContent", "flexWrap", "gap", "rowGap", "columnGap", "gridColumns", "gridRows"]);

const safe = (value) => {
    const text = String(value);
    return /[<>{};\\]|expression\s*\(|javascript:|url\s*\(|@import|\/\*/i.test(text) ? "" : text;
};
const unit = (key, value) => {
    const text = safe(value).trim();
    if (text === "") return "";
    return LENGTH_KEYS.has(key) && /^-?\d+(\.\d+)?$/.test(text) ? text + "px" : text;
};
const cssUrl = (value) => {
    const text = String(value || "").trim();
    if (!text || /^\s*(javascript|data|vbscript):/i.test(text)) return "";
    return `url("${text.replace(/["\\\n\r]/g, (c) => encodeURIComponent(c))}")`;
};
const fontStack = (value) => {
    const text = safe(value).trim();
    if (!text) return "";
    if (text.startsWith("var(") || text.includes(",")) return text;
    // Bangla glyphs fall back to Hind Siliguri (always loaded) when a Latin display font lacks them.
    const name = text.replace(/"/g, "");
    return name === "Hind Siliguri" ? `"Hind Siliguri", system-ui, sans-serif` : `"${name}", "Hind Siliguri", system-ui, sans-serif`;
};

function gradient(style) {
    if (!style.bgGradientFrom && !style.bgGradientTo) return "";
    const from = `${safe(style.bgGradientFrom || "transparent")} ${safe(style.bgGradientFromStop || "0%")}`;
    const to = `${safe(style.bgGradientTo || "transparent")} ${safe(style.bgGradientToStop || "100%")}`;
    return style.bgGradientType === "radial"
        ? `radial-gradient(circle at center, ${from}, ${to})`
        : `linear-gradient(${safe(style.bgGradientAngle || "180")}deg, ${from}, ${to})`;
}

/** CSS declarations for one style object (one device or hover). */
export function declarations(style = {}, { layout = true, box = true } = {}) {
    const out = [];
    const add = (prop, value) => {
        if (value !== undefined && value !== null && value !== "") out.push(`${prop}:${value}`);
    };
    for (const [key, prop] of Object.entries(DIRECT)) {
        if (!box && !["color", "fontSize", "fontWeight", "fontStyle", "textAlign", "textTransform", "textDecoration", "lineHeight", "letterSpacing", "wordSpacing", "textShadow"].includes(key)) continue;
        if (style[key] === undefined || style[key] === "") continue;
        add(prop, unit(key, style[key]));
    }
    if (style.fontFamily) add("font-family", fontStack(style.fontFamily));
    if (layout) {
        if (style.display) add("display", safe(style.display));
        if (style.flexDirection) add("flex-direction", safe(style.flexDirection));
        if (style.justifyContent) add("justify-content", safe(style.justifyContent));
        if (style.alignItems) add("align-items", safe(style.alignItems));
        if (style.alignContent) add("align-content", safe(style.alignContent));
        if (style.flexWrap) add("flex-wrap", safe(style.flexWrap));
        if (style.gap) add("gap", unit("gap", style.gap));
        if (style.rowGap) add("row-gap", unit("rowGap", style.rowGap));
        if (style.columnGap) add("column-gap", unit("columnGap", style.columnGap));
        if (style.gridColumns) {
            const value = String(style.gridColumns).trim();
            add("grid-template-columns", /^\d+$/.test(value) ? `repeat(${value}, minmax(0, 1fr))` : safe(value));
            if (/^\d+$/.test(value)) add("--lp-cols", value);
        }
        if (style.gridRows) {
            const value = String(style.gridRows).trim();
            add("grid-template-rows", /^\d+$/.test(value) ? `repeat(${value}, auto)` : safe(value));
        }
    }
    if (!box) return out;

    // Background (colour / gradient / image, optionally a gradient layered over the image).
    const type = style.bgType;
    if (type === "none") add("background", "none");
    if (type === "color" && style.bgColor) add("background-color", safe(style.bgColor));
    if (type === "gradient") add("background-image", gradient(style));
    if (type === "image" && style.bgImage) {
        const layers = [style.bgLayerGradient ? gradient(style) : "", cssUrl(style.bgImage)].filter(Boolean);
        add("background-image", layers.join(", "));
        if (style.bgColor) add("background-color", safe(style.bgColor));
    }
    if (style.bgPosition) add("background-position", safe(style.bgPosition));
    if (style.bgSize) add("background-size", safe(style.bgSize));
    if (style.bgRepeat) add("background-repeat", safe(style.bgRepeat));
    if (style.bgAttachment) add("background-attachment", safe(style.bgAttachment));

    // Border widths: one value or per side.
    if (style.borderWidth) add("border-width", unit("borderWidth", style.borderWidth));
    for (const side of ["Top", "Right", "Bottom", "Left"]) {
        const key = `border${side}Width`;
        if (style[key]) add(`border-${side.toLowerCase()}-width`, unit(key, style[key]));
    }
    const corners = ["radiusTopLeft", "radiusTopRight", "radiusBottomRight", "radiusBottomLeft"];
    if (corners.some((key) => style[key] !== undefined && style[key] !== "")) {
        corners.forEach((key) => {
            if (style[key] !== undefined && style[key] !== "") {
                const prop = { radiusTopLeft: "border-top-left-radius", radiusTopRight: "border-top-right-radius", radiusBottomRight: "border-bottom-right-radius", radiusBottomLeft: "border-bottom-left-radius" }[key];
                add(prop, unit(key, style[key]));
            }
        });
    }
    if (style.shadowColor && (style.shadowX || style.shadowY || style.shadowBlur || style.shadowSpread)) {
        add("box-shadow", `${style.shadowInset ? "inset " : ""}${unit("shadowX", style.shadowX || 0)} ${unit("shadowY", style.shadowY || 0)} ${unit("shadowBlur", style.shadowBlur || 0)} ${unit("shadowSpread", style.shadowSpread || 0)} ${safe(style.shadowColor)}`);
    } else if (style.shadowColor === "none") {
        add("box-shadow", "none");
    }

    const transforms = [];
    if (style.translateX || style.translateY) transforms.push(`translate(${unit("translateX", style.translateX || 0)}, ${unit("translateY", style.translateY || 0)})`);
    if (style.rotate) transforms.push(`rotate(${safe(style.rotate)}deg)`);
    if (style.scale) transforms.push(`scale(${safe(style.scale)})`);
    if (style.skewX) transforms.push(`skewX(${safe(style.skewX)}deg)`);
    if (transforms.length) add("transform", transforms.join(" "));

    const filters = [];
    if (style.blur) filters.push(`blur(${safe(style.blur)}px)`);
    if (style.brightness) filters.push(`brightness(${safe(style.brightness)}%)`);
    if (style.contrast) filters.push(`contrast(${safe(style.contrast)}%)`);
    if (style.saturate) filters.push(`saturate(${safe(style.saturate)}%)`);
    if (style.grayscale) filters.push(`grayscale(${safe(style.grayscale)}%)`);
    if (filters.length) add("filter", filters.join(" "));
    if (style.transitionDuration) add("transition", `all ${safe(style.transitionDuration)}ms ease`);

    if (style.iconSize) add("--lp-icon-size", unit("iconSize", style.iconSize));
    if (style.iconColor) add("--lp-icon-color", safe(style.iconColor));
    if (style.accentColor) add("--lp-accent", safe(style.accentColor));
    if (style.objectFit) add("--lp-fit", safe(style.objectFit));
    if (style.objectPosition) add("--lp-pos", safe(style.objectPosition));
    return out;
}

function overlayDecls(style = {}) {
    const out = [];
    if (style.bgOverlayColor) out.push(`background:${safe(style.bgOverlayColor)}`);
    if (style.bgOverlayOpacity !== undefined && style.bgOverlayOpacity !== "") out.push(`opacity:${safe(style.bgOverlayOpacity)}`);
    return out;
}

/** Media query for each device (desktop-first). */
export function mediaFor(device, bp = DEFAULT_BREAKPOINTS) {
    if (device === "desktop") return "";
    return `@media (max-width:${Number(bp[device]) || DEFAULT_BREAKPOINTS[device]}px)`;
}
/** Exact width range of one device — used for "hide on this device". */
export function rangeFor(device, bp = DEFAULT_BREAKPOINTS) {
    const order = ["desktop", "laptop", "tablet", "mobileLandscape", "mobile"];
    const index = order.indexOf(device);
    const max = device === "desktop" ? null : Number(bp[device]);
    const smaller = order[index + 1];
    const min = smaller ? Number(bp[smaller]) + 1 : null;
    const parts = [min ? `(min-width:${min}px)` : "", max ? `(max-width:${max}px)` : ""].filter(Boolean);
    return parts.length ? `@media ${parts.join(" and ")}` : "";
}

export const nodeClass = (id) => `lp-n-${id}`;

/**
 * @param nodes Node[]
 * @param options { breakpoints, components: {id: node}, editor: bool }
 */
export function buildCss(nodes, { breakpoints = DEFAULT_BREAKPOINTS, components = {}, editor = false } = {}) {
    const buckets = Object.fromEntries(DEVICES.map((device) => [device, []]));
    const extra = [];
    const seenComponents = new Set();

    const visit = (node) => {
        if (node.type === "global") {
            const component = components[node.props?.componentId];
            if (component && !seenComponents.has(node.props.componentId)) {
                seenComponents.add(node.props.componentId);
                visit(component);
            }
            return;
        }
        const sel = "." + nodeClass(node.id);
        const boxed = isContainer(node) && node.props?.boxed;
        for (const device of DEVICES) {
            const style = node.style?.[device];
            if (!style) continue;
            const rules = [];
            const own = declarations(style, { layout: !boxed });
            if (own.length) rules.push(`${sel}{${own.join(";")}}`);
            if (boxed) {
                const inner = declarations(pick(style, LAYOUT_KEYS), { layout: true, box: false });
                if (inner.length) rules.push(`${sel}>.lp-inner{${inner.join(";")}}`);
            }
            if (isContainer(node)) {
                const overlay = overlayDecls(style);
                if (overlay.length) rules.push(`${sel}>.lp-overlay{${overlay.join(";")}}`);
            }
            if (rules.length) buckets[device].push(...rules);
        }
        if (node.style?.hover) {
            const hover = declarations(node.style.hover, { layout: false });
            if (hover.length) extra.push(`${sel}:hover{${hover.join(";")}}`);
        }
        if (isContainer(node) && node.props?.boxed && node.props?.contentWidth) {
            extra.push(`${sel}>.lp-inner{max-width:${unit("width", node.props.contentWidth)}}`);
        }
        const hideOn = node.advanced?.hideOn || [];
        for (const device of hideOn) {
            const media = rangeFor(device, breakpoints);
            const rule = editor ? `${sel}{opacity:.35;outline:1px dashed #94a3b8}` : `${sel}{display:none!important}`;
            extra.push(media ? `${media}{${rule}}` : rule);
        }
        if (node.advanced?.sticky) {
            extra.push(`${sel}{position:sticky;${node.advanced.sticky === "top" ? "top:0" : "bottom:0"};z-index:${node.style?.desktop?.zIndex || 50}}`);
        }
        if (node.advanced?.customCss) extra.push(scopeCustomCss(node.advanced.customCss, sel));
        (node.children || []).forEach(visit);
    };
    nodes.forEach(visit);

    let css = buckets.desktop.join("\n");
    css += "\n" + extra.filter((rule) => !rule.startsWith("@media") && !rule.includes(":hover")).join("\n");
    css += "\n" + extra.filter((rule) => rule.includes(":hover") && !rule.startsWith("@media")).join("\n");
    for (const device of DEVICES.slice(1)) {
        if (buckets[device].length) css += `\n${mediaFor(device, breakpoints)}{${buckets[device].join("\n")}}`;
    }
    css += "\n" + extra.filter((rule) => rule.startsWith("@media")).join("\n");
    return css;
}

function pick(object, keys) {
    return Object.fromEntries(Object.entries(object).filter(([key]) => keys.has(key)));
}

/** Element custom CSS: "selector" means this element; plain declarations apply to it directly. */
export function scopeCustomCss(css, sel) {
    const text = String(css || "").replace(/<\/?style[^>]*>/gi, "").replace(/@import[^;]*;?/gi, "");
    if (!text.includes("{")) return `${sel}{${text}}`;
    return text.replace(/\bselector\b/g, sel);
}

/** Global design tokens → CSS variables on the page root. */
export function designCss(design, settings = {}) {
    if (!design) return "";
    const vars = [];
    (design.colors || []).forEach((color) => vars.push(`--lp-color-${color.key}:${safe(color.value)}`));
    const t = design.typography || {};
    const b = design.button || {};
    vars.push(
        `--lp-font-heading:${fontStack(design.fonts?.heading || "system-ui")}`,
        `--lp-font-body:${fontStack(design.fonts?.body || "system-ui")}`,
        ...["h1", "h2", "h3", "h4", "h5", "h6"].map((h) => `--lp-${h}:${safe(t[h] || "")}`),
        `--lp-heading-weight:${safe(t.headingWeight || 700)}`,
        `--lp-base-size:${safe(t.baseSize || "16px")}`,
        `--lp-line-height:${safe(t.lineHeight || 1.6)}`,
        `--lp-btn-bg:${safe(b.bg)}`, `--lp-btn-color:${safe(b.color)}`, `--lp-btn-hover-bg:${safe(b.hoverBg)}`,
        `--lp-btn-radius:${safe(b.radius)}`, `--lp-btn-py:${safe(b.paddingY)}`, `--lp-btn-px:${safe(b.paddingX)}`,
        `--lp-btn-size:${safe(b.fontSize)}`, `--lp-btn-weight:${safe(b.fontWeight)}`,
        `--lp-section-space:${safe(design.spacing?.section || "72px")}`, `--lp-gap:${safe(design.spacing?.gap || "24px")}`,
        `--lp-radius-sm:${safe(design.radius?.sm)}`, `--lp-radius-md:${safe(design.radius?.md)}`, `--lp-radius-lg:${safe(design.radius?.lg)}`,
        `--lp-shadow-sm:${safe(design.shadows?.sm)}`, `--lp-shadow-md:${safe(design.shadows?.md)}`, `--lp-shadow-lg:${safe(design.shadows?.lg)}`,
        `--lp-container:${settings.contentWidth ? settings.contentWidth + "px" : safe(design.container?.width || "1200px")}`,
        `--lp-container-pad:${safe(design.container?.padding || "20px")}`,
    );
    // Page theme (set by a template or Quick Customize) overrides the global design for this page only.
    const theme = settings.theme || {};
    Object.entries(theme.colors || {}).forEach(([key, value]) => {
        if (/^[a-z][a-z0-9-]{0,30}$/.test(key) && value) vars.push(`--lp-color-${key}:${safe(value)}`);
    });
    if (theme.fonts?.heading) vars.push(`--lp-font-heading:${fontStack(theme.fonts.heading)}`);
    if (theme.fonts?.body) vars.push(`--lp-font-body:${fontStack(theme.fonts.body)}`);
    if (theme.colors?.primary) vars.push("--lp-btn-bg:var(--lp-color-primary)", "--lp-btn-hover-bg:color-mix(in srgb, var(--lp-color-primary) 82%, #000)");
    if (theme.buttonColor) vars.push(`--lp-btn-color:${safe(theme.buttonColor)}`);
    if (theme.buttonRadius) vars.push(`--lp-btn-radius:${safe(theme.buttonRadius)}`);
    if (theme.headingWeight) vars.push(`--lp-heading-weight:${safe(theme.headingWeight)}`);
    let css = `.lp-root{${vars.filter((v) => !v.endsWith(":")).join(";")}}`;
    const bg = settings.background || {};
    const page = [];
    if (bg.color) page.push(`background-color:${safe(bg.color)}`);
    if (bg.image) page.push(`background-image:${cssUrl(bg.image)};background-size:cover;background-attachment:fixed`);
    if (page.length) css += `.lp-root{${page.join(";")}}`;
    if (settings.customCss) css += "\n" + String(settings.customCss).replace(/<\/?style[^>]*>/gi, "");
    return css;
}
