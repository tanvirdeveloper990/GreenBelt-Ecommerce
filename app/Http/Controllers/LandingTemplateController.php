<?php

namespace App\Http\Controllers;

use App\Models\LandingPageComponent;
use App\Models\LandingPageSubmission;
use App\Models\LandingPageTemplate;
use App\Services\LandingPages\PageDefaults;
use App\Services\LandingPages\Sanitizer;
use App\Services\LandingPages\TemplateLibrary;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Template library, global components and form submissions for the landing page builder. */
class LandingTemplateController extends Controller
{
    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()->hasPermission('landing_pages.manage'), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAccess($request);
        app(TemplateLibrary::class)->install();

        return Inertia::render('LandingTemplates', [
            'templates' => LandingPageTemplate::orderByDesc('is_system')->orderBy('kind')->orderBy('category')->orderBy('name')
                ->get(['id', 'name', 'kind', 'category', 'description', 'thumbnail', 'is_system', 'created_at']),
            'categories' => LandingPageTemplate::CATEGORIES,
            'components' => LandingPageComponent::latest('id')->get(['id', 'name', 'updated_at']),
        ]);
    }

    public function show(Request $request, LandingPageTemplate $template)
    {
        $this->authorizeAccess($request);

        return response()->json([
            'id' => $template->id, 'name' => $template->name, 'kind' => $template->kind,
            'content' => $template->kind === 'page' ? PageDefaults::content($template->content) : $template->content,
            'settings' => $template->settings,
        ]);
    }

    public function preview(Request $request, LandingPageTemplate $template)
    {
        $this->authorizeAccess($request);
        $content = $template->kind === 'page' ? PageDefaults::content($template->content) : ['version' => 1, 'root' => [$template->content]];
        // Preview with a real store product so product sections are never empty.
        $sample = $request->integer('product') ?: \App\Models\Product::where('status', true)->where('approval_status', 'approved')->latest('id')->value('id');
        $page = new \App\Models\LandingPage(['title' => $template->name, 'slug' => 'template-preview', 'product_id' => $sample]);
        $page->id = 0;

        return app(LandingPublicController::class)->render($request, $page, $content, PageDefaults::settings($template->settings ?? []), true);
    }

    public function store(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'kind' => 'required|in:page,section',
            'category' => ['nullable', Rule::in(array_keys(LandingPageTemplate::CATEGORIES))],
            'description' => 'nullable|string|max:500',
            'thumbnail' => 'nullable|string|max:2048',
            'content' => 'required|array',
            'settings' => 'nullable|array',
            'clear_product' => 'sometimes|boolean',
        ]);
        if (! empty($data['clear_product'])) {
            // Reusable template: keep the design, drop this customer's product and business details.
            $clear = function (array $node) use (&$clear) {
                foreach (['productId' => 0, 'productIds' => [], 'bundleId' => 0] as $key => $empty) {
                    if (array_key_exists($key, $node['props'] ?? [])) {
                        $node['props'][$key] = $empty;
                    }
                }
                if (isset($node['children']) && is_array($node['children'])) {
                    $node['children'] = array_map($clear, $node['children']);
                }
                if (isset($node['root']) && is_array($node['root'])) {
                    $node['root'] = array_map($clear, $node['root']);
                }

                return $node;
            };
            $data['content'] = $clear($data['content']);
            if (is_array($data['settings'] ?? null)) {
                $data['settings']['business'] = [];
                $data['settings']['seo'] = ['title' => '', 'description' => '', 'ogImage' => ''];
            }
        }
        $sanitizer = app(Sanitizer::class);
        $content = $data['kind'] === 'page' ? $sanitizer->content($data['content']) : $sanitizer->node($data['content']);
        abort_unless($content, 422, 'Nothing to save.');
        $template = LandingPageTemplate::create([
            'name' => $data['name'],
            'kind' => $data['kind'],
            'category' => $data['kind'] === 'section' ? 'section' : ($data['category'] ?? 'saved'),
            'description' => $data['description'] ?? null,
            'thumbnail' => $sanitizer->url($data['thumbnail'] ?? ''),
            'content' => $content,
            'settings' => $data['kind'] === 'page' ? \App\Services\LandingPages\PageDefaults::settings($sanitizer->settings($data['settings'] ?? [], [], false)) : null,
            'created_by' => $request->user()->id,
        ]);

        return response()->json(['message' => 'Saved to your template library.', 'template' => $template->only(['id', 'name', 'kind', 'category', 'thumbnail', 'is_system', 'description'])], 201);
    }

    public function update(Request $request, LandingPageTemplate $template)
    {
        $this->authorizeAccess($request);
        abort_if($template->is_system, 403, 'Built-in templates cannot be changed. Import and save a copy instead.');
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'category' => ['nullable', Rule::in(array_keys(LandingPageTemplate::CATEGORIES))],
            'description' => 'nullable|string|max:500',
            'thumbnail' => 'nullable|string|max:2048',
        ]);
        $template->update([...$data, 'thumbnail' => app(Sanitizer::class)->url($data['thumbnail'] ?? ''), 'category' => $template->kind === 'section' ? 'section' : ($data['category'] ?? 'saved')]);

        return back()->with('success', 'Template updated.');
    }

    public function duplicate(Request $request, LandingPageTemplate $template)
    {
        $this->authorizeAccess($request);
        $copy = $template->replicate(['system_key']);
        $copy->fill(['name' => \Illuminate\Support\Str::limit($template->name, 150, '').' (Copy)', 'is_system' => false, 'category' => $template->kind === 'section' ? 'section' : 'saved', 'created_by' => $request->user()->id])->save();

        return back()->with('success', 'Template duplicated to My Templates.');
    }

    public function destroy(Request $request, LandingPageTemplate $template)
    {
        $this->authorizeAccess($request);
        abort_if($template->is_system, 403, 'Built-in templates cannot be deleted.');
        $template->delete();

        return $request->expectsJson() ? response()->json(['message' => 'Template deleted.']) : back()->with('success', 'Template deleted.');
    }

    public function storeComponent(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $request->validate(['name' => 'required|string|max:160', 'content' => 'required|array']);
        $node = app(Sanitizer::class)->node($data['content']);
        abort_unless($node && $node['type'] !== 'global', 422, 'Choose an element to save.');
        $component = LandingPageComponent::create(['name' => $data['name'], 'content' => $node, 'created_by' => $request->user()->id]);

        return response()->json(['message' => 'Saved as a global component.', 'component' => $component->only(['id', 'name', 'content', 'updated_at'])], 201);
    }

    public function updateComponent(Request $request, LandingPageComponent $component)
    {
        $this->authorizeAccess($request);
        $data = $request->validate(['name' => 'sometimes|required|string|max:160', 'content' => 'sometimes|required|array']);
        if (isset($data['content'])) {
            $node = app(Sanitizer::class)->node($data['content']);
            abort_unless($node && $node['type'] !== 'global', 422, 'Invalid component.');
            $component->content = $node;
        }
        if (isset($data['name'])) {
            $component->name = $data['name'];
        }
        $component->save();

        return response()->json(['message' => 'Global component updated on every page that uses it.', 'component' => $component->only(['id', 'name', 'content', 'updated_at'])]);
    }

    public function destroyComponent(Request $request, LandingPageComponent $component)
    {
        $this->authorizeAccess($request);
        $component->delete();

        return $request->expectsJson() ? response()->json(['message' => 'Global component deleted.']) : back()->with('success', 'Global component deleted.');
    }

    public function submissions(Request $request)
    {
        $this->authorizeAccess($request);
        $filters = $request->validate(['search' => 'nullable|string|max:200', 'type' => 'nullable|in:newsletter,contact,lead']);
        $records = LandingPageSubmission::with('landingPage:id,title,slug')
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('form_type', $type))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%')))
            ->latest('id')->paginate(30)->withQueryString();

        return Inertia::render('LandingSubmissions', ['records' => $records, 'filters' => $filters]);
    }

    public function destroySubmission(Request $request, LandingPageSubmission $submission)
    {
        $this->authorizeAccess($request);
        $submission->delete();

        return back()->with('success', 'Submission deleted.');
    }
}
