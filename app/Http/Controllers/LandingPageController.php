<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\LandingPage;
use App\Models\LandingPageComponent;
use App\Models\LandingPageRevision;
use App\Models\LandingPageTemplate;
use App\Services\LandingPages\Catalog;
use App\Services\LandingPages\Design;
use App\Services\LandingPages\PageDefaults;
use App\Services\LandingPages\Sanitizer;
use App\Services\LandingPages\TemplateLibrary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LandingPageController extends Controller
{
    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()->hasPermission('landing_pages.manage'), 403);
    }

    private function canScripts(Request $request): bool
    {
        return (bool) $request->user()->is_super_admin || $request->user()->hasPermission('landing_pages.scripts');
    }

    public function index(Request $request)
    {
        $this->authorizeAccess($request);
        $filters = $request->validate([
            'search' => 'nullable|string|max:200',
            'status' => 'nullable|in:draft,published,scheduled',
            'sort' => 'nullable|in:updated,created,title,status',
            'direction' => 'nullable|in:asc,desc',
        ]);
        $sort = ['updated' => 'updated_at', 'created' => 'created_at', 'title' => 'title', 'status' => 'status'][$filters['sort'] ?? 'updated'];
        $direction = $filters['direction'] ?? ($sort === 'title' ? 'asc' : 'desc');
        $records = LandingPage::query()
            ->with(['product:id,name', 'updatedBy:id,name'])
            ->withCount('orders')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($q) => $q->where('title', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy($sort, $direction)->orderByDesc('id')
            ->paginate(20)->withQueryString()
            ->through(fn (LandingPage $page) => $this->summary($page));

        return Inertia::render('LandingPages', [
            'records' => $records,
            'filters' => $filters,
            'counts' => LandingPage::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    private function summary(LandingPage $page): array
    {
        return [
            'id' => $page->id, 'title' => $page->title, 'slug' => $page->slug, 'status' => $page->status,
            'live' => $page->isLive(), 'publish_at' => $page->publish_at?->toIso8601String(),
            'published_at' => $page->published_at?->toIso8601String(), 'updated_at' => $page->updated_at?->toIso8601String(),
            'created_at' => $page->created_at?->toIso8601String(), 'url' => $page->publicUrl(),
            'product' => $page->product?->only(['id', 'name']), 'orders' => $page->orders_count ?? 0,
            'updated_by' => $page->updatedBy?->name, 'has_password' => (bool) $page->password,
            'has_unpublished_changes' => $page->published_content && $page->draft_content != $page->published_content,
        ];
    }

    public function create(Request $request)
    {
        $this->authorizeAccess($request);
        app(TemplateLibrary::class)->install();

        return Inertia::render('LandingPageCreate', [
            'templates' => LandingPageTemplate::where('kind', 'page')->orderByDesc('is_system')->orderBy('category')->orderBy('name')
                ->get(['id', 'name', 'kind', 'category', 'description', 'thumbnail', 'is_system']),
            'categories' => LandingPageTemplate::CATEGORIES,
            'products' => app(Catalog::class)->search(null, 50),
            'selectedTemplate' => $request->integer('template') ?: null,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'product_id' => 'nullable|integer|exists:products,id',
            'template_id' => 'nullable|integer|exists:landing_page_templates,id',
        ]);
        $template = ! empty($data['template_id']) ? LandingPageTemplate::where('kind', 'page')->find($data['template_id']) : null;
        $content = app(Sanitizer::class)->content($template?->content ?? ['root' => []]);
        $settings = PageDefaults::settings(app(Sanitizer::class)->settings($template?->settings ?? [], [], false));
        $settings['seo']['title'] = $data['title'];
        $page = LandingPage::create([
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['slug'] ?? null ?: $data['title']),
            'status' => 'draft',
            'product_id' => $data['product_id'] ?? null,
            'draft_content' => $content,
            'settings' => $settings,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return redirect('/admin/landing-pages/'.$page->id.'/edit'.($template ? '?quick=1' : ''))->with('success', $template ? 'Template applied. Add your business and product details.' : 'Landing page created. Start designing!');
    }

    private function uniqueSlug(string $value, ?int $ignore = null): string
    {
        $base = Str::slug($value) ?: 'page';
        $base = Str::limit($base, 140, '');
        $slug = $base;
        $i = 2;
        while (LandingPage::withTrashed()->where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function edit(Request $request, LandingPage $landingPage)
    {
        $this->authorizeAccess($request);
        app(TemplateLibrary::class)->install();
        $content = PageDefaults::content($landingPage->draft_content);
        $components = LandingPageComponent::latest('id')->get(['id', 'name', 'content', 'updated_at']);

        return Inertia::render('LandingPageEditor', [
            'page' => $this->editorPage($landingPage),
            'content' => $content,
            'settings' => PageDefaults::settings($landingPage->settings ?? []),
            'design' => Design::current(),
            'components' => $components,
            'catalog' => app(Catalog::class)->forTree($content['root'], $landingPage->product_id, $components->pluck('content', 'id')->all(), false),
            'categories' => Category::where('is_active', true)->orderBy('serial')->get(['id', 'name']),
            'templates' => LandingPageTemplate::orderByDesc('is_system')->orderBy('name')->get(['id', 'name', 'kind', 'category', 'thumbnail', 'is_system', 'description']),
            'templateCategories' => LandingPageTemplate::CATEGORIES,
            'store' => PageDefaults::store(),
            'canScripts' => $this->canScripts($request),
            'ai' => app(\App\Services\LandingPages\AiClient::class)->status(),
            'stylePresets' => collect(\App\Services\LandingPages\StylePresets::all())->map(fn ($p, $key) => ['key' => $key, 'name' => $p['name'], 'theme' => $p['theme']])->values(),
        ]);
    }

    public function editorPage(LandingPage $page): array
    {
        return [
            ...$this->summary($page),
            'product_id' => $page->product_id,
            'version' => $page->version,
        ];
    }

    /** Autosave, manual save and publish all go through here. */
    public function save(Request $request, LandingPage $landingPage)
    {
        $this->authorizeAccess($request);
        $data = $request->validate([
            'version' => 'required|integer',
            'force' => 'sometimes|boolean',
            'mode' => 'required|in:autosave,save,publish,schedule',
            'title' => 'required|string|max:200',
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('landing_pages', 'slug')->ignore($landingPage->id)],
            'product_id' => 'nullable|integer|exists:products,id',
            'publish_at' => 'nullable|required_if:mode,schedule|date|after:now',
            'password_action' => 'nullable|in:keep,set,clear',
            'password' => 'nullable|required_if:password_action,set|string|min:4|max:100',
            'content' => 'required|array',
            'settings' => 'required|array',
        ], ['slug.unique' => 'Another landing page already uses this URL.', 'slug.regex' => 'Use lowercase letters, numbers and dashes only.']);

        if ($data['version'] !== $landingPage->version && empty($data['force'])) {
            return response()->json([
                'message' => 'This page was changed in another tab or by another admin. Reload to get the latest version, or overwrite it.',
                'conflict' => true, 'version' => $landingPage->version,
            ], 409);
        }

        $sanitizer = app(Sanitizer::class);
        $content = $sanitizer->content($data['content']);
        $settings = PageDefaults::settings($sanitizer->settings($data['settings'], $landingPage->settings ?? [], $this->canScripts($request)));

        DB::transaction(function () use ($request, $landingPage, $data, $content, $settings) {
            $landingPage->fill([
                'title' => $data['title'],
                'slug' => $data['slug'],
                'product_id' => $data['product_id'] ?? null,
                'draft_content' => $content,
                'settings' => $settings,
                'updated_by' => $request->user()->id,
                'version' => $landingPage->version + 1,
            ]);
            if (($data['password_action'] ?? 'keep') === 'set') {
                $landingPage->password = Hash::make($data['password']);
            } elseif (($data['password_action'] ?? 'keep') === 'clear') {
                $landingPage->password = null;
            }
            if ($data['mode'] === 'publish' || $data['mode'] === 'schedule') {
                $landingPage->published_content = $content;
                $landingPage->published_settings = $settings;
                $landingPage->status = $data['mode'] === 'publish' ? 'published' : 'scheduled';
                $landingPage->publish_at = $data['mode'] === 'schedule' ? $data['publish_at'] : null;
                $landingPage->published_at = $data['mode'] === 'publish' ? now() : $data['publish_at'];
            }
            $landingPage->save();

            $last = $landingPage->revisions()->first();
            $label = ['autosave' => 'Autosave', 'save' => 'Manual save', 'publish' => 'Published', 'schedule' => 'Scheduled'][$data['mode']];
            if ($data['mode'] !== 'autosave' || ! $last || $last->created_at->lt(now()->subMinutes(10))) {
                $this->revision($landingPage, $label, $request->user()->id);
            }
        });
        Cache::forget('landing-page:'.$landingPage->slug);

        return response()->json([
            'message' => ['autosave' => 'Draft autosaved.', 'save' => 'Draft saved.', 'publish' => 'Page published.', 'schedule' => 'Publishing scheduled.'][$data['mode']],
            'page' => $this->editorPage($landingPage->fresh()),
        ]);
    }

    private function revision(LandingPage $page, string $label, ?int $userId): void
    {
        LandingPageRevision::create([
            'landing_page_id' => $page->id, 'label' => $label, 'content' => $page->draft_content,
            'settings' => $page->settings, 'user_id' => $userId,
        ]);
        $keep = $page->revisions()->skip(50)->take(1)->value('id');
        if ($keep) {
            LandingPageRevision::where('landing_page_id', $page->id)->where('id', '<=', $keep)->delete();
        }
    }

    public function unpublish(Request $request, LandingPage $landingPage)
    {
        $this->authorizeAccess($request);
        $landingPage->update(['status' => 'draft', 'publish_at' => null, 'version' => $landingPage->version + 1]);
        Cache::forget('landing-page:'.$landingPage->slug);

        return $request->expectsJson()
            ? response()->json(['message' => 'Page unpublished.', 'page' => $this->editorPage($landingPage->fresh())])
            : back()->with('success', 'Page unpublished. It is no longer visible to customers.');
    }

    public function publishNow(Request $request, LandingPage $landingPage)
    {
        $this->authorizeAccess($request);
        $landingPage->update([
            'status' => 'published', 'publish_at' => null, 'published_at' => now(),
            'published_content' => $landingPage->draft_content ?? ['version' => 1, 'root' => []],
            'published_settings' => $landingPage->settings, 'version' => $landingPage->version + 1,
        ]);
        $this->revision($landingPage, 'Published', $request->user()->id);
        Cache::forget('landing-page:'.$landingPage->slug);

        return $request->expectsJson()
            ? response()->json(['message' => 'Page published.', 'page' => $this->editorPage($landingPage->fresh())])
            : back()->with('success', 'Page published.');
    }

    public function duplicate(Request $request, LandingPage $landingPage)
    {
        $this->authorizeAccess($request);
        $copy = $landingPage->replicate(['published_content', 'published_settings', 'published_at', 'publish_at', 'password']);
        $copy->generation_key = null;
        $copy->fill([
            'title' => Str::limit($landingPage->title, 190, '').' (Copy)',
            'slug' => $this->uniqueSlug($landingPage->slug.'-copy'),
            'status' => 'draft', 'version' => 1,
            'created_by' => $request->user()->id, 'updated_by' => $request->user()->id,
        ])->save();

        return $request->expectsJson()
            ? response()->json(['message' => 'Page duplicated.', 'id' => $copy->id])
            : back()->with('success', 'Page duplicated as “'.$copy->title.'”.');
    }

    public function destroy(Request $request, LandingPage $landingPage)
    {
        $this->authorizeAccess($request);
        Cache::forget('landing-page:'.$landingPage->slug);
        // Free the URL so a new page can use it.
        $landingPage->update(['slug' => Str::limit($landingPage->slug, 120, '').'-deleted-'.$landingPage->id, 'status' => 'draft']);
        $landingPage->delete();

        return redirect('/admin/landing-pages')->with('success', 'Landing page deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $this->authorizeAccess($request);
        $ids = $request->validate(['ids' => 'required|array|max:200', 'ids.*' => 'integer'])['ids'];
        LandingPage::whereIn('id', $ids)->get()->each(function (LandingPage $page) {
            Cache::forget('landing-page:'.$page->slug);
            $page->update(['slug' => Str::limit($page->slug, 120, '').'-deleted-'.$page->id, 'status' => 'draft']);
            $page->delete();
        });

        return back()->with('success', count($ids).' landing page(s) deleted.');
    }

    public function revisions(Request $request, LandingPage $landingPage)
    {
        $this->authorizeAccess($request);

        return response()->json($landingPage->revisions()->with('user:id,name')->take(50)->get(['id', 'landing_page_id', 'label', 'user_id', 'created_at']));
    }

    public function showRevision(Request $request, LandingPage $landingPage, LandingPageRevision $revision)
    {
        $this->authorizeAccess($request);
        abort_unless($revision->landing_page_id === $landingPage->id, 404);

        return response()->json(['content' => PageDefaults::content($revision->content), 'settings' => PageDefaults::settings($revision->settings ?? [])]);
    }

    /** Live product data for the editor canvas. */
    public function catalog(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $request->validate(['content' => 'required|array', 'product_id' => 'nullable|integer']);
        $root = is_array($data['content']['root'] ?? null) ? $data['content']['root'] : [];

        return response()->json(app(Catalog::class)->forTree($root, $data['product_id'] ?? null, Catalog::components($root), false));
    }

    public function products(Request $request)
    {
        $this->authorizeAccess($request);
        $search = $request->validate(['search' => 'nullable|string|max:120'])['search'] ?? null;

        return response()->json(app(Catalog::class)->search($search));
    }

    public function preview(Request $request, LandingPage $landingPage)
    {
        $this->authorizeAccess($request);

        return app(LandingPublicController::class)->render($request, $landingPage, PageDefaults::content($landingPage->draft_content), PageDefaults::settings($landingPage->settings ?? []), true);
    }

    public function saveDesign(Request $request)
    {
        $this->authorizeAccess($request);
        $design = Design::sanitize($request->input('design'));
        \App\Models\LandingBuilderSetting::put('design', $design);

        return response()->json(['message' => 'Global design saved. Every landing page now uses it.', 'design' => $design]);
    }
}
