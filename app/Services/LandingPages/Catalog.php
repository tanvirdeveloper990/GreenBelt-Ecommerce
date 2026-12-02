<?php

namespace App\Services\LandingPages;

use App\Models\Category;
use App\Models\CustomerReview;
use App\Models\Faq;
use App\Models\LandingPageComponent;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

/**
 * Live store data for a landing page design: every product, collection, category list,
 * review list and FAQ list the widgets in the tree ask for. The editor and the public page
 * both call this, so they always show the same real data.
 */
class Catalog
{
    private array $productIds = [];

    private array $collections = [];

    private bool $needsCategories = false;

    private bool $needsReviews = false;

    private bool $needsFaqs = false;

    private array $bundleIds = [];

    public function forTree(array $root, ?int $pageProductId, array $components = [], bool $public = true): array
    {
        $this->productIds = $pageProductId ? [$pageProductId] : [];
        $this->collections = [];
        $this->needsCategories = $this->needsReviews = $this->needsFaqs = false;
        $this->bundleIds = [];
        $trees = [$root, ...array_map(fn ($component) => [$component], array_values($components))];
        foreach ($trees as $tree) {
            $this->walk($tree, $pageProductId);
        }

        $bundles = [];
        foreach (\App\Models\LandingBundle::where('status', true)->whereIn('id', array_unique($this->bundleIds))->get() as $bundle) {
            $bundles[$bundle->id] = ['id' => $bundle->id, 'name' => $bundle->name, 'description' => $bundle->description, 'productIds' => array_map('intval', $bundle->product_ids ?? [])] + app(BundleDiscounts::class)->price($bundle);
            array_push($this->productIds, ...$bundles[$bundle->id]['productIds']);
        }
        $collectionIds = [];
        foreach ($this->collections as $nodeId => $request) {
            $collectionIds[$nodeId] = $this->collectionIds($request, $pageProductId, $public);
            array_push($this->productIds, ...$collectionIds[$nodeId]);
        }
        $products = $this->products(array_values(array_unique(array_filter($this->productIds))), $public);

        return [
            'pageProductId' => $pageProductId,
            'products' => (object) $products,
            'collections' => (object) array_map(fn ($ids) => array_values(array_filter($ids, fn ($id) => isset($products[$id]))), $collectionIds),
            'categories' => $this->needsCategories ? $this->categories() : [],
            'reviews' => $this->needsReviews ? $this->reviews() : [],
            'bundles' => (object) $bundles,
            'faqs' => $this->needsFaqs ? Faq::where('status', true)->latest('id')->take(30)->get(['id', 'question', 'answer'])->all() : [],
        ];
    }

    private function walk(array $nodes, ?int $pageProductId): void
    {
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }
            $type = $node['type'] ?? '';
            $props = $node['props'] ?? [];
            if (! empty($props['productId']) && is_numeric($props['productId'])) {
                $this->productIds[] = (int) $props['productId'];
            }
            if (is_array($props['productIds'] ?? null)) {
                array_push($this->productIds, ...array_map('intval', array_slice($props['productIds'], 0, 50)));
            }
            if ($type === 'product-collection') {
                $this->collections[$node['id']] = [
                    'source' => $props['source'] ?? 'latest',
                    'categoryId' => (int) ($props['categoryId'] ?? 0),
                    'productId' => (int) ($props['productId'] ?? 0),
                    'productIds' => array_map('intval', is_array($props['productIds'] ?? null) ? $props['productIds'] : []),
                    'limit' => max(1, min(48, (int) ($props['limit'] ?? 8))),
                ];
            }
            if ($type === 'bundle' && ! empty($props['bundleId'])) {
                $this->bundleIds[] = (int) $props['bundleId'];
            }
            if ($type === 'product-categories') {
                $this->needsCategories = true;
            }
            if ($type === 'product-reviews' || ($type === 'testimonial' && ($props['source'] ?? '') === 'reviews')) {
                $this->needsReviews = true;
            }
            if ($type === 'faq' && ($props['source'] ?? 'custom') === 'store') {
                $this->needsFaqs = true;
            }
            if (is_array($node['children'] ?? null)) {
                $this->walk($node['children'], $pageProductId);
            }
        }
    }

    private function baseQuery(bool $public)
    {
        return Product::query()
            ->when($public, fn ($query) => $query->where('status', true)->where('approval_status', 'approved'));
    }

    private function collectionIds(array $request, ?int $pageProductId, bool $public): array
    {
        $limit = $request['limit'];
        $query = $this->baseQuery($public);

        return match ($request['source']) {
            'manual' => array_slice($request['productIds'], 0, $limit),
            'featured' => $query->where('best_product', true)->latest('updated_at')->take($limit)->pluck('id')->all(),
            'top_rated' => $query->where('top_rated', true)->latest('updated_at')->take($limit)->pluck('id')->all(),
            'new_arrival' => $query->where('new_arrival', true)->latest('updated_at')->take($limit)->pluck('id')->all(),
            'category' => $request['categoryId'] ? $query->where('category_id', $request['categoryId'])->latest('id')->take($limit)->pluck('id')->all() : [],
            'best_selling' => $this->bestSelling($limit, $public),
            'related' => $this->related($request['productId'] ?: $pageProductId, $limit, $public),
            default => $query->latest('id')->take($limit)->pluck('id')->all(),
        };
    }

    private function bestSelling(int $limit, bool $public): array
    {
        $ids = OrderItem::query()
            ->whereNotNull('product_id')
            ->whereIn('order_id', \App\Models\Order::select('id')->where('status', '!=', 'cancelled'))
            ->selectRaw('product_id, SUM(quantity) as sold')
            ->groupBy('product_id')
            ->orderByDesc('sold')
            ->take($limit * 2)
            ->pluck('product_id')
            ->all();
        $available = $this->baseQuery($public)->whereIn('id', $ids)->pluck('id')->all();
        $ordered = array_values(array_intersect($ids, $available));
        if (count($ordered) < $limit) {
            $ordered = array_merge($ordered, $this->baseQuery($public)->whereNotIn('id', $ordered)->latest('id')->take($limit - count($ordered))->pluck('id')->all());
        }

        return array_slice($ordered, 0, $limit);
    }

    private function related(?int $productId, int $limit, bool $public): array
    {
        $product = $productId ? Product::find($productId) : null;
        if (! $product) {
            return $this->baseQuery($public)->latest('id')->take($limit)->pluck('id')->all();
        }
        $ids = $this->baseQuery($public)->whereKeyNot($product->id)
            ->where(fn ($query) => $query->where('category_id', $product->category_id)->when($product->subcategory_id, fn ($q) => $q->orWhere('subcategory_id', $product->subcategory_id)))
            ->latest('id')->take($limit)->pluck('id')->all();
        if (count($ids) < $limit) {
            $ids = array_merge($ids, $this->baseQuery($public)->whereKeyNot($product->id)->whereNotIn('id', $ids)->latest('id')->take($limit - count($ids))->pluck('id')->all());
        }

        return $ids;
    }

    /** @return array<int, array> */
    public function products(array $ids, bool $public = true): array
    {
        if (! $ids) {
            return [];
        }

        return $this->baseQuery($public)
            ->with(['category:id,name,slug', 'brand:id,name', 'images:id,product_id,path', 'variants.color:id,name,color', 'variants.size:id,name'])
            ->whereIn('id', array_slice($ids, 0, 300))
            ->get()
            ->mapWithKeys(fn (Product $product) => [$product->id => $this->productData($product)])
            ->all();
    }

    public function productData(Product $product): array
    {
        $price = (float) ($product->sale_price !== null && $product->sale_price > 0 ? $product->sale_price : $product->regular_price);
        $oldPrice = $product->sale_price !== null && $product->sale_price > 0 ? (float) $product->regular_price : 0;
        $variants = $product->variants->map(fn (ProductVariant $variant) => [
            'id' => $variant->id,
            'stock' => (int) $variant->stock,
            'price' => (float) $variant->price,
            'label' => collect([$variant->color?->name, $variant->size?->name])->filter()->implode(' / '),
            'color' => $variant->color?->name,
            'colorHex' => $variant->color?->color,
            'size' => $variant->size?->name,
            'image' => $variant->image_path,
        ])->values();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'category' => $product->category?->name,
            'categorySlug' => $product->category?->slug,
            'brand' => $product->brand?->name,
            'description' => app(Sanitizer::class)->richText((string) $product->description),
            'image' => $product->featured_image_one ?: $product->images->first()?->path ?: $product->featured_image_two,
            'images' => collect([$product->featured_image_one, $product->featured_image_two])
                ->merge($product->images->pluck('path'))->merge($variants->pluck('image'))
                ->filter()->unique()->values(),
            'price' => $price,
            'oldPrice' => $oldPrice,
            'discountPercent' => $oldPrice > 0 && $oldPrice > $price ? (int) round(($oldPrice - $price) / $oldPrice * 100) : 0,
            'stock' => (int) ($variants->isNotEmpty() ? $variants->sum('stock') : $product->stock),
            'unit' => $product->unit,
            'topRated' => (bool) $product->top_rated,
            'available' => (bool) $product->status && $product->approval_status === 'approved',
            'url' => $product->publicPath(),
            'variants' => $variants,
        ];
    }

    private function categories(): array
    {
        return Category::where('is_active', true)->orderBy('serial')->orderBy('id')->withCount(['products' => fn ($query) => $query->where('status', true)])
            ->take(48)->get(['id', 'name', 'slug', 'image'])
            ->map(fn (Category $category) => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug, 'image' => $category->image, 'count' => $category->products_count])
            ->all();
    }

    private function reviews(): array
    {
        return CustomerReview::where('status', true)->latest('id')->take(30)->get(['id', 'name', 'image', 'star', 'description'])
            ->map(fn (CustomerReview $review) => ['id' => $review->id, 'name' => $review->name, 'image' => $review->image, 'star' => $review->star, 'text' => strip_tags((string) $review->description)])
            ->all();
    }

    /** Small list for the editor's product picker. */
    public function search(?string $term, int $limit = 30): Collection
    {
        return Product::query()
            ->when($term, fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('sku', 'like', '%'.$term.'%')))
            ->latest('id')->take($limit)
            ->get(['id', 'name', 'sku', 'featured_image_one', 'regular_price', 'sale_price', 'status', 'approval_status'])
            ->map(fn (Product $product) => [
                'id' => $product->id, 'name' => $product->name, 'sku' => $product->sku, 'image' => $product->featured_image_one,
                'price' => (float) ($product->sale_price > 0 ? $product->sale_price : $product->regular_price),
                'available' => (bool) $product->status && $product->approval_status === 'approved',
            ]);
    }

    /** Global components used by a tree, keyed by id. */
    public static function components(array $root): array
    {
        $ids = [];
        $walk = function (array $nodes) use (&$walk, &$ids) {
            foreach ($nodes as $node) {
                if (($node['type'] ?? '') === 'global' && ! empty($node['props']['componentId'])) {
                    $ids[] = (int) $node['props']['componentId'];
                }
                if (is_array($node['children'] ?? null)) {
                    $walk($node['children']);
                }
            }
        };
        $walk($root);

        return $ids ? LandingPageComponent::whereIn('id', array_unique($ids))->get()->mapWithKeys(fn ($component) => [$component->id => $component->content])->all() : [];
    }
}
