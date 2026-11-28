/* ═══════════════════════════════════════════════════════
   Site-wide form helpers (shop and admin)

   1. Confirmation dialog: add data-confirm="Question?" to a <form> instead of
      onsubmit="return confirm(...)". Optional:
        data-confirm-title="Remove item"      heading (default "Are you sure?")
        data-confirm-button="Remove"          confirm button label (default "Yes, continue")
        data-confirm-tone="neutral"           plum button instead of the red "danger" one
   2. One submission at a time: once a form is sent, its buttons are disabled and show
      a spinner until the next page loads, so a slow request can't be sent twice.
      Opt out with data-no-lock (e.g. forms that open a new tab).
   Forms that send themselves with fetch (they call preventDefault) are left alone.
   ═══════════════════════════════════════════════════════ */

const LOCK_TIMEOUT = 20000; // re-enable if the page never changes (e.g. a file download)

export function initForms() {
    // Capture phase: runs before any other submit handler on the page
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;

        // Already being sent: ignore repeat clicks / Enter presses
        if (form.dataset.submitting === '1') {
            e.preventDefault();
            e.stopImmediatePropagation();
            return;
        }

        if (form.dataset.confirm && form.dataset.confirmed !== '1') {
            e.preventDefault();
            e.stopImmediatePropagation();
            if (form.dataset.confirming === '1') return; // its dialog is already open
            form.dataset.confirming = '1';
            const submitter = e.submitter;
            confirmDialog({
                title: form.dataset.confirmTitle || 'Are you sure?',
                message: form.dataset.confirm,
                button: form.dataset.confirmButton || 'Yes, continue',
                tone: form.dataset.confirmTone || 'danger',
            }).then((ok) => {
                delete form.dataset.confirming;
                if (!ok) return;
                form.dataset.confirmed = '1';
                form.requestSubmit(submitter && form.contains(submitter) ? submitter : undefined);
            });
            return;
        }
        delete form.dataset.confirmed;
    }, true);

    // Bubble phase: only forms that are really navigating get locked
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
        if ('noLock' in form.dataset || form.target === '_blank') return;
        lock(form, e.submitter);
    });

    // Back/forward cache: a page restored from history must not keep its buttons disabled
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) document.querySelectorAll('form[data-submitting="1"]').forEach(unlock);
    });
}

function lock(form, submitter) {
    form.dataset.submitting = '1';

    // A disabled button's name/value isn't sent, so carry it in a hidden field
    // (e.g. the cart's + / − buttons send quantity this way)
    if (submitter?.name) {
        const carry = document.createElement('input');
        carry.type = 'hidden';
        carry.name = submitter.name;
        carry.value = submitter.value;
        carry.dataset.lockCarry = '';
        form.appendChild(carry);
    }

    form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((button) => {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.classList.add('is-busy');
        if (button === submitter || !submitter) {
            button.insertAdjacentHTML('afterbegin', '<span class="btn-spinner" aria-hidden="true"></span>');
        }
    });

    form._unlockTimer = setTimeout(() => unlock(form), LOCK_TIMEOUT);
}

function unlock(form) {
    clearTimeout(form._unlockTimer);
    delete form.dataset.submitting;
    form.querySelectorAll('[data-lock-carry]').forEach((el) => el.remove());
    form.querySelectorAll('.btn-spinner').forEach((el) => el.remove());
    form.querySelectorAll('.is-busy').forEach((button) => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.classList.remove('is-busy');
    });
}

/* A styled replacement for window.confirm(). Resolves true (confirmed) or false. */
export function confirmDialog({ title, message, button, tone = 'danger' }) {
    return new Promise((resolve) => {
        const previousFocus = document.activeElement;
        const wrap = document.createElement('div');
        wrap.className = 'fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-4';
        wrap.innerHTML = `
            <div class="confirm-backdrop absolute inset-0 bg-brand-dark/50 backdrop-blur-sm" data-cancel></div>
            <div class="confirm-panel relative w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl shadow-brand-900/20"
                 role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message">
                <span class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl ${tone === 'danger' ? 'bg-red-50 text-red-500' : 'bg-accent-50 text-accent-600'}">
                    <i class="fas ${tone === 'danger' ? 'fa-trash' : 'fa-circle-question'} text-lg" aria-hidden="true"></i>
                </span>
                <h2 id="confirm-title" class="text-center text-lg font-semibold text-brand-900"></h2>
                <p id="confirm-message" class="mt-2 text-center text-sm leading-relaxed text-gray-600"></p>
                <div class="mt-6 grid grid-cols-2 gap-3">
                    <button type="button" class="rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50" data-cancel>Cancel</button>
                    <button type="button" class="rounded-xl px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors ${tone === 'danger' ? 'bg-red-500 hover:bg-red-600' : 'bg-brand-800 hover:bg-brand-900'}" data-ok></button>
                </div>
            </div>`;
        // Text set separately so messages are never treated as HTML
        wrap.querySelector('#confirm-title').textContent = title;
        wrap.querySelector('#confirm-message').textContent = message;
        wrap.querySelector('[data-ok]').textContent = button;

        const close = (result) => {
            document.removeEventListener('keydown', onKey, true);
            wrap.classList.add('is-closing');
            setTimeout(() => wrap.remove(), 160);
            previousFocus?.focus?.({ preventScroll: true });
            resolve(result);
        };
        const onKey = (e) => {
            if (e.key === 'Escape') { e.preventDefault(); close(false); }
            if (e.key === 'Tab') { // keep focus inside the dialog
                const buttons = [...wrap.querySelectorAll('button')];
                const i = buttons.indexOf(document.activeElement);
                e.preventDefault();
                buttons[(i + (e.shiftKey ? -1 : 1) + buttons.length) % buttons.length].focus();
            }
        };

        wrap.querySelectorAll('[data-cancel]').forEach((el) => el.addEventListener('click', () => close(false)));
        wrap.querySelector('[data-ok]').addEventListener('click', () => close(true));
        document.addEventListener('keydown', onKey, true);
        document.body.appendChild(wrap);
        wrap.querySelector('[data-ok]').focus();
    });
}
