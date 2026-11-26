@extends('customer.account.layout')
@section('title', 'Send an inquiry')
@section('account')
@php
    $oldProducts = old('products');
    if (! is_array($oldProducts) || count($oldProducts) === 0) {
        $oldProducts = [['product_id' => $selectedProduct, 'mode' => 'select']];
    }

    $sameWhatsapp = old('same_whatsapp', '1') === '1';
    $phoneValue = old('customer_phone', auth()->user()->phone);
    $whatsappValue = old('customer_whatsapp', auth()->user()->phone);
@endphp

<div class="rfq-page">
    <div class="rfq-page-head">
        <div>
            <h3>New customer inquiry</h3>
            <p>Tell us what you need. Suppliers will reply with their best prices.</p>
        </div>
        <a class="rfq-back" href="{{ route('customer.rfqs.index') }}">My inquiries</a>
    </div>

    <form class="rfq-form" action="{{ route('customer.rfqs.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <section class="rfq-section">
            <div class="rfq-section-head">
                <span class="rfq-step">1</span>
                <div><h4>Products you need</h4><p>Select from our catalogue or type a name. Add quantity, expected price and more products if needed.</p></div>
            </div>

            <div id="rfqProductRows" class="rfq-product-rows">
                @foreach($oldProducts as $index => $row)
                    @include('customer.rfqs._product-row', [
                        'index' => $index,
                        'mode' => $row['mode'] ?? (! empty($row['product_id']) ? 'select' : 'select'),
                        'selected' => $row['product_id'] ?? null,
                        'customName' => $row['custom_name'] ?? '',
                        'quantity' => $row['quantity'] ?? '',
                        'expectedPrice' => $row['expected_price'] ?? '',
                        'isFirst' => $loop->first,
                    ])
                @endforeach
            </div>

            @error('products')<small class="rfq-error">{{ $message }}</small>@enderror

            <button type="button" id="rfqAddProduct" class="rfq-add-product">+ Add another product</button>
            <p class="rfq-hint">You can add up to 20 products in a single request.</p>

            <template id="rfqProductTemplate">
                @include('customer.rfqs._product-row', [
                    'index' => '__INDEX__',
                    'mode' => 'select',
                    'selected' => null,
                    'customName' => '',
                    'quantity' => '',
                    'expectedPrice' => '',
                    'isFirst' => false,
                ])
            </template>

            <datalist id="rfqProductSuggestions">
                @foreach($products as $productLabel)
                    <option value="{{ $productLabel }}"></option>
                @endforeach
            </datalist>
        </section>

        <section class="rfq-section">
            <div class="rfq-section-head">
                <span class="rfq-step">2</span>
                <div><h4>Your question / requirements</h4><p>Describe quality, packaging, delivery or anything else suppliers should know.</p></div>
            </div>
            <label class="rfq-label">Question or detailed requirements <span>*</span>
                <div class="rfq-writing">
                    <textarea id="rfqRequirements" name="requirements" maxlength="8000" required rows="7" placeholder="Example: Please send your best price for the selected products with door delivery to Dhaka. Mention warranty and delivery time.">{{ old('requirements') }}</textarea>
                    <div class="rfq-writing-tools">
                        <button type="button" id="aiDraftButton">✦ Write with AI</button>
                        <span id="rfqCharCount" aria-live="polite">{{ mb_strlen(old('requirements', '')) }}/8000</span>
                    </div>
                </div>
            </label>
            <small class="rfq-ai-help">Review the draft before submitting. It will not be sent until you post your request.</small>
            <small class="rfq-ai-status" id="rfqAiStatus" role="status" aria-live="polite"></small>
            @error('requirements')<small class="rfq-error">{{ $message }}</small>@enderror
        </section>

        <section class="rfq-section">
            <div class="rfq-section-head">
                <span class="rfq-step">3</span>
                <div><h4>Your contact details</h4><p>Suppliers and our team will use these details to respond to your request.</p></div>
            </div>
            <div class="rfq-grid">
                <label class="rfq-label">Full name <span>*</span>
                    <input name="customer_name" maxlength="120" required value="{{ old('customer_name', auth()->user()->name) }}" placeholder="Your name">
                </label>
                @error('customer_name')<small class="rfq-error">{{ $message }}</small>@enderror

                <label class="rfq-label">Mobile / WhatsApp number <span>*</span>
                    <input name="customer_phone" type="tel" inputmode="tel" maxlength="30" required value="{{ $phoneValue }}" placeholder="01XXXXXXXXX or +8801XXXXXXXXX">
                </label>
                @error('customer_phone')<small class="rfq-error">{{ $message }}</small>@enderror

                <div class="rfq-whatsapp-block">
                    <input type="hidden" name="same_whatsapp" id="rfqSameWhatsappInput" value="{{ $sameWhatsapp ? '1' : '0' }}">
                    <label class="rfq-check"><input type="checkbox" id="rfqSameWhatsappCheck" @checked($sameWhatsapp)> This number is also my WhatsApp</label>
                    <button type="button" id="rfqAddWhatsapp" class="rfq-add-product rfq-add-whatsapp">+ Use a different WhatsApp number</button>

                    <div id="rfqWhatsappWrap" class="rfq-whatsapp-wrap">
                        <label class="rfq-label">WhatsApp number <span>*</span>
                            <input id="rfqWhatsappInput" name="customer_whatsapp" type="tel" inputmode="tel" maxlength="30" value="{{ $whatsappValue }}" placeholder="Different WhatsApp number">
                        </label>
                        @error('customer_whatsapp')<small class="rfq-error">{{ $message }}</small>@enderror
                    </div>
                </div>

                <label class="rfq-label">Email address <span>*</span>
                    <input name="customer_email" type="email" maxlength="150" required value="{{ old('customer_email', auth()->user()->email) }}" placeholder="you@example.com">
                </label>
                @error('customer_email')<small class="rfq-error">{{ $message }}</small>@enderror

                <label class="rfq-label rfq-label-wide">Preferred payment method <span>*</span>
                    <select name="payment_method" required>
                        <option value="">— Select payment method —</option>
                        @foreach($paymentMethods as $method)
                            <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </label>
                @error('payment_method')<small class="rfq-error">{{ $message }}</small>@enderror
            </div>
        </section>

        <section class="rfq-section">
            <div class="rfq-section-head">
                <span class="rfq-step">4</span>
                <div><h4>Reference photos & confirmation</h4><p>Optional photos help suppliers understand exactly what you need.</p></div>
            </div>

            <label class="rfq-label">Product photos <small>(up to 4 images, 5 MB each)</small>
                <input name="attachments[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
            </label>
            @error('attachments.*')<small class="rfq-error">{{ $message }}</small>@enderror

            <label class="rfq-check"><input type="checkbox" name="share_business_card" value="1" required @checked(old('share_business_card'))> I agree to share my contact details with suppliers who respond.</label>
            @error('share_business_card')<small class="rfq-error">{{ $message }}</small>@enderror

            <label class="rfq-check"><input type="checkbox" name="agree_rules" value="1" required @checked(old('agree_rules'))> I confirm that the information in this request is accurate.</label>
            @error('agree_rules')<small class="rfq-error">{{ $message }}</small>@enderror

            <button class="rfq-submit" type="submit">Submit inquiry</button>
        </section>
    </form>
</div>

<style>
    .rfq-page{min-width:0;background:#fff;border:1px solid #e8edf5;border-radius:14px;overflow:hidden}
    .rfq-page-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:20px 22px;border-bottom:1px solid #edf0f5}
    .rfq-page-head h3{margin:0;font-size:20px;color:#1d2b3f}
    .rfq-page-head p{margin:5px 0 0;color:#667085;font-size:13px}
    .rfq-back{color:#de5c0a;font-weight:700;text-decoration:none;font-size:13px}
    .rfq-form{display:grid}
    .rfq-section{padding:22px;border-bottom:1px solid #edf0f5;display:grid;gap:14px}
    .rfq-section:last-child{border-bottom:0}
    .rfq-section-head{display:flex;align-items:flex-start;gap:12px}
    .rfq-step{width:30px;height:30px;flex:0 0 30px;border-radius:50%;background:#fff1e5;color:#de5c0a;font-weight:800;display:grid;place-items:center}
    .rfq-section-head h4{margin:0;font-size:16px;color:#1d2b3f}
    .rfq-section-head p{margin:4px 0 0;color:#667085;font-size:13px}
    .rfq-product-rows{display:grid;gap:12px}
    .rfq-product-row{border:1px solid #e4eaf3;border-radius:12px;padding:14px;display:grid;gap:10px;background:#fcfdff}
    .rfq-product-row-top{display:flex;align-items:center;justify-content:space-between;gap:10px}
    .rfq-product-number{font-size:13px;font-weight:800;color:#526071}
    .rfq-remove-product{border:0;background:transparent;color:#b42318;font-size:12px;font-weight:700;cursor:pointer}
    .rfq-mode-switch{display:inline-flex;gap:4px;padding:4px;background:#eef2f7;border-radius:10px;width:max-content;max-width:100%}
    .rfq-mode-btn{border:0;background:transparent;border-radius:7px;padding:7px 11px;font-size:12px;font-weight:700;color:#526071;cursor:pointer}
    .rfq-mode-btn.active{background:#fff;color:#c84f05;box-shadow:0 1px 3px rgba(16,24,40,.12)}
    .rfq-product-row.mode-select .rfq-mode-custom-panel,
    .rfq-product-row.mode-custom .rfq-mode-select-panel{display:none}
    .rfq-row-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    .rfq-whatsapp-block{grid-column:1/-1;display:grid;gap:10px}
    .rfq-add-whatsapp{width:max-content}
    .rfq-whatsapp-wrap{display:grid;gap:7px}
    .rfq-label,.rfq-product-row label{display:grid;gap:7px;color:#26354b;font-weight:700;font-size:13px}
    .rfq-label>span,.rfq-product-row label>span{color:#e04b20}
    .rfq-label small,.rfq-product-row label small{font-weight:400;color:#667085}
    .rfq-form input:not([type=checkbox]),.rfq-form textarea,.rfq-form select{width:100%;min-width:0;border:1px solid #d8e1ee;border-radius:10px;padding:12px 14px;font:inherit;font-size:14px;font-weight:400;background:#fff;color:#1d2b3f}
    .rfq-form input:focus,.rfq-form textarea:focus,.rfq-form select:focus{outline:3px solid #ffe3cd;border-color:#fd6801}
    .rfq-form input[type=file]{padding:10px;font-size:13px}
    .rfq-form textarea{resize:vertical}
    .rfq-writing{position:relative}
    .rfq-writing textarea{padding-bottom:56px;min-height:180px}
    .rfq-writing-tools{position:absolute;left:10px;right:10px;bottom:10px;display:flex;align-items:center;justify-content:space-between;gap:10px;pointer-events:none}
    .rfq-writing-tools button{pointer-events:auto;border:0;border-radius:30px;background:#fff1e5;color:#df5b06;font-weight:700;font-size:12px;padding:9px 14px;cursor:pointer}
    .rfq-writing-tools button:hover{background:#ffe2cb}
    .rfq-writing-tools button:disabled{opacity:.65;cursor:wait}
    .rfq-writing-tools span{font-size:12px;color:#7d8796;font-weight:500}
    .rfq-ai-help,.rfq-ai-status,.rfq-hint{font-size:12px}
    .rfq-ai-help,.rfq-hint{color:#667085;margin:0}
    .rfq-ai-status{color:#b42318;min-height:14px}
    .rfq-add-product{border:1px dashed #fd6801;background:#fff8f2;color:#c84f05;border-radius:10px;padding:11px 14px;font-weight:700;font-size:13px;cursor:pointer}
    .rfq-add-product:hover{background:#fff1e5}
    .rfq-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
    .rfq-label-wide{grid-column:1/-1}
    .rfq-check{display:flex;align-items:flex-start;gap:10px;font-weight:500;font-size:13px;color:#344054}
    .rfq-check input{margin-top:3px;accent-color:#fd6801;width:16px;height:16px}
    .rfq-form .rfq-error{color:#b42318;font-size:12px}
    .rfq-submit{width:100%;min-height:50px;border:0;border-radius:10px;background:#fd6801;color:#fff;font-weight:800;font-size:15px;cursor:pointer}
    .rfq-submit:hover{background:#ec5b00}
    @media(max-width:700px){.rfq-section{padding:16px}.rfq-grid,.rfq-row-grid{grid-template-columns:1fr}.rfq-label-wide{grid-column:auto}.rfq-add-whatsapp{width:100%}.rfq-writing textarea{min-height:170px}}
</style>

<script>
    (() => {
        const rows = document.getElementById('rfqProductRows');
        const template = document.getElementById('rfqProductTemplate');
        const addButton = document.getElementById('rfqAddProduct');
        const maxProducts = 20;

        function syncRows() {
            [...rows.querySelectorAll('.rfq-product-row')].forEach((row, index) => {
                row.dataset.index = index;
                row.querySelector('.rfq-product-number').textContent = 'Product ' + (index + 1);
                row.querySelectorAll('[name]').forEach((field) => {
                    field.name = field.name.replace(/products\[[^\]]+\]/, 'products[' + index + ']');
                });
                row.querySelector('.rfq-remove-product').style.display = index === 0 ? 'none' : '';
            });
            addButton.disabled = rows.children.length >= maxProducts;
            addButton.textContent = addButton.disabled ? 'Maximum products reached' : '+ Add another product';
        }

        addButton.addEventListener('click', () => {
            if (rows.children.length >= maxProducts) return;
            const html = template.innerHTML.replace(/__INDEX__/g, rows.children.length);
            rows.insertAdjacentHTML('beforeend', html);
            syncRows();
            const newRow = rows.lastElementChild;
            (newRow.classList.contains('mode-custom')
                ? newRow.querySelector('input[name$="[custom_name]"]')
                : newRow.querySelector('select[name$="[product_id]"]'))?.focus();
        });

        rows.addEventListener('click', (event) => {
            const remove = event.target.closest('.rfq-remove-product');
            if (remove) {
                if (rows.children.length <= 1) return;
                remove.closest('.rfq-product-row').remove();
                syncRows();
                return;
            }

            const modeButton = event.target.closest('.rfq-mode-btn');
            if (! modeButton) return;

            const row = modeButton.closest('.rfq-product-row');
            const mode = modeButton.dataset.mode;
            row.classList.remove('mode-select', 'mode-custom');
            row.classList.add('mode-' + mode);
            row.querySelector('[data-mode-input]').value = mode;
            row.querySelectorAll('.rfq-mode-btn').forEach((button) => {
                button.classList.toggle('active', button.dataset.mode === mode);
            });
            (mode === 'custom'
                ? row.querySelector('input[name$="[custom_name]"]')
                : row.querySelector('select[name$="[product_id]"]'))?.focus();
        });

        syncRows();

        const sameCheck = document.getElementById('rfqSameWhatsappCheck');
        const sameInput = document.getElementById('rfqSameWhatsappInput');
        const addWhatsapp = document.getElementById('rfqAddWhatsapp');
        const whatsappWrap = document.getElementById('rfqWhatsappWrap');
        const whatsappField = document.getElementById('rfqWhatsappInput');

        function syncWhatsapp() {
            const same = sameCheck.checked;
            sameInput.value = same ? '1' : '0';
            whatsappWrap.style.display = same ? 'none' : '';
            whatsappField.disabled = same;
            whatsappField.required = ! same;
            addWhatsapp.style.display = same ? '' : 'none';
        }

        sameCheck.addEventListener('change', syncWhatsapp);
        addWhatsapp.addEventListener('click', () => {
            sameCheck.checked = false;
            syncWhatsapp();
            whatsappField.focus();
        });
        syncWhatsapp();

        const button = document.getElementById('aiDraftButton');
        const field = document.getElementById('rfqRequirements');
        const status = document.getElementById('rfqAiStatus');
        const count = document.getElementById('rfqCharCount');

        field.addEventListener('input', () => { count.textContent = field.value.length + '/8000'; });

        button.addEventListener('click', async () => {
            const firstRow = rows.querySelector('.rfq-product-row');
            const isCustom = firstRow?.querySelector('[data-mode-input]')?.value === 'custom';
            const productField = isCustom
                ? firstRow?.querySelector('input[name$="[custom_name]"]')
                : firstRow?.querySelector('select[name$="[product_id]"]');
            const product = isCustom
                ? productField?.value.trim()
                : productField?.selectedOptions[0]?.textContent.trim();

            if (! product) {
                status.style.color = '#b42318';
                status.textContent = isCustom ? 'Please type the product name first.' : 'Please select a product first.';
                productField?.focus();
                return;
            }
            button.disabled = true;
            button.textContent = 'Writing…';
            status.textContent = '';
            try {
                const response = await fetch(@json(route('customer.rfqs.draft')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({ product_name: product, notes: field.value })
                });
                const data = await response.json();
                if (! response.ok) throw new Error(data.message || 'Could not draft this request.');
                field.value = data.draft;
                field.dispatchEvent(new Event('input', { bubbles: true }));
                status.style.color = '#197047';
                status.textContent = 'Draft ready. Please review and edit it before posting.';
            } catch (error) {
                status.style.color = '#b42318';
                status.textContent = error.message;
            } finally {
                button.disabled = false;
                button.textContent = '✦ Write with AI';
            }
        });
    })();
</script>
@endsection
