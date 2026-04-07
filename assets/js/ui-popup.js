(function () {
    const ROOT_ID = 'ui-popup-root';
    let autoCloseTimer = null;
    let resolver = null;
    let currentMode = 'toast';

    function ensureRoot() {
        let root = document.getElementById(ROOT_ID);
        if (!root) {
            root = document.createElement('div');
            root.id = ROOT_ID;
            document.body.appendChild(root);
        }

        root.className = 'ui-popup';
        root.setAttribute('aria-hidden', root.getAttribute('aria-hidden') || 'true');

        if (!root.querySelector('.ui-popup-card')) {
            root.innerHTML = [
                '<div class="ui-popup-backdrop" data-popup-close="true"></div>',
                '<div class="ui-popup-card" role="dialog" aria-modal="true" aria-live="polite" aria-label="Notification">',
                '  <button type="button" class="ui-popup-close" data-popup-close="true" aria-label="Close popup">Close</button>',
                '  <p class="ui-popup-message"></p>',
                '  <label class="ui-popup-input-wrap" hidden>',
                '      <span class="ui-popup-input-label"></span>',
                '      <textarea class="ui-popup-input" rows="4" placeholder=""></textarea>',
                '  </label>',
                '  <div class="ui-popup-actions" hidden>',
                '      <button type="button" class="ui-popup-btn ui-popup-btn-cancel" data-popup-cancel="true">Cancel</button>',
                '      <button type="button" class="ui-popup-btn ui-popup-btn-confirm" data-popup-confirm="true">Confirm</button>',
                '  </div>',
                '</div>',
            ].join('');
        }

        return root;
    }

    function clearTimer() {
        if (autoCloseTimer !== null) {
            window.clearTimeout(autoCloseTimer);
            autoCloseTimer = null;
        }
    }

    function resolveConfirm(confirmed, value) {
        if (typeof resolver === 'function') {
            const fn = resolver;
            resolver = null;
            fn({ confirmed: !!confirmed, value: (value || '').toString().trim() });
        }
    }

    function hidePopup() {
        const root = ensureRoot();
        root.classList.remove('is-visible', 'is-success', 'is-error', 'is-info', 'is-confirm');
        root.setAttribute('aria-hidden', 'true');
        clearTimer();

        if (currentMode === 'confirm') {
            resolveConfirm(false, '');
        }
        currentMode = 'toast';
    }

    function configureCard(message, type) {
        const root = ensureRoot();
        const messageNode = root.querySelector('.ui-popup-message');
        const inputWrap = root.querySelector('.ui-popup-input-wrap');
        const actions = root.querySelector('.ui-popup-actions');

        if (!messageNode || !inputWrap || !actions) {
            return null;
        }

        messageNode.textContent = (message || '').toString().trim();
        inputWrap.hidden = true;
        actions.hidden = true;
        root.classList.remove('is-success', 'is-error', 'is-info', 'is-confirm');

        if (type === 'success' || type === 'error' || type === 'info') {
            root.classList.add(type === 'success' ? 'is-success' : type === 'error' ? 'is-error' : 'is-info');
        }

        return { root, messageNode, inputWrap, actions };
    }

    function showPopup(message, type) {
        const popupType = typeof type === 'string' ? type : 'info';
        const content = (message || '').toString().trim();
        if (content === '') {
            return;
        }

        const elements = configureCard(content, popupType);
        if (!elements) {
            return;
        }

        const root = elements.root;
        currentMode = 'toast';
        root.classList.add('is-visible');
        root.setAttribute('aria-hidden', 'false');

        clearTimer();
        autoCloseTimer = window.setTimeout(hidePopup, popupType === 'error' ? 7200 : 4600);
    }

    function showConfirmPopup(message, options) {
        const config = options && typeof options === 'object' ? options : {};
        const content = (message || '').toString().trim();
        if (content === '') {
            return Promise.resolve({ confirmed: false, value: '' });
        }

        const elements = configureCard(content, null);
        if (!elements) {
            return Promise.resolve({ confirmed: false, value: '' });
        }

        const root = elements.root;
        const inputWrap = elements.inputWrap;
        const inputLabel = root.querySelector('.ui-popup-input-label');
        const inputField = root.querySelector('.ui-popup-input');
        const actions = elements.actions;
        const confirmBtn = root.querySelector('[data-popup-confirm="true"]');
        const cancelBtn = root.querySelector('[data-popup-cancel="true"]');

        if (!(inputLabel instanceof HTMLElement) || !(inputField instanceof HTMLTextAreaElement) || !(actions instanceof HTMLElement) || !(confirmBtn instanceof HTMLButtonElement) || !(cancelBtn instanceof HTMLButtonElement)) {
            return Promise.resolve({ confirmed: false, value: '' });
        }

        const requireInput = config.requireInput === true;
        const withInput = config.inputType === 'textarea' || requireInput;
        const confirmText = (config.confirmText || 'Confirm').toString();
        const cancelText = (config.cancelText || 'Cancel').toString();

        confirmBtn.textContent = confirmText;
        cancelBtn.textContent = cancelText;

        if (withInput) {
            inputLabel.textContent = (config.inputLabel || 'Reason').toString();
            inputField.placeholder = (config.inputPlaceholder || 'Enter details').toString();
            inputField.value = '';
            inputField.classList.remove('ui-popup-input-error');
            inputWrap.hidden = false;
        } else {
            inputWrap.hidden = true;
        }

        actions.hidden = false;
        root.classList.add('is-confirm', 'is-visible');
        root.setAttribute('aria-hidden', 'false');
        clearTimer();

        currentMode = 'confirm';

        return new Promise(function (resolve) {
            resolver = resolve;

            const handleConfirm = function () {
                const value = withInput ? inputField.value.trim() : '';
                if (requireInput && value === '') {
                    inputField.classList.add('ui-popup-input-error');
                    inputLabel.textContent = ((config.inputLabel || 'Reason').toString()) + ' (required)';
                    inputField.focus();
                    return;
                }

                if (withInput) {
                    inputField.classList.remove('ui-popup-input-error');
                }

                currentMode = 'toast';
                root.classList.remove('is-visible', 'is-confirm');
                root.setAttribute('aria-hidden', 'true');
                resolveConfirm(true, value);
            };

            const handleCancel = function () {
                currentMode = 'toast';
                root.classList.remove('is-visible', 'is-confirm');
                root.setAttribute('aria-hidden', 'true');
                resolveConfirm(false, '');
            };

            confirmBtn.onclick = handleConfirm;
            cancelBtn.onclick = handleCancel;

            window.setTimeout(function () {
                if (withInput) {
                    inputField.focus();
                } else {
                    confirmBtn.focus();
                }
            }, 40);
        });
    }

    function bindPopupEvents() {
        const root = ensureRoot();

        root.addEventListener('click', function (event) {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }

            if (target.getAttribute('data-popup-close') === 'true') {
                if (currentMode === 'confirm') {
                    resolveConfirm(false, '');
                }
                hidePopup();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                hidePopup();
            }
        });
    }

    function inferType(element) {
        const className = element.className || '';
        if (className.indexOf('border-rose-300/35') !== -1) {
            return 'error';
        }
        if (className.indexOf('border-emerald-300/35') !== -1) {
            return 'success';
        }
        return 'info';
    }

    function wireInlineFeedback() {
        const selectors = ['[class*="border-rose-300/35"]', '[class*="border-emerald-300/35"]'];
        const nodes = document.querySelectorAll(selectors.join(','));

        nodes.forEach(function (node) {
            if (!(node instanceof HTMLElement)) {
                return;
            }

            if (node.closest('#' + ROOT_ID)) {
                return;
            }

            const message = node.textContent ? node.textContent.trim() : '';
            if (message === '') {
                return;
            }

            showPopup(message, inferType(node));
            node.classList.add('popup-inline-hidden');
        });
    }

    function wireConfirmForms() {
        const forms = document.querySelectorAll('form[data-confirm-message]');
        forms.forEach(function (form) {
            if (!(form instanceof HTMLFormElement) || form.dataset.confirmBound === 'true') {
                return;
            }

            form.dataset.confirmBound = 'true';
            form.addEventListener('submit', function (event) {
                event.preventDefault();

                const message = (form.dataset.confirmMessage || '').trim();
                if (message === '') {
                    form.submit();
                    return;
                }

                const useInput = form.dataset.confirmInput === 'textarea';
                const inputName = (form.dataset.confirmInputName || '').trim();
                const requireInput = form.dataset.confirmRequireInput === 'true';

                showConfirmPopup(message, {
                    confirmText: form.dataset.confirmText || 'Confirm',
                    cancelText: form.dataset.cancelText || 'Cancel',
                    inputType: useInput ? 'textarea' : '',
                    inputLabel: form.dataset.confirmInputLabel || 'Reason',
                    inputPlaceholder: form.dataset.confirmInputPlaceholder || 'Enter reason',
                    requireInput: requireInput,
                }).then(function (result) {
                    if (!result || result.confirmed !== true) {
                        return;
                    }

                    if (useInput && inputName !== '') {
                        let target = form.querySelector('input[name="' + inputName + '"]');
                        if (!(target instanceof HTMLInputElement)) {
                            target = document.createElement('input');
                            target.type = 'hidden';
                            target.name = inputName;
                            form.appendChild(target);
                        }
                        target.value = result.value || '';
                    }

                    form.submit();
                });
            });
        });
    }

    window.showPopup = showPopup;
    window.hidePopup = hidePopup;
    window.showConfirmPopup = showConfirmPopup;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            bindPopupEvents();
            wireInlineFeedback();
            wireConfirmForms();
        });
    } else {
        bindPopupEvents();
        wireInlineFeedback();
        wireConfirmForms();
    }
})();
