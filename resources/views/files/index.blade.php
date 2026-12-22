@extends('layouts.app')
@section('title', 'File scanner')

@section('content')
<header class="page-intro">
    <span class="tool-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/></svg>
    </span>
    <h1>File scanner</h1>
    <p>Attackers disguise dangerous files as invoices, documents, photos or apps. Upload a harmless test file to see the warning signs.</p>
</header>

<div class="tool-layout">
    <div class="panel-stack">
        <section class="panel">
            @if ($avOnline)
                <p class="notice notice-info" role="status"><strong>ClamAV antivirus: online.</strong> Files will get a full antivirus check.</p>
            @else
                <p class="notice notice-warning" role="status">
                    <strong>ClamAV antivirus: offline.</strong> Basic analysis still works. For the antivirus check, start ClamAV (see the <a href="{{ route('guide') }}#clamav">Guide</a>).
                </p>
            @endif
            <p class="notice notice-info">
                Downloading a file does not automatically infect a device. The risk depends on the file, software weaknesses and whether you open or run it.
                Uploaded files are never executed, previewed, extracted or kept.
            </p>
            <form class="stacked-form" method="POST" action="{{ route('files.scan') }}" enctype="multipart/form-data" data-loading="Scanning...">
                @csrf
                <div>
                    <label for="file">Choose a file (max 10 MB)</label>
                    <input id="file" type="file" name="file" required @error('file') aria-invalid="true" aria-describedby="file-error" @enderror>
                    @error('file')
                        <p class="field-error" id="file-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="button button-primary">Analyze file <span aria-hidden="true">→</span></button>
            </form>

            <h2 style="margin-top:1.4rem">No file? Try a built-in sample</h2>
            <p class="support-note" style="border:0;margin:.2rem 0 0;padding:0">One click. Nothing is uploaded or saved. The samples only exist in memory and are harmless.</p>
            <form method="POST" action="{{ route('files.sample') }}">
                @csrf
                <div class="chip-row">
                    @foreach ($samples as $key => $label)
                        <button type="submit" name="sample" value="{{ $key }}" class="sample-button"><span>{{ $label }}</span><span aria-hidden="true">↗</span></button>
                    @endforeach
                </div>
            </form>
        </section>

        @if ($result)
            <section class="panel result-panel" data-tone="{{ $result['class'] }}" aria-labelledby="file-result">
                <h2 id="file-result">Overall risk: <span class="pill pill-{{ $result['class'] }}">{{ $result['level'] }}</span> <small>({{ $result['score'] }}/100)</small></h2>
                <div class="score-track" aria-hidden="true"><div class="score-fill bg-{{ $result['class'] }}" style="width: {{ $result['score'] }}%"></div></div>

                @isset($sampleNote)
                    <p class="notice notice-info"><strong>Sample:</strong> {{ $sampleNote }}</p>
                @endisset

                @if ($result['av_unavailable'])
                    <p class="notice notice-warning" role="status">
                        <strong>Antivirus scan unavailable.</strong> ClamAV could not be reached, so only basic analysis was done.
                        This does not mean the file passed an antivirus scan.
                    </p>
                @endif

                <dl class="facts">
                    <dt>File name</dt><dd>{{ $result['name'] }}</dd>
                    <dt>File size</dt><dd>{{ number_format($result['size'] / 1024, 2) }} KB</dd>
                    <dt>File type</dt><dd>.{{ $result['extension'] }}</dd>
                    <dt>Reported MIME</dt><dd>{{ $result['reported_mime'] }} (from the browser)</dd>
                    <dt>Detected MIME</dt><dd>{{ $result['detected_mime'] }} (from the content)</dd>
                    <dt>SHA-256</dt><dd><code>{{ $result['sha256'] }}</code></dd>
                    <dt>Basic analysis</dt><dd><span class="pill pill-{{ ['High' => 'danger', 'Medium' => 'warning', 'Low' => 'success'][$result['basic_level']] }}">{{ $result['basic_level'] }}</span></dd>
                    <dt>ClamAV</dt>
                    <dd>
                        @php $av = $result['antivirus']; @endphp
                        <span class="pill pill-{{ ['clean' => 'success', 'infected' => 'danger', 'unavailable' => 'secondary'][$av['status']] }}">{{ strtoupper($av['status']) }}</span>
                        {{ $av['message'] }}
                        @if (! empty($av['signature']))
                            <br><strong>Detection:</strong> {{ $av['signature'] }}
                        @endif
                    </dd>
                </dl>

                <h2 style="margin-top:1.2rem">Reasons</h2>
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
            <h2>Recommended actions</h2>
            <ul class="content-list">
                @foreach ($result['recommendations'] as $recommendation)
                    <li>{{ $recommendation }}</li>
                @endforeach
            </ul>
        @else
            <h2>How to test</h2>
            <ol class="content-list">
                <li>Press one of the sample buttons on the left, or choose your own harmless file.</li>
                <li>Read the overall risk, the reasons and the recommended actions.</li>
                <li>Try the EICAR sample to see the antivirus detect a test threat (needs ClamAV running).</li>
            </ol>
        @endif
        <h2 style="margin-top:1.2rem">What the results mean</h2>
        <ul class="content-list">
            <li><strong>Basic analysis:</strong> name, extension, real content type and hash. Warning signs, not proof.</li>
            <li><strong>ClamAV infected:</strong> a known signature matched.</li>
            <li><strong>ClamAV clean:</strong> no known signature matched. This is not a guarantee of safety.</li>
            <li><strong>ClamAV unavailable:</strong> no antivirus check happened.</li>
        </ul>
        <p class="support-note">Related: <a href="{{ route('malware.index') }}">how Trojans disguise themselves</a>.</p>
    </aside>
</div>
@endsection
