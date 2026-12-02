<?php

namespace App\Services\LandingPages;

use App\Models\LandingBundle;
use App\Models\Product;

/**
 * Bundle pricing, always computed on the server from real product prices.
 * A bundle discount applies at checkout when every product of an active bundle is in the order.
 */
class BundleDiscounts
{
    /** Prices for one bundle (current product prices; first variant price for products with options). */
    public function price(LandingBundle $bundle): array
    {
        $products = Product::with('variants')->whereIn('id', $bundle->product_ids ?? [])->where('status', true)->where('approval_status', 'approved')->get()->keyBy('id');
        $items = [];
        $total = 0;
        foreach ($bundle->product_ids ?? [] as $id) {
            $product = $products->get($id);
            if (! $product) {
                return ['available' => false, 'items' => [], 'original' => 0, 'discount' => 0, 'price' => 0];
            }
            $variant = $product->variants->sortBy('price')->first();
            $price = $variant ? (float) $variant->price : (float) ($product->sale_price > 0 ? $product->sale_price : $product->regular_price);
            $total += $price;
            $items[] = ['id' => $product->id, 'price' => $price];
        }
        $discount = $this->discountFor($bundle, $total);

        return ['available' => (bool) $items, 'items' => $items, 'original' => round($total, 2), 'discount' => $discount, 'price' => round($total - $discount, 2)];
    }

    private function discountFor(LandingBundle $bundle, float $total): float
    {
        $value = (float) $bundle->discount_value;
        $discount = $bundle->discount_type === 'fixed' ? $value : $total * min(90, max(0, $value)) / 100;

        return round(max(0, min($discount, $total)), 2);
    }

    /**
     * Best bundle discount for checkout lines.
     *
     * @param  array<int, array{product_id:int, unit_price:float, quantity:int}>  $lines
     * @return array{bundle_id: ?int, bundle_discount: float}
     */
    public function forLines(array $lines): array
    {
        $byProduct = [];
        foreach ($lines as $line) {
            $id = (int) $line['product_id'];
            $byProduct[$id] ??= ['qty' => 0, 'min_price' => PHP_FLOAT_MAX];
            $byProduct[$id]['qty'] += (int) $line['quantity'];
            $byProduct[$id]['min_price'] = min($byProduct[$id]['min_price'], (float) $line['unit_price']);
        }
        $best = ['bundle_id' => null, 'bundle_discount' => 0.0];
        foreach (LandingBundle::where('status', true)->get() as $bundle) {
            $ids = array_values(array_unique(array_map('intval', $bundle->product_ids ?? [])));
            if (count($ids) < 2 || array_diff($ids, array_keys($byProduct))) {
                continue;
            }
            // One discount per complete set in the cart, priced from the order's own (server-computed) prices.
            $sets = min(array_map(fn ($id) => $byProduct[$id]['qty'], $ids));
            $setTotal = array_sum(array_map(fn ($id) => $byProduct[$id]['min_price'], $ids));
            $discount = round($this->discountFor($bundle, $setTotal) * $sets, 2);
            if ($discount > $best['bundle_discount']) {
                $best = ['bundle_id' => $bundle->id, 'bundle_discount' => $discount];
            }
        }

        return $best;
    }
}
