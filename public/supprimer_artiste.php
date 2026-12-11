<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../src/lang/multilingue.php';

if (empty($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/repositories/ArtisteRepository.php';

$idArtiste = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($idArtiste === null || $idArtiste === false || $idArtiste <= 0) {
    header('Location: index.php');
    exit;
}

$artisteRepo = new ArtisteRepository($bdd);
$artiste = $artisteRepo->findById($idArtiste);

if ($artiste === null) {
    header('Location: index.php');
    exit;
}

$currentUserId = (int) $_SESSION['user_id'];
$estAdmin = ((int) ($_SESSION['id_role'] ?? 0) === 1);
$estProprietaire = ($artiste->getIdUser() !== null) && ((int) $artiste->getIdUser() === $currentUserId);

// Seul le propriétaire de la page artiste ou un administrateur peut la supprimer
if (!$estProprietaire && !$estAdmin) {
    http_response_code(403);
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['supprimer_artiste_csrf'])) {
    $_SESSION['supprimer_artiste_csrf'] = bin2hex(random_bytes(32));
}

$messageErreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['supprimer_artiste_csrf'], $_POST['_csrf'] ?? '')) {
        $messageErreur = "La requête est invalide. Veuillez réessayer.";
    } else {
        $photoRelative = trim((string) ($artiste->getPhoto() ?? ''));

        try {
            if (!$artisteRepo->delete($idArtiste)) {
                throw new RuntimeException('Suppression de la page artiste impossible.');
            }

            // Suppression physique du fichier photo s'il existe dans uploads/artistes
            if ($photoRelative !== '' && str_starts_with($photoRelative, 'uploads/artistes/')) {
                $cheminPhoto = __DIR__ . '/' . $photoRelative;
                if (is_file($cheminPhoto)) {
                    unlink($cheminPhoto);
                }
            }

            unset($_SESSION['supprimer_artiste_csrf']);
            header('Location: profil.php');
            exit;
        } catch (Throwable $exception) {
            error_log('Erreur suppression artiste #' . $idArtiste . ' : ' . $exception->getMessage());
            $messageErreur = "Une erreur est survenue lors de la suppression de la page.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars((string) $language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supprimer ma page artiste — LE SCOPE</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/connexionstyle.css">
</head>
<body>
    <?php include 'view/nav.php'; ?>

    <main class="auth-container">
        <section class="auth-card confirm-card" aria-labelledby="confirm-delete-artist-title">
            <h1 id="confirm-delete-artist-title" class="confirm-title">
                Êtes-vous sûr de vouloir supprimer définitivement votre page ?
            </h1>

            <?php if ($messageErreur !== null): ?>
                <div class="alert alert-danger" role="alert">
                    <p><?= htmlspecialchars($messageErreur, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="supprimer_artiste.php?id=<?= $idArtiste ?>" class="confirm-actions">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $_SESSION['supprimer_artiste_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                <a href="profil.php?id=<?= $idArtiste ?>" class="btn-teal btn-block">
                    Non, je ne veux pas supprimer ma page
                </a>

                <button type="submit" class="btn-grey btn-block">
                    Oui, je le souhaite
                </button>
            </form>
        </section>
    </main>

    <?php include 'view/footer.php'; ?>
</body>
</html>