@php
    $rowIndex = $index ?? 0;
    $mode = $mode ?? 'select';
    $selectedId = $selected ?? null;
    $customName = $customName ?? '';
    $rowQty = $quantity ?? '';
    $rowPrice = $expectedPrice ?? '';
@endphp
<div class="rfq-product-row mode-{{ $mode }}" data-index="{{ $rowIndex }}">
    <div class="rfq-product-row-top">
        <span class="rfq-product-number">Product {{ is_numeric($rowIndex) ? (int) $rowIndex + 1 : '' }}</span>
        <button type="button" class="rfq-remove-product" style="{{ ($isFirst ?? false) ? 'display:none' : '' }}">Remove</button>
    </div>

    <input type="hidden" name="products[{{ $rowIndex }}][mode]" value="{{ $mode }}" data-mode-input>

    <div class="rfq-mode-switch" role="group" aria-label="Choose product input method">
        <button type="button" class="rfq-mode-btn {{ $mode === 'select' ? 'active' : '' }}" data-mode="select">Select from list</button>
        <button type="button" class="rfq-mode-btn {{ $mode === 'custom' ? 'active' : '' }}" data-mode="custom">Type product name</button>
    </div>

    <div class="rfq-mode-panel rfq-mode-select-panel">
        <label>
            Product <span>*</span>
            <select name="products[{{ $rowIndex }}][product_id]">
                <option value="">— Select a product —</option>
                @foreach($products as $productId => $productLabel)
                    <option value="{{ $productId }}" @selected((string) $selectedId === (string) $productId)>{{ $productLabel }}</option>
                @endforeach
            </select>
        </label>
        @error('products.'.$rowIndex.'.product_id')<small class="rfq-error">{{ $message }}</small>@enderror
    </div>

    <div class="rfq-mode-panel rfq-mode-custom-panel">
        <label>
            Product name <span>*</span>
            <input name="products[{{ $rowIndex }}][custom_name]" list="rfqProductSuggestions" maxlength="180" value="{{ $customName }}" placeholder="Type the product name (or pick a suggestion)">
        </label>
        @error('products.'.$rowIndex.'.custom_name')<small class="rfq-error">{{ $message }}</small>@enderror
    </div>

    <div class="rfq-row-grid">
        <label>
            Quantity <span>*</span>
            <input name="products[{{ $rowIndex }}][quantity]" type="number" min="1" max="100000000" required value="{{ $rowQty }}" placeholder="e.g. 12">
        </label>
        @error('products.'.$rowIndex.'.quantity')<small class="rfq-error">{{ $message }}</small>@enderror

        <label>
            Expected price <small>(BDT, optional)</small>
            <input name="products[{{ $rowIndex }}][expected_price]" type="number" min="0" step="0.01" max="9999999999" value="{{ $rowPrice }}" placeholder="e.g. 1250.00">
        </label>
        @error('products.'.$rowIndex.'.expected_price')<small class="rfq-error">{{ $message }}</small>@enderror
    </div>
</div>
