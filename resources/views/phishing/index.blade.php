@extends('layouts.app')
@section('title', 'Phishing URL Checker')

@section('content')
<h2 class="mb-3">Phishing URL Checker</h2>

<div class="alert alert-info">
    This is a basic rule-based tool. It cannot detect every phishing site and cannot guarantee a URL is safe.
    The URL is never visited or sent to any external service. Use fictional test URLs.
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="POST" action="{{ route('phishing.check') }}">
            @csrf
            <label for="url" class="form-label">Enter a URL</label>
            <div class="input-group">
                <input type="text" name="url" id="url"
                       class="form-control @error('url') is-invalid @enderror"
                       placeholder="http://secure-login.example.test/verify-account"
                       value="{{ old('url') }}">
                <button class="btn btn-primary">Analyse</button>
                @error('url') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </form>
    </div>
</div>

@if ($result)
<div class="card shadow-sm border-{{ $result['class'] }}">
    <div class="card-header bg-{{ $result['class'] }} {{ $result['class'] === 'warning' ? 'text-dark' : 'text-white' }}">
        Result: <strong>{{ $result['level'] }}</strong> (score {{ $result['score'] }})
    </div>
    <div class="card-body">
        <p class="text-break"><strong>URL:</strong> {{ $result['url'] }}</p>
        <h6>Why this result?</h6>
        <ul>
            @foreach ($result['reasons'] as $r) <li>{{ $r }}</li> @endforeach
        </ul>
        <h6>Safety recommendations</h6>
        <ul class="mb-0">
            @foreach ($result['recommendations'] as $r) <li>{{ $r }}</li> @endforeach
        </ul>
    </div>
</div>
@endif
@endsection