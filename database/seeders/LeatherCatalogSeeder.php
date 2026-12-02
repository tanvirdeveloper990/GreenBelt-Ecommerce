<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\Policy;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LeatherCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $connection = config('database.default');
        $database = config("database.connections.$connection.database");
        $preview = $connection === 'sqlite' && str_starts_with(basename((string) $database), 'storefront-preview-');
        $localStore = $connection === 'mysql' && $database === 'manha_landing_page'
            && in_array(config('database.connections.mysql.host'), ['localhost', '127.0.0.1', '::1'], true);

        if (! app()->isLocal() || (! $preview && ! $localStore)) {
            throw new RuntimeException('The leather catalog cutover is limited to the local store and its preview.');
        }

        $name = 'Chowdhury Leather';
        $root = '/assets/chowdhury-leather/';
        $catalog = [
            'leather-handbags' => ["Women’s Handbags", [
                ['espresso-top-handle', 'Espresso Top-Handle Bag', 3490, 'A structured espresso handbag with a curved top handle, fold-over flap and gold-tone clasp.'],
                ['caramel-hobo', 'Caramel Hobo Shoulder Bag', 3190, 'A rounded caramel shoulder bag with a soft silhouette, pebbled finish and single shoulder strap.'],
                ['black-structured-handbag', 'Black Structured Handbag', 3690, 'A black handbag with two rounded handles, a structured profile and understated gold-tone hardware.'],
            ]],
            'leather-crossbody-bags' => ['Crossbody Bags', [
                ['mocha-satchel', 'Mocha Crossbody Satchel', 2890, 'A dark brown crossbody satchel with a rectangular flap, twin buckle details and a long strap.'],
                ['black-zip-crossbody', 'Black Zip Crossbody', 2490, 'A compact black crossbody with a front zip pocket and a simple rectangular shape.'],
                ['cognac-saddle-bag', 'Cognac Saddle Bag', 2790, 'A cognac crossbody with a curved saddle silhouette, contrast stitching and a buckle detail.'],
            ]],
            'leather-tote-bags' => ['Tote Bags', [
                ['espresso-tote', 'Espresso Everyday Tote', 3990, 'An espresso tote with two long handles and an open, upright silhouette for everyday carry.'],
            ]],
            'leather-work-bags' => ['Work Bags', [
                ['tan-laptop-messenger', 'Tan Laptop Messenger', 4490, 'A tan messenger bag with a top handle, shoulder strap and twin buckle details. Check laptop fit before ordering.'],
                ['black-laptop-backpack', 'Black Laptop Backpack', 4790, 'A black backpack with shoulder straps, a carry handle and a front zip pocket. Check laptop fit before ordering.'],
            ]],
            'leather-wallets' => ['Wallets', [
                ['cognac-bifold-wallet', 'Cognac Bifold Wallet', 1190, 'A compact cognac bifold with contrast stitching and a clean profile for everyday carry.'],
                ['black-zip-wallet', 'Black Zip-Around Wallet', 1490, 'A long black wallet with a gold-tone wraparound zipper and a textured finish.'],
            ]],
            'leather-belts' => ['Belts', [
                ['classic-brown-belt', 'Classic Brown Belt', 1390, 'A brown belt with stitched edges and a rectangular metal buckle. Check sizing before ordering.'],
            ]],
        ];

        $images = ['banner.webp', 'logo.png', 'icon-192.png', 'icon-512.png'];
        foreach ($catalog as [, $products]) {
            foreach ($products as [$slug]) {
                $images[] = $slug.'.webp';
            }
        }
        foreach ($images as $image) {
            if (! is_file(public_path(ltrim($root.$image, '/')))) {
                throw new RuntimeException("Missing leather catalog asset: $image");
            }
        }

        DB::transaction(function () use ($name, $root, $catalog) {
            $store = SiteSetting::whereKey(1)->lockForUpdate()->first() ?? new SiteSetting;
            $settings = $store->data ?? [];
            if ($settings['leather_catalog_installed'] ?? false) {
                $this->expandHomepageCatalog($store, $root);
                $this->completeNewArrivals($store);
                return;
            }

            // Keep historical product IDs and order references intact.
            Product::where('status', true)->update(['status' => false]);
            Category::where('is_active', true)->update(['is_active' => false]);

            CatalogAttribute::where('type', 'brands')->whereIn('name', ['Chowdhry Mart', 'Chowdhury Mart', 'Manha Kitchen'])
                ->update(['is_active' => false]);
            $brand = CatalogAttribute::updateOrCreate(['type' => 'brands', 'name' => $name], ['is_active' => true]);
            $serial = 0;
            foreach ($catalog as $categorySlug => [$categoryName, $products]) {
                $category = Category::create([
                    'slug' => $categorySlug,
                    'name' => $categoryName,
                    'serial' => ++$serial,
                    'image' => $root.$products[0][0].'.webp',
                    'card_color' => '#f5ede5',
                    'is_active' => true,
                    'is_popular' => true,
                    'show_in_header' => true,
                    'show_on_home' => in_array($categorySlug, ['leather-handbags', 'leather-crossbody-bags', 'leather-wallets'], true),
                    'show_on_sidebar' => true,
                ]);

                foreach ($products as $index => [$slug, $productName, $price, $description]) {
                    Product::create([
                        'category_id' => $category->id,
                        'brand_id' => $brand->id,
                        'slug' => $slug,
                        'sku' => sprintf('CL-%02d-%02d', $serial, $index + 1),
                        'name' => $productName,
                        'description' => '<p>'.$description.'</p>',
                        'featured_image_one' => $root.$slug.'.webp',
                        'regular_price' => $price,
                        'stock' => 12,
                        'unit' => 'piece',
                        'status' => true,
                        'new_arrival' => $index === 0,
                    ]);
                }
            }

            // Banner images remain in the media library.
            Banner::query()->delete();
            Banner::create(['image' => $root.'banner.webp', 'serial' => 1]);

            $previousName = $settings['company_name'] ?? '';
            foreach (Policy::all() as $policy) {
                $rebranded = str_ireplace(array_filter([$previousName, 'Chowdhry Mart', 'Chowdhury Mart']), $name, $policy->content ?? '');
                if ($rebranded !== ($policy->content ?? '')) {
                    $policy->update(['content' => $rebranded]);
                }
            }

            unset($settings['preview_showcase'], $settings['offer_banners'], $settings['shop_image']);
            if (preg_match('/manha|faridpur[ ._-]?shop|chowdh(?:u)?ry[ ._-]?mart/i', $settings['facebook'] ?? '')) {
                $settings['facebook'] = null;
            }
            $store->id = 1;
            $store->data = array_replace($settings, [
                'company_name' => $name,
                'header_logo' => $root.'logo.png',
                'footer_logo' => $root.'logo.png',
                'favicon' => $root.'icon-192.png',
                'marquee' => 'Explore Chowdhury Leather • Shop handbags, crossbody bags, wallets and belts • Find your everyday carry',
                'header_location' => 'Leather bags and accessories',
                'copyright' => 'Copyright © '.now()->year.' Chowdhury Leather. All rights reserved.',
                'leather_catalog_installed' => true,
            ]);
            $store->save();
            $this->expandHomepageCatalog($store, $root);
            $this->completeNewArrivals($store);
        });
    }

    private function expandHomepageCatalog(SiteSetting $store, string $root): void
    {
        $settings = $store->data;
        if ($settings['leather_homepage_catalog_expanded'] ?? false) {
            return;
        }

        $catalog = [
            'leather-handbags' => [
                ['burgundy-mini-handbag', 'Burgundy Mini Handbag', 2690, 'A compact burgundy handbag with a structured body and short top handle.'],
                ['ivory-quilted-chain-bag', 'Ivory Quilted Chain Bag', 3290, 'An ivory shoulder bag with quilted panels and a chain shoulder strap.'],
                ['tan-bowler-handbag', 'Tan Bowler Handbag', 3490, 'A boxy tan handbag with rounded carry handles and a broad base.'],
                ['black-crescent-hobo', 'Black Crescent Hobo', 3190, 'A black shoulder bag with a curved profile and a short shoulder strap.'],
                ['taupe-pleated-handbag', 'Taupe Pleated Handbag', 3390, 'A soft taupe handbag with front pleats and a relaxed shape.'],
                ['chocolate-woven-shoulder-bag', 'Chocolate Woven Shoulder Bag', 3890, 'A chocolate-brown shoulder bag with a woven surface and rounded handle.'],
                ['sand-drawstring-bucket-bag', 'Sand Drawstring Bucket Bag', 3290, 'A sand-colored bucket bag with a gathered drawstring opening.'],
            ],
            'leather-crossbody-bags' => [
                ['black-flap-crossbody', 'Black Flap Crossbody', 2590, 'A rectangular black crossbody bag with a fold-over front flap.'],
                ['burgundy-camera-crossbody', 'Burgundy Camera Crossbody', 2790, 'A burgundy camera-style crossbody with a boxy body and zip opening.'],
                ['ivory-tan-crossbody', 'Ivory & Tan Compact Crossbody', 2690, 'A compact ivory crossbody bag with contrasting tan trim and strap.'],
                ['olive-crossbody-belt-bag', 'Olive Crossbody Belt Bag', 2490, 'A dark olive belt bag with a zip opening and a strap for crossbody wear.'],
                ['coffee-round-crossbody', 'Coffee Round Crossbody', 2790, 'A round coffee-brown crossbody purse with a slim shoulder strap.'],
                ['ivory-saddle-crossbody', 'Ivory Saddle Crossbody', 2890, 'A small ivory crossbody with a curved saddle flap.'],
                ['oxblood-envelope-crossbody', 'Oxblood Envelope Crossbody', 2690, 'An oxblood crossbody with a pointed envelope flap and a slim strap.'],
            ],
            'leather-wallets' => [
                ['chocolate-trifold-wallet', 'Chocolate Trifold Wallet', 1390, 'A compact chocolate-brown wallet with a three-panel fold.'],
                ['black-slim-cardholder', 'Black Slim Cardholder', 790, 'A slim black cardholder for carrying everyday cards.'],
                ['caramel-snap-coin-purse', 'Caramel Snap Coin Purse', 890, 'A small caramel coin purse with a snap closure.'],
                ['green-slim-bifold-wallet', 'Forest Green Slim Bifold', 1190, 'A dark green bifold wallet with a slim profile.'],
                ['burgundy-envelope-wallet', 'Burgundy Envelope Wallet', 1490, 'A long burgundy wallet with an envelope-style flap.'],
                ['tan-zip-coin-wallet', 'Tan Zip Coin Wallet', 990, 'A compact tan wallet with a zip closure for coins and small items.'],
                ['navy-passport-wallet', 'Midnight Navy Passport Wallet', 1590, 'A navy travel wallet shaped to hold a passport and travel cards.'],
                ['taupe-wristlet-wallet', 'Taupe Wristlet Wallet', 1590, 'A taupe wallet with a wrist strap for carrying it by hand.'],
            ],
        ];

        $brand = CatalogAttribute::where('type', 'brands')->where('name', 'Chowdhury Leather')->firstOrFail();
        foreach ($catalog as $categorySlug => $products) {
            $category = Category::where('slug', $categorySlug)->firstOrFail();
            foreach ($products as [$slug, $name, $price, $description]) {
                $image = $root.$slug.'.webp';
                if (! is_file(public_path(ltrim($image, '/')))) {
                    throw new RuntimeException("Missing leather catalog asset: $image");
                }

                Product::firstOrCreate(['slug' => $slug], [
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'sku' => 'CL-'.strtoupper($slug),
                    'name' => $name,
                    'description' => '<p>'.$description.'</p>',
                    'featured_image_one' => $image,
                    'regular_price' => $price,
                    'stock' => 12,
                    'unit' => 'piece',
                    'status' => true,
                ]);
            }
        }

        $store->update(['data' => [...$settings, 'leather_homepage_catalog_expanded' => true]]);
    }

    private function completeNewArrivals(SiteSetting $store): void
    {
        $settings = $store->data;
        if ($settings['leather_new_arrivals_completed'] ?? false) {
            return;
        }

        Product::whereIn('sku', [
            'CL-BURGUNDY-MINI-HANDBAG',
            'CL-CHOCOLATE-WOVEN-SHOULDER-BAG',
            'CL-IVORY-SADDLE-CROSSBODY',
            'CL-TAUPE-WRISTLET-WALLET',
        ])->update(['new_arrival' => true]);

        $store->update(['data' => [...$settings, 'leather_new_arrivals_completed' => true]]);
    }
}
