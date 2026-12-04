document.addEventListener('DOMContentLoaded', () => {
    // 1. Buka modal <dialog> lewat atribut data-open-modal="id-modal"
    document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modalId = trigger.getAttribute('data-open-modal');
            const dialog = modalId ? document.getElementById(modalId) : null;
            if (dialog && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
        });
    });

    // 2. Tutup modal <dialog> lewat atribut data-close-modal
    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dialog = btn.closest('dialog');
            if (dialog && typeof dialog.close === 'function') {
                dialog.close();
            }
        });
    });

    // Tutup modal saat klik area backdrop di luar kotak dialog
    document.querySelectorAll('dialog.modal').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    // 3. Modal Alasan Penolakan di halaman Verifikasi Laporan
    const modalTolak = document.getElementById('modalTolak');
    if (modalTolak) {
        const formTolak = modalTolak.querySelector('form');
        const textareaAlasan = modalTolak.querySelector('textarea[name="alasan"]');

        document.querySelectorAll('[data-tolak-url]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const actionUrl = btn.getAttribute('data-tolak-url');
                if (formTolak && actionUrl) {
                    formTolak.setAttribute('action', actionUrl);
                }
                if (textareaAlasan) {
                    textareaAlasan.value = '';
                }
                if (typeof modalTolak.showModal === 'function') {
                    modalTolak.showModal();
                }
            });
        });
    }

    // 4. State loading & anti double submit untuk seluruh form
});

(() => {
    const getSubmitButtons = (form) =>
        Array.from(form.elements || []).filter((el) => {
            if (el.tagName === 'INPUT') {
                return el.type === 'submit';
            }
            if (el.tagName === 'BUTTON') {
                const typeAttr = (el.getAttribute('type') || 'submit').toLowerCase();
                return typeAttr === 'submit';
            }
            return false;
        });

    const lockForm = (form) => {
        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');

        getSubmitButtons(form).forEach((btn) => {
            if (btn.disabled) {
                return;
            }

            btn.dataset.submitLocked = 'true';
            const loadingText = btn.dataset.loadingText || 'Memproses...';

            if (btn.tagName === 'INPUT') {
                btn.dataset.originalValue = btn.value;
                btn.value = loadingText;
            } else {
                btn.dataset.originalHtml = btn.innerHTML;
                const icon = btn.querySelector('svg');
                if (icon) {
                    btn.replaceChildren(icon.cloneNode(true), document.createTextNode(' ' + loadingText));
                } else {
                    btn.textContent = loadingText;
                }
            }

            // Tunda disable ke tick berikutnya agar payload tombol submit tetap ikut terkirim
            setTimeout(() => {
                if (form.dataset.submitting === 'true') {
                    btn.disabled = true;
                }
            }, 0);
        });
    };

    const resetLockedForms = () => {
        document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
            delete form.dataset.submitting;
            form.removeAttribute('aria-busy');

            getSubmitButtons(form).forEach((btn) => {
                if (btn.dataset.submitLocked !== 'true') {
                    return;
                }

                btn.disabled = false;

                if (btn.tagName === 'INPUT' && btn.dataset.originalValue !== undefined) {
                    btn.value = btn.dataset.originalValue;
                    delete btn.dataset.originalValue;
                } else if (btn.dataset.originalHtml !== undefined) {
                    btn.innerHTML = btn.dataset.originalHtml;
                    delete btn.dataset.originalHtml;
                }

                delete btn.dataset.submitLocked;
            });
        });
    };

    document.addEventListener('submit', (event) => {
        const form = event.target instanceof HTMLFormElement ? event.target : null;
        if (!form || form.hasAttribute('data-no-submit-lock')) {
            return;
        }

        if (event.defaultPrevented) {
            return;
        }

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            return;
        }

        lockForm(form);
    });

    // Pulihkan state tombol jika pengguna kembali lewat cache riwayat browser (Back/Forward)
    window.addEventListener('pageshow', resetLockedForms);
})();
