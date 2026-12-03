@extends('layouts.superadmin.app')

@section('title','Edit Product')

@section('content')

    <!--start page wrapper -->
    <div class="page-wrapper">
        <div class="page-content">

            <!--breadcrumb-->
            <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
                <div class="breadcrumb-title pe-3">eCommerce</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.products.index') }}">Products</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Edit Product</li>
                        </ol>
                    </nav>
                </div>
                <div class="ms-auto">
                    <a href="{{ route('superadmin.products.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bx bx-arrow-back"></i> Back to Products
                    </a>
                </div>
            </div>
            <!--end breadcrumb-->

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    <strong><i class="bx bx-error-circle"></i> {{ session('error') }}</strong>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show">
                    <strong><i class="bx bx-error-circle"></i> Please fix the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <form action="{{ route('superadmin.products.update', $product->id) }}" method="POST" enctype="multipart/form-data" id="productForm" novalidate>
                @csrf
                @method('PUT')

                <div class="row">

                    <!-- LEFT COLUMN -->
                    <div class="col-lg-8">

                        <!-- Basic Info -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <h5 class="card-title d-flex align-items-center gap-2">
                                    <i class="bx bx-info-circle text-primary"></i> Basic Information
                                </h5>
                                <p class="text-muted small mb-3">Enter the core details of the product.</p>
                                <hr/>

                                <div class="mb-3">
                                    <label for="name" class="form-label">Product Title <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                           id="name" placeholder="e.g. Premium Basmati Rice" value="{{ old('name', $product->name) }}" required>
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="slug" class="form-label">Slug</label>
                                        <input type="text" name="slug" class="form-control @error('slug') is-invalid @enderror" id="slug"
                                               placeholder="auto-generated-from-title" value="{{ old('slug', $product->slug) }}">
                                        <small class="text-muted">Leave blank to keep the current slug</small>
                                        @error('slug') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="sku" class="form-label">Product SKU</label>
                                        <input type="text" name="sku" class="form-control @error('sku') is-invalid @enderror" id="sku"
                                               placeholder="e.g. PROD-0001" value="{{ old('sku', $product->sku) }}">
                                        @error('sku') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="model_number" class="form-label">Model number <span class="text-muted fw-normal">(optional)</span></label>
                                        <input type="text" name="model_number" class="form-control @error('model_number') is-invalid @enderror" id="model_number" maxlength="150" placeholder="e.g. QA55Q60D" value="{{ old('model_number', $product->model_number) }}">
                                        @error('model_number') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="warranty" class="form-label">Warranty</label>
                                        <input type="text" name="warranty" class="form-control @error('warranty') is-invalid @enderror" id="warranty" maxlength="190" placeholder="e.g. 3 years replacement warranty" value="{{ old('warranty', $product->warranty) }}">
                                        @error('warranty') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                </div>

                                <div class="mb-3 mt-3">
                                    <label for="short_description" class="form-label">Short Description</label>
                                    <textarea name="short_description" class="form-control" id="short_description"
                                              rows="2" placeholder="A brief summary shown on listing / card pages">{{ old('short_description', $product->short_description) }}</textarea>
                                </div>

                                <div class="mb-0">
                                    <label for="description" class="form-label">Long Description</label>
                                    <textarea name="description" id="mytextarea" class="form-control">{{ old('description', $product->description) }}</textarea>
                                </div>
                            </div>
                        </div>
                        <!-- /Basic Info -->

                        <!-- Product Images -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <h5 class="card-title d-flex align-items-center gap-2">
                                    <i class="bx bx-image text-primary"></i> Product Images
                                </h5>
                                <p class="text-muted small mb-3">Upload a new thumbnail/gallery only if you want to replace or add images.</p>
                                <hr/>
                                <div class="mb-3">
                                    <label for="thumbnail" class="form-label">Thumbnail Image</label>
                                    <input type="file" name="thumbnail" id="thumbnail" class="form-control @error('thumbnail') is-invalid @enderror" accept="image/*">
                                    <small class="text-muted">Leave blank to keep the current thumbnail. Recommended size: 800x800px, max 2MB</small>
                                    @error('thumbnail') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    <div id="thumbnailPreview" class="mt-2">
                                        @if ($product->thumbnail)
                                            <img src="{{ asset('storage/' . $product->thumbnail) }}" alt="{{ $product->name }}" style="max-height:120px;border-radius:6px;">
                                        @endif
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="image-uploadify" class="form-label">Add More Gallery Images</label>
                                    <input name="gallery_images[]" id="image-uploadify" type="file" accept="image/*" multiple class="form-control">
                                    <small class="text-muted">You can select multiple images, max 2MB each</small>
                                </div>

                                @if ($product->productImages->count())
                                    <div class="mb-0">
                                        <label class="form-label fw-semibold">Current Gallery Images</label>
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach ($product->productImages as $image)
                                                <div class="position-relative gallery-thumb">
                                                    <input type="checkbox" name="remove_gallery_images[]" value="{{ $image->id }}"
                                                           id="rm_gallery_{{ $image->id }}" class="gallery-remove-input d-none"
                                                           {{ in_array($image->id, old('remove_gallery_images', [])) ? 'checked' : '' }}>
                                                    <label for="rm_gallery_{{ $image->id }}" class="gallery-remove-btn" title="Remove this image">&times;</label>
                                                    <img src="{{ asset('storage/' . $image->image_path) }}" alt="{{ $product->name }}">
                                                    <span class="gallery-removed-badge">Removed</span>
                                                </div>
                                            @endforeach
                                        </div>
                                        <small class="text-muted d-block mt-1">Image-er upore red cross e click korle "Removed" hobe ebong Save korle oi image delete hobe. Bhul hole abar cross e click korle undo hobe.</small>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <!-- /Product Images -->

                        <!-- Variants: Color & Size + Other Attributes -->
                        <div class="card border-0 shadow-sm" id="attributeCard">
                            <div class="card-body p-4">
                                <h5 class="card-title d-flex align-items-center gap-2">
                                    <i class="bx bx-palette text-primary"></i> Color, Size & Attributes
                                </h5>
                                <p class="text-muted small mb-3">Select the colors, sizes and other attributes (e.g. Capacity) available for this product (optional).</p>
                                <hr/>

                                @php
                                    $selectedColors = old('colors', $product->colorValues->pluck('id')->toArray());
                                    $selectedSizes  = old('sizes', $product->sizeValues->pluck('id')->toArray());
                                @endphp

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Colors</label>
                                        <div class="border rounded p-3 d-flex flex-wrap gap-3 bg-light">
                                            @forelse($colors ?? [] as $color)
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="colors[]" value="{{ $color->id }}" id="color_{{ $color->id }}"
                                                        {{ in_array($color->id, $selectedColors) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="color_{{ $color->id }}">{{ $color->value }}</label>
                                                </div>
                                            @empty
                                                <span class="text-muted small">No colors added yet</span>
                                            @endforelse
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Sizes</label>
                                        <div class="border rounded p-3 d-flex flex-wrap gap-3 bg-light">
                                            @forelse($sizes ?? [] as $size)
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="sizes[]" value="{{ $size->id }}" id="size_{{ $size->id }}"
                                                        {{ in_array($size->id, $selectedSizes) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="size_{{ $size->id }}">{{ $size->value }}</label>
                                                </div>
                                            @empty
                                                <span class="text-muted small">No sizes added yet</span>
                                            @endforelse
                                        </div>
                                    </div>

                                    {{-- Capacity ar baki shob attribute --}}
                                    @foreach($otherAttributes ?? [] as $attr)
                                        @php
                                            $attrSelected = old(
                                                'other_attributes.' . $attr->id,
                                                collect($selectedOtherValueIds ?? [])->intersect($attr->attributeValues->pluck('id'))->values()->all()
                                            );
                                        @endphp
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">{{ $attr->name }}</label>
                                            <div class="border rounded p-3 d-flex flex-wrap gap-3 bg-light">
                                                @forelse($attr->attributeValues as $val)
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="other_attributes[{{ $attr->id }}][]"
                                                            value="{{ $val->id }}"
                                                            id="attr_{{ $attr->id }}_{{ $val->id }}"
                                                            {{ in_array($val->id, $attrSelected) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="attr_{{ $attr->id }}_{{ $val->id }}">{{ $val->value }}</label>
                                                    </div>
                                                @empty
                                                    <span class="text-muted small">No {{ strtolower($attr->name) }} values added yet</span>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <!-- /Color & Size + Other Attributes -->

                        <!-- Unit Variants -->
                        <div class="card border-0 shadow-sm" id="variantCard">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <h5 class="card-title d-flex align-items-center gap-2 mb-0">
                                        <i class="bx bx-package text-primary"></i> Unit Variants
                                    </h5>
                                    <button type="button" id="addVariantBtn" class="btn btn-primary btn-sm">
                                        <i class="bx bx-plus"></i> Add Variant
                                    </button>
                                </div>

                                <p class="text-muted small mb-3">Define selling units for this product, e.g. 1kg, 500gram, 1 piece — each with its own price and stock.</p>
                                <hr/>
                                @php
                                    $dbVariants = $product->productVariants
                                        ->map(fn ($v) => [
                                            'id'             => $v->id,
                                            'unit_type'      => $v->unit_type,
                                            'unit_value'     => $v->unit_value,
                                            'price'          => $v->price,
                                            'stock_quantity' => $v->stock_quantity,
                                            'sku'            => $v->sku,
                                        ])
                                        ->values()
                                        ->all();

                                    $hasVariantsOld = old('has_variants', count($dbVariants) > 0 ? '1' : '0') == '1';
                                    $oldVariants    = old('variants', count($dbVariants) ? $dbVariants : [[]]);
                                    if (! count($oldVariants)) { $oldVariants = [[]]; }

                                    $singleVariant  = count($dbVariants) === 1 ? $dbVariants[0] : null;
                                @endphp

                                <input type="hidden" name="has_variants" id="has_variants_hidden" value="{{ $hasVariantsOld ? '1' : '0' }}">

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" id="hasVariants" {{ $hasVariantsOld ? 'checked' : '' }}>

                                    <label class="form-check-label fw-semibold" for="hasVariants">
                                        This product has unit variants (1kg, 500gram, 1 piece, etc.)
                                    </label>
                                </div>

                                <div id="simpleStockSection" class="row g-3 mb-3" style="display:{{ $hasVariantsOld ? 'none' : '' }};">
                                    <div class="col-md-4">
                                        <label class="form-label">Stock Quantity</label>
                                        <input type="number" min="0" name="simple_stock_quantity" class="form-control" placeholder="e.g. 50"
                                               value="{{ old('simple_stock_quantity', $singleVariant['stock_quantity'] ?? $product->stock_quantity ?? '') }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">SKU (optional)</label>
                                        <input type="text" name="simple_sku" class="form-control" placeholder="Optional"
                                               value="{{ old('simple_sku', $singleVariant['sku'] ?? '') }}">
                                    </div>
                                    <div class="col-md-4 d-flex align-items-end">
                                        <small class="text-muted">Price is taken from the Pricing section.</small>
                                    </div>
                                </div>

                                <div id="unitVariantSection" style="display:{{ $hasVariantsOld ? '' : 'none' }};">
                                    <div class="table-responsive">
                                        <table class="table align-middle" id="variantTable">
                                            <thead class="table-light">
                                            <tr>
                                                <th style="width:20%">Unit</th>
                                                <th style="width:15%">Value</th>
                                                <th style="width:18%">Price</th>
                                                <th style="width:15%">Stock</th>
                                                <th style="width:22%">SKU (optional)</th>
                                                <th style="width:10%" class="text-center">Action</th>
                                            </tr>
                                            </thead>
                                            <tbody id="variantWrapper">
                                            @foreach ($oldVariants as $i => $v)
                                                <tr class="variant-row">
                                                    <td>
                                                        <select name="variants[{{ $i }}][unit_type]" class="form-select form-select-sm">
                                                            @foreach (['kg' => 'KG', 'gram' => 'Gram', 'piece' => 'Piece', 'litre' => 'Litre', 'ml' => 'ML', 'dozen' => 'Dozen', 'box' => 'Box'] as $val => $label)
                                                                <option value="{{ $val }}" {{ ($v['unit_type'] ?? 'kg') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01" min="0" name="variants[{{ $i }}][unit_value]" class="form-control form-control-sm" placeholder="e.g. 1" value="{{ $v['unit_value'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01" min="0" name="variants[{{ $i }}][price]" class="form-control form-control-sm" placeholder="Price" value="{{ $v['price'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <input type="number" min="0" name="variants[{{ $i }}][stock_quantity]" class="form-control form-control-sm" placeholder="Stock" value="{{ $v['stock_quantity'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" name="variants[{{ $i }}][sku]" class="form-control form-control-sm" placeholder="Optional" value="{{ $v['sku'] ?? '' }}">
                                                        @if (! empty($v['id']))
                                                            <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $v['id'] }}">
                                                        @endif
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-outline-danger btn-sm remove-variant" style="{{ (count($oldVariants) === 1 && empty($v['id'])) ? 'display:none;' : '' }}" title="Remove">
                                                            <i class="bx bx-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <small class="text-muted">At least one unit variant is recommended for accurate stock and pricing.</small>
                            </div>
                        </div>
                        <!-- /Unit Variants -->

                        <!-- Specifications -->
                        <div class="card border-0 shadow-sm" id="specCard">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <h5 class="card-title d-flex align-items-center gap-2 mb-0">
                                        <i class="bx bx-list-ul text-primary"></i> Specifications
                                    </h5>
                                    <div class="d-flex gap-2">
                                        <button type="button" id="bulkSpecBtn" class="btn btn-outline-primary btn-sm">
                                            <i class="bx bx-paste"></i> Bulk Paste
                                        </button>
                                        <button type="button" id="addSpecBtn" class="btn btn-primary btn-sm">
                                            <i class="bx bx-plus"></i> Add Row
                                        </button>
                                    </div>
                                </div>
                                <p class="text-muted small mb-3">Product-er technical details, jemon Brand, Color, Capacity. Website-e "Specifications" table hishebe dekhabe.</p>
                                <hr/>

                                <div id="bulkSpecBox" class="mb-3" style="display:none;">
                                    <label class="form-label">Bulk Paste <small class="text-muted">(protita line-e <code>Name: Value</code>)</small></label>
                                    <textarea id="bulkSpecText" class="form-control" rows="6" placeholder="Brand: Panasonic&#10;Color: Gray&#10;WM Capacity: 8 KG&#10;WM Type: Front Load"></textarea>
                                    <div class="mt-2">
                                        <button type="button" id="bulkSpecApply" class="btn btn-success btn-sm">Add These Rows</button>
                                        <button type="button" id="bulkSpecCancel" class="btn btn-outline-secondary btn-sm">Cancel</button>
                                    </div>
                                </div>

                                @php
                                    $dbSpecs = $product->productSpecifications
                                        ->map(fn ($s) => ['name' => $s->name, 'value' => $s->value])
                                        ->values()
                                        ->all();
                                    $oldSpecs = old('specifications', count($dbSpecs) ? $dbSpecs : [['name' => '', 'value' => '']]);
                                @endphp

                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead class="table-light">
                                        <tr>
                                            <th style="width:38%">Name</th>
                                            <th>Value</th>
                                            <th style="width:8%" class="text-center">Action</th>
                                        </tr>
                                        </thead>
                                        <tbody id="specWrapper">
                                        @foreach ($oldSpecs as $i => $s)
                                            <tr class="spec-row">
                                                <td><input type="text" name="specifications[{{ $i }}][name]" class="form-control form-control-sm" placeholder="e.g. Brand" value="{{ $s['name'] ?? '' }}"></td>
                                                <td><input type="text" name="specifications[{{ $i }}][value]" class="form-control form-control-sm" placeholder="e.g. Panasonic" value="{{ $s['value'] ?? '' }}"></td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-outline-danger btn-sm remove-spec" title="Remove"><i class="bx bx-trash"></i></button>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <!-- /Specifications -->

                        <!-- EMI plans -->
                        <div class="card border-0 shadow-sm" id="emiPlanCard">
                            <div class="card-body p-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <h5 class="card-title mb-1">EMI plans</h5>
                                        <p class="text-muted small mb-0">Add the bank, installment period, and issuer fee customers should see under View Plans.</p>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-outline-primary btn-sm" id="bulkEmiBtn"><i class="bx bx-paste"></i> Bulk Paste</button>
                                        <button type="button" class="btn btn-primary btn-sm" id="addEmiPlan"><i class="bx bx-plus"></i> Add plan</button>
                                    </div>
                                </div>
                                @error('emi_plans') <div class="text-danger small mt-2">{{ $message }}</div> @enderror

                                <div id="bulkEmiBox" class="mt-3" style="display:none;">
                                    <label class="form-label">Bulk Paste EMI plans</label>
                                    <textarea id="bulkEmiText" class="form-control" rows="8" placeholder="AB Bank Limited&#10;3 EMIs | Convenience Fee (3.09%) ৳ 7,212.86/M&#10;6 EMIs | Convenience Fee (4.71%) ৳ 3,663.10/M&#10;9 EMIs | Convenience Fee (6.95%) ৳ 2,494.31/M"></textarea>
                                    <div class="text-muted small mt-1">
                                        Duibhabe paste korte paro:
                                        <ol class="mb-0 ps-3">
                                            <li>Website-er EMI modal theke copy kora text. Bank-er naam ekta line-e, tar niche <code>3 EMIs | Convenience Fee (3.09%) ...</code> line gulo. Ekai textarea-te onek bank paste korle hobe.</li>
                                            <li>Excel / Sheet theke ba nijer likha: protita line-e <code>Bank, Months, Fee%</code> (comma ba Tab diye alada), jemon <code>AB Bank Limited, 3, 3.09</code></li>
                                        </ol>
                                    </div>
                                    <div class="mt-2">
                                        <button type="button" id="bulkEmiApply" class="btn btn-success btn-sm">Add These Plans</button>
                                        <button type="button" id="bulkEmiCancel" class="btn btn-outline-secondary btn-sm">Cancel</button>
                                    </div>
                                    <div id="bulkEmiMsg" class="small mt-2"></div>
                                </div>

                                @php $emiRows = old('emi_plans', $product->productEmiPlans->toArray()); @endphp

                                <div class="table-responsive mt-3">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead class="table-light">
                                        <tr>
                                            <th>Bank</th>
                                            <th style="width:130px">Months</th>
                                            <th style="width:150px">Fee (%)</th>
                                            <th style="width:90px">Active</th>
                                            <th style="width:70px"></th>
                                        </tr>
                                        </thead>
                                        <tbody id="emiPlanRows">
                                        @foreach($emiRows as $i => $plan)
                                            <tr class="emi-plan-row">
                                                <td><input class="form-control form-control-sm" name="emi_plans[{{ $i }}][bank_name]" value="{{ $plan['bank_name'] ?? '' }}" maxlength="150" placeholder="Bank name" required></td>
                                                <td><input class="form-control form-control-sm" type="number" name="emi_plans[{{ $i }}][tenure_months]" value="{{ $plan['tenure_months'] ?? '' }}" min="1" max="120" placeholder="6" required></td>
                                                <td><input class="form-control form-control-sm" type="number" name="emi_plans[{{ $i }}][fee_percentage]" value="{{ $plan['fee_percentage'] ?? 0 }}" min="0" max="100" step="0.01" placeholder="0" required></td>
                                                <td><input type="hidden" name="emi_plans[{{ $i }}][is_active]" value="0"><input class="form-check-input" type="checkbox" name="emi_plans[{{ $i }}][is_active]" value="1" @checked($plan['is_active'] ?? true)></td>
                                                <td><button type="button" class="btn btn-outline-danger btn-sm remove-emi-plan" aria-label="Remove plan"><i class="bx bx-trash"></i></button></td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <p class="text-muted small mt-2 mb-0" id="emiPlanEmpty" @if(count($emiRows)) hidden @endif>No EMI plans added. Add a plan when this product supports installments.</p>
                            </div>
                        </div>
                        <!-- /EMI plans -->

                        <!-- Showcase -->
                        <div class="card border-0 shadow-sm" id="sponsoredCard">
                            <div class="card-body p-4">
                                <h5 class="card-title d-flex align-items-center gap-2">
                                    <i class="bx bx-gift text-primary"></i> Showcase
                                </h5>
                                <p class="text-muted small mb-3">Product page-er "Showcase" button-e click korle video ba offer image dekhabe. Duto-i optional.</p>
                                <hr/>

                                <div class="mb-3">
                                    <label for="sponsored_video_url" class="form-label">Video Link</label>
                                    <input type="url" name="sponsored_video_url" id="sponsored_video_url"
                                           class="form-control @error('sponsored_video_url') is-invalid @enderror"
                                           placeholder="https://www.youtube.com/watch?v=xxxxxxxxxxx"
                                           value="{{ old('sponsored_video_url', $product->sponsored_video_url) }}">
                                    <small class="text-muted">YouTube / Vimeo link, ba direct video link (mp4/webm/ogg/mov)</small>
                                    @error('sponsored_video_url') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="sponsored_video_file" class="form-label">Upload Video File</label>
                                    <input type="file" name="sponsored_video_file" id="sponsored_video_file"
                                           accept="video/mp4,video/webm,video/ogg,video/quicktime"
                                           class="form-control @error('sponsored_video_file') is-invalid @enderror">
                                    <small class="text-muted">Chai korle file upload korte parben. Link ar file duto-i dile uploaded file priority pabe. Max 20 MB.</small>
                                    @error('sponsored_video_file') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>

                                @if ($product->isUploadedSponsoredVideo())
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Current Uploaded Video</label>
                                        <div>
                                            <video src="{{ $product->sponsoredVideoSrc() }}" controls preload="metadata"
                                                   style="max-width:100%;max-height:260px;border-radius:8px;background:#000;"></video>
                                        </div>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="remove_sponsored_video"
                                                   id="remove_sponsored_video" value="1">
                                            <label class="form-check-label small text-danger" for="remove_sponsored_video">
                                                Remove uploaded video
                                            </label>
                                        </div>
                                    </div>
                                @endif

                                @if ($product->offerImages->count())
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Current Offer Images</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            @foreach ($product->offerImages as $oimg)
                                                <div class="offer-existing border rounded p-2 d-flex flex-wrap align-items-center gap-2">
                                                    <img src="{{ asset('storage/' . $oimg->image_path) }}" style="width:90px;height:90px;object-fit:cover;border-radius:6px;">
                                                    <textarea class="form-control form-control-sm" style="flex:1 1 260px" name="existing_offer_descriptions[{{ $oimg->id }}]" rows="2" maxlength="1000" placeholder="Description for this offer">{{ old('existing_offer_descriptions.' . $oimg->id, $oimg->description) }}</textarea>
                                                    <div class="form-check mt-1 d-flex justify-content-center gap-1">
                                                        <input class="form-check-input offer-remove" type="checkbox" name="remove_offer_images[]" value="{{ $oimg->id }}" id="rm_offer_{{ $oimg->id }}">
                                                        <label class="form-check-label small text-danger" for="rm_offer_{{ $oimg->id }}">Remove</label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <div class="mb-0">
                                    <label class="form-label">Add Offer Images (total max 5)</label>
                                    <div id="offerRows" class="d-flex flex-column gap-2"></div>
                                    <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="addOfferRow">+ Add offer image</button>
                                    <small class="text-muted d-block mt-1">Each row contains one image and its description. Image max 2MB.</small>
                                    @error('offer_images') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    @error('offer_images.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                        <!-- /Showcase -->

                    </div>
                    <!-- /LEFT COLUMN -->

                    <!-- RIGHT COLUMN -->
                    <div class="col-lg-4">
                        <div class="sticky-sidebar">
                            <!-- Organize -->
                            <div class="card border-0 shadow-sm">
                                <div class="card-body p-4">
                                    <h5 class="card-title d-flex align-items-center gap-2">
                                        <i class="bx bx-folder text-primary"></i> Organize
                                    </h5>
                                    <hr/>

                                    <div class="mb-3">
                                        <label for="vendor_id" class="form-label">Vendor</label>
                                        <select name="vendor_id" id="vendor_id" class="form-select">
                                            <option value="">Select Vendor</option>
                                            @foreach($vendors ?? [] as $vendor)
                                                <option value="{{ $vendor->id }}" @selected(old('vendor_id', $product->vendor_id) == $vendor->id)>{{ $vendor->shop_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                                        <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                                            <option value="">Select Category</option>
                                            @foreach($categories ?? [] as $category)
                                                <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('category_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="sub_category_id" class="form-label">Sub Category</label>
                                        <select name="sub_category_id" id="sub_category_id" class="form-select">
                                            <option value="">Select Sub Category</option>
                                            @foreach($subCategories ?? [] as $sub)
                                                <option value="{{ $sub->id }}" @selected(old('sub_category_id', $product->sub_category_id) == $sub->id)>{{ $sub->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="brand_id" class="form-label">Brand</label>
                                        <select name="brand_id" id="brand_id" class="form-select">
                                            <option value="">Select Brand</option>
                                            @foreach($brands ?? [] as $brand)
                                                <option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id) == $brand->id)>{{ $brand->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="product_type" class="form-label">Product Type</label>
                                        <select name="product_type" id="product_type" class="form-select">
                                            <option value="vendor" @selected(old('product_type', $product->product_type) == 'vendor')>Vendor</option>
                                            <option value="supplier" @selected(old('product_type', $product->product_type) == 'supplier')>Supplier</option>
                                            <option value="affiliate" @selected(old('product_type', $product->product_type) == 'affiliate')>Affiliate</option>
                                            <option value="dropshipping" @selected(old('product_type', $product->product_type) == 'dropshipping')>Dropshipping</option>
                                            <option value="wholesale" @selected(old('product_type', $product->product_type) == 'wholesale')>Wholesale</option>
                                            <option value="reseller" @selected(old('product_type', $product->product_type) == 'reseller')>Reseller</option>
                                        </select>
                                    </div>

                                    <div class="mb-0">
                                        <label for="tags" class="form-label">Product Tags</label>
                                        <input type="text" name="tags" class="form-control" id="tags"
                                               placeholder="Comma separated tags" value="{{ old('tags', $product->tags) }}">
                                        <small class="text-muted">e.g. organic, imported, bestseller</small>
                                    </div>
                                </div>
                            </div>
                            <!-- /Organize -->

                            <!-- Pricing -->
                            <div class="card border-0 shadow-sm">
                                <div class="card-body p-4">
                                    <h5 class="card-title d-flex align-items-center gap-2">
                                        <i class="bx bx-dollar-circle text-primary"></i> Pricing
                                    </h5>
                                    <hr/>

                                    <div class="mb-3">
                                        <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text">৳</span>
                                            <input type="number" step="0.01" min="0" name="price" id="price" class="form-control @error('price') is-invalid @enderror" placeholder="00.00" value="{{ old('price', $product->price) }}" required>
                                        </div>
                                        @error('price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="discount_percent" class="form-label">Discount %</label>
                                        <div class="input-group">
                                            <input type="number" step="0.01" min="0" max="100" id="discount_percent" class="form-control" placeholder="e.g. 10">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="discount_price" class="form-label">Discount Price</label>
                                        <div class="input-group">
                                            <span class="input-group-text">৳</span>
                                            <input type="number" step="0.01" min="0" name="discount_price" id="discount_price" class="form-control @error('discount_price') is-invalid @enderror" placeholder="00.00" value="{{ old('discount_price', $product->discount_price) }}">
                                        </div>
                                        @error('discount_price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="mb-0">
                                        <label for="cost_price" class="form-label">Cost Per Price</label>
                                        <div class="input-group">
                                            <span class="input-group-text">৳</span>
                                            <input type="number" step="0.01" min="0" name="cost_price" id="cost_price" class="form-control" placeholder="00.00" value="{{ old('cost_price', $product->cost_price) }}">
                                        </div>
                                        <small class="text-muted">For internal profit calculation, not shown to customers</small>
                                    </div>
                                </div>
                            </div>
                            <!-- /Pricing -->

                            @include('components.product-delivery-fields')

                            <!-- Status -->
                            <div class="card border-0 shadow-sm">
                                <div class="card-body p-4">
                                    <h5 class="card-title d-flex align-items-center gap-2">
                                        <i class="bx bx-toggle-left text-primary"></i> Status & Badges
                                    </h5>
                                    <hr/>
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select name="status" id="status" class="form-select">
                                            @foreach (['draft' => 'Draft', 'pending' => 'Pending', 'published' => 'Published (Live)', 'rejected' => 'Rejected'] as $val => $label)
                                                <option value="{{ $val }}" @selected(old('status', $product->status) === $val)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" role="switch" id="is_new" name="is_new" value="1" {{ old('is_new', $product->is_new) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_new">
                                            <span class="badge bg-success">New</span> New Arrival
                                        </label>
                                    </div>

                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_featured">
                                            <span class="badge bg-warning text-dark">Featured</span> Show on Homepage
                                        </label>
                                    </div>

                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="is_hot" name="is_hot" value="1" {{ old('is_hot', $product->is_hot) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_hot">
                                            <span class="badge bg-danger">Hot</span> Trending / Best Seller
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <!-- /Status -->
                        </div><!-- /sticky-sidebar -->
                    </div>
                    <!-- /RIGHT COLUMN -->

                </div><!--end row-->

                <!-- Fixed bottom action bar -->
                <div class="fixed-action-bar">
                    <a href="{{ route('superadmin.products.index') . '#product-' . $product->id }}" class="btn btn-outline-secondary btn-lg">
                        <i class="bx bx-x"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bx bx-save"></i> Update Product
                    </button>
                </div>

            </form>

        </div>
    </div>
    <!--end page wrapper -->

@endsection

@push('styles')
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/css/select2.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.20/summernote-bs5.min.css" rel="stylesheet">
    <style>
        .card-title i { font-size: 1.1rem; }
        #variantTable td { vertical-align: middle; }

        /* ডান column: স্ক্রল করলে উপরে আটকে থাকবে, লম্বা হলে নিজেই স্ক্রল হবে */
        @media (min-width: 992px) {
            .sticky-sidebar {
                position: sticky;
                top: 90px;                       /* header-এর নিচে জায়গা */
                max-height: calc(100vh - 110px);
                overflow-y: auto;
                padding-right: 4px;
            }
        }
        .fixed-action-bar {
            position: fixed;
            bottom: 0;
            right: 0;
            left: 250px;
            z-index: 1000;
            display: flex;
            justify-content: center;
            gap: 12px;
            padding: 12px 24px;
            background: #fff;
            border-top: 1px solid #e5e5e5;
            box-shadow: 0 -2px 8px rgba(0,0,0,.06);
        }
        .page-content { padding-bottom: 90px; }   /* bar-এর নিচে content ঢাকা না পড়ার জন্য */

        @media (max-width: 1024px) {
            .fixed-action-bar { left: 0; }
        }

        /* Current gallery image remove (red cross) */
        .gallery-thumb { position: relative; display: inline-block; line-height: 0; }
        .gallery-thumb img {
            width: 90px; height: 90px; object-fit: cover; border-radius: 6px;
            display: block; transition: opacity .15s ease, filter .15s ease;
        }
        .gallery-remove-btn {
            position: absolute; top: -8px; right: -8px; z-index: 2;
            width: 24px; height: 24px; margin: 0; border: 2px solid #fff; border-radius: 50%;
            background: #dc3545; color: #fff; font-size: 16px; font-weight: 700; line-height: 20px;
            text-align: center; cursor: pointer; box-shadow: 0 1px 4px rgba(0,0,0,.35);
        }
        .gallery-remove-btn:hover { background: #b02a37; }
        .gallery-remove-input:checked ~ img { opacity: .25; filter: grayscale(1); }
        .gallery-remove-input:checked ~ .gallery-remove-btn { background: #6c757d; }
        .gallery-removed-badge {
            display: none; position: absolute; left: 50%; top: 50%; z-index: 1;
            transform: translate(-50%, -50%); padding: 3px 7px; border-radius: 4px;
            background: rgba(0,0,0,.72); color: #fff; font-size: 10px; line-height: 1; white-space: nowrap;
        }
        .gallery-remove-input:checked ~ .gallery-removed-badge { display: block; }
    </style>
@endpush

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.20/summernote-bs5.min.js"></script>

    <script>
        $(document).ready(function () {

            // ---------- Summernote ----------
            $('#mytextarea').summernote({
                placeholder: 'Write product description...',
                tabsize: 2,
                height: 250,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['fontname', ['fontname']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture', 'video']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            });

            // ---------- Select2 ----------
            $('#vendor_id, #category_id, #sub_category_id, #brand_id, #product_type')
                .select2({ width: '100%' });

            // ---------- Category -> SubCategory ----------
            const subCategoryUrl = "{{ route('superadmin.categories.subcategories', ':id') }}";
            const $category = $('#category_id');
            const $sub      = $('#sub_category_id');

            function loadSubCategories(categoryId, selectedId = null) {
                if (!categoryId) {
                    $sub.html('<option value="">Select Category First</option>').trigger('change.select2');
                    return;
                }

                $sub.html('<option value="">Loading...</option>').trigger('change.select2');

                fetch(subCategoryUrl.replace(':id', categoryId), {
                    headers: { 'Accept': 'application/json' }
                })
                    .then(res => {
                        if (!res.ok) throw new Error('Request failed: ' + res.status);
                        return res.json();
                    })
                    .then(data => {
                        if (!data.length) {
                            $sub.html('<option value="">No sub category found</option>').trigger('change.select2');
                            return;
                        }

                        $sub.html('<option value="">Select Sub Category</option>');
                        data.forEach(sub => {
                            const isSelected = selectedId && String(selectedId) === String(sub.id);
                            $sub.append(new Option(sub.name, sub.id, false, isSelected));
                        });
                        $sub.trigger('change.select2');
                    })
                    .catch(err => {
                        console.error(err);
                        $sub.html('<option value="">Failed to load</option>').trigger('change.select2');
                    });
            }

            // Select2 jQuery event fire kore, tai $.on() lagbe
            $category.on('change', function () {
                loadSubCategories($(this).val());
            });

            // Edit page-e sub category server theke already render kora ache (selected shoho),
            // tai page load-e abar fetch korar dorkar nei.

            // ---------- Unit variants toggle ----------
            document.getElementById('hasVariants').addEventListener('change', function () {
                const unitSection   = document.getElementById('unitVariantSection');
                const addBtn        = document.getElementById('addVariantBtn');
                const simpleSection = document.getElementById('simpleStockSection');
                const hiddenInput   = document.getElementById('has_variants_hidden');

                hiddenInput.value = this.checked ? '1' : '0';

                if (this.checked) {
                    unitSection.style.display = '';
                    addBtn.style.display = '';
                    simpleSection.style.display = 'none';
                } else {
                    unitSection.style.display = 'none';
                    addBtn.style.display = 'none';
                    simpleSection.style.display = '';
                }
            });

            // ---------- Dynamic variant rows ----------
            let variantIndex = {{ count($oldVariants) }};
            const variantWrapper = document.getElementById('variantWrapper');

            // Prothom row-er ekta clean template rakhi (hidden id bad diye),
            // jate shob row delete korleo "Add Variant" kaj kore
            const variantTemplate = variantWrapper.querySelector('.variant-row').cloneNode(true);
            variantTemplate.querySelectorAll('input[type=hidden]').forEach(i => i.remove());

            document.getElementById('addVariantBtn').addEventListener('click', function () {
                const newRow = variantTemplate.cloneNode(true);

                newRow.querySelectorAll('input').forEach(input => {
                    input.value = '';
                    input.name = input.name.replace(/\[\d+\]/, `[${variantIndex}]`);
                });
                newRow.querySelectorAll('select').forEach(select => {
                    select.name = select.name.replace(/\[\d+\]/, `[${variantIndex}]`);
                    select.selectedIndex = 0;
                });

                const removeBtn = newRow.querySelector('.remove-variant');
                removeBtn.style.display = 'inline-block';

                variantWrapper.appendChild(newRow);
                variantIndex++;
            });

            // Remove button (event delegation: purano + notun shob row-te kaj korbe)
            variantWrapper.addEventListener('click', function (e) {
                const btn = e.target.closest('.remove-variant');
                if (!btn) return;
                btn.closest('.variant-row').remove();
            });

            // ---------- Auto slug ----------
            const nameInput = document.getElementById('name');
            const slugInput = document.getElementById('slug');

            // Existing product-er slug already ache hole auto-change korbe na (live URL na bhangar jonno)
            if (slugInput.value.trim() !== '') {
                slugInput.dataset.userEdited = 'true';
            }

            nameInput.addEventListener('input', function (e) {
                if (!slugInput.dataset.userEdited) {
                    slugInput.value = e.target.value
                        .toLowerCase()
                        .trim()
                        .replace(/[^a-z0-9]+/g, '-')
                        .replace(/(^-|-$)+/g, '');
                }
            });
            slugInput.addEventListener('input', function () {
                this.dataset.userEdited = 'true';
            });

            // ---------- Thumbnail preview ----------
            document.getElementById('thumbnail').addEventListener('change', function (e) {
                const preview = document.getElementById('thumbnailPreview');
                preview.innerHTML = '';
                const file = e.target.files[0];
                if (file) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.style.maxHeight = '120px';
                    img.style.borderRadius = '6px';
                    preview.appendChild(img);
                }
            });

            // ---------- Discount price <-> percent ----------
            const priceInput    = document.getElementById('price');
            const percentInput  = document.getElementById('discount_percent');
            const discountInput = document.getElementById('discount_price');

            function calculateDiscountPrice() {
                const price   = parseFloat(priceInput.value) || 0;
                const percent = parseFloat(percentInput.value) || 0;

                if (price > 0 && percent > 0) {
                    discountInput.value = (price - (price * percent / 100)).toFixed(2);
                }
            }

            function calculatePercentFromPrice() {
                const price    = parseFloat(priceInput.value) || 0;
                const discount = parseFloat(discountInput.value) || 0;

                if (price > 0 && discount > 0 && discount < price) {
                    percentInput.value = (((price - discount) / price) * 100).toFixed(2);
                }
            }

            priceInput.addEventListener('input', calculateDiscountPrice);
            percentInput.addEventListener('input', calculateDiscountPrice);
            discountInput.addEventListener('input', calculatePercentFromPrice);

            // ---------- Product type (business type) ----------
            const productType   = document.getElementById('product_type');
            const variantCard   = document.getElementById('variantCard');
            const attributeCard = document.getElementById('attributeCard');
            function toggleSectionsByType() {
                // product_type এখন business type, তাই দুই card সবসময় দেখাবে
                variantCard.style.display = '';
                attributeCard.style.display = '';
                document.getElementById('hasVariants').dispatchEvent(new Event('change'));
            }
            $(productType).on('change', toggleSectionsByType);
            toggleSectionsByType();

            // page khulle discount % purano dam theke hishab kore boshao
            if (priceInput.value && discountInput.value) {
                calculatePercentFromPrice();
            }

            // Gallery images imageuploadify plugin-er madhye diye submit hoy,
            // tai button-e alada native submit lagbe na (sob file taholeo asbe).
        });
    </script>

    <script>
        (function () {
            var wrapper = document.getElementById('specWrapper');
            var index   = {{ count($oldSpecs) }};

            function addRow(name, value) {
                var tr = document.createElement('tr');
                tr.className = 'spec-row';
                tr.innerHTML =
                    '<td><input type="text" name="specifications[' + index + '][name]" class="form-control form-control-sm" placeholder="e.g. Brand"></td>' +
                    '<td><input type="text" name="specifications[' + index + '][value]" class="form-control form-control-sm" placeholder="e.g. Panasonic"></td>' +
                    '<td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm remove-spec" title="Remove"><i class="bx bx-trash"></i></button></td>';
                tr.querySelector('input[name$="[name]"]').value  = name || '';
                tr.querySelector('input[name$="[value]"]').value = value || '';
                wrapper.appendChild(tr);
                index++;
            }

            // khali first row thakle seta bad diye bulk rows boshabo
            function removeEmptyRows() {
                wrapper.querySelectorAll('.spec-row').forEach(function (tr) {
                    var n = tr.querySelector('input[name$="[name]"]').value.trim();
                    var v = tr.querySelector('input[name$="[value]"]').value.trim();
                    if (!n && !v) tr.remove();
                });
            }

            document.getElementById('addSpecBtn').addEventListener('click', function () { addRow('', ''); });

            // remove (event delegation, new row-te-o kaj korbe)
            wrapper.addEventListener('click', function (e) {
                var btn = e.target.closest('.remove-spec');
                if (!btn) return;
                btn.closest('.spec-row').remove();
            });

            // Bulk paste
            var box = document.getElementById('bulkSpecBox');
            document.getElementById('bulkSpecBtn').addEventListener('click', function () {
                box.style.display = box.style.display === 'none' ? '' : 'none';
            });
            document.getElementById('bulkSpecCancel').addEventListener('click', function () {
                box.style.display = 'none';
            });
            document.getElementById('bulkSpecApply').addEventListener('click', function () {
                var text = document.getElementById('bulkSpecText').value;
                var lines = text.split(/\r?\n/);
                var added = 0;
                removeEmptyRows();
                lines.forEach(function (line) {
                    line = line.trim();
                    if (!line) return;
                    var pos = line.indexOf(':');
                    if (pos === -1) { addRow(line, ''); }
                    else { addRow(line.substring(0, pos).trim(), line.substring(pos + 1).trim()); }
                    added++;
                });
                if (added) {
                    document.getElementById('bulkSpecText').value = '';
                    box.style.display = 'none';
                }
            });
        })();
    </script>

    <script>
        // ---------- EMI plans (add row + bulk paste) ----------
        (function () {
            var body     = document.getElementById('emiPlanRows');
            var addBtn   = document.getElementById('addEmiPlan');
            var empty    = document.getElementById('emiPlanEmpty');
            var bulkBtn  = document.getElementById('bulkEmiBtn');
            var box      = document.getElementById('bulkEmiBox');
            var textArea = document.getElementById('bulkEmiText');
            var applyBtn = document.getElementById('bulkEmiApply');
            var cancelBtn= document.getElementById('bulkEmiCancel');
            var msg      = document.getElementById('bulkEmiMsg');
            var MAX_PLANS = 40;

            if (!body || !addBtn) return;

            var seq = 0;
            function nextIndex() { return Date.now() + (seq++); }

            function rows() { return body.querySelectorAll('.emi-plan-row'); }

            function refresh() { empty.hidden = rows().length > 0; }

            function addRow(bank, months, fee) {
                var i  = nextIndex();
                var tr = document.createElement('tr');
                tr.className = 'emi-plan-row';
                tr.innerHTML =
                    '<td><input class="form-control form-control-sm" name="emi_plans[' + i + '][bank_name]" maxlength="150" placeholder="Bank name" required></td>' +
                    '<td><input class="form-control form-control-sm" type="number" name="emi_plans[' + i + '][tenure_months]" min="1" max="120" placeholder="6" required></td>' +
                    '<td><input class="form-control form-control-sm" type="number" name="emi_plans[' + i + '][fee_percentage]" min="0" max="100" step="0.01" value="0" required></td>' +
                    '<td><input type="hidden" name="emi_plans[' + i + '][is_active]" value="0"><input class="form-check-input" type="checkbox" name="emi_plans[' + i + '][is_active]" value="1" checked></td>' +
                    '<td><button type="button" class="btn btn-outline-danger btn-sm remove-emi-plan" aria-label="Remove plan"><i class="bx bx-trash"></i></button></td>';

                // value gulo DOM diye boshai, jate bank name-e quote thakleo kono somossya na hoy
                tr.querySelector('input[name$="[bank_name]"]').value     = bank   || '';
                tr.querySelector('input[name$="[tenure_months]"]').value = months || '';
                if (fee !== undefined && fee !== null && fee !== '') {
                    tr.querySelector('input[name$="[fee_percentage]"]').value = fee;
                }

                body.appendChild(tr);
                refresh();
                return tr;
            }

            addBtn.addEventListener('click', function () {
                if (rows().length >= MAX_PLANS) { alert('Maximum ' + MAX_PLANS + ' ta EMI plan rakha jabe.'); return; }
                var tr = addRow('', '', '');
                tr.querySelector('input').focus();
            });

            body.addEventListener('click', function (e) {
                var button = e.target.closest('.remove-emi-plan');
                if (button) { button.closest('tr').remove(); refresh(); }
            });

            // ---- parser ----
            function num(s) { return String(s).replace(/[%,\s]/g, ''); }
            function isNum(s) { return /^\d+(\.\d+)?$/.test(num(s)); }

            function parse(text) {
                var plans = [];
                var bank  = '';
                var noBank = 0;

                text.split(/\r?\n/).forEach(function (raw) {
                    var line = raw.replace(/\u00a0/g, ' ').trim();
                    if (!line) return;

                    // Format 1: "3 EMIs | Convenience Fee (3.09%) ৳ 7,212.86/M"
                    var m = line.match(/(\d+)\s*EMIs?\b[^%]*?([\d.]+)\s*%/i);
                    if (m) {
                        if (bank) { plans.push({ bank: bank, months: m[1], fee: m[2] }); }
                        else { noBank++; }
                        return;
                    }

                    // Format 2: "Bank, Months, Fee" (comma / semicolon / tab)
                    var parts = line.split(/\s*[\t,;]\s*/).filter(function (p) { return p !== ''; });
                    if (parts.length >= 3 && isNum(parts[parts.length - 1]) && isNum(parts[parts.length - 2])) {
                        plans.push({
                            bank:   parts.slice(0, parts.length - 2).join(', '),
                            months: num(parts[parts.length - 2]),
                            fee:    num(parts[parts.length - 1])
                        });
                        return;
                    }

                    // modal-er onno line gulo skip (Price, Convenience Fee, Total Amount ...)
                    if (/^(price|convenience fee|total amount|emi options|৳|[\d])/i.test(line)) return;

                    // baki line = bank-er naam
                    bank = line;
                });

                return { plans: plans, noBank: noBank };
            }

            function showMsg(text, ok) {
                msg.className = 'small mt-2 ' + (ok ? 'text-success' : 'text-danger');
                msg.textContent = text;
            }

            bulkBtn.addEventListener('click', function () {
                box.style.display = box.style.display === 'none' ? '' : 'none';
                msg.textContent = '';
            });
            cancelBtn.addEventListener('click', function () {
                box.style.display = 'none';
                msg.textContent = '';
            });

            applyBtn.addEventListener('click', function () {
                var result = parse(textArea.value);

                if (!result.plans.length) {
                    showMsg(result.noBank
                        ? 'Bank-er naam pawa jayni. Prothome bank-er naam ekta line-e likho, tar niche EMI line gulo.'
                        : 'Kono EMI plan pawa jayni. Format ta abar check koro.', false);
                    return;
                }

                // already table-e thaka bank+months gulo
                var existing = {};
                rows().forEach(function (tr) {
                    var b = tr.querySelector('input[name$="[bank_name]"]').value.trim().toLowerCase();
                    var t = tr.querySelector('input[name$="[tenure_months]"]').value.trim();
                    if (b && t) existing[b + '|' + t] = true;
                });

                var added = 0, dup = 0, limit = 0;
                result.plans.forEach(function (p) {
                    var key = p.bank.toLowerCase() + '|' + p.months;
                    if (existing[key]) { dup++; return; }
                    if (rows().length >= MAX_PLANS) { limit++; return; }
                    addRow(p.bank, p.months, p.fee);
                    existing[key] = true;
                    added++;
                });

                var text = added + ' ta plan add hoyeche.';
                if (dup)   text += ' ' + dup + ' ta already chilo, skip kora hoyeche.';
                if (limit) text += ' ' + limit + ' ta add hoyni (max ' + MAX_PLANS + ').';
                if (result.noBank) text += ' ' + result.noBank + ' ta line-e bank-er naam chilo na.';
                showMsg(text, added > 0);

                if (added) { textArea.value = ''; }
            });

            refresh();
        })();
    </script>

    <script>
    (()=>{const rows=document.getElementById('offerRows'),add=document.getElementById('addOfferRow');if(!rows||!add)return;let next=0;const count=()=>document.querySelectorAll('.offer-existing').length-document.querySelectorAll('.offer-remove:checked').length+rows.children.length;const update=()=>add.disabled=count()>=5;const addRow=()=>{if(count()>=5){alert('Maximum 5 offer images allowed.');return;}const i=next++,row=document.createElement('div');row.className='border rounded p-2 d-flex flex-wrap align-items-center gap-2 offer-upload-row';row.innerHTML='<input type="file" name="offer_images['+i+']" accept="image/*" class="form-control" style="flex:1 1 220px"><textarea name="offer_descriptions['+i+']" class="form-control" rows="2" maxlength="1000" placeholder="Description for this image" style="flex:2 1 260px"></textarea><button type="button" class="btn btn-outline-danger btn-sm remove-offer-row">Remove</button>';row.querySelector('.remove-offer-row').addEventListener('click',()=>{row.remove();update();});rows.appendChild(row);update();};add.addEventListener('click',addRow);document.querySelectorAll('.offer-remove').forEach(x=>x.addEventListener('change',update));update();})();
    </script>
@endpush