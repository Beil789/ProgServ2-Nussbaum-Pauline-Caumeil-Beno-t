<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../src/lang/multilingue.php';

// Accès réservé aux utilisateurs connectés
if (empty($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/repositories/ArtisteRepository.php';

$idUser   = (int) $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'Mon profil';
$estAdmin = ((int) ($_SESSION['id_role'] ?? 0) === 1);

$mesArtistes = [];
$erreurBdd   = null;

try {
    $artisteRepo = new ArtisteRepository($bdd);
    $mesArtistes = $artisteRepo->findAllByUserId($idUser);
} catch (PDOException $e) {
    error_log('Erreur profil.php : ' . $e->getMessage());
    $erreurBdd = "Impossible de charger vos pages artistes pour le moment.";
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil — LE SCOPE</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/profilstyle.css">
</head>
<body>
    <?php include 'view/nav.php'; ?>

    <main class="profil-container">
        <?php if ($erreurBdd !== null): ?>
            <p class="profil-error"><?= htmlspecialchars($erreurBdd, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <div class="profil-grid">
            <!-- Carte 1 : Profil utilisateur (toujours visible) -->
            <section class="profil-card">
                <h1 class="profil-card__title profil-card__title--user">
                    <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <ul class="profil-links">
                    <li><a href="favoris.php">Mes artistes favoris</a></li>
                    <li><a href="likes.php">Mes artistes likés</a></li>
                    <li><a href="creer_artiste.php">+ Créer une page artiste</a></li>
                    <li><a href="deconnexion.php">Se déconnecter</a></li>
                    <li><a href="supprimer_compte.php" class="profil-link--danger">Supprimer mon compte</a></li>
                </ul>
            </section>

            <!-- Cartes suivantes : une carte par page artiste créée par l'utilisateur -->
            <?php foreach ($mesArtistes as $artiste): ?>
                <?php $idArtiste = (int) $artiste['id']; ?>
                <section class="profil-card">
                    <h2 class="profil-card__title profil-card__title--artist">
                        <?= htmlspecialchars($artiste['nom'], ENT_QUOTES, 'UTF-8') ?>
                    </h2>
                    <ul class="profil-links">
                        <li><a href="artiste.php?id=<?= $idArtiste ?>">Voir ma page</a></li>
                        <li><a href="modifier_artiste.php?id=<?= $idArtiste ?>">Modifier ma page</a></li>
                        <li><a href="supprimer_artiste.php?id=<?= $idArtiste ?>" class="profil-link--danger">Supprimer ma page</a></li>
                    </ul>
                </section>
            <?php endforeach; ?>

            <!-- Carte Admin (visible uniquement pour les admins) -->
            <?php if ($estAdmin): ?>
                <section class="profil-card">
                    <h2 class="profil-card__title profil-card__title--admin">Admin</h2>
                    <ul class="profil-links">
                        <li><a href="admin_validation.php">Pages en attente de validation</a></li>
                        <li><a href="admin_modifications.php">Pages modifiées récemment</a></li>
                    </ul>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'view/footer.php'; ?>
</body>
</html>