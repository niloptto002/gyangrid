
</main>
<footer class="border-top py-3 text-center text-muted small">
  &copy; <?= date('Y') ?> GyanGrid &middot; Learn together. Find faster.
</footer>
<div id="toasts" class="toast-container position-fixed bottom-0 end-0 p-3"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/app.js') ?>?v=2"></script>
<?php if (!empty($extraScripts)) { echo $extraScripts; } ?>
</body>
</html>
