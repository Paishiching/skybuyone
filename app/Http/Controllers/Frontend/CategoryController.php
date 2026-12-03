<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Brand;
use App\Models\Attribute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    /**
     * Route: categories-index  =>  frontend.categories.index
     */
    public function index(Request $request)
    {
        $categories = Category::whereNull('parent_id')
            ->where('status', true)
            ->with('children')
            ->get();

        $selectedCategory = $this->selectedCategory($request);
        $categoryIds = $selectedCategory ? $this->categoryAndDescendantIds($selectedCategory) : [];

        $products = $this->applyFilters(Product::query(), $request, $categoryIds)
            ->paginate(12)
            ->withQueryString();

        return view('frontend.categories.index', compact('categories', 'products'));
    }

    /**
     * Route: categories-shop  =>  frontend.categories.shop
     */
    public function shop(Request $request)
    {
        $categories = Category::whereNull('parent_id')
            ->where('status', true)
            ->with('children')
            ->get();

        $selectedCategory = $this->selectedCategory($request);
        $categoryIds = $selectedCategory ? $this->categoryAndDescendantIds($selectedCategory) : [];

        $brandProductScope = fn ($query) => $this->applyCategoryScope($query->active(), $categoryIds);
        $brandQuery = Brand::query()->where('status', true);
        if ($categoryIds) {
            $brandQuery->whereHas('products', $brandProductScope)
                ->withCount(['products' => $brandProductScope]);
        } else {
            $brandQuery->withCount('products');
        }
        $brands = $brandQuery->orderBy('name')->get();

        $attributeProductScope = fn ($query) => $this->applyCategoryScope($query->active(), $categoryIds);
        $filterAttributes = Attribute::query()
            ->whereHas('attributeValues.productAttributes.product', $attributeProductScope)
            ->with(['attributeValues' => function ($query) use ($attributeProductScope) {
                $query->whereHas('productAttributes.product', $attributeProductScope)
                    ->orderBy('value');
            }])
            ->orderBy('id')
            ->get();

        $attributeNames = $filterAttributes->pluck('name')->map(fn ($name) => mb_strtolower(trim($name)))->all();
        $hasCapacityAttribute = collect($attributeNames)->contains(
            fn ($name) => in_array($name, ['capacity', 'cooling capacity'], true)
        );
        $filterableSpecificationNames = [
            'capacity', 'loading type', 'technology', 'automation type', 'colour', 'color',
            'number of door', 'door type', 'screen size', 'cooling capacity', 'compressor type',
        ];
        $specificationsQuery = DB::table('product_specifications')
            ->join('products', 'products.id', '=', 'product_specifications.product_id')
            ->where('products.status', 'published')
            ->whereNull('products.deleted_at')
            ->whereIn(DB::raw('LOWER(TRIM(product_specifications.name))'), $filterableSpecificationNames)
            ->select('product_specifications.name', 'product_specifications.value');
        if ($categoryIds) {
            $specificationsQuery->where(function ($query) use ($categoryIds) {
                $query->whereIn('products.category_id', $categoryIds)
                    ->orWhereIn('products.sub_category_id', $categoryIds);
            });
        }
        $specificationRows = $specificationsQuery->get()
            ->filter(fn ($row) => trim((string) $row->value) !== '')
            ->groupBy(fn ($row) => mb_strtolower(trim($row->name)));
        $hasCapacitySpecification = $specificationRows->has('capacity');
        $specificationFilters = $specificationRows
            ->map(function ($rows, $key) use ($attributeNames) {
                return (object) [
                    'key' => $key,
                    'name' => trim($rows->first()->name),
                    'values' => $rows->pluck('value')->map(fn ($value) => trim($value))->unique()->sort()->values(),
                ];
            })
            ->reject(function ($filter) use ($attributeNames, $hasCapacityAttribute, $hasCapacitySpecification) {
                if (in_array($filter->key, $attributeNames, true)) {
                    return true;
                }

                if (!in_array($filter->key, ['capacity', 'cooling capacity'], true)) {
                    return false;
                }

                // Capacity and Cooling Capacity describe the same facet. Prefer
                // the product attribute when present; otherwise show one spec only.
                if ($hasCapacityAttribute) {
                    return true;
                }

                return $hasCapacitySpecification
                    ? $filter->key === 'cooling capacity'
                    : $filter->key === 'capacity';
            })
            ->values();

        $priceQuery = fn () => $this->applyCategoryScope(Product::query()->active(), $categoryIds);
        $priceMin = (float) ($priceQuery()->min('price') ?? 0);
        $priceMax = (float) ($priceQuery()->max('price') ?? 0);

        $products = $this->applyFilters(Product::query(), $request, $categoryIds)
            ->paginate(12)
            ->withQueryString();

        return view('frontend.categories.shop', compact(
            'categories', 'brands', 'products', 'filterAttributes', 'specificationFilters', 'priceMin', 'priceMax'
        ));
    }

    /**
     * Common filter + sort + eager-load logic — দুইটা view এর জন্যই ব্যবহার হবে
     */
    protected function applyFilters($query, Request $request, array $categoryIds = [])
    {
        // Product cards need one image plus aggregate review values; loading every
        // image, review, and inventory row per product makes catalog pages heavy.
        $query->active()
            ->with(['primaryImage', 'brand', 'category'])
            ->withCount('reviews');

        // Category filter (?category=slug)
        if ($categoryIds) {
            $this->applyCategoryScope($query, $categoryIds);
        }

        // Brand filter (?brands[]=slug1&brands[]=slug2)
        if ($request->filled('brands')) {
            $query->whereHas('brand', function ($q) use ($request) {
                $q->whereIn('slug', $request->brands);
            });
        }

        // Price filter (?min_price=&max_price=)
        if ($request->filled('min_price') || $request->filled('max_price')) {
            $query->whereBetween('price', [
                (float) $request->input('min_price', 0),
                (float) $request->input('max_price', 999999),
            ]);
        }

        // Size filter (?sizes[]=M&sizes[]=L)
        if ($request->filled('sizes')) {
            $query->whereHas('sizeValues', function ($q) use ($request) {
                $q->whereIn('value', $request->sizes);
            });
        }

        // Colour filter (?colors[]=Black)
        if ($request->filled('colors')) {
            $query->whereHas('colorValues', function ($q) use ($request) {
                $q->whereIn('value', $request->colors);
            });
        }

        // Dynamic attribute filters, e.g. capacity, loading type, technology.
        foreach ((array) $request->input('attributes', []) as $attributeId => $valueIds) {
            $valueIds = array_values(array_filter(array_map('intval', (array) $valueIds)));
            $attributeId = (int) $attributeId;

            if ($attributeId > 0 && $valueIds) {
                $query->whereHas('productAttributes', function ($q) use ($attributeId, $valueIds) {
                    $q->where('attribute_id', $attributeId)
                        ->whereIn('attribute_value_id', $valueIds);
                });
            }
        }

        $filterableSpecificationNames = [
            'capacity', 'loading type', 'technology', 'automation type', 'colour', 'color',
            'number of door', 'door type', 'screen size', 'cooling capacity', 'compressor type',
        ];
        foreach ((array) $request->input('specifications', []) as $specification => $values) {
            $specification = mb_strtolower(trim((string) $specification));
            $values = array_values(array_filter(array_map('trim', (array) $values), fn ($value) => $value !== ''));

            if (in_array($specification, $filterableSpecificationNames, true) && $values) {
                $query->whereHas('productSpecifications', function ($q) use ($specification, $values) {
                    $q->whereRaw('LOWER(TRIM(name)) = ?', [$specification])
                        ->whereIn('value', $values);
                });
            }
        }

        // Sort (?sort=a-z|z-a|in_stock)
        switch ($request->input('sort')) {
            case 'a-z':
                $query->orderBy('name', 'asc');
                break;
            case 'z-a':
                $query->orderBy('name', 'desc');
                break;
            case 'in_stock':
                $query->inStock()->latest();
                break;
            default:
                $query->latest();
        }

        return $query;
    }

    private function selectedCategory(Request $request): ?Category
    {
        return $request->filled('category')
            ? Category::where('status', true)->where('slug', $request->input('category'))->first()
            : null;
    }

    /** Include the selected category and every nested subcategory beneath it. */
    private function categoryAndDescendantIds(Category $category): array
    {
        $ids = [$category->id];
        $frontier = [$category->id];

        while ($frontier) {
            $children = Category::query()
                ->where('status', true)
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $frontier = array_values(array_diff($children, $ids));
            $ids = array_merge($ids, $frontier);
        }

        return array_values(array_unique($ids));
    }

    private function applyCategoryScope($query, array $categoryIds)
    {
        if (!$categoryIds) {
            return $query;
        }

        return $query->where(function ($q) use ($categoryIds) {
            $q->whereIn('category_id', $categoryIds)
                ->orWhereIn('sub_category_id', $categoryIds);
        });
    }
}
