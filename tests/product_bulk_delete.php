<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);
Illuminate\Support\Facades\DB::purge('sqlite');
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
Schema::create('products', function ($t) { $t->id(); $t->string('name'); $t->string('featured_image_one')->nullable(); $t->string('featured_image_two')->nullable(); $t->timestamps(); });
foreach (['product_images'=>'path','product_variants'=>'image_path'] as $table=>$column) Schema::create($table,function($t)use($column){$t->id();$t->foreignId('product_id')->constrained()->cascadeOnDelete();$t->string($column)->nullable();});
DB::table('products')->insert([['id'=>1,'name'=>'One','featured_image_one'=>'shared.webp'],['id'=>2,'name'=>'Two','featured_image_one'=>'shared.webp'],['id'=>3,'name'=>'Keep','featured_image_one'=>null]]);
DB::table('product_images')->insert(['product_id'=>1,'path'=>'gallery.webp']);
DB::table('product_variants')->insert(['product_id'=>2,'image_path'=>'variant.webp']);
Schema::create('media_assets', function ($table) {
    $table->id();
    $table->string('path')->unique();
    $table->string('disk');
    $table->string('original_name');
    $table->string('mime_type');
    $table->integer('size_bytes');
    $table->integer('width')->nullable();
    $table->integer('height')->nullable();
    $table->integer('created_by')->nullable();
    $table->timestamps();
});
$disk = Illuminate\Support\Facades\Storage::fake('public');
$library = new App\Services\MediaLibrary;
$paths = ['gallery.webp', 'shared.webp', 'variant.webp'];
foreach ($paths as $path) {
    $disk->put($path, 'fixture');
    $library->register($path, $path);
}
DB::table('products')->whereIn('id', [1, 2])->update(['featured_image_one' => '/storage/shared.webp']);
DB::table('product_images')->update(['path' => '/storage/gallery.webp']);
DB::table('product_variants')->update(['image_path' => '/storage/variant.webp']);
$admin=(new App\Models\User)->forceFill(['is_admin'=>true,'is_super_admin'=>true]);
function req($ids,$admin) {global $app;$r=Illuminate\Http\Request::create('/admin/products/bulk-delete','POST',['ids'=>$ids]);$app->instance('request',$r);$r->setUserResolver(fn()=>$admin);return $r;}
function check($ok,$message){if(!$ok)throw new RuntimeException($message);echo "PASS: $message\n";}
$c=new App\Http\Controllers\ProductController;
try{$c->bulkDestroy(req([1,999],$admin));throw new RuntimeException('Invalid batch accepted');}catch(Illuminate\Validation\ValidationException $e){check(DB::table('products')->count()===3,'Invalid batch deletes nothing');}
try{$c->bulkDestroy(req([1],(new App\Models\User)->forceFill(['is_admin'=>false])));throw new RuntimeException('Unauthorized');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){check($e->getStatusCode()===403,'Bulk deletion requires product permission');}
$c->bulkDestroy(req([1,2],$admin));
check(DB::table('products')->pluck('id')->all()===[3],'Only selected products deleted');
check(DB::table('product_images')->count()===0 && DB::table('product_variants')->count()===0,'Product image links and variants removed');
DB::table('products')->where('id', 3)->update(['featured_image_one' => '/storage/shared.webp']);
$c->destroy(req([], $admin), App\Models\Product::findOrFail(3));
check(DB::table('products')->count() === 0, 'Single product is deleted');
foreach ($paths as $path) {
    check($disk->exists($path) && App\Models\MediaAsset::where('path', $path)->exists(), "Product deletion retains media record and file for $path");
}

