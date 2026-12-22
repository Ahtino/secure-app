@extends('layouts.app')
@section('title', 'Link checker')

@section('content')
<header class="page-intro">
    <span class="tool-icon icon-link" aria-hidden="true"></span>
    <h1>Link checker</h1>
    <p>Check a URL for visible warning signs before visiting it.</p>
</header>

<div class="tool-layout">
    <div class="panel-stack">
        <section class="panel">
            <form method="POST" action="{{ route('phishing.check') }}">
                @csrf
                <label for="url">URL to check</label>
                <div class="field-row field-row-wrap">
                    <input type="text" name="url" id="url" inputmode="url" autocomplete="off" spellcheck="false"
                           placeholder="https://example.test/" value="{{ old('url', $result['url'] ?? '') }}"
                           maxlength="2048" required @error('url') aria-invalid="true" aria-describedby="url-error" @enderror>
                    <button class="button button-primary" type="submit">Check link <span aria-hidden="true">→</span></button>
                </div>
                @error('url')
                    <p class="field-error" id="url-error" role="alert">{{ $message }}</p>
                @enderror
            </form>
        </section>

        @if ($result)
            <section class="panel result-panel" data-tone="{{ $result['class'] }}" aria-labelledby="result-title">
                <h2 id="result-title">{{ $result['level'] }}</h2>
                <p class="hostname"><strong>Destination hostname:</strong> <bdi dir="ltr">{{ $result['host'] }}</bdi></p>
                <ul class="content-list">
                    @foreach ($result['reasons'] as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    <aside class="panel support-panel">
        @if ($result)
            <h2>Before you open it</h2>
            <ul class="content-list">
                @foreach ($result['recommendations'] as $recommendation)
                    <li>{{ $recommendation }}</li>
                @endforeach
            </ul>
        @else
            <h2>Try an example</h2>
            <form class="sample-list" method="POST" action="{{ route('phishing.check') }}">
                @csrf
                <button class="sample-button" name="url" value="https://example.test/">
                    <span>Ordinary URL</span><span aria-hidden="true">↗</span>
                </button>
                <button class="sample-button" name="url" value="http://192.0.2.1/verify-account">
                    <span>URL with warning signs</span><span aria-hidden="true">↗</span>
                </button>
            </form>
        @endif
        <p class="support-note">
            <a href="{{ route('phishing.demo') }}">See how a fake login page tricks people</a>
            (local simulation, nothing is collected).
        </p>
        <p class="support-note">The checker reads the URL text without opening it. It cannot verify the site or its redirects. Use fictional links without private tokens.</p>
    </aside>
</div>
@endsection
