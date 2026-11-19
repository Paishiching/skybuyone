<?php

namespace App\Services;

use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

class ShippingService
{
    /**
     * Checkout-এ ব্যবহার হয় — কাস্টমারের city/district অনুযায়ী
     * সঠিক ShippingZone আর তার Rate বের করা।
     *
     * @return array{zone: ShippingZone|null, rate: ShippingRate|null}
     */
    public function resolve(?string $region): array
    {
        $zone = $this->matchZone($region);

        if (! $zone) {
            $zone = $this->fallbackZone();
        }

        return [
            'zone' => $zone,
            'rate' => $zone ? $this->pickRate($zone) : null,
        ];
    }

    /**
     * শুধু shipping cost (float) দরকার হলে এই শর্টকাট ব্যবহার করুন।
     */
    public function getShippingCost(?string $region): float
    {
        $resolved = $this->resolve($region);

        return $resolved['zone'] && $resolved['rate']
            ? $this->chargeForZone($resolved['rate'], (int) $resolved['zone']->id)
            : 0.0;
    }

    /**
     * Resolve delivery charges for the actual cart/order lines. Product rules
     * override the zone default; unmatched items keep the existing flat rate.
     * A specific rule is charged per unit. The zone default is charged once.
     */
    public function calculateForItems(string|array|null $region, iterable $items): array
    {
        $zone = $this->matchZone($region) ?? $this->fallbackZone();
        if (! $zone) {
            return ['zone' => null, 'rate' => null, 'shipping_cost' => 0.0, 'breakdown' => []];
        }

        $rates = $this->ratesForZone($zone);
        $defaultRate = $rates
            ->filter(fn (ShippingRate $rate) => ! $rate->category_id && ! $rate->sub_category_id && ! trim((string) $rate->product_keyword))
            ->sortBy(fn (ShippingRate $rate) => $this->chargeForZone($rate, (int) $zone->id))
            ->first();

        $lines = collect($items);
        $ids = $lines->map(fn ($item) => is_array($item) ? (int) ($item['product_id'] ?? 0) : (int) ($item->product_id ?? 0))
            ->filter()->unique()->values();
        $products = Product::with(['category', 'subCategory', 'productSpecifications'])->whereIn('id', $ids)->get()->keyBy('id');

        $total = 0.0;
        $hasUnmatchedLines = false;
        $breakdown = [];

        foreach ($lines as $item) {
            $productId = is_array($item) ? (int) ($item['product_id'] ?? 0) : (int) ($item->product_id ?? 0);
            $quantity = max(1, (int) (is_array($item) ? ($item['quantity'] ?? 1) : ($item->quantity ?? 1)));
            $product = $products->get($productId);
            if (! $product) {
                $hasUnmatchedLines = true;
                continue;
            }

            $searchText = mb_strtolower(implode(' ', array_filter([
                $product->name,
                $product->category?->name,
                $product->subCategory?->name,
                ...$product->productSpecifications->flatMap(fn ($spec) => [$spec->name, $spec->value])->all(),
            ])));

            $match = $rates->filter(function (ShippingRate $rate) use ($product, $searchText) {
                if ($rate->category_id && (int) $rate->category_id !== (int) $product->category_id) return false;
                if ($rate->sub_category_id && (int) $rate->sub_category_id !== (int) $product->sub_category_id) return false;
                $keyword = mb_strtolower(trim((string) $rate->product_keyword));
                return $keyword === '' || str_contains($searchText, $keyword);
            })->filter(fn (ShippingRate $rate) => $rate->category_id || $rate->sub_category_id || trim((string) $rate->product_keyword))
                ->sortByDesc(fn (ShippingRate $rate) => (($rate->category_id ? 4 : 0)
                    + ($rate->sub_category_id ? 8 : 0)
                    + (trim((string) $rate->product_keyword) !== '' ? 2 : 0)) * 2
                    + ($rate->alternate_shipping_zone_id ? 1 : 0))
                ->first();

            if ($match) {
                $lineTotal = $this->chargeForZone($match, (int) $zone->id) * $quantity;
                $total += $lineTotal;
                $breakdown[] = ['name' => $match->name, 'amount' => $lineTotal, 'quantity' => $quantity];
            } else {
                $hasUnmatchedLines = true;
            }
        }

        // Existing zone rates remain a single flat fee for the unmatched cart lines.
        if ($hasUnmatchedLines && $defaultRate) {
            $defaultCharge = $this->chargeForZone($defaultRate, (int) $zone->id);
            $total += $defaultCharge;
            $breakdown[] = ['name' => $defaultRate->name, 'amount' => $defaultCharge, 'quantity' => 1];
        }

        return [
            'zone' => $zone,
            'rate' => $defaultRate,
            'shipping_cost' => round($total, 2),
            'breakdown' => $breakdown,
        ];
    }

    /**
     * নির্দিষ্ট region (city/district নাম) কোন zone-এর মধ্যে পড়ে, সেটা বের করা।
     * Case-insensitive ম্যাচ করা হয় ("dhaka" == "Dhaka")।
     */
    protected function matchZone(string|array|null $region): ?ShippingZone
    {
        $regions = collect(is_array($region) ? $region : [$region])
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn ($value) => trim($value));

        if ($regions->isEmpty()) {
            return null;
        }

        $zones = ShippingZone::where('status', true)->get();
        foreach ($regions as $region) {
            $match = $zones->first(function (ShippingZone $zone) use ($region) {
                // Older zones may have no regions configured; their zone name still identifies the destination.
                $zoneRegions = collect($zone->regions ?? [])->push($zone->name);
                return $zoneRegions->contains(fn ($zoneRegion) => strcasecmp(trim((string) $zoneRegion), $region) === 0);
            });
            if ($match) return $match;
        }

        return null;
    }

    /**
     * কোনো zone-এ ম্যাচ না হলে "OTHERS" ট্যাগযুক্ত fallback zone ব্যবহার হয়।
     * (SuperAdmin থেকে একটা zone বানিয়ে regions-এ ["OTHERS"] দিয়ে দিতে হবে)
     */
    protected function fallbackZone(): ?ShippingZone
    {
        return ShippingZone::where('status', true)
            ->get()
            ->first(function (ShippingZone $zone) {
                return collect($zone->regions ?? [])->contains(
                    fn ($r) => strcasecmp(trim($r), 'OTHERS') === 0
                );
            });
    }

    /**
     * একটা zone-এর একাধিক rate থাকতে পারে (future: Standard/Express)।
     * আপাতত সবচেয়ে কম rate-টা ডিফল্ট হিসেবে নেওয়া হচ্ছে।
     */
    protected function pickRate(ShippingZone $zone, ?string $rateName = null): ?ShippingRate
    {
        $rates = $this->ratesForZone($zone);

        if ($rateName) {
            $match = $rates->first(fn ($r) => strcasecmp($r->name, $rateName) === 0);
            if ($match) {
                return $match;
            }
        }

        return $rates->sortBy(fn (ShippingRate $rate) => $this->chargeForZone($rate, (int) $zone->id))->first();
    }

    private function ratesForZone(ShippingZone $zone)
    {
        return ShippingRate::query()
            ->where(function ($query) use ($zone) {
                $query->where('shipping_zone_id', $zone->id)
                    ->orWhere('alternate_shipping_zone_id', $zone->id);
            })
            ->get();
    }

    private function chargeForZone(ShippingRate $rate, int $zoneId): float
    {
        if ((int) $rate->shipping_zone_id === $zoneId) {
            return (float) $rate->rate;
        }

        if ((int) $rate->alternate_shipping_zone_id === $zoneId && $rate->alternate_rate !== null) {
            return (float) $rate->alternate_rate;
        }

        return 0.0;
    }

    public function all(): Collection
    {
        return ShippingRate::all();
    }
    public function paginate(int $perPage = 20)
    {
        return ShippingRate::latest()->paginate($perPage);
    }

    public function find(int $id): ShippingRate
    {
        return ShippingRate::findOrFail($id);
    }

    public function create(array $data): ShippingRate
    {
        return ShippingRate::create($data);
    }

    public function update(int $id, array $data): ShippingRate
    {
        $record = ShippingRate::findOrFail($id);
        $record->update($data);

        return $record;
    }

    public function delete(int $id): bool
    {
        $record = ShippingRate::findOrFail($id);

        return (bool) $record->delete();
    }
}
