<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        $this->app['url']->forceRootUrl('http://localhost');
    }

    public function test_sitemap_is_valid_xml_with_public_urls(): void
    {
        $product = Product::active()->whereNotNull('slug')->firstOrFail();
        $category = Category::where('status', true)->whereNotNull('slug')->firstOrFail();
        $brand = Brand::where('status', true)
            ->whereNotNull('slug')
            ->whereHas('products', fn ($query) => $query->active())
            ->firstOrFail();

        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('urlset', $xml->getName());

        $urls = [];
        foreach ($xml->url as $node) {
            $urls[] = (string) $node->loc;
        }

        $this->assertContains(url('/'), $urls);
        $this->assertContains(route('products.details', $product->slug), $urls);
        $this->assertContains(route('categories.shop', ['category' => $category->slug]), $urls);
        $this->assertContains(route('categories.shop', ['brands' => [$brand->slug]]), $urls);
        $this->assertNotContains(url('/login-verify'), $urls);
        $this->assertNotContains(url('/checkout-index'), $urls);
    }

    public function test_frontend_layout_allows_indexing_and_has_canonical_url(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('name="robots" content="index, follow"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertDontSee('noindex, follow', false);
    }

    public function test_robots_points_to_live_sitemap(): void
    {
        $robots = (string) file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('User-agent: *', $robots);
        $this->assertStringContainsString('Sitemap: https://buydorbd.com/sitemap.xml', $robots);
        $this->assertStringContainsString('Disallow: /login-verify', $robots);
    }
}
