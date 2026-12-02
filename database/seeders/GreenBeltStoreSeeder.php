<?php

namespace Database\Seeders;

use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\Policy;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GreenBeltStoreSeeder extends Seeder
{
    public function run(): void
    {
        $connection = config('database.default');
        $database = config("database.connections.$connection.database");
        $preview = $connection === 'sqlite' && str_starts_with(basename((string) $database), 'storefront-preview-');
        $local = $connection === 'mysql' && $database === 'manha_landing_page'
            && in_array(config('database.connections.mysql.host'), ['localhost', '127.0.0.1', '::1'], true);
        if (! app()->isLocal() || (! $preview && ! $local)) {
            throw new RuntimeException('The GreenBelt cutover is limited to the local store and preview.');
        }

        DB::transaction(function () {
            $store = SiteSetting::whereKey(1)->lockForUpdate()->firstOrFail();
            $settings = $store->data;
            if ($settings['greenbelt_installed'] ?? false) {
                $this->expandCategories($store);
                return;
            }

            $bags = Category::where('slug', 'leather-work-bags')->firstOrFail();
            $wallets = Category::where('slug', 'leather-wallets')->firstOrFail();
            $handbags = Category::where('slug', 'leather-handbags')->firstOrFail();
            $crossbody = Category::where('slug', 'leather-crossbody-bags')->firstOrFail();
            $totes = Category::where('slug', 'leather-tote-bags')->firstOrFail();
            $belts = Category::where('slug', 'leather-belts')->firstOrFail();

            Product::where('category_id', $totes->id)->update(['category_id' => $bags->id]);
            Product::where('category_id', $crossbody->id)
                ->whereIn('slug', ['mocha-satchel', 'black-zip-crossbody', 'black-flap-crossbody', 'burgundy-camera-crossbody', 'olive-crossbody-belt-bag'])
                ->update(['category_id' => $bags->id]);
            Product::where('category_id', $crossbody->id)->update(['category_id' => $handbags->id]);
            Product::where('category_id', $belts->id)->update(['status' => false]);

            Category::whereNotIn('id', [$bags->id, $wallets->id, $handbags->id])->update(['is_active' => false]);
            foreach ([[$bags, 'Bags'], [$wallets, 'Wallets'], [$handbags, "Women's Handbags"]] as $index => [$category, $label]) {
                $category->update([
                    'name' => $label,
                    'serial' => $index + 1,
                    'card_color' => '#edf3ee',
                    'is_active' => true,
                    'is_popular' => true,
                    'show_in_header' => true,
                    'show_on_home' => true,
                    'show_on_sidebar' => true,
                ]);
            }

            $brand = CatalogAttribute::where('type', 'brands')->where('name', 'Chowdhury Leather')->firstOrFail();
            $brand->update(['name' => 'GreenBelt']);
            foreach (Policy::all() as $policy) {
                if (str_contains($policy->content ?? '', 'Chowdhury Leather')) {
                    $policy->update(['content' => str_replace('Chowdhury Leather', 'GreenBelt.com', $policy->content)]);
                }
            }

            $store->update(['data' => array_replace($settings, [
                'company_name' => 'GreenBelt.com',
                'header_logo' => '/assets/greenbelt/logo.svg',
                'footer_logo' => '/assets/greenbelt/logo.svg',
                'favicon' => '/assets/greenbelt/icon.svg',
                'marquee' => 'Explore the GreenBelt leather collection • Premium leather goods for everyday life • Discover bags, wallets and women’s handbags',
                'copyright' => 'Copyright © '.now()->year.' GreenBelt.com. All rights reserved.',
                'greenbelt_installed' => true,
            ])]);
            $this->expandCategories($store);
        });
    }

    private function expandCategories(SiteSetting $store): void
    {
        $settings = $store->data;
        if ($settings['greenbelt_categories_expanded'] ?? false) {
            return;
        }

        $categories = [
            ['leather-crossbody-bags', 'Crossbody Bags', 'cognac-saddle-bag'],
            ['leather-shoulder-bags', 'Shoulder Bags', 'caramel-hobo'],
            ['leather-mini-bags', 'Mini Bags', 'burgundy-mini-handbag'],
            ['leather-bucket-bags', 'Bucket Bags', 'sand-drawstring-bucket-bag'],
            ['leather-envelope-bags', 'Envelope Bags', 'oxblood-envelope-crossbody'],
        ];
        $serial = (int) Category::where('is_active', true)->max('serial');
        foreach ($categories as [$slug, $name, $productSlug]) {
            $product = Product::where('slug', $productSlug)->where('status', true)->firstOrFail();
            $category = Category::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'serial' => ++$serial,
                'image' => $product->featured_image_one,
                'card_color' => '#edf3ee',
                'is_active' => true,
                'is_popular' => true,
                'show_in_header' => true,
                'show_on_home' => false,
                'show_on_sidebar' => true,
            ]);
            $product->update(['category_id' => $category->id]);
        }

        $store->update(['data' => [...$settings, 'greenbelt_categories_expanded' => true]]);
    }
}
