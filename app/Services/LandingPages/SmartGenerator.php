<?php

namespace App\Services\LandingPages;

use App\Models\LandingBundle;
use App\Models\LandingPage;
use App\Models\LandingPageTemplate;
use Illuminate\Support\Str;

/**
 * Builds a complete landing page from a template + real product/store data + chosen copy.
 *
 * Honesty rules: sections whose claims cannot be backed by data are rewritten from the facts
 * or removed — invented stats, sample testimonials, generic per-visitor countdowns, made-up
 * package prices and lifestyle collections with invented model names never reach a generated page.
 */
class SmartGenerator
{
    public const TOGGLEABLE = ['announcement', 'hero', 'showcase', 'story', 'features', 'gallery', 'specs', 'details', 'comparison', 'testimonials', 'faq', 'trust', 'offer', 'products', 'bundle', 'order', 'newsletter', 'sticky', 'footer'];

    private array $products = [];

    private array $store = [];

    private array $content = [];

    private array $options = [];

    public function __construct(private ProductFacts $facts, private ContentWriter $writer) {}

    /**
     * @param  array  $input  validated wizard input
     */
    public function generate(array $input, int $userId): LandingPage
    {
        if (! empty($input['generation_key']) && ($existing = LandingPage::where('generation_key', $input['generation_key'])->first())) {
            return $existing; // double click / retry: never create a second page
        }
        $template = LandingPageTemplate::where('kind', 'page')->findOrFail($input['template_id']);
        $this->products = $this->facts->products($input['product_ids'] ?? []);
        $this->store = $this->facts->store();
        $mode = $input['mode'] ?? 'single';
        $this->content = array_replace($this->writer->rule($this->products, $this->store, $mode), array_filter($input['content'] ?? [], fn ($v) => $v !== null && $v !== '' && $v !== []));
        $this->options = $input + ['sections' => []];
        $sanitizer = app(Sanitizer::class);

        $root = $this->transform($template->content['root'] ?? [], $mode);
        $content = $sanitizer->content(['root' => $root]);

        $settings = PageDefaults::settings($template->settings ?? []);
        if (! empty($input['style']) && ($preset = StylePresets::all()[$input['style']] ?? null)) {
            $settings['theme'] = $preset['theme'];
        }
        $settings['business'] = array_replace($settings['business'] ?? [], array_intersect_key($input['business'] ?? [], array_flip(['name', 'logo', 'phone', 'whatsapp', 'email', 'address', 'facebook'])));
        $first = $this->products[0] ?? null;
        $seo = $input['seo'] ?? [];
        $settings['seo'] = array_replace($settings['seo'], [
            'title' => $seo['title'] ?? $this->content['seo']['title'] ?? $input['title'],
            'description' => $seo['description'] ?? $this->content['seo']['description'] ?? '',
            'ogTitle' => $seo['og_title'] ?? $this->content['seo']['og_title'] ?? '',
            'ogDescription' => $seo['og_description'] ?? $this->content['seo']['og_description'] ?? '',
            'ogImage' => $seo['og_image'] ?? ($first['images'][0] ?? ''),
            'index' => true, 'follow' => true,
        ]);
        $settings = PageDefaults::settings($sanitizer->settings($settings, [], false));

        $title = Str::limit($input['title'] ?: ($first['name'] ?? $template->name), 190, '');
        $base = Str::slug($input['slug'] ?? '') ?: (Str::slug($title) ?: 'page-'.Str::lower(Str::random(6)));
        $slug = $base;
        $i = 2;
        while (LandingPage::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return LandingPage::create([
            'title' => $title,
            'slug' => $slug,
            'status' => 'draft',
            'product_id' => $first['id'] ?? null,
            'page_type' => $mode,
            'product_ids' => array_column($this->products, 'id'),
            'draft_content' => $content,
            'settings' => $settings,
            'generation_key' => $input['generation_key'] ?? null,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);
    }

    private function enabled(string $role): bool
    {
        return ($this->options['sections'][$role] ?? true) !== false;
    }

    private function transform(array $sections, string $mode): array
    {
        $kit = new TemplateKit;
        $out = [];
        $p = $this->products[0] ?? null;
        $images = array_values(array_unique(array_merge(...array_map(fn ($x) => $x['images'], $this->products ?: [['images' => []]]))));
        $reviews = $this->store['review_count'] ?? 0;
        $hasOffer = ! empty($this->options['offer_end']) || ($p['discount_percent'] ?? 0) > 0;
        $offerDone = false;

        foreach ($sections as $section) {
            $role = $section['props']['role'] ?? 'content';
            if (in_array($role, self::TOGGLEABLE, true) && ! $this->enabled($role)) {
                continue;
            }
            switch ($role) {
                case 'stats': case 'statement': case 'quote':
                    // Numbers and quotes in templates are samples, not facts about this store.
                    if ($role === 'quote' && $reviews > 0) {
                        $out[] = $this->testimonialsSection($kit);
                    }
                    break;
                case 'packages':
                    if ($mode === 'bundle' && ($bundle = $this->bundleSection($kit))) {
                        $out[] = $bundle;
                    }
                    break;
                case 'showcase':
                    if ($mode !== 'single' && count($this->products) > 1 && $this->enabled('showcase')) {
                        $out[] = $kit->section([
                            $kit->head('COLLECTION', $mode === 'bundle' ? 'এই কম্বোতে যা থাকছে' : 'আমাদের পণ্য', ''),
                            $kit->node('product-collection', ['source' => 'manual', 'categoryId' => 0, 'productIds' => array_column($this->products, 'id'), 'productId' => 0, 'limit' => count($this->products), 'layout' => count($this->products) > 4 ? 'carousel' : 'grid', 'showPrice' => true, 'showButton' => true, 'buttonText' => 'অর্ডার করুন', 'buttonAction' => 'checkout', 'title' => ''], ['gridColumns' => (string) min(4, count($this->products)), 'gap' => '22px'], null, ['style' => ['tablet' => ['gridColumns' => '2'], 'mobile' => ['gridColumns' => '2', 'gap' => '12px']]]),
                        ], ['bgType' => 'color', 'bgColor' => '#ffffff'], ['name' => 'Collection', 'advanced' => ['cssId' => 'collection']]);
                    } elseif ($mode === 'category' && ! empty($this->options['category_id'])) {
                        $collection = $kit->products(['COLLECTION', 'এই ক্যাটাগরির পণ্য'], 'category', 'grid', '#ffffff', 12);
                        $collection['children'][1]['props']['categoryId'] = (int) $this->options['category_id'];
                        $out[] = $collection;
                    }
                    break;
                case 'story':
                    if ($s = $this->story($section, $images)) {
                        $out[] = $s;
                    }
                    break;
                case 'features':
                    if ($s = $this->features($section)) {
                        $out[] = $s;
                    }
                    break;
                case 'gallery':
                    if (count($images) >= 3) {
                        $out[] = $kit->gallery(['GALLERY', 'পণ্যের ছবি'], array_slice($images, 0, 12), min(4, count($images)), $section['style']['desktop']['bgColor'] ?? '#ffffff');
                    }
                    break;
                case 'testimonials':
                    if ($reviews > 0) {
                        $out[] = $this->testimonialsSection($kit, $section['style']['desktop']['bgColor'] ?? null);
                    }
                    break;
                case 'offer':
                    // Templates have several promo bands; a generated page gets one honest offer section.
                    if ($hasOffer && $this->enabled('offer') && ! $offerDone) {
                        $offerDone = true;
                        $out[] = $this->offerSection($section);
                    }
                    break;
                default:
                    $out[] = $this->fill($section, $role, $images);
            }
            if ($role === 'details' && $mode !== 'single' && count($this->products) > 1 && $this->enabled('comparison')) {
                $out[] = $this->comparison($kit);
            }
        }

        // Sections the template did not have but the page type needs.
        $roles = array_map(fn ($s) => $s['props']['role'] ?? '', $out);
        $insertBeforeOrder = [];
        if ($mode !== 'single' && count($this->products) > 1 && $this->enabled('comparison') && ! in_array('comparison', $roles, true) && ! empty($this->options['comparison'])) {
            $insertBeforeOrder[] = $this->comparison($kit);
        }
        if ($mode === 'bundle' && ! in_array('bundle', $roles, true) && ($bundle = $this->bundleSection($kit))) {
            $insertBeforeOrder[] = $bundle;
        }
        if (! in_array('specs', $roles, true) && ! in_array('details', $roles, true) && $p && $this->enabled('specs')) {
            $insertBeforeOrder[] = $this->fill($kit->specs(['SPECIFICATIONS', 'পণ্যের তথ্য'], $images[0] ?? $kit->img(1, 1000), []), 'specs', $images);
        }
        if ($insertBeforeOrder) {
            $at = array_search('order', $roles, true);
            array_splice($out, $at === false ? max(0, count($out) - 1) : $at, 0, $insertBeforeOrder);
        }

        return $out;
    }

    /** Fill tagged nodes (headline, CTA, specs …) with real data, recursively. */
    private function fill(array $node, string $role, array $images): array
    {
        $p = $this->products[0] ?? null;
        $c = $this->content;
        $qk = $node['props']['qk'] ?? null;
        $type = $node['type'];
        $useImages = ($this->options['use_product_images'] ?? true) && $images;

        switch ($qk) {
            case 'headline': if (! empty($c['headlines'][0])) { $node['props']['text'] = $c['headlines'][0]; } break;
            case 'subheadline': if (! empty($c['subheadlines'][0])) { $node['props']['html'] = '<p>'.e($c['subheadlines'][0]).'</p>'; } break;
            case 'ctaPrimary': if (! empty($c['cta'][0])) { $node['props']['text'] = $c['cta'][0]; } break;
            case 'announcement':
                $node['props']['text'] = trim(($c['promo'] ? $c['promo'].' · ' : '').'ক্যাশ অন ডেলিভারি · ঢাকায় ডেলিভারি ৳'.number_format($this->store['shipping_inside_dhaka']).($this->store['phone'] ? ' · কল: '.$this->store['phone'] : ''));
                break;
            case 'offerText':
                $node['props']['text'] = ($p['discount_percent'] ?? 0) ? $p['discount_percent'].'% ছাড়' : ($p['category'] ?? $node['props']['text']);
                break;
            case 'heroImage':
                if ($useImages) {
                    if ($type === 'image') {
                        $node['props']['src'] = $images[0];
                        $node['props']['alt'] = $c['alt_texts'][0] ?? ($p['name'] ?? '');
                    } else {
                        $node['style']['desktop']['bgImage'] = $images[0];
                        $node['style']['desktop']['bgType'] = 'image';
                    }
                }
                break;
            case 'points': case 'features':
                $items = $c['highlights'] ?: array_column($c['benefits'], 'title');
                if ($items) {
                    $node['props']['items'] = array_map(fn ($t) => ['icon' => 'circle-check', 'text' => $t], array_slice($items, 0, $type === 'icon-list' && $qk === 'points' ? 3 : 6));
                } else {
                    return ['__remove' => true];
                }
                break;
            case 'claims':
                return ['__remove' => true];
            case 'specs':
                if ($p) {
                    $node['props']['items'] = array_map(fn ($r) => ['label' => $r[0], 'value' => $r[1]], $this->writer->specs($p));
                }
                break;
            case 'trust':
                // trust badges are rebuilt at section level below
                break;
            case 'countdown':
                if (! empty($this->options['offer_end'])) {
                    $node['props']['mode'] = 'date';
                    $node['props']['date'] = $this->options['offer_end'];
                } else {
                    return ['__remove' => true];
                }
                break;
        }
        if ($type === 'product-tabs' && $p) {
            $node['props']['specs'] = array_map(fn ($r) => ['label' => $r[0], 'value' => $r[1]], array_slice($this->writer->specs($p), 1));
        }
        if ($type === 'faq') {
            if (! $c['faq']) {
                return ['__remove' => true];
            }
            $node['props']['items'] = array_map(fn ($f) => ['title' => $f['q'], 'html' => '<p>'.e($f['a']).'</p>'], $c['faq']);
        }
        if ($type === 'order-form' && count($this->products) > 1 && ($this->options['mode'] ?? 'single') !== 'bundle') {
            $node['props']['productIds'] = array_column(array_slice($this->products, 1), 'id');
        }
        if ($type === 'order-form' && ! empty($this->options['order'])) {
            foreach (['buttonText', 'showEmail', 'showNote', 'showCoupon', 'showQuantity', 'showVariations', 'payment'] as $key) {
                if (array_key_exists($key, $this->options['order'])) {
                    $node['props'][$key] = $this->options['order'][$key];
                }
            }
        }
        if ($type === 'sticky-buy' && ! ($this->options['sticky'] ?? true)) {
            return ['__remove' => true];
        }
        if ($type === 'whatsapp' && (! ($this->options['whatsapp'] ?? true) || ! (($this->options['business']['whatsapp'] ?? '') ?: $this->store['whatsapp'] ?: $this->store['phone']))) {
            return ['__remove' => true];
        }
        if ($type === 'product-stock' && ! ($this->options['stock_indicator'] ?? true)) {
            return ['__remove' => true];
        }
        if ($type === 'product-discount' && ! ($this->options['discount_badge'] ?? true)) {
            return ['__remove' => true];
        }
        if ($role === 'specs' && $type === 'image' && $useImages) {
            $node['props']['src'] = $images[min(1, count($images) - 1)];
        }
        if ($role === 'trust' && $type === 'container' && ($node['style']['desktop']['display'] ?? '') === 'grid') {
            $kit = new TemplateKit;
            $badges = $this->writer->trust($this->store);
            $node['children'] = $kit->trust($badges)['children'][0]['children'];
            $node['style']['desktop']['gridColumns'] = (string) min(4, count($badges));

            return $node;
        }
        if (! empty($node['children'])) {
            $node['children'] = array_values(array_filter(array_map(fn ($child) => $this->fill($child, $role, $images), $node['children']), fn ($child) => empty($child['__remove'])));
        }

        return $node;
    }

    /** Zig-zag story rows rewritten with benefits taken from the product description. */
    private function story(array $section, array $images): ?array
    {
        $benefits = $this->content['benefits'];
        if (! $benefits || ! $this->enabled('story')) {
            return null;
        }
        $kit = new TemplateKit;
        $useImages = ($this->options['use_product_images'] ?? true) && count($images) > 1;
        $rows = [];
        foreach (array_slice($benefits, 0, 2) as $i => $b) {
            $rows[] = [$useImages ? $images[($i + 1) % count($images)] : $this->firstImage($section, $i), $i ? 'DETAILS' : 'WHY YOU WILL LOVE IT', $b['title'], $b['text'], []];
        }

        return $kit->zigzag($rows, $section['style']['desktop']['bgColor'] ?? '#ffffff');
    }

    private function firstImage(array $node, int $skip = 0): string
    {
        $found = [];
        $walk = function ($n) use (&$walk, &$found) {
            if (($n['type'] ?? '') === 'image' && ! empty($n['props']['src'])) {
                $found[] = $n['props']['src'];
            }
            foreach ($n['children'] ?? [] as $child) {
                $walk($child);
            }
        };
        $walk($node);

        return $found[$skip] ?? $found[0] ?? (new TemplateKit)->img(1, 1000);
    }

    /** Feature grid rebuilt from real benefits/highlights. */
    private function features(array $section): ?array
    {
        $items = $this->content['benefits'] ?: array_map(fn ($h) => ['title' => $h, 'text' => ''], $this->content['highlights']);
        if (count($items) < 2 || ! $this->enabled('features')) {
            return null;
        }
        $icons = ['circle-check', 'sparkles', 'award', 'heart', 'shield', 'zap'];
        $kit = new TemplateKit;
        $name = $this->products[0]['name'] ?? '';

        return $kit->features(['HIGHLIGHTS', $name ? "কেন {$name} বেছে নেবেন" : 'কেন আমাদের পণ্য'], array_map(fn ($b, $i) => [$icons[$i % 6], $b['title'], $b['text'] !== $b['title'] ? $b['text'] : ''], array_slice($items, 0, 6), array_keys(array_slice($items, 0, 6))), min(3, count($items)), 'card', $section['style']['desktop']['bgColor'] ?? '#ffffff');
    }

    private function testimonialsSection(TemplateKit $kit, ?string $bg = null): array
    {
        $section = $kit->section([
            $kit->head('REVIEWS', 'গ্রাহকদের মতামত', ''),
            $kit->node('product-reviews', ['limit' => 6, 'layout' => 'grid'], ['gridColumns' => '3', 'gap' => '22px'], null, ['style' => ['tablet' => ['gridColumns' => '2'], 'mobile' => ['gridColumns' => '1']]]),
        ], ['bgType' => 'color', 'bgColor' => $bg ?: 'var(--lp-color-surface)'], ['name' => 'Testimonials', 'advanced' => ['cssId' => 'reviews']]);

        return $section;
    }

    private function offerSection(array $section): array
    {
        $p = $this->products[0] ?? null;
        $promo = ($this->options['offer_text'] ?? '') !== '' ? $this->options['offer_text'] : $this->content['promo'];
        $kit = new TemplateKit;
        $children = [
            $kit->node('badge', ['text' => $p && $p['discount_percent'] ? $p['discount_percent'].'% ছাড়' : 'বিশেষ অফার', 'shape' => 'pill', 'bg' => 'var(--lp-color-accent)', 'color' => 'var(--lp-color-secondary)', 'qk' => 'offerText'], ['textAlign' => 'center']),
            $kit->h($promo ?: 'বিশেষ অফার চলছে', 'h2', ['textAlign' => 'center', 'color' => '#ffffff'], ['40px', '32px', '26px'], 'offerTitle'),
        ];
        if (! empty($this->options['offer_end'])) {
            $countdown = $kit->countdown(60, true);
            $countdown['props']['mode'] = 'date';
            $countdown['props']['date'] = $this->options['offer_end'];
            $children[] = $countdown;
        }
        $children[] = $kit->button($this->content['cta'][0] ?? 'এখনই অর্ডার করুন', '#order', 'primary', ['alignSelf' => 'center']);

        return $kit->section($children, ['alignItems' => 'center', 'bgType' => 'color', 'bgColor' => 'var(--lp-color-secondary)', 'paddingTop' => '72px', 'paddingBottom' => '72px'], ['name' => 'Special offer']);
    }

    private function comparison(TemplateKit $kit): array
    {
        return $kit->section([
            $kit->head('COMPARE', 'পণ্য তুলনা করুন', 'সব তথ্য সরাসরি আমাদের পণ্য তালিকা থেকে।'),
            $kit->node('product-comparison', ['productIds' => array_column(array_slice($this->products, 0, 4), 'id'), 'rows' => ['image', 'price', 'stock', 'category', 'brand', 'sku'], 'buttonText' => 'অর্ডার করুন']),
        ], ['bgType' => 'color', 'bgColor' => '#ffffff'], ['name' => 'Comparison', 'advanced' => ['cssId' => 'compare']]);
    }

    private function bundleSection(TemplateKit $kit): ?array
    {
        $bundle = ! empty($this->options['bundle_id']) ? LandingBundle::where('status', true)->find($this->options['bundle_id']) : null;
        if (! $bundle) {
            return null;
        }
        $section = $kit->section([
            $kit->head('BUNDLE OFFER', $bundle->name, (string) $bundle->description),
            $kit->node('bundle', ['bundleId' => $bundle->id, 'buttonText' => 'কম্বো কার্টে যোগ করুন ও অর্ডার করুন']),
        ], ['bgType' => 'color', 'bgColor' => 'var(--lp-color-surface)'], ['name' => 'Bundle', 'advanced' => ['cssId' => 'bundle']]);

        return $section;
    }
}
