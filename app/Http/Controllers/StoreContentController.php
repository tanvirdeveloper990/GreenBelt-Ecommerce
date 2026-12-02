<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\IntegrationSetting;
use App\Models\SiteSetting;
use App\Services\MediaLibrary;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StoreContentController extends Controller
{
    private function authorizeAccess(Request $request, string $permission): void
    {
        abort_unless($request->user()->hasPermission($permission), 403);
    }

    public function banners(Request $request)
    {
        $this->authorizeAccess($request, 'banners.manage');

        return Inertia::render('Banners', ['banners' => Banner::orderBy('serial')->orderBy('id')->get()]);
    }

    public function saveBanner(Request $request, MediaLibrary $library, ?Banner $banner = null)
    {
        $this->authorizeAccess($request, 'banners.manage');
        $data = $request->validate([
            'serial' => 'required|integer|min:0|max:999999',
            'image' => [$banner?->exists ? 'nullable' : 'required_without:image_path', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'image_path' => [$banner?->exists ? 'nullable' : 'required_without:image', 'nullable', 'string', 'max:2048'],
        ]);
        $banner ??= new Banner;
        $newlyUploaded = null;
        $banner->serial = $data['serial'];
        if ($request->hasFile('image')) {
            $asset = $library->store($request->file('image'), $request->user()->id);
            $banner->image = '/storage/'.$asset->path;
            $newlyUploaded = $banner->image;
        } elseif ($request->filled('image_path')) {
            $banner->image = $library->selectedImage($request->input('image_path'));
        }
        try {
            $banner->save();
        } catch (\Throwable $exception) {
            if ($newlyUploaded) {
                $library->discardFailedUpload($newlyUploaded);
            }
            throw $exception;
        }
        return back()->with('success', 'Banner saved successfully.');
    }

    public function deleteBanner(Request $request, Banner $banner)
    {
        $this->authorizeAccess($request, 'banners.manage');
        $banner->delete();

        return back()->with('success', 'Banner deleted successfully.');
    }

    public function settings(Request $request)
    {
        $this->authorizeAccess($request, 'settings.manage');

        $capi = IntegrationSetting::where('provider', 'meta_capi')->first();

        return Inertia::render('Settings', ['settings' => SiteSetting::current(), 'metaCapi' => [
            'enabled' => (bool) ($capi?->settings['enabled'] ?? false),
            'token_saved' => ! empty($capi?->credentials['access_token']),
            'test_event_code' => $capi?->settings['test_event_code'] ?? '',
        ]]);
    }

    public function saveSettings(Request $request, MediaLibrary $library)
    {
        $this->authorizeAccess($request, 'settings.manage');
        $rules = ['company_name' => 'required|string|max:150', 'address' => 'nullable|string|max:1000',
            'copyright' => 'nullable|string|max:300', 'marquee' => 'nullable|string|max:1000',
            'invoice_note' => 'nullable|string|max:300', 'invoice_terms' => 'nullable|string|max:2000'];
        $rules['meta_pixel_id'] = ['nullable', 'string', 'regex:/^[0-9]{5,25}$/'];
        $rules['header_location'] = 'nullable|string|max:120';
        $rules['update_offer_banners'] = 'sometimes|boolean';
        $rules['offer_banner_paths'] = 'nullable|array|max:12';
        $rules['offer_banner_paths.*'] = 'required|string|distinct|max:2048';
        $rules['gtm_container_id'] = ['nullable', 'string', 'regex:/^GTM-[A-Z0-9]{4,20}$/'];
        $rules['meta_pixel_enabled'] = 'sometimes|boolean';
        $rules['vendor_management_enabled'] = 'sometimes|boolean';
        $rules['gtm_enabled'] = 'sometimes|boolean';
        $rules['meta_capi_enabled'] = 'sometimes|boolean';
        $rules['meta_capi_token'] = ['nullable', 'string', 'max:1000', 'regex:/^[A-Za-z0-9_\-]+$/'];
        $rules['meta_capi_test_code'] = ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9_\-]+$/'];
        $rules['remove_meta_capi_token'] = 'sometimes|boolean';
        foreach (['phone_one', 'phone_two', 'whatsapp'] as $key) {
            $rules[$key] = ['nullable', 'string', 'max:30', 'regex:/^[+0-9()\s.\-]+$/'];
        }
        foreach (['email_one', 'email_two'] as $key) {
            $rules[$key] = 'nullable|email|max:255';
        }
        foreach (['maps', 'website', 'facebook', 'messenger', 'instagram', 'youtube', 'tiktok'] as $key) {
            $rules[$key] = 'nullable|url:http,https|max:2048';
        }
        foreach (['header_logo', 'footer_logo', 'favicon', 'shop_image'] as $key) {
            $rules[$key] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240';
            $rules[$key.'_path'] = 'nullable|string|max:2048';
            $rules['remove_'.$key] = 'sometimes|boolean';
        }
        $data = $request->validate($rules);
        if ($request->boolean('update_offer_banners')) {
            $data['offer_banners'] = collect($data['offer_banner_paths'] ?? [])
                ->map(fn (string $path) => $library->selectedImage($path))->values()->all();
        }
        unset($data['update_offer_banners'], $data['offer_banner_paths']);
        foreach (['meta_pixel_enabled', 'gtm_enabled', 'vendor_management_enabled'] as $booleanKey) {
            if (array_key_exists($booleanKey, $data)) $data[$booleanKey] = $request->boolean($booleanKey);
        }
        // Server-side tracking secrets live in the encrypted integration store, never in public store settings.
        $capi = IntegrationSetting::firstOrNew(['provider' => 'meta_capi']);
        $capiCredentials = $capi->credentials ?? [];
        if ($request->boolean('remove_meta_capi_token')) {
            $capiCredentials = [];
        } elseif ($request->filled('meta_capi_token')) {
            $capiCredentials['access_token'] = $data['meta_capi_token'];
        }
        $capi->settings = [
            'enabled' => $request->boolean('meta_capi_enabled'),
            'test_event_code' => $data['meta_capi_test_code'] ?? null,
        ];
        $capi->credentials = $capiCredentials;
        $capi->save();
        unset($data['meta_capi_enabled'], $data['meta_capi_token'], $data['meta_capi_test_code'], $data['remove_meta_capi_token']);

        $current = SiteSetting::current();
        $newFiles = [];
        try {
            foreach (['header_logo', 'footer_logo', 'favicon', 'shop_image'] as $key) {
                unset($data['remove_'.$key]);
                unset($data[$key.'_path']);
                if ($request->hasFile($key)) {
                    $asset = $library->store($request->file($key), $request->user()->id);
                    $data[$key] = '/storage/'.$asset->path;
                    $newFiles[] = $data[$key];
                } elseif ($request->filled($key.'_path')) {
                    $data[$key] = $library->selectedImage($request->input($key.'_path'));
                } elseif ($request->boolean('remove_'.$key)) {
                    $data[$key] = null;
                } else {
                    $data[$key] = $current[$key] ?? null;
                }
            }
            SiteSetting::updateOrCreate(['id' => 1], ['data' => array_merge($current, $data)]);
        } catch (\Throwable $exception) {
            foreach ($newFiles as $file) {
                $library->discardFailedUpload($file);
            }
            throw $exception;
        }
        // Keep previous branding in Media for reuse; deletion is explicit in Media.

        return back()->with('success', 'Company settings updated successfully.');
    }
}
