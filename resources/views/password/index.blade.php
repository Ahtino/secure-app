@extends('layouts.app')
@section('title', 'Password checker')

@section('content')
<header class="page-intro">
    <span class="tool-icon icon-key" aria-hidden="true"></span>
    <h1>Password checker</h1>
    <p>See what makes a sample password easy or hard to guess.</p>
</header>

<div class="tool-layout">
    <section class="panel">
        <label for="pw">Sample password</label>
        <div class="field-row">
            <input type="password" id="pw" autocomplete="new-password" spellcheck="false" autocapitalize="none" placeholder="Type a fictional password">
            <button type="button" class="button button-secondary" id="toggle" aria-controls="pw">Show</button>
        </div>

        <div class="strength-result">
            <p class="strength-label" role="status">Estimated strength <strong id="label">–</strong></p>
            <div class="strength-track" aria-hidden="true"><div id="strengthBar" class="progress-bar" style="width:0%"></div></div>
            <p id="warning" hidden></p>
            <ul id="tips" class="content-list" hidden></ul>
        </div>
        <noscript>Enable JavaScript to check a sample password.</noscript>
    </section>

    <aside class="panel support-panel">
        <h2>Try a sample</h2>
        <div class="sample-list">
            @foreach ([
                ['abc', 'Very short'],
                ['12345678', 'Numbers only'],
                ['password', 'Common password'],
                ['Summer2024', 'Word and year'],
                ['blue-tiger-jumps-over-7-lamps!', 'Sample passphrase'],
            ] as [$sample, $description])
                <button type="button" class="sample sample-button" data-pw="{{ $sample }}">
                    <span>{{ $description }}</span><span aria-hidden="true">↗</span>
                </button>
            @endforeach
        </div>
        <p class="support-note">Checks run in your browser using common passwords, English words, and patterns. Use a password manager to generate a unique password for each real account.</p>
    </aside>
</div>
@endsection

@push('scripts')
    @vite('resources/js/password-checker.js')
@endpush
