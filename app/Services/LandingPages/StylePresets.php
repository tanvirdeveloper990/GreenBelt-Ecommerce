<?php

namespace App\Services\LandingPages;

/** One-click visual styles: they change the page theme only (colours, fonts, buttons), never content or layout. */
class StylePresets
{
    public static function all(): array
    {
        $p = fn ($name, $primary, $secondary, $accent, $text, $muted, $surface, $heading, $body, $radius, $weight = '700', $buttonColor = '#ffffff') => [
            'name' => $name,
            'theme' => [
                'colors' => compact('primary', 'secondary', 'accent', 'text', 'muted', 'surface') + ['white' => '#ffffff', 'danger' => '#dc2626'],
                'fonts' => ['heading' => $heading, 'body' => $body],
                'buttonRadius' => $radius, 'buttonColor' => $buttonColor, 'headingWeight' => $weight,
            ],
        ];

        return [
            'luxury' => $p('Luxury Premium', '#8a6a4f', '#1f1a17', '#d2b48c', '#2a2420', '#776b62', '#f6f1ea', 'Noto Serif Bengali', 'Hind Siliguri', '2px', '600'),
            'minimal' => $p('Minimal Modern', '#111827', '#111827', '#9ca3af', '#111827', '#6b7280', '#f5f5f5', 'Anek Bangla', 'Hind Siliguri', '6px', '700'),
            'classic' => $p('Elegant Classic', '#7c2d12', '#2b1d16', '#d4a373', '#2b1d16', '#7c6a5d', '#faf6f0', 'Tiro Bangla', 'Hind Siliguri', '0px', '600'),
            'scandinavian' => $p('Scandinavian', '#5f7a6a', '#2f3a35', '#e3c9a8', '#26302b', '#6b7670', '#f3f1ec', 'Anek Bangla', 'Hind Siliguri', '999px', '600'),
            'corporate' => $p('Corporate Professional', '#1d4ed8', '#0b1220', '#38bdf8', '#0f172a', '#64748b', '#f1f5f9', 'Noto Sans Bengali', 'Hind Siliguri', '8px', '800'),
            'bold' => $p('Bold Marketing', '#dc2626', '#111827', '#fde047', '#111827', '#6b7280', '#fef2f2', 'Anek Bangla', 'Hind Siliguri', '10px', '800'),
            'ecommerce' => $p('Modern Ecommerce', '#16745b', '#0f2f27', '#f59e0b', '#1f2937', '#6b7280', '#f0f7f4', 'Hind Siliguri', 'Hind Siliguri', '12px', '700'),
            'wooden' => $p('Natural Wooden', '#7a4b2a', '#2a1a10', '#c9965f', '#2a1a10', '#7b6a5a', '#f4ede4', 'Noto Serif Bengali', 'Hind Siliguri', '4px', '600'),
            'dark' => $p('Dark Luxury', '#b8862f', '#0b0b0b', '#d9b66a', '#151310', '#77706a', '#f6f3ee', 'Noto Serif Bengali', 'Hind Siliguri', '0px', '600'),
            'clean' => $p('Clean Minimal', '#0f766e', '#134e4a', '#99f6e4', '#0f172a', '#64748b', '#f8fafc', 'Noto Sans Bengali', 'Hind Siliguri', '14px', '700'),
        ];
    }
}
