<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ProductPreviewAndShowcaseTest extends TestCase
{
    public function test_embed_preview_hides_frontend_header_and_footer(): void
    {
        $template = "@extends('layouts.frontend.app') @section('content')<p>PREVIEW-ONLY-CONTENT</p>@endsection";

        $preview = Blade::render($template, ['embedPreview' => true]);
        $normal = Blade::render($template, ['embedPreview' => false]);

        $this->assertStringContainsString('PREVIEW-ONLY-CONTENT', $preview);
        $this->assertStringNotContainsString('id="searchInput"', $preview);
        $this->assertStringNotContainsString('All Categories', $preview);
        $this->assertStringContainsString('noindex, nofollow', $preview);

        $this->assertStringContainsString('PREVIEW-ONLY-CONTENT', $normal);
        $this->assertStringContainsString('id="searchInput"', $normal);
        $this->assertStringContainsString('All Categories', $normal);
        $this->assertStringContainsString('index, follow', $normal);
    }

    public function test_showcase_video_helper_handles_uploaded_and_linked_videos(): void
    {
        $uploaded = new Product(['sponsored_video_url' => 'products/videos/demo.mp4']);
        $this->assertTrue($uploaded->isUploadedSponsoredVideo());
        $this->assertSame(asset('storage/products/videos/demo.mp4'), $uploaded->sponsoredVideoSrc());

        $youtube = new Product(['sponsored_video_url' => 'https://www.youtube.com/watch?v=abcdefghijk']);
        $this->assertFalse($youtube->isUploadedSponsoredVideo());
        $this->assertSame('https://www.youtube.com/watch?v=abcdefghijk', $youtube->sponsoredVideoSrc());
    }

    public function test_uploaded_showcase_video_is_rendered_on_product_page(): void
    {
        $product = new Product([
            'name'                => 'Demo Product',
            'slug'                => 'demo-product',
            'sku'                 => 'DEMO-1',
            'price'               => '1000.00',
            'status'              => 'published',
            'sponsored_video_url' => 'products/videos/demo.mp4',
        ]);
        $product->id = 273;

        foreach ([
            'productImages', 'colorValues', 'sizeValues', 'productVariants',
            'productSpecifications', 'productEmiPlans', 'questions', 'reviews', 'offerImages',
        ] as $relation) {
            $product->setRelation($relation, collect());
        }
        $product->setRelation('primaryImage', null);
        $product->setRelation('category', new Category(['name' => 'Electronics']));
        $product->setRelation('subCategory', new Category(['name' => 'Inverter AC']));
        $product->setRelation('brand', new Brand(['name' => 'Gree']));
        $product->setRelation('vendor', new Vendor(['name' => 'Buydor']));

        $html = view('frontend.products.show', [
            'product'             => $product,
            'relatedProducts'     => collect(),
            'sameCategoryProducts' => collect(),
            'embedPreview'        => true,
            'errors'              => (new \Illuminate\Support\ViewErrorBag())->put(
                'default',
                new \Illuminate\Support\MessageBag()
            ),
        ])->render();

        $this->assertStringContainsString('Showcase', $html);
        $this->assertStringContainsString('products/videos/demo.mp4', $html);
        $this->assertStringContainsString('<video', $html);
    }
}
