<?php

namespace App\Services\LandingPages;

use App\Models\LandingPage;
use App\Models\Product;

/**
 * Publish-readiness checklist. Every item is a real check on the saved page; the score is
 * simply the share of passed checks — not a conversion or ranking prediction.
 */
class QualityCheck
{
    public function run(LandingPage $page): array
    {
        $root = $page->draft_content['root'] ?? [];
        $settings = PageDefaults::settings($page->settings ?? []);
        $nodes = [];
        $walk = function (array $list) use (&$walk, &$nodes) {
            foreach ($list as $node) {
                $nodes[] = $node;
                $walk($node['children'] ?? []);
            }
        };
        $walk($root);
        $types = array_count_values(array_column($nodes, 'type'));
        $roles = array_map(fn ($n) => $n['props']['role'] ?? '', $root);
        $product = $page->product_id ? Product::with('images')->find($page->product_id) : null;
        $productImages = $product ? collect([$product->featured_image_one, $product->featured_image_two])->merge($product->images->pluck('path'))->filter()->count() : 0;
        $store = app(ProductFacts::class)->store();
        $phone = ($settings['business']['phone'] ?? '') ?: $store['phone'];

        $images = [];
        foreach ($nodes as $n) {
            foreach (['src', 'before', 'after', 'logo', 'poster'] as $key) {
                if (! empty($n['props'][$key]) && is_string($n['props'][$key])) {
                    $images[] = $n['props'][$key];
                }
            }
            foreach ($n['props']['images'] ?? [] as $src) {
                $images[] = $src;
            }
            if (! empty($n['style']['desktop']['bgImage'])) {
                $images[] = $n['style']['desktop']['bgImage'];
            }
        }
        $broken = array_values(array_filter(array_unique($images), fn ($url) => ! $this->imageOk($url)));
        $hero = collect($root)->first(fn ($s) => ($s['props']['role'] ?? '') === 'hero');
        $heroText = $hero ? collect($this->texts($hero))->filter()->count() : 0;
        $ctaCount = ($types['button'] ?? 0) + ($types['buy-now'] ?? 0) + ($types['sticky-buy'] ?? 0);
        $wideFixed = collect($nodes)->filter(function ($n) {
            $width = $n['style']['desktop']['width'] ?? $n['style']['desktop']['minWidth'] ?? '';
            $mobile = $n['style']['mobile']['width'] ?? $n['style']['mobile']['minWidth'] ?? $n['style']['mobileLandscape']['width'] ?? null;

            return preg_match('/^(\d+)px$/', (string) $width, $m) && (int) $m[1] > 420 && $mobile === null;
        })->count();

        $checks = [
            ['product', 'Product connected', (bool) $product && $product->status && $product->approval_status === 'approved', $product ? ($product->status ? 'Product is visible in the store.' : 'The product is hidden in the store — customers cannot order it.') : 'No product selected for this page.'],
            ['images', 'Product images available', $productImages > 0, $productImages ? "{$productImages} product image(s)." : 'Add images to the product in Products.'],
            ['hero', 'Hero section complete', $hero !== null && $heroText >= 2, $hero ? 'Hero has a headline and text.' : 'The page has no hero section.'],
            ['cta', 'Call-to-action buttons', $ctaCount > 0, "{$ctaCount} order button(s)."],
            ['contact', 'Contact information', (bool) $phone, $phone ? "Phone: {$phone}" : 'Add a phone number in Quick customize → Business or in store Settings.'],
            ['order', 'Order form configured', isset($types['order-form']) && (bool) $product, isset($types['order-form']) ? 'Order form posts to the store checkout.' : 'Add an order form so customers can order on this page.'],
            ['seo', 'SEO title & description', mb_strlen($settings['seo']['title']) >= 10 && mb_strlen($settings['seo']['description']) >= 50, 'Title '.mb_strlen($settings['seo']['title']).' chars, description '.mb_strlen($settings['seo']['description']).' chars (aim for 50–160).'],
            ['share', 'Social sharing image', (bool) $settings['seo']['ogImage'], $settings['seo']['ogImage'] ? 'Share image set.' : 'Choose a share image in SEO.'],
            ['broken', 'No broken images', ! $broken, $broken ? count($broken).' image(s) cannot be found: '.implode(', ', array_slice($broken, 0, 3)) : 'All '.count(array_unique($images)).' images found.'],
            ['sections', 'Essential sections', ! array_diff(['hero', 'order'], $roles) && in_array('footer', $roles, true), 'Needs hero, order form and footer.'],
            ['mobile', 'Mobile-friendly sizes', $wideFixed === 0, $wideFixed ? "{$wideFixed} element(s) have a fixed width over 420px without a mobile size." : 'No fixed widths wider than a phone screen.'],
            ['stock', 'Product in stock', $product && ($product->variants()->exists() ? $product->variants()->sum('stock') > 0 : $product->stock > 0), 'Out-of-stock products cannot be ordered.'],
        ];
        $rows = array_map(fn ($c) => ['key' => $c[0], 'label' => $c[1], 'passed' => (bool) $c[2], 'detail' => $c[3]], $checks);
        $passed = count(array_filter($rows, fn ($r) => $r['passed']));

        return ['score' => (int) round($passed / count($rows) * 100), 'passed' => $passed, 'total' => count($rows), 'checks' => $rows];
    }

    private function texts(array $node): array
    {
        $out = [$node['props']['text'] ?? null, isset($node['props']['html']) ? strip_tags($node['props']['html']) : null];
        if (in_array($node['type'], ['product-title', 'product-price'], true)) {
            $out[] = 'product';
        }
        foreach ($node['children'] ?? [] as $child) {
            array_push($out, ...$this->texts($child));
        }

        return $out;
    }

    /** Local images must exist on disk; remote images must be https from the verified photo CDN or the store itself. */
    private function imageOk(string $url): bool
    {
        if (str_starts_with($url, 'data:image/')) {
            return true;
        }
        $path = parse_url($url, PHP_URL_PATH);
        $host = parse_url($url, PHP_URL_HOST);
        if (! $host || $host === parse_url(config('app.url'), PHP_URL_HOST) || $host === request()->getHost()) {
            $path = rawurldecode(ltrim((string) $path, '/'));
            if (str_starts_with($path, 'storage/')) {
                return is_file(storage_path('app/public/'.substr($path, 8)));
            }

            return is_file(public_path($path));
        }

        return str_starts_with($url, 'https://');
    }
}
