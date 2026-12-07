<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Brand;
use App\Models\CompareList;
use App\Models\Product;
use App\Models\WebsiteSetting;
use App\Services\MobileDealFeed;
use App\View\Composers\SuperAdminHeaderComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use League\Flysystem\Visibility;
use League\MimeTypeDetection\ExtensionMimeTypeDetector;

class AppServiceProvider extends ServiceProvider
{
    // Key bodle dile purano menu cache automatic bad hoye jay
    public const HEADER_CATEGORIES_CACHE_KEY = 'header.categories.v5';

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Pagination shob jaygay Bootstrap 5 view use korbe (Tailwind SVG arrow er boro hoye jaoya fix)
        Paginator::useBootstrapFive();

        $this->registerFileinfoFallbackDisk();

        RateLimiter::for('vendor-login', fn (Request $request) => Limit::perMinute(10)
            ->by(strtolower((string) $request->input('email')) . '|' . $request->ip()));
        RateLimiter::for('vendor-register', fn (Request $request) => Limit::perMinute(5)
            ->by('vendor-register|' . $request->ip()));
        RateLimiter::for('partner-login', fn (Request $request) => Limit::perMinute(10)
            ->by(strtolower((string) $request->input('email')) . '|' . $request->ip()));
        RateLimiter::for('partner-register', fn (Request $request) => Limit::perMinute(5)
            ->by('partner-register|' . $request->ip()));

        // Email/phone-level OTP limits. Route throttles already limit by IP;
        // these stop distributed bots from spraying one target inbox.
        RateLimiter::for('otp-send', fn (Request $request) => Limit::perMinutes(10, 6)
            ->by('otp-send|' . hash('sha256', strtolower(trim((string) $request->input('email'))))));
        RateLimiter::for('otp-verify', fn (Request $request) => Limit::perMinute(10)
            ->by('otp-verify|' . hash('sha256', strtolower(trim((string) $request->session()->get('otp_email', ''))))));

        // Super admin shob permission/@can check e auto allowed
        Gate::before(function ($user, $ability) {
            return $user->hasRole(config('route_permissions.super_admin_role', 'superadmin')) ? true : null;
        });

        // Category add/edit/delete korle menu cache nijei clear hobe (Eloquent diye korle)
        $forgetHeaderCategories = function () {
            Cache::forget(self::HEADER_CATEGORIES_CACHE_KEY);
        };
        Category::saved($forgetHeaderCategories);
        Category::deleted($forgetHeaderCategories);
        Brand::saved($forgetHeaderCategories);
        Brand::deleted($forgetHeaderCategories);
        Product::saved($forgetHeaderCategories);
        Product::deleted($forgetHeaderCategories);

        View::composer('*', function ($view) {
            static $settings = null;
            static $headerCategories = null;

            if ($settings === null) {
                $settings = WebsiteSetting::current();
            }

            if ($headerCategories === null) {
                // Keep it short because categories may also be added directly in SQL,
                // which bypasses the Eloquent model cache invalidation events below.
                $headerCategories = Cache::remember(self::HEADER_CATEGORIES_CACHE_KEY, now()->addMinutes(5), function () {
                        $categories = Category::whereNull('parent_id')
                            ->where('status', true)
                            ->with(['children' => function ($q) {
                                $q->where('status', true)
                                    ->orderBy('name');
                            }])
                            ->orderBy('name')
                            ->get();

                        $categoryIds = $categories->pluck('id');
                        $subCategoryIds = $categories->flatMap(fn ($category) => $category->children->pluck('id'));

                        $brandRows = ($categoryIds->isEmpty() && $subCategoryIds->isEmpty())
                            ? collect()
                            : DB::table('products')
                                ->join('brands', 'brands.id', '=', 'products.brand_id')
                                ->where('products.status', 'published')
                                ->where('brands.status', true)
                                ->whereNull('products.deleted_at')
                                ->where(function ($q) use ($categoryIds, $subCategoryIds) {
                                    $q->whereIn('products.category_id', $categoryIds)
                                        ->orWhereIn('products.sub_category_id', $subCategoryIds);
                                })
                                ->select('products.category_id', 'products.sub_category_id', 'brands.id', 'brands.name', 'brands.slug', 'brands.logo')
                                ->distinct()
                                ->orderBy('brands.name')
                                ->get();

                        // Brand list per sub-category + per parent category
                        $brandsBySubCategory = $brandRows->whereNotNull('sub_category_id')->groupBy('sub_category_id');
                        $brandsByOwnCategory = $brandRows->whereNull('sub_category_id')->groupBy('category_id');
                        $brandsByCategory = $brandRows->groupBy('category_id');

                        foreach ($categories as $category) {
                            $parentBrands = collect($brandsByCategory->get($category->id, collect()));

                            foreach ($category->children as $subCategory) {
                                $subCategoryBrands = collect($brandsBySubCategory->get($subCategory->id, collect()))
                                    ->unique('id')
                                    ->values();
                                $subCategory->setRelation('menuBrands', $subCategoryBrands);
                                $parentBrands = $parentBrands->merge($subCategoryBrands);
                            }

                            $category->setRelation('menuBrands', $parentBrands->unique('id')->values());
                            $category->setRelation(
                                'menuBrandsOwn',
                                collect($brandsByOwnCategory->get($category->id, collect()))->unique('id')->values()
                            );
                        }

                        return $categories;
                    });

                // Faka result cache e rakhbo na, notun category add korle jate sathe sathe dekha jay
                if ($headerCategories->isEmpty()) {
                    Cache::forget(self::HEADER_CATEGORIES_CACHE_KEY);
                }
            }

            $view->with('siteSettings', $settings ?: null);

            // $site: kokhono null hoy na, policy/contact/static-area view gulo eta use kore
            $view->with('site', $settings ?: new WebsiteSetting());

            $view->with('headerCategories', $headerCategories);

        });

        // Cart queries are only needed by storefront layouts, never admin pages.
        View::composer('layouts.frontend.*', function ($view) {
            try {
                $view->with('cartCount', app(\App\Services\CartService::class)->getCartCount());
            } catch (\Throwable $e) {
                $view->with('cartCount', 0);
            }

            try {
                $view->with('compareCount', auth()->check()
                    ? CompareList::where('user_id', auth()->id())->count()
                    : 0);
            } catch (\Throwable $e) {
                $view->with('compareCount', 0);
            }
        });

        // SuperAdmin header: pending alerts + latest orders
        View::composer('layouts.superadmin.header', SuperAdminHeaderComposer::class);

        // Mobile bottom nav : center Hot Deals product slider
        View::composer('layouts.frontend.mobile-bottom-nav', function ($view) {
            $deals = ['items' => [], 'has_more' => false];

            try {
                $deals = app(MobileDealFeed::class)->page(1);
            } catch (\Throwable $e) {
                // Keep the fallback Hot Deals button available if the feed is unavailable.
            }

            $view->with('navDeals', $deals);
        });
    }

    /**
     * Server e PHP fileinfo extension (class "finfo") na thakle Laravel er local/public disk
     * "Class finfo not found" diye crash kore. Ei obosthay shob 'local' driver disk ke
     * extension-bhittik mime detector diye chalai, tai Storage::..., ->store() shob controller e kaj kore.
     * fileinfo on hole kichu-i bodlay na, Laravel er normal driver-i cholbe.
     */
    private function registerFileinfoFallbackDisk(): void
    {
        if (class_exists(\finfo::class)) {
            return;
        }

        Storage::extend('local-nofileinfo', function ($app, array $config) {
            $visibility = PortableVisibilityConverter::fromArray(
                $config['permissions'] ?? [],
                $config['directory_visibility'] ?? $config['visibility'] ?? Visibility::PRIVATE
            );

            $links = ($config['links'] ?? null) === 'skip'
                ? LocalFilesystemAdapter::SKIP_LINKS
                : LocalFilesystemAdapter::DISALLOW_LINKS;

            $adapter = new LocalFilesystemAdapter(
                $config['root'],
                $visibility,
                $config['lock'] ?? LOCK_EX,
                $links,
                new ExtensionMimeTypeDetector()
            );

            $flysystem = new Filesystem($adapter, Arr::only($config, [
                'directory_visibility',
                'disable_asserts',
                'retain_visibility',
                'temporary_url',
                'url',
                'visibility',
            ]));

            return new FilesystemAdapter($flysystem, $adapter, $config);
        });

        foreach ((array) config('filesystems.disks', []) as $name => $disk) {
            if (($disk['driver'] ?? null) === 'local') {
                config(["filesystems.disks.{$name}.driver" => 'local-nofileinfo']);
            }
        }
    }
}