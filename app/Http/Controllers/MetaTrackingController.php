<?php

namespace App\Http\Controllers;

use App\Services\MetaConversions;
use Illuminate\Http\Request;

/** Receives a browser Pixel event and forwards the same event (same event_id) to Meta from the server. */
class MetaTrackingController extends Controller
{
    public function store(Request $request, MetaConversions $meta)
    {
        if (! MetaConversions::enabled()) {
            return response()->noContent();
        }

        $data = $request->validate([
            'event_name' => ['required', 'string', 'in:'.implode(',', MetaConversions::BROWSER_EVENTS)],
            'event_id' => ['required', 'string', 'max:100', 'regex:/^[\w.\-:]+$/'],
            'source_url' => ['required', 'url:http,https', 'max:2048'],
            'fbp' => ['nullable', 'string', 'max:200'],
            'fbc' => ['nullable', 'string', 'max:600'],
            'custom_data' => ['nullable', 'array'],
            'custom_data.currency' => ['nullable', 'string', 'size:3'],
            'custom_data.value' => ['nullable', 'numeric', 'min:0'],
            'custom_data.content_type' => ['nullable', 'string', 'max:30'],
            'custom_data.content_name' => ['nullable', 'string', 'max:200'],
            'custom_data.content_category' => ['nullable', 'string', 'max:200'],
            'custom_data.num_items' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'custom_data.content_ids' => ['nullable', 'array', 'max:200'],
            'custom_data.content_ids.*' => ['string', 'max:64'],
            'custom_data.contents' => ['nullable', 'array', 'max:200'],
            'custom_data.contents.*.id' => ['required_with:custom_data.contents', 'string', 'max:64'],
            'custom_data.contents.*.quantity' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'custom_data.contents.*.item_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Only accept events for pages of this store.
        if (parse_url($data['source_url'], PHP_URL_HOST) !== $request->getHost()) {
            return response()->noContent();
        }

        $meta->send(
            $data['event_name'],
            $data['event_id'],
            $data['source_url'],
            $data['custom_data'] ?? [],
            $meta->userData($request, $data['fbp'] ?? null, $data['fbc'] ?? null),
        );

        return response()->noContent();
    }
}
