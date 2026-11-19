@php
    $itemAttributes = is_array($item->selected_attributes) ? $item->selected_attributes : [];
@endphp

@if($item->productVariant)
    <div class="{{ $class ?? 'small text-muted mt-1' }}"><strong>Variant:</strong> {{ $item->productVariant->display_name }}</div>
@endif

@foreach($itemAttributes as $attributeName => $attributeValue)
    @php
        $attributeLabel = trim(\Illuminate\Support\Str::headline((string) $attributeName));
        $displayValue = is_array($attributeValue) ? implode(', ', array_filter($attributeValue)) : trim((string) $attributeValue);
    @endphp
    @if($attributeLabel !== '' && $displayValue !== '')
        <div class="{{ $class ?? 'small text-muted mt-1' }}"><strong>{{ $attributeLabel }}:</strong> {{ $displayValue }}</div>
    @endif
@endforeach
