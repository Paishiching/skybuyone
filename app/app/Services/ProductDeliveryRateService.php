<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\ShippingZone;

/**
 * Product create/edit form er delivery charge ke existing shipping_rates
 * table-e product-specific rule hisabe save kore. Naya column/conflict lagbe na:
 * generated row-er name "Product delivery #{product_id}" diye chinhito hoy.
 *
 * ShippingService already product_keyword + category diye rate match kore,
 * tai ei rule checkout-e automatically kaj kore (per-unit charge).
 */
class ProductDeliveryRateService
{
    public const NAME_PREFIX = 'Product delivery #';

    public function nameFor(Product $product): string
    {
        return self::NAME_PREFIX . $product->id;
    }

    public function zoneOptions()
    {
        return ShippingZone::where('status', true)->orderBy('name')->get();
    }

    public function templateOptions()
    {
        return ShippingRate::with(['shippingZone', 'alternateShippingZone'])
            ->where('name', 'not like', self::NAME_PREFIX . '%')
            ->orderBy('name')
            ->get();
    }

    /** Khulna inside/outside zone ke name diye chaina; na pele first/last zone. */
    public function suggestedZones(): array
    {
        $zones = $this->zoneOptions();

        $inside = $zones->first(fn (ShippingZone $zone) => stripos($zone->name, 'inside') !== false)
            ?? $zones->first();

        $outside = $zones->first(fn (ShippingZone $zone) => stripos($zone->name, 'outside') !== false)
            ?? $zones->last();

        return [$inside, $outside];
    }

    /** Zone name ("inside"/"outside") diye tar role chinhito kore. */
    private function zoneRole(?ShippingZone $zone): ?string
    {
        if (! $zone) {
            return null;
        }

        $name = mb_strtolower((string) $zone->name);

        if (str_contains($name, 'inside')) {
            return 'inside';
        }

        if (str_contains($name, 'outside')) {
            return 'outside';
        }

        return null;
    }

    /**
     * Existing Delivery Rate-er primary/alternate value ke amader
     * "Inside Khulna / Outside Khulna" field-e semantic hisabe map kore.
     * (Delivery Rates UI-te kakhono primary = Outside khulna hote pare.)
     */
    public function templateValues(ShippingRate $template): array
    {
        $primary   = $template->shippingZone;
        $alternate = $template->alternateShippingZone;

        $insideZone  = $primary;
        $outsideZone = $alternate;
        $insideRate  = (float) $template->rate;
        $outsideRate = $template->alternate_rate !== null ? (float) $template->alternate_rate : null;

        if ($this->zoneRole($primary) === 'outside' && $this->zoneRole($alternate) === 'inside') {
            [$insideZone, $outsideZone] = [$alternate, $primary];
            [$insideRate, $outsideRate] = [$outsideRate, $insideRate];
        } elseif ($this->zoneRole($primary) === 'outside' && ! $alternate) {
            $insideZone  = null;
            $outsideZone = $primary;
            $insideRate  = null;
            $outsideRate = (float) $template->rate;
        }

        return [
            'inside_zone_id'  => $insideZone?->id,
            'outside_zone_id' => $outsideZone?->id,
            'inside_rate'     => $insideRate,
            'outside_rate'    => $outsideRate,
        ];
    }

    /** Empty product form er jonno default zone + blank rates. */
    public function defaults(): array
    {
        [$inside, $outside] = $this->suggestedZones();

        return [
            'inside_zone_id'  => $inside?->id,
            'outside_zone_id' => $outside?->id,
            'inside_rate'     => '',
            'outside_rate'    => '',
        ];
    }

    /** Edit form-e existing product rule thakle tar man dite hobe. */
    public function valuesFor(Product $product): array
    {
        $defaults = $this->defaults();
        $rate     = $this->existingFor($product);

        if (! $rate) {
            return $defaults;
        }

        $values = $this->templateValues($rate);

        return [
            'inside_zone_id'  => $values['inside_zone_id'] ?? $defaults['inside_zone_id'],
            'outside_zone_id' => $values['outside_zone_id'] ?? null,
            'inside_rate'     => $values['inside_rate'] !== null ? (string) $values['inside_rate'] : '',
            'outside_rate'    => $values['outside_rate'] !== null ? (string) $values['outside_rate'] : '',
        ];
    }

    public function existingFor(Product $product): ?ShippingRate
    {
        return ShippingRate::where('name', $this->nameFor($product))->first();
    }

    /**
     * Form input (or selected template) theke product-specific rule create/update.
     * Rate na thakle shudhu ei product-er generated rule muche felo; other
     * manual Delivery Rates ke touch kora hoy na.
     */
    public function sync(Product $product, array $input): void
    {
        $template = ! empty($input['delivery_rate_template_id'])
            ? ShippingRate::find($input['delivery_rate_template_id'])
            : null;

        [$insideZone, $outsideZone] = $this->suggestedZones();
        $templateValues = $template ? $this->templateValues($template) : [];

        $insideZoneId = $this->firstFilled(
            $input,
            'delivery_inside_zone_id',
            $templateValues['inside_zone_id'] ?? $insideZone?->id
        );
        $outsideZoneId = $this->firstFilled(
            $input,
            'delivery_outside_zone_id',
            $templateValues['outside_zone_id'] ?? $outsideZone?->id
        );

        $insideRate = $this->rateValue(
            $this->firstFilled($input, 'delivery_inside_rate', $templateValues['inside_rate'] ?? null)
        );
        $outsideRate = $this->rateValue(
            $this->firstFilled($input, 'delivery_outside_rate', $templateValues['outside_rate'] ?? null)
        );

        if ($insideRate === null && $outsideRate === null) {
            $this->existingFor($product)?->delete();

            return;
        }

        // Shudhu outside charge deya hole takei primary rate dhore nei.
        if ($insideRate === null) {
            $insideRate  = $outsideRate;
            $outsideRate = null;

            $tempZoneId  = $insideZoneId;
            $insideZoneId = $outsideZoneId;
            $outsideZoneId = $tempZoneId;
        }

        $insideZoneId = $this->validZoneId($insideZoneId, $insideZone?->id);
        if (! $insideZoneId) {
            return;
        }

        $hasOutside = $outsideRate !== null
            && $outsideZoneId
            && (int) $outsideZoneId !== (int) $insideZoneId;

        ShippingRate::updateOrCreate(
            ['name' => $this->nameFor($product)],
            [
                'shipping_zone_id'          => (int) $insideZoneId,
                'rate'                      => $insideRate,
                'alternate_shipping_zone_id' => $hasOutside ? (int) $outsideZoneId : null,
                'alternate_rate'            => $hasOutside ? $outsideRate : null,
                'category_id'               => $product->category_id,
                'sub_category_id'           => $product->sub_category_id,
                'product_keyword'           => mb_substr(trim((string) $product->name), 0, 120),
            ]
        );
    }

    private function firstFilled(array $input, string $key, mixed $fallback = null): mixed
    {
        $value = $input[$key] ?? null;

        if ($value === null || (is_string($value) && trim($value) === '')) {
            return $fallback;
        }

        return $value;
    }

    private function rateValue(mixed $value): ?float
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        return max(0, (float) $value);
    }

    private function validZoneId(mixed $zoneId, mixed $fallback): ?int
    {
        $candidate = (int) ($zoneId ?: $fallback);

        if (! $candidate) {
            return null;
        }

        if (ShippingZone::whereKey($candidate)->exists()) {
            return $candidate;
        }

        $fallbackId = (int) ($fallback ?: 0);

        return $fallbackId && ShippingZone::whereKey($fallbackId)->exists() ? $fallbackId : null;
    }
}
