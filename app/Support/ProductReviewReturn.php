<?php

namespace App\Support;

use App\Models\Product;

final class ProductReviewReturn
{
    public static function productId(mixed $value): ?int
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }

    public static function productUrl(mixed $value): ?string
    {
        $id = self::productId($value);
        $product = $id ? Product::where('status', true)->find($id) : null;

        return $product ? $product->publicPath().'#product-reviews' : null;
    }

    public static function authUrl(string $page, mixed $value): string
    {
        $id = self::productId($value);

        return $page.($id ? '?review_product='.$id : '');
    }
}
