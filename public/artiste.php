<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../src/lang/multilingue.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/repositories/ArtisteRepository.php';
require_once __DIR__ . '/../src/mail/artiste_mail.php';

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

$currentUserId = !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$estConnecte = $currentUserId !== null;
$estAdmin = ((int) ($_SESSION['id_role'] ?? 0) === 1);
$estProprietaire = $estConnecte && ($artiste->getIdUser() !== null) && ((int) $artiste->getIdUser() === $currentUserId);
$peutVoirDetailsPrives = $estProprietaire || $estAdmin;

$details = $artisteRepo->getDetailsAffichage(
    (int) $artiste->getIdCanton(),
    (int) $artiste->getIdMetier(),
    (int) $artiste->getIdStatut()
);
$statutNom = (string) ($details['statut_nom'] ?? '');
$estPublie = ($statutNom === 'publié') || ((int) $artiste->getIdStatut() === 1);

// Un visiteur (ni propriétaire, ni admin) ne peut pas voir une page non publiée
if (!$estPublie && !$peutVoirDetailsPrives) {
    header('Location: index.php');
    exit;
}

$messageErreur = null;

// Traitement des actions POST (like, favori, validation/refus admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'like' || $action === 'favori') {
        if (!$estConnecte) {
            header('Location: connexion.php');
            exit;
        }

        try {
            if ($action === 'like') {
                $artisteRepo->toggleLike($idArtiste, $currentUserId);
            } else {
                $artisteRepo->toggleFavorite($idArtiste, $currentUserId);
            }
            header('Location: artiste.php?id=' . $idArtiste);
            exit;
        } catch (PDOException $e) {
            error_log('Erreur action ' . $action . ' : ' . $e->getMessage());
            $messageErreur = "Impossible d'enregistrer cette action.";
        }
    } elseif ($action === 'valider' || $action === 'refuser') {
        if (!$estAdmin) {
            http_response_code(403);
            header('Location: index.php');
            exit;
        }

     try {
            if ($action === 'valider') {
                $artisteRepo->validerArtiste($idArtiste);
            } else {
                $artisteRepo->refuserArtiste($idArtiste);
            }

            try {
                envoyerMailModerationArtiste(
                    (string) ($artiste->getEmailContact() ?? ''),
                    (string) $artiste->getNom(),
                    $idArtiste,
                    $action
                );
            } catch (Throwable $mailException) {
                error_log('Erreur envoi mail modération (' . $action . ') : ' . $mailException->getMessage());
            }

            header('Location: artiste.php?id=' . $idArtiste);
            exit;
        } catch (PDOException $e) {
            error_log('Erreur modération ' . $action . ' : ' . $e->getMessage());
            $messageErreur = "Impossible de mettre à jour le statut de la page.";
        }
    }
}

// Recharger l'artiste après éventuelle mise à jour
$artiste = $artisteRepo->findById($idArtiste);
$details = $artisteRepo->getDetailsAffichage(
    (int) $artiste->getIdCanton(),
    (int) $artiste->getIdMetier(),
    (int) $artiste->getIdStatut()
);
$statutNom = (string) ($details['statut_nom'] ?? '');
$estEnVerification = ($statutNom === 'en vérification') || ((int) $artiste->getIdStatut() === 2);

$genresArtiste = $artisteRepo->getGenreNamesByArtisteId($idArtiste);
$nbLikes = $artisteRepo->countLikes($idArtiste);
$aLike = $estConnecte ? $artisteRepo->hasUserLiked($idArtiste, $currentUserId) : false;
$estFavori = $estConnecte ? $artisteRepo->isFavorite($idArtiste, $currentUserId) : false;

$npa = trim((string) ($artiste->getNpa() ?? ''));
$localite = trim((string) ($artiste->getLocalite() ?? ''));
$villeAffichage = trim(implode(', ', array_filter([$npa, $localite])));
$cantonNom = trim((string) ($details['canton_nom'] ?? ''));
$metierNom = trim((string) ($details['metier_nom'] ?? ''));
$emailContact = trim((string) ($artiste->getEmailContact() ?? ''));
$lienSite = trim((string) ($artiste->getLien() ?? ''));
$description = trim((string) ($artiste->getDescription() ?? ''));
$photoChemin = trim((string) ($artiste->getPhoto() ?? ''));

$reseaux = array_filter([
    'Instagram' => trim((string) ($artiste->getUrlInsta() ?? '')),
    'YouTube'   => trim((string) ($artiste->getUrlYoutube() ?? '')),
    'TikTok'    => trim((string) ($artiste->getUrlTiktok() ?? '')),
    'Facebook'  => trim((string) ($artiste->getUrlFacebook() ?? '')),
], static fn(string $url): bool => $url !== '');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars((string) $language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) $artiste->getNom(), ENT_QUOTES, 'UTF-8') ?> — LE SCOPE</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/artistestyle.css">
</head>
<body>
    <?php include 'view/nav.php'; ?>

    <main class="artiste-page">
        <?php if ($messageErreur !== null): ?>
            <p class="artiste-error" role="alert"><?= htmlspecialchars($messageErreur, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($peutVoirDetailsPrives): ?>
            <div class="artiste-top-actions">
                <a class="btn-modifier" href="modifier_artiste.php?id=<?= $idArtiste ?>">Modifier la page</a>
            </div>
        <?php endif; ?>

        <header class="artiste-header">
            <a class="artiste-back" href="index.php" aria-label="<?= htmlspecialchars((string) ($t['back_home'] ?? 'Retour'), ENT_QUOTES, 'UTF-8') ?>">←</a>
            <h1 class="artiste-title"><?= htmlspecialchars((string) $artiste->getNom(), ENT_QUOTES, 'UTF-8') ?></h1>

            <div class="artiste-social-actions">
                <?php if ($estConnecte): ?>
                    <form method="post" action="artiste.php?id=<?= $idArtiste ?>">
                        <input type="hidden" name="action" value="like">
                        <button type="submit" class="btn-like <?= $aLike ? 'is-active' : '' ?>" aria-pressed="<?= $aLike ? 'true' : 'false' ?>">
                            <span><?= $nbLikes ?></span>
                            <span aria-hidden="true">♡</span>
                        </button>
                    </form>

                    <form method="post" action="artiste.php?id=<?= $idArtiste ?>">
                        <input type="hidden" name="action" value="favori">
                        <button type="submit" class="btn-favori <?= $estFavori ? 'is-active' : '' ?>" aria-pressed="<?= $estFavori ? 'true' : 'false' ?>" aria-label="Favori">
                            <span aria-hidden="true">☆</span>
                        </button>
                    </form>
                <?php else: ?>
                    <a class="btn-like" href="connexion.php" title="Connectez-vous pour liker">
                        <span><?= $nbLikes ?></span>
                        <span aria-hidden="true">♡</span>
                    </a>
                    <a class="btn-favori" href="connexion.php" title="Connectez-vous pour ajouter aux favoris" aria-label="Favori">
                        <span aria-hidden="true">☆</span>
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <section class="artiste-main-grid">
            <div class="artiste-photo-wrap">
                <?php if ($photoChemin !== ''): ?>
                    <img class="artiste-photo" src="<?= htmlspecialchars($photoChemin, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $artiste->getNom(), ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
            </div>

            <div class="artiste-infos">
                <?php if ($genresArtiste !== []): ?>
                    <p><strong>Genre :</strong> <?= htmlspecialchars(implode(', ', $genresArtiste), ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <?php if ($metierNom !== ''): ?>
                    <p><strong>Métier :</strong> <?= htmlspecialchars($metierNom, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <?php if ($villeAffichage !== ''): ?>
                    <p><strong>Ville :</strong> <?= htmlspecialchars($villeAffichage, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <?php if ($cantonNom !== ''): ?>
                    <p><strong>Canton :</strong> <?= htmlspecialchars($cantonNom, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <?php if ($emailContact !== ''): ?>
                    <p>
                        <strong>Contact :</strong>
                        <a href="mailto:<?= htmlspecialchars($emailContact, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($emailContact, ENT_QUOTES, 'UTF-8') ?></a>
                    </p>
                <?php endif; ?>

                <?php if ($lienSite !== ''): ?>
                    <p>
                        <strong>Lien :</strong>
                        <a href="<?= htmlspecialchars($lienSite, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($lienSite, ENT_QUOTES, 'UTF-8') ?></a>
                    </p>
                <?php endif; ?>

                <?php if ($reseaux !== []): ?>
                    <div class="artiste-reseaux">
                        <h2>Réseaux Sociaux</h2>
                        <?php foreach ($reseaux as $label => $url): ?>
                            <p>
                                <strong><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?> :</strong>
                                <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?></a>
                            </p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($description !== ''): ?>
            <section class="artiste-description">
                <?php foreach (preg_split("/\R{2,}/", $description) as $paragraphe): ?>
                    <?php if (trim($paragraphe) !== ''): ?>
                        <p><?= nl2br(htmlspecialchars(trim($paragraphe), ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php endif; ?>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($peutVoirDetailsPrives): ?>
            <section class="artiste-admin-footer">
                <p class="artiste-statut"><strong>Statut :</strong> <?= htmlspecialchars($statutNom, ENT_QUOTES, 'UTF-8') ?></p>

                <?php if ($estAdmin && $estEnVerification): ?>
                    <div class="artiste-moderation-actions">
                        <form method="post" action="artiste.php?id=<?= $idArtiste ?>">
                            <input type="hidden" name="action" value="valider">
                            <button type="submit" class="btn-valider">Valider la publication</button>
                        </form>

                        <form method="post" action="artiste.php?id=<?= $idArtiste ?>">
                            <input type="hidden" name="action" value="refuser">
                            <button type="submit" class="btn-refuser">Refuser la publication</button>
                        </form>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>

    <?php include 'view/footer.php'; ?>
</body>
</html>