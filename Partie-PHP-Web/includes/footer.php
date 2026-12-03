<?php
$pageTitle = $pageTitle ?? 'The Star Land Company';
$imagePath ='assets/images/v2.webp';
$altText = 'The Star Land Company';
?>
</main>
<footer class="site-footer" id="contact">
    <img src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') ?>">
        </a>
    <div class="footer-contact">
        <strong>The Star Land Company</strong>
        <span>Adresse 1</span>
        <span>Adresse 2</span>
        <a href="mailto:mail@truc.com">mail@truc.com</a>
    </div>
    <div class="social-dots" aria-hidden="true"><span></span><span></span><span></span></div>
    <div class="footer-legal">
        <a href="#contact">À propos</a>
        <a href="#contact">CGU · CGV</a>
        <span>Tous droits réservés</span>
        <span>© 2026</span>
    </div>
</footer>
</body>
</html>
