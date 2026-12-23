/**
 * Admin panel behaviour: the mobile sidebar, delete confirmations, cover
 * preview, filters that submit on change, and the slug helper.
 */
document.addEventListener('DOMContentLoaded', () => {
    // Mobile sidebar
    const side = document.querySelector('[data-side]');
    const backdrop = document.querySelector('[data-backdrop]');
    const setOpen = (open) => {
        side?.classList.toggle('is-open', open);
        backdrop?.classList.toggle('is-open', open);
    };
    document.querySelector('[data-menu]')?.addEventListener('click', () => setOpen(true));
    backdrop?.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (e) => e.key === 'Escape' && setOpen(false));

    // Menu groups: older browsers do not close the others by themselves
    const groups = document.querySelectorAll('.a-group');
    groups.forEach((group) => group.addEventListener('toggle', () => {
        if (group.open) groups.forEach((other) => other !== group && (other.open = false));
    }));

    // "Are you sure?" on destructive forms
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    // Forms that must not be sent twice, such as booking a parcel
    document.querySelectorAll('form[data-once]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const button = form.querySelector('button[type=submit]');
            button.disabled = true;
            button.textContent = form.dataset.once;
        });
    });

    // Order list: change the status without opening the order
    const box = document.querySelector('[data-status-box]');
    if (box) {
        const form = box.querySelector('form');
        const courier = box.querySelector('[data-status-courier]');
        const status = form.elements.status;
        // A booked parcel has its numbers from the courier; a cancelled order needs none.
        const show = () => (courier.hidden = courier.disabled = 'parcel' in box.dataset || ['cancelled', 'placed'].includes(status.value));
        document.querySelectorAll('[data-status-open]').forEach((button) => button.addEventListener('click', () => {
            const order = JSON.parse(button.dataset.statusOpen);
            form.action = order.url;
            box.querySelector('[data-status-number]').textContent = order.number;
            status.replaceChildren(...Object.entries(order.next).map(([value, label]) => new Option(label, value)));
            ['courier', 'tracking_number', 'tracking_url'].forEach((name) => (form.elements[name].value = order[name] ?? ''));
            box.toggleAttribute('data-parcel', order.parcel);
            show();
            box.showModal();
        }));
        status.addEventListener('change', show);
        box.querySelector('[data-status-close]').addEventListener('click', () => box.close());
    }

    // Book pickers: typing a title and choosing it from the list adds a row
    document.querySelectorAll('[data-picker]').forEach((picker) => {
        const input = picker.querySelector('[data-picker-input]');
        const list = picker.querySelector('[data-picker-list]');
        const name = picker.dataset.picker;
        const add = () => {
            const match = input.value.match(/^(.*) #(\d+)$/);
            if (!match) return;
            const [, label, id] = match;
            input.value = '';
            const there = list.querySelector(`[data-id="${id}"]`);
            if (there) {
                there.querySelector('input[type=number]')?.focus();
                return;
            }
            const row = document.createElement('div');
            row.className = 'check';
            row.dataset.id = id;
            const text = document.createElement('span');
            text.style.flex = '1';
            text.textContent = label;
            const field = document.createElement('input');
            if ('pickerQty' in picker.dataset) {
                Object.assign(field, { type: 'number', name: `${name}[${id}]`, value: 1, min: 1, max: 10000, className: 'input' });
                field.style.cssText = 'width: 90px; height: auto; padding-block: 6px;';
                field.setAttribute('aria-label', `Copies of ${label}`);
            } else {
                Object.assign(field, { type: 'hidden', name: `${name}[]`, value: id });
            }
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'icon-btn icon-btn--danger';
            remove.dataset.pickerRemove = '';
            remove.setAttribute('aria-label', `Remove ${label}`);
            remove.append(document.querySelector('#picker-remove').content.cloneNode(true));
            row.append(text, field, remove);
            list.append(row);
        };
        input.addEventListener('input', add);
        input.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            add();
        });
        list.addEventListener('click', (e) => e.target.closest('[data-picker-remove]')?.closest('[data-id]').remove());
    });

    // Bulk changes: tick all, count, and the extra fields an action needs
    document.querySelectorAll('[data-bulk]').forEach((form) => {
        const boxes = [...document.querySelectorAll(`[data-check][form="${form.id}"]`)];
        const all = form.querySelector('[data-check-all]');
        const action = form.elements.action;
        const picked = () => boxes.filter((box) => box.checked).length;
        const show = () => {
            const n = picked();
            form.querySelector('[data-bulk-count]').textContent = n ? `${n} ticked` : '';
            all.checked = n > 0 && n === boxes.length;
            all.indeterminate = n > 0 && n < boxes.length;
        };
        const fields = () => {
            if (form.elements.amount) form.elements.amount.hidden = !['stock', 'percent', 'sale'].includes(action.value);
            if (form.elements.until) form.elements.until.hidden = action.value !== 'sale';
        };
        all.addEventListener('change', () => {
            boxes.forEach((box) => (box.checked = all.checked));
            show();
        });
        boxes.forEach((box) => box.addEventListener('change', show));
        action.addEventListener('change', fields);
        form.addEventListener('submit', (e) => {
            const n = picked();
            if (!n) {
                e.preventDefault();
                form.querySelector('[data-bulk-count]').textContent = `Tick at least one of the ${form.dataset.bulk}.`;
            } else if (!['invoice', 'slip', 'label'].includes(action.value) && !window.confirm(`${action.selectedOptions[0].text}: change ${n} ${form.dataset.bulk}?`)) {
                e.preventDefault();
            }
        });
        show();
        fields();
    });

    // Coupon form: only the list for the chosen kind shows
    document.querySelectorAll('[data-show-for]').forEach((select) => {
        const show = () => document.querySelectorAll('[data-for]').forEach((el) => (el.hidden = el.dataset.for !== select.value));
        select.addEventListener('change', show);
        show();
    });

    // Filters: selects submit straight away
    document.querySelectorAll('[data-autosubmit]').forEach((el) => {
        el.addEventListener('change', () => el.form.requestSubmit());
    });

    // Cover upload preview
    document.querySelectorAll('[data-cover-input]').forEach((input) => {
        const img = document.querySelector(input.dataset.coverInput);
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            if (file && img) img.src = URL.createObjectURL(file);
        });
    });

    // Character counts under SEO fields
    document.querySelectorAll('[data-count]').forEach((input) => {
        const note = document.createElement('small');
        const show = () => {
            const n = input.value.length;
            note.textContent = `${n} of about ${input.dataset.count} characters${n > input.dataset.count ? '. Google may cut the end.' : ''}`;
        };
        input.after(note);
        input.addEventListener('input', show);
        show();
    });

    // Flash messages fade after a few seconds
    document.querySelectorAll('[data-flash]').forEach((flash) => {
        setTimeout(() => {
            flash.style.transition = 'opacity .5s, transform .5s';
            flash.style.opacity = '0';
            flash.style.transform = 'translateY(-6px)';
            setTimeout(() => flash.remove(), 500);
        }, 5000);
    });
});
