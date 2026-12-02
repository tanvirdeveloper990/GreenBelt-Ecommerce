<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);Illuminate\Support\Facades\DB::purge('sqlite');
if (Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]) !== 0) {
    throw new RuntimeException('Could not migrate the test database.');
}
App\Models\SiteSetting::updateOrCreate(['id'=>1], ['data'=>['company_name'=>'Test','header_logo'=>'/storage/old.png']]);
$library=new class extends App\Services\MediaLibrary {public array $deleted=[];public function selectedImage(string $url):string{return $url;}public function discardFailedUpload(string $url):bool{$this->deleted[]=$url;return true;}};
$r=Illuminate\Http\Request::create('/admin/settings','POST',['company_name'=>'Test','header_logo_path'=>'/storage/new.png']);$app->instance('request',$r);$r->setUserResolver(fn()=>(new App\Models\User)->forceFill(['is_admin'=>true,'is_super_admin'=>true]));
(new App\Http\Controllers\StoreContentController)->saveSettings($r,$library);
if(App\Models\SiteSetting::current()['header_logo']!=='/storage/new.png'||count($library->deleted))throw new RuntimeException('Logo replacement removed previous media');
echo "PASS: Logo updated without deleting previous media\n";

$saveBanners = function (array $values) use ($app, $library) {
    $request = Illuminate\Http\Request::create('/admin/settings', 'POST', $values + [
        'company_name' => 'Test',
        'header_location' => 'Faridpur',
        'update_offer_banners' => true,
    ]);
    $app->instance('request', $request);
    $request->setUserResolver(fn () => (new App\Models\User)->forceFill(['is_admin' => true, 'is_super_admin' => true]));
    (new App\Http\Controllers\StoreContentController)->saveSettings($request, $library);
};
$paths = ['/storage/offer-one.png', '/storage/offer-two.png'];
$saveBanners(['offer_banner_paths' => $paths]);
$settings = App\Models\SiteSetting::current();
if ($settings['header_location'] !== 'Faridpur' || $settings['offer_banners'] !== $paths
    || ! isset($library->referencedUrls()[$paths[0]], $library->referencedUrls()[$paths[1]])) {
    throw new RuntimeException('Header location or offer banners were not saved and protected.');
}
$saveBanners([]);
if (App\Models\SiteSetting::current()['offer_banners'] !== [] || $library->deleted) {
    throw new RuntimeException('Clearing offer banners should retain the media library files.');
}
echo "PASS: Header location and multiple offer banners save, stay in use, and can be detached\n";
