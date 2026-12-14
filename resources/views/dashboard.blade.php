@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="hero p-5 mb-4">
    <h1 class="fw-bold">Welcome to {{ config('app.name') }}</h1>
    <p class="lead mb-0">
        A small educational web app that demonstrates how to spot phishing links,
        create strong passwords, and protect logins from brute-force attacks.
    </p>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card feature-card h-100 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Phishing URL Checker</h5>
                <p class="card-text">Analyse a URL for suspicious characteristics before you visit it.</p>
                <a href="{{ route('phishing.index') }}" class="btn btn-primary">Open</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card feature-card h-100 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Password Strength Checker</h5>
                <p class="card-text">See instantly how strong a password is and how to improve it.</p>
                <a href="{{ route('password.index') }}" class="btn btn-primary">Open</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card feature-card h-100 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Brute-Force Protection</h5>
                <p class="card-text">Try a demo login that locks after 5 failed attempts.</p>
                <a href="{{ route('login') }}" class="btn btn-primary">Open</a>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold">Security Tips</div>
    <ul class="list-group list-group-flush">
        @foreach ($tips as $tip)
            <li class="list-group-item">{{ $tip }}</li>
        @endforeach
    </ul>
</div>
@endsection