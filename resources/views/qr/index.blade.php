@extends('layouts.app')
@section('title', 'QR checker')

@section('content')
<header class="page-intro">
    <span class="tool-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v.01M14 20v.01M20 20v.01"/></svg>
    </span>
    <h1>QR code checker</h1>
    <p>QR phishing ("quishing") hides a fake website behind a QR code on emails, posters, menus and payment requests.</p>
</header>

<div class="tool-layout">
    <div class="panel-stack">
        <section class="panel">
            <p class="notice notice-info">
                The QR image is decoded inside your browser and is never uploaded. Only the text found in the code is checked.
                The destination is never opened.
            </p>
            <label for="qrFile">Upload a QR code image</label>
            <input type="file" id="qrFile" accept="image/png,image/jpeg,image/gif,image/webp">
            <p class="support-note">Or use a safe sample that is generated in your browser:</p>
            <div class="chip-row">
                <button type="button" class="sample-button sample" data-url="https://example.test/menu"><span>Normal-looking URL</span><span aria-hidden="true">↗</span></button>
                <button type="button" class="sample-button sample" data-url="http://examp1ebank-secure-login.verify-account.example.test/signin?user=1"><span>Suspicious URL</span><span aria-hidden="true">↗</span></button>
            </div>
            <div id="sampleBox" hidden style="margin-top:1rem;text-align:center">
                <div id="sampleQr" style="display:inline-block;padding:.6rem;background:#fff;border-radius:.5rem"></div>
                <p class="support-note" style="border:0;margin-top:.4rem">Sample QR code (fictional)</p>
            </div>
            <canvas id="qrCanvas" hidden></canvas>
        </section>
    </div>

    <aside class="panel support-panel" id="resultBox" aria-live="polite">
        <h2>Result</h2>
        <p>Upload a QR code image or pick a sample to see its destination.</p>
    </aside>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    const resultBox = document.getElementById('resultBox');
    const canvas = document.getElementById('qrCanvas');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    // Decoded QR text is untrusted, so everything below uses textContent only.
    function el(tag, text, className) {
        const node = document.createElement(tag);
        if (text !== undefined) { node.textContent = text; }
        if (className) { node.className = className; }
        return node;
    }

    function list(items) {
        const ul = el('ul', undefined, 'content-list');
        items.forEach((item) => ul.appendChild(el('li', item)));
        return ul;
    }

    function show(...nodes) {
        resultBox.replaceChildren(el('h2', 'Result'), ...nodes);
    }

    function showNotice(text, kind) {
        show(el('p', text, 'notice notice-' + kind));
    }

    async function analyze(content) {
        show(el('p', 'Checking the destination...'));
        try {
            const response = await fetch('{{ route('qr.analyze') }}', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                body: JSON.stringify({content}),
            });
            if (!response.ok) { throw new Error('Server error ' + response.status); }
            const data = await response.json();

            if (!data.is_url) {
                show(el('p', 'Decoded content:'), el('p', data.content, 'hostname'), el('p', data.message, 'notice notice-warning'));
                return;
            }

            show(
                el('p', 'Destination (not opened):'),
                el('p', data.url, 'hostname'),
                el('p', data.level, 'pill pill-' + data.tone),
                el('h2', 'Why'), list(data.reasons),
                el('h2', 'Safety recommendations'), list(data.recommendations),
            );
        } catch (error) {
            showNotice('Could not check the destination. Please try again.', 'danger');
        }
    }

    function decode(context, width, height) {
        const image = context.getImageData(0, 0, width, height);
        const code = jsQR(image.data, image.width, image.height);
        if (!code || !code.data) {
            showNotice('No QR code could be read from this image. Try a clearer, larger picture.', 'warning');
            return;
        }
        analyze(code.data);
    }

    document.getElementById('qrFile').addEventListener('change', (event) => {
        const file = event.target.files[0];
        if (!file) { return; }
        if (!file.type.startsWith('image/')) { showNotice('Please choose an image file (PNG, JPG, GIF or WebP).', 'danger'); return; }
        if (file.size > 5 * 1024 * 1024) { showNotice('The image is too large (limit 5 MB).', 'danger'); return; }

        const url = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => {
            const scale = Math.min(1, 1000 / Math.max(image.width, image.height));
            canvas.width = Math.round(image.width * scale);
            canvas.height = Math.round(image.height * scale);
            const context = canvas.getContext('2d', {willReadFrequently: true});
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            URL.revokeObjectURL(url);
            decode(context, canvas.width, canvas.height);
        };
        image.onerror = () => showNotice('This file is not a valid image.', 'danger');
        image.src = url;
    });

    document.querySelectorAll('.sample').forEach((button) => button.addEventListener('click', () => {
        const box = document.getElementById('sampleQr');
        box.replaceChildren();
        document.getElementById('sampleBox').hidden = false;
        new QRCode(box, {text: button.dataset.url, width: 220, height: 220, correctLevel: QRCode.CorrectLevel.M});

        setTimeout(() => {
            const source = box.querySelector('canvas');
            if (!source) { showNotice('Could not build the sample QR code.', 'danger'); return; }
            const padded = document.createElement('canvas');
            padded.width = source.width + 40;
            padded.height = source.height + 40;
            const context = padded.getContext('2d', {willReadFrequently: true});
            context.fillStyle = '#fff';
            context.fillRect(0, 0, padded.width, padded.height);
            context.drawImage(source, 20, 20);
            decode(context, padded.width, padded.height);
        }, 100);
    }));
</script>
@endpush
