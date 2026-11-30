<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RfqFormSmokeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        $this->app['url']->forceRootUrl('http://localhost');
        $this->withSession(['_token' => 'test-token']);
    }

    public function test_create_page_has_expected_fields(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'status' => 1]);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        $user->assignRole('customer');
        \App\Models\Customer::firstOrCreate(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get('/account/rfqs/create')
            ->assertOk()
            ->assertSee('Mobile / WhatsApp number')
            ->assertSee('Expected price')
            ->assertSee('Type product name')
            ->assertDontSee('Note for this product')
            ->assertDontSee('name="unit"', false);
    }

    public function test_request_can_be_submitted_with_selected_and_custom_products(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'status' => 1]);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        $user->assignRole('customer');
        \App\Models\Customer::firstOrCreate(['user_id' => $user->id]);
        $product = Product::where('status', 'published')->first() ?? Product::first();

        $response = $this->actingAs($user)->post('/account/rfqs', [
            '_token' => 'test-token',
            'products' => [
                [
                    'mode' => 'select',
                    'product_id' => $product->id,
                    'quantity' => 5,
                    'expected_price' => '1200.50',
                ],
                [
                    'mode' => 'custom',
                    'custom_name' => 'Custom spare part',
                    'quantity' => 2,
                    'expected_price' => '',
                ],
            ],
            'requirements' => 'Please quote your best price with delivery to Dhaka.',
            'customer_name' => 'Test Buyer',
            'customer_phone' => '01711111111',
            'same_whatsapp' => '1',
            'customer_email' => 'buyer@example.test',
            'payment_method' => 'bKash',
            'share_business_card' => '1',
            'agree_rules' => '1',
        ]);

        $response->assertRedirect();

        $rfq = Rfq::latest()->first();
        $this->assertSame('Test Buyer', $rfq->customer_name);
        $this->assertSame('01711111111', $rfq->customer_whatsapp);
        $this->assertSame(7, (int) $rfq->quantity);
        $this->assertCount(2, $rfq->products);
        $this->assertSame(5, (int) $rfq->products[0]->quantity);
        $this->assertSame('1200.50', (string) $rfq->products[0]->expected_price);
        $this->assertSame('Custom spare part', $rfq->products[1]->name);

        $this->actingAs($user)->get('/account/rfqs/'.$rfq->id)
            ->assertOk()
            ->assertSee('Qty: 5')
            ->assertSee('BDT 1,200.50');
    }

    public function test_request_can_use_a_separate_whatsapp_number(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'status' => 1]);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        $user->assignRole('customer');
        \App\Models\Customer::firstOrCreate(['user_id' => $user->id]);
        $product = Product::where('status', 'published')->first() ?? Product::first();

        $this->actingAs($user)->post('/account/rfqs', [
            '_token' => 'test-token',
            'products' => [[
                'mode' => 'select',
                'product_id' => $product->id,
                'quantity' => 1,
                'expected_price' => null,
            ]],
            'requirements' => 'Need a quote.',
            'customer_name' => 'Test Buyer',
            'customer_phone' => '01711111111',
            'same_whatsapp' => '0',
            'customer_whatsapp' => '01822222222',
            'customer_email' => 'buyer@example.test',
            'payment_method' => 'Bank Transfer',
            'share_business_card' => '1',
            'agree_rules' => '1',
        ])->assertRedirect();

        $this->assertSame('01822222222', Rfq::latest()->first()->customer_whatsapp);
    }
}
