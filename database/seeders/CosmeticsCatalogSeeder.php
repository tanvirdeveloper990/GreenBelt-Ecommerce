<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CosmeticsCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $connection = config('database.default');
        $database = config("database.connections.$connection.database");
        $isPreview = $connection === 'sqlite' && str_starts_with(basename((string) $database), 'storefront-preview-');
        $isLocalStore = app()->isLocal() && $connection === 'mysql'
            && in_array(config('database.connections.mysql.host'), ['localhost', '127.0.0.1', '::1'], true)
            && $database === 'manha_landing_page';

        if (! $isPreview && ! $isLocalStore) {
            throw new RuntimeException('Starter catalog is limited to the local store and its preview database.');
        }

        $assetRoot = '/assets/chowdhry-mart/';
        $entries = [
            ['skincare', 'Skincare', 'gentle-daily-cleanser', 'Gentle Daily Cleanser', 'cleanser', 690, 590, 'An everyday face cleanser for your skincare routine.'],
            ['makeup', 'Makeup', 'rose-satin-lipstick', 'Rose Satin Lipstick', 'lipstick', 780, 650, 'A dusty rose lipstick with a satin finish.'],
            ['haircare', 'Haircare', 'hydrating-shampoo', 'Hydrating Shampoo', 'shampoo', 990, null, 'A hydrating shampoo for your regular wash routine.'],
            ['bath-and-body', 'Bath & Body', 'soft-skin-body-lotion', 'Soft Skin Body Lotion', 'lotion', 850, null, 'An everyday body lotion in a pump bottle.'],
            ['fragrance', 'Fragrance', 'blush-eau-de-parfum', 'Blush Eau de Parfum', 'fragrance', 1590, 1390, 'A soft floral fragrance in a glass spray bottle.'],
        ];

        foreach (['banner', ...array_column($entries, 4)] as $image) {
            if (! is_file(public_path(ltrim($assetRoot, '/').$image.'.webp'))) {
                throw new RuntimeException("Missing catalog image: $image");
            }
        }

        DB::transaction(function () use ($entries, $assetRoot) {
            $legacyCategories = Category::whereIn('slug', ['kmbo-pzakej', 'rsuner-acar', 'grur-mangser-acar', 'khejurer-acar', 'czapa-sutki']);

            Product::whereIn('category_id', (clone $legacyCategories)->select('id'))
                ->whereIn('id', [177, 178, 179, 180])->update(['status' => false]);
            $legacyCategories->update(['is_active' => false]);

            $brand = CatalogAttribute::firstOrCreate(['type' => 'brands', 'name' => 'Chowdhry Mart'], ['is_active' => true]);

            foreach ($entries as $index => [$categorySlug, $categoryName, $productSlug, $productName, $image, $price, $salePrice, $description]) {
                $imageUrl = $assetRoot.$image.'.webp';
                $category = Category::firstOrCreate(['slug' => $categorySlug], [
                    'name' => $categoryName,
                    'serial' => $index + 1,
                    'image' => $imageUrl,
                    'is_active' => true,
                    'is_popular' => true,
                    'show_on_home' => $index < 3,
                    'show_on_sidebar' => true,
                ]);

                Product::firstOrCreate(['slug' => $productSlug], [
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'sku' => 'CM-'.strtoupper($image),
                    'name' => $productName,
                    'description' => '<p>'.$description.'</p>',
                    'featured_image_one' => $imageUrl,
                    'regular_price' => $price,
                    'sale_price' => $salePrice,
                    'stock' => 20,
                    'unit' => 'piece',
                    'status' => true,
                    'new_arrival' => true,
                    'best_product' => $index < 3,
                ]);
            }

            $this->expandCatalog($assetRoot, $brand);

            $banner = Banner::where('image', '/storage/media/images/ff15bfc2-1ac6-4802-9c8f-0ac56169418d.webp')->first();
            if ($banner) {
                $banner->update(['image' => $assetRoot.'banner.webp']);
            } else {
                Banner::firstOrCreate(['image' => $assetRoot.'banner.webp'], ['serial' => 1]);
            }

            $settings = SiteSetting::current();
            $settings['company_name'] = 'Chowdhry Mart';
            if (empty($settings['marquee']) || preg_match('/\p{Bengali}/u', $settings['marquee'])) {
                $settings['marquee'] = 'Explore skincare, makeup and everyday beauty essentials at Chowdhry Mart.';
            }
            if (empty($settings['header_location']) || preg_match('/\p{Bengali}/u', $settings['header_location'])) {
                $settings['header_location'] = 'Beauty, care and more';
            }
            unset($settings['preview_showcase']);
            SiteSetting::updateOrCreate(['id' => 1], ['data' => $settings]);

            $this->call(EnglishStorePoliciesSeeder::class);
        });
    }

    private function expandCatalog(string $assetRoot, CatalogAttribute $brand): void
    {
        $sections = [
            'skincare' => [
                'Rose Dew Face Serum' => [920, 'A rose-inspired face serum in a glass dropper bottle.'],
                'Daily Moisture Cream' => [850, 'A face cream for the daily moisturizing step.'],
                'Rose Water Toner' => [620, 'A rose water toner for use after cleansing.'],
                'Overnight Comfort Cream' => [1100, 'A face cream for an evening skincare routine.'],
                'Soft Melt Cleansing Balm' => [890, 'A cleansing balm for removing makeup at the end of the day.'],
                'Refreshing Eye Gel' => [740, 'An eye-area gel in a compact squeeze tube.'],
                'Hydrating Face Mist' => [590, 'A facial mist in a spray bottle.'],
                'Pink Clay Face Mask' => [820, 'A pink clay mask in a squeeze tube.'],
                'Soft Glow Facial Oil' => [1050, 'A facial oil in a glass bottle with a precision dropper.'],
            ],
            'makeup' => [
                'Petal Shine Lip Gloss' => [540, 'A pink lip gloss with a wand applicator and a glossy finish.'],
                'Soft Rose Powder Blush' => [720, 'A rose-toned powder blush in a mirrored compact.'],
                'Classic Black Mascara' => [850, 'A black mascara with a spiral brush applicator.'],
                'Precision Liquid Eyeliner' => [590, 'A black liquid eyeliner pen with a fine felt tip.'],
                'Rose Neutral Eyeshadow Palette' => [1290, 'A nine-pan eyeshadow palette with rose and neutral shades.'],
                'Fine Tip Brow Pencil' => [460, 'A fine brow pencil with a spoolie on the opposite end.'],
                'Everyday Skin Tint' => [980, 'A liquid complexion tint in a glass bottle.'],
                'Soft Finish Concealer' => [690, 'A liquid concealer with a wand applicator.'],
                'Pearl Glow Highlighter' => [790, 'A pressed powder highlighter with a pearly finish.'],
            ],
            'haircare' => [
                'Daily Hydrating Conditioner' => [890, 'A rinse-out conditioner in a pump bottle.'],
                'Deep Care Hair Mask' => [1050, 'A rinse-out conditioning mask in a wide-mouth jar.'],
                'Silk Finish Hair Oil' => [820, 'A hair oil in a dropper bottle for application to the lengths and ends.'],
                'Daily Leave-In Spray' => [760, 'A leave-in hair spray for a daily styling routine.'],
                'Refresh Scalp Scrub' => [890, 'A textured scrub for a pre-wash scalp routine.'],
                'Soft Definition Curl Cream' => [790, 'A styling cream for curls in a squeeze tube.'],
                'Fresh Day Dry Shampoo' => [720, 'A dry shampoo spray for use between washes.'],
                'Styling Heat Protectant Spray' => [870, 'A pre-styling spray for use before heat styling.'],
                'Sleek Finish Hair Serum' => [950, 'A finishing hair serum in a pump bottle.'],
            ],
        ];

        Category::whereIn('slug', array_keys($sections))->update(['show_on_home' => true]);
        Category::whereIn('slug', ['bath-and-body', 'fragrance'])->update(['show_on_home' => false]);

        $serial = 6;
        foreach (['nail-care' => 'Nail Care', 'beauty-tools' => 'Beauty Tools', 'sun-care' => 'Sun Care'] as $slug => $name) {
            $imageUrl = $this->catalogImage($assetRoot, $slug);
            Category::firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'serial' => $serial++,
                'image' => $imageUrl,
                'is_active' => true,
                'is_popular' => true,
                'show_on_home' => false,
                'show_on_sidebar' => true,
            ]);
        }

        foreach ($sections as $categorySlug => $products) {
            $category = Category::where('slug', $categorySlug)->firstOrFail();
            $index = 0;

            foreach ($products as $name => [$price, $description]) {
                $slug = Str::slug($name);
                $imageUrl = $this->catalogImage($assetRoot, $categorySlug.'-'.(++$index));
                $product = Product::firstOrCreate(['slug' => $slug], [
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'sku' => 'CM-'.strtoupper($categorySlug).'-'.$index,
                    'name' => $name,
                    'description' => '<p>'.$description.'</p>',
                    'featured_image_one' => $imageUrl,
                    'regular_price' => $price,
                    'stock' => 20,
                    'unit' => 'piece',
                    'status' => true,
                    'new_arrival' => true,
                ]);
                if ($product->sku === 'CM-'.strtoupper($categorySlug).'-'.$index && blank($product->description)) {
                    $product->update(['description' => '<p>'.$description.'</p>']);
                }
            }
        }

        $facialOil = Product::where('slug', 'soft-glow-facial-oil')
            ->where('featured_image_one', $assetRoot.'skincare-9.webp')
            ->first();
        if ($facialOil) {
            $facialOil->images()->firstOrCreate([
                'path' => $this->catalogImage($assetRoot, 'soft-glow-facial-oil-detail'),
            ]);

            if (blank($facialOil->description)) {
                $facialOil->update(['description' => '<p>A lightweight facial oil in a glass bottle with a precision dropper.</p>']);
            }
        }
    }

    private function catalogImage(string $assetRoot, string $name): string
    {
        $url = $assetRoot.$name.'.webp';
        if (! is_file(public_path(ltrim($url, '/')))) {
            throw new RuntimeException("Missing catalog image: $name");
        }

        return $url;
    }
}
