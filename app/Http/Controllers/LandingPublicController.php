<?php

namespace App\Http\Controllers;

use App\Models\LandingPage;
use App\Models\LandingPageSubmission;
use App\Services\LandingPages\Catalog;
use App\Services\LandingPages\Design;
use App\Services\LandingPages\PageDefaults;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Public landing pages: /pages/{slug}. Lightweight renderer, no editor code. */
class LandingPublicController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $page = LandingPage::where('slug', $slug)->first();
        abort_unless($page && $page->isLive(), 404);

        return $this->render($request, $page, PageDefaults::content($page->published_content), PageDefaults::settings($page->published_settings ?? $page->settings ?? []), false);
    }

    public function render(Request $request, LandingPage $page, array $content, array $settings, bool $preview)
    {
        Inertia::setRootView('landing');
        $locked = ! $preview && $page->password && ! $request->session()->get('landing_unlocked.'.$page->id);

        $payload = $locked ? null : ($preview
            ? $this->payload($page, $content, false)
            : Cache::remember('landing-page:'.$page->slug, 60, fn () => $this->payload($page, $content, true)));

        $seo = $settings['seo'];
        $store = PageDefaults::store();
        $robots = ($preview || ! $seo['index'] ? 'noindex' : 'index').','.(! $seo['follow'] ? 'nofollow' : 'follow');
        $user = $request->user();

        return Inertia::render('LandingPage', [
            'page' => ['id' => $page->id ?: null, 'title' => $page->title, 'slug' => $page->slug, 'url' => $page->id ? $page->publicUrl() : null],
            'locked' => (bool) $locked,
            'preview' => $preview,
            'content' => $payload['content'] ?? ['version' => 1, 'root' => []],
            'components' => (object) ($payload['components'] ?? []),
            'catalog' => $payload['catalog'] ?? null,
            'design' => Design::current(),
            'settings' => Arr::except($settings, ['customJs', 'headScripts', 'bodyScripts', 'tracking']),
            'store' => $store,
            'customer' => $user && ! $user->is_admin ? $user->only(['name', 'email', 'phone', 'address']) : null,
        ])->withViewData([
            'landingSeo' => [
                'title' => $seo['title'] ?: $page->title,
                'description' => $seo['description'],
                'keywords' => $seo['keywords'],
                'canonical' => $seo['canonical'] ?: ($page->id ? $page->publicUrl() : ''),
                'ogTitle' => $seo['ogTitle'] ?: ($seo['title'] ?: $page->title),
                'ogDescription' => $seo['ogDescription'] ?: $seo['description'],
                'ogImage' => $seo['ogImage'],
                'robots' => $robots,
                'siteName' => $store['company_name'] ?? '',
                'favicon' => $store['favicon'] ?? null,
            ],
            'landingFonts' => array_values(array_unique(array_filter(['Hind Siliguri', ...($settings['fonts'] ?? []), ...array_values($settings['theme']['fonts'] ?? []), ...array_values(Design::current()['fonts'])]))),
            'landingCustomFonts' => $settings['customFonts'] ?? [],
            'landingTracking' => $settings['tracking'] ?? [],
            'landingScripts' => $locked ? [] : Arr::only($settings, ['customJs', 'headScripts', 'bodyScripts']),
        ]);
    }

    private function payload(LandingPage $page, array $content, bool $public): array
    {
        $components = Catalog::components($content['root']);

        return [
            'content' => $content,
            'components' => $components,
            'catalog' => app(Catalog::class)->forTree($content['root'], $page->product_id, $components, $public),
        ];
    }

    public function unlock(Request $request, string $slug)
    {
        $page = LandingPage::where('slug', $slug)->firstOrFail();
        abort_unless($page->isLive(), 404);
        $password = $request->validate(['password' => 'required|string|max:100'])['password'];
        if (! $page->password || ! Hash::check($password, $page->password)) {
            return back()->withErrors(['password' => 'That password is not correct.']);
        }
        $request->session()->put('landing_unlocked.'.$page->id, true);

        return redirect('/pages/'.$page->slug);
    }

    public function submit(Request $request, string $slug)
    {
        $page = LandingPage::where('slug', $slug)->first();
        abort_unless($page && $page->isLive(), 404);
        $data = $request->validate([
            'form_type' => 'required|in:newsletter,contact,lead',
            'name' => 'nullable|string|max:160',
            'email' => 'nullable|required_if:form_type,newsletter|email|max:255',
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[+0-9()\s.\-]+$/'],
            'message' => 'nullable|string|max:5000',
            'fields' => 'nullable|array|max:20',
            'fields.*' => 'nullable|string|max:1000',
            'website' => 'nullable|max:0', // honeypot
        ], ['website.max' => 'Spam protection triggered.']);
        if (empty($data['email']) && empty($data['phone'])) {
            return back()->withErrors(['phone' => 'Please give a phone number or an email address.']);
        }
        LandingPageSubmission::create([
            'landing_page_id' => $page->id,
            'form_type' => $data['form_type'],
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'message' => $data['message'] ?? null,
            'data' => collect($data['fields'] ?? [])->mapWithKeys(fn ($value, $key) => [Str::limit(strip_tags((string) $key), 60, '') => strip_tags((string) $value)])->all(),
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', $data['form_type'] === 'newsletter' ? 'Thank you for subscribing!' : 'Thank you! We will contact you soon.');
    }
}
