<section class="pd-emi-bank-panel {{ $isActiveBank ? 'is-active' : '' }}" data-bank-panel="{{ $bankPanelIndex }}" role="tabpanel">
    <h3>{{ $bankName }}</h3>
    @foreach($plans as $plan)
        @php
            $price = (float) $unitPrice;
            $convenienceFee = $price * ((float) $plan->fee_percentage / 100);
            $totalPayable = $price + $convenienceFee;
            $monthly = $totalPayable / max(1, (int) $plan->tenure_months);
        @endphp
        <div class="pd-emi-plan-option {{ $loop->first ? 'is-expanded' : '' }}">
            <button type="button" class="pd-emi-plan-toggle" aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                <span>{{ $plan->tenure_months }} EMIs <small>Convenience Fee ({{ number_format((float) $plan->fee_percentage, 2) }}%)</small></span>
                <b>৳ {{ number_format($monthly, 2) }}/M <i aria-hidden="true">⌄</i></b>
            </button>
            <div class="pd-emi-plan-details" {{ !$loop->first ? 'hidden' : '' }}>
                <span>Price <b>৳ {{ number_format($price, 2) }}</b></span>
                <span>Convenience Fee <b>৳ {{ number_format($convenienceFee, 2) }}</b></span>
                <span class="is-total">Total Amount Payable <b>৳ {{ number_format($totalPayable, 2) }}</b></span>
            </div>
        </div>
    @endforeach
</section>
