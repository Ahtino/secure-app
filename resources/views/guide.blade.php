@extends('layouts.app')
@section('title', 'Guide')

@section('content')
<header class="page-intro">
    <span class="tool-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-2z"/><path d="M8 7h6M8 11h6"/></svg>
    </span>
    <h1>How to use CyberShield</h1>
    <p>A 10-minute walkthrough. Every step uses fictional or harmless data, and you do not need any virus file.</p>
</header>

<div class="panel-stack">
    <section class="panel">
        <h2>Demo walkthrough</h2>
        <ol class="content-list">
            <li><strong>Check a link.</strong> Open <a href="{{ route('phishing.index') }}">Check links</a>, click a sample URL, then press Analyze. Read the checks and reasons.</li>
            <li><strong>See a fake login.</strong> On that page open the fake-login demo, press <em>Log in to verify</em>, and read why it was phishing.</li>
            <li><strong>Scan a file.</strong> Open <a href="{{ route('files.index') }}">Files</a> and press <em>Double extension (invoice.pdf.exe)</em>. No upload is needed.</li>
            <li><strong>See the antivirus work.</strong> On the same page press <em>EICAR antivirus test</em>. ClamAV must be online (see below).</li>
            <li><strong>Check a password.</strong> Open <a href="{{ route('password.index') }}">Passwords</a> and type <code>abc</code>, then a long passphrase. Nothing leaves your browser.</li>
            <li><strong>Try a lockout.</strong> Open <a href="{{ route('login') }}">Login demo</a> and enter wrong passwords until it locks.</li>
            <li><strong>Analyze a scam message.</strong> Open <a href="{{ route('messages.index') }}">Messages</a>, press an example, then Analyze.</li>
            <li><strong>Check a QR code.</strong> Open <a href="{{ route('qr.index') }}">QR codes</a> and press <em>Suspicious URL</em>. The sample code is made in your browser.</li>
            <li><strong>Learn.</strong> Read <a href="{{ route('malware.index') }}">Malware</a> and <a href="{{ route('awareness.index') }}">Learn</a>, then look at the Overview for your scan history.</li>
        </ol>
    </section>

    <section class="panel">
        <h2>Expected results</h2>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Try this</th><th>You should see</th></tr></thead>
                <tbody>
                    <tr><td>Sample <em>Normal text file</em></td><td>Low risk</td></tr>
                    <tr><td>Sample <em>Double extension</em></td><td>High risk, "Double extension" reason</td></tr>
                    <tr><td>Sample <em>Wrong type (photo.png)</em></td><td>Medium risk, type mismatch</td></tr>
                    <tr><td>Sample <em>EICAR</em> with ClamAV online</td><td>ClamAV INFECTED, High risk</td></tr>
                    <tr><td>Any file scan with ClamAV offline</td><td>"Antivirus scan unavailable" warning</td></tr>
                    <tr><td>Message <em>Password request</em></td><td>Medium or High risk, phrases highlighted</td></tr>
                    <tr><td>QR sample <em>Suspicious URL</em></td><td>Warning signs listed, link never opened</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" id="clamav">
        <h2>Turning on the antivirus (ClamAV)</h2>
        <p>The app works without it, but the antivirus check needs ClamAV running on your computer. The File scanner page shows whether it is online.</p>
        <ol class="content-list">
            <li>Install <strong>Docker Desktop</strong> for Windows, restart the PC if it asks, and open Docker Desktop once.</li>
            <li>In the project folder run: <code>docker compose -f docker-compose.clamav.yml up -d</code></li>
            <li>Wait 3 to 10 minutes while it downloads virus definitions. Check with <code>docker logs cybershield-clamav</code>. It is ready when you see "socket found, clamd started".</li>
            <li>Reload the Files page. It should say <strong>ClamAV antivirus: online</strong>.</li>
        </ol>
        <p class="support-note">ClamAV only listens on 127.0.0.1, so nothing outside your computer can reach it. In Docker Desktop settings you can enable "Start Docker Desktop when you sign in", and the container then restarts by itself.</p>
    </section>

    <section class="panel">
        <h2>Important notes</h2>
        <ul class="content-list">
            <li>All demos are simulations. No real malware, phishing site or password collection exists in this project.</li>
            <li>A low risk score or a clean antivirus result never guarantees that something is safe.</li>
            <li>Windows Defender may react to the EICAR test pattern. The built-in sample is only sent to ClamAV in memory, so it normally does not trigger Defender.</li>
        </ul>
    </section>
</div>
@endsection
