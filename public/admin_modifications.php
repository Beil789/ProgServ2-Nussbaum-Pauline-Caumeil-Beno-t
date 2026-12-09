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

$artisteRepo = new ArtisteRepository($bdd);
$erreurBdd = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['marquer_vu_id'])) {
    $idArtisteVu = filter_var($_POST['marquer_vu_id'], FILTER_VALIDATE_INT);
    if ($idArtisteVu !== false && $idArtisteVu > 0) {
        try {
            $artisteRepo->marquerModifVue($idArtisteVu);
            header('Location: admin_modifications.php');
            exit;
        } catch (PDOException $e) {
            error_log('Erreur marquage modif vue : ' . $e->getMessage());
            $erreurBdd = "Impossible de mettre à jour la modification.";
        }
    }
}

$modifications = [];

try {
    $modifications = $artisteRepo->findModifiesRecemment();
} catch (PDOException $e) {
    error_log('Erreur admin_modifications.php : ' . $e->getMessage());
    $erreurBdd = "Impossible de charger les pages modifiées récemment.";
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifié récemment — LE SCOPE</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/adminstyle.css">
</head>
<body>
    <?php include 'view/nav.php'; ?>

    <main class="modif-container">
        <h1 class="modif-title">Modifié récemment</h1>

        <?php if ($erreurBdd !== null): ?>
            <p class="modif-error"><?= htmlspecialchars($erreurBdd, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif ($modifications === []): ?>
            <p class="modif-empty">Aucune page modifiée récemment.</p>
        <?php else: ?>
            <ul class="modif-list">
                <?php foreach ($modifications as $modif): ?>
                    <?php
                    $idArtiste  = (int) $modif['id'];
                    $nomArtiste = $modif['nom'] ?? '';
                    ?>
                    <li class="modif-item">
                        <div class="modif-left">
                            <form method="POST" action="admin_modifications.php" class="modif-dismiss-form">
                                <input type="hidden" name="marquer_vu_id" value="<?= $idArtiste ?>">
                                <button type="submit" class="modif-dismiss-btn" aria-label="Marquer comme vu" title="Marquer comme vu">
                                    &times;
                                </button>
                            </form>
                            <a class="modif-artist-link" href="artiste.php?id=<?= $idArtiste ?>">
                                <?= htmlspecialchars($nomArtiste, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>

    <?php include 'view/footer.php'; ?>
</body>
</html>