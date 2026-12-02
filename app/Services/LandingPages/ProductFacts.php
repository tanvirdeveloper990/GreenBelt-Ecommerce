<?php

namespace App\Services\LandingPages;

use App\Models\CustomerReview;
use App\Models\Policy;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Support\Str;

/**
 * Verified facts about products and the store. Everything the generator and the AI write
 * is based on this data only — nothing here is invented.
 */
class ProductFacts
{
    public function products(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (! $ids) {
            return [];
        }
        $products = Product::with(['category:id,name', 'subcategory:id,name', 'childCategory:id,name', 'brand:id,name', 'images:id,product_id,path', 'variants.color:id,name', 'variants.size:id,name'])
            ->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $products->get($id))->filter()->map(fn (Product $p) => $this->product($p))->values()->all();
    }

    public function product(Product $p): array
    {
        $price = (float) ($p->sale_price !== null && $p->sale_price > 0 ? $p->sale_price : $p->regular_price);
        $regular = (float) $p->regular_price;
        $variants = $p->variants->map(fn ($v) => ['id' => $v->id, 'label' => collect([$v->color?->name, $v->size?->name])->filter()->implode(' / '), 'price' => (float) $v->price, 'stock' => (int) $v->stock])->values()->all();
        $stock = $variants ? array_sum(array_column($variants, 'stock')) : (int) $p->stock;
        $description = (string) $p->description;
        $images = collect([$p->featured_image_one, $p->featured_image_two])->merge($p->images->pluck('path'))->filter()->unique()->values()->all();

        return [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'category' => $p->category?->name,
            'category_id' => $p->category_id,
            'subcategory' => $p->subcategory?->name,
            'child_category' => $p->childCategory?->name,
            'brand' => $p->brand?->name,
            'unit' => $p->unit,
            'price' => $price,
            'regular_price' => $regular,
            'sale_price' => $p->sale_price !== null && $p->sale_price > 0 ? (float) $p->sale_price : null,
            'discount_percent' => $regular > $price && $regular > 0 ? (int) round(($regular - $price) / $regular * 100) : 0,
            'stock' => $stock,
            'in_stock' => $stock > 0,
            'variants' => $variants,
            'images' => $images,
            'description_text' => Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['</li>', '</p>', '<br>', '<br/>', '<br />'], ['. ', '. ', '. ', '. ', '. '], $description))))), 2500, '…'),
            'description_points' => $this->points($description),
            'available' => (bool) $p->status && $p->approval_status === 'approved',
        ];
    }

    /** Bullet points written by the store in the product description (list items or short lines). */
    private function points(string $html): array
    {
        $points = [];
        if (preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $html, $m)) {
            $points = $m[1];
        } else {
            $points = preg_split('/<br\s*\/?>|<\/p>|\n|।|\.\s/u', $html) ?: [];
        }

        return collect($points)->map(fn ($t) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($t)))))
            ->filter(fn ($t) => mb_strlen($t) >= 6 && mb_strlen($t) <= 220)->unique()->take(8)->values()->all();
    }

    public function store(): array
    {
        $s = SiteSetting::current();
        $policies = Policy::whereIn('slug', ['return-policy', 'delivery-policy', 'refund-policy', 'privacy-policy'])->get(['slug', 'title', 'content'])
            ->filter(fn ($p) => trim(strip_tags((string) $p->content)) !== '')->pluck('title', 'slug')->all();
        $reviews = CustomerReview::where('status', true);

        return [
            'name' => $s['company_name'] ?? '',
            'logo' => $s['header_logo'] ?? '',
            'phone' => $s['phone_one'] ?? '',
            'whatsapp' => $s['whatsapp'] ?? '',
            'email' => $s['email_one'] ?? '',
            'address' => $s['address'] ?? '',
            'facebook' => $s['facebook'] ?? '',
            'instagram' => $s['instagram'] ?? '',
            'youtube' => $s['youtube'] ?? '',
            'shipping_inside_dhaka' => (float) ($s['shipping_inside_dhaka'] ?? 80),
            'shipping_outside_dhaka' => (float) ($s['shipping_outside_dhaka'] ?? 150),
            'free_shipping_threshold' => 5000,
            'cash_on_delivery' => true,
            'online_payment' => app(\App\Services\Sslcommerz::class)->available(),
            'policies' => $policies,
            'review_count' => (clone $reviews)->count(),
            'review_average' => round((float) (clone $reviews)->avg('star'), 1),
        ];
    }
}
