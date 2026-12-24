<style>
    body.ccm-open{overflow:hidden}
    .ccm-overlay{
        position:fixed;inset:0;z-index:99999;display:none;align-items:center;justify-content:center;
        padding:18px;background:rgba(10,18,42,.62);backdrop-filter:blur(4px);
    }
    .ccm-overlay.is-open{display:flex}
    .ccm-box{
        position:relative;width:100%;max-width:440px;padding:28px 28px 24px;
        border:1px solid rgba(42,53,130,.10);border-radius:20px;background:#fff;color:#1f2a63;
        box-shadow:0 30px 80px rgba(8,15,40,.30);
        font-family:inherit;overflow:hidden;animation:ccmIn .2s ease-out;
    }
    .ccm-box::before{
        content:"";position:absolute;left:0;right:0;top:0;height:4px;
        background:linear-gradient(90deg,#2a3582 0%,#4b5bc8 55%,#fd6801 100%);
    }
    @keyframes ccmIn{from{opacity:0;transform:translateY(12px) scale(.98)}to{opacity:1;transform:none}}
    .ccm-close{
        position:absolute;top:16px;right:16px;width:34px;height:34px;display:inline-flex;
        align-items:center;justify-content:center;border:1px solid #e7e9f3;border-radius:50%;
        background:#f7f8fc;color:#5b647d;cursor:pointer;transition:all .15s;
    }
    .ccm-close:hover{background:#eef0f8;color:#1f2a63;border-color:#d8dced}
    .ccm-close svg{width:15px;height:15px}
    .ccm-head{display:flex;align-items:center;gap:13px;margin:0 30px 12px 0}
    .ccm-icon{
        width:44px;height:44px;flex:0 0 44px;display:inline-flex;align-items:center;justify-content:center;
        border-radius:13px;background:linear-gradient(135deg,#2a3582,#1b2560);color:#fff;
        box-shadow:0 8px 18px rgba(42,53,130,.22);
    }
    .ccm-icon svg{width:21px;height:21px}
    .ccm-eyebrow{
        display:block;margin:0 0 2px;font-size:10px;font-weight:800;letter-spacing:1.1px;
        text-transform:uppercase;color:#7a84a1;
    }
    .ccm-title{margin:0;font-size:21px;font-weight:800;line-height:1.2;color:#141b34;letter-spacing:-.3px}
    .ccm-sub{margin:0 0 20px;font-size:13px;line-height:1.55;color:#5d6786}
    .ccm-field{margin-bottom:14px}
    .ccm-field label{display:block;margin:0 0 7px;font-size:12.5px;font-weight:700;color:#26325f}
    .ccm-req{color:#e5484d}
    .ccm-input-wrap{position:relative}
    .ccm-input-icon{
        position:absolute;left:13px;top:50%;transform:translateY(-50%);width:17px;height:17px;
        color:#8b93ad;pointer-events:none;
    }
    .ccm-input{
        width:100%;height:48px;padding:0 14px 0 40px;border:1px solid #d5dbeb;border-radius:11px;
        background:#fbfcff;color:#18203d;font-size:14px;outline:none;
        transition:border-color .15s,box-shadow .15s,background .15s;
    }
    .ccm-input::placeholder{color:#9aa2b7}
    .ccm-input:focus{border-color:#2a3582;background:#fff;box-shadow:0 0 0 4px rgba(42,53,130,.10)}
    .ccm-error{display:none;margin-top:6px;font-size:12px;line-height:1.4;color:#c0392b}
    .ccm-error.is-show{display:block}
    .ccm-submit{
        width:100%;height:50px;margin-top:4px;padding:0 18px;display:inline-flex;align-items:center;justify-content:center;gap:9px;
        border:0;border-radius:11px;background:linear-gradient(135deg,#2a3582 0%,#1b2560 100%);color:#fff;
        font-size:14.5px;font-weight:700;letter-spacing:.2px;cursor:pointer;
        box-shadow:0 9px 20px rgba(42,53,130,.24);transition:transform .15s,box-shadow .15s,filter .15s;
    }
    .ccm-submit:hover{transform:translateY(-1px);box-shadow:0 12px 24px rgba(42,53,130,.28);filter:brightness(1.04)}
    .ccm-submit:active{transform:none}
    .ccm-submit:disabled{opacity:.68;cursor:wait;transform:none;box-shadow:none}
    .ccm-submit svg{width:16px;height:16px;flex:0 0 16px}
    .ccm-note{
        display:flex;align-items:flex-start;justify-content:center;gap:6px;margin:13px 0 0;
        font-size:11.5px;line-height:1.45;color:#707992;text-align:center;
    }
    .ccm-note svg{width:13px;height:13px;flex:0 0 13px;margin-top:1px;color:#2a8b5b}
    @media (max-width:480px){
        .ccm-box{padding:24px 20px 20px;border-radius:17px}
        .ccm-title{font-size:19px}
        .ccm-icon{width:40px;height:40px;flex-basis:40px;border-radius:12px}
        .ccm-sub{margin-bottom:17px}
    }
</style>

<div class="ccm-overlay" id="cartContactModal" aria-hidden="true">
    <div class="ccm-box" role="dialog" aria-modal="true" aria-labelledby="ccmTitle">
        <button type="button" class="ccm-close" data-ccm-close aria-label="Close">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>

        <div class="ccm-head">
            <span class="ccm-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7.5h12l1.2 12.2a1.6 1.6 0 0 1-1.6 1.8H6.4a1.6 1.6 0 0 1-1.6-1.8L6 7.5z"/><path d="M9 7.5V6a3 3 0 0 1 6 0v1.5"/></svg>
            </span>
            <div>
                <span class="ccm-eyebrow">Customer Details</span>
                <h3 class="ccm-title" id="ccmTitle">Add to Cart</h3>
            </div>
        </div>

        <p class="ccm-sub" id="ccmSub">Enter your name and mobile number to add this product to your cart.</p>

        <form id="cartContactForm" novalidate>
            <input type="hidden" name="buy_now" id="ccmBuyNow" value="0">

            <div class="ccm-field">
                <label for="ccmName">Full Name <span class="ccm-req">*</span></label>
                <div class="ccm-input-wrap">
                    <svg class="ccm-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg>
                    <input class="ccm-input" type="text" id="ccmName" name="name" maxlength="150" autocomplete="name" placeholder="Enter your full name" required aria-required="true">
                </div>
                <span class="ccm-error" id="ccmNameError"></span>
            </div>

            <div class="ccm-field">
                <label for="ccmPhone">Mobile Number <span class="ccm-req">*</span></label>
                <div class="ccm-input-wrap">
                    <svg class="ccm-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3.5h10a1.5 1.5 0 0 1 1.5 1.5v14a1.5 1.5 0 0 1-1.5 1.5H7A1.5 1.5 0 0 1 5.5 19V5A1.5 1.5 0 0 1 7 3.5z"/><path d="M10 17.5h4"/></svg>
                    <input class="ccm-input" type="tel" id="ccmPhone" name="phone" maxlength="11" minlength="11" autocomplete="tel" inputmode="numeric" pattern="01[3-9][0-9]{8}" placeholder="01XXXXXXXXX" required aria-required="true">
                </div>
                <span class="ccm-error" id="ccmPhoneError"></span>
            </div>

            <span class="ccm-error" id="ccmGeneralError"></span>

            <button type="submit" class="ccm-submit" id="ccmSubmit">
                <span id="ccmSubmitText">Confirm &amp; Add to Cart</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>

            <p class="ccm-note">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-2.9 7.7-7 9-4.1-1.3-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>
                <span>Your details are secure and will be auto-filled during checkout.</span>
            </p>
        </form>
    </div>
</div>

<script>
    (function () {
        var modal      = document.getElementById('cartContactModal');
        var form       = document.getElementById('cartContactForm');
        var titleEl    = document.getElementById('ccmTitle');
        var subEl      = document.getElementById('ccmSub');
        var nameInput  = document.getElementById('ccmName');
        var phoneInput = document.getElementById('ccmPhone');
        var buyNowEl   = document.getElementById('ccmBuyNow');
        var submitBtn  = document.getElementById('ccmSubmit');
        var submitText = document.getElementById('ccmSubmitText');
        var nameErr    = document.getElementById('ccmNameError');
        var phoneErr   = document.getElementById('ccmPhoneError');
        var generalErr = document.getElementById('ccmGeneralError');
        var csrfMeta   = document.querySelector('meta[name="csrf-token"]');
        var submitUrl  = @json(route('cart.contact-details.store'));
        var dashboardUrl = @json(route('customer.dashboard'));
        if (!modal || !form) return;

        function clearErrors() {
            [nameErr, phoneErr, generalErr].forEach(function (el) {
                if (!el) return;
                el.textContent = '';
                el.classList.remove('is-show');
            });
        }
        function showError(el, msg) {
            if (!el) return;
            el.textContent = msg || '';
            el.classList.toggle('is-show', !!msg);
        }

        function closeModal() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('ccm-open');
        }

        window.openCartContactPopup = function (payload) {
            payload = payload || {};
            var isBuyNow = !!payload.buy_now;
            buyNowEl.value = isBuyNow ? '1' : '0';
            titleEl.textContent = isBuyNow ? 'Buy Now' : 'Add to Cart';
            subEl.textContent = isBuyNow
                ? 'Enter your name and mobile number to continue to checkout.'
                : 'Enter your name and mobile number to add this product to your cart.';
            submitText.textContent = isBuyNow ? 'Continue to Checkout' : 'Confirm & Add to Cart';
            clearErrors();
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('ccm-open');
            setTimeout(function () { if (!nameInput.value.trim()) nameInput.focus(); else phoneInput.focus(); }, 60);
        };

        modal.querySelectorAll('[data-ccm-close]').forEach(function (btn) {
            btn.addEventListener('click', closeModal);
        });
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
        });

        // Mobile number : shudhu digit, maximum 11 digit (letter/symbol enter kora jabe na)
        phoneInput.addEventListener('input', function () {
            var digits = phoneInput.value.replace(/\D+/g, '').slice(0, 11);
            if (phoneInput.value !== digits) phoneInput.value = digits;
            if (phoneErr && phoneErr.classList.contains('is-show')) showError(phoneErr, '');
        });
        phoneInput.addEventListener('keydown', function (e) {
            if (e.ctrlKey || e.metaKey || e.altKey) return;
            if (e.key.length === 1 && !/[0-9]/.test(e.key)) e.preventDefault();
            if (e.key.length === 1 && /[0-9]/.test(e.key) && phoneInput.value.length >= 11
                && phoneInput.selectionStart === phoneInput.selectionEnd) {
                e.preventDefault();
            }
        });
        phoneInput.addEventListener('paste', function (e) {
            e.preventDefault();
            var text = (e.clipboardData || window.clipboardData).getData('text') || '';
            var digits = (phoneInput.value + text).replace(/\D+/g, '').slice(0, 11);
            phoneInput.value = digits;
            phoneInput.dispatchEvent(new Event('input', { bubbles: true }));
        });
        nameInput.addEventListener('input', function () {
            if (nameErr && nameErr.classList.contains('is-show')) showError(nameErr, '');
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            clearErrors();

            var name  = nameInput.value.trim();
            var phone = phoneInput.value.replace(/\D+/g, '').slice(0, 11);
            phoneInput.value = phone;
            var hasError = false;

            if (!name) {
                showError(nameErr, 'Full name is required. Please enter your name.');
                hasError = true;
            }
            if (!phone) {
                showError(phoneErr, 'Mobile number is required.');
                hasError = true;
            } else if (!/^01[3-9]\d{8}$/.test(phone)) {
                showError(phoneErr, 'Please enter a valid 11-digit Bangladeshi mobile number, such as 01712345678.');
                hasError = true;
            }
            if (hasError) {
                if (!name) nameInput.focus();
                else phoneInput.focus();
                return;
            }

            var originalText = submitText.textContent;
            submitBtn.disabled = true;
            submitText.textContent = 'Please wait...';

            fetch(submitUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : ''
                },
                body: JSON.stringify({
                    name: name,
                    phone: phone,
                    buy_now: buyNowEl.value === '1' ? 1 : 0
                })
            })
            .then(function (res) {
                return res.json().then(function (data) {
                    return { ok: res.ok, data: data };
                });
            })
            .then(function (result) {
                var data = result.data || {};
                if (!result.ok || !data.success) {
                    submitBtn.disabled = false;
                    submitText.textContent = originalText;
                    if (data.errors) {
                        if (data.errors.name) showError(nameErr, data.errors.name[0]);
                        if (data.errors.phone) showError(phoneErr, data.errors.phone[0]);
                    }
                    if (!data.errors || (!data.errors.name && !data.errors.phone)) {
                        showError(generalErr, data.message || 'Something went wrong. Please try again.');
                    }
                    return;
                }

                if (data.csrf_token && csrfMeta) csrfMeta.setAttribute('content', data.csrf_token);
                if (data.cart_count != null) {
                    var icon = document.getElementById('cartIconLink');
                    if (icon) icon.setAttribute('data-number', data.cart_count);
                    var iconM = document.getElementById('cartIconLinkMobile');
                    if (iconM) iconM.setAttribute('data-number', data.cart_count);
                    var badge = document.getElementById('miniCartCount');
                    if (badge) badge.textContent = data.cart_count;
                }

                submitText.textContent = 'Done! Opening...';
                window.location.href = data.redirect || dashboardUrl;
            })
            .catch(function () {
                submitBtn.disabled = false;
                submitText.textContent = originalText;
                showError(generalErr, 'Something went wrong. Please try again.');
            });
        });
    })();
</script>
