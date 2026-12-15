@extends('layouts.app')
@section('title', 'Login protection demo')

@section('content')
<header class="page-intro">
    <span class="tool-icon icon-lock" aria-hidden="true"></span>
    <h1>Login protection demo</h1>
    <p>See how rate limiting responds to repeated failed sign-ins.</p>
</header>

<div class="tool-layout">
    <section class="panel">
        @if ($retryIn > 0)
            <div class="notice notice-danger" role="status">
                <strong>{{ $suspended ? 'Sign-in temporarily suspended.' : 'Locked.' }}</strong>
                Try again in <span id="countdown">{{ sprintf('%d:%02d', intdiv($retryIn, 60), $retryIn % 60) }}</span> (min:sec).
            </div>
        @elseif ($errors->any())
            <p class="notice notice-danger" role="alert">{{ $errors->first() }}</p>
        @endif

        <form class="stacked-form" method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div>
                <label for="email">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email', $lockedEmail) }}" autocomplete="username" required>
            </div>
            <div>
                <label for="password">Password</label>
                <input type="password" name="password" id="password" autocomplete="current-password" required>
            </div>
            <button type="submit" id="loginBtn" class="button button-primary">Sign in <span aria-hidden="true">→</span></button>
        </form>
    </section>

    <aside class="panel support-panel">
        <h2>Demo account</h2>
        <dl class="credential-list">
            <div><dt>Email</dt><dd><code>demo@example.com</code></dd></div>
            <div><dt>Password</dt><dd><code>demopass1234</code></dd></div>
        </dl>
        <p class="support-note">
            {{ $maxAttempts }} failed sign-ins within {{ $attemptWindowSeconds }} seconds start one {{ $waitSeconds[0] }}-second wait for this email and IP address.
            Further groups of {{ $maxAttempts }} failures within 24 hours trigger longer waits.
            The fifth lockout starts a {{ intdiv(end($waitSeconds), 60) }}-minute suspension.
            A successful sign-in resets the attempt count and the wait.
        </p>
    </aside>
</div>
@endsection

@if ($retryIn > 0)
    @push('scripts')
        <script>
            const retryAt = performance.now() + {{ $retryIn }} * 1000;
            const loginButton = document.getElementById('loginBtn');
            const countdown = document.getElementById('countdown');
            const emailInput = document.getElementById('email');
            const lockedEmail = @js(strtolower($lockedEmail ?? ''));
            const updateButton = () => {
                loginButton.disabled = performance.now() < retryAt
                    && emailInput.value.trim().toLowerCase() === lockedEmail;
            };
            emailInput.addEventListener('input', updateButton);
            updateButton();

            const timer = setInterval(() => {
                const seconds = Math.max(0, Math.ceil((retryAt - performance.now()) / 1000));

                const remaining = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');

                if (countdown.textContent !== remaining) {
                    countdown.textContent = remaining;
                }

                if (seconds === 0) {
                    clearInterval(timer);
                    loginButton.disabled = false;
                    countdown.parentElement.className = 'notice notice-success';
                    countdown.parentElement.textContent = 'You can try again.';
                }
            }, 250);
        </script>
    @endpush
@endif
