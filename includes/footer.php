    </main>
</div>
<footer class="site-footer">
    <div class="footer-cols">
        <div class="footer-brand"><h2><?= e($settings['site_name']) ?></h2><p><?= e($settings['tagline']) ?></p></div>
        <nav class="footer-links" aria-label="Footer"><h3>Explore</h3><a href="index.php?page=about">About</a><a href="index.php?page=admissions">Admissions</a><a href="news.php">News</a><a href="quicklinks.php">Quick Links</a></nav>
        <div class="footer-contact"><h3>Contact details</h3><p><?= e($settings['contact_address'] ?? '') ?><br><?= e($settings['contact_phone'] ?? '') ?><br><?= e($settings['contact_email'] ?? '') ?><br><?= e($settings['office_hours'] ?? '') ?></p></div>
    </div>
    <p class="copyright">&copy; <?= date('Y') ?> <?= e($settings['footer_text']) ?></p>
</footer>
<a class="to-top" href="#" aria-label="Back to top">↑</a>
</body>
</html>
