<?php
// LT POS Main Layout Footer
// Version: 1.0
?>
    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div>&copy; <?= date('Y') ?> <?= sanitize(getSetting('shop_name', 'LT POS')) ?>. All Rights Reserved.</div>
        <div>Offline First Point of Sale System.</div>
    </footer>
</div> <!-- Close content-wrapper -->
</div> <!-- Close display flex -->
</div> <!-- Close app-container -->

<!-- Toast Notification Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Global Vanilla JS Script -->
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?php if (isset($extraJs) && is_array($extraJs)): ?>
    <?php foreach ($extraJs as $jsFile): ?>
        <script src="<?= base_url($jsFile) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
