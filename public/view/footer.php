<link rel="stylesheet" href="css/sytles.css">
<link rel="stylesheet" href="css/footerstyle.css">
<footer class="site-footer">
    <div class="footer-content">
        <p><?= htmlspecialchars($t['footer_project'], ENT_QUOTES, 'UTF-8') ?></p>
        
        <div class="lang-switch">
            <?php $pageCourante = $_SERVER['REQUEST_URI'] ?? '/public/index.php'; ?>
            <a href="../src/lang/langue.php?lang=fr&amp;return=<?= rawurlencode($pageCourante) ?>" hreflang="fr" lang="fr">FR</a>/
            <a href="../src/lang/langue.php?lang=en&amp;return=<?= rawurlencode($pageCourante) ?>" hreflang="en" lang="en">EN</a>
        </div>
    </div>
</footer>