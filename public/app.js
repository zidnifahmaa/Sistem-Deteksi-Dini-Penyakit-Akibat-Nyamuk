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

    // 4. State loading & anti double submit pada form[data-submit-loading]
    document.querySelectorAll('form[data-submit-loading]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
                return;
            }

            form.dataset.submitting = 'true';
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.dataset.originalText = btn.textContent;
                btn.textContent = 'Memproses...';
            }
        });
    });
});
