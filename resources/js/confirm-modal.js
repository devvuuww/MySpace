// resources/js/confirm-modal.js

(function () {
    let activeTrigger = null;
    let bypassNextClick = false;
    let isOpen = false;
    let previousBodyOverflow = '';

    function getElements() {
        return {
            overlay: document.getElementById('msConfirmModalOverlay'),
            card: document.getElementById('msConfirmModalCard'),
            iconWrap: document.getElementById('msConfirmModalIconWrap'),
            iconDanger: document.getElementById('msConfirmIconDanger'),
            iconDefault: document.getElementById('msConfirmIconDefault'),
            title: document.getElementById('msConfirmModalTitle'),
            message: document.getElementById('msConfirmModalMessage'),
            cancelBtn: document.getElementById('msConfirmModalCancelBtn'),
            confirmBtn: document.getElementById('msConfirmModalConfirmBtn'),
        };
    }

    function openConfirmModal(triggerEl) {
        const els = getElements();
        if (!els.overlay || !els.card) return;

        activeTrigger = triggerEl;
        isOpen = true;

        const titleText = triggerEl.getAttribute('data-confirm-title') || 'Confirm action?';
        let messageText = triggerEl.getAttribute('data-confirm-message') || '';
        const labelText = triggerEl.getAttribute('data-confirm-label') || 'Confirm';
        const variant = (triggerEl.getAttribute('data-confirm-variant') || 'danger').toLowerCase();

        // Support dynamic role select inside the same form if data-confirm-role-user is present
        const roleUserName = triggerEl.getAttribute('data-confirm-role-user');
        if (roleUserName && triggerEl.form) {
            const roleSelect = triggerEl.form.querySelector('select[name="role"]');
            if (roleSelect && roleSelect.options[roleSelect.selectedIndex]) {
                const roleLabel = roleSelect.options[roleSelect.selectedIndex].text.trim();
                messageText = roleUserName + ' will get the ' + roleLabel + ' role on the next sign-in.';
            }
        }

        els.title.textContent = titleText;
        els.message.textContent = messageText;
        els.confirmBtn.textContent = labelText;

        if (variant === 'default') {
            els.iconWrap.className = 'w-[48px] h-[48px] rounded-full bg-[#EDE9FE] text-[#6D28D9] flex items-center justify-center mb-4';
            els.iconDanger.classList.add('hidden');
            els.iconDefault.classList.remove('hidden');
            els.confirmBtn.className = 'rounded-[10px] bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-semibold px-[18px] py-[10px] transition-colors cursor-pointer';
        } else {
            els.iconWrap.className = 'w-[48px] h-[48px] rounded-full bg-[#FEE2E2] text-[#DC2626] flex items-center justify-center mb-4';
            els.iconDanger.classList.remove('hidden');
            els.iconDefault.classList.add('hidden');
            els.confirmBtn.className = 'rounded-[10px] bg-[#DC2626] hover:bg-[#B91C1C] text-white text-sm font-semibold px-[18px] py-[10px] transition-colors cursor-pointer';
        }

        // Lock body scroll
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        // Show overlay and animate in (fade + scale 0.96 -> 1 over 150ms)
        els.overlay.classList.remove('hidden');
        els.overlay.classList.add('flex');
        els.overlay.setAttribute('aria-hidden', 'false');

        requestAnimationFrame(function () {
            els.overlay.classList.remove('opacity-0');
            els.overlay.classList.add('opacity-100');
            els.card.classList.remove('scale-[0.96]', 'opacity-0');
            els.card.classList.add('scale-100', 'opacity-100');

            // Cancel button gets focus for destructive actions; Confirm button for default actions
            if (variant === 'default') {
                els.confirmBtn.focus();
            } else {
                els.cancelBtn.focus();
            }
        });
    }

    function closeConfirmModal(restoreFocus = true) {
        const els = getElements();
        if (!els.overlay || !els.card || !isOpen) return;

        isOpen = false;
        const opener = activeTrigger;
        activeTrigger = null;

        els.overlay.classList.remove('opacity-100');
        els.overlay.classList.add('opacity-0');
        els.card.classList.remove('scale-100', 'opacity-100');
        els.card.classList.add('scale-[0.96]', 'opacity-0');
        els.overlay.setAttribute('aria-hidden', 'true');

        document.body.style.overflow = previousBodyOverflow;

        setTimeout(function () {
            if (!isOpen) {
                els.overlay.classList.remove('flex');
                els.overlay.classList.add('hidden');
            }
        }, 150);

        if (restoreFocus && opener && typeof opener.focus === 'function') {
            opener.focus();
        }
    }

    function executeConfirmedAction() {
        if (!activeTrigger) {
            closeConfirmModal(false);
            return;
        }

        const trigger = activeTrigger;
        closeConfirmModal(false);

        // Anchor link with href
        if (trigger.tagName === 'A' && trigger.getAttribute('href')) {
            window.location.href = trigger.getAttribute('href');
            return;
        }

        // Submit button inside a form
        const form = trigger.form || trigger.closest('form');
        if (form) {
            bypassNextClick = true;
            if (typeof form.requestSubmit === 'function') {
                if (trigger.tagName === 'BUTTON' || trigger.tagName === 'INPUT') {
                    form.requestSubmit(trigger);
                } else {
                    form.requestSubmit();
                }
            } else {
                form.submit();
            }
            setTimeout(function () {
                bypassNextClick = false;
            }, 0);
        }
    }

    function initConfirmModal() {
        // Intercept clicks on any [data-confirm] element
        document.addEventListener('click', function (e) {
            const trigger = e.target.closest('[data-confirm]');
            if (!trigger) return;

            if (bypassNextClick) {
                bypassNextClick = false;
                return;
            }

            e.preventDefault();
            e.stopPropagation();
            openConfirmModal(trigger);
        });

        const els = getElements();
        if (!els.overlay) return;

        // Cancel button click
        els.cancelBtn.addEventListener('click', function () {
            closeConfirmModal(true);
        });

        // Confirm button click
        els.confirmBtn.addEventListener('click', function () {
            executeConfirmedAction();
        });

        // Overlay backdrop click
        els.overlay.addEventListener('click', function (e) {
            if (e.target === els.overlay) {
                closeConfirmModal(true);
            }
        });

        // Keyboard accessibility: Esc closes, Tab traps focus inside modal
        document.addEventListener('keydown', function (e) {
            if (!isOpen) return;

            if (e.key === 'Escape') {
                e.preventDefault();
                closeConfirmModal(true);
                return;
            }

            if (e.key === 'Tab') {
                const focusables = [els.cancelBtn, els.confirmBtn].filter(Boolean);
                if (focusables.length === 0) return;

                const first = focusables[0];
                const last = focusables[focusables.length - 1];

                if (e.shiftKey) {
                    if (document.activeElement === first || !els.card.contains(document.activeElement)) {
                        e.preventDefault();
                        last.focus();
                    }
                } else {
                    if (document.activeElement === last || !els.card.contains(document.activeElement)) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initConfirmModal);
    } else {
        initConfirmModal();
    }
})();
