<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Tests\TestCase;

class SuperAdminProductShowTest extends TestCase
{
    public function test_views_button_renders_frontend_product_details_inside_superadmin(): void
    {
        $this->actingAs(new User(['name' => 'Super Admin', 'email' => 'superadmin@example.test']));

        $product = new Product([
            'name'   => 'Test Product',
            'slug'   => 'test-product',
            'price'  => '1200.00',
            'status' => 'published',
        ]);
        $product->id = 273;

        $html = view('superadmin.products.show', compact('product'))->render();

        $this->assertStringContainsString('Frontend Product Details Preview', $html);
        $this->assertStringContainsString('products-details/test-product?preview=1', $html);
        $this->assertStringContainsString('Open frontend page', $html);
        $this->assertStringContainsString('Back to list', $html);
        $this->assertStringContainsString('target="_blank"', $html);
    }
}
