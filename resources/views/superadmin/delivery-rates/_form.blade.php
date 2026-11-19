<div class="row">
    <div class="col-12">
        <div class="card mb-3">
            <div class="card-body p-4">
                <h6 class="mb-3">Rate Information</h6>

                <h6 class="mb-2">Select product first</h6>
                <p class="text-muted small">First, choose the product or category this delivery charge will apply to.</p>
                <div class="mb-3">
                    <label class="form-label">Product Category</label>
                    <select name="category_id" class="form-select">
                        <option value="">All categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) old('category_id', $rate->category_id ?? '') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Subcategory</label>
                    <select name="sub_category_id" class="form-select">
                        <option value="">All subcategories</option>
                        @foreach($subCategories as $subCategory)
                            <option value="{{ $subCategory->id }}" {{ (string) old('sub_category_id', $rate->sub_category_id ?? '') === (string) $subCategory->id ? 'selected' : '' }}>{{ $subCategory->parent?->name }}{{ $subCategory->parent ? ' › ' : '' }}{{ $subCategory->name }}</option>
                        @endforeach
                    </select>
                    @error('sub_category_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Product name / specification</label>
                    @php($selectedProductMatch = old('product_keyword', $rate->product_keyword ?? ''))
                    <select name="product_keyword" id="productMatchSelect" class="form-select" data-options-url="{{ route('superadmin.delivery-rates.match-options') }}">
                        <option value="">No specific product — use selected category</option>
                        @foreach($productMatchOptions as $matchOption)
                            <option value="{{ $matchOption }}" {{ $selectedProductMatch === $matchOption ? 'selected' : '' }}>{{ $matchOption }}</option>
                        @endforeach
                        @if($selectedProductMatch && !in_array($selectedProductMatch, $productMatchOptions, true))
                            <option value="{{ $selectedProductMatch }}" selected>{{ $selectedProductMatch }} (saved match)</option>
                        @endif
                    </select>
                    @error('product_keyword')<div class="text-danger small">{{ $message }}</div>@enderror
                    <small class="text-muted">Choose a category or subcategory to load matching product names and specifications.</small>
                </div>

                <hr class="my-4">
                <h6 class="mb-2">Delivery rate information</h6>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">First delivery zone <span class="text-danger">*</span></label>
                        <select name="shipping_zone_id" class="form-select @error('shipping_zone_id') is-invalid @enderror" required>
                            <option value="">-- Select Zone --</option>
                            @foreach ($zones as $z)
                                <option value="{{ $z->id }}" {{ (string) old('shipping_zone_id', $rate->shipping_zone_id ?? '') === (string) $z->id ? 'selected' : '' }}>
                                    {{ $z->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('shipping_zone_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Delivery charge for first zone (BDT) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="rate"
                               class="form-control @error('rate') is-invalid @enderror"
                               value="{{ old('rate', $rate->rate) }}" placeholder="500" required>
                        @error('rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Second delivery zone <span class="text-muted">(optional)</span></label>
                        <select name="alternate_shipping_zone_id" class="form-select @error('alternate_shipping_zone_id') is-invalid @enderror">
                            <option value="">-- No second zone --</option>
                            @foreach ($zones as $z)
                                <option value="{{ $z->id }}" {{ (string) old('alternate_shipping_zone_id', $rate->alternate_shipping_zone_id ?? '') === (string) $z->id ? 'selected' : '' }}>
                                    {{ $z->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('alternate_shipping_zone_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Delivery charge for second zone (BDT)</label>
                        <input type="number" step="0.01" min="0" name="alternate_rate"
                               class="form-control @error('alternate_rate') is-invalid @enderror"
                               value="{{ old('alternate_rate', $rate->alternate_rate) }}" placeholder="800">
                        @error('alternate_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="text-muted">Enter a charge whenever you select a second zone.</small>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Rate Name <span class="text-danger">*</span></label>
                    <input type="text" name="name"
                           class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $rate->name) }}" placeholder="Standard, Express..." maxlength="100" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="text-muted">For example: Standard, Express, or Same Day.</small>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3 mt-4">
                    <a href="{{ route('superadmin.delivery-rates.index') }}" class="btn btn-light">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-save"></i> {{ $rate->exists ? 'Update Rate' : 'Add Rate' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var matchSelect = document.getElementById('productMatchSelect');
    var categorySelect = document.querySelector('[name="category_id"]');
    var subCategorySelect = document.querySelector('[name="sub_category_id"]');
    var firstZoneSelect = document.querySelector('[name="shipping_zone_id"]');
    var secondZoneSelect = document.querySelector('[name="alternate_shipping_zone_id"]');

    function preventDuplicateZone() {
        if (!firstZoneSelect || !secondZoneSelect) return;
        Array.prototype.forEach.call(secondZoneSelect.options, function (option) {
            option.disabled = option.value !== '' && option.value === firstZoneSelect.value;
        });
        if (secondZoneSelect.value && secondZoneSelect.value === firstZoneSelect.value) {
            secondZoneSelect.value = '';
        }
    }
    if (firstZoneSelect && secondZoneSelect) {
        firstZoneSelect.addEventListener('change', preventDuplicateZone);
        preventDuplicateZone();
    }

    if (!matchSelect || !categorySelect || !subCategorySelect) return;

    function refreshProductMatches() {
        var params = new URLSearchParams();
        if (categorySelect.value) params.set('category_id', categorySelect.value);
        if (subCategorySelect.value) params.set('sub_category_id', subCategorySelect.value);
        matchSelect.disabled = true;
        fetch(matchSelect.dataset.optionsUrl + '?' + params.toString(), {headers: {'Accept': 'application/json'}})
            .then(function (response) { if (!response.ok) throw new Error('Could not load match options'); return response.json(); })
            .then(function (data) {
                matchSelect.innerHTML = '';
                var emptyOption = document.createElement('option');
                emptyOption.value = '';
                emptyOption.textContent = 'No keyword — match selected category';
                matchSelect.appendChild(emptyOption);
                (data.options || []).forEach(function (value) {
                    var option = document.createElement('option');
                    option.value = value;
                    option.textContent = value;
                    matchSelect.appendChild(option);
                });
                matchSelect.value = '';
            })
            .catch(function () {
                matchSelect.innerHTML = '<option value="">No keyword — match selected category</option>';
            })
            .finally(function () { matchSelect.disabled = false; });
    }

    categorySelect.addEventListener('change', refreshProductMatches);
    subCategorySelect.addEventListener('change', refreshProductMatches);
});
</script>
