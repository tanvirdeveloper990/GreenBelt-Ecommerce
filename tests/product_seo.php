<?php

use App\Http\Controllers\ProductController;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\MediaLibrary;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => ':memory:',
    'cache.default' => 'array',
    'session.driver' => 'array',
]);
DB::purge('sqlite');

function check(bool $passed, string $message): void
{
    if (! $passed) {
        throw new RuntimeException($message);
    }
    echo "PASS: $message\n";
}

check(Artisan::call('migrate', ['--force' => true]) === 0, 'Schema migrates');
$seoMigration = require __DIR__.'/../database/migrations/2026_11_21_000001_add_seo_to_products.php';
$seoMigration->down();
$category = Category::create(['name' => 'Sarees', 'slug' => 'sarees', 'serial' => 1]);
$legacy = Product::create(['name' => 'Cotton Saree', 'category_id' => $category->id, 'regular_price' => 100, 'stock' => 1, 'status' => true]);
$seoMigration->up();
check($legacy->refresh()->slug === 'cotton-saree', 'Migration backfills existing products');

$admin = (new User)->forceFill(['is_admin' => true, 'is_super_admin' => true]);
$controller = new ProductController;
$library = new MediaLibrary;
$save = function (array $data, ?Product $product = null) use ($category, $admin, $app, $controller, $library): void {
    $request = Request::create('/admin/products'.($product ? '/'.$product->id : ''), 'POST', $data + [
        'category_id' => $category->id,
        'regular_price' => 100,
        'stock' => 1,
        'status' => true,
        'new_arrival' => false,
    ]);
    $app->instance('request', $request);
    $request->setUserResolver(fn () => $admin);
    $request->setLaravelSession($app->make('session.store'));
    $controller->save($request, $library, $product);
};

$name = 'নীল শাড়ি & Silk';
$save(['name' => $name, 'meta_title' => 'Blue "Silk" Saree', 'meta_description' => 'Shop silk & cotton.']);
$product = Product::latest('id')->firstOrFail();
check($product->slug === 'নীল-শাড়ি-silk', 'Bangla and English are preserved in the same slug');
$save(['name' => $name]);
check(Product::latest('id')->value('slug') === $product->slug.'-2', 'Duplicate names get unique slugs');
$save(['name' => '123']);
check(Product::latest('id')->value('slug') === 'product-123', 'Numeric titles cannot collide with legacy ID routes');

$url = 'http://localhost'.$product->publicPath();
$response = $kernel->handle(Request::create($url));
$html = $response->getContent();
check($response->isOk() && str_contains($html, '<title inertia>Blue &quot;Silk&quot; Saree</title>'), 'Bangla product URL serves its escaped title in the initial HTML');
check(str_contains($html, 'name="description" content="Shop silk &amp; cotton."'), 'Initial HTML includes the SEO description');
check(str_contains($html, 'rel="canonical" href="'.$url.'"') && str_contains($html, 'property="og:type" content="product"'), 'HTML includes the slug canonical and social metadata');

$visit = Request::create($url, 'GET', [], [], [], [
    'HTTP_X_INERTIA' => 'true',
    'HTTP_ACCEPT' => 'text/html, application/xhtml+xml',
]);
$visit->headers->set('X-Inertia-Version', app(App\Http\Middleware\HandleInertiaRequests::class)->version($visit));
$inertia = $kernel->handle($visit);
$page = json_decode($inertia->getContent(), true);
check($inertia->isOk() && $inertia->headers->get('X-Inertia') === 'true'
    && $page['component'] === 'Storefront/ProductDetails'
    && $page['props']['product']['url'] === $product->publicPath(), 'Inertia product visits get slug URLs and page data without a document reload');

$legacyResponse = $kernel->handle(Request::create('http://localhost/product/'.$product->id.'?ref=catalog'));
check($legacyResponse->getStatusCode() === 301 && $legacyResponse->headers->get('Location') === $url.'?ref=catalog', 'Old ID URLs redirect to the slug and preserve query parameters');

$save(['name' => $name, 'slug' => 'New Custom URL', 'meta_title' => 'Edited title', 'meta_description' => 'Edited description'], $product);
check($product->refresh()->slug === 'new-custom-url' && $product->meta_title === 'Edited title' && $product->meta_description === 'Edited description', 'Editing saves the slug and SEO fields');
$product->update(['status' => false]);
check($kernel->handle(Request::create('http://localhost'.$product->publicPath()))->getStatusCode() === 404, 'Hidden products stay inaccessible by slug');
