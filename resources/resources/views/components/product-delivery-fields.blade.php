@php
    $zones            = $zones ?? collect();
    $deliveryTemplates = $deliveryTemplates ?? collect();
    $delivery         = $delivery ?? [];
@endphp

<div class="card border-0 shadow-sm" id="productDeliveryFields">
    <div class="card-body p-4">
        <h5 class="card-title d-flex align-items-center gap-2">
            <i class="bx bx-truck text-primary"></i> Delivery Charge
        </h5>
        <p class="text-muted small mb-3">
            Khulna inside/outside er jonno alada charge deya jay. Chai hole nicher “Add from Delivery Rate”
            theke age-thaka rate select koreo values ene neben.
        </p>
        <hr/>

        <div class="mb-3">
            <label for="deliveryRateTemplate" class="form-label">Add from existing Delivery Rate <span class="text-muted fw-normal">(optional)</span></label>
            <select id="deliveryRateTemplate" name="delivery_rate_template_id" class="form-select">
                <option value="">-- Enter manually --</option>
                @foreach($deliveryTemplates as $template)
                    @php
                        $templateValues = app(\App\Services\ProductDeliveryRateService::class)->templateValues($template);
                        $templateLabel = $template->shippingZone?->name . ($template->alternateShippingZone?->name ? ' / ' . $template->alternateShippingZone->name : '');
                    @endphp
                    <option value="{{ $template->id }}"
                            data-inside-zone="{{ $templateValues['inside_zone_id'] ?? '' }}"
                            data-outside-zone="{{ $templateValues['outside_zone_id'] ?? '' }}"
                            data-inside-rate="{{ $templateValues['inside_rate'] ?? '' }}"
                            data-outside-rate="{{ $templateValues['outside_rate'] ?? '' }}"
                            {{ (string) old('delivery_rate_template_id', $delivery['template_id'] ?? '') === (string) $template->id ? 'selected' : '' }}>
                        {{ $template->name }} — {{ $templateLabel }} (৳{{ $template->rate }}{{ $template->alternate_rate !== null ? ' / ৳' . $template->alternate_rate : '' }})
                    </option>
                @endforeach
            </select>
            @error('delivery_rate_template_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            <small class="text-muted">Select korle nicher zone/rate gulo automatically fill hoye jabe; chai hole badleo jay.</small>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="deliveryInsideZone" class="form-label">Inside Khulna zone</label>
                <select id="deliveryInsideZone" name="delivery_inside_zone_id" class="form-select @error('delivery_inside_zone_id') is-invalid @enderror">
                    <option value="">-- Select zone --</option>
                    @foreach($zones as $zone)
                        <option value="{{ $zone->id }}" {{ (string) old('delivery_inside_zone_id', $delivery['inside_zone_id'] ?? '') === (string) $zone->id ? 'selected' : '' }}>
                            {{ $zone->name }}
                        </option>
                    @endforeach
                </select>
                @error('delivery_inside_zone_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label for="deliveryInsideRate" class="form-label">Inside Khulna charge (BDT)</label>
                <div class="input-group">
                    <span class="input-group-text">৳</span>
                    <input type="number" step="0.01" min="0" id="deliveryInsideRate" name="delivery_inside_rate"
                           class="form-control @error('delivery_inside_rate') is-invalid @enderror"
                           value="{{ old('delivery_inside_rate', $delivery['inside_rate'] ?? '') }}" placeholder="e.g. 500">
                </div>
                @error('delivery_inside_rate') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label for="deliveryOutsideZone" class="form-label">Outside Khulna zone <span class="text-muted fw-normal">(optional)</span></label>
                <select id="deliveryOutsideZone" name="delivery_outside_zone_id" class="form-select @error('delivery_outside_zone_id') is-invalid @enderror">
                    <option value="">-- No outside zone --</option>
                    @foreach($zones as $zone)
                        <option value="{{ $zone->id }}" {{ (string) old('delivery_outside_zone_id', $delivery['outside_zone_id'] ?? '') === (string) $zone->id ? 'selected' : '' }}>
                            {{ $zone->name }}
                        </option>
                    @endforeach
                </select>
                @error('delivery_outside_zone_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label for="deliveryOutsideRate" class="form-label">Outside Khulna charge (BDT)</label>
                <div class="input-group">
                    <span class="input-group-text">৳</span>
                    <input type="number" step="0.01" min="0" id="deliveryOutsideRate" name="delivery_outside_rate"
                           class="form-control @error('delivery_outside_rate') is-invalid @enderror"
                           value="{{ old('delivery_outside_rate', $delivery['outside_rate'] ?? '') }}" placeholder="e.g. 800">
                </div>
                @error('delivery_outside_rate') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <small class="text-muted">
            Charge gulo checkout-e ei product-er jonno automatically add hoy. Rate khali rakha hole kono product-specific charge thakbe na.
        </small>
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('productDeliveryFields');
    if (!root) return;

    var template = root.querySelector('#deliveryRateTemplate');
    var insideZone = root.querySelector('#deliveryInsideZone');
    var outsideZone = root.querySelector('#deliveryOutsideZone');
    var insideRate = root.querySelector('#deliveryInsideRate');
    var outsideRate = root.querySelector('#deliveryOutsideRate');

    function fill(el, value) {
        if (el && value !== '' && value !== null && value !== undefined) {
            el.value = value;
        }
    }

    template && template.addEventListener('change', function () {
        var option = template.options[template.selectedIndex];
        if (!option || !option.value) return;

        fill(insideZone, option.dataset.insideZone);
        fill(outsideZone, option.dataset.outsideZone);
        fill(insideRate, option.dataset.insideRate);
        fill(outsideRate, option.dataset.outsideRate);
    });

    [insideZone, outsideZone].forEach(function (select) {
        select && select.addEventListener('change', function () {
            if (insideZone.value && insideZone.value === outsideZone.value) {
                outsideZone.value = '';
            }
        });
    });
})();
</script>
