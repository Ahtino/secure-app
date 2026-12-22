@extends('layouts.app')
@section('title', 'Message analyzer')

@section('content')
<header class="page-intro">
    <span class="tool-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12z"/></svg>
    </span>
    <h1>Message analyzer</h1>
    <p>Social engineering tricks people into sharing secrets, clicking links or sending money. Paste a message to see common warning signs.</p>
</header>

<div class="tool-layout">
    <div class="panel-stack">
        <section class="panel">
            <form class="stacked-form" method="POST" action="{{ route('messages.analyze') }}" data-loading="Analyzing...">
                @csrf
                <div>
                    <label for="message">Message text</label>
                    <textarea id="message" name="message" maxlength="5000" required placeholder="Paste a fictional or suspicious message here"
                              @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                    @error('message')
                        <p class="field-error" id="message-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="button button-primary">Analyze message <span aria-hidden="true">→</span></button>
            </form>
        </section>

        @if ($result)
            <section class="panel result-panel" data-tone="{{ $result['class'] }}" aria-labelledby="msg-result">
                <h2 id="msg-result">Risk level: <span class="pill pill-{{ $result['class'] }}">{{ $result['level'] }}</span> <small>({{ $result['score'] }}/100)</small></h2>
                <div class="score-track" aria-hidden="true"><div class="score-fill bg-{{ $result['class'] }}" style="width: {{ $result['score'] }}%"></div></div>

                @if ($result['found'])
                    <h2>Suspicious phrases detected</h2>
                    @foreach ($result['found'] as $group)
                        <p><strong>{{ $group['label'] }}</strong><br>
                            @foreach ($group['phrases'] as $phrase)
                                <span class="phrase">{{ $phrase }}</span>
                            @endforeach
                        </p>
                    @endforeach
                @endif

                @if ($result['links'])
                    <h2 style="margin-top:1rem">Links found (not opened)</h2>
                    <ul class="content-list">
                        @foreach ($result['links'] as $link)
                            <li class="hostname">{{ $link['url'] }} <span class="pill pill-{{ $link['tone'] }}">{{ $link['label'] }}</span></li>
                        @endforeach
                    </ul>
                @endif

                <h2 style="margin-top:1rem">Reasons for the warning</h2>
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
            <h2>Try an example</h2>
            <p class="support-note" style="border:0;margin:0;padding:0">Fictional messages. Click one to load it, then press Analyze.</p>
            <div class="sample-list" style="margin-top:.7rem">
                @foreach ([
                    'Normal message' => 'Hi! Are we still meeting for lunch at 12 tomorrow? Let me know.',
                    'Urgent language' => 'URGENT: Your account has been suspended. Act now or it will be closed within 24 hours.',
                    'Password request' => 'This is the IT helpdesk. Please reply with your password and the verification code we just sent you.',
                    'Fake reward and link' => 'Congratulations! You have won a free iPhone. Claim your prize here: http://bit.ly/3abcXYZ',
                    'Impersonation' => "Hi, it's me, this is my new number. I'm stuck abroad. Please send money by gift card today and don't tell anyone.",
                ] as $label => $text)
                    <button type="button" class="sample-button example" data-text="{{ $text }}">
                        <span>{{ $label }}</span><span aria-hidden="true">↗</span>
                    </button>
                @endforeach
            </div>
        @endif
        <p class="support-note">Your message is analyzed on the server but its text is not saved. This analyzer checks basic indicators and cannot identify every scam.</p>
    </aside>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.example').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('message').value = button.dataset.text;
        });
    });
</script>
@endpush
