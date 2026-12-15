@extends('layouts.app')
@section('title', 'Overview')

@section('content')
<section class="hero">
    <div class="hero-copy">
        <h1>Build better<br> <span>security habits.</span></h1>
        <p>Spot suspicious links, check password strength, and see how a login lockout works.</p>
        <div class="hero-actions">
            <a class="button button-hero" href="#tools">Explore the tools <span aria-hidden="true">↓</span></a>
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
    </div>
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
