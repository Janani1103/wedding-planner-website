    <script>
    (function() {
        var toggle = document.getElementById('nav-toggle');
        var navLinks = document.querySelector('.nav-links');
        if (toggle && navLinks) {
            toggle.addEventListener('click', function() { navLinks.classList.toggle('open'); });
            navLinks.querySelectorAll('a').forEach(function(a) {
                a.addEventListener('click', function() { navLinks.classList.remove('open'); });
            });
        }
    })();
    </script>
    <footer class="site-footer">
        <div class="footer-inner">
            <p class="footer-copy">&copy; <?php echo date('Y'); ?> Wedona. All rights reserved.</p>
            <p class="footer-links">
                <a href="<?php echo isset($asset_path) ? $asset_path : ''; ?>index.php#home">Home</a>
                <a href="<?php echo isset($asset_path) ? $asset_path : ''; ?>index.php#about">About</a>
                <a href="<?php echo isset($asset_path) ? $asset_path : ''; ?>index.php#services">Services</a>
                <a href="<?php echo isset($asset_path) ? $asset_path : ''; ?>index.php#contact">Contact</a>
            </p>
            <div class="footer-social">
                <a href="#" class="footer-social-link" aria-label="Facebook">📘</a>
                <a href="#" class="footer-social-link" aria-label="Instagram">📷</a>
            </div>
        </div>
    </footer>
</body>
</html>
