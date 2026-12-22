@extends('layouts.app')
@section('title', 'Overview')

@section('content')
<section class="hero">
    <div class="hero-copy">
        <h1>Build better<br> <span>security habits.</span></h1>
        <p>Spot suspicious links, check password strength, and see how a login lockout works.</p>
        <div class="hero-actions">
            <a class="button button-hero" href="{{ route('guide') }}">Start here: how to use <span aria-hidden="true">→</span></a>
            <a class="button button-hero-link" href="{{ route('phishing.index') }}">Check a link <span aria-hidden="true">→</span></a>
        </div>
    </div>
    <div class="hero-art" aria-hidden="true"></div>
</section>

<section id="tools" class="dashboard-section" aria-labelledby="tools-title">
    <h2 id="tools-title">Security tools</h2>
    <div class="tool-grid">
        <a class="tool-card" href="{{ route('phishing.index') }}">
            <span class="tool-icon icon-link" aria-hidden="true"></span>
            <h3>Link checker</h3>
            <p>Inspect a URL for common phishing warning signs before you open it.</p>
            <span class="tool-action">Check a link <span aria-hidden="true">→</span></span>
        </a>
        <a class="tool-card" href="{{ route('password.index') }}">
            <span class="tool-icon icon-key" aria-hidden="true"></span>
            <h3>Password checker</h3>
            <p>Test a sample password and see what makes it easier or harder to guess.</p>
            <span class="tool-action">Test password strength <span aria-hidden="true">→</span></span>
        </a>
        <a class="tool-card" href="{{ route('login') }}">
            <span class="tool-icon icon-lock" aria-hidden="true"></span>
            <h3>Login protection</h3>
            <p>Try a demo account to see what happens after repeated failed attempts.</p>
            <span class="tool-action">Open the demo <span aria-hidden="true">→</span></span>
        </a>
        @foreach ([
            ['files.index', 'File scanner', 'Check a file for disguised extensions, type mismatches and run a ClamAV antivirus scan.'],
            ['messages.index', 'Message analyzer', 'Paste a suspicious message and see the social-engineering warning signs.'],
            ['qr.index', 'QR code checker', 'Decode a QR code and check its destination link without opening it.'],
            ['phishing.demo', 'Fake login demo', 'See how a phishing page tricks people, in a safe local simulation.'],
            ['malware.index', 'Malware and Trojans', 'Learn how a Trojan disguises itself and see a safe warning simulation.'],
            ['awareness.index', 'Attack awareness', 'Read about all six attack types and how to protect yourself.'],
        ] as [$toolRoute, $toolTitle, $toolText])
            <a class="tool-card" href="{{ route($toolRoute) }}">
                <h3>{{ $toolTitle }}</h3>
                <p>{{ $toolText }}</p>
                <span class="tool-action">Open <span aria-hidden="true">→</span></span>
            </a>
        @endforeach
    </div>
</section>

<section class="dashboard-section" aria-labelledby="stats-title">
    <h2 id="stats-title">Activity in this app</h2>
    <div class="stat-grid">
        <div class="stat-card"><span>URLs analyzed</span><strong>{{ $stats['urls'] }}</strong></div>
        <div class="stat-card"><span>Files scanned</span><strong>{{ $stats['files'] }}</strong></div>
        <div class="stat-card"><span>Messages analyzed</span><strong>{{ $stats['messages'] }}</strong></div>
        <div class="stat-card"><span>QR codes checked</span><strong>{{ $stats['qr'] }}</strong></div>
        <div class="stat-card"><span>Suspicious results</span><strong>{{ $stats['flagged'] }}</strong></div>
    </div>
    <p class="stat-note">Counts come from scans run in this app. Medium and High results count as suspicious.</p>

    @if ($recent->isNotEmpty())
        <div class="panel" style="margin-top:1rem">
            <h2>Recent scans</h2>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Type</th><th>Target</th><th>Risk</th><th>Score</th><th>When</th></tr></thead>
                    <tbody>
                        @foreach ($recent as $scan)
                            <tr>
                                <td>{{ strtoupper($scan->scan_type) }}</td>
                                <td>{{ $scan->target_description }}</td>
                                <td><span class="pill pill-{{ ['high' => 'danger', 'medium' => 'warning', 'low' => 'success'][$scan->risk_level] ?? 'secondary' }}">{{ ucfirst($scan->risk_level) }}</span></td>
                                <td>{{ $scan->risk_score }}</td>
                                <td>{{ $scan->created_at?->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</section>

<details class="tips-panel">
    <summary>Everyday security tips</summary>
    <ul class="content-list">
        @foreach ($tips as $tip)
            <li>{{ $tip }}</li>
        @endforeach
    </ul>
</details>
@endsection
