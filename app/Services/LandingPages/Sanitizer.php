<?php

namespace App\Services\LandingPages;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Server-side gatekeeper for landing page designs. Every tree and settings object coming
 * from the editor passes through here before it is stored, so the public renderer never
 * receives unknown node types, unsafe URLs, unsafe CSS or unfiltered HTML.
 */
class Sanitizer
{
    public const SCHEMA_VERSION = 1;

    public const CONTAINERS = ['section', 'container'];

    public const TYPES = [
        'section', 'container', 'global',
        // Basic
        'heading', 'text', 'image', 'video', 'button', 'icon', 'divider', 'spacer', 'html', 'icon-box', 'image-box',
        'progress', 'star-rating', 'accordion', 'tabs', 'toggle', 'counter', 'testimonial', 'social-icons', 'countdown',
        'icon-list', 'badge', 'specs', 'gallery',
        // E-commerce
        'product-single', 'product-gallery', 'product-title', 'product-price', 'product-discount', 'product-description',
        'product-rating', 'product-sku', 'product-stock', 'product-variations', 'product-quantity', 'add-to-cart', 'buy-now',
        'product-reviews', 'product-collection', 'product-categories', 'product-tabs', 'product-comparison', 'bundle',
        // Marketing
        'faq', 'form', 'order-form', 'sticky-buy', 'whatsapp', 'announcement', 'before-after', 'site-header', 'site-footer',
    ];

    public const DEVICES = ['desktop', 'laptop', 'tablet', 'mobileLandscape', 'mobile'];

    public const STYLE_KEYS = [
        'width', 'minWidth', 'maxWidth', 'height', 'minHeight', 'maxHeight',
        'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft', 'marginTop', 'marginRight', 'marginBottom', 'marginLeft',
        'display', 'position', 'top', 'right', 'bottom', 'left', 'flexDirection', 'justifyContent', 'alignItems', 'alignSelf',
        'alignContent', 'flexWrap', 'gap', 'rowGap', 'columnGap', 'gridColumns', 'gridRows', 'overflow', 'zIndex', 'flexGrow',
        'flexShrink', 'flexBasis', 'order', 'objectFit', 'aspectRatio',
        'fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'color', 'textAlign', 'textTransform', 'textDecoration',
        'lineHeight', 'letterSpacing', 'wordSpacing', 'textShadow',
        'bgType', 'bgColor', 'bgGradientType', 'bgGradientAngle', 'bgGradientFrom', 'bgGradientTo', 'bgGradientFromStop',
        'bgGradientToStop', 'bgImage', 'bgPosition', 'bgSize', 'bgRepeat', 'bgAttachment', 'bgVideo', 'bgOverlayColor',
        'bgOverlayOpacity', 'bgLayerGradient',
        'borderStyle', 'borderWidth', 'borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth', 'borderColor',
        'radiusTopLeft', 'radiusTopRight', 'radiusBottomRight', 'radiusBottomLeft',
        'outlineStyle', 'outlineWidth', 'outlineColor', 'outlineOffset',
        'shadowX', 'shadowY', 'shadowBlur', 'shadowSpread', 'shadowColor', 'shadowInset',
        'opacity', 'translateX', 'translateY', 'rotate', 'scale', 'skewX', 'blur', 'brightness', 'contrast', 'saturate',
        'grayscale', 'transitionDuration', 'cursor', 'accentColor', 'iconSize', 'iconColor', 'gridColumn', 'gridRow', 'objectPosition',
    ];

    public const ANIMATIONS = ['', 'fadeIn', 'fadeInUp', 'fadeInDown', 'fadeInLeft', 'fadeInRight', 'zoomIn', 'zoomOut', 'slideInUp', 'bounceIn', 'flipInX', 'pulse'];

    private const URL_KEYS = ['href', 'src', 'url', 'image', 'link', 'video', 'poster', 'before', 'after', 'logo', 'avatar', 'thumbnail', 'bgImage', 'bgVideo', 'redirect', 'ogImage', 'canonical', 'icon_image'];

    private const MAX_NODES = 4000;

    private const MAX_DEPTH = 24;

    private int $count = 0;

    private array $ids = [];

    private ?\HTMLPurifier $rich = null;

    private ?\HTMLPurifier $code = null;

    /** @return array{version:int, root:array} */
    public function content(mixed $content): array
    {
        if (! is_array($content)) {
            $content = [];
        }
        if (strlen(json_encode($content)) > 3_000_000) {
            throw ValidationException::withMessages(['content' => 'This design is too large to save.']);
        }
        $this->count = 0;
        $this->ids = [];
        $root = is_array($content['root'] ?? null) ? $content['root'] : [];

        return ['version' => self::SCHEMA_VERSION, 'root' => $this->nodes($root, 0)];
    }

    /** A single node tree (global components, section templates). */
    public function node(mixed $node): ?array
    {
        $this->count = 0;
        $this->ids = [];

        return is_array($node) ? $this->sanitizeNode($node, 0) : null;
    }

    private function nodes(array $nodes, int $depth): array
    {
        if ($depth > self::MAX_DEPTH) {
            throw ValidationException::withMessages(['content' => 'Containers are nested too deeply.']);
        }
        $clean = [];
        foreach (array_values($nodes) as $node) {
            if (is_array($node) && ($result = $this->sanitizeNode($node, $depth))) {
                $clean[] = $result;
            }
        }

        return $clean;
    }

    private function sanitizeNode(array $node, int $depth): ?array
    {
        $type = $node['type'] ?? null;
        if (! in_array($type, self::TYPES, true)) {
            return null;
        }
        if (++$this->count > self::MAX_NODES) {
            throw ValidationException::withMessages(['content' => 'This page has too many elements.']);
        }
        $id = is_string($node['id'] ?? null) && preg_match('/^[a-z0-9_-]{1,40}$/i', $node['id']) ? $node['id'] : 'n_'.Str::lower(Str::random(8));
        while (isset($this->ids[$id])) {
            $id = 'n_'.Str::lower(Str::random(8));
        }
        $this->ids[$id] = true;

        $clean = [
            'id' => $id,
            'type' => $type,
            'props' => $this->props(is_array($node['props'] ?? null) ? $node['props'] : [], 0),
            'style' => $this->style(is_array($node['style'] ?? null) ? $node['style'] : []),
            'advanced' => $this->advanced(is_array($node['advanced'] ?? null) ? $node['advanced'] : []),
        ];
        if (is_string($node['name'] ?? null) && $node['name'] !== '') {
            $clean['name'] = Str::limit(strip_tags($node['name']), 80, '');
        }
        if (! empty($node['hidden'])) {
            $clean['hidden'] = true;
        }
        if (! empty($node['locked'])) {
            $clean['locked'] = true;
        }
        if (in_array($type, self::CONTAINERS, true)) {
            $clean['children'] = $this->nodes(is_array($node['children'] ?? null) ? $node['children'] : [], $depth + 1);
        }

        return $clean;
    }

    private function props(array $props, int $level): array
    {
        $clean = [];
        foreach ($props as $key => $value) {
            if (! is_string($key) && ! is_int($key)) {
                continue;
            }
            if (is_string($key) && ! preg_match('/^[A-Za-z][A-Za-z0-9_]{0,40}$/', $key)) {
                continue;
            }
            if ($level > 4) {
                continue;
            }
            if (is_array($value)) {
                $clean[$key] = $this->props(array_slice($value, 0, 200, true), $level + 1);
            } elseif (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
                $clean[$key] = $value;
            } elseif (is_string($value)) {
                $clean[$key] = $this->propString((string) $key, $value);
            }
        }

        return $clean;
    }

    private function propString(string $key, string $value): string
    {
        if ($key === 'html') {
            return $this->richText(Str::limit($value, 100_000, ''));
        }
        if ($key === 'code') {
            return $this->htmlCode(Str::limit($value, 100_000, ''));
        }
        if (in_array($key, self::URL_KEYS, true)) {
            return $this->url($value);
        }

        return Str::limit(strip_tags($value), 5000, '');
    }

    public function url(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $value = Str::limit($value, 2048, '');
        if (preg_match('/[\x00-\x1F\s<>"\'`]/', $value)) {
            $value = preg_replace('/[\x00-\x1F<>"\'`]/', '', $value);
            $value = str_replace(' ', '%20', $value);
        }
        if (str_starts_with($value, '#') || (str_starts_with($value, '/') && ! str_starts_with($value, '//'))) {
            return $value;
        }
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true) ? $value : '';
    }

    private function style(array $style): array
    {
        $clean = [];
        foreach ([...self::DEVICES, 'hover'] as $device) {
            if (! is_array($style[$device] ?? null)) {
                continue;
            }
            $values = [];
            foreach ($style[$device] as $key => $value) {
                if (! in_array($key, self::STYLE_KEYS, true) || is_array($value) || $value === null || $value === '') {
                    continue;
                }
                if (is_bool($value)) {
                    $values[$key] = $value;

                    continue;
                }
                $value = (string) $value;
                if (in_array($key, ['bgImage', 'bgVideo'], true)) {
                    $value = $this->url($value);
                } elseif (! $this->safeCssValue($value)) {
                    continue;
                }
                if ($value !== '') {
                    $values[$key] = $value;
                }
            }
            if ($values) {
                $clean[$device] = $values;
            }
        }

        return $clean;
    }

    public function safeCssValue(string $value): bool
    {
        return strlen($value) <= 300
            && ! preg_match('/[<>{};\\\\]|expression\s*\(|javascript:|url\s*\(|@import|\/\*/i', $value);
    }

    private function advanced(array $advanced): array
    {
        $clean = [];
        if (is_string($advanced['cssId'] ?? null) && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,60}$/', $advanced['cssId'])) {
            $clean['cssId'] = $advanced['cssId'];
        }
        if (is_string($advanced['cssClass'] ?? null)) {
            $classes = array_filter(preg_split('/\s+/', $advanced['cssClass']), fn ($class) => preg_match('/^[A-Za-z_-][A-Za-z0-9_-]{0,60}$/', $class));
            if ($classes) {
                $clean['cssClass'] = implode(' ', array_slice($classes, 0, 10));
            }
        }
        if (is_string($advanced['customCss'] ?? null) && trim($advanced['customCss']) !== '') {
            $clean['customCss'] = $this->css($advanced['customCss'], 20_000);
        }
        if (in_array($advanced['animation'] ?? '', self::ANIMATIONS, true) && ($advanced['animation'] ?? '') !== '') {
            $clean['animation'] = $advanced['animation'];
            foreach (['animationDuration' => [100, 5000], 'animationDelay' => [0, 5000]] as $key => [$min, $max]) {
                if (is_numeric($advanced[$key] ?? null)) {
                    $clean[$key] = max($min, min($max, (int) $advanced[$key]));
                }
            }
        }
        if (is_array($advanced['hideOn'] ?? null)) {
            $hide = array_values(array_intersect(self::DEVICES, $advanced['hideOn']));
            if ($hide) {
                $clean['hideOn'] = $hide;
            }
        }
        if (is_string($advanced['link'] ?? null) && ($link = $this->url($advanced['link']))) {
            $clean['link'] = $link;
        }
        if (! empty($advanced['sticky']) && in_array($advanced['sticky'], ['top', 'bottom'], true)) {
            $clean['sticky'] = $advanced['sticky'];
        }

        return $clean;
    }

    /** Custom CSS: no HTML breakout, no imports, no script URLs, no legacy expression(). */
    public function css(string $css, int $limit = 50_000): string
    {
        $css = Str::limit($css, $limit, '');
        $css = preg_replace('/<\/?\s*(style|script)[^>]*>/i', '', $css);
        $css = str_replace('<', '', $css);
        $css = preg_replace('/@import[^;]*;?/i', '', $css);
        $css = preg_replace('/expression\s*\(/i', '', $css);
        $css = preg_replace('/(javascript|vbscript|data)\s*:/i', '', $css);
        $css = preg_replace('/behavior\s*:/i', '', $css);
        $css = preg_replace('/-moz-binding/i', '', $css);

        return trim($css);
    }

    public function richText(string $html): string
    {
        if (! $this->rich) {
            $config = \HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', storage_path('framework/cache'));
            $config->set('HTML.Allowed', 'p[style|class],br,strong,b,em,i,u,s,strike,sub,sup,span[style|class],div[style|class],h1[style],h2[style],h3[style],h4[style],h5[style],h6[style],ul[style],ol[style],li[style],blockquote[style],a[href|title|target|rel],img[src|alt|width|height|style],table[style],thead,tbody,tr,th[style],td[style],hr,small,code,pre');
            $config->set('CSS.AllowedProperties', ['text-align', 'color', 'background-color', 'font-size', 'font-weight', 'font-style', 'text-decoration', 'line-height', 'margin', 'padding', 'width', 'height', 'border', 'border-radius', 'max-width']);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
            $this->rich = new \HTMLPurifier($config);
        }

        return $this->rich->purify($html);
    }

    /** The HTML widget: richer markup and safe embeds (YouTube, Vimeo, Google Maps), never scripts. */
    public function htmlCode(string $html): string
    {
        if (! $this->code) {
            $config = \HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', storage_path('framework/cache'));
            $config->set('HTML.SafeIframe', true);
            $config->set('URI.SafeIframeRegexp', '%^https://(www\.youtube(-nocookie)?\.com/embed/|player\.vimeo\.com/video/|www\.google\.com/maps/embed|www\.facebook\.com/plugins/)%');
            $config->set('HTML.TargetBlank', false);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('Attr.EnableID', true);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
            $config->set('CSS.AllowTricky', true);
            $config->set('HTML.DefinitionID', 'landing-html-widget');
            $config->set('HTML.DefinitionRev', 1);
            if ($def = $config->maybeGetRawHTMLDefinition()) {
                $def->addAttribute('iframe', 'allowfullscreen', 'Bool');
                $def->addAttribute('iframe', 'allow', 'Text');
                $def->addAttribute('iframe', 'loading', 'Enum#lazy,eager');
            }
            $this->code = new \HTMLPurifier($config);
        }

        return $this->code->purify($html);
    }

    /** Page theme: colour overrides, fonts and button shape for one page. */
    private function theme(array $theme): array
    {
        $colors = [];
        foreach (is_array($theme['colors'] ?? null) ? $theme['colors'] : [] as $key => $value) {
            if (is_string($key) && preg_match('/^[a-z][a-z0-9-]{0,30}$/', $key) && is_string($value) && $value !== '' && $this->safeCssValue($value)) {
                $colors[$key] = $value;
            }
        }
        $font = fn ($value) => is_string($value) && preg_match('/^[A-Za-z0-9 ]{2,60}$/', $value) ? $value : '';
        $css = fn ($value) => is_scalar($value) && $this->safeCssValue((string) $value) ? (string) $value : '';

        return [
            'colors' => array_slice($colors, 0, 24, true),
            'fonts' => ['heading' => $font($theme['fonts']['heading'] ?? ''), 'body' => $font($theme['fonts']['body'] ?? '')],
            'buttonRadius' => $css($theme['buttonRadius'] ?? ''),
            'buttonColor' => $css($theme['buttonColor'] ?? ''),
            'headingWeight' => $css($theme['headingWeight'] ?? ''),
        ];
    }

    /** Page settings; scripts are kept only for users allowed to manage them. */
    public function settings(mixed $settings, array $previous, bool $canScripts): array
    {
        $settings = is_array($settings) ? $settings : [];
        $text = fn ($value, $limit = 255) => is_string($value) ? Str::limit(trim(strip_tags($value)), $limit, '') : '';
        $bool = fn ($value, $default = false) => is_bool($value) ? $value : (is_numeric($value) ? (bool) $value : $default);
        $seo = is_array($settings['seo'] ?? null) ? $settings['seo'] : [];
        $tracking = is_array($settings['tracking'] ?? null) ? $settings['tracking'] : [];
        $breakpoints = is_array($settings['breakpoints'] ?? null) ? $settings['breakpoints'] : [];
        $background = is_array($settings['background'] ?? null) ? $settings['background'] : [];

        $clean = [
            'seo' => [
                'title' => $text($seo['title'] ?? '', 200),
                'description' => $text($seo['description'] ?? '', 500),
                'keywords' => $text($seo['keywords'] ?? '', 300),
                'canonical' => $this->url($seo['canonical'] ?? ''),
                'ogTitle' => $text($seo['ogTitle'] ?? '', 200),
                'ogDescription' => $text($seo['ogDescription'] ?? '', 500),
                'ogImage' => $this->url($seo['ogImage'] ?? ''),
                'index' => $bool($seo['index'] ?? true, true),
                'follow' => $bool($seo['follow'] ?? true, true),
            ],
            'showStoreHeader' => $bool($settings['showStoreHeader'] ?? false),
            'showStoreFooter' => $bool($settings['showStoreFooter'] ?? false),
            'contentWidth' => max(600, min(2400, (int) ($settings['contentWidth'] ?? 1200))),
            'background' => [
                'color' => $this->safeCssValue((string) ($background['color'] ?? '')) ? (string) ($background['color'] ?? '') : '',
                'image' => $this->url($background['image'] ?? ''),
            ],
            'customCss' => $this->css((string) ($settings['customCss'] ?? '')),
            'fonts' => array_values(array_slice(array_filter(
                is_array($settings['fonts'] ?? null) ? $settings['fonts'] : [],
                fn ($font) => is_string($font) && preg_match('/^[A-Za-z0-9 ]{2,60}$/', $font),
            ), 0, 10)),
            'customFonts' => collect(is_array($settings['customFonts'] ?? null) ? $settings['customFonts'] : [])
                ->filter(fn ($font) => is_array($font) && preg_match('/^[A-Za-z0-9 _-]{2,60}$/', (string) ($font['family'] ?? '')) && $this->url($font['url'] ?? ''))
                ->map(fn ($font) => ['family' => $font['family'], 'url' => $this->url($font['url'])])
                ->take(5)->values()->all(),
            'breakpoints' => [
                'laptop' => max(900, min(1920, (int) ($breakpoints['laptop'] ?? 1366))),
                'tablet' => max(600, min(1366, (int) ($breakpoints['tablet'] ?? 1024))),
                'mobileLandscape' => max(480, min(1024, (int) ($breakpoints['mobileLandscape'] ?? 767))),
                'mobile' => max(320, min(767, (int) ($breakpoints['mobile'] ?? 480))),
            ],
            'theme' => $this->theme(is_array($settings['theme'] ?? null) ? $settings['theme'] : []),
            'business' => [
                'name' => $text($settings['business']['name'] ?? '', 150),
                'logo' => $this->url($settings['business']['logo'] ?? ''),
                'phone' => preg_replace('/[^+0-9()\s.\-]/', '', $text($settings['business']['phone'] ?? '', 30)),
                'whatsapp' => preg_replace('/[^+0-9()\s.\-]/', '', $text($settings['business']['whatsapp'] ?? '', 30)),
                'email' => filter_var($settings['business']['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '',
                'address' => $text($settings['business']['address'] ?? '', 500),
                'facebook' => $this->url($settings['business']['facebook'] ?? ''),
            ],
            'tracking' => [
                'fbPixelId' => preg_match('/^\d{5,20}$/', (string) ($tracking['fbPixelId'] ?? '')) ? (string) $tracking['fbPixelId'] : '',
                'gaId' => preg_match('/^G-[A-Z0-9]{4,20}$/', (string) ($tracking['gaId'] ?? '')) ? (string) $tracking['gaId'] : '',
                'gtmId' => preg_match('/^GTM-[A-Z0-9]{4,12}$/', (string) ($tracking['gtmId'] ?? '')) ? (string) $tracking['gtmId'] : '',
            ],
        ];

        // Raw scripts run on the public page, so only trusted admins may change them.
        foreach (['customJs', 'headScripts', 'bodyScripts'] as $key) {
            $clean[$key] = $canScripts
                ? Str::limit((string) ($settings[$key] ?? ''), 50_000, '')
                : (string) ($previous[$key] ?? '');
        }

        return $clean;
    }
}
