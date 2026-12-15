document.addEventListener('DOMContentLoaded', () => {
/* Auth module: password visibility toggle + submit loading state. */
document.querySelectorAll('[data-en-password-toggle]').forEach((button) => {
button.addEventListener('click', () => {
    const input = button.closest('.en-input-wrap')?.querySelector('input');
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    button.setAttribute('aria-pressed', String(show));
    button.querySelector('use')?.setAttribute('href', show ? '#icon-eye-off' : '#icon-eye');
    input.focus();
});
});

document.querySelectorAll('form[data-en-form]').forEach((form) => {
form.addEventListener('submit', () => {
    form.querySelectorAll('button[type="submit"]').forEach((button) => {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const label = button.querySelector('[data-en-submit-label]');
        if (label) label.textContent = 'Please waitâ€¦';
    });
});
});

/* Move focus to the first error summary so keyboard/screen-reader users
   land on what went wrong instead of reading the whole form again. */
const authAlert = document.querySelector('.en-alert[role="alert"]');
if (authAlert) {
authAlert.setAttribute('tabindex', '-1');
authAlert.focus();
}

/* Caps-lock warning on every password field. */
document.querySelectorAll('input[type="password"]').forEach((input) => {
const hint = document.createElement('small');
hint.className = 'en-caps-hint';
hint.hidden = true;
hint.textContent = 'Caps Lock is on';
(input.closest('.en-field') ?? input).append(hint);

const updateCapsLock = (event) => {
    hint.hidden = !event.getModifierState?.('CapsLock');
};
input.addEventListener('keydown', updateCapsLock);
input.addEventListener('keyup', updateCapsLock);
input.addEventListener('blur', () => { hint.hidden = true; });
});

/* Six-box OTP entry: digits advance automatically, paste fills all boxes,
   and the form submits as soon as the sixth digit lands. The single
   hidden #code input stays the submitted value (no-JS fallback). */
const otpBoxes = document.querySelectorAll('[data-en-otp-boxes] .en-otp-box');
const otpTarget = document.querySelector('#code');

if (otpBoxes.length && otpTarget) {
const syncOtp = () => {
    otpTarget.value = [...otpBoxes].map((box) => box.value).join('');
};
otpBoxes.forEach((box, index) => {
    box.addEventListener('input', () => {
        box.value = box.value.replace(/\D/g, '').slice(-1);
        syncOtp();
        if (box.value && otpBoxes[index + 1]) {
            otpBoxes[index + 1].focus();
        }
        if (otpTarget.value.length === otpBoxes.length) {
            box.closest('form')?.requestSubmit();
        }
    });
    box.addEventListener('keydown', (event) => {
        if (event.key === 'Backspace' && !box.value && otpBoxes[index - 1]) {
            otpBoxes[index - 1].focus();
        }
        if (event.key === 'ArrowLeft' && otpBoxes[index - 1]) {
            otpBoxes[index - 1].focus();
        }
        if (event.key === 'ArrowRight' && otpBoxes[index + 1]) {
            otpBoxes[index + 1].focus();
        }
    });
    box.addEventListener('paste', (event) => {
        const digits = (event.clipboardData?.getData('text') ?? '').replace(/\D/g, '').slice(0, otpBoxes.length);
        if (!digits) {
            return;
        }
        event.preventDefault();
        otpBoxes.forEach((item, itemIndex) => {
            item.value = digits[itemIndex] ?? '';
        });
        syncOtp();
        otpBoxes[Math.min(digits.length, otpBoxes.length - 1)]?.focus();
        if (digits.length === otpBoxes.length) {
            box.closest('form')?.requestSubmit();
        }
    });
});
}

/* Tabbed registration (school register): one fieldset panel at a time,
   with the server-rendered active panel restored after validation errors. */
const regTabs = document.querySelectorAll('[data-en-reg-tab]');
const regForm = document.querySelector('form[data-en-reg-active]');

if (regTabs.length && regForm) {
const regPanels = {
    school: document.querySelector('#reg-panel-school'),
    owner: document.querySelector('#reg-panel-owner'),
    documents: document.querySelector('#reg-panel-documents'),
};

const activateRegTab = (key, focusTab = false) => {
    if (!regPanels[key]) {
        return;
    }
    regTabs.forEach((tab) => {
        const selected = tab.dataset.enRegTab === key;
        tab.setAttribute('aria-selected', String(selected));
        tab.tabIndex = selected ? 0 : -1;
        if (selected && focusTab) {
            tab.focus();
        }
    });
    Object.entries(regPanels).forEach(([panelKey, panel]) => {
        if (panel) {
            panel.hidden = panelKey !== key;
        }
    });
};

const errorPanel = regForm.querySelector('.en-tab-panel [aria-invalid="true"], .en-tab-panel .en-field__error');
activateRegTab(errorPanel?.closest('.en-tab-panel')?.id.replace('reg-panel-', '') ?? regForm.dataset.enRegActive ?? 'school');

regTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => activateRegTab(tab.dataset.enRegTab));
    tab.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
            return;
        }
        event.preventDefault();
        const offset = event.key === 'ArrowRight' ? 1 : -1;
        const next = regTabs[(index + offset + regTabs.length) % regTabs.length];
        activateRegTab(next.dataset.enRegTab, true);
    });
});

regForm.querySelectorAll('[data-en-reg-goto]').forEach((button) => {
    button.addEventListener('click', () => {
        activateRegTab(button.dataset.enRegGoto);
        regForm.querySelector('[role="tab"][aria-selected="true"]')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    });
});
}

/* Tabbed sign-in: step 1 chooses the workspace, step 2 signs in. The
   server renders the active tab (sign-in step when errors are present);
   without JS both steps simply stack in one form. */
const loginTabs = document.querySelectorAll('[data-en-login-tab]');
const loginPanels = {
workspace: document.querySelector('#login-panel-workspace'),
signin: document.querySelector('#auth-form'),
};

if (loginTabs.length && loginPanels.workspace && loginPanels.signin) {
const activateLoginTab = (key, focusTab = false) => {
    if (!loginPanels[key]) {
        return;
    }
    loginTabs.forEach((tab) => {
        const selected = tab.dataset.enLoginTab === key;
        tab.setAttribute('aria-selected', String(selected));
        tab.tabIndex = selected ? 0 : -1;
        if (selected && focusTab) {
            tab.focus();
        }
    });
    Object.entries(loginPanels).forEach(([panelKey, panel]) => {
        if (panel) {
            panel.hidden = panelKey !== key;
        }
    });
    if (key === 'signin') {
        document.querySelector('#login')?.focus({ preventScroll: true });
    }
};

loginTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => activateLoginTab(tab.dataset.enLoginTab));
    tab.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
            return;
        }
        event.preventDefault();
        const offset = event.key === 'ArrowRight' ? 1 : -1;
        const next = loginTabs[(index + offset + loginTabs.length) % loginTabs.length];
        activateLoginTab(next.dataset.enLoginTab, true);
    });
});

document.querySelectorAll('[data-en-login-goto]').forEach((button) => {
    button.addEventListener('click', () => activateLoginTab(button.dataset.enLoginGoto));
});
}

/* Workspace-grid selector on the auth page mirrors the hidden <select>. */
const workspaceGrid = document.querySelector('[data-en-workspace-grid]');
const workspaceSelect = document.querySelector('[data-en-workspace-select]');

if (workspaceGrid && workspaceSelect) {
workspaceGrid.querySelectorAll('button[data-en-workspace]').forEach((button) => {
    button.addEventListener('click', () => {
        const value = button.dataset.enWorkspace;
        workspaceSelect.value = value;
        workspaceSelect.dispatchEvent(new Event('change', { bubbles: true }));
        workspaceGrid.querySelectorAll('button').forEach((item) => {
            item.classList.toggle('is-selected', item === button);
            item.setAttribute('aria-pressed', String(item === button));
    });
});
});
}

/* Keep the workspace <select> (accessible fallback) in sync. */
workspaceSelect?.addEventListener('change', () => {
workspaceGrid?.querySelectorAll('button[data-en-workspace]').forEach((item) => {
    const active = item.dataset.enWorkspace === workspaceSelect.value;
    item.classList.toggle('is-selected', active);
    item.setAttribute('aria-pressed', String(active));
});
});
});
