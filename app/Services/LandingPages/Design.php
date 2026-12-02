<?php

namespace App\Services\LandingPages;

use App\Models\LandingBuilderSetting;

/** The global design system shared by every landing page. */
class Design
{
    public static function defaults(): array
    {
        return [
            'colors' => [
                ['key' => 'primary', 'name' => 'Primary', 'value' => '#16745b'],
                ['key' => 'secondary', 'name' => 'Secondary', 'value' => '#0f172a'],
                ['key' => 'accent', 'name' => 'Accent', 'value' => '#f59e0b'],
                ['key' => 'text', 'name' => 'Text', 'value' => '#1f2937'],
                ['key' => 'muted', 'name' => 'Muted text', 'value' => '#6b7280'],
                ['key' => 'surface', 'name' => 'Surface', 'value' => '#f8fafc'],
                ['key' => 'white', 'name' => 'White', 'value' => '#ffffff'],
                ['key' => 'danger', 'name' => 'Sale / danger', 'value' => '#dc2626'],
            ],
            'fonts' => ['heading' => 'Hind Siliguri', 'body' => 'Hind Siliguri'],
            'typography' => [
                'baseSize' => '16px', 'lineHeight' => '1.6',
                'h1' => '48px', 'h2' => '36px', 'h3' => '28px', 'h4' => '22px', 'h5' => '18px', 'h6' => '16px',
                'headingWeight' => '700',
            ],
            'button' => [
                'bg' => '#16745b', 'color' => '#ffffff', 'hoverBg' => '#0f5a46', 'radius' => '8px',
                'paddingY' => '14px', 'paddingX' => '28px', 'fontSize' => '16px', 'fontWeight' => '700',
            ],
            'spacing' => ['section' => '72px', 'gap' => '24px'],
            'radius' => ['sm' => '6px', 'md' => '12px', 'lg' => '20px'],
            'shadows' => [
                'sm' => '0 1px 3px rgba(15,23,42,.08)',
                'md' => '0 10px 30px rgba(15,23,42,.10)',
                'lg' => '0 24px 60px rgba(15,23,42,.16)',
            ],
            'container' => ['width' => '1200px', 'padding' => '20px'],
        ];
    }

    public static function current(): array
    {
        return array_replace_recursive(self::defaults(), LandingBuilderSetting::get('design'));
    }

    public static function sanitize(mixed $design): array
    {
        $design = is_array($design) ? $design : [];
        $sanitizer = app(Sanitizer::class);
        $defaults = self::defaults();
        $value = fn ($input, $fallback) => is_scalar($input) && $sanitizer->safeCssValue((string) $input) && (string) $input !== '' ? (string) $input : $fallback;
        $group = function (string $name) use ($design, $defaults, $value) {
            $result = [];
            foreach ($defaults[$name] as $key => $fallback) {
                $result[$key] = $value($design[$name][$key] ?? null, $fallback);
            }

            return $result;
        };
        $colors = collect(is_array($design['colors'] ?? null) ? $design['colors'] : $defaults['colors'])
            ->filter(fn ($color) => is_array($color) && preg_match('/^[a-z][a-z0-9-]{0,30}$/', (string) ($color['key'] ?? '')))
            ->map(fn ($color) => ['key' => $color['key'], 'name' => mb_substr(strip_tags((string) ($color['name'] ?? $color['key'])), 0, 40), 'value' => $value($color['value'] ?? null, '#000000')])
            ->unique('key')->take(24)->values()->all();
        $fonts = [];
        foreach (['heading', 'body'] as $key) {
            $font = (string) ($design['fonts'][$key] ?? $defaults['fonts'][$key]);
            $fonts[$key] = preg_match('/^[A-Za-z0-9 ]{2,60}$/', $font) ? $font : $defaults['fonts'][$key];
        }

        return [
            'colors' => $colors ?: $defaults['colors'],
            'fonts' => $fonts,
            'typography' => $group('typography'),
            'button' => $group('button'),
            'spacing' => $group('spacing'),
            'radius' => $group('radius'),
            'shadows' => $group('shadows'),
            'container' => $group('container'),
        ];
    }
}
