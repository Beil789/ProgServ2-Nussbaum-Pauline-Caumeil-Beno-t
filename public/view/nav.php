<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$estConnecte = !empty($_SESSION['user_id']);
?>

<link rel="stylesheet" href="css/styles.css">
<link rel="stylesheet" href="css/navstyle.css">

<header class="site-header">
    <div class="header-logo">
        <a href="index.php" class="logo-text">LE SCOPE</a>
    </div>

    <nav class="header-nav">
        <ul>
            <li><a href="index.php#genre"><?= htmlspecialchars($t['genres'], ENT_QUOTES, 'UTF-8') ?></a></li>
            <li><a href="index.php#metiers"><?= htmlspecialchars($t['professions'], ENT_QUOTES, 'UTF-8') ?></a></li>
            <li><a href="index.php#map"><?= htmlspecialchars($t['map'], ENT_QUOTES, 'UTF-8') ?></a></li>
            <li><a href="contact.php"><?= htmlspecialchars($t['contact'], ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php if ($estConnecte): ?>
                <li><a href="favoris.php" class="nav-favoris"><?= htmlspecialchars($t['favorites'], ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="header-auth">
        <?php if ($estConnecte): ?>
            <a href="profil.php" class="header-username">
                <?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </a>
            <a href="deconnexion.php" class="btn-logout" title="<?= htmlspecialchars($t['log_out'], ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($t['log_out'], ENT_QUOTES, 'UTF-8') ?>">
                <img src="image/deconnexion.png" alt="<?= htmlspecialchars($t['log_out'], ENT_QUOTES, 'UTF-8') ?>">
            </a>
        <?php else: ?>
            <a href="connexion.php" class="btn-connect"><?= htmlspecialchars($t['log_in'], ENT_QUOTES, 'UTF-8') ?></a>
        <?php endif; ?>
    </div>
</header>