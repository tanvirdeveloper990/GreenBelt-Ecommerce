<?php

namespace App\Http\Controllers;

use App\Models\MissionVisionBlock;
use App\Models\Policy;
use App\Models\SiteSetting;
use App\Services\MediaLibrary;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PolicyController extends Controller
{
    public function edit(Request $request, Policy $policy)
    {
        abort_unless($request->user()->hasPermission('policies.manage'), 403);
        if ($policy->slug === 'mission-vision') {
            return redirect('/admin/mission-vision');
        }

        return Inertia::render('PolicyEdit', ['policy' => $policy]);
    }

    public function update(Request $request, Policy $policy)
    {
        abort_unless($request->user()->hasPermission('policies.manage'), 403);
        abort_if($policy->slug === 'mission-vision', 404);
        $data = $request->validate(['content' => 'nullable|string|max:200000']);
        $policy->update(['content' => $this->cleanContent($data['content'] ?? '')]);

        return back()->with('success', $policy->title.' updated successfully.');
    }

    public function editMissionVision(Request $request)
    {
        abort_unless($request->user()->hasPermission('policies.manage'), 403);

        return Inertia::render('MissionVision', ['blocks' => MissionVisionBlock::oldest('id')->get()]);
    }

    public function saveMissionVision(Request $request, MediaLibrary $library, ?MissionVisionBlock $block = null)
    {
        abort_unless($request->user()->hasPermission('policies.manage'), 403);
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'required|string|max:60000',
            'image' => [$block ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $description = $this->cleanContent($data['description']);
        if (trim(html_entity_decode(strip_tags($description))) === '') {
            throw ValidationException::withMessages(['description' => 'Enter a description.']);
        }

        $block ??= new MissionVisionBlock;
        $image = $request->hasFile('image') ? '/storage/'.$library->store($data['image'], $request->user()->id)->path : null;
        try {
            $block->fill(['title' => $data['title'], 'description' => $description]);
            if ($image) {
                $block->image = $image;
            }
            $block->save();
        } catch (\Throwable $exception) {
            if ($image) {
                $library->discardFailedUpload($image);
            }
            throw $exception;
        }

        return back()->with('success', 'Mission & Vision block saved.');
    }

    public function deleteMissionVision(Request $request, MissionVisionBlock $block)
    {
        abort_unless($request->user()->hasPermission('policies.manage'), 403);
        $block->delete();

        return back()->with('success', 'Mission & Vision block removed.');
    }

    private function cleanContent(string $content): string
    {
        $config = \HTMLPurifier_Config::createDefault();
        $config->set('Cache.SerializerPath', storage_path('framework/cache'));
        $config->set('HTML.Allowed', 'p[style],br,strong,b,em,i,u,s,strike,span[style],h2[style],h3[style],h4[style],ul,ol,li,blockquote,a[href|title],table,thead,tbody,tr,th,td,hr');
        $config->set('CSS.AllowedProperties', ['text-align', 'color', 'background-color', 'font-size']);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
        return (new \HTMLPurifier($config))->purify($content);
    }

    public function showMissionVision()
    {
        Inertia::setRootView('storefront');

        $blocks = MissionVisionBlock::oldest('id')->get(['id', 'title', 'description', 'image']);
        abort_if($blocks->isEmpty(), 404);

        return Inertia::render('Storefront/Home', [
            'settings' => SiteSetting::current(),
            'policy' => ['title' => 'Mission & Vision'],
            'missionBlocks' => $blocks,
        ]);
    }

    public function show(Policy $policy)
    {
        Inertia::setRootView('storefront');

        return Inertia::render('Storefront/Home', ['settings' => SiteSetting::current(), 'policy' => $policy]);
    }
}
