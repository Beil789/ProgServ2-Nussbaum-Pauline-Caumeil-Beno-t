<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Accès réservé aux utilisateurs connectés
if (empty($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}

require_once __DIR__ . '/../src/lang/multilingue.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/repositories/UserRepository.php';

$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $userRepo = new UserRepository($bdd);
        $supprime = $userRepo->delete((int) $_SESSION['user_id']);

        if ($supprime) {
            $_SESSION = [];
            session_destroy();

            header('Location: index.php');
            exit;
        }

        $erreur = "Impossible de supprimer votre compte pour le moment.";
    } catch (PDOException $e) {
        error_log('Erreur supprimer_compte.php : ' . $e->getMessage());
        $erreur = "Une erreur technique est survenue lors de la suppression du compte.";
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supprimer mon compte — LE SCOPE</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/connexionstyle.css">

</head>
<body>
    <?php include 'view/nav.php'; ?>

    <main class="auth-container">
        <div class="auth-card confirm-card">
            <h1 class="confirm-title">
                Êtes-vous sûr de vouloir supprimer définitivement votre compte ?
            </h1>

            <?php if ($erreur !== null): ?>
                <div class="alert alert-danger" role="alert">
                    <p><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php endif; ?>

            <div class="confirm-actions">
                <a href="profil.php" class="btn btn-teal btn-block">
                    Non, je ne veux pas supprimer mon compte
                </a>

                <form action="supprimer_compte.php" method="POST">
                    <button type="submit" class="btn btn-grey btn-block">
                        Oui, je le souhaite
                    </button>
                </form>
            </div>
        </div>
    </main>

    <?php include 'view/footer.php'; ?>
</body>
</html>