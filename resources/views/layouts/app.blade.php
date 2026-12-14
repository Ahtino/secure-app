<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Home') - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f2f5fa; }
        .navbar-custom { background:#0a1930; }
        .hero { background:linear-gradient(135deg,#0a1930,#16397a); color:#fff; border-radius:12px; }
        .feature-card { border:0; border-top:4px solid #16397a; transition:transform .15s; }
        .feature-card:hover { transform:translateY(-3px); }
        footer { background:#0a1930; color:#9db0d0; }
        #strengthBar { height:12px; transition:width .2s; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="#4da3ff"><path d="M12 1 3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5l-9-4zm-1 15-4-4 1.4-1.4L11 13.2l5.6-5.6L18 9l-7 7z"/></svg>
            {{ config('app.name') }}
        </a>
        <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('phishing.index') }}">Phishing Checker</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('password.index') }}">Password Checker</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Brute-Force Demo</a></li>
                @auth
                <li class="nav-item">
                    <form method="POST" action="{{ route('logout') }}" class="ms-lg-3">
                        @csrf
                        <button class="btn btn-sm btn-outline-light">Logout ({{ Auth::user()->name }})</button>
                    </form>
                </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<main class="container my-4 flex-grow-1">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @yield('content')
</main>

<footer class="py-3 text-center">
    <small>&copy; {{ date('Y') }} {{ config('app.name') }} &middot; Educational project. Not professional-grade security.</small>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>