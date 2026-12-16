</main>

<footer class="bg-white border-top mt-5 py-3">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
        <div>
            <span class="fw-bold" style="color: var(--bedly-navy);">bedly<span class="brand-dot">.</span></span> Admin Panel
        </div>
        <div>&copy; <?= date('Y') ?> bedly.</div>
    </div>
</footer>

<div class="modal fade" id="adminConfirmDeleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-body p-4 text-center">
                <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center"
                     style="width: 56px; height: 56px; background: #FEF2F2; color: #DC2626;">
                    <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                </div>
                <h5 class="fw-bold mb-2" style="color: var(--bedly-navy);">
                    <?= ($lang ?? 'id') === 'en' ? 'Confirm Deletion' : 'Konfirmasi Hapus' ?>
                </h5>
                <p id="adminConfirmDeleteMsg" class="small text-muted mb-4"></p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-4" data-bs-dismiss="modal">
                        <?= ($lang ?? 'id') === 'en' ? 'Cancel' : 'Batal' ?>
                    </button>
                    <button type="button" id="adminConfirmDeleteBtn" class="btn btn-danger rounded-3 px-4 fw-semibold">
                        <i class="bi bi-trash me-1"></i><?= ($lang ?? 'id') === 'en' ? 'Yes, Delete' : 'Ya, Hapus' ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('adminConfirmDeleteModal');
    const msgEl   = document.getElementById('adminConfirmDeleteMsg');
    const okBtn   = document.getElementById('adminConfirmDeleteBtn');
    if (!modalEl || typeof bootstrap === 'undefined') return;

    const modal = new bootstrap.Modal(modalEl);
    let pendingForm = null;

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            pendingForm = form;
            msgEl.textContent = form.getAttribute('data-confirm') || '';
            modal.show();
        });
    });

    okBtn.addEventListener('click', function () {
        if (pendingForm) {
            const formToSubmit = pendingForm;
            pendingForm = null;
            modal.hide();
            formToSubmit.submit();
        }
    });
});
</script>
</body>
</html>
