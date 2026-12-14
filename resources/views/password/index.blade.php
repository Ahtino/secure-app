@extends('layouts.app')
@section('title', 'Password Strength Checker')

@section('content')
<h2 class="mb-3">Password Strength Checker</h2>

<div class="alert alert-info">
    Your password is checked <strong>inside your browser only</strong>. It is never stored or sent anywhere.
    The score is an educational estimate, not a guarantee of security.
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <label for="pw" class="form-label">Password</label>
                <div class="input-group mb-3">
                    <input type="password" id="pw" class="form-control" autocomplete="off" placeholder="Type a sample password">
                    <button type="button" class="btn btn-outline-secondary" id="toggle">Show</button>
                </div>

                <div class="progress mb-2"><div id="strengthBar" class="progress-bar" style="width:0%"></div></div>
                <p class="fw-bold mb-3">Strength: <span id="label">-</span></p>

                <h6>Why this rating?</h6>
                <ul id="reasons" class="small"></ul>

                <h6>Suggestions</h6>
                <ul id="tips" class="small mb-0"></ul>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Try sample passwords</div>
            <div class="card-body d-grid gap-2">
                <button class="btn btn-outline-danger sample" data-pw="abc">abc (very short)</button>
                <button class="btn btn-outline-danger sample" data-pw="12345678">12345678 (only numbers)</button>
                <button class="btn btn-outline-warning sample" data-pw="password">password (common)</button>
                <button class="btn btn-outline-warning sample" data-pw="Summer2024">Summer2024 (mixed, predictable)</button>
                <button class="btn btn-outline-success sample" data-pw="blue-tiger-jumps-over-7-lamps!">blue-tiger-jumps-over-7-lamps! (passphrase)</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const common = ['password','123456','12345678','123456789','qwerty','abc123','letmein','admin','welcome','iloveyou','111111','password1','qwerty123'];
const pw = document.getElementById('pw');
const bar = document.getElementById('strengthBar');

function analyse(p) {
    const reasons = [], tips = [];
    let score = 0;

    if (p.length === 0) return {label:'-', pct:0, cls:'', reasons:[], tips:[]};

    // Length
    if (p.length >= 16) { score += 3; reasons.push('Long password (16+ characters): very good.'); }
    else if (p.length >= 12) { score += 2; reasons.push('Good length (12+ characters).'); }
    else if (p.length >= 8) { score += 1; reasons.push('Acceptable length, but longer is better.'); tips.push('Use 12 or more characters.'); }
    else { reasons.push('Too short (under 8 characters).'); tips.push('Use at least 12 characters, ideally a passphrase.'); }

    // Character types
    const hasLower = /[a-z]/.test(p), hasUpper = /[A-Z]/.test(p),
          hasNum = /[0-9]/.test(p),   hasSpec = /[^A-Za-z0-9]/.test(p);
    const types = [hasLower, hasUpper, hasNum, hasSpec].filter(Boolean).length;
    score += types - 1;
    reasons.push('Uses ' + types + ' of 4 character types.');
    if (!hasUpper) tips.push('Add uppercase letters.');
    if (!hasLower) tips.push('Add lowercase letters.');
    if (!hasNum)   tips.push('Add numbers.');
    if (!hasSpec)  tips.push('Add special characters (e.g. ! - _ ?).');

    // Common / predictable patterns
    const lower = p.toLowerCase();
    let penalised = false;
    if (common.some(c => lower === c || lower.replace(/[0-9!]+$/,'') === c)) {
        score = Math.min(score, 1); penalised = true;
        reasons.push('Matches a very common password.');
    }
    if (/(.)\1{2,}/.test(p)) { score -= 1; penalised = true; reasons.push('Contains repeated characters (e.g. aaa).'); }
    if (/(0123|1234|2345|3456|4567|5678|6789|abcd|qwer)/i.test(p)) { score -= 1; penalised = true; reasons.push('Contains an easy sequence (e.g. 1234, abcd).'); }
    if (/^[A-Za-z]+[0-9]{1,4}$/.test(p) && p.length < 14) { score -= 1; penalised = true; reasons.push('Looks like a word followed by numbers, a very common pattern.'); }
    if (penalised) tips.push('Avoid common words, sequences, and predictable patterns.');

    if (p.length < 12) tips.push('A long, unique passphrase of random words is easier to remember and stronger.');

    // Classification
    let label, cls, pct;
    if (score <= 2)      { label = 'Weak';   cls = 'bg-danger';  pct = 33; }
    else if (score <= 4) { label = 'Medium'; cls = 'bg-warning'; pct = 66; }
    else                 { label = 'Strong'; cls = 'bg-success'; pct = 100; }
    return {label, pct, cls, reasons, tips};
}

function render() {
    const r = analyse(pw.value);
    bar.className = 'progress-bar ' + r.cls;
    bar.style.width = r.pct + '%';
    document.getElementById('label').textContent = r.label;
    // textContent used (not innerHTML) to avoid XSS
    const fill = (id, items) => {
        const ul = document.getElementById(id); ul.innerHTML = '';
        items.forEach(t => { const li = document.createElement('li'); li.textContent = t; ul.appendChild(li); });
    };
    fill('reasons', r.reasons);
    fill('tips', [...new Set(r.tips)]);
}

pw.addEventListener('input', render);
document.getElementById('toggle').addEventListener('click', function () {
    const hidden = pw.type === 'password';
    pw.type = hidden ? 'text' : 'password';
    this.textContent = hidden ? 'Hide' : 'Show';
});
document.querySelectorAll('.sample').forEach(b => b.addEventListener('click', () => {
    pw.value = b.dataset.pw; pw.type = 'text';
    document.getElementById('toggle').textContent = 'Hide'; render();
}));
render();
</script>
@endpush