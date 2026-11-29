<footer class="bg-white border-top mt-5 py-4">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-12 col-md-6">
                <a class="brand-logo" href="index.php">bedly<span class="brand-dot">.</span></a>
                <p class="small text-muted mt-2 mb-0"><?= t('footer_desc') ?></p>
            </div>
            <div class="col-12 col-md-6 text-md-end small">
                <div class="d-flex flex-wrap justify-content-md-end gap-3 mb-2">
                    <a href="index.php" class="text-decoration-none text-dark fw-semibold"><?= t('cari_hotel') ?></a>
                    <a href="favorit.php" class="text-decoration-none text-dark fw-semibold"><?= t('favorit') ?></a>
                    <a href="pesanan.php" class="text-decoration-none text-dark fw-semibold"><?= t('pesanan_saya') ?></a>
                </div>
                <div class="text-muted">&copy; <?= date('Y') ?> bedly. <?= t('hak_cipta') ?></div>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php include __DIR__ . '/chatbot_widget.php'; ?>
</body>
</html>