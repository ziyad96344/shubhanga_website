/**
 * Live checks for website forms marked data-validate. Each .field can carry
 * data-check="name|phone|email|address|city|pincode|gst|message|text"; the
 * rules match app/Support/FieldRules.php, which checks again on the server.
 *
 * A field is checked when the visitor leaves it, then on every keystroke
 * once it has shown an error. Submitting checks everything and moves to the
 * first field that needs fixing. Fields inside a hidden block are skipped.
 */
const LETTERS = /^\p{L}[\p{L} .'-]*$/u;
const HAS_LETTER = /\p{L}/u;

const RULES = {
    name: (v) => (v.length < 2 ? 'Name is too short.' : !LETTERS.test(v) ? 'Use letters only, without numbers or symbols.' : ''),
    city: (v) => (v.length < 2 || !LETTERS.test(v) ? 'Enter a valid city name.' : ''),
    phone: (v) =>
        !/^[6-9]\d{9}$/.test(v)
            ? 'Enter a 10 digit mobile number starting with 6, 7, 8 or 9.'
            : /^(\d)\1{9}$/.test(v)
              ? 'Enter a real mobile number.'
              : '',
    email: (v) => (/^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(v) ? '' : 'Enter a valid email, like name@gmail.com.'),
    address: (v) =>
        v.length < 10 ? 'Add more detail: house number, street and area.' : !HAS_LETTER.test(v) ? 'Add the street or area name.' : '',
    pincode: (v) => (/^[1-9]\d{5}$/.test(v) ? '' : 'Enter a 6 digit PIN code.'),
    gst: (v) =>
        /^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z\d]Z[A-Z\d]$/.test(v) ? '' : 'Enter a valid 15 character GST number, like 36ABCDE1234F1Z5.',
    message: (v) =>
        v.length < 10 ? 'Please write a little more (at least 10 characters).' : !HAS_LETTER.test(v) ? 'Please write your message in words.' : '',
    text: (v) => (v.length < 2 ? 'This is too short.' : !HAS_LETTER.test(v) ? 'Please use words here.' : ''),
};

/** Same tidying as the server, so what is checked is what is sent. */
const TIDY = {
    phone: (v) => {
        const d = v.replace(/\D/g, '');
        return /^(91|0)\d{10}$/.test(d) ? d.slice(-10) : d;
    },
    email: (v) => v.trim().toLowerCase(),
    pincode: (v) => v.replace(/\s+/g, ''),
    gst: (v) => v.replace(/\s+/g, '').toUpperCase(),
    address: (v) => v.trim(),
    message: (v) => v.trim(),
};
const tidy = (kind, v) => (TIDY[kind] ? TIDY[kind](v) : v.trim().replace(/\s+/g, ' '));

function setup(form) {
    const fields = [...form.querySelectorAll('.field')]
        .map((wrap) => ({ wrap, input: wrap.querySelector('input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, textarea'), kind: wrap.dataset.check }))
        .filter((f) => f.input && f.input.name !== 'website' && (f.kind || f.input.required || f.input.type === 'file'));

    const hint = (wrap) => wrap.querySelector('.field-hint');

    const show = ({ wrap, input }, message) => {
        let error = wrap.querySelector('.field-error');
        if (!error && message) {
            error = document.createElement('span');
            error.className = 'field-error';
            error.id = `${input.id || input.name}-error`;
            wrap.append(error);
        }
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (hint(wrap)) hint(wrap).hidden = !!message;
        wrap.classList.toggle('has-error', !!message);
        if (message) {
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', error.id);
        } else {
            input.removeAttribute('aria-invalid');
        }
    };

    const problem = ({ input, kind }) => {
        if (input.type === 'file') {
            const file = input.files?.[0];
            if (!file) return input.required ? 'Please choose a file.' : '';
            if (!/\.(pdf|docx?)$/i.test(file.name)) return 'Upload a PDF or Word file.';
            return file.size > 5 * 1024 * 1024 ? 'The file must be under 5 MB.' : '';
        }
        const value = input.value;
        if (!value) return input.required ? (input.tagName === 'SELECT' ? 'Please choose one.' : 'Please fill in this field.') : '';
        if (input.type === 'number') {
            const n = Number(value);
            if (!Number.isInteger(n)) return 'Enter a whole number.';
            if (input.min !== '' && n < Number(input.min)) return `Enter at least ${input.min}.`;
            if (input.max !== '' && n > Number(input.max)) return `Enter at most ${input.max}.`;
        }
        if (input.maxLength > 0 && value.length > input.maxLength) return `Keep this under ${input.maxLength} characters.`;
        return kind && RULES[kind] ? RULES[kind](value) : '';
    };

    const visible = ({ wrap }) => !wrap.closest('[hidden]');

    const check = (field) => {
        if (!visible(field)) return true;
        const { input, kind } = field;
        if (kind && input.tagName !== 'SELECT' && input.type !== 'file') {
            const clean = tidy(kind, input.value);
            if (clean !== input.value) input.value = clean;
        }
        const message = problem(field);
        show(field, message);
        return !message;
    };

    fields.forEach((field) => {
        const { input } = field;
        input.addEventListener('blur', () => check(field));
        input.addEventListener(input.tagName === 'SELECT' || input.type === 'file' ? 'change' : 'input', () => {
            if (input.type === 'tel' || field.kind === 'pincode') {
                const digits = input.value.replace(/[^\d+\s-]/g, '');
                if (digits !== input.value) input.value = digits;
            }
            if (field.wrap.classList.contains('has-error')) {
                const message = problem(field);
                show(field, message);
            }
        });
    });

    // Capture phase: runs before other submit handlers (like the checkout's
    // double-click guard), so a blocked submit leaves the button usable.
    form.addEventListener(
        'submit',
        (e) => {
            const bad = fields.filter((f) => !check(f));
            if (!bad.length) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            bad[0].input.focus({ preventScroll: true });
            bad[0].wrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
        },
        true,
    );
}

export function initValidation() {
    document.querySelectorAll('form[data-validate]').forEach(setup);
}
