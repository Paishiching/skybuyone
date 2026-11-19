@extends('customer.account.layout')

@section('account')

    <div class="dsh-card">
        <div class="dsh-card-head"><h3>{{ $hasPassword ? 'Change Password' : 'Set a Password' }}</h3></div>

        <div class="dsh-body">
            @unless($hasPassword)
                <p class="dsh-hint">You are currently signing in with an email code. Set a password to also sign in with your email and password after logging out.</p>
            @endunless

            @if($hasPassword && ! $needsCurrent)
                <p class="dsh-hint">You signed in with an email code, so you can set a new password without entering the current one.</p>
            @endif

            <form method="POST" action="{{ route('account.password.update') }}" style="max-width:460px">
                @csrf
                @method('PUT')

                @if($needsCurrent)
                    <div class="dsh-f">
                        <label for="current-password">Current Password</label>
                        <div class="dsh-password-wrap">
                            <input id="current-password" type="password" name="current_password" autocomplete="current-password">
                            <button type="button" class="dsh-password-toggle" data-password-toggle="current-password" aria-label="Show current password" aria-pressed="false" title="Show password">
                                <svg class="dsh-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="dsh-eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" hidden><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.8 10.8 0 0112 5c4.5 0 8.3 2.9 9.5 7a10.4 10.4 0 01-3.1 4.5M6.2 6.2A10.8 10.8 0 002.5 12c1.3 4.1 5.1 7 9.5 7 1.2 0 2.3-.2 3.3-.6"/></svg>
                            </button>
                        </div>
                        @error('current_password')<span class="dsh-err">{{ $message }}</span>@enderror
                    </div>
                @endif

                <div class="dsh-f">
                    <label for="new-password">New Password</label>
                    <div class="dsh-password-wrap">
                        <input id="new-password" type="password" name="password" autocomplete="new-password">
                        <button type="button" class="dsh-password-toggle" data-password-toggle="new-password" aria-label="Show new password" aria-pressed="false" title="Show password">
                            <svg class="dsh-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="dsh-eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" hidden><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.8 10.8 0 0112 5c4.5 0 8.3 2.9 9.5 7a10.4 10.4 0 01-3.1 4.5M6.2 6.2A10.8 10.8 0 002.5 12c1.3 4.1 5.1 7 9.5 7 1.2 0 2.3-.2 3.3-.6"/></svg>
                        </button>
                    </div>
                    <small class="dsh-hint" style="display:block;margin:6px 0 0">At least 8 characters, with letters and numbers.</small>
                    @error('password')<span class="dsh-err">{{ $message }}</span>@enderror
                </div>

                <div class="dsh-f">
                    <label for="confirm-password">Confirm New Password</label>
                    <div class="dsh-password-wrap">
                        <input id="confirm-password" type="password" name="password_confirmation" autocomplete="new-password">
                        <button type="button" class="dsh-password-toggle" data-password-toggle="confirm-password" aria-label="Show confirm password" aria-pressed="false" title="Show password">
                            <svg class="dsh-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="dsh-eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" hidden><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.8 10.8 0 0112 5c4.5 0 8.3 2.9 9.5 7a10.4 10.4 0 01-3.1 4.5M6.2 6.2A10.8 10.8 0 002.5 12c1.3 4.1 5.1 7 9.5 7 1.2 0 2.3-.2 3.3-.6"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="dsh-btn">{{ $hasPassword ? 'Update Password' : 'Set Password' }}</button>
            </form>
            <style>
                .dsh .dsh-password-wrap{position:relative}
                .dsh .dsh-password-wrap input{padding-right:50px!important}
                .dsh .dsh-password-toggle{position:absolute;right:9px;top:50%;transform:translateY(-50%);display:flex;align-items:center;justify-content:center;width:34px;height:34px;padding:0;border:0;background:transparent;color:#64748b;cursor:pointer}
                .dsh .dsh-password-toggle:hover{color:#146cda}
                .dsh .dsh-password-toggle svg{width:20px;height:20px}
            </style>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.dataset.passwordToggle);
                if (!input) return;

                var isVisible = input.type === 'password';
                input.type = isVisible ? 'text' : 'password';
                button.querySelector('.dsh-eye-open').hidden = isVisible;
                button.querySelector('.dsh-eye-closed').hidden = !isVisible;
                button.setAttribute('aria-pressed', String(isVisible));
                button.setAttribute('aria-label', (isVisible ? 'Hide ' : 'Show ') + input.labels[0].textContent.toLowerCase());
                button.title = isVisible ? 'Hide password' : 'Show password';
            });
        });
    </script>

@endsection
