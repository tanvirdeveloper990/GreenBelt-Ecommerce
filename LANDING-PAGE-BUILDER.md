# Landing Page Builder — Architecture & Implementation Plan

## 1. Existing project (analysis)

| Area | What exists | How the builder reuses it |
|---|---|---|
| Stack | Laravel 12, Inertia 2, Vue 3 (`<script setup>`), Tailwind 4 + hand-written CSS, lucide icons, SweetAlert2 | Same stack, no new runtime dependency |
| Admin auth | `auth` + `admin` middleware, `User::hasPermission('x.manage')`, permissions table, super admin | New permissions `landing_pages.manage` and `landing_pages.scripts` |
| Admin UI | `AdminLayout.vue`, `AdminSidebar.vue` (`sections` array), `.panel`, `.btn`, `.page-heading` classes | New "Landing Pages" menu group; list pages use the same classes |
| Media | `/admin/media` library + `MediaPicker.vue` | Image/video controls use the same picker |
| Products | `products`, `product_variants` (color/size), `product_images`, `categories`, `customer_reviews`, `faqs` | `LandingCatalog` service builds product data in the storefront shape |
| Cart | `sessionStorage['storefront-cart']` (`readCart/saveCart` in `storefrontContext.js`) | Add to Cart / Buy Now write to the same cart, then go to `/checkout` |
| Orders | `POST /checkout` (`CheckoutController@store`): server-side price, stock, variant, discount, shipping, IP block, SSLCommerz, Meta CAPI | Landing order form posts to the **same** endpoint (no second order system). Only addition: optional `landing_page_id` saved on the order |
| Tracking | GTM / Pixel / CAPI via `tracking.js` and `storeSettings` | Landing page configures the same tracking; page-level pixel / GA / GTM ids optional |

## 2. Database

* `landing_pages` – metadata (title, slug, status `draft|published|scheduled`, `publish_at`, `published_at`, `product_id`, password hash), `draft_content` JSON, `published_content` JSON, `settings` JSON (SEO, header/footer, width, background, CSS, JS, scripts, breakpoints), `version`, author columns, soft deletes.
* `landing_page_revisions` – snapshot of content + settings, label (`Autosave`, `Manual save`, `Published`, `Before restore`), user.
* `landing_page_templates` – `kind` (`page|section`), category, thumbnail, content, settings, `is_system`.
* `landing_page_components` – global components (one node tree each). Pages reference them by id; editing the component updates every page.
* `landing_builder_settings` – key/value JSON (global design system: colors, fonts, buttons, spacing, radius, shadows, container).
* `landing_page_submissions` – newsletter / lead / contact form entries.
* `orders.landing_page_id` – nullable, to know which landing page produced an order.

## 3. Design JSON (schema v1)

```json
{
  "version": 1,
  "root": [
    {
      "id": "n_k3j9x2",            // unique, [a-z0-9_]
      "type": "section",          // registry type
      "name": "Hero",             // navigator label (optional)
      "props": { "...": "content settings" },
      "style": {
        "desktop": { "paddingTop": "80px", "background": {...} },
        "laptop": {}, "tablet": {}, "mobileLandscape": {}, "mobile": {},
        "hover": { "transform": "scale(1.02)" }
      },
      "advanced": { "cssId": "", "cssClass": "", "customCss": "", "animation": "fadeInUp", "hideOn": ["mobile"] },
      "hidden": false, "locked": false,
      "children": [ ... ]
    }
  ]
}
```

* Styles cascade desktop → laptop → tablet → mobileLandscape → mobile (desktop-first media queries, breakpoints editable per page).
* One shared JS module (`LandingBuilder/core/css.js`) turns the tree into CSS for **both** the editor and the public page, so they are pixel-consistent.
* Global colours are stored as `var(--lp-color-primary)` references, so changing the design system updates every element.
* A `global` node `{type:"global", props:{componentId}}` renders a global component.

## 4. Front-end architecture

```
resources/js/LandingBuilder/
  core/      schema.js (tree ops, ids) · widgets.js (registry + controls) · css.js · history.js · api.js · icons.js · presets.js
  render/    NodeRenderer.vue (recursive) · widgets/*.vue (basic, product, marketing, forms)
  editor/    Toolbar · WidgetPanel · Navigator · Inspector (Content/Style/Advanced) · controls/* · PageSettings · Templates · Revisions · ContextMenu
  landing.css (widget base styles, also injected into the editor iframe)
Pages/LandingPages.vue, LandingPageEditor.vue, LandingTemplates.vue, LandingSubmissions.vue   (admin, app.js)
resources/js/landing.js + Landing/LandingPage.vue + views/landing.blade.php                    (public, lightweight)
```

* The editor canvas is an **iframe** (same origin) — admin CSS cannot leak in, and media queries respond to the device width chosen in the toolbar.
* Public entry `landing.js` contains only the renderer (no editor code) → small bundle.
* SEO meta, Open Graph, canonical, robots and tracking scripts are printed by Blade on the server.

## 5. Security

* Every save is re-validated on the server: node type allow-list, id format, depth/size limits, string props stripped of tags, rich text and HTML widget through HTMLPurifier, URLs limited to http(s)/mailto/tel/relative/#anchor, CSS values filtered (`expression`, `javascript:`, `url(` with bad schemes, `</style`, `@import`, braces).
* Custom JS and tracking scripts are stored only when the user has `landing_pages.scripts` (or is super admin); others keep the previous value.
* Orders go through the existing checkout validation (product ids, variants, stock, prices computed on server; client totals ignored). Throttled.
* Password-protected pages use a hashed password + session unlock.

## 6. Phases

1. Migrations, models, permissions, sidebar menu, list (search/filter/sort), create, duplicate, delete, publish/unpublish/schedule, slug.
2. Full-screen editor: iframe canvas, drag & drop, select, toolbar, undo/redo, autosave, keyboard shortcuts, context menu.
3. Layout: section, container (flex/grid, boxed/full, nested), columns, navigator with drag, lock/hide.
4. Style panel: size, spacing (linked), layout, background (colour, gradient, image, video, overlay), border, radius, shadow, typography, effects, hover, animation, custom CSS.
5. Widget library (basic + marketing).
6. Product widgets with live data, add to cart, buy now, order form → existing checkout.
7. Responsive: per-device styles, device preview, hide per device, custom breakpoints.
8. Template library (system + saved), section templates, global components, global design system.
9. SEO, header/footer options, page settings, password, scripts.
10. Public renderer, caching, lazy images, tests, build.

## 7. Template library v2 (20 templates)

| # | Template | Category | system_key (id kept) |
|---|---|---|---|
| 01 | Luxury Sofa Collection | Furniture | `furniture` |
| 02 | Modern Bedroom Collection | Furniture | `bedroom` (new) |
| 03 | Premium Dining Collection | Furniture | `dining` (new) |
| 04 | Professional Office Furniture | Furniture | `lead` |
| 05 | Premium Wooden Furniture | Furniture | `product-classic` |
| 06 | Modern Home Decor & Interior | Furniture | `decor` (new) |
| 07 | Wardrobe & Storage Solutions | Furniture | `wardrobe` (new) |
| 08 | Complete Home Furniture Package | Furniture | `seasonal` |
| 09 | Electronics & Gadgets | Electronics | `electronics` |
| 10 | Fashion & Clothing | Fashion | `fashion` |
| 11 | Beauty & Cosmetics | Beauty | `beauty` |
| 12 | Watches & Accessories | Watches | `watches` (new) |
| 13 | Shoes & Footwear | Shoes | `shoes` (new) |
| 14 | Grocery & Food | Grocery | `food` |
| 15 | Baby Products | Baby | `baby` (new) |
| 16 | Home Appliances | Appliances | `digital` |
| 17 | Jewelry | Jewelry | `jewelry` (new) |
| 18 | Sports & Fitness | Sports | `sports` (new) |
| 19 | Bags & Backpacks | Bags | `bags` (new) |
| 20 | Special Offers & Campaign | Campaign | `sales` |

* Built from `app/Services/LandingPages/TemplateKit.php` (section recipes) and `TemplateLibrary.php` (VERSION 2). The upgrade updates rows in place by `system_key`, so the 10 original template ids are unchanged.
* Each template has its own page theme (`settings.theme`: colours, heading/body font, button shape) — colours are CSS variables, so recolouring never changes the layout.
* Images: Unsplash CDN photos, every id checked to load (HTTP 200) and checked visually for relevance.
* Quick Customize (editor toolbar, opens automatically after “Use this template”): business info (`settings.business`), product picker + “fill from product”, marketing texts (nodes tagged `props.qk`), page theme.

## 8. Smart Landing Page Generator

Admin → Marketing → Landing Pages → **Smart Landing Page Generator** (`/admin/landing-generator`).

* Wizard: page type (single / multi / category / campaign / bundle) → products → template (recommended by `TemplateRecommender`) → content → sections & style → generate → review (quality checklist, SEO, publish).
* Copy: `ContentWriter::rule()` builds copy only from product/store data. `ContentWriter::ai()` uses the Claude API (`AiClient`, model `claude-opus-5-5`, structured JSON output, server-side key) with strict rules; any AI sentence containing numbers that are not in the product data is dropped.
* `SmartGenerator` fills tagged template sections with real data and removes what cannot be backed by data (sample stats, sample testimonials, per-visitor countdowns, invented package prices). Sections are found by `props.role`. `generation_key` prevents duplicate pages.
* Bundles (`landing_bundles`): the discount is calculated in `BundleDiscounts` and applied by `CheckoutController` / the discount preview, only when every bundle product is ordered (`orders.bundle_discount`, `orders.bundle_id`).
* `QualityCheck`: 12 real checks; the score is the share of passed checks.
* Editor: AI assistant (server-validated operations, applied as one undoable step), Quick Customize tabs for Images (replace, crop to a new media file, focal point, gallery order), Order form and one-click design styles (`StylePresets`).
* AI key: Smart Generator → AI settings (stored encrypted in `integration_settings`, provider `anthropic`) or the `ANTHROPIC_API_KEY` environment variable.
