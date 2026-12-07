<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\Vendor;
use App\Services\ProductDeliveryRateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->select('products.*')
            ->selectRaw('ROW_NUMBER() OVER (ORDER BY products.id ASC) AS serial_no')
            ->with(['category', 'brand', 'vendor'])
            ->when($request->query('status') === 'pending', fn ($q) => $q->where('status', 'pending'))
            ->latest('products.id')
            ->get();

        return view('superadmin.products.index', compact('products'));
    }

    public function approve(Product $product)
    {
        $product->update(['status' => 'published']);

        return back()->with('success', '"' . $product->name . '" approve hoyeche, ekhon website e live.');
    }

    public function reject(Product $product)
    {
        $product->update(['status' => 'rejected']);

        return back()->with('success', '"' . $product->name . '" reject kora hoyeche.');
    }

    /**
     * Color ar Size chhara baki shob attribute (Capacity, Material, ...) value shoho.
     */
    private function otherAttributes()
    {
        return Attribute::with('attributeValues')
            ->whereNotIn('name', ['Color', 'Size'])
            ->orderBy('name')
            ->get();
    }

    public function create()
    {
        $categories = Category::whereNull('parent_id')->where('status', 1)->get(['id', 'name']);
        $brands     = Brand::where('status', 1)->get(['id', 'name']);

        $vendors    = Vendor::where('status', 'approved')->get(['id', 'shop_name']);

        $colors = Attribute::where('name', 'Color')->first()?->attributeValues()->get(['id', 'value']) ?? collect();
        $sizes  = Attribute::where('name', 'Size')->first()?->attributeValues()->get(['id', 'value']) ?? collect();

        $otherAttributes = $this->otherAttributes();

        $deliveryService = app(ProductDeliveryRateService::class);

        return view('superadmin.products.create', compact(
            'categories', 'brands', 'vendors', 'colors', 'sizes', 'otherAttributes'
        ) + [
            'zones'            => $deliveryService->zoneOptions(),
            'deliveryTemplates' => $deliveryService->templateOptions(),
            'delivery'         => $deliveryService->defaults(),
        ]);
    }

    public function store(Request $request)
    {
        // unit variants বন্ধ থাকলে খালি row-গুলো বাদ দাও
        if (! $request->boolean('has_variants')) {
            $request->request->remove('variants');
        }

        $validated = $request->validate([
            'name'                       => ['required', 'string', 'max:255'],
            'slug'                       => ['nullable', 'string', 'max:255'],
            'sku'                        => ['nullable', 'string', 'max:100', 'unique:products,sku'],
            'model_number'               => ['nullable', 'string', 'max:150'],
            'warranty'                   => ['nullable', 'string', 'max:190'],
            'short_description'          => ['nullable', 'string'],
            'description'                => ['nullable', 'string'],
            'category_id'                => ['required', 'exists:categories,id'],
            'sub_category_id'            => ['nullable', 'integer', Rule::exists('categories', 'id')->where('parent_id', $request->input('category_id'))],
            'brand_id'                   => ['nullable', 'exists:brands,id'],
            'vendor_id'                  => ['nullable', 'exists:vendors,id'],
            'product_type'               => ['required', 'in:vendor,supplier,affiliate,dropshipping,wholesale,reseller'],
            'price'                      => ['required', 'numeric', 'min:0'],
            'discount_price'             => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'cost_price'                 => ['nullable', 'numeric', 'min:0'],
            'tags'                       => ['nullable', 'string'],
            'status'                     => ['required', 'in:draft,pending,published,rejected'],
            'is_new'                     => ['nullable', 'boolean'],
            'is_featured'                => ['nullable', 'boolean'],
            'is_hot'                     => ['nullable', 'boolean'],
            'thumbnail'                  => ['required', 'image', 'max:2048'],
            'gallery_images'             => ['nullable', 'array'],
            'gallery_images.*'           => ['image', 'max:2048'],
            'colors'                     => ['nullable', 'array'],
            'colors.*'                   => ['exists:attribute_values,id'],
            'sizes'                      => ['nullable', 'array'],
            'sizes.*'                    => ['exists:attribute_values,id'],
            'other_attributes'           => ['nullable', 'array'],
            'other_attributes.*'         => ['nullable', 'array'],
            'other_attributes.*.*'       => ['exists:attribute_values,id'],
            'has_variants'               => ['nullable', 'boolean'],
            'simple_stock_quantity'      => ['nullable', 'integer', 'min:0'],
            'simple_sku'                 => ['nullable', 'string', 'max:100'],
            'variants'                   => ['nullable', 'array'],
            'variants.*.unit_type'       => ['required_with:variants', 'string'],
            'variants.*.unit_value'      => ['required_with:variants', 'numeric', 'min:0'],
            'variants.*.price'           => ['required_with:variants', 'numeric', 'min:0'],
            'variants.*.stock_quantity'  => ['required_with:variants', 'integer', 'min:0'],
            'variants.*.sku'             => ['nullable', 'string', 'max:100'],
            'specifications'             => ['nullable', 'array'],
            'specifications.*.name'      => ['nullable', 'string', 'max:255'],
            'specifications.*.value'     => ['nullable', 'string', 'max:2000'],
            'sponsored_video_url'        => ['nullable', 'url', 'max:500'],
            'sponsored_video_file'       => ['nullable', 'file', 'mimes:mp4,m4v,webm,ogg,mov', 'max:20480'],
            'offer_images'               => ['nullable', 'array', 'max:5'],
            'offer_images.*'             => ['image', 'max:2048'],
            'offer_descriptions'         => ['nullable', 'array', 'max:5'],
            'offer_descriptions.*'       => ['nullable', 'string', 'max:1000'],
            'emi_plans'                  => ['nullable', 'array', 'max:40'],
            'emi_plans.*.bank_name'      => ['required', 'string', 'max:150'],
            'emi_plans.*.tenure_months'  => ['required', 'integer', 'min:1', 'max:120'],
            'emi_plans.*.fee_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'emi_plans.*.is_active'      => ['nullable', 'boolean'],
            'delivery_rate_template_id'  => ['nullable', 'exists:shipping_rates,id'],
            'delivery_inside_zone_id'    => ['nullable', 'exists:shipping_zones,id'],
            'delivery_outside_zone_id'   => ['nullable', 'exists:shipping_zones,id'],
            'delivery_inside_rate'       => ['nullable', 'numeric', 'min:0'],
            'delivery_outside_rate'      => ['nullable', 'numeric', 'min:0'],
        ]);

        $newOfferPaths = [];
        $inlineImagePaths = [];
        $newVideoPath = null;

        DB::beginTransaction();

        try {
            $thumbnailPath = $request->file('thumbnail')->store('products/thumbnails', 'public');

            if ($request->hasFile('sponsored_video_file')) {
                $newVideoPath = $request->file('sponsored_video_file')->store('products/videos', 'public');
            }

            // description / short_description er moddhe paste kora base64 image gulo file e convert
            $description      = $this->extractInlineImages($validated['description'] ?? null, $inlineImagePaths);
            $shortDescription = $this->extractInlineImages($validated['short_description'] ?? null, $inlineImagePaths);

            $product = Product::create([
                'vendor_id'           => $validated['vendor_id'] ?? null,
                'category_id'         => $validated['category_id'],
                'sub_category_id'     => $validated['sub_category_id'] ?? null,
                'brand_id'            => $validated['brand_id'] ?? null,
                'name'                => $validated['name'],
                'slug'                => $this->uniqueSlug($validated['slug'] ?: $validated['name']),
                'sku'                 => $validated['sku'] ?? null,
                'model_number'        => $validated['model_number'] ?? null,
                'warranty'            => $validated['warranty'] ?? null,
                'description'         => $description,
                'price'               => $validated['price'],
                'discount_price'      => $validated['discount_price'] ?? null,
                'product_type'        => $validated['product_type'],
                'short_description'   => $shortDescription,
                'cost_price'          => $validated['cost_price'] ?? null,
                'tags'                => $validated['tags'] ?? null,
                'stock_quantity'      => (int) ($validated['simple_stock_quantity'] ?? 0),
                'thumbnail'           => $thumbnailPath,
                'sponsored_video_url' => $newVideoPath ?: ($validated['sponsored_video_url'] ?? null),
                'status'              => $validated['status'],
                'is_new'              => $request->boolean('is_new'),
                'is_featured'         => $request->boolean('is_featured'),
                'is_hot'              => $request->boolean('is_hot'),
            ]);

            if ($request->hasFile('gallery_images')) {
                foreach ($request->file('gallery_images') as $index => $image) {
                    $path = $image->store('products/gallery', 'public');

                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'is_primary' => false,
                        'sort_order' => $index,
                    ]);
                }
            }

            $newOfferPaths = $this->storeOfferImages($product, $request, 0);

            $this->syncProductAttributes($product, $validated['colors'] ?? [], 'Color');
            $this->syncProductAttributes($product, $validated['sizes'] ?? [], 'Size');
            $this->syncOtherAttributes($product, $validated['other_attributes'] ?? []);
            $this->syncProductSpecifications($product, $validated['specifications'] ?? []);
            $this->syncProductEmiPlans($product, $validated['emi_plans'] ?? []);

            if ($request->boolean('has_variants') && ! empty($validated['variants'])) {
                $this->syncProductVariants($product, $validated['variants']);
            } elseif ($request->filled('simple_stock_quantity') || $request->filled('simple_sku')) {
                // simple product, single implicit variant carrying stock/sku
                $product->productVariants()->create([
                    'unit_type'      => 'piece',
                    'unit_value'     => 1,
                    'price'          => $validated['price'],
                    'stock_quantity' => $validated['simple_stock_quantity'] ?? 0,
                    'sku'            => $validated['simple_sku'] ?? null,
                ]);
            }

            // products.stock_quantity-oh variant stock er sathe sync rakhe.
            // Simple edit-e kono input na hole purano product-level stock rakhe rakhun.
            if ($product->productVariants()->exists() || $request->filled('simple_stock_quantity')) {
                $product->forceFill([
                    'stock_quantity' => (int) $product->productVariants()->sum('stock_quantity'),
                ])->saveQuietly();
            }

            app(ProductDeliveryRateService::class)->sync($product, $validated);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            if (isset($thumbnailPath)) {
                Storage::disk('public')->delete($thumbnailPath);
            }
            if ($newVideoPath) {
                Storage::disk('public')->delete($newVideoPath);
            }
            foreach ($newOfferPaths as $p) {
                Storage::disk('public')->delete($p);
            }
            foreach ($inlineImagePaths as $p) {
                Storage::disk('public')->delete($p);
            }

            return back()->withInput()->with('error', 'Something went wrong: ' . $e->getMessage());
        }

        return redirect()->route('superadmin.products.index')->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        $product->load(['category', 'subCategory', 'brand', 'vendor', 'productImages', 'colorValues', 'sizeValues', 'productSpecifications', 'offerImages']);

        return view('superadmin.products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $product->load('productEmiPlans');
        $product->load(['productImages', 'colorValues', 'sizeValues', 'productVariants', 'productSpecifications', 'offerImages']);

        $categories = Category::whereNull('parent_id')->where('status', 1)->get(['id', 'name']);
        $subCategories = Category::where('parent_id', $product->category_id)->get(['id', 'name']);
        $brands     = Brand::where('status', 1)->get(['id', 'name']);
        $vendors    = Vendor::where('status', 'approved')->get(['id', 'shop_name']);

        $colors = Attribute::where('name', 'Color')->first()?->attributeValues()->get(['id', 'value']) ?? collect();
        $sizes  = Attribute::where('name', 'Size')->first()?->attributeValues()->get(['id', 'value']) ?? collect();

        $otherAttributes = $this->otherAttributes();

        // ei product-e ager select kora shob attribute value id
        $selectedOtherValueIds = $product->productAttributes()
            ->pluck('attribute_value_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $deliveryService = app(ProductDeliveryRateService::class);

        return view('superadmin.products.edit', compact(
            'product', 'categories', 'subCategories', 'brands', 'vendors', 'colors', 'sizes',
            'otherAttributes', 'selectedOtherValueIds'
        ) + [
            'zones'            => $deliveryService->zoneOptions(),
            'deliveryTemplates' => $deliveryService->templateOptions(),
            'delivery'         => $deliveryService->valuesFor($product),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        // unit variants বন্ধ থাকলে hidden খালি row-গুলো validation থেকে বাদ দাও
        if (! $request->boolean('has_variants')) {
            $request->request->remove('variants');
        }

        $validated = $request->validate([
            'name'                       => ['required', 'string', 'max:255'],
            'slug'                       => ['nullable', 'string', 'max:255', 'unique:products,slug,' . $product->id],
            'sku'                        => ['nullable', 'string', 'max:100', 'unique:products,sku,' . $product->id],
            'model_number'               => ['nullable', 'string', 'max:150'],
            'warranty'                   => ['nullable', 'string', 'max:190'],
            'short_description'          => ['nullable', 'string'],
            'description'                => ['nullable', 'string'],
            'category_id'                => ['required', 'exists:categories,id'],
            'sub_category_id'            => ['nullable', 'integer', Rule::exists('categories', 'id')->where('parent_id', $request->input('category_id'))],
            'brand_id'                   => ['nullable', 'exists:brands,id'],
            'vendor_id'                  => ['nullable', 'exists:vendors,id'],
            'product_type'               => ['required', 'in:vendor,supplier,affiliate,dropshipping,wholesale,reseller'],
            'price'                      => ['required', 'numeric', 'min:0'],
            'discount_price'             => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'cost_price'                 => ['nullable', 'numeric', 'min:0'],
            'tags'                       => ['nullable', 'string'],
            'status'                     => ['required', 'in:draft,pending,published,rejected'],
            'is_new'                     => ['nullable', 'boolean'],
            'is_featured'                => ['nullable', 'boolean'],
            'is_hot'                     => ['nullable', 'boolean'],
            'thumbnail'                  => ['nullable', 'image', 'max:2048'],
            'gallery_images'             => ['nullable', 'array'],
            'gallery_images.*'           => ['image', 'max:2048'],
            'remove_gallery_images'      => ['nullable', 'array'],
            'remove_gallery_images.*'    => ['integer'],
            'colors'                     => ['nullable', 'array'],
            'colors.*'                   => ['exists:attribute_values,id'],
            'sizes'                      => ['nullable', 'array'],
            'sizes.*'                    => ['exists:attribute_values,id'],
            'other_attributes'           => ['nullable', 'array'],
            'other_attributes.*'         => ['nullable', 'array'],
            'other_attributes.*.*'       => ['exists:attribute_values,id'],
            'has_variants'               => ['nullable', 'boolean'],
            'simple_stock_quantity'      => ['nullable', 'integer', 'min:0'],
            'simple_sku'                 => ['nullable', 'string', 'max:100'],
            'variants'                   => ['nullable', 'array'],
            'variants.*.id'              => ['nullable', 'integer', 'exists:product_variants,id'],
            'variants.*.unit_type'       => ['required_with:variants', 'string'],
            'variants.*.unit_value'      => ['required_with:variants', 'numeric', 'min:0'],
            'variants.*.price'           => ['required_with:variants', 'numeric', 'min:0'],
            'variants.*.stock_quantity'  => ['required_with:variants', 'integer', 'min:0'],
            'variants.*.sku'             => ['nullable', 'string', 'max:100'],
            'specifications'             => ['nullable', 'array'],
            'specifications.*.name'      => ['nullable', 'string', 'max:255'],
            'specifications.*.value'     => ['nullable', 'string', 'max:2000'],
            'sponsored_video_url'        => ['nullable', 'url', 'max:500'],
            'sponsored_video_file'       => ['nullable', 'file', 'mimes:mp4,m4v,webm,ogg,mov', 'max:20480'],
            'offer_images'               => ['nullable', 'array', 'max:5'],
            'offer_images.*'             => ['image', 'max:2048'],
            'offer_descriptions'         => ['nullable', 'array', 'max:5'],
            'offer_descriptions.*'       => ['nullable', 'string', 'max:1000'],
            'remove_sponsored_video'     => ['nullable', 'boolean'],
            'existing_offer_descriptions'   => ['nullable', 'array'],
            'existing_offer_descriptions.*' => ['nullable', 'string', 'max:1000'],
            'remove_offer_images'        => ['nullable', 'array'],
            'remove_offer_images.*'      => ['integer'],
            'emi_plans'                  => ['nullable', 'array', 'max:40'],
            'emi_plans.*.bank_name'      => ['required', 'string', 'max:150'],
            'emi_plans.*.tenure_months'  => ['required', 'integer', 'min:1', 'max:120'],
            'emi_plans.*.fee_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'emi_plans.*.is_active'      => ['nullable', 'boolean'],
            'delivery_rate_template_id'  => ['nullable', 'exists:shipping_rates,id'],
            'delivery_inside_zone_id'    => ['nullable', 'exists:shipping_zones,id'],
            'delivery_outside_zone_id'   => ['nullable', 'exists:shipping_zones,id'],
            'delivery_inside_rate'       => ['nullable', 'numeric', 'min:0'],
            'delivery_outside_rate'      => ['nullable', 'numeric', 'min:0'],
        ]);

        // Offer image : moot 5 tar beshi rakha jabe na (ager thaka - remove kora + notun)
        $removeIds = collect($validated['remove_offer_images'] ?? [])->map(fn ($id) => (int) $id)->all();
        $keepCount = $product->offerImages()->whereNotIn('id', $removeIds)->count();
        $newCount  = count($request->file('offer_images', []));

        if ($keepCount + $newCount > 5) {
            return back()->withInput()->withErrors([
                'offer_images' => 'Maximum 5 ta offer image rakha jabe (ekhon ' . $keepCount . ' ta ache).',
            ]);
        }

        $newOfferPaths = [];
        $pathsToDelete = [];
        $inlineImagePaths = [];
        $newVideoPath = null;

        $oldVideoPath = $product->isUploadedSponsoredVideo()
            ? $product->sponsored_video_url
            : null;
        $sponsoredVideoValue = $validated['sponsored_video_url'] ?? null;

        if ($request->hasFile('sponsored_video_file')) {
            $newVideoPath = $request->file('sponsored_video_file')->store('products/videos', 'public');
            $sponsoredVideoValue = $newVideoPath;
            if ($oldVideoPath) {
                $pathsToDelete[] = $oldVideoPath;
            }
        } elseif ($request->boolean('remove_sponsored_video')) {
            if ($oldVideoPath) {
                $pathsToDelete[] = $oldVideoPath;
            }
            $sponsoredVideoValue = null;
        } elseif ($sponsoredVideoValue === null && $oldVideoPath) {
            // Editing other fields must not silently drop an uploaded showcase video.
            $sponsoredVideoValue = $oldVideoPath;
        }

        DB::beginTransaction();

        try {
            foreach (($validated['existing_offer_descriptions'] ?? []) as $offerId => $description) {
                $product->offerImages()->whereKey((int) $offerId)->update(['description' => $description]);
            }
            $oldThumbnail = $product->thumbnail;
            $thumbnailPath = $oldThumbnail;

            if ($request->hasFile('thumbnail')) {
                $thumbnailPath = $request->file('thumbnail')->store('products/thumbnails', 'public');
            }

            // description / short_description er moddhe paste kora base64 image gulo file e convert
            $descriptionHtml      = $this->extractInlineImages($validated['description'] ?? null, $inlineImagePaths);
            $shortDescriptionHtml = $this->extractInlineImages($validated['short_description'] ?? null, $inlineImagePaths);

            $product->update([
                'vendor_id'           => $validated['vendor_id'] ?? null,
                'category_id'         => $validated['category_id'],
                'sub_category_id'     => $validated['sub_category_id'] ?? null,
                'brand_id'            => $validated['brand_id'] ?? null,
                'name'                => $validated['name'],
                'slug'                => $validated['slug'] ?? $product->slug,
                'sku'                 => $validated['sku'] ?? null,
                'model_number'        => $validated['model_number'] ?? null,
                'warranty'            => $validated['warranty'] ?? null,
                'description'         => $descriptionHtml,
                'price'               => $validated['price'],
                'discount_price'      => $validated['discount_price'] ?? null,
                'product_type'        => $validated['product_type'],
                'short_description'   => $shortDescriptionHtml,
                'cost_price'          => $validated['cost_price'] ?? null,
                'tags'                => $validated['tags'] ?? null,
                'stock_quantity'      => (int) ($validated['simple_stock_quantity'] ?? 0),
                'thumbnail'           => $thumbnailPath,
                'sponsored_video_url' => $sponsoredVideoValue,
                'status'              => $validated['status'],
                'is_new'              => $request->boolean('is_new'),
                'is_featured'         => $request->boolean('is_featured'),
                'is_hot'              => $request->boolean('is_hot'),
            ]);

            if ($request->hasFile('thumbnail') && $oldThumbnail) {
                $pathsToDelete[] = $oldThumbnail;
            }

            // Current gallery image : tick deya gulo muche, notun gulo add
            $removeGalleryIds = collect($validated['remove_gallery_images'] ?? [])->map(fn ($id) => (int) $id)->all();

            if (! empty($removeGalleryIds)) {
                foreach ($product->productImages()->whereIn('id', $removeGalleryIds)->get() as $galleryImage) {
                    $pathsToDelete[] = $galleryImage->image_path;
                    $galleryImage->delete();
                }
            }

            if ($request->hasFile('gallery_images')) {
                $startOrder = $product->productImages()->max('sort_order') + 1;

                foreach ($request->file('gallery_images') as $index => $image) {
                    $path = $image->store('products/gallery', 'public');

                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'is_primary' => false,
                        'sort_order' => $startOrder + $index,
                    ]);
                }
            }

            // Offer image : tick deya gulo muche, notun gulo add
            if (! empty($removeIds)) {
                foreach ($product->offerImages()->whereIn('id', $removeIds)->get() as $offerImg) {
                    $pathsToDelete[] = $offerImg->image_path;
                    $offerImg->delete();
                }
            }

            $offerStart    = (int) $product->offerImages()->max('sort_order') + 1;
            $newOfferPaths = $this->storeOfferImages($product, $request, $offerStart);

            $this->syncProductAttributes($product, $validated['colors'] ?? [], 'Color');
            $this->syncProductAttributes($product, $validated['sizes'] ?? [], 'Size');
            $this->syncOtherAttributes($product, $validated['other_attributes'] ?? []);
            $this->syncProductSpecifications($product, $validated['specifications'] ?? []);
            $this->syncProductEmiPlans($product, $validated['emi_plans'] ?? []);

            if ($request->boolean('has_variants') && ! empty($validated['variants'])) {
                $this->syncProductVariants($product, $validated['variants']);
            } else {
                // simple mode — collapse to a single implicit variant, or clear variants entirely
                $product->productVariants()->delete();

                if ($request->filled('simple_stock_quantity') || $request->filled('simple_sku')) {
                    $product->productVariants()->create([
                        'unit_type'      => 'piece',
                        'unit_value'     => 1,
                        'price'          => $validated['price'],
                        'stock_quantity' => $validated['simple_stock_quantity'] ?? 0,
                        'sku'            => $validated['simple_sku'] ?? null,
                    ]);
                }
            }

            // products.stock_quantity-oh variant stock er sathe sync rakhe.
            // Simple edit-e kono input na hole purano product-level stock rakhe rakhun.
            if ($product->productVariants()->exists() || $request->filled('simple_stock_quantity')) {
                $product->forceFill([
                    'stock_quantity' => (int) $product->productVariants()->sum('stock_quantity'),
                ])->saveQuietly();
            }

            app(ProductDeliveryRateService::class)->sync($product, $validated);

            DB::commit();

            // commit hoyar por purano file gulo muche felo
            foreach ($pathsToDelete as $p) {
                Storage::disk('public')->delete($p);
            }
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($newVideoPath) {
                Storage::disk('public')->delete($newVideoPath);
            }
            foreach ($newOfferPaths as $p) {
                Storage::disk('public')->delete($p);
            }
            foreach ($inlineImagePaths as $p) {
                Storage::disk('public')->delete($p);
            }
            if (isset($thumbnailPath) && $thumbnailPath !== $oldThumbnail) {
                Storage::disk('public')->delete($thumbnailPath);
            }

            return back()->withInput()->with('error', 'Something went wrong: ' . $e->getMessage());
        }

        return redirect(route('superadmin.products.index') . '#product-' . $product->id)
            ->with('success', 'Product updated successfully.');
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'product';
        $original = $slug;
        $i = 2;

        while (
            Product::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $original . '-' . $i++;
        }

        return $slug;
    }

    public function destroy(Product $product)
    {
        DB::beginTransaction();

        try {
            if ($product->thumbnail) {
                Storage::disk('public')->delete($product->thumbnail);
            }

            if ($product->isUploadedSponsoredVideo()) {
                Storage::disk('public')->delete($product->sponsored_video_url);
            }

            foreach ($product->productImages as $image) {
                Storage::disk('public')->delete($image->image_path);
            }

            foreach ($product->offerImages as $image) {
                Storage::disk('public')->delete($image->image_path);
            }

            $product->delete();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Could not delete product: ' . $e->getMessage());
        }

        return redirect()->route('superadmin.products.index')->with('success', 'Product deleted successfully.');
    }

    /**
     * Rich text editor e paste kora base64 image (<img src="data:image/...;base64,...">)
     * gulo file hishebe storage/products/description e save kore, src e URL boshay.
     * Save howa path gulo $savedPaths e jama hoy (error hole muchte).
     */
    private function extractInlineImages(?string $html, array &$savedPaths): ?string
    {
        if ($html === null || $html === '' || stripos($html, 'data:image') === false) {
            return $html;
        }

        $allowed = ['jpeg' => 'jpg', 'jpg' => 'jpg', 'png' => 'png', 'gif' => 'gif', 'webp' => 'webp'];

        return preg_replace_callback(
            '#(<img\b[^>]*?\bsrc=)(["\'])data:image/([a-zA-Z0-9.+-]+);base64,([A-Za-z0-9+/=\s]++)\2#i',
            function ($m) use (&$savedPaths, $allowed) {
                $type = strtolower($m[3]);

                if (! isset($allowed[$type])) {
                    return $m[0];
                }

                $binary = base64_decode(preg_replace('/\s+/', '', $m[4]), true);

                if ($binary === false || $binary === '') {
                    return $m[0];
                }

                $path = 'products/description/' . Str::random(40) . '.' . $allowed[$type];
                Storage::disk('public')->put($path, $binary);
                $savedPaths[] = $path;

                return $m[1] . $m[2] . asset('storage/' . $path) . $m[2];
            },
            $html
        ) ?? $html;
    }

    /**
     * Sponsored popup er offer image gulo save kore. Save howa path gulo return kore
     * (error hole oi file gulo muchte).
     */
    private function storeOfferImages(Product $product, Request $request, int $startOrder = 0): array
    {
        $paths = [];

        foreach ($request->file('offer_images', []) as $i => $image) {
            $path = $image->store('products/offers', 'public');
            $paths[] = $path;

            $product->offerImages()->create([
                'image_path' => $path,
                'description' => $request->input("offer_descriptions.{$i}"),
                'sort_order' => $startOrder + $i,
            ]);
        }

        return $paths;
    }

    /**
     * Given selected attribute_value ids and an attribute name (Color/Size),
     * remove old links for that attribute and create fresh ones.
     */
    private function syncProductAttributes(Product $product, array $valueIds, string $attributeName): void
    {
        $attribute = Attribute::where('name', $attributeName)->first();

        if (! $attribute) {
            return;
        }

        $product->productAttributes()
            ->where('attribute_id', $attribute->id)
            ->delete();

        foreach ($valueIds as $valueId) {
            ProductAttribute::create([
                'product_id'         => $product->id,
                'attribute_id'       => $attribute->id,
                'attribute_value_id' => $valueId,
            ]);
        }
    }

    /**
     * Color/Size chhara baki attribute (Capacity etc.) save kore.
     * Input shape: [attribute_id => [value_id, value_id, ...]]
     * Purano shob "other" link muche notun kore banay.
     */
    private function syncOtherAttributes(Product $product, array $selected): void
    {
        $otherAttributeIds = Attribute::whereNotIn('name', ['Color', 'Size'])->pluck('id');

        $product->productAttributes()
            ->whereIn('attribute_id', $otherAttributeIds)
            ->delete();

        foreach ($selected as $attributeId => $valueIds) {
            $attributeId = (int) $attributeId;

            if (! $otherAttributeIds->contains($attributeId) || empty($valueIds)) {
                continue;
            }

            // shudhu oi attribute-er nijer value gulo-i nibo
            $validValueIds = AttributeValue::where('attribute_id', $attributeId)
                ->whereIn('id', (array) $valueIds)
                ->pluck('id');

            foreach ($validValueIds as $valueId) {
                ProductAttribute::create([
                    'product_id'         => $product->id,
                    'attribute_id'       => $attributeId,
                    'attribute_value_id' => $valueId,
                ]);
            }
        }
    }

    /**
     * Specification rows (name + value) : purano shob muche notun kore save kore.
     * Name khali thakle oi row skip hobe.
     */
    private function syncProductSpecifications(Product $product, array $rows): void
    {
        $product->productSpecifications()->delete();

        $order = 0;

        foreach ($rows as $row) {
            $name  = trim((string) ($row['name'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));

            if ($name === '') {
                continue;
            }

            $product->productSpecifications()->create([
                'name'       => $name,
                'value'      => $value !== '' ? $value : null,
                'sort_order' => $order++,
            ]);
        }
    }

    private function syncProductEmiPlans(Product $product, array $rows): void
    {
        $product->productEmiPlans()->delete();
        foreach (array_values($rows) as $index => $row) {
            $product->productEmiPlans()->create([
                'bank_name' => trim($row['bank_name']),
                'tenure_months' => (int) $row['tenure_months'],
                'fee_percentage' => (float) $row['fee_percentage'],
                'is_active' => (bool) ($row['is_active'] ?? true),
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * Create/update unit variant rows submitted from the form, and
     * delete any existing variant rows the user removed in the UI.
     */
    private function syncProductVariants(Product $product, array $variants): void
    {
        $keepIds = [];

        foreach ($variants as $row) {
            if (empty($row['unit_value']) || ! isset($row['price'])) {
                continue;
            }

            if (! empty($row['id'])) {
                $variant = $product->productVariants()->find($row['id']);

                if ($variant) {
                    $variant->update([
                        'unit_type'      => $row['unit_type'],
                        'unit_value'     => $row['unit_value'],
                        'price'          => $row['price'],
                        'stock_quantity' => $row['stock_quantity'] ?? 0,
                        'sku'            => $row['sku'] ?? null,
                    ]);
                } else {
                    $variant = $product->productVariants()->create([
                        'unit_type'      => $row['unit_type'],
                        'unit_value'     => $row['unit_value'],
                        'price'          => $row['price'],
                        'stock_quantity' => $row['stock_quantity'] ?? 0,
                        'sku'            => $row['sku'] ?? null,
                    ]);
                }
            } else {
                $variant = $product->productVariants()->create([
                    'unit_type'      => $row['unit_type'],
                    'unit_value'     => $row['unit_value'],
                    'price'          => $row['price'],
                    'stock_quantity' => $row['stock_quantity'] ?? 0,
                    'sku'            => $row['sku'] ?? null,
                ]);
            }

            $keepIds[] = $variant->id;
        }

        $product->productVariants()->whereNotIn('id', $keepIds)->delete();
    }
}
