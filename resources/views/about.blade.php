@extends('layouts.app')
@section('title', 'About')

@section('content')
<header class="page-intro">
    <h1>About CyberShield</h1>
    <p>A university Computer Security project that teaches common attacks through safe, local demonstrations.</p>
</header>

<div class="tool-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
    <section class="panel">
        <h2>Purpose</h2>
        <p>CyberShield explains how attacks work, demonstrates them on fictional data, and offers basic tools to spot suspicious links, files, messages and QR codes.
            It covers phishing links, malicious file attachments, malware and Trojans, password attacks, social engineering and QR code phishing.</p>
    </section>
    <section class="panel">
        <h2>Technology</h2>
        <ul class="content-list">
            <li>Laravel and PHP (controllers, services, validation)</li>
            <li>MySQL for scan history</li>
            <li>Blade templates and JavaScript</li>
            <li>ClamAV antivirus running locally in Docker</li>
            <li>jsQR to decode QR codes in the browser</li>
        </ul>
    </section>
    <section class="panel">
        <h2>Security design</h2>
        <ul class="content-list">
            <li>CSRF protection, server-side validation, escaped output</li>
            <li>Rate limiting on scanning routes and the login demo</li>
            <li>Uploaded files are never executed, previewed, extracted or kept</li>
            <li>URLs are only analyzed as text and never opened</li>
            <li>Typed passwords never leave your browser</li>
            <li>Message text is not saved, only the result</li>
            <li>ClamAV listens on localhost only</li>
        </ul>
    </section>
    <section class="panel">
        <h2>Limitations</h2>
        <ul class="content-list">
            <li>Detection is rule-based and cannot catch every threat.</li>
            <li>A low result or a clean scan never guarantees safety.</li>
            <li>Antivirus finds only known signatures.</li>
            <li>The demos are simulations, not real attacks.</li>
        </ul>
    </section>
</div>
@endsection
