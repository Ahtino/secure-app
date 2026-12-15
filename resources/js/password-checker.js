const maxSampleLength = 128;

const ratings = [
    { label: 'Very weak', color: 'bg-danger' },
    { label: 'Weak', color: 'bg-danger' },
    { label: 'Fair', color: 'bg-warning' },
    { label: 'Strong', color: 'bg-success' },
    { label: 'Very strong', color: 'bg-success' },
];

const password = document.getElementById('pw');
const toggle = document.getElementById('toggle');
const bar = document.getElementById('strengthBar');
const label = document.getElementById('label');
const warning = document.getElementById('warning');
const tips = document.getElementById('tips');
let pendingCheck;
let estimatorPromise;

function showRating(rating, width, message = '', suggestions = []) {
    label.textContent = rating.label;
    bar.className = ['progress-bar', rating.color].filter(Boolean).join(' ');
    bar.style.width = width + '%';
    warning.textContent = message;
    warning.hidden = message === '';
    tips.replaceChildren();
    tips.hidden = suggestions.length === 0;

    for (const suggestion of suggestions) {
        const item = document.createElement('li');
        item.textContent = suggestion;
        tips.append(item);
    }
}

async function render() {
    const sample = password.value;

    if (sample === '') {
        showRating({ label: '–' }, 0);
        return;
    }

    if (sample.length > maxSampleLength) {
        showRating({ label: 'Sample too long to estimate' }, 0);
        return;
    }

    showRating({ label: 'Checking sample…' }, 0);
    estimatorPromise ??= Promise.all([
        import('@zxcvbn-ts/core'),
        import('@zxcvbn-ts/language-common'),
        import('@zxcvbn-ts/language-en'),
    ]).then(([core, common, english]) => new core.ZxcvbnFactory({
        dictionary: { ...common.dictionary, ...english.dictionary },
        graphs: common.adjacencyGraphs,
        translations: english.translations,
        maxLength: maxSampleLength,
    }));

    try {
        const estimator = await estimatorPromise;

        if (sample === password.value) {
            const { score, feedback } = estimator.check(sample);
            showRating(ratings[score], (score + 1) * 20, feedback.warning ?? '', feedback.suggestions);
        }
    } catch {
        if (sample === password.value) {
            showRating({ label: 'Checker unavailable' }, 0, 'Reload the page to try again.');
        }
    }
}

function setPasswordVisible(visible) {
    password.type = visible ? 'text' : 'password';
    toggle.textContent = visible ? 'Hide' : 'Show';
}

password.addEventListener('input', () => {
    clearTimeout(pendingCheck);
    pendingCheck = setTimeout(render, 150);
});

toggle.addEventListener('click', () => setPasswordVisible(password.type === 'password'));

document.querySelectorAll('.sample').forEach(button => {
    button.addEventListener('click', () => {
        clearTimeout(pendingCheck);
        password.value = button.dataset.pw;
        setPasswordVisible(false);
        render();
    });
});

render();
