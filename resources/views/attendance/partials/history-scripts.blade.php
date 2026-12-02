<script>
    (function () {
        // Mode filter segmented switch: tampilkan & aktifkan hanya field mode terpilih.
        const form = document.getElementById('attendanceHistoryFilterForm');
        const modeInput = document.getElementById('ah_date_mode');
        if (form && modeInput) {
            const buttons = form.querySelectorAll('[data-ah-switch]');
            const groups = form.querySelectorAll('[data-ah-mode]');

            const syncMode = (mode) => {
                modeInput.value = mode;
                buttons.forEach((btn) => {
                    const active = btn.dataset.ahSwitch === mode;
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                groups.forEach((group) => {
                    const active = group.dataset.ahMode === mode;
                    group.hidden = !active;
                    group.querySelectorAll('select, input').forEach((input) => {
                        input.disabled = !active;
                    });
                });
            };

            buttons.forEach((btn) => {
                btn.addEventListener('click', () => syncMode(btn.dataset.ahSwitch));
            });
        }

        // Modal Bukti Kehadiran (Sesuai Modal /hr/attendances)
        const modal = document.getElementById('attendance-evidence-modal');
        const modalDate = document.getElementById('attendance-evidence-date');
        const modalBody = document.getElementById('attendance-evidence-modal-body');

        if (!modal || !modalBody) {
            return;
        }

        function openEvidenceModal(key, focusSide) {
            const template = document.getElementById(`evidence-template-${key}`);
            if (!template) {
                return;
            }

            if (modalDate) {
                modalDate.textContent = template.dataset.date || '';
            }

            modalBody.replaceChildren(template.content.cloneNode(true));

            // Load Google Maps on demand
            modalBody.querySelectorAll('iframe[data-src]').forEach(function (iframe) {
                if (!iframe.src) {
                    iframe.src = iframe.dataset.src;
                }
            });

            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';

            // Jika user menekan Clock Out di mobile, scroll ke panel Clock Out
            if (focusSide === 'out') {
                const outPanel = modalBody.querySelector(`#evidence-panel-out-${key}`);
                if (outPanel) {
                    setTimeout(function () {
                        outPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }, 120);
                }
            }
        }

        function closeEvidenceModal() {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }

        document.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-open-evidence]');
            if (trigger) {
                event.preventDefault();
                openEvidenceModal(trigger.dataset.openEvidence, trigger.dataset.focusSide || 'in');
                return;
            }

            // Close modal via data-modal-close or clicking backdrop
            if (modal.style.display === 'flex') {
                if (event.target === modal || event.target.closest('#attendance-evidence-modal [data-modal-close="true"]')) {
                    closeEvidenceModal();
                }
            }
        });

        // Close via ESC key
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal.style.display === 'flex') {
                closeEvidenceModal();
            }
        });
    })();
</script>
