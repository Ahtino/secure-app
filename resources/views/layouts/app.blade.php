<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>
    <link href="{{ asset('security-tools.css') }}" rel="stylesheet">
    <link href="{{ asset('cybershield-modules.css') }}" rel="stylesheet">
    <script src="{{ asset('cybershield-modules.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="site-header">
        <div class="shell site-header-inner">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1 3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5l-9-4zm-1 15-4-4 1.4-1.4L11 13.2l5.6-5.6 1.4 1.4L11 16z"/></svg>
                </span>
                {{ config('app.name') }}
            </a>
            <nav class="site-nav" aria-label="Main navigation">
                @foreach ([
                    'dashboard' => ['Overview', 'dashboard'],
                    'guide' => ['Guide', 'guide'],
                    'phishing.index' => ['Check links', 'phishing.*'],
                    'files.index' => ['Files', 'files.*'],
                    'password.index' => ['Passwords', 'password.*'],
                    'login' => ['Login demo', 'login*'],
                    'messages.index' => ['Messages', 'messages.*'],
                    'qr.index' => ['QR codes', 'qr.*'],
                    'malware.index' => ['Malware', 'malware.*'],
                    'awareness.index' => ['Learn', 'awareness.*'],
                    'about' => ['About', 'about'],
                ] as $name => [$label, $pattern])
                    <a href="{{ route($name) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            @auth
                <form method="POST" action="{{ route('logout') }}" class="logout-form">
                    @csrf
                    <button class="button button-secondary" type="submit">Log out</button>
                </form>
            @endauth
        </div>
    </header>

    <main id="main" class="shell main-content">
        @if (session('success'))
            <p class="notice notice-success" role="status">{{ session('success') }}</p>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="shell footer-inner">
            <span>© {{ date('Y') }} {{ config('app.name') }}</span>
            <span>Built for cybersecurity education</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
