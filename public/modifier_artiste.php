<?php

session_start();
require_once __DIR__ . '/../src/lang/multilingue.php';

if (empty($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/repositories/ArtisteRepository.php';
require_once __DIR__ . '/../src/repositories/ReferenceRepository.php';

$idArtiste = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($idArtiste === null || $idArtiste === false || $idArtiste <= 0) {
    http_response_code(400);
    exit('Identifiant artiste invalide.');
}

$artisteRepo   = new ArtisteRepository($bdd);
$referenceRepo = new ReferenceRepository($bdd);

$artisteExistant = $artisteRepo->findById($idArtiste);
if ($artisteExistant === null) {
    http_response_code(404);
    exit('Page artiste introuvable.');
}

$userId = (int) $_SESSION['user_id'];
$isAdmin = ((int) ($_SESSION['id_role'] ?? 0) === 1);
$isOwner = ($artisteExistant->getIdUser() !== null && (int) $artisteExistant->getIdUser() === $userId);

if (!$isAdmin && !$isOwner) {
    http_response_code(403);
    exit('Accès refusé.');
}

$cantons = $referenceRepo->getCantons();
$metiers = $referenceRepo->getMetiers();
$genres  = $referenceRepo->getGenres();

$erreurs = [];
$modificationReussie = !empty($_SESSION['modification_artiste_reussie']);
unset($_SESSION['modification_artiste_reussie']);

if (empty($_SESSION['modification_artiste_csrf'])) {
    $_SESSION['modification_artiste_csrf'] = bin2hex(random_bytes(32));
}

$donnees = [
    'nom'           => $artisteExistant->getNom(),
    'npa'           => (string) ($artisteExistant->getNpa() ?? ''),
    'localite'      => (string) ($artisteExistant->getLocalite() ?? ''),
    'id_canton'     => (string) $artisteExistant->getIdCanton(),
    'id_metier'     => (string) $artisteExistant->getIdMetier(),
    'email_contact' => $artisteExistant->getEmailContact(),
    'lien'          => (string) ($artisteExistant->getLien() ?? ''),
    'url_insta'     => (string) ($artisteExistant->getUrlInsta() ?? ''),
    'url_youtube'   => (string) ($artisteExistant->getUrlYoutube() ?? ''),
    'url_tiktok'    => (string) ($artisteExistant->getUrlTiktok() ?? ''),
    'url_facebook'  => (string) ($artisteExistant->getUrlFacebook() ?? ''),
    'description'   => (string) ($artisteExistant->getDescription() ?? ''),
];
$genresSelectionnes = $artisteRepo->getGenreIdsByArtisteId($idArtiste);
$anciennePhoto = (string) ($artisteExistant->getPhoto() ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $champs = [
        'nom', 'npa', 'localite', 'id_canton', 'id_metier', 'email_contact',
        'lien', 'url_insta', 'url_youtube', 'url_tiktok', 'url_facebook', 'description',
    ];
    foreach ($champs as $champ) {
        $donnees[$champ] = is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : '';
    }

    $genresPostes = $_POST['genres'] ?? [];
    $genresSelectionnes = is_array($genresPostes)
        ? array_values(array_unique(array_map('intval', array_filter($genresPostes, 'is_numeric'))))
        : [];

    if (!hash_equals($_SESSION['modification_artiste_csrf'], $_POST['_csrf'] ?? '')) {
        $erreurs[] = $t['artist_form_invalid'] ?? 'Requête invalide.';
    }
    if ($donnees['nom'] === '' || preg_match_all('/./us', $donnees['nom']) > 150) {
        $erreurs[] = $t['artist_name_invalid'] ?? 'Nom invalide.';
    }
    if (!filter_var($donnees['email_contact'], FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = $t['artist_email_invalid'] ?? 'Email invalide.';
    }
    if ($donnees['description'] === '' || preg_match_all('/./us', $donnees['description']) > 2000) {
        $erreurs[] = $t['artist_description_invalid'] ?? 'Description invalide.';
    }
    if ($donnees['npa'] !== '' && !preg_match('/^\d{4}$/', $donnees['npa'])) {
        $erreurs[] = $t['artist_postal_code_invalid'] ?? 'NPA invalide.';
    }

    $idsCantons = array_map(fn($c) => $c->getIdCanton(), $cantons);
    $idsMetiers = array_map(fn($m) => $m->getIdMetier(), $metiers);
    $idsGenres  = array_map(fn($g) => $g->getIdGenre(), $genres);

    if (!in_array((int) $donnees['id_canton'], $idsCantons, true)) {
        $erreurs[] = $t['artist_canton_required'] ?? 'Canton requis.';
    }
    if (!in_array((int) $donnees['id_metier'], $idsMetiers, true)) {
        $erreurs[] = $t['artist_profession_required'] ?? 'Métier requis.';
    }
    if ($genresSelectionnes === [] || array_diff($genresSelectionnes, $idsGenres)) {
        $erreurs[] = $t['artist_genre_required'] ?? 'Au moins un genre est requis.';
    }

    foreach (['lien', 'url_insta', 'url_youtube', 'url_tiktok', 'url_facebook'] as $champ) {
        if ($donnees[$champ] !== '' && !filter_var($donnees[$champ], FILTER_VALIDATE_URL)) {
            $erreurs[] = $t['artist_url_invalid'] ?? 'URL invalide.';
            break;
        }
    }

    $photo = $_FILES['photo'] ?? null;
    $uploadNouvellePhoto = is_array($photo) && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $nouvelleImageInfo = false;

    if ($uploadNouvellePhoto) {
        $nouvelleImageInfo = ($photo['error'] === UPLOAD_ERR_OK) ? @getimagesize($photo['tmp_name']) : false;
        if (
            !$nouvelleImageInfo
            || !in_array($nouvelleImageInfo['mime'], ['image/png', 'image/jpeg'], true)
            || $nouvelleImageInfo[0] !== 400
            || $nouvelleImageInfo[1] !== 500
        ) {
            $erreurs[] = $t['artist_photo_invalid'] ?? 'Image invalide (PNG/JPEG 400x500 requis).';
        }
    }

    if ($erreurs === []) {
        $cheminPhotoFinale = $anciennePhoto;
        $nouveauCheminRelatif = null;
        $nouveauCheminAbsolu = null;

        if ($uploadNouvellePhoto && $nouvelleImageInfo !== false) {
            $repertoire = __DIR__ . '/uploads/artistes';
            if (!is_dir($repertoire)) {
                mkdir($repertoire, 0755, true);
            }
            $extension = $nouvelleImageInfo['mime'] === 'image/png' ? '.png' : '.jpg';
            $nomFichier = bin2hex(random_bytes(16)) . $extension;
            $nouveauCheminAbsolu = $repertoire . '/' . $nomFichier;
            $nouveauCheminRelatif = 'uploads/artistes/' . $nomFichier;

            if (!move_uploaded_file($photo['tmp_name'], $nouveauCheminAbsolu)) {
                $erreurs[] = $t['artist_form_unavailable'] ?? 'Erreur lors de l’envoi de la photo.';
            } else {
                $cheminPhotoFinale = $nouveauCheminRelatif;
            }
        }

        if ($erreurs === []) {
            $artisteMaj = new Artiste([
                'id'             => $idArtiste,
                'nom'            => $donnees['nom'],
                'email_contact'  => $donnees['email_contact'],
                'description'    => $donnees['description'],
                'photo'          => $cheminPhotoFinale,
                'npa'            => $donnees['npa'] !== '' ? $donnees['npa'] : null,
                'localite'       => $donnees['localite'] !== '' ? $donnees['localite'] : null,
                'lien'           => $donnees['lien'] !== '' ? $donnees['lien'] : null,
                'url_insta'      => $donnees['url_insta'] !== '' ? $donnees['url_insta'] : null,
                'url_facebook'   => $donnees['url_facebook'] !== '' ? $donnees['url_facebook'] : null,
                'url_youtube'    => $donnees['url_youtube'] !== '' ? $donnees['url_youtube'] : null,
                'url_tiktok'     => $donnees['url_tiktok'] !== '' ? $donnees['url_tiktok'] : null,
                'id_utilisateur' => $artisteExistant->getIdUser(),
                'id_metier'      => (int) $donnees['id_metier'],
                'id_canton'      => (int) $donnees['id_canton'],
                'id_statut'      => $artisteExistant->getIdStatut(),
            ]);

            try {
                $bdd->beginTransaction();

                if (!$artisteRepo->update($artisteMaj)) {
                    throw new RuntimeException('Update failed');
                }
                $artisteRepo->syncGenres($idArtiste, $genresSelectionnes);

                $bdd->commit();

                // Suppression de l'ancienne photo uniquement après validation en BDD
                if ($uploadNouvellePhoto && $anciennePhoto !== '' && $anciennePhoto !== $nouveauCheminRelatif) {
                    $ancienFichierAbsolu = realpath(__DIR__ . '/' . ltrim($anciennePhoto, '/'));
                    $dossierUploads = realpath(__DIR__ . '/uploads/artistes');
                    if (
                        $ancienFichierAbsolu !== false
                        && $dossierUploads !== false
                        && str_starts_with($ancienFichierAbsolu, $dossierUploads . DIRECTORY_SEPARATOR)
                        && is_file($ancienFichierAbsolu)
                    ) {
                        @unlink($ancienFichierAbsolu);
                    }
                }

                $_SESSION['modification_artiste_reussie'] = true;
                $_SESSION['modification_artiste_csrf'] = bin2hex(random_bytes(32));
                header('Location: modifier_artiste.php?id=' . $idArtiste);
                exit;
            } catch (Throwable $exception) {
                if ($bdd->inTransaction()) {
                    $bdd->rollBack();
                }
                if ($nouveauCheminAbsolu !== null && is_file($nouveauCheminAbsolu)) {
                    @unlink($nouveauCheminAbsolu);
                }
                error_log('Erreur modifier_artiste.php : ' . $exception->getMessage());
                $erreurs[] = $t['artist_form_unavailable'] ?? 'Une erreur est survenue.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars((string) $language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars((string) ($t['artist_edit_title'] ?? 'Modifier la page artiste'), ENT_QUOTES, 'UTF-8') ?> - LE SCOPE</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/creationstyle.css">
    <script type="module" src="js/uploadphoto.js"></script>
</head>
<body>
    <?php include 'view/nav.php'; ?>

    <main class="creation-main">
        <section class="creation-panel" aria-labelledby="modification-title">
            <div class="creation-heading">
                <a class="back-link" href="profil.php" aria-label="<?= htmlspecialchars((string) ($t['back_home'] ?? 'Retour'), ENT_QUOTES, 'UTF-8') ?>">←</a>
                <h1 id="modification-title"><?= htmlspecialchars((string) ($t['artist_edit_title'] ?? 'Modifier la page artiste'), ENT_QUOTES, 'UTF-8') ?></h1>
            </div>

            <?php if ($modificationReussie): ?>
                <div class="form-alert form-alert--success" role="status">
                    <p><?= htmlspecialchars((string) ($t['artist_edit_success'] ?? 'Page artiste mise à jour avec succès.'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p><a href="artiste.php?id=<?= $idArtiste ?>">Voir ma page artiste</a></p>
                </div>
            <?php endif; ?>

            <?php if ($erreurs !== []): ?>
                <div class="form-alert form-alert--error" role="alert">
                    <?php foreach (array_unique($erreurs) as $erreur): ?>
                        <p><?= htmlspecialchars((string) $erreur, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form class="creation-form" action="modifier_artiste.php?id=<?= $idArtiste ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $_SESSION['modification_artiste_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                <input class="creation-input" type="text" name="nom" maxlength="150" required
                    placeholder="<?= htmlspecialchars((string) $t['artist_name'], ENT_QUOTES, 'UTF-8') ?>*"
                    value="<?= htmlspecialchars((string) $donnees['nom'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="creation-row">
                    <input class="creation-input" type="text" name="npa" inputmode="numeric" maxlength="4"
                        placeholder="NPA" value="<?= htmlspecialchars((string) $donnees['npa'], ENT_QUOTES, 'UTF-8') ?>">
                    <input class="creation-input" type="text" name="localite" maxlength="100"
                        placeholder="<?= htmlspecialchars((string) $t['artist_locality'], ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars((string) $donnees['localite'], ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <label class="select-wrap">
                    <select class="creation-input" name="id_canton" required>
                        <option value="" disabled <?= $donnees['id_canton'] === '' ? 'selected' : '' ?>><?= htmlspecialchars((string) $t['artist_canton'], ENT_QUOTES, 'UTF-8') ?>*</option>
                        <?php foreach ($cantons as $canton): ?>
                            <option value="<?= $canton->getIdCanton() ?>" <?= $donnees['id_canton'] === (string) $canton->getIdCanton() ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) ($t['canton_names'][$canton->getNom()] ?? $canton->getNom()), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="select-arrow" aria-hidden="true">↓</span>
                </label>

                <label class="select-wrap">
                    <select class="creation-input" name="id_metier" required>
                        <option value="" disabled <?= $donnees['id_metier'] === '' ? 'selected' : '' ?>><?= htmlspecialchars((string) $t['artist_profession'], ENT_QUOTES, 'UTF-8') ?>*</option>
                        <?php foreach ($metiers as $metier): ?>
                            <option value="<?= $metier->getIdMetier() ?>" <?= $donnees['id_metier'] === (string) $metier->getIdMetier() ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) ($t['profession_names'][$metier->getNom()] ?? $metier->getNom()), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="select-arrow" aria-hidden="true">↓</span>
                </label>

                <div class="genre-section">
                    <p class="genre-legend"><?= htmlspecialchars((string) $t['artist_genre'], ENT_QUOTES, 'UTF-8') ?>*</p>
                    <div class="genre-options">
                        <?php foreach ($genres as $genre): ?>
                            <label class="genre-option">
                                <input type="checkbox" name="genres[]" value="<?= $genre->getIdGenre() ?>"
                                    <?= in_array($genre->getIdGenre(), $genresSelectionnes, true) ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars((string) ($t['genre_names'][$genre->getNom()] ?? $genre->getNom()), ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <input class="creation-input" type="email" name="email_contact" maxlength="150" required
                    placeholder="<?= htmlspecialchars((string) $t['artist_email'], ENT_QUOTES, 'UTF-8') ?>*"
                    value="<?= htmlspecialchars((string) $donnees['email_contact'], ENT_QUOTES, 'UTF-8') ?>">
                <input class="creation-input" type="url" name="lien"
                    placeholder="<?= htmlspecialchars((string) $t['artist_link'], ENT_QUOTES, 'UTF-8') ?>"
                    value="<?= htmlspecialchars((string) $donnees['lien'], ENT_QUOTES, 'UTF-8') ?>">
                <input class="creation-input" type="url" name="url_insta"
                    placeholder="URL Instagram" value="<?= htmlspecialchars((string) $donnees['url_insta'], ENT_QUOTES, 'UTF-8') ?>">
                <input class="creation-input" type="url" name="url_youtube"
                    placeholder="URL YouTube" value="<?= htmlspecialchars((string) $donnees['url_youtube'], ENT_QUOTES, 'UTF-8') ?>">
                <input class="creation-input" type="url" name="url_tiktok"
                    placeholder="URL TikTok" value="<?= htmlspecialchars((string) $donnees['url_tiktok'], ENT_QUOTES, 'UTF-8') ?>">
                <input class="creation-input" type="url" name="url_facebook"
                    placeholder="URL Facebook" value="<?= htmlspecialchars((string) $donnees['url_facebook'], ENT_QUOTES, 'UTF-8') ?>">

                <textarea class="creation-input creation-description" name="description" maxlength="2000" required
                    placeholder="<?= htmlspecialchars((string) $t['artist_description'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $donnees['description'], ENT_QUOTES, 'UTF-8') ?></textarea>

                <div class="photo-upload">
                    <label class="photo-picker" for="photo" id="photo-picker">
                        <?php if ($anciennePhoto !== ''): ?>
                            <img id="photo-preview" class="photo-preview" src="<?= htmlspecialchars($anciennePhoto, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($donnees['nom'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="photo-placeholder" id="photo-placeholder" aria-hidden="true" hidden>+</span>
                        <?php else: ?>
                            <img id="photo-preview" class="photo-preview" alt="" hidden>
                            <span class="photo-placeholder" id="photo-placeholder" aria-hidden="true">+</span>
                        <?php endif; ?>
                    </label>
                    <div class="photo-instructions">
                        <label for="photo"><?= htmlspecialchars((string) $t['artist_photo_instructions'], ENT_QUOTES, 'UTF-8') ?></label>
                        <span><?= htmlspecialchars((string) $t['artist_photo_dimensions'], ENT_QUOTES, 'UTF-8') ?></span>
                        <p class="photo-status" id="photo-status" aria-live="polite"></p>
                    </div>
                    <input class="photo-input" type="file" name="photo" id="photo" accept="image/png,image/jpeg">
                </div>

                <button class="creation-submit" type="submit"><?= htmlspecialchars((string) ($t['artist_edit_submit'] ?? 'Modifier la page'), ENT_QUOTES, 'UTF-8') ?></button>
                <a class="creation-delete-link" href="supprimer_artiste.php?id=<?= $idArtiste ?>">
                    <?= htmlspecialchars((string) ($t['artist_delete'] ?? 'Supprimer la page'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </form>
        </section>
    </main>

    <?php include __DIR__ . '/view/footer.php'; ?>
</body>
</html>