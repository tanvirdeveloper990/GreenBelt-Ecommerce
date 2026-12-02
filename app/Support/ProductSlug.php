<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Normalizer;

final class ProductSlug
{
    public const MAX_LENGTH = 180;

    public static function normalize(string $value): string
    {
        $value = Normalizer::normalize($value, Normalizer::FORM_C) ?: $value;
        $value = preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', mb_strtolower($value, 'UTF-8'));
        $value = trim($value ?? '', '-');

        if (preg_match('/^[0-9]+$/D', $value)) {
            $value = 'product-'.$value;
        }

        return rtrim(mb_substr($value, 0, self::MAX_LENGTH, 'UTF-8'), '-') ?: 'product';
    }

    public static function unique(string $value, ?int $exceptId = null): string
    {
        $base = self::normalize($value);
        $slug = $base;

        for ($number = 2; DB::table('products')->where('slug', $slug)
            ->when($exceptId !== null, fn ($query) => $query->where('id', '<>', $exceptId))
            ->exists(); $number++) {
            $suffix = '-'.$number;
            $slug = rtrim(mb_substr($base, 0, self::MAX_LENGTH - strlen($suffix), 'UTF-8'), '-').$suffix;
        }

        return $slug;
    }
}
