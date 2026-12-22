@extends('layouts.app')
@section('title', 'Fake login demo')

@section('content')
<header class="page-intro">
    <span class="tool-icon icon-link" aria-hidden="true"></span>
    <h1>Fake login page demo</h1>
    <p>See how a phishing page imitates a trusted website. This is a local-only simulation with a fictional bank.</p>
</header>

<p class="notice notice-warning" role="note">
    <strong>Simulation only.</strong> "ExampleBank" is fictional. The form below has no server connection and its fields have no names,
    so nothing you type is stored, logged or sent anywhere. Do not type a real password.
</p>

<div class="tool-layout">
    <section id="browser">
        <div class="fake-browser">
            <div class="fake-bar">
                <span data-flag>http://</span><span data-flag>examp1ebank-secure-login.verify-account</span>.example.test/signin
            </div>
            <div class="fake-page">
                <div class="fake-brand" data-flag>ExampleBank</div>
                <div class="fake-alert" data-flag>
                    <strong>Security alert:</strong> unusual activity detected. Verify your account within 24 hours or it will be suspended.
                </div>
                <form id="fakeForm" class="stacked-form" autocomplete="off" novalidate>
                    <div>
                        <label for="fakeUser">Customer ID</label>
                        <input type="text" id="fakeUser" placeholder="Fictional test ID">
                    </div>
                    <div>
                        <label for="fakePass">Password</label>
                        <input type="password" id="fakePass" placeholder="Do not use a real password">
                    </div>
                    <button type="submit" class="button button-primary" data-flag>Log in to verify</button>
                </form>
            </div>
        </div>
        <div class="toggle-row">
            <input type="checkbox" id="flagToggle">
            <label for="flagToggle">Highlight the red flags</label>
        </div>
    </section>

    <aside class="panel support-panel">
        <div id="before">
            <h2>Your task</h2>
            <p>Imagine this page came from a Telegram message saying "Your account is locked, click here".
                Look at the address bar and the page, then press <strong>Log in to verify</strong> to see what a real attack would do.</p>
        </div>

        <div id="after" hidden>
            <h2>In a real attack, you would be phished</h2>
            <p>The attacker would now hold your login. These clues gave it away:</p>
            <ol class="content-list">
                <li><strong>No HTTPS.</strong> The address starts with <code>http://</code>.</li>
                <li><strong>Lookalike domain.</strong> <code>examp1ebank</code> uses the number 1 instead of the letter l, and the real domain is <code>example.test</code>.</li>
                <li><strong>Copied branding.</strong> Logos and colors are easy to copy, so looks prove nothing.</li>
                <li><strong>Fear and urgency.</strong> "Within 24 hours or it will be suspended" is meant to stop you thinking.</li>
                <li><strong>Credential request.</strong> You were asked to log in from a link someone sent you.</li>
            </ol>
            <h2 style="margin-top:1rem">How to stay safe</h2>
            <ul class="content-list">
                <li>Type the bank's address yourself or use a saved bookmark.</li>
                <li>Check the full domain, not just how the page looks.</li>
                <li>Use multi-factor authentication. A password manager will not autofill on a fake domain.</li>
            </ul>
            <p style="margin-top:1rem">
                <a class="button button-primary" href="{{ route('phishing.index') }}">Check a link</a>
                <button type="button" class="button button-secondary" id="again">Try again</button>
            </p>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
    const form = document.getElementById('fakeForm');
    const browser = document.getElementById('browser');
    const toggle = document.getElementById('flagToggle');
    const before = document.getElementById('before');
    const after = document.getElementById('after');

    toggle.addEventListener('change', () => browser.classList.toggle('flagged', toggle.checked));

    form.addEventListener('submit', (event) => {
        event.preventDefault();   // nothing is ever submitted
        form.reset();             // typed values are discarded immediately
        before.hidden = true;
        after.hidden = false;
        toggle.checked = true;
        browser.classList.add('flagged');
    });

    document.getElementById('again').addEventListener('click', () => {
        after.hidden = true;
        before.hidden = false;
        toggle.checked = false;
        browser.classList.remove('flagged');
    });
</script>
@endpush
