<?php

namespace App\Services\LandingPages;

use App\Models\IntegrationSetting;
use App\Models\Policy;
use App\Models\SiteSetting;
use Illuminate\Support\Arr;

class PageDefaults
{
    public static function settings(array $settings = []): array
    {
        return array_replace_recursive([
            'seo' => ['title' => '', 'description' => '', 'keywords' => '', 'canonical' => '', 'ogTitle' => '', 'ogDescription' => '', 'ogImage' => '', 'index' => true, 'follow' => true],
            'showStoreHeader' => false,
            'showStoreFooter' => false,
            'contentWidth' => 1200,
            'background' => ['color' => '', 'image' => ''],
            'customCss' => '',
            'customJs' => '',
            'headScripts' => '',
            'bodyScripts' => '',
            'fonts' => [],
            'customFonts' => [],
            'breakpoints' => ['laptop' => 1366, 'tablet' => 1024, 'mobileLandscape' => 767, 'mobile' => 480],
            'tracking' => ['fbPixelId' => '', 'gaId' => '', 'gtmId' => ''],
            'theme' => ['colors' => [], 'fonts' => ['heading' => '', 'body' => ''], 'buttonRadius' => '', 'buttonColor' => '', 'headingWeight' => ''],
            'business' => ['name' => '', 'logo' => '', 'phone' => '', 'whatsapp' => '', 'email' => '', 'address' => '', 'facebook' => ''],
        ], $settings);
    }

    public static function content(?array $content): array
    {
        return ['version' => Sanitizer::SCHEMA_VERSION, 'root' => is_array($content['root'] ?? null) ? $content['root'] : []];
    }

    /** Store facts the widgets need (logo, contact, shipping, payment availability). */
    public static function store(): array
    {
        $settings = SiteSetting::current();

        return [
            ...Arr::only($settings, ['company_name', 'header_logo', 'footer_logo', 'favicon', 'address', 'copyright', 'phone_one', 'phone_two', 'whatsapp', 'email_one', 'facebook', 'messenger', 'instagram', 'youtube', 'tiktok', 'website']),
            'shipping' => [
                'inside_dhaka' => (float) ($settings['shipping_inside_dhaka'] ?? 80),
                'outside_dhaka' => (float) ($settings['shipping_outside_dhaka'] ?? 150),
            ],
            'freeShippingThreshold' => 5000,
            'sslcommerzAvailable' => app(\App\Services\Sslcommerz::class)->available(),
            'sslcommerzSandbox' => (IntegrationSetting::where('provider', 'sslcommerz')->first()?->settings['mode'] ?? 'test') === 'test',
            'policies' => Policy::whereIn('slug', ['refund-policy', 'privacy-policy', 'terms-and-conditions'])->get(['title', 'slug'])->all(),
        ];
    }
}
