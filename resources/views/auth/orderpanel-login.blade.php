@extends('auth.layout')

@section('title', 'Order panel login')

@section('content')
    <h1 class="au-title" style="text-align:center;margin:0 0 6px">Staff login</h1>
    <p class="au-subtitle" style="text-align:center;margin:0 0 22px;opacity:.8">Sign in with your assigned staff account.</p>

    <form method="POST" action="{{ route('orderpanel.login.submit') }}">
        @csrf
        <div class="au-field">
            <label for="email" class="au-label">Email</label>
            <input id="email" class="au-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@example.com">
        </div>
        <div class="au-field">
            <label for="password" class="au-label">Password</label>
            <input id="password" class="au-input" type="password" name="password" required autocomplete="current-password" placeholder="Password">
        </div>
        <label for="remember" class="au-check"><input id="remember" type="checkbox" name="remember" value="1"><span>Remember me</span></label>
        @if ($errors->any())
            <div class="alert alert-danger mt-3" role="alert">{{ $errors->first() }}</div>
        @endif
        <button type="submit" class="au-btn">Sign in to staff panel</button>
    </form>

    <p class="au-alt"><a href="{{ route('otp.login') }}" class="au-link">Visit customer website login</a></p>
@endsection
