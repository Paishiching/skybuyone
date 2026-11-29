@extends('customer.account.layout')

@section('account')
<div class="dsh-card">
    <div class="dsh-card-head"><h3>Edit saved address</h3><a href="{{ route('account.addresses') }}">Back to addresses</a></div>
    <div class="dsh-body">
        @if($errors->any())<div class="alert alert-danger"><strong>Please check the address:</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('account.addresses.update', $address) }}" id="addressEditForm">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="recipientName">Recipient name</label><input class="form-control" id="recipientName" name="recipient_name" value="{{ old('recipient_name', $address->recipient_name) }}" maxlength="120" required></div>
                <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', $address->phone) }}" maxlength="20" inputmode="tel" required></div>

                {{-- Division dropdown (checkout-er moton) --}}
                <div class="col-md-6">
                    <label class="form-label" for="divisionSelect">Division <span class="req">*</span></label>
                    <select class="form-select" id="divisionSelect"><option value="">Select division</option></select>
                    <input type="hidden" name="state" id="stateHidden" value="{{ old('state', $address->state) }}">
                </div>

                {{-- City dropdown : server e DB district nam jay --}}
                <div class="col-md-6">
                    <label class="form-label" for="citySelect">City / District <span class="req">*</span></label>
                    <select class="form-select" id="citySelect"><option value="">Select city</option></select>
                    <input type="hidden" name="city" id="cityHidden" value="{{ old('city', $address->city) }}">
                    @error('city')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6"><label class="form-label" for="postalCode">Postal code <span class="text-muted">(optional)</span></label><input class="form-control" id="postalCode" name="postal_code" value="{{ old('postal_code', $address->postal_code) }}" maxlength="20"></div>

                <div class="col-12"><label class="form-label" for="addressLine1">Address line 1</label><input class="form-control" id="addressLine1" name="address_line1" value="{{ old('address_line1', $address->address_line1) }}" maxlength="255" required></div>
                <div class="col-12"><label class="form-label" for="addressLine2">Address line 2 <span class="text-muted">(optional)</span></label><input class="form-control" id="addressLine2" name="address_line2" value="{{ old('address_line2', $address->address_line2) }}" maxlength="255"></div>

                <div class="col-md-6"><label class="form-label" for="country">Country</label><input class="form-control" id="country" name="country" value="{{ old('country', $address->country ?: 'Bangladesh') }}" maxlength="100"></div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4"><a href="{{ route('account.addresses') }}" class="btn btn-outline-secondary">Cancel</a><button type="submit" class="btn btn-primary">Save address</button></div>
        </form>
    </div>
</div>

<script>
(function () {
    var allDistricts = @json(collect($districts)->values());
    var postCodes    = @json($postCodes);
    var initCity  = @json(old('city', $address->city));
    var initState = @json(old('state', $address->state));

    var divSelect   = document.getElementById('divisionSelect');
    var citySelect  = document.getElementById('citySelect');
    var cityHidden  = document.getElementById('cityHidden');
    var stateHidden = document.getElementById('stateHidden');
    var postInput   = document.getElementById('postalCode');
    var form        = document.getElementById('addressEditForm');

    function norm(s) { return String(s || '').toLowerCase().replace(/[^a-z]/g, ''); }

    // checkout-er division -> city label mapping (alias gulo checkout-er sathe same)
    var divisionDefs = {
        'Dhaka': [
            ['Dhaka Metro', 'Dhaka Metro|Dhaka City|Dhaka'],
            ['Dhaka Suburb', 'Dhaka Suburb|Dhaka'],
            ['Faridpur'], ['Gazipur'], ['Gopalganj'], ['Kishoreganj'], ['Madaripur'], ['Manikganj'],
            ['Munshiganj', 'Munshiganj|Munsiganj|Munsigonj'], ['Narayanganj'],
            ['Narsingdi', 'Narsingdi|Narshingdi'], ['Rajbari'], ['Shariatpur'], ['Tangail']
        ],
        'Chattogram': [
            ['Chattogram', 'Chattogram|Chittagong'],
            ["Cox's Bazar", 'Coxs Bazar|Cox Bazar|Coxsbazar'],
            ['Cumilla', 'Cumilla|Comilla'], ['Feni'], ['Brahmanbaria'], ['Noakhali'],
            ['Lakshmipur', 'Lakshmipur|Laxmipur'], ['Chandpur'],
            ['Khagrachhari', 'Khagrachhari|Khagrachari'], ['Rangamati'], ['Bandarban']
        ],
        'Rajshahi': [
            ['Rajshahi'], ['Bogura', 'Bogura|Bogra'], ['Pabna'], ['Sirajganj'], ['Natore'], ['Naogaon'],
            ['Chapainawabganj', 'Chapainawabganj|Chapai Nawabganj'], ['Joypurhat']
        ],
        'Khulna': [
            ['Khulna'], ['Jashore', 'Jashore|Jessore'], ['Satkhira'], ['Bagerhat'], ['Kushtia'], ['Chuadanga'],
            ['Meherpur'], ['Magura'], ['Narail'], ['Jhenaidah']
        ],
        'Barishal': [
            ['Barishal', 'Barishal|Barisal'], ['Bhola'], ['Patuakhali'], ['Pirojpur'],
            ['Jhalokati', 'Jhalokati|Jhalakathi'], ['Barguna']
        ],
        'Sylhet': [
            ['Sylhet'], ['Moulvibazar', 'Moulvibazar|Maulvibazar'], ['Habiganj'], ['Sunamganj']
        ],
        'Rangpur': [
            ['Rangpur'], ['Dinajpur'], ['Kurigram'], ['Gaibandha'], ['Nilphamari'], ['Lalmonirhat'],
            ['Thakurgaon'], ['Panchagarh']
        ],
        'Mymensingh': [
            ['Mymensingh'], ['Jamalpur'], ['Netrokona'], ['Sherpur']
        ]
    };

    var divCities = {}, cityIndex = {}, usedDistricts = {};
    Object.keys(divisionDefs).forEach(function (div) {
        divCities[div] = [];
        divisionDefs[div].forEach(function (def) {
            var label = def[0];
            var aliases = (def[1] || label).split('|').map(norm);
            var district = null;
            for (var i = 0; i < allDistricts.length; i++) {
                if (aliases.indexOf(norm(allDistricts[i])) !== -1) { district = allDistricts[i]; break; }
            }
            if (district) {
                divCities[div].push(label);
                cityIndex[label] = district;
                usedDistricts[district] = true;
            }
        });
    });

    Object.keys(divCities).forEach(function (div) {
        if (!divCities[div].length) return;
        var o = document.createElement('option');
        o.value = div; o.textContent = div;
        divSelect.appendChild(o);
    });

    function labelOfDistrict(district) {
        var found = '';
        Object.keys(divCities).some(function (div) {
            return divCities[div].some(function (lb) {
                if (cityIndex[lb] === district) { found = lb; return true; }
                return false;
            });
        });
        return found;
    }

    function fillCities(div, selectedLabel) {
        citySelect.innerHTML = '<option value="">Select city</option>';
        (divCities[div] || []).forEach(function (lb) {
            var o = document.createElement('option');
            o.value = lb; o.textContent = lb;
            if (selectedLabel && lb === selectedLabel) o.selected = true;
            citySelect.appendChild(o);
        });
    }

    // existing address: city (district) -> label -> division
    var initLabel = labelOfDistrict(initCity);
    if (initState && divCities[initState] && initLabel && divCities[initState].indexOf(initLabel) !== -1) {
        divSelect.value = initState;
    } else if (initLabel) {
        Object.keys(divCities).some(function (div) {
            if (divCities[div].indexOf(initLabel) !== -1) { divSelect.value = div; return true; }
            return false;
        });
    }
    if (divSelect.value) fillCities(divSelect.value, initLabel);
    else if (initCity) {
        // district mapping e na pele direct city option boshai (data harabe na)
        var o = document.createElement('option');
        o.value = initCity; o.textContent = initCity; o.selected = true;
        citySelect.appendChild(o);
    }
    cityHidden.value = initCity || '';
    stateHidden.value = divSelect.value || initState || '';
    if (postInput && postCodes[cityHidden.value]) postInput.value = postCodes[cityHidden.value];

    divSelect.addEventListener('change', function () {
        stateHidden.value = this.value;
        cityHidden.value = '';
        fillCities(this.value, '');
    });

    citySelect.addEventListener('change', function () {
        var district = cityIndex[this.value] || this.value || '';
        cityHidden.value = district;
        stateHidden.value = divSelect.value;
        // Post code auto-fill; mapping na thakle user-er type kora value rakhe
        if (postInput && postCodes[district]) postInput.value = postCodes[district];
    });

    form.addEventListener('submit', function (e) {
        if (!cityHidden.value) {
            e.preventDefault();
            alert('Please select your city.');
            citySelect.focus();
        }
    });
})();
</script>
@endsection
