<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSpecification;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use Illuminate\Http\Request;

class DeliveryRateController extends Controller
{
    public function index(Request $request)
    {
        $query = ShippingRate::with(['shippingZone', 'alternateShippingZone'])->latest();

        if ($search = $request->input('search')) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        if ($zoneId = $request->input('zone')) {
            $query->where(function ($zoneQuery) use ($zoneId) {
                $zoneQuery->where('shipping_zone_id', $zoneId)
                    ->orWhere('alternate_shipping_zone_id', $zoneId);
            });
        }

        $rates = $query->paginate(20)->withQueryString();
        $zones = ShippingZone::orderBy('name')->get();
        $rates->load(['category', 'subCategory']);

        $stats = [
            'total' => ShippingRate::count(),
            'zones' => ShippingZone::count(),
        ];

        return view('superadmin.delivery-rates.index', compact('rates', 'zones', 'stats'));
    }

    public function create()
    {
        $rate = new ShippingRate();
        $zones = ShippingZone::where('status', true)->orderBy('name')->get();
        $categories = Category::whereNull('parent_id')->orderBy('name')->get();
        $subCategories = Category::whereNotNull('parent_id')->orderBy('name')->get();
        $productMatchOptions = $this->buildProductMatchOptions();

        return view('superadmin.delivery-rates.create', compact('rate', 'zones', 'categories', 'subCategories', 'productMatchOptions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rateValidationRules());
        $validated['alternate_rate'] = ! empty($validated['alternate_shipping_zone_id']) ? $validated['alternate_rate'] : null;

        ShippingRate::create($validated);

        return redirect()->route('superadmin.delivery-rates.index')->with('success', 'Delivery rate created successfully.');
    }

    public function show(ShippingRate $deliveryRate)
    {
        $deliveryRate->load(['shippingZone', 'alternateShippingZone', 'category', 'subCategory']);

        return view('superadmin.delivery-rates.show', ['rate' => $deliveryRate]);
    }

    public function edit(ShippingRate $deliveryRate)
    {
        $zones = ShippingZone::orderBy('name')->get();
        $categories = Category::whereNull('parent_id')->orderBy('name')->get();
        $subCategories = Category::whereNotNull('parent_id')->orderBy('name')->get();
        $productMatchOptions = $this->buildProductMatchOptions($deliveryRate->category_id, $deliveryRate->sub_category_id);

        return view('superadmin.delivery-rates.edit', compact('deliveryRate', 'zones', 'categories', 'subCategories', 'productMatchOptions') + ['rate' => $deliveryRate]);
    }

    public function matchOptions(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sub_category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        return response()->json(['options' => $this->buildProductMatchOptions(
            $data['category_id'] ?? null,
            $data['sub_category_id'] ?? null,
        )]);
    }

    private function buildProductMatchOptions(?int $categoryId = null, ?int $subCategoryId = null): array
    {
        $productFilter = function ($query) use ($categoryId, $subCategoryId) {
            if ($categoryId) $query->where('category_id', $categoryId);
            if ($subCategoryId) $query->where('sub_category_id', $subCategoryId);
            $query->where('status', 'published');
        };

        $specificationValues = ProductSpecification::query()
            ->whereNotNull('value')->where('value', '!=', '')
            ->whereHas('product', $productFilter)
            ->distinct()->orderBy('value')->limit(250)->pluck('value');

        $productNames = Product::query()
            ->whereNotNull('name')
            ->where($productFilter)
            ->orderBy('name')->limit(100)->pluck('name');

        return $specificationValues->merge($productNames)
            ->map(fn ($value) => trim((string) $value))
            ->filter(fn ($value) => $value !== '' && mb_strlen($value) <= 120)
            ->unique(fn ($value) => mb_strtolower($value))
            ->sort(fn ($a, $b) => strcasecmp($a, $b))
            ->values()->all();
    }

    private function rateValidationRules(): array
    {
        return [
            'shipping_zone_id' => ['required', 'exists:shipping_zones,id'],
            'rate' => ['required', 'numeric', 'min:0'],
            'alternate_shipping_zone_id' => ['nullable', 'different:shipping_zone_id', 'exists:shipping_zones,id'],
            'alternate_rate' => ['nullable', 'numeric', 'min:0', 'required_with:alternate_shipping_zone_id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'sub_category_id' => ['nullable', 'exists:categories,id'],
            'product_keyword' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:100'],
        ];
    }

    public function update(Request $request, ShippingRate $deliveryRate)
    {
        $validated = $request->validate($this->rateValidationRules());
        $validated['alternate_rate'] = ! empty($validated['alternate_shipping_zone_id']) ? $validated['alternate_rate'] : null;

        $deliveryRate->update($validated);

        return redirect()->route('superadmin.delivery-rates.index')->with('success', 'Delivery rate updated successfully.');
    }

    public function destroy(ShippingRate $deliveryRate)
    {
        $deliveryRate->delete();

        return redirect()->route('superadmin.delivery-rates.index')->with('success', 'Delivery rate deleted successfully.');
    }
}
