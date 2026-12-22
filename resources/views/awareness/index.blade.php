@extends('layouts.app')
@section('title', 'Attack awareness')

@section('content')
@php
    $topics = [
        ['Phishing through links', 'phishing.index', 'Open the link checker',
            'Attackers send fake website links by email, Telegram, Messenger, SMS or social media. The links lead to pages that look like a trusted site and ask for your username, password or other personal data.',
            ['Urgent or scary message ("account suspended")', 'Lookalike or strange domain name', 'No HTTPS, an IP address, or a very long link', 'A link hidden behind a URL shortener'],
            ['Type the address yourself or use a bookmark', 'Check the full domain before you log in', 'Use multi-factor authentication and a password manager']],
        ['Malicious file attachments', 'files.index', 'Open the file scanner',
            'Dangerous files are disguised as invoices, documents, photos or apps and sent through chat apps, email or file-sharing sites. Examples: executables, scripts, disguised PDF or Office files, ZIP and RAR archives, APK files, and double extensions such as invoice.pdf.exe.',
            ['Double or unusual file extension', 'Content does not match the file name', 'Unexpected file from someone you barely know', 'Macro-enabled Office documents'],
            ['Do not open unexpected files', 'Show file extensions in your system', 'Scan with antivirus and verify with the sender']],
        ['Malware and Trojan attacks', 'malware.index', 'Open the Trojan lesson',
            'Malware harms devices or steals data. A Trojan pretends to be useful software so the victim installs it. Downloading alone does not infect a device. Opening or running the file does.',
            ['"Free" cracked software or game cheats', 'Fake updates and APK files outside official stores', 'A program asking for admin rights for no reason'],
            ['Install only from official sources', 'Keep software and antivirus updated', 'Back up files offline']],
        ['Password attacks', 'login', 'Try the login demo',
            'Brute force tries many combinations. A dictionary attack tries common passwords. Password spraying tries a few common passwords against many accounts. Credential stuffing reuses passwords leaked from other sites. Weak passwords fall first.',
            ['Short, simple or common passwords', 'The same password on many sites', 'Many failed login attempts in a row'],
            ['Use long unique passphrases', 'Turn on multi-factor authentication', 'Use lockout and rate limiting in systems you build']],
        ['Social engineering and impersonation', 'messages.index', 'Open the message analyzer',
            'Attackers manipulate people instead of computers. They pretend to be friends, family, bank staff, support or administrators to get passwords, codes, money or clicks.',
            ['Urgency, fear or threats', 'Requests for passwords or verification codes', 'Fake prizes or rewards', 'Requests to transfer money or keep a secret'],
            ['Pause and verify through another channel', 'Never share codes or passwords', 'Report and block the sender']],
        ['QR code phishing (quishing)', 'qr.index', 'Open the QR checker',
            'A QR code can hide a link to a fake website. Attackers place codes in emails, posters, menus, payment requests and social media.',
            ['A QR sticker placed over an original code', 'A QR code in an unexpected email', 'The link opens a login or payment page'],
            ['Preview the URL before opening it', 'Do not scan unknown QR codes', 'Check the domain like any other link']],
    ];
@endphp

<header class="page-intro">
    <span class="tool-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 2 8l10 5 10-5zM6 10.5V15c0 1.5 3 3 6 3s6-1.5 6-3v-4.5"/></svg>
    </span>
    <h1>Attack awareness</h1>
    <p>The six attack types covered by CyberShield, how to spot them and how to protect yourself.</p>
</header>

@foreach ($topics as $index => [$title, $route, $cta, $what, $signs, $protect])
    <details class="topic" @if ($index === 0) open @endif>
        <summary>{{ $index + 1 }}. {{ $title }}</summary>
        <div class="topic-body">
            <p>{{ $what }}</p>
            <div class="topic-columns">
                <div>
                    <h3>Warning signs</h3>
                    <ul class="content-list">@foreach ($signs as $sign)<li>{{ $sign }}</li>@endforeach</ul>
                </div>
                <div>
                    <h3>How to protect yourself</h3>
                    <ul class="content-list">@foreach ($protect as $tip)<li>{{ $tip }}</li>@endforeach</ul>
                </div>
            </div>
            <p style="margin-top:1rem"><a class="button button-secondary" href="{{ route($route) }}">{{ $cta }} <span aria-hidden="true">→</span></a></p>
        </div>
    </details>
@endforeach

<section class="panel" style="margin-top:1rem">
    <h2>Quick prevention checklist</h2>
    <ul class="content-list">
        <li>Stop and think before you click, download or reply.</li>
        <li>Verify unexpected requests through a trusted, separate channel.</li>
        <li>Use unique long passwords and multi-factor authentication.</li>
        <li>Keep your system, browser and apps updated.</li>
        <li>Report suspicious messages and files.</li>
    </ul>
</section>
@endsection
