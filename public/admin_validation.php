<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Authentification : connecté obligatoire
if (empty($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}

// 2. Autorisation : administrateur uniquement (id_role = 1)
if ((int) ($_SESSION['id_role'] ?? 0) !== 1) {
    http_response_code(403);
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../src/lang/multilingue.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/repositories/ArtisteRepository.php';

$artistesEnAttente = [];
$erreurBdd = null;

try {
    $artisteRepo = new ArtisteRepository($bdd);
   
    $artistesEnAttente = $artisteRepo->findEnAttenteValidation();
} catch (PDOException $e) {
    error_log('Erreur admin_validation.php : ' . $e->getMessage());
    $erreurBdd = "Impossible de charger les pages en attente de validation.";
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>En attente de validation — LE SCOPE</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/adminstyle.css">
</head>
<body>
    <?php include 'view/nav.php'; ?>

    <main class="validation-container">
        <h1 class="validation-title">En attente de validation</h1>

        <?php if ($erreurBdd !== null): ?>
            <p class="validation-error"><?= htmlspecialchars($erreurBdd, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif ($artistesEnAttente === []): ?>
            <p class="validation-empty">Aucune page en attente de validation.</p>
        <?php else: ?>
     <ul class="validation-list">
    <?php foreach ($artistesEnAttente as $artiste): ?>
        <?php
        $idArtiste  = (int) $artiste['id'];
        $nomArtiste = $artiste['nom'] ?? '';
        ?>
        <li class="validation-item">
            <a class="validation-artist-link" href="artiste.php?id=<?= $idArtiste ?>">
                <?= htmlspecialchars($nomArtiste, ENT_QUOTES, 'UTF-8') ?>
            </a>
            <span class="validation-date">En vérification</span>
        </li>
    <?php endforeach; ?>
</ul>
        <?php endif; ?>
    </main>

    <?php include 'view/footer.php'; ?>
</body>
</html>