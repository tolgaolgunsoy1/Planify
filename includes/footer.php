<?php
// includes/footer.php - Shared footer for all pages
?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Planify - IMS207 / IMS301 Dönem Projesi</p>
        </div>
    </footer>

    <script src="<?php echo APP_URL; ?>js/app.js"></script>
    <?php if (isset($extra_js) && is_array($extra_js)): ?>
        <?php foreach ($extra_js as $js): ?>
            <script src="<?php echo APP_URL . ltrim($js, '/'); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>