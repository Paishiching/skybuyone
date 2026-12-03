<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [];

        foreach ($this->staticUrls() as $entry) {
            $urls[] = $this->urlTag(
                $entry['loc'],
                $entry['changefreq'],
                $entry['priority'],
                $entry['lastmod'] ?? null
            );
        }

        Product::query()
            ->active()
            ->whereNotNull('slug')
            ->orderBy('id')
            ->chunkById(500, function ($products) use (&$urls) {
                foreach ($products as $product) {
                    $urls[] = $this->urlTag(
                        route('products.details', $product->slug),
                        'weekly',
                        '0.8',
                        $product->updated_at
                    );
                }
            });

        Category::query()
            ->where('status', true)
            ->whereNotNull('slug')
            ->orderBy('id')
            ->chunkById(500, function ($categories) use (&$urls) {
                foreach ($categories as $category) {
                    $urls[] = $this->urlTag(
                        route('categories.shop', ['category' => $category->slug]),
                        'weekly',
                        '0.6',
                        $category->updated_at
                    );
                }
            });

        Brand::query()
            ->where('status', true)
            ->whereNotNull('slug')
            ->whereHas('products', fn ($query) => $query->active())
            ->orderBy('id')
            ->chunkById(500, function ($brands) use (&$urls) {
                foreach ($brands as $brand) {
                    $urls[] = $this->urlTag(
                        route('categories.shop', ['brands' => [$brand->slug]]),
                        'weekly',
                        '0.5',
                        $brand->updated_at
                    );
                }
            });

        $xml = implode("\n", array_merge([
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ], $urls, ['</urlset>'])) . "\n";

        return response($xml, 200)
            ->header('Content-Type', 'application/xml; charset=utf-8')
            ->header('X-Content-Type-Options', 'nosniff');
    }

    /**
     * @return array<int, array{loc: string, changefreq: string, priority: string, lastmod?: mixed}>
     */
    private function staticUrls(): array
    {
        $today = Carbon::now()->toAtomString();

        return [
            ['loc' => route('homes'), 'changefreq' => 'daily', 'priority' => '1.0', 'lastmod' => $today],
            ['loc' => route('categories.index'), 'changefreq' => 'weekly', 'priority' => '0.8', 'lastmod' => $today],
            ['loc' => route('categories.shop'), 'changefreq' => 'daily', 'priority' => '0.9', 'lastmod' => $today],
            ['loc' => route('brands.index'), 'changefreq' => 'weekly', 'priority' => '0.7', 'lastmod' => $today],
            ['loc' => route('stores'), 'changefreq' => 'weekly', 'priority' => '0.6', 'lastmod' => $today],
            ['loc' => route('dropshippings'), 'changefreq' => 'weekly', 'priority' => '0.6', 'lastmod' => $today],
            ['loc' => route('wholesales'), 'changefreq' => 'weekly', 'priority' => '0.6', 'lastmod' => $today],
            ['loc' => route('page.index'), 'changefreq' => 'monthly', 'priority' => '0.5', 'lastmod' => $today],
            ['loc' => route('blog.index'), 'changefreq' => 'weekly', 'priority' => '0.5', 'lastmod' => $today],
            ['loc' => route('complaint.index'), 'changefreq' => 'monthly', 'priority' => '0.4', 'lastmod' => $today],
            ['loc' => route('warranty.index'), 'changefreq' => 'monthly', 'priority' => '0.4', 'lastmod' => $today],
            ['loc' => route('contacts.index'), 'changefreq' => 'monthly', 'priority' => '0.5', 'lastmod' => $today],
            ['loc' => route('policy.shipping'), 'changefreq' => 'monthly', 'priority' => '0.4', 'lastmod' => $today],
            ['loc' => route('policy.returns'), 'changefreq' => 'monthly', 'priority' => '0.4', 'lastmod' => $today],
            ['loc' => route('policy.refund'), 'changefreq' => 'monthly', 'priority' => '0.4', 'lastmod' => $today],
            ['loc' => route('policy.support'), 'changefreq' => 'monthly', 'priority' => '0.4', 'lastmod' => $today],
            ['loc' => route('policy.payment'), 'changefreq' => 'monthly', 'priority' => '0.4', 'lastmod' => $today],
            ['loc' => route('policy.faq'), 'changefreq' => 'monthly', 'priority' => '0.4', 'lastmod' => $today],
            ['loc' => route('policy.privacy'), 'changefreq' => 'monthly', 'priority' => '0.4', 'lastmod' => $today],
            ['loc' => route('become-vendor.create'), 'changefreq' => 'monthly', 'priority' => '0.5', 'lastmod' => $today],
            ['loc' => route('become-supplier.create'), 'changefreq' => 'monthly', 'priority' => '0.5', 'lastmod' => $today],
            ['loc' => route('become-affiliate.create'), 'changefreq' => 'monthly', 'priority' => '0.5', 'lastmod' => $today],
            ['loc' => route('become-reseller.create'), 'changefreq' => 'monthly', 'priority' => '0.5', 'lastmod' => $today],
        ];
    }

    private function urlTag(
        string $location,
        string $changeFrequency,
        string $priority,
        mixed $lastModified = null
    ): string {
        $lines = [
            '  <url>',
            '    <loc>' . $this->escape($location) . '</loc>',
        ];

        if ($lastModified !== null && $lastModified !== '') {
            try {
                $lines[] = '    <lastmod>' . $this->escape(Carbon::parse($lastModified)->toAtomString()) . '</lastmod>';
            } catch (\Throwable $e) {
                // Invalid timestamps should never break the sitemap.
            }
        }

        $lines[] = '    <changefreq>' . $this->escape($changeFrequency) . '</changefreq>';
        $lines[] = '    <priority>' . $this->escape($priority) . '</priority>';
        $lines[] = '  </url>';

        return implode("\n", $lines);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
