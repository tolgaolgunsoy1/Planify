<?php
?>
            </div><!-- /container -->
        </main>

        <?php if (!isLoggedIn()): ?>
        <footer class="site-footer">
            <div class="container">
                <p>&copy; <?php echo date('Y'); ?> Planify - IMS207 / IMS301 Course Project</p>
            </div>
        </footer>
        <?php endif; ?>

    </div><!-- /main-content -->
</div><!-- /app-layout -->

    <?php if (isset($page_title) && $page_title === 'Task Board'): ?>
    <?php endif; ?>
    <script src="<?php echo APP_URL; ?>js/app.js"></script>
    <?php if (isset($extra_js) && is_array($extra_js)): ?>
        <?php foreach ($extra_js as $js): ?>
            <script src="<?php echo APP_URL . ltrim($js, '/'); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    <script>
    (function(){
        var toggle = document.getElementById('drawerToggle');
        var close  = document.getElementById('drawerClose');
        var overlay= document.getElementById('drawerOverlay');
        var drawer = document.getElementById('drawer');
        if (!toggle) return;
        function open()  { drawer.classList.add('is-open'); overlay.classList.add('is-open'); }
        function shut()  { drawer.classList.remove('is-open'); overlay.classList.remove('is-open'); }
        toggle.addEventListener('click', open);
        close.addEventListener('click', shut);
        overlay.addEventListener('click', shut);
    })();
    </script>
</body>
</html>
