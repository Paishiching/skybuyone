@php
    $cfg   = config("order.{$type}.{$value}", []);
    $color = $cfg['color'] ?? 'secondary';
    $label = $cfg['label'] ?? \Illuminate\Support\Str::headline((string) $value ?: 'N/A');

    // Unknown color hole secondary use hobe, jate badge kokhono invisible na hoy
    $allowed = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark'];
    if (!in_array($color, $allowed, true)) {
        $color = 'secondary';
    }
@endphp

@once
    <style>
        .order-badge {
            display: inline-flex !important;
            align-items: center;
            white-space: nowrap;
            font-weight: 600;
            font-size: 11px;
            visibility: visible !important;
            opacity: 1 !important;
        }
        .order-badge-primary   { color: #0d6efd !important; background: rgba(13,110,253,.12) !important; }
        .order-badge-secondary { color: #6c757d !important; background: rgba(108,117,125,.14) !important; }
        .order-badge-success   { color: #198754 !important; background: rgba(25,135,84,.12) !important; }
        .order-badge-danger    { color: #dc3545 !important; background: rgba(220,53,69,.12) !important; }
        .order-badge-warning   { color: #b58100 !important; background: rgba(255,193,7,.18) !important; }
        .order-badge-info      { color: #0a7f98 !important; background: rgba(13,202,240,.15) !important; }
        .order-badge-dark      { color: #212529 !important; background: rgba(33,37,41,.12) !important; }
    </style>
@endonce

<span class="badge rounded-pill p-2 text-uppercase px-3 order-badge order-badge-{{ $color }}">
    <i class="bx bxs-circle me-1"></i>{{ $label }}
</span>