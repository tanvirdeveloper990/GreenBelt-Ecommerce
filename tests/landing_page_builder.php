<?php
// Landing page builder: management, sanitising, publishing, public page, order form → checkout.
// Runs inside a transaction that is rolled back, like the other scripts in tests/.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\LandingPublicController;
use App\Http\Controllers\LandingTemplateController;
use App\Models\LandingPage;
use App\Models\LandingPageTemplate;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\LandingPages\Catalog;
use App\Services\LandingPages\Sanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

function check($ok, $message)
{
    if (! $ok) {
        throw new RuntimeException('FAIL: '.$message);
    }
    echo "PASS: $message\n";
}
function req(string $uri, string $method, array $data, ?User $user, bool $json = false)
{
    global $app;
    $request = Request::create($uri, $method, $data);
    if ($json) {
        $request->headers->set('Accept', 'application/json');
    } else {
        $request->headers->set('X-Inertia', 'true');
    }
    $app->instance('request', $request);
    $request->setUserResolver(fn () => $user);
    $request->setLaravelSession($app->make('session.store'));

    return $request;
}
function props($response)
{
    return (new ReflectionProperty($response, 'props'))->getValue($response);
}

DB::beginTransaction();
try {
    $tag = 'landing-test-'.bin2hex(random_bytes(4));
    $admin = User::forceCreate(['name' => 'Landing admin', 'email' => $tag.'@example.test', 'password' => bin2hex(random_bytes(16)), 'is_admin' => true, 'is_super_admin' => true]);
    $limited = User::forceCreate(['name' => 'Limited admin', 'email' => $tag.'-limited@example.test', 'password' => bin2hex(random_bytes(16)), 'is_admin' => true, 'is_super_admin' => false]);
    $customer = User::create(['name' => 'Landing customer', 'email' => $tag.'-c@example.test', 'password' => bin2hex(random_bytes(16))]);
    $product = Product::create(['name' => 'Landing fixture product', 'regular_price' => 1000, 'sale_price' => 750, 'stock' => 10, 'status' => true, 'unit' => 'piece']);
    $product->forceFill(['approval_status' => 'approved'])->save();

    $pages = new LandingPageController;
    $public = new LandingPublicController;
    $templates = new LandingTemplateController;

    // ---- permissions ----
    try {
        $pages->index(req('/admin/landing-pages', 'GET', [], $limited));
        throw new RuntimeException('FAIL: admin without permission opened landing pages');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
        check($e->getStatusCode() === 403, 'Admins without landing_pages.manage get 403');
    }

    // ---- templates install + create from template ----
    $templates->index(req('/admin/landing-templates', 'GET', [], $admin));
    $system = LandingPageTemplate::where('is_system', true)->where('kind', 'page')->count();
    check($system >= 10, "System template library installed ($system page templates)");
    $classic = LandingPageTemplate::where('system_key', 'product-classic')->firstOrFail();
    check(collect($classic->content['root'])->count() > 5, 'Product template stores a structured component tree');

    $response = $pages->store(req('/admin/landing-pages', 'POST', ['title' => 'Summer Sale Test', 'product_id' => $product->id, 'template_id' => $classic->id], $admin));
    $page = LandingPage::latest('id')->firstOrFail();
    check($page->slug === 'summer-sale-test' && $page->status === 'draft', 'Page created as draft with slug from the title');
    check(count($page->draft_content['root']) === count($classic->content['root']), 'Imported template content copied into the page');
    $pages->store(req('/admin/landing-pages', 'POST', ['title' => 'Summer Sale Test'], $admin));
    check(LandingPage::latest('id')->first()->slug === 'summer-sale-test-2', 'Duplicate titles get a unique slug');

    // ---- editor props ----
    $editor = props($pages->edit(req("/admin/landing-pages/{$page->id}/edit", 'GET', [], $admin), $page));
    check(isset($editor['catalog']['products']->{$product->id}) && $editor['catalog']['products']->{$product->id}['price'] === 750.0, 'Editor receives live product data (sale price)');

    // ---- sanitising on save ----
    $root = $page->draft_content['root'];
    $root[] = ['id' => 'evil', 'type' => 'section', 'props' => ['boxed' => true], 'style' => ['desktop' => ['paddingTop' => '10px', 'bgImage' => 'javascript:alert(1)', 'color' => 'red;}</style><script>', 'unknownKey' => '1']], 'advanced' => ['customCss' => 'selector{color:red}</style><script>alert(1)</script>@import url(x);', 'cssId' => 'bad id!'], 'children' => [
        ['id' => 'h1', 'type' => 'heading', 'props' => ['text' => '<b>Hi</b><script>x</script>', 'link' => 'javascript:alert(1)'], 'style' => [], 'advanced' => []],
        ['id' => 'html1', 'type' => 'html', 'props' => ['code' => '<p onclick="x()">ok</p><script>alert(1)</script><iframe src="https://www.youtube.com/embed/abc"></iframe>'], 'style' => [], 'advanced' => []],
        ['id' => 'x1', 'type' => 'not-a-widget', 'props' => [], 'style' => [], 'advanced' => []],
    ]];
    $settings = $page->settings;
    $settings['customJs'] = 'alert("limited")';
    $save = $pages->save(req("/admin/landing-pages/{$page->id}", 'PUT', [
        'version' => $page->version, 'mode' => 'save', 'title' => 'Summer Sale Test', 'slug' => 'summer-sale-test', 'product_id' => $product->id,
        'content' => ['root' => $root], 'settings' => $settings,
    ], $admin, true), $page);
    check($save->getStatusCode() === 200, 'Manual save succeeds');
    $page->refresh();
    $evil = collect($page->draft_content['root'])->firstWhere('id', 'evil');
    check(! isset($evil['style']['desktop']['bgImage']) && ! isset($evil['style']['desktop']['color']) && ! isset($evil['style']['desktop']['unknownKey']), 'Unsafe CSS values, script URLs and unknown style keys are dropped');
    check(! str_contains($evil['advanced']['customCss'], '<') && ! str_contains($evil['advanced']['customCss'], '@import') && ! isset($evil['advanced']['cssId']), 'Custom CSS cannot break out of <style> or import; invalid ids removed');
    check(count($evil['children']) === 2, 'Unknown element types are removed');
    check($evil['children'][0]['props']['text'] === 'Hix' && $evil['children'][0]['props']['link'] === '', 'Text is stripped of tags and javascript: links removed');
    $code = $evil['children'][1]['props']['code'];
    check(! str_contains($code, '<script') && ! str_contains($code, 'onclick') && str_contains($code, 'youtube.com/embed'), 'HTML widget purified (no scripts/handlers, safe embeds kept)');
    check($page->settings['customJs'] === 'alert("limited")', 'Super admin can store custom JavaScript');
    check($page->revisions()->count() === 1, 'Manual save creates a revision');

    // Version conflict (another tab)
    $conflict = $pages->save(req("/admin/landing-pages/{$page->id}", 'PUT', ['version' => $page->version - 1, 'mode' => 'autosave', 'title' => 'x', 'slug' => 'summer-sale-test', 'content' => ['root' => []], 'settings' => $settings], $admin, true), $page);
    check($conflict->getStatusCode() === 409 && count($page->fresh()->draft_content['root']) > 0, 'Stale editor tab gets a 409 conflict instead of overwriting');

    // ---- draft is not public ----
    try {
        $public->show(req('/pages/summer-sale-test', 'GET', [], null), 'summer-sale-test');
        throw new RuntimeException('FAIL: draft page was public');
    } catch (Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) {
        echo "PASS: Draft pages return 404 on the public URL\n";
    }
    $preview = props($pages->preview(req("/admin/landing-pages/{$page->id}/preview", 'GET', [], $admin), $page));
    check($preview['preview'] === true && count($preview['content']['root']) > 0, 'Admin preview renders the draft');

    // ---- publish ----
    $publish = $pages->save(req("/admin/landing-pages/{$page->id}", 'PUT', ['version' => $page->version, 'mode' => 'publish', 'title' => 'Summer Sale Test', 'slug' => 'summer-sale-test', 'product_id' => $product->id, 'content' => $page->draft_content, 'settings' => $page->settings], $admin, true), $page);
    check($publish->getStatusCode() === 200 && $page->fresh()->isLive(), 'Publishing makes the page live');
    Cache::forget('landing-page:summer-sale-test');
    $live = $public->show(req('/pages/summer-sale-test', 'GET', [], null), 'summer-sale-test');
    $liveProps = props($live);
    check($liveProps['catalog']['products']->{$product->id}['name'] === 'Landing fixture product', 'Public page includes live product data');
    check(! isset($liveProps['settings']['customJs']) && ! isset($liveProps['settings']['headScripts']), 'Scripts are not exposed in page props (printed by the server only)');
    $viewData = (new ReflectionProperty($live, 'viewData'))->getValue($live);
    check(str_contains($viewData['landingSeo']['canonical'], '/pages/summer-sale-test') && $viewData['landingScripts']['customJs'] === 'alert("limited")', 'SEO canonical and authorised scripts reach the page head');

    // Draft edits after publishing do not leak to the public page
    $draftOnly = $page->fresh()->draft_content;
    $draftOnly['root'] = array_slice($draftOnly['root'], 0, 1);
    $pages->save(req("/admin/landing-pages/{$page->id}", 'PUT', ['version' => $page->fresh()->version, 'mode' => 'autosave', 'title' => 'Summer Sale Test', 'slug' => 'summer-sale-test', 'product_id' => $product->id, 'content' => $draftOnly, 'settings' => $page->fresh()->settings], $admin, true), $page->fresh());
    Cache::forget('landing-page:summer-sale-test');
    $stillLive = props($public->show(req('/pages/summer-sale-test', 'GET', [], null), 'summer-sale-test'));
    check(count($stillLive['content']['root']) > 1, 'Draft and published versions are kept separate');

    // Limited admin with manage permission but no scripts permission cannot change scripts
    $role = App\Models\Role::create(['name' => 'Landing editor '.$tag]);
    $role->permissions()->attach(App\Models\Permission::where('name', 'landing_pages.manage')->value('id'));
    $limited->forceFill(['role_id' => $role->id])->save();
    $limited->refresh();
    $fresh = $page->fresh();
    $s = $fresh->settings;
    $s['customJs'] = 'alert("hacked")';
    $pages->save(req("/admin/landing-pages/{$page->id}", 'PUT', ['version' => $fresh->version, 'mode' => 'save', 'title' => 'Summer Sale Test', 'slug' => 'summer-sale-test', 'product_id' => $product->id, 'content' => $fresh->draft_content, 'settings' => $s], $limited, true), $fresh);
    check($page->fresh()->settings['customJs'] === 'alert("limited")', 'Admins without landing_pages.scripts cannot change custom JavaScript');

    // ---- order form → existing checkout ----
    $before = Order::count();
    $checkout = (new CheckoutController)->store(req('/checkout', 'POST', [
        'customer_name' => 'Landing buyer', 'phone' => '01700000000', 'address' => 'Test address, Dhaka', 'area' => 'inside_dhaka',
        'payment_method' => 'cash_on_delivery', 'policy_accepted' => true, 'landing_page_id' => $page->id,
        'items' => [['product_id' => $product->id, 'variant_id' => null, 'quantity' => 2]], 'total' => 1, 'price' => 1,
    ], $customer));
    $order = Order::latest('id')->first();
    check(Order::count() === $before + 1 && $checkout->getStatusCode() === 303 && str_ends_with($checkout->headers->get('Location', ''), '/order-success/'.$order->id), 'Order form submits through the normal checkout');
    check($order->landing_page_id === $page->id && (float) $order->subtotal === 1500.0, 'Order linked to the landing page and priced on the server (client total ignored)');
    check($order->items()->first()->product_id === $product->id && $order->items()->first()->quantity === 2 && $product->fresh()->stock === 8, 'Order items saved and stock reserved');
    check($page->orders()->count() === 1, 'Landing page reports its orders');

    // ---- form submissions ----
    $public->submit(req('/pages/summer-sale-test/forms', 'POST', ['form_type' => 'lead', 'name' => 'Lead person', 'phone' => '01800000000', 'message' => '<b>Hello</b>'], null), 'summer-sale-test');
    $lead = App\Models\LandingPageSubmission::latest('id')->first();
    check($lead->landing_page_id === $page->id && $lead->phone === '01800000000', 'Lead form saved as a submission');
    try {
        $public->submit(req('/pages/summer-sale-test/forms', 'POST', ['form_type' => 'lead', 'phone' => '0180', 'website' => 'spam'], null), 'summer-sale-test');
        throw new RuntimeException('FAIL: honeypot accepted');
    } catch (Illuminate\Validation\ValidationException $e) {
        echo "PASS: Honeypot blocks spam submissions\n";
    }

    // ---- password protection ----
    $fresh = $page->fresh();
    $pages->save(req("/admin/landing-pages/{$page->id}", 'PUT', ['version' => $fresh->version, 'mode' => 'publish', 'title' => 'Summer Sale Test', 'slug' => 'summer-sale-test', 'product_id' => $product->id, 'password_action' => 'set', 'password' => 'secret123', 'content' => $fresh->draft_content, 'settings' => $fresh->settings], $admin, true), $fresh);
    Cache::forget('landing-page:summer-sale-test');
    $locked = props($public->show(req('/pages/summer-sale-test', 'GET', [], null), 'summer-sale-test'));
    check($locked['locked'] === true && $locked['content']['root'] === [], 'Password-protected page hides its content');

    // ---- duplicate / unpublish / delete ----
    $pages->duplicate(req("/admin/landing-pages/{$page->id}/duplicate", 'POST', [], $admin), $page->fresh());
    $copy = LandingPage::latest('id')->first();
    check($copy->status === 'draft' && $copy->slug !== $page->slug && ! $copy->published_content && ! $copy->password, 'Duplicate is a separate draft without password or published version');
    $pages->unpublish(req("/admin/landing-pages/{$page->id}/unpublish", 'POST', [], $admin), $page->fresh());
    check(! $page->fresh()->isLive(), 'Unpublish hides the page');
    $pages->destroy(req("/admin/landing-pages/{$copy->id}", 'DELETE', [], $admin), $copy);
    check(LandingPage::withTrashed()->find($copy->id)->trashed() && ! LandingPage::where('slug', 'summer-sale-test-copy')->exists(), 'Delete soft-deletes and frees the URL');

    // ---- classic and category landing templates ----
    app(App\Services\LandingPages\TemplateLibrary::class)->install(true);
    $library = LandingPageTemplate::where('is_system', true)->where('kind', 'page')->get();
    $categoryTemplates = $library->filter(fn ($template) => str_starts_with($template->system_key, 'category-'));
    $classicTemplates = $library->diff($categoryTemplates);
    check($classicTemplates->count() === 20 && $classicTemplates->where('category', 'furniture')->count() === 8, 'Classic templates are preserved');
    foreach (array_diff(array_keys(LandingPageTemplate::CATEGORIES), ['saved', 'section']) as $category) {
        $designs = $categoryTemplates->where('category', $category);
        check($designs->count() === 3 && $designs->pluck('thumbnail')->unique()->count() === 3, "$category has three new designs with distinct thumbnails");
    }
    check(LandingPageTemplate::where('system_key', 'product-classic')->value('id') === $classic->id, 'Existing templates keep their ids after the upgrade');
    $sanitizer = app(Sanitizer::class);
    foreach ($library as $template) {
        $json = json_encode($template->content, JSON_UNESCAPED_SLASHES);
        preg_match_all('#https?://[^"\s]+#', $json, $urls);
        $foreign = collect($urls[0])->reject(fn ($u) => str_starts_with($u, 'https://images.unsplash.com/photo-'));
        $types = [];
        $contentCopy = $template->content; array_walk_recursive($contentCopy, function ($value, $key) use (&$types) { if ($key === 'type') $types[] = $value; });
        $sections = count($template->content['root']);
        $roundTrip = $sanitizer->content($template->content);
        $isNew = str_starts_with($template->system_key, 'category-');
        $conversion = $isNew && in_array($template->category, ['digital', 'lead'], true) ? 'form' : 'order-form';
        if ($foreign->isNotEmpty() || ! in_array($conversion, $types) || ! in_array('site-footer', $types) || $sections < ($isNew ? 5 : 9) || count($roundTrip['root']) !== $sections || empty($template->settings['theme']['colors']['primary']) || ! $template->thumbnail) {
            throw new RuntimeException("FAIL: template {$template->system_key} is incomplete");
        }
        $created = LandingPage::create(['title' => $template->name, 'slug' => 'tpl-check-'.$template->id, 'status' => 'published', 'product_id' => $product->id, 'draft_content' => $template->content, 'published_content' => $template->content, 'settings' => $template->settings, 'published_settings' => $template->settings, 'published_at' => now()]);
        $rendered = props($public->show(req('/pages/'.$created->slug, 'GET', [], null), $created->slug));
        if (count($rendered['content']['root']) !== $sections || $rendered['settings']['theme']['colors']['primary'] !== $template->settings['theme']['colors']['primary']) {
            throw new RuntimeException("FAIL: template {$template->system_key} did not render");
        }
        Cache::forget('landing-page:'.$created->slug);
    }
    echo "PASS: All templates render and retain their conversion form, footer, theme, and thumbnails
";
    $usable = LandingPageTemplate::where('system_key', 'furniture')->first();
    $pages->store(req('/admin/landing-pages', 'POST', ['title' => 'From luxury template', 'product_id' => $product->id, 'template_id' => $usable->id], $admin));
    $fromTemplate = LandingPage::latest('id')->first();
    check($fromTemplate->settings['theme']['fonts']['heading'] === 'Noto Serif Bengali' && count($fromTemplate->draft_content['root']) === count($usable->content['root']), 'Use this template copies layout and theme into a new page');
    $tagged = [];
    $draftCopy = $fromTemplate->draft_content; array_walk_recursive($draftCopy, function ($value, $key) use (&$tagged) { if ($key === 'qk') $tagged[$value] = true; });
    check(isset($tagged['headline'], $tagged['subheadline'], $tagged['ctaPrimary'], $tagged['heroImage'], $tagged['specs'], $tagged['trust']), 'Quick Customize fields are tagged in the template');
    $s2 = $fromTemplate->settings;
    $s2['business'] = ['name' => 'Test Furniture', 'phone' => '01711-000000', 'whatsapp' => '8801711000000', 'logo' => 'javascript:alert(1)', 'email' => 'bad', 'address' => '<b>Dhaka</b>', 'facebook' => 'https://facebook.com/test'];
    $s2['theme']['colors']['primary'] = '#123456';
    $s2['theme']['colors']['evil'] = 'red;}</style>';
    $pages->save(req("/admin/landing-pages/{$fromTemplate->id}", 'PUT', ['version' => $fromTemplate->version, 'mode' => 'save', 'title' => $fromTemplate->title, 'slug' => $fromTemplate->slug, 'product_id' => $product->id, 'content' => $fromTemplate->draft_content, 'settings' => $s2], $admin, true), $fromTemplate);
    $saved = $fromTemplate->fresh()->settings;
    check($saved['business']['name'] === 'Test Furniture' && $saved['business']['logo'] === '' && $saved['business']['email'] === '' && $saved['business']['address'] === 'Dhaka', 'Business info saved and sanitised');
    check($saved['theme']['colors']['primary'] === '#123456' && ! isset($saved['theme']['colors']['evil']), 'Page theme colours saved, unsafe values dropped');

    // ---- smart generator ----
    $second = Product::create(['name' => 'Landing fixture table', 'regular_price' => 500, 'stock' => 4, 'status' => true, 'unit' => 'piece', 'description' => '<ul><li>Solid build for daily use</li><li>Easy to clean surface</li></ul>']);
    $second->forceFill(['approval_status' => 'approved'])->save();
    $product->update(['description' => '<ul><li>Comfortable deep seat cushions</li><li>Soft breathable fabric cover</li><li>Fits small living rooms</li></ul>']);
    $gen = new App\Http\Controllers\LandingGeneratorController;
    $prep = $gen->prepare(req('/admin/landing-generator/prepare', 'POST', ['mode' => 'single', 'product_ids' => [$product->id]], $admin, true), app(App\Services\LandingPages\ProductFacts::class), app(App\Services\LandingPages\TemplateRecommender::class), app(App\Services\LandingPages\ContentWriter::class))->getData(true);
    check($prep['products'][0]['price'] == 750 && count($prep['content']['benefits']) === 3, 'Prepare maps real product data and takes benefits from the description');
    $sofa = App\Services\LandingPages\ProductFacts::class;
    $reco = app(App\Services\LandingPages\TemplateRecommender::class)->recommend([['name' => 'Velvet 3 seater sofa', 'category' => 'Sofa', 'subcategory' => null, 'child_category' => null, 'description_points' => [], 'description_text' => '']]);
    check($reco['best']['key'] === 'furniture', 'Sofa products get the Luxury Sofa template as best match');
    $reco2 = app(App\Services\LandingPages\TemplateRecommender::class)->recommend([['name' => 'Vitamin C face serum', 'category' => 'Skincare', 'subcategory' => null, 'child_category' => null, 'description_points' => [], 'description_text' => '']]);
    check($reco2['best']['key'] === 'beauty', 'Skincare products get the Beauty template as best match');
    $payload = ['generation_key' => 'test-'.$tag, 'mode' => 'single', 'product_ids' => [$product->id], 'template_id' => LandingPageTemplate::where('system_key', 'furniture')->value('id'), 'title' => 'Generated sofa page', 'style' => 'dark', 'use_product_images' => true, 'sticky' => true, 'whatsapp' => true, 'stock_indicator' => true, 'discount_badge' => true, 'comparison' => false];
    $made = $gen->generate(req('/admin/landing-generator/generate', 'POST', $payload, $admin, true), app(App\Services\LandingPages\SmartGenerator::class), app(App\Services\LandingPages\QualityCheck::class))->getData(true);
    $again = $gen->generate(req('/admin/landing-generator/generate', 'POST', $payload, $admin, true), app(App\Services\LandingPages\SmartGenerator::class), app(App\Services\LandingPages\QualityCheck::class))->getData(true);
    check($made['page']['id'] === $again['page']['id'], 'Generating twice with the same key does not create a duplicate page');
    $genPage = LandingPage::find($made['page']['id']);
    $json = json_encode($genPage->draft_content, JSON_UNESCAPED_UNICODE);
    check(! str_contains($json, '"counter"') && ! str_contains($json, 'সাবরিনা আহমেদ') && ! str_contains($json, '"mode":"evergreen"'), 'Generated page has no sample stats, sample testimonials or fake per-visitor countdowns');
    check(str_contains($json, 'Comfortable deep seat cushions'), 'Benefits from the product description are used');
    check($genPage->settings['theme']['colors']['primary'] === App\Services\LandingPages\StylePresets::all()['dark']['theme']['colors']['primary'], 'Design style preset applied to the generated page');
    check($genPage->product_id === $product->id && $genPage->status === 'draft' && $made['quality']['total'] === 12, 'Generated page is a draft linked to the product, with a 12-point quality check');
    // Unverifiable AI numbers are dropped.
    $writer = app(App\Services\LandingPages\ContentWriter::class);
    $validate = (new ReflectionMethod($writer, 'validate'));
    $clean = $validate->invoke($writer, ['benefits' => [['title' => '5 বছরের ওয়ারেন্টি', 'text' => 'x'], ['title' => 'নরম কুশন', 'text' => 'আরামদায়ক']], 'headlines' => ['৳750 এ সোফা', '৳999 এ সোফা']], ['products' => [['price' => 750.0]]]);
    check(count($clean['benefits']) === 1 && $clean['headlines'] === ['৳750 এ সোফা'], 'AI copy with numbers that are not in the product data is rejected');
    $noAi = new App\Services\LandingPages\AiClient;
    if (! $noAi->available()) {
        try {
            $noAi->json('x', 'y', ['type' => 'object']);
            throw new RuntimeException('FAIL: AI call without key succeeded');
        } catch (Illuminate\Validation\ValidationException $e) {
            echo "PASS: AI features report a clear error when no API key is configured\n";
        }
    }
    // Assistant operations are filtered on the server.
    $ops = (new ReflectionMethod($gen, 'validateOps'))->invoke($gen, ['summary' => 'ok', 'operations' => [
        ['op' => 'set_style', 'target_id' => 'a1', 'key' => 'bgColor', 'value' => '#111111', 'device' => 'desktop', 'preset' => null],
        ['op' => 'set_style', 'target_id' => 'a1', 'key' => 'bgImage', 'value' => 'javascript:alert(1)', 'device' => 'desktop', 'preset' => null],
        ['op' => 'set_text', 'target_id' => 'locked1', 'key' => 'text', 'value' => 'x', 'device' => null, 'preset' => null],
        ['op' => 'remove', 'target_id' => 'missing', 'key' => null, 'value' => null, 'device' => null, 'preset' => null],
        ['op' => 'set_text', 'target_id' => 'h1', 'key' => 'text', 'value' => '<script>x</script>Hello', 'device' => null, 'preset' => null],
    ]], collect([['id' => 'a1', 'type' => 'section'], ['id' => 'locked1', 'type' => 'heading', 'locked' => true], ['id' => 'h1', 'type' => 'heading']])->keyBy('id'), ['cta']);
    check(count($ops['operations']) === 2 && $ops['operations'][1]['value'] === 'xHello', 'AI assistant operations are limited to safe edits on existing, unlocked elements');

    // ---- bundles ----
    $bundleRes = $gen->saveBundle(req('/admin/landing-generator/bundles', 'POST', ['name' => 'Sofa + table', 'product_ids' => [$product->id, $second->id], 'discount_type' => 'percent', 'discount_value' => 10], $admin, true))->getData(true);
    check($bundleRes['pricing']['original'] == 1250 && $bundleRes['pricing']['price'] == 1125, 'Bundle price computed from real product prices');
    (new CheckoutController)->store(req('/checkout', 'POST', [
        'customer_name' => 'Bundle buyer', 'phone' => '01700000001', 'address' => 'Dhaka', 'area' => 'inside_dhaka', 'payment_method' => 'cash_on_delivery', 'policy_accepted' => true,
        'items' => [['product_id' => $product->id, 'quantity' => 1], ['product_id' => $second->id, 'quantity' => 1]],
    ], $customer));
    $bundleOrder = Order::latest('id')->first();
    check((float) $bundleOrder->bundle_discount === 125.0 && (float) $bundleOrder->subtotal === 1250.0 && (float) $bundleOrder->total === 1125.0 + (float) $bundleOrder->delivery_fee, 'Checkout applies the bundle discount on the server');
    (new CheckoutController)->store(req('/checkout', 'POST', [
        'customer_name' => 'Single buyer', 'phone' => '01700000002', 'address' => 'Dhaka', 'area' => 'inside_dhaka', 'payment_method' => 'cash_on_delivery', 'policy_accepted' => true,
        'items' => [['product_id' => $second->id, 'quantity' => 1]],
    ], $customer));
    check((float) Order::latest('id')->first()->bundle_discount === 0.0, 'No bundle discount when the bundle is incomplete');

    // ---- catalog collections ----
    $catalog = app(Catalog::class)->forTree([['id' => 'c1', 'type' => 'product-collection', 'props' => ['source' => 'manual', 'productIds' => [$product->id], 'limit' => 4]]], null);
    check($catalog['collections']->c1 === [$product->id], 'Product grid widgets resolve real products');
    check(app(Sanitizer::class)->url('javascript:alert(1)') === '' && app(Sanitizer::class)->url('#order') === '#order', 'URL sanitizer allows anchors and blocks javascript:');
    Cache::forget('landing-page:summer-sale-test');
} finally {
    DB::rollBack();
}
echo "All landing page builder checks passed.\n";
