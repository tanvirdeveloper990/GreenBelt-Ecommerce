<?php

namespace App\Services\LandingPages;

use Illuminate\Support\Str;

/**
 * Section recipes for the built-in templates. Every recipe returns ordinary builder nodes
 * (sections, containers, widgets), so templates stay 100% editable in the visual editor.
 * Colours use the page theme variables (var(--lp-color-*)), so Quick Customize can recolour
 * a whole page without touching its layout. Nodes tagged with props.qk are the fields that
 * Quick Customize edits (headline, CTA text, hero image …).
 */
class TemplateKit
{
    /** Verified Unsplash photos (checked to load and to match their category). */
    private const PHOTOS = [
        1 => '1555041469-a586c61ea9bc', 2 => '1586023492125-27b2c045efd7', 3 => '1493663284031-b7e3aefcae8e', 4 => '1567016432779-094069958ea5', 5 => '1540574163026-643ea20ade25', 6 => '1550254478-ead40cc54513',
        7 => '1484101403633-562f891dc89a', 8 => '1616486338812-3dadae4b4ace', 9 => '1618221195710-dd6b41faaea6', 10 => '1618220179428-22790b461013', 11 => '1598300042247-d088f8ab3a91', 12 => '1616594039964-ae9021a400a0',
        13 => '1505693416388-ac5ce068fe85', 14 => '1522771739844-6a9f6d5f14af', 15 => '1540518614846-7eded433c457', 16 => '1631049307264-da0ec9d70304', 17 => '1595526114035-0d45ed16cfbf', 18 => '1617325247661-675ab4b64ae2',
        19 => '1560185007-cde436f6a4d0', 21 => '1617806118233-18e1de247200', 22 => '1615066390971-03e4e1c36ddf', 24 => '1556228453-efd6c1ff04f6',
        25 => '1604578762246-41134e37f9cc', 26 => '1595515106969-1ce29566ff1c', 27 => '1617104678098-de229db51175', 29 => '1497366216548-37526070297c', 30 => '1497366811353-6870744d04b2',
        31 => '1518455027359-f3f8164ba6bd', 32 => '1580480055273-228ff5388ef8', 33 => '1592078615290-033ee584e267', 34 => '1593062096033-9a26b09da705', 35 => '1541558869434-2840d308329a', 36 => '1503602642458-232111445657',
        37 => '1538688525198-9b88f6f53126', 38 => '1532372320572-cda25653a26d', 39 => '1581539250439-c96689b516dd', 40 => '1567538096630-e0c55bd6374c', 41 => '1600121848594-d8644e57abab', 42 => '1611486212557-88be5ff6f941',
        43 => '1588854337236-6889d631faa8', 44 => '1513694203232-719a280e022f', 45 => '1507089947368-19c1da9775ae', 46 => '1513506003901-1e6a229e2d15', 47 => '1594026112284-02bb6f3352fe', 48 => '1600210492486-724fe5c67fb0',
        49 => '1600607687939-ce8a6c25118c', 51 => '1519710164239-da123dc03ef4', 52 => '1534349762230-e0cadf78f5da', 53 => '1558997519-83ea9252edf8', 54 => '1595428774223-ef52624120d2',
        56 => '1556020685-ae41abfc9365', 57 => '1631679706909-1844bbd07221', 60 => '1511707171634-5f897ff02aa9',
        61 => '1505740420928-5e560c06d30e', 62 => '1546868871-7041f2a55e12', 63 => '1496181133206-80ce9b88a853', 64 => '1593642632823-8f785ba67e45', 65 => '1606220588913-b3aacb4d2f46', 66 => '1610945265064-0e34e5519bbf',
        67 => '1572569511254-d8f925fe2cbb', 68 => '1468495244123-6c6c332eeece', 69 => '1483985988355-763728e1935b', 70 => '1490481651871-ab68de25d43d', 71 => '1445205170230-053b83016050', 72 => '1515886657613-9f3515b0c78f',
        73 => '1529139574466-a303027c1d8b', 74 => '1434389677669-e08b4cac3105', 75 => '1441986300917-64674bd600d8', 76 => '1509631179647-0177331693ae', 77 => '1522335789203-aabd1fc54bc9', 78 => '1512290923902-8a9f81dc236c',
        79 => '1556228578-8c89e6adf883', 80 => '1571781926291-c477ebfd024b', 81 => '1596462502278-27bfdc403348', 82 => '1608248543803-ba4f8c70ae0b', 83 => '1570172619644-dfd03ed5d881', 84 => '1620916566398-39f1143ab7be',
        85 => '1523170335258-f5ed11844a49', 86 => '1524592094714-0f0654e20314', 87 => '1522312346375-d1a52e2b99b3', 88 => '1587836374828-4dbafa94cf0e', 89 => '1523275335684-37898b6baf30', 90 => '1508685096489-7aacd43bd3b1',
        91 => '1547996160-81dfa63595aa', 92 => '1542291026-7eec264c27ff', 93 => '1549298916-b41d501d3772', 94 => '1606107557195-0e29a4b5b4aa', 95 => '1595950653106-6c9ebd614d3a', 96 => '1460353581641-37baddab0fa2',
        97 => '1600185365483-26d7a4cc7519', 98 => '1608231387042-66d1773070a5', 99 => '1614252235316-8c857d38b5f4', 100 => '1542838132-92c53300491e', 101 => '1506617420156-8e4536971650', 102 => '1610832958506-aa56368176cf',
        103 => '1488459716781-31db52582fe9', 104 => '1498837167922-ddd27525d352', 105 => '1543168256-418811576931', 106 => '1606787366850-de6330128bfc', 107 => '1515488042361-ee00e0ddd4e4', 108 => '1519689680058-324335c77eba',
        109 => '1522771930-78848d9293e8', 110 => '1555252333-9f8e92e65df9', 111 => '1544126592-807ade215a0b', 112 => '1596870230751-ebdfce98ec42', 114 => '1556911220-bff31c812dba',
        115 => '1626806787461-102c1bfaaea1', 116 => '1585515320310-259814833e62', 117 => '1574269909862-7e1d70bb8078', 118 => '1586208958839-06c17cacdf08', 119 => '1571175443880-49e1d25b2bc5', 120 => '1570222094114-d054a817e56b',
        122 => '1515562141207-7a88fb7ce338', 123 => '1605100804763-247f67b3557e', 124 => '1599643478518-a784e5dc4c8f', 125 => '1602751584552-8ba73aad10e1', 126 => '1611591437281-460bfbe1220a',
        127 => '1617038220319-276d3cfab638', 128 => '1535632066927-ab7c9ab60908', 129 => '1517836357463-d25dfeac3438', 130 => '1534438327276-14e5300c3a48', 131 => '1571019613454-1cb2f99b2d8b', 132 => '1599058917212-d750089bc07e',
        133 => '1583454110551-21f2fa2afe61', 134 => '1517963879433-6ad2b056d712', 135 => '1576678927484-cc907957088c', 136 => '1553062407-98eeb64c6a62', 137 => '1548036328-c9fa89d128fa', 138 => '1584917865442-de89df76afd3',
        139 => '1590874103328-eac38a683ce7', 140 => '1622560480605-d83c853bc5c3', 141 => '1547949003-9792a18a2601', 142 => '1491637639811-60e2756cc1c7', 143 => '1607083206869-4c7672e72a8a', 144 => '1607082348824-0a96f2a4b9da',
        145 => '1607082349566-187342175e2f', 146 => '1472851294608-062f824d29cc', 147 => '1556742049-0cfed4f6a45d',
    ];

    public const ZERO = ['paddingTop' => '0', 'paddingRight' => '0', 'paddingBottom' => '0', 'paddingLeft' => '0'];

    public function img(int $n, int $w = 1200, ?int $h = null): string
    {
        $id = self::PHOTOS[$n] ?? self::PHOTOS[1];

        return "https://images.unsplash.com/photo-{$id}?w={$w}".($h ? "&h={$h}&fit=crop" : '').'&q=80&auto=format';
    }

    // ---- primitives ------------------------------------------------------------------

    public function node(string $type, array $props = [], array $desktop = [], ?array $children = null, array $extra = []): array
    {
        $style = ['desktop' => $desktop] + ($extra['style'] ?? []);
        if (isset($extra['qk'])) {
            $props['qk'] = $extra['qk'];
        }
        $node = ['id' => 'n_'.Str::lower(Str::random(10)), 'type' => $type, 'props' => $props, 'style' => array_filter($style), 'advanced' => $extra['advanced'] ?? []];
        if (isset($extra['name'])) {
            $node['name'] = $extra['name'];
        }
        if (in_array($type, ['section', 'container'], true)) {
            $node['children'] = array_values(array_filter($children ?? []));
        }

        return $node;
    }

    /** Section role by name: lets the smart generator and section toggles find each part of a page. */
    public const ROLES = [
        'Announcement bar' => 'announcement', 'Header' => 'header', 'Footer' => 'footer', 'Sticky order & WhatsApp' => 'sticky',
        'Hero' => 'hero', 'Product hero' => 'hero', 'Campaign hero' => 'hero', 'Brand statement' => 'statement',
        'Collection' => 'showcase', 'Wood types' => 'showcase', 'Story' => 'story', 'Before / after' => 'story',
        'Features' => 'features', 'Routine' => 'features', 'Stats' => 'stats', 'Specifications' => 'specs', 'Dimensions' => 'specs',
        'Size guide' => 'specs', 'Gallery' => 'gallery', 'Special offer' => 'offer', 'Discount banner' => 'offer', 'Discount tiers' => 'offer',
        'Packages' => 'packages', 'Testimonials' => 'testimonials', 'Customer quote' => 'quote', 'FAQ' => 'faq', 'Delivery & trust' => 'trust',
        'Store products' => 'products', 'Product details' => 'details', 'Newsletter' => 'newsletter', 'Order form' => 'order', 'Corporate quote' => 'lead', 'Comparison' => 'comparison', 'Bundle' => 'bundle',
    ];

    public function section(array $children, array $style = [], array $extra = [], bool $boxed = true): array
    {
        return $this->node('section', ['tag' => 'section', 'boxed' => $boxed, 'contentWidth' => '', 'role' => self::ROLES[$extra['name'] ?? ''] ?? 'content'], $style + [
            'display' => 'flex', 'flexDirection' => 'column', 'gap' => '28px',
            'paddingTop' => '96px', 'paddingBottom' => '96px', 'paddingLeft' => '24px', 'paddingRight' => '24px',
        ], $children, ['style' => array_replace_recursive($this->sectionResponsive($style), $extra['style'] ?? [])] + $extra);
    }

    /** Smaller vertical padding on tablet / mobile, scaled from the desktop value (0 stays 0). */
    private function sectionResponsive(array $style): array
    {
        $top = (int) ($style['paddingTop'] ?? 96);
        $bottom = (int) ($style['paddingBottom'] ?? 96);
        $side = (int) ($style['paddingLeft'] ?? 24);
        $scale = fn (int $value, float $factor) => $value === 0 ? '0' : max(32, (int) round($value * $factor)).'px';

        return [
            'tablet' => ['paddingTop' => $scale($top, .78), 'paddingBottom' => $scale($bottom, .78)],
            'mobile' => ['paddingTop' => $scale($top, .6), 'paddingBottom' => $scale($bottom, .6)] + ($side === 0 ? [] : ['paddingLeft' => '16px', 'paddingRight' => '16px']),
        ];
    }

    public function box(array $children, array $style = [], array $extra = []): array
    {
        return $this->node('container', ['tag' => 'div', 'boxed' => false], $style + ['display' => 'flex', 'flexDirection' => 'column', 'gap' => '16px'] + self::ZERO, $children, $extra);
    }

    public function row(array $children, array $style = [], array $extra = []): array
    {
        return $this->box($children, $style + ['flexDirection' => 'row', 'flexWrap' => 'wrap', 'gap' => '56px', 'alignItems' => 'center'], $extra + ['style' => ['tablet' => ['gap' => '36px']]]);
    }

    public function col(array $children, array $style = []): array
    {
        return $this->box($children, $style + ['flexBasis' => '0', 'flexGrow' => '1', 'minWidth' => '300px'], ['style' => ['mobile' => ['minWidth' => '100%']]]);
    }

    public function grid(array $children, int $desktop, int $tablet = 2, int $mobile = 1, array $style = []): array
    {
        return $this->box($children, $style + ['display' => 'grid', 'gridColumns' => (string) $desktop, 'gap' => '24px'], ['style' => ['tablet' => ['gridColumns' => (string) $tablet], 'mobile' => ['gridColumns' => (string) $mobile, 'gap' => '16px']]]);
    }

    public function h(string $text, string $tag = 'h2', array $style = [], array $sizes = [], ?string $qk = null): array
    {
        $sizes += ['h1' => ['56px', '44px', '32px'], 'h2' => ['42px', '34px', '27px'], 'h3' => ['26px', '22px', '20px'], 'h4' => ['20px', '19px', '18px'], 'p' => ['16px', '16px', '15px']][$tag] ?? ['20px', '19px', '18px'];

        return $this->node('heading', array_filter(['text' => $text, 'tag' => $tag, 'link' => '', 'qk' => $qk], fn ($v) => $v !== null), $style + ['fontSize' => $sizes[0], 'lineHeight' => $tag === 'h1' ? '1.12' : '1.2'], null, ['style' => ['tablet' => ['fontSize' => $sizes[1]], 'mobile' => ['fontSize' => $sizes[2]]]]);
    }

    public function eyebrow(string $text, array $style = []): array
    {
        return $this->node('heading', ['text' => $text, 'tag' => 'p', 'link' => ''], $style + ['fontFamily' => 'Montserrat', 'fontSize' => '12px', 'fontWeight' => '700', 'letterSpacing' => '0.22em', 'textTransform' => 'uppercase', 'color' => 'var(--lp-color-primary)']);
    }

    public function p(string $text, array $style = [], ?string $qk = null): array
    {
        return $this->node('text', array_filter(['html' => '<p>'.e($text).'</p>', 'qk' => $qk]), $style + ['fontSize' => '17px', 'lineHeight' => '1.75', 'color' => 'var(--lp-color-muted)'], null, ['style' => ['mobile' => ['fontSize' => '15.5px']]]);
    }

    public function button(string $text, string $link = '#order', string $variant = 'primary', array $style = [], ?string $qk = 'ctaPrimary', string $icon = 'arrow-right'): array
    {
        return $this->node('button', array_filter(['text' => $text, 'link' => $link, 'newTab' => false, 'variant' => $variant, 'size' => 'lg', 'fullWidth' => false, 'icon' => $icon, 'iconPosition' => 'after', 'qk' => $qk], fn ($v) => $v !== null), $style, null, ['style' => ['mobile' => ['paddingTop' => '14px', 'paddingBottom' => '14px', 'paddingLeft' => '24px', 'paddingRight' => '24px', 'fontSize' => '16px']]]);
    }

    public function image(string $src, array $style = [], ?string $qk = null, string $alt = ''): array
    {
        return $this->node('image', array_filter(['src' => $src, 'alt' => $alt, 'caption' => '', 'link' => '', 'lightbox' => false, 'qk' => $qk], fn ($v) => $v !== null), $style + ['width' => '100%']);
    }

    public function radius(string $r): array
    {
        return ['radiusTopLeft' => $r, 'radiusTopRight' => $r, 'radiusBottomRight' => $r, 'radiusBottomLeft' => $r];
    }

    public function pad(string $y, ?string $x = null): array
    {
        return ['paddingTop' => $y, 'paddingBottom' => $y, 'paddingLeft' => $x ?? $y, 'paddingRight' => $x ?? $y];
    }

    public function shadow(string $y = '18px', string $blur = '44px', string $color = 'rgba(15,23,42,.08)'): array
    {
        return ['shadowX' => '0', 'shadowY' => $y, 'shadowBlur' => $blur, 'shadowSpread' => '-6px', 'shadowColor' => $color];
    }

    public function head(string $eyebrow, string $title, string $sub = '', string $align = 'center', bool $light = false): array
    {
        $color = $light ? '#ffffff' : 'var(--lp-color-text)';

        return $this->box(array_filter([
            $eyebrow ? $this->eyebrow($eyebrow, ['textAlign' => $align] + ($light ? ['color' => 'var(--lp-color-accent)'] : [])) : null,
            $this->h($title, 'h2', ['textAlign' => $align, 'color' => $color]),
            $sub ? $this->p($sub, ['textAlign' => $align] + ($light ? ['color' => 'rgba(255,255,255,.72)'] : [])) : null,
        ]), ['gap' => '12px', 'maxWidth' => $align === 'center' ? '720px' : '100%', 'width' => '100%', 'alignSelf' => $align === 'center' ? 'center' : 'stretch', 'marginBottom' => '20px']);
    }

    // ---- page chrome -------------------------------------------------------------------

    public function announcement(string $text, bool $marquee = false, string $bg = 'var(--lp-color-secondary)', string $color = '#ffffff'): array
    {
        return $this->section([
            $this->node('announcement', ['text' => $text, 'linkText' => '', 'link' => '', 'dismissible' => false, 'marquee' => $marquee, 'qk' => 'announcement'], ['bgType' => 'color', 'bgColor' => $bg, 'color' => $color, 'textAlign' => 'center', 'paddingTop' => '10px', 'paddingBottom' => '10px', 'paddingLeft' => '16px', 'paddingRight' => '16px', 'fontSize' => '13.5px', 'fontWeight' => '600', 'letterSpacing' => '0.02em']),
        ], self::ZERO + ['gap' => '0'], ['name' => 'Announcement bar'], false);
    }

    public function header(array $menu, string $cta = 'অর্ডার করুন', array $opts = []): array
    {
        $dark = $opts['dark'] ?? false;
        $style = ['bgType' => 'color', 'bgColor' => $dark ? 'var(--lp-color-secondary)' : '#ffffff', 'color' => $dark ? '#ffffff' : 'var(--lp-color-text)', 'paddingTop' => '16px', 'paddingBottom' => '16px', 'paddingLeft' => '24px', 'paddingRight' => '24px', 'shadowX' => '0', 'shadowY' => '1px', 'shadowBlur' => '0', 'shadowSpread' => '0', 'shadowColor' => $dark ? 'rgba(255,255,255,.08)' : 'rgba(15,23,42,.08)'];

        return $this->section([
            $this->node('site-header', ['logo' => '', 'logoWidth' => '128px', 'menu' => array_map(fn ($item) => ['label' => $item[0], 'link' => $item[1]], $menu), 'showCart' => $opts['cart'] ?? false, 'ctaText' => $cta, 'ctaLink' => '#order', 'phone' => '', 'showPhone' => $opts['phone'] ?? false, 'transparent' => false, 'sticky' => true], $style, null, ['style' => ['mobile' => ['paddingLeft' => '16px', 'paddingRight' => '16px', 'paddingTop' => '12px', 'paddingBottom' => '12px']]]),
        ], self::ZERO + ['gap' => '0', 'zIndex' => '60'], ['name' => 'Header', 'advanced' => ['sticky' => 'top']], false);
    }

    public function footer(string $about, bool $dark = true): array
    {
        return $this->section([
            $this->node('site-footer', [
                'logo' => '', 'about' => $about, 'showContact' => true, 'copyright' => '', 'social' => [],
                'columns' => [
                    ['title' => 'শপ', 'links' => [['label' => 'হোম', 'link' => '/'], ['label' => 'সব পণ্য', 'link' => '/categories'], ['label' => 'অর্ডার ট্র্যাক', 'link' => '/track-order']]],
                    ['title' => 'সহায়তা', 'links' => [['label' => 'রিটার্ন পলিসি', 'link' => '/policies/return-policy'], ['label' => 'প্রাইভেসি পলিসি', 'link' => '/policies/privacy-policy'], ['label' => 'যোগাযোগ', 'link' => '/contact']]],
                ],
            ], ['bgType' => 'color', 'bgColor' => $dark ? 'var(--lp-color-secondary)' : 'var(--lp-color-surface)', 'color' => $dark ? 'rgba(255,255,255,.72)' : 'var(--lp-color-muted)', 'paddingTop' => '72px', 'paddingBottom' => '28px', 'paddingLeft' => '24px', 'paddingRight' => '24px', 'gridColumns' => '4', 'gap' => '40px'], null, ['style' => ['tablet' => ['gridColumns' => '2'], 'mobile' => ['gridColumns' => '1', 'paddingTop' => '48px']]]),
        ], self::ZERO + ['gap' => '0'], ['name' => 'Footer'], false);
    }

    public function sticky(string $text = 'এখনই অর্ডার করুন'): array
    {
        return $this->section([
            $this->node('sticky-buy', ['productId' => 0, 'text' => $text, 'action' => 'scroll', 'target' => '#order', 'showPrice' => true, 'showOn' => 'mobile', 'showAfter' => 500, 'qk' => 'ctaPrimary']),
            $this->node('whatsapp', ['phone' => '', 'message' => 'আসসালামু আলাইকুম, আমি অর্ডার করতে চাই।', 'position' => 'right', 'label' => '']),
        ], self::ZERO + ['gap' => '0'], ['name' => 'Sticky order & WhatsApp'], false);
    }

    // ---- heroes ------------------------------------------------------------------------

    /** Full-bleed photo with overlay; text left or centred. */
    public function heroImage(array $c): array
    {
        $align = $c['align'] ?? 'left';
        $center = $align === 'center';
        $text = $this->box(array_filter([
            $this->eyebrow($c['eyebrow'], ['color' => 'var(--lp-color-accent)', 'textAlign' => $align]),
            $this->h($c['title'], 'h1', ['color' => '#ffffff', 'textAlign' => $align], $c['sizes'] ?? ['64px', '48px', '34px'], 'headline'),
            $this->p($c['sub'], ['color' => 'rgba(255,255,255,.82)', 'fontSize' => '19px', 'textAlign' => $align], 'subheadline'),
            $this->box([
                $this->button($c['cta'], '#order', 'primary'),
                isset($c['cta2']) ? $this->button($c['cta2'], $c['cta2Link'] ?? '#collection', 'outline', ['color' => '#ffffff', 'borderColor' => 'rgba(255,255,255,.7)'], 'ctaSecondary', '') : null,
            ], ['flexDirection' => 'row', 'flexWrap' => 'wrap', 'gap' => '14px', 'justifyContent' => $center ? 'center' : 'flex-start', 'marginTop' => '12px']),
            isset($c['points']) ? $this->node('icon-list', ['items' => array_map(fn ($t) => ['icon' => 'circle-check', 'text' => $t], $c['points']), 'layout' => 'inline', 'qk' => 'points'], ['color' => 'rgba(255,255,255,.85)', 'iconColor' => 'var(--lp-color-accent)', 'iconSize' => '18px', 'gap' => '10px', 'fontSize' => '14.5px', 'marginTop' => '18px', 'justifyContent' => $center ? 'center' : 'flex-start']) : null,
        ]), ['gap' => '18px', 'maxWidth' => $center ? '820px' : '640px', 'alignSelf' => $center ? 'center' : 'flex-start', 'alignItems' => $center ? 'center' : 'stretch']);

        return $this->section([$text], [
            'minHeight' => $c['height'] ?? '88vh', 'justifyContent' => 'center',
            'bgType' => 'image', 'bgImage' => $c['image'], 'bgSize' => 'cover', 'bgPosition' => $c['position'] ?? 'center center', 'bgColor' => 'var(--lp-color-secondary)',
            'bgOverlayColor' => $c['overlay'] ?? 'linear-gradient(90deg, rgba(10,10,10,.78) 0%, rgba(10,10,10,.25) 100%)', 'bgOverlayOpacity' => '1',
        ], ['name' => 'Hero', 'qk' => 'heroImage', 'style' => ['tablet' => ['minHeight' => '70vh'], 'mobile' => ['minHeight' => '78vh', 'bgPosition' => $c['mobilePosition'] ?? 'center center']]]);
    }

    /** Text + large photo side by side (optional stats and floating badge). */
    public function heroSplit(array $c): array
    {
        $dark = $c['dark'] ?? false;
        $titleColor = $dark ? '#ffffff' : 'var(--lp-color-text)';
        $text = $this->col(array_filter([
            isset($c['badge']) ? $this->node('badge', ['text' => $c['badge'], 'shape' => 'pill', 'bg' => $dark ? 'rgba(255,255,255,.1)' : 'color-mix(in srgb, var(--lp-color-primary) 12%, #fff)', 'color' => $dark ? 'var(--lp-color-accent)' : 'var(--lp-color-primary)', 'qk' => 'offerText'], ['textAlign' => 'left']) : $this->eyebrow($c['eyebrow'] ?? ''),
            $this->h($c['title'], 'h1', ['color' => $titleColor], $c['sizes'] ?? ['56px', '44px', '33px'], 'headline'),
            $this->p($c['sub'], ['fontSize' => '18.5px'] + ($dark ? ['color' => 'rgba(255,255,255,.72)'] : []), 'subheadline'),
            $this->box([
                $this->button($c['cta'], '#order', 'primary'),
                isset($c['cta2']) ? $this->button($c['cta2'], $c['cta2Link'] ?? '#collection', $dark ? 'outline' : 'ghost', $dark ? ['color' => '#ffffff', 'borderColor' => 'rgba(255,255,255,.4)'] : ['color' => 'var(--lp-color-text)'], 'ctaSecondary', $dark ? '' : 'arrow-right') : null,
            ], ['flexDirection' => 'row', 'flexWrap' => 'wrap', 'gap' => '14px', 'alignItems' => 'center', 'marginTop' => '8px']),
            isset($c['stats']) ? $this->node('container', ['tag' => 'div', 'boxed' => false, 'qk' => 'claims'], ['display' => 'flex', 'flexDirection' => 'row', 'flexWrap' => 'wrap', 'gap' => '36px', 'marginTop' => '24px', 'paddingTop' => '24px', 'borderStyle' => 'solid', 'borderTopWidth' => '1px', 'borderRightWidth' => '0', 'borderBottomWidth' => '0', 'borderLeftWidth' => '0', 'borderColor' => $dark ? 'rgba(255,255,255,.12)' : 'rgba(0,0,0,.08)', 'paddingRight' => '0', 'paddingBottom' => '0', 'paddingLeft' => '0'], array_map(fn ($s) => $this->box([
                $this->h($s[0], 'p', ['fontFamily' => 'var(--lp-font-heading)', 'fontSize' => '30px', 'fontWeight' => '800', 'color' => $dark ? '#ffffff' : 'var(--lp-color-text)', 'lineHeight' => '1']),
                $this->h($s[1], 'p', ['fontSize' => '13.5px', 'fontWeight' => '500', 'color' => $dark ? 'rgba(255,255,255,.6)' : 'var(--lp-color-muted)']),
            ], ['gap' => '6px']), $c['stats'])) : null,
        ]), ['gap' => '20px']);
        $picture = $this->col([
            $this->image($c['image'], ['aspectRatio' => $c['ratio'] ?? '4 / 5', 'objectFit' => 'cover'] + $this->radius($c['radius'] ?? '24px') + $this->shadow('30px', '60px', 'rgba(15,23,42,.18)'), 'heroImage', $c['alt'] ?? ''),
        ], ['position' => 'relative']);
        $children = ($c['imageFirst'] ?? false) ? [$picture, $text] : [$text, $picture];

        return $this->section([$this->row($children, ['gap' => '72px'])], [
            'bgType' => 'color', 'bgColor' => $dark ? 'var(--lp-color-secondary)' : ($c['bg'] ?? 'var(--lp-color-surface)'), 'paddingTop' => '88px', 'paddingBottom' => '96px',
        ], ['name' => 'Hero']);
    }

    /** Headline with an editorial three-photo collage. */
    public function heroCollage(array $c): array
    {
        [$a, $b, $d] = $c['images'];
        $collage = $this->col([
            $this->box([
                $this->image($a, ['height' => '100%', 'minHeight' => '440px', 'objectFit' => 'cover', 'gridRow' => 'span 2'] + $this->radius('20px'), 'heroImage'),
                $this->image($b, ['aspectRatio' => '1 / 1', 'objectFit' => 'cover'] + $this->radius('20px')),
                $this->image($d, ['aspectRatio' => '1 / 1', 'objectFit' => 'cover'] + $this->radius('20px')),
            ], ['display' => 'grid', 'gridColumns' => '1.3fr 1fr', 'gap' => '16px'], ['style' => ['mobile' => ['gap' => '10px']]]),
        ]);
        $text = $this->col([
            $this->eyebrow($c['eyebrow']),
            $this->h($c['title'], 'h1', [], $c['sizes'] ?? ['58px', '44px', '34px'], 'headline'),
            $this->p($c['sub'], ['fontSize' => '18.5px'], 'subheadline'),
            $this->box([$this->button($c['cta'], '#order'), isset($c['cta2']) ? $this->button($c['cta2'], '#collection', 'ghost', ['color' => 'var(--lp-color-text)'], 'ctaSecondary') : null], ['flexDirection' => 'row', 'flexWrap' => 'wrap', 'gap' => '12px', 'alignItems' => 'center']),
            isset($c['points']) ? $this->node('icon-list', ['items' => array_map(fn ($t) => ['icon' => 'circle-check', 'text' => $t], $c['points']), 'layout' => 'vertical', 'qk' => 'points'], ['iconColor' => 'var(--lp-color-primary)', 'iconSize' => '19px', 'gap' => '10px', 'marginTop' => '8px']) : null,
        ], ['gap' => '20px']);

        return $this->section([$this->row([$text, $collage], ['gap' => '64px'])], ['bgType' => 'color', 'bgColor' => $c['bg'] ?? 'var(--lp-color-surface)', 'paddingTop' => '80px', 'paddingBottom' => '96px'], ['name' => 'Hero']);
    }

    /** Product hero driven by the real store product (gallery, price, variations, buttons). */
    public function heroProduct(array $c): array
    {
        return $this->section([
            $this->row([
                $this->col([$this->node('product-gallery', ['productId' => 0, 'thumbs' => 'bottom', 'zoom' => true])]),
                $this->col(array_filter([
                    $this->eyebrow($c['eyebrow']),
                    $this->node('product-title', ['productId' => 0, 'tag' => 'h1'], ['fontSize' => '42px', 'lineHeight' => '1.15'], null, ['style' => ['mobile' => ['fontSize' => '28px']]]),
                    $this->node('product-rating', ['productId' => 0, 'rating' => 4.9, 'label' => $c['rating'] ?? '(২৫০+ সন্তুষ্ট গ্রাহক)', 'starColor' => '#f5a524']),
                    $this->node('product-price', ['productId' => 0, 'showOld' => true, 'showDiscount' => true, 'currency' => '৳'], ['fontSize' => '34px', 'fontWeight' => '800', 'color' => 'var(--lp-color-primary)']),
                    $this->p($c['sub'], ['fontSize' => '16.5px'], 'subheadline'),
                    $this->node('icon-list', ['items' => array_map(fn ($t) => ['icon' => 'circle-check', 'text' => $t], $c['points']), 'layout' => 'grid', 'qk' => 'features'], ['iconColor' => 'var(--lp-color-primary)', 'iconSize' => '19px', 'gap' => '10px', 'fontWeight' => '500']),
                    $this->node('product-variations', ['productId' => 0, 'display' => 'buttons', 'label' => 'অপশন বাছাই করুন']),
                    $this->node('product-quantity', ['productId' => 0, 'label' => 'পরিমাণ']),
                    $this->box([
                        $this->node('buy-now', ['productId' => 0, 'text' => $c['cta'], 'action' => 'scroll', 'target' => '#order', 'variant' => 'primary', 'size' => 'lg', 'fullWidth' => false, 'icon' => 'arrow-right', 'iconPosition' => 'after', 'qk' => 'ctaPrimary']),
                        $this->node('add-to-cart', ['productId' => 0, 'text' => 'কার্টে যোগ করুন', 'after' => 'stay', 'variant' => 'outline', 'size' => 'lg', 'fullWidth' => false, 'icon' => 'shopping-cart', 'iconPosition' => 'before']),
                    ], ['flexDirection' => 'row', 'flexWrap' => 'wrap', 'gap' => '12px']),
                    $this->node('product-stock', ['productId' => 0, 'inText' => 'স্টকে আছে — আজই অর্ডার করুন', 'outText' => 'স্টক শেষ', 'lowText' => 'মাত্র {count}টি বাকি!', 'lowThreshold' => 10, 'showCount' => false]),
                ]), ['gap' => '16px']),
            ], ['gap' => '56px', 'alignItems' => 'flex-start']),
        ], ['bgType' => 'color', 'bgColor' => $c['bg'] ?? '#ffffff', 'paddingTop' => '64px', 'paddingBottom' => '80px'], ['name' => 'Product hero', 'advanced' => ['cssId' => 'details']]);
    }

    /** Bold campaign hero with countdown. */
    public function heroCampaign(array $c): array
    {
        return $this->section([
            $this->row([
                $this->col([
                    $this->node('badge', ['text' => $c['badge'], 'shape' => 'pill', 'bg' => 'var(--lp-color-accent)', 'color' => 'var(--lp-color-secondary)', 'qk' => 'offerText'], ['textAlign' => 'left']),
                    $this->h($c['title'], 'h1', ['color' => '#ffffff'], ['68px', '50px', '36px'], 'headline'),
                    $this->p($c['sub'], ['color' => 'rgba(255,255,255,.85)', 'fontSize' => '19px'], 'subheadline'),
                    $this->countdown($c['minutes'] ?? 2880, true, 'flex-start'),
                    $this->box([$this->button($c['cta'], '#products', 'dark'), $this->button($c['cta2'] ?? 'অর্ডার করুন', '#order', 'outline', ['color' => '#ffffff', 'borderColor' => '#ffffff'], 'ctaSecondary', '')], ['flexDirection' => 'row', 'flexWrap' => 'wrap', 'gap' => '12px']),
                ], ['gap' => '20px']),
                $this->col([$this->image($c['image'], ['aspectRatio' => '1 / 1', 'objectFit' => 'cover', 'rotate' => '2'] + $this->radius('28px') + $this->shadow('30px', '60px', 'rgba(0,0,0,.35)'), 'heroImage')]),
            ], ['gap' => '64px']),
        ], ['bgType' => 'gradient', 'bgGradientFrom' => 'var(--lp-color-primary)', 'bgGradientTo' => 'var(--lp-color-secondary)', 'bgGradientAngle' => '125', 'paddingTop' => '88px', 'paddingBottom' => '96px'], ['name' => 'Campaign hero']);
    }

    // ---- content sections --------------------------------------------------------------

    public function statement(string $eyebrow, string $quote, string $bg = '#ffffff'): array
    {
        return $this->section([
            $this->eyebrow($eyebrow, ['textAlign' => 'center']),
            $this->h($quote, 'h2', ['textAlign' => 'center', 'maxWidth' => '900px', 'marginLeft' => 'auto', 'marginRight' => 'auto', 'fontWeight' => '500', 'lineHeight' => '1.4'], ['34px', '28px', '22px']),
        ], ['bgType' => 'color', 'bgColor' => $bg, 'paddingTop' => '88px', 'paddingBottom' => '88px', 'gap' => '18px'], ['name' => 'Brand statement']);
    }

    /**
     * Collection cards. $style: overlay (text on photo), card (photo + white panel), minimal (photo + caption).
     * $items: [image, title, text, label]
     */
    public function collection(array $head, array $items, string $style = 'card', int $cols = 3, string $bg = '#ffffff'): array
    {
        $cards = array_map(function ($item) use ($style) {
            [$image, $title, $text, $label] = $item + [3 => 'অর্ডার করুন'];
            if ($style === 'overlay') {
                return $this->box([
                    $this->h($title, 'h3', ['color' => '#ffffff']),
                    $this->p($text, ['color' => 'rgba(255,255,255,.82)', 'fontSize' => '15px']),
                    $this->button($label, '#order', 'ghost', ['color' => '#ffffff', 'paddingLeft' => '0', 'fontSize' => '15px'], null),
                ], ['justifyContent' => 'flex-end', 'gap' => '8px', 'minHeight' => '440px', 'bgType' => 'image', 'bgImage' => $image, 'bgSize' => 'cover', 'bgPosition' => 'center center', 'bgOverlayColor' => 'linear-gradient(180deg, rgba(0,0,0,0) 35%, rgba(0,0,0,.78) 100%)', 'bgOverlayOpacity' => '1', 'overflow' => 'hidden', 'scale' => '1', 'transitionDuration' => '300'] + $this->pad('28px') + $this->radius('var(--lp-card-radius, 18px)'), ['style' => ['hover' => ['translateY' => '-6px'], 'mobile' => ['minHeight' => '340px']]]);
            }
            if ($style === 'minimal') {
                return $this->box([
                    $this->image($image, ['aspectRatio' => '4 / 5', 'objectFit' => 'cover', 'transitionDuration' => '400'] + $this->radius('2px')),
                    $this->h($title, 'h3', ['marginTop' => '6px'], ['22px', '20px', '19px']),
                    $this->p($text, ['fontSize' => '15px']),
                    $this->button($label, '#order', 'ghost', ['color' => 'var(--lp-color-primary)', 'paddingLeft' => '0', 'fontSize' => '15px'], null),
                ], ['gap' => '8px']);
            }

            return $this->box([
                $this->image($image, ['aspectRatio' => '4 / 3', 'objectFit' => 'cover']),
                $this->box([
                    $this->h($title, 'h3', [], ['21px', '20px', '19px']),
                    $this->p($text, ['fontSize' => '15px']),
                    $this->button($label, '#order', 'ghost', ['color' => 'var(--lp-color-primary)', 'paddingLeft' => '0', 'fontSize' => '15px'], null),
                ], ['gap' => '8px'] + $this->pad('22px', '24px')),
            ], ['gap' => '0', 'bgType' => 'color', 'bgColor' => '#ffffff', 'overflow' => 'hidden', 'transitionDuration' => '300'] + $this->radius('18px') + $this->shadow(), ['style' => ['hover' => ['translateY' => '-6px']]]);
        }, $items);

        return $this->section([$this->head(...$head), $this->grid($cards, $cols, min(2, $cols), 1)], ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'Collection', 'advanced' => ['cssId' => 'collection']]);
    }

    /** Alternating image/text rows. $rows: [image, eyebrow, title, text, bullets[]] */
    public function zigzag(array $rows, string $bg = '#ffffff', ?array $head = null): array
    {
        $blocks = [];
        foreach ($rows as $i => $r) {
            $text = $this->col(array_filter([
                $this->eyebrow($r[1]),
                $this->h($r[2], 'h2', [], ['38px', '30px', '25px']),
                $this->p($r[3]),
                ! empty($r[4]) ? $this->node('icon-list', ['items' => array_map(fn ($t) => ['icon' => 'check', 'text' => $t], $r[4]), 'layout' => 'vertical'], ['iconColor' => 'var(--lp-color-primary)', 'iconSize' => '18px', 'gap' => '12px', 'fontWeight' => '500', 'marginTop' => '6px']) : null,
            ]), ['gap' => '16px']);
            $pic = $this->col([$this->image($r[0], ['aspectRatio' => '5 / 4', 'objectFit' => 'cover'] + $this->radius('20px'))]);
            $blocks[] = $this->row($i % 2 ? [$pic, $text] : [$text, $pic], ['gap' => '72px'], $i % 2 ? ['style' => ['mobile' => ['flexDirection' => 'column-reverse']]] : []);
        }

        return $this->section(array_filter([$head ? $this->head(...$head) : null, ...$blocks]), ['bgType' => 'color', 'bgColor' => $bg, 'gap' => '80px'], ['name' => 'Story']);
    }

    /** Icon features. $variant: card | plain | outline | left | dark */
    public function features(array $head, array $items, int $cols = 3, string $variant = 'card', string $bg = '#ffffff', bool $light = false): array
    {
        $boxes = array_map(function ($i) use ($variant) {
            $base = ['iconSize' => '30px', 'iconColor' => 'var(--lp-color-primary)', 'gap' => '12px', 'textAlign' => $variant === 'left' ? 'left' : 'center'];
            $look = match ($variant) {
                'card' => ['bgType' => 'color', 'bgColor' => '#ffffff'] + $this->pad('34px', '26px') + $this->radius('18px') + $this->shadow('10px', '34px'),
                'outline' => ['borderStyle' => 'solid', 'borderWidth' => '1px', 'borderColor' => 'rgba(0,0,0,.09)'] + $this->pad('32px', '26px') + $this->radius('16px'),
                'dark' => ['bgType' => 'color', 'bgColor' => 'rgba(255,255,255,.05)', 'borderStyle' => 'solid', 'borderWidth' => '1px', 'borderColor' => 'rgba(255,255,255,.1)', 'color' => '#ffffff', 'iconColor' => 'var(--lp-color-accent)'] + $this->pad('32px', '26px') + $this->radius('16px'),
                'left' => $this->pad('8px', '0'),
                default => $this->pad('12px', '8px'),
            };

            return $this->node('icon-box', ['icon' => $i[0], 'title' => $i[1], 'text' => $i[2], 'link' => '', 'position' => $variant === 'left' ? 'left' : 'top'], $look + $base);
        }, $items);

        return $this->section([$this->head($head[0], $head[1], $head[2] ?? '', 'center', $light), $this->grid($boxes, $cols, 2, $cols > 3 ? 2 : 1)], ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'Features']);
    }

    /** Numbers band. $items: [number, suffix, label] */
    public function stats(array $items, string $bg = 'var(--lp-color-secondary)'): array
    {
        $cells = array_map(fn ($s) => $this->node('counter', ['from' => 0, 'to' => $s[0], 'duration' => 1800, 'prefix' => '', 'suffix' => $s[1], 'label' => $s[2], 'separator' => true], ['textAlign' => 'center', 'color' => 'rgba(255,255,255,.7)']), $items);

        return $this->section([$this->grid($cells, count($items), 2, 2)], ['bgType' => 'color', 'bgColor' => $bg, 'paddingTop' => '64px', 'paddingBottom' => '64px'], ['name' => 'Stats', 'advanced' => ['customCss' => 'selector .lp-counter-number{color:#fff}']]);
    }

    /** Photo + specification table + notes. */
    public function specs(array $head, string $image, array $rows, array $notes = [], string $bg = 'var(--lp-color-surface)', bool $imageRight = false): array
    {
        $table = $this->col(array_filter([
            $this->head($head[0], $head[1], $head[2] ?? '', 'left'),
            $this->node('specs', ['title' => '', 'striped' => true, 'items' => array_map(fn ($r) => ['label' => $r[0], 'value' => $r[1]], $rows), 'qk' => 'specs'], ['bgType' => 'color', 'bgColor' => '#ffffff'] + $this->radius('14px')),
            $notes ? $this->node('icon-list', ['items' => array_map(fn ($t) => ['icon' => 'info', 'text' => $t], $notes), 'layout' => 'vertical'], ['iconColor' => 'var(--lp-color-primary)', 'iconSize' => '17px', 'gap' => '8px', 'fontSize' => '14.5px', 'color' => 'var(--lp-color-muted)']) : null,
        ]), ['gap' => '18px']);
        $pic = $this->col([$this->image($image, ['aspectRatio' => '4 / 5', 'objectFit' => 'cover'] + $this->radius('22px'))]);

        return $this->section([$this->row($imageRight ? [$table, $pic] : [$pic, $table], ['gap' => '64px'])], ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'Specifications']);
    }

    /** Mosaic gallery: one large photo and four small ones. */
    public function mosaic(array $head, array $images, string $bg = '#ffffff'): array
    {
        $tiles = [];
        foreach ($images as $i => $src) {
            $tiles[] = $this->image($src, ['height' => '100%', 'minHeight' => $i === 0 ? '520px' : '250px', 'objectFit' => 'cover'] + ($i === 0 ? ['gridColumn' => 'span 2', 'gridRow' => 'span 2'] : []) + $this->radius('16px'), null, '');
        }

        return $this->section([$this->head(...$head), $this->box($tiles, ['display' => 'grid', 'gridColumns' => '4', 'gap' => '16px'], ['style' => ['tablet' => ['gridColumns' => '2'], 'mobile' => ['gridColumns' => '2', 'gap' => '10px']]])], ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'Gallery']);
    }

    /** Lightbox gallery grid. */
    public function gallery(array $head, array $images, int $cols = 4, string $bg = '#ffffff'): array
    {
        return $this->section([$this->head(...$head), $this->node('gallery', ['images' => $images, 'lightbox' => true], ['gridColumns' => (string) $cols, 'gap' => '14px'], null, ['style' => ['tablet' => ['gridColumns' => '3'], 'mobile' => ['gridColumns' => '2', 'gap' => '8px']]])], ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'Gallery']);
    }

    public function countdown(int $minutes, bool $light = false, string $justify = 'center'): array
    {
        return $this->node('countdown', ['mode' => 'evergreen', 'date' => '', 'minutes' => $minutes, 'showDays' => $minutes >= 1440, 'showHours' => true, 'showMinutes' => true, 'showSeconds' => true, 'labels' => ['days' => 'দিন', 'hours' => 'ঘণ্টা', 'minutes' => 'মিনিট', 'seconds' => 'সেকেন্ড'], 'expiredText' => 'অফারটি শেষ হয়েছে', 'boxBg' => $light ? 'rgba(255,255,255,.12)' : 'var(--lp-color-secondary)', 'numberColor' => '#ffffff', 'labelColor' => $light ? 'rgba(255,255,255,.75)' : 'rgba(255,255,255,.7)', 'qk' => 'countdown'], ['justifyContent' => $justify, 'gap' => '10px']);
    }

    /** Offer banner: photo on one side, offer + countdown on the other. */
    public function offer(array $c): array
    {
        return $this->section([
            $this->row([
                $this->col([
                    $this->node('badge', ['text' => $c['badge'], 'shape' => 'pill', 'bg' => 'var(--lp-color-accent)', 'color' => 'var(--lp-color-secondary)', 'qk' => 'offerText'], ['textAlign' => 'left']),
                    $this->h($c['title'], 'h2', ['color' => '#ffffff'], ['44px', '34px', '28px'], 'offerTitle'),
                    $this->p($c['text'], ['color' => 'rgba(255,255,255,.78)']),
                    $this->countdown($c['minutes'] ?? 720, true, 'flex-start'),
                    $this->button($c['cta'], '#order', 'primary', ['marginTop' => '8px']),
                ], ['gap' => '18px']),
                $this->col([$this->image($c['image'], ['aspectRatio' => '4 / 3', 'objectFit' => 'cover'] + $this->radius('22px'))]),
            ], ['gap' => '56px']),
        ], ['bgType' => 'color', 'bgColor' => 'var(--lp-color-secondary)'], ['name' => 'Special offer']);
    }

    /** Full-width discount strip. */
    public function strip(string $title, string $text, string $cta, string $bg = 'var(--lp-color-primary)'): array
    {
        return $this->section([
            $this->row([
                $this->col([$this->h($title, 'h2', ['color' => '#ffffff'], ['36px', '30px', '25px'], 'offerTitle'), $this->p($text, ['color' => 'rgba(255,255,255,.85)'])], ['gap' => '8px', 'minWidth' => '280px']),
                $this->button($cta, '#order', 'dark', ['flexShrink' => '0']),
            ], ['justifyContent' => 'space-between', 'gap' => '28px']),
        ], ['bgType' => 'color', 'bgColor' => $bg, 'paddingTop' => '56px', 'paddingBottom' => '56px'], ['name' => 'Discount banner']);
    }

    /** Pricing / bundle cards. $plans: [name, price, old, items[], featured] */
    public function bundles(array $head, array $plans, string $bg = 'var(--lp-color-surface)'): array
    {
        $cards = array_map(function ($plan) {
            [$name, $price, $old, $items, $featured] = $plan + [4 => false];
            $fg = $featured ? '#ffffff' : 'var(--lp-color-text)';

            return $this->box(array_filter([
                $featured ? $this->node('badge', ['text' => 'সবচেয়ে জনপ্রিয়', 'shape' => 'pill', 'bg' => 'var(--lp-color-accent)', 'color' => 'var(--lp-color-secondary)'], ['textAlign' => 'left']) : null,
                $this->h($name, 'h3', ['color' => $fg]),
                $this->box([
                    $this->h($price, 'p', ['fontFamily' => 'var(--lp-font-heading)', 'fontSize' => '40px', 'fontWeight' => '800', 'color' => $featured ? '#ffffff' : 'var(--lp-color-primary)', 'lineHeight' => '1']),
                    $this->h($old, 'p', ['fontSize' => '16px', 'textDecoration' => 'line-through', 'color' => $featured ? 'rgba(255,255,255,.55)' : 'var(--lp-color-muted)']),
                ], ['flexDirection' => 'row', 'alignItems' => 'baseline', 'gap' => '10px']),
                $this->node('icon-list', ['items' => array_map(fn ($t) => ['icon' => 'check', 'text' => $t], $items), 'layout' => 'vertical'], ['iconColor' => $featured ? 'var(--lp-color-accent)' : 'var(--lp-color-primary)', 'iconSize' => '18px', 'gap' => '11px', 'color' => $featured ? 'rgba(255,255,255,.85)' : 'var(--lp-color-text)', 'fontSize' => '15px', 'flexGrow' => '1']),
                $this->button('এই প্যাকেজ নিন', '#order', $featured ? 'primary' : 'outline', ['alignSelf' => 'stretch', 'marginTop' => '8px'], null, ''),
            ]), ['gap' => '18px', 'bgType' => 'color', 'bgColor' => $featured ? 'var(--lp-color-secondary)' : '#ffffff', 'translateY' => $featured ? '-12px' : '0'] + $this->pad('36px', '30px') + $this->radius('22px') + $this->shadow($featured ? '30px' : '10px', $featured ? '60px' : '30px', $featured ? 'rgba(0,0,0,.22)' : 'rgba(15,23,42,.06)'), ['style' => ['mobile' => ['translateY' => '0']]]);
        }, $plans);

        return $this->section([$this->head(...$head), $this->grid($cards, count($plans), 1, 1, ['alignItems' => 'stretch', 'maxWidth' => '1120px', 'width' => '100%', 'marginLeft' => 'auto', 'marginRight' => 'auto'])], ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'Packages', 'advanced' => ['cssId' => 'packages']]);
    }

    /** Testimonials. $items: [name, place, text]; $layout grid|slider */
    public function testimonials(array $head, array $items, string $layout = 'grid', string $bg = 'var(--lp-color-surface)'): array
    {
        return $this->section([
            $this->head(...$head),
            $this->node('testimonial', ['source' => 'custom', 'layout' => $layout, 'limit' => 6, 'items' => array_map(fn ($i) => ['name' => $i[0], 'role' => $i[1], 'text' => $i[2], 'avatar' => '', 'rating' => 5], $items)], ['gridColumns' => '3', 'gap' => '22px'], null, ['style' => ['tablet' => ['gridColumns' => '2'], 'mobile' => ['gridColumns' => '1']]]),
        ], ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'Testimonials', 'advanced' => ['cssId' => 'reviews']]);
    }

    /** One big quote over a photo. */
    public function quote(string $text, string $name, string $image): array
    {
        return $this->section([
            $this->box([
                $this->node('icon', ['icon' => 'quote', 'view' => 'default', 'link' => ''], ['iconSize' => '44px', 'iconColor' => 'var(--lp-color-accent)', 'textAlign' => 'center']),
                $this->h($text, 'p', ['textAlign' => 'center', 'color' => '#ffffff', 'fontFamily' => 'var(--lp-font-heading)', 'fontWeight' => '500', 'lineHeight' => '1.5'], ['30px', '25px', '20px']),
                $this->node('star-rating', ['rating' => 5, 'max' => 5, 'label' => '', 'starColor' => '#f5a524', 'starSize' => '18px'], ['justifyContent' => 'center']),
                $this->h($name, 'p', ['textAlign' => 'center', 'color' => 'rgba(255,255,255,.75)', 'fontWeight' => '600', 'letterSpacing' => '0.06em']),
            ], ['gap' => '20px', 'maxWidth' => '860px', 'alignSelf' => 'center', 'alignItems' => 'center']),
        ], ['bgType' => 'image', 'bgImage' => $image, 'bgSize' => 'cover', 'bgPosition' => 'center center', 'bgAttachment' => 'fixed', 'bgOverlayColor' => 'rgba(10,10,10,.68)', 'bgOverlayOpacity' => '1', 'paddingTop' => '120px', 'paddingBottom' => '120px'], ['name' => 'Customer quote', 'style' => ['mobile' => ['bgAttachment' => 'scroll', 'paddingTop' => '72px', 'paddingBottom' => '72px']]]);
    }

    /** FAQ, either centred or split (title left). $items: [question, answer] */
    public function faq(array $items, string $layout = 'center', string $bg = '#ffffff'): array
    {
        $accordion = $this->node('faq', ['source' => 'custom', 'openFirst' => true, 'multiple' => false, 'icon' => 'plus', 'schema' => true, 'items' => array_map(fn ($i) => ['title' => $i[0], 'html' => '<p>'.e($i[1]).'</p>'], $items)], ['width' => '100%']);
        $title = ['FAQ', 'সচরাচর জিজ্ঞাসা', 'আরও কিছু জানার থাকলে আমাদের হোয়াটসঅ্যাপে মেসেজ দিন, আমরা দ্রুত উত্তর দেবো।'];
        $children = $layout === 'split'
            ? [$this->row([$this->col([$this->head($title[0], $title[1], $title[2], 'left')], ['flexGrow' => '0.8', 'alignSelf' => 'flex-start']), $this->col([$accordion], ['flexGrow' => '1.2'])], ['alignItems' => 'flex-start'])]
            : [$this->head(...$title), $this->box([$accordion], ['maxWidth' => '820px', 'width' => '100%', 'alignSelf' => 'center'])];

        return $this->section($children, ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'FAQ', 'advanced' => ['cssId' => 'faq']]);
    }

    /** Trust & delivery badges row. $items: [icon, title, text] */
    public function trust(array $items, string $bg = '#ffffff', bool $bordered = true): array
    {
        $cells = array_map(fn ($i) => $this->node('icon-box', ['icon' => $i[0], 'title' => $i[1], 'text' => $i[2], 'link' => '', 'position' => 'left', 'qk' => 'trust'], ['textAlign' => 'left', 'iconSize' => '28px', 'iconColor' => 'var(--lp-color-primary)', 'gap' => '14px'] + ($bordered ? ['borderStyle' => 'solid', 'borderWidth' => '1px', 'borderColor' => 'rgba(0,0,0,.07)', 'bgType' => 'color', 'bgColor' => '#ffffff'] + $this->pad('22px', '22px') + $this->radius('14px') : [])), $items);

        return $this->section([$this->grid($cells, count($items), 2, 1)], ['bgType' => 'color', 'bgColor' => $bg, 'paddingTop' => '48px', 'paddingBottom' => '48px'], ['name' => 'Delivery & trust']);
    }

    /** Real store products. */
    public function products(array $head, string $source = 'latest', string $layout = 'grid', string $bg = '#ffffff', int $limit = 8): array
    {
        return $this->section([$this->head(...$head), $this->node('product-collection', ['source' => $source, 'categoryId' => 0, 'productIds' => [], 'productId' => 0, 'limit' => $limit, 'layout' => $layout, 'showPrice' => true, 'showButton' => true, 'buttonText' => 'অর্ডার করুন', 'buttonAction' => 'checkout', 'title' => ''], ['gridColumns' => '4', 'gap' => '22px'], null, ['style' => ['tablet' => ['gridColumns' => '3'], 'mobile' => ['gridColumns' => '2', 'gap' => '12px']]])], ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'Store products', 'advanced' => ['cssId' => 'products']]);
    }

    /** Product description + specs tabs (live product). */
    public function productDetails(array $head, array $specs, string $bg = '#ffffff'): array
    {
        return $this->section([$this->head(...$head), $this->node('product-tabs', ['productId' => 0, 'showDescription' => true, 'showSpecs' => true, 'showReviews' => false, 'specs' => array_map(fn ($r) => ['label' => $r[0], 'value' => $r[1]], $specs), 'descriptionTitle' => 'বিস্তারিত', 'specsTitle' => 'স্পেসিফিকেশন', 'reviewsTitle' => 'রিভিউ'], ['maxWidth' => '920px', 'width' => '100%', 'alignSelf' => 'center'])], ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'Product details', 'advanced' => ['cssId' => 'details']]);
    }

    /** Before/after comparison. */
    public function beforeAfter(array $head, string $before, string $after, string $bg = '#ffffff'): array
    {
        return $this->section([$this->head(...$head), $this->node('before-after', ['before' => $before, 'after' => $after, 'beforeLabel' => 'আগে', 'afterLabel' => 'পরে', 'start' => 50], ['aspectRatio' => '16 / 9', 'width' => '100%', 'maxWidth' => '960px', 'alignSelf' => 'center'] + $this->radius('20px'), null, ['style' => ['mobile' => ['aspectRatio' => '4 / 3']]])], ['bgType' => 'color', 'bgColor' => $bg], ['name' => 'Before / after']);
    }

    public function newsletter(string $title, string $bg = 'var(--lp-color-surface)'): array
    {
        return $this->section([
            $this->h($title, 'h2', ['textAlign' => 'center'], ['32px', '28px', '23px']),
            $this->node('form', ['formType' => 'newsletter', 'title' => '', 'showName' => false, 'showEmail' => true, 'showPhone' => false, 'showMessage' => false, 'nameLabel' => '', 'emailLabel' => 'ইমেইল', 'phoneLabel' => '', 'messageLabel' => '', 'buttonText' => 'সাবস্ক্রাইব করুন', 'layout' => 'inline'], ['maxWidth' => '620px', 'width' => '100%', 'alignSelf' => 'center']),
        ], ['bgType' => 'color', 'bgColor' => $bg, 'paddingTop' => '72px', 'paddingBottom' => '72px', 'gap' => '20px'], ['name' => 'Newsletter']);
    }

    /** Order section connected to the real checkout. Optional photo background. */
    public function order(string $title, string $sub, string $bg = 'var(--lp-color-surface)', ?string $image = null): array
    {
        $style = ['bgType' => 'color', 'bgColor' => $bg];
        if ($image) {
            $style = ['bgType' => 'image', 'bgImage' => $image, 'bgSize' => 'cover', 'bgPosition' => 'center center', 'bgColor' => 'var(--lp-color-secondary)', 'bgOverlayColor' => 'rgba(10,10,10,.72)', 'bgOverlayOpacity' => '1'];
        }

        return $this->section([
            $this->box([
                $this->eyebrow('ORDER NOW', ['textAlign' => 'center'] + ($image ? ['color' => 'var(--lp-color-accent)'] : [])),
                $this->h($title, 'h2', ['textAlign' => 'center'] + ($image ? ['color' => '#ffffff'] : []), [], 'orderTitle'),
                $this->p($sub, ['textAlign' => 'center'] + ($image ? ['color' => 'rgba(255,255,255,.75)'] : [])),
            ], ['gap' => '10px', 'maxWidth' => '720px', 'alignSelf' => 'center']),
            $this->node('order-form', ['productId' => 0, 'productIds' => [], 'title' => '', 'subtitle' => '', 'showVariations' => true, 'showQuantity' => true, 'showEmail' => false, 'showNote' => true, 'showCoupon' => true, 'payment' => 'both', 'nameLabel' => 'আপনার নাম', 'phoneLabel' => 'মোবাইল নম্বর', 'addressLabel' => 'সম্পূর্ণ ঠিকানা', 'buttonText' => 'অর্ডার কনফার্ম করুন', 'layout' => 'split'], ['bgType' => 'color', 'bgColor' => '#ffffff', 'maxWidth' => '1040px', 'width' => '100%', 'alignSelf' => 'center'] + $this->pad('32px') + $this->radius('22px') + $this->shadow('24px', '60px', 'rgba(15,23,42,.14)'), null, ['style' => ['mobile' => $this->pad('18px', '14px')]]),
        ], $style + ['gap' => '32px'], ['name' => 'Order form', 'advanced' => ['cssId' => 'order']]);
    }
}
