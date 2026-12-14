@extends('layouts.app')
@section('title', 'Brute-Force Protection Demo')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <h2 class="mb-3">Brute-Force Protection Demo</h2>

        <div class="alert alert-info">
            Demo account (fictional):<br>
            <strong>Email:</strong> demo@example.test<br>
            <strong>Password:</strong> Demo-Pass-2026!<br>
            <small>After 5 wrong passwords, login is blocked for 30 seconds.</small>
        </div>

        @if (session('locked'))
            <div class="alert alert-danger">
                <strong>Locked.</strong> Too many failed attempts.
                You can try again in <span id="countdown">{{ session('locked') }}</span> seconds.
            </div>
        @elseif ($errors->any())
            <div class="alert alert-warning">{{ $errors->first() }}</div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST" action="{{ route('login.attempt') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" name="password" id="password" class="form-control" required>
                    </div>
                    <button type="submit" id="loginBtn" class="btn btn-primary w-100">Login</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@if (session('locked'))
@push('scripts')
<script>
    let s = {{ (int) session('locked') }};
    const btn = document.getElementById('loginBtn');
    const cd  = document.getElementById('countdown');
    btn.disabled = true;
    const t = setInterval(() => {
        s--; cd.textContent = s;
        if (s <= 0) { clearInterval(t); btn.disabled = false; cd.parentElement.className = 'alert alert-success'; cd.parentElement.textContent = 'Lockout expired. You can try again.'; }
    }, 1000);
</script>
@endpush
@endif