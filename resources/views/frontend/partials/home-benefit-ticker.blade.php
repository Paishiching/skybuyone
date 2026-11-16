{{-- Continuous scrolling message shown after all home product and brand sections. --}}
@php
    $benefits = [
        'Official Warranty',
        '4 Hours Delivery',
        '36 Months EMI Facility',
        'Faster Delivery',
        'Flexible Payment',
    ];
@endphp

<section class="eb-block eb-benefit-block" aria-label="Buydor shopping benefits">
    <div class="container">
        <div class="eb-benefit-ticker">
            <div class="eb-benefit-track">
                @foreach([1, 2] as $copy)
                    <div class="eb-benefit-group" @if($copy === 2) aria-hidden="true" @endif>
                        @foreach($benefits as $benefit)
                            <span class="eb-benefit-item">{{ $benefit }}</span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
