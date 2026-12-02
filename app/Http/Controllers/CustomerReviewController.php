<?php

namespace App\Http\Controllers;

use App\Models\CustomerReview;
use App\Models\Product;
use Illuminate\Support\Str;
use App\Services\MediaLibrary;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CustomerReviewController extends Controller
{
    private function authorizeAccess(Request $r): void
    {
        abort_unless($r->user()->hasPermission('reviews.manage'), 403);
    }

    public function index(Request $r)
    {
        $this->authorizeAccess($r);
        $filters = $r->validate([
            'search' => 'nullable|string|max:200',
            'status' => 'nullable|in:active,inactive',
        ]);
        $records = CustomerReview::with('product:id,name')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status'] === 'active'))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('CustomerReviews', ['records' => $records, 'filters' => $filters]);
    }

    public function form(Request $r, ?CustomerReview $review = null)
    {
        $this->authorizeAccess($r);

        return Inertia::render('CustomerReviewForm', [
            'review' => $review?->load('product:id,name'),
            'products' => Product::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function save(Request $r, MediaLibrary $library, ?CustomerReview $review = null)
    {
        $this->authorizeAccess($r);
        $data = $r->validate(['product_id' => 'nullable|exists:products,id', 'name' => 'required|string|max:150', 'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240', 'image_path' => 'nullable|string|max:2048', 'star' => 'required|integer|min:1|max:5', 'description' => 'required|string|max:3000', 'status' => 'required|boolean', 'remove_image' => 'sometimes|boolean']);
        $review ??= new CustomerReview;
        if ($review->user_id) {
            unset($data['product_id']);
        }
        $new = null;
        $newlyUploaded = false;
        unset($data['image'], $data['image_path'], $data['remove_image']);
        if ($r->hasFile('image')) {
            $asset = $library->store($r->file('image'), $r->user()->id);
            $new = '/storage/'.$asset->path;
            $data['image'] = $new;
            $newlyUploaded = true;
        } elseif ($r->filled('image_path')) {
            $new = $library->selectedImage($r->input('image_path'));
            $data['image'] = $new;
        } elseif ($r->boolean('remove_image')) {
            $data['image'] = null;
        }
        try {
            $review->fill($data)->save();
        } catch (\Throwable $e) {
            if ($newlyUploaded) {
                $library->discardFailedUpload($new);
            }
            throw $e;
        }
        return redirect('/admin/customer-reviews')->with('success', 'Customer review saved successfully.');
    }

    public function submitProductReview(Request $request, Product $product)
    {
        abort_unless($product->status, 404);
        $user = $request->user();
        abort_unless($user?->isCustomer(), 403);

        $data = $request->validate([
            'star' => 'required|integer|between:1,5',
            'description' => 'required|string|min:10|max:3000',
        ]);

        $review = CustomerReview::firstOrCreate([
            'product_id' => $product->id,
            'user_id' => $user->id,
        ], [
            'name' => Str::limit($user->name, 150, ''),
            'star' => $data['star'],
            'description' => $data['description'],
            'status' => false,
        ]);

        $message = $review->wasRecentlyCreated
            ? 'Thanks for your review. It will appear after approval.'
            : 'You have already submitted a review for this product.';

        return redirect($product->publicPath().'#product-reviews', 303)->with('success', $message);
    }

    public function destroy(Request $r, CustomerReview $review)
    {
        $this->authorizeAccess($r);
        $review->delete();

        return redirect('/admin/customer-reviews')->with('success', 'Customer review deleted successfully.');
    }
}
