<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Services\ProductDeliveryRateService;
use App\Services\ShippingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductDeliveryChargeTest extends TestCase
{
    public function test_product_delivery_charge_is_saved_updated_and_used_at_checkout(): void
    {
        DB::beginTransaction();

        try {
            [$inside, $outside] = $this->zones();
            $product = $this->product();

            app(ProductDeliveryRateService::class)->sync($product, [
                'delivery_inside_zone_id'  => $inside->id,
                'delivery_inside_rate'     => 500,
                'delivery_outside_zone_id' => $outside->id,
                'delivery_outside_rate'    => 800,
            ]);

            $rateName = ProductDeliveryRateService::NAME_PREFIX . $product->id;
            $rate = ShippingRate::where('name', $rateName)->firstOrFail();

            $this->assertSame((int) $inside->id, (int) $rate->shipping_zone_id);
            $this->assertSame(500.0, (float) $rate->rate);
            $this->assertSame((int) $outside->id, (int) $rate->alternate_shipping_zone_id);
            $this->assertSame(800.0, (float) $rate->alternate_rate);
            $this->assertSame($product->name, $rate->product_keyword);

            // Second save updates the same generated rule (no duplicate rows).
            app(ProductDeliveryRateService::class)->sync($product->fresh(), [
                'delivery_inside_zone_id'  => $inside->id,
                'delivery_inside_rate'     => 600,
                'delivery_outside_zone_id' => $outside->id,
                'delivery_outside_rate'    => 900,
            ]);

            $this->assertSame(1, ShippingRate::where('name', $rateName)->count());

            // Checkout charges the product rule per unit for both zones.
            $shipping = app(ShippingService::class);
            $insideCalc = $shipping->calculateForItems($inside->name, [
                ['product_id' => $product->id, 'quantity' => 2],
            ]);
            $outsideCalc = $shipping->calculateForItems($outside->name, [
                ['product_id' => $product->id, 'quantity' => 2],
            ]);

            $this->assertSame(1200.0, round($insideCalc['shipping_cost'], 2));
            $this->assertSame(1800.0, round($outsideCalc['shipping_cost'], 2));

            // Empty rates remove only this product's generated rule.
            app(ProductDeliveryRateService::class)->sync($product->fresh(), [
                'delivery_inside_rate'  => '',
                'delivery_outside_rate' => '',
            ]);

            $this->assertNull(ShippingRate::where('name', $rateName)->first());
        } finally {
            DB::rollBack();
        }
    }

    public function test_existing_delivery_rate_can_be_selected_from_product_form(): void
    {
        DB::beginTransaction();

        try {
            [$inside, $outside] = $this->zones();
            $product = $this->product();

            $template = ShippingRate::create([
                'shipping_zone_id'          => $inside->id,
                'rate'                      => 450,
                'alternate_shipping_zone_id' => $outside->id,
                'alternate_rate'            => 700,
                'name'                      => 'Test Standard Rate',
            ]);

            app(ProductDeliveryRateService::class)->sync($product, [
                'delivery_rate_template_id' => $template->id,
            ]);

            $generated = ShippingRate::where('name', ProductDeliveryRateService::NAME_PREFIX . $product->id)->firstOrFail();

            $this->assertSame(450.0, (float) $generated->rate);
            $this->assertSame(700.0, (float) $generated->alternate_rate);
            $this->assertSame((int) $outside->id, (int) $generated->alternate_shipping_zone_id);
        } finally {
            DB::rollBack();
        }
    }

    public function test_existing_rate_with_outside_primary_zone_is_mapped_to_inside_outside_fields(): void
    {
        DB::beginTransaction();

        try {
            [$inside, $outside] = $this->zones();
            $product = $this->product();

            // Delivery Rates UI-te primary zone "Outside khulna" hote pare.
            $template = ShippingRate::create([
                'shipping_zone_id'           => $outside->id,
                'rate'                       => 700,
                'alternate_shipping_zone_id' => $inside->id,
                'alternate_rate'             => 400,
                'name'                       => 'Test Reversed Zone Rate',
            ]);

            $service = app(ProductDeliveryRateService::class);
            $mapped = $service->templateValues($template);

            $this->assertSame((int) $inside->id, (int) $mapped['inside_zone_id']);
            $this->assertSame((int) $outside->id, (int) $mapped['outside_zone_id']);
            $this->assertSame(400.0, (float) $mapped['inside_rate']);
            $this->assertSame(700.0, (float) $mapped['outside_rate']);

            $service->sync($product, ['delivery_rate_template_id' => $template->id]);

            $generated = ShippingRate::where('name', ProductDeliveryRateService::NAME_PREFIX . $product->id)->firstOrFail();

            $this->assertSame((int) $inside->id, (int) $generated->shipping_zone_id);
            $this->assertSame(400.0, (float) $generated->rate);
            $this->assertSame((int) $outside->id, (int) $generated->alternate_shipping_zone_id);
            $this->assertSame(700.0, (float) $generated->alternate_rate);
        } finally {
            DB::rollBack();
        }
    }

    public function test_delivery_fields_partial_renders_both_zones_and_template_select(): void
    {
        [$inside, $outside] = $this->zones();

        $html = view('components.product-delivery-fields', [
            'zones'            => collect([$inside, $outside]),
            'deliveryTemplates' => collect(),
            'errors'           => (new \Illuminate\Support\ViewErrorBag())->put(
                'default',
                new \Illuminate\Support\MessageBag()
            ),
            'delivery'         => [
                'inside_zone_id'  => $inside->id,
                'outside_zone_id' => $outside->id,
                'inside_rate'     => 500,
                'outside_rate'    => 800,
            ],
        ])->render();

        $this->assertStringContainsString('name="delivery_rate_template_id"', $html);
        $this->assertStringContainsString('name="delivery_inside_zone_id"', $html);
        $this->assertStringContainsString('name="delivery_inside_rate"', $html);
        $this->assertStringContainsString('name="delivery_outside_zone_id"', $html);
        $this->assertStringContainsString('name="delivery_outside_rate"', $html);
    }

    private function zones(): array
    {
        $suffix = Str::random(5);

        return [
            ShippingZone::create([
                'name'    => 'Test Inside Khulna ' . $suffix,
                'regions' => [],
                'status'  => true,
            ]),
            ShippingZone::create([
                'name'    => 'Test Outside Khulna ' . $suffix,
                'regions' => ['OTHERS'],
                'status'  => true,
            ]),
        ];
    }

    private function product(): Product
    {
        return Product::create([
            'name'           => 'Delivery Charge Test ' . Str::random(5),
            'slug'           => 'delivery-charge-' . Str::lower(Str::random(8)),
            'price'          => 1000,
            'stock_quantity' => 10,
            'product_type'   => 'vendor',
            'status'         => 'published',
        ]);
    }
}
