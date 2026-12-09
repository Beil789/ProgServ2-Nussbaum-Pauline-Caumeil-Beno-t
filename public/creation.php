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

$erreurs = [];
$referenceRepo = new ReferenceRepository($bdd);
$cantons = $referenceRepo->getCantons();
$metiers = $referenceRepo->getMetiers();
$genres = $referenceRepo->getGenres();
$creationReussie = !empty($_SESSION['creation_artiste_reussie']);
unset($_SESSION['creation_artiste_reussie']);

if (empty($_SESSION['creation_artiste_csrf'])) {
	$_SESSION['creation_artiste_csrf'] = bin2hex(random_bytes(32));
}

$champs = ['nom', 'npa', 'localite', 'id_canton', 'id_metier', 'email_contact', 'lien', 'url_insta', 'url_youtube', 'url_tiktok', 'url_facebook', 'description'];
$donnees = array_fill_keys($champs, '');
$genresSelectionnes = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	foreach ($champs as $champ) {
		$donnees[$champ] = is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : '';
	}

	$genresPostes = $_POST['genres'] ?? [];
	$genresSelectionnes = is_array($genresPostes)
		? array_map('intval', array_filter($genresPostes, 'is_numeric'))
		: [];
	$genresSelectionnes = array_values(array_unique($genresSelectionnes));

	if (!hash_equals($_SESSION['creation_artiste_csrf'], $_POST['_csrf'] ?? '')) {
		$erreurs[] = $t['artist_form_invalid'];
	}
	if ($donnees['nom'] === '' || preg_match_all('/./us', $donnees['nom']) > 150) {
		$erreurs[] = $t['artist_name_invalid'];
	}
	if (!filter_var($donnees['email_contact'], FILTER_VALIDATE_EMAIL)) {
		$erreurs[] = $t['artist_email_invalid'];
	}
	if ($donnees['description'] === '' || preg_match_all('/./us', $donnees['description']) > 2000) {
		$erreurs[] = $t['artist_description_invalid'];
	}
	if ($donnees['npa'] !== '' && !preg_match('/^\d{4}$/', $donnees['npa'])) {
		$erreurs[] = $t['artist_postal_code_invalid'];
	}

	$idsCantons = array_map(fn($canton) => $canton->getIdCanton(), $cantons);
	$idsMetiers = array_map(fn($metier) => $metier->getIdMetier(), $metiers);
	$idsGenres = array_map(fn($genre) => $genre->getIdGenre(), $genres);
	if (!in_array((int) $donnees['id_canton'], $idsCantons, true)) {
		$erreurs[] = $t['artist_canton_required'];
	}
	if (!in_array((int) $donnees['id_metier'], $idsMetiers, true)) {
		$erreurs[] = $t['artist_profession_required'];
	}
	if ($genresSelectionnes === [] || array_diff($genresSelectionnes, $idsGenres)) {
		$erreurs[] = $t['artist_genre_required'];
	}

	foreach (['lien', 'url_insta', 'url_youtube', 'url_tiktok', 'url_facebook'] as $champ) {
		if ($donnees[$champ] !== '' && !filter_var($donnees[$champ], FILTER_VALIDATE_URL)) {
			$erreurs[] = $t['artist_url_invalid'];
			break;
		}
	}

	$photo = $_FILES['photo'] ?? null;
	$image = $photo && $photo['error'] === UPLOAD_ERR_OK ? @getimagesize($photo['tmp_name']) : false;
	if (!$image || !in_array($image['mime'], ['image/png', 'image/jpeg'], true)
		|| $image[0] !== 400 || $image[1] !== 500) {
		$erreurs[] = $t['artist_photo_invalid'];
	}

	if ($erreurs === []) {
		$repertoire = __DIR__ . '/uploads/artistes';
		if (!is_dir($repertoire)) {
			mkdir($repertoire, 0755, true);
		}
		$nomFichier = bin2hex(random_bytes(16)) . ($image['mime'] === 'image/png' ? '.png' : '.jpg');
		$chemin = $repertoire . '/' . $nomFichier;

		if (move_uploaded_file($photo['tmp_name'], $chemin)) {
			$artiste = new Artiste($donnees + [
				'photo' => 'uploads/artistes/' . $nomFichier,
				'id_utilisateur' => (int) $_SESSION['user_id'],
				'id_statut' => 2,
			]);
			$artisteRepo = new ArtisteRepository($bdd);

			try {
				if ($artisteRepo->create($artiste, $genresSelectionnes) === 0) {
					throw new RuntimeException('Creation failed');
				}
				$_SESSION['creation_artiste_reussie'] = true;
				$_SESSION['creation_artiste_csrf'] = bin2hex(random_bytes(32));
				header('Location: creation.php');
				exit;
			} catch (Throwable $exception) {
				unlink($chemin);
				error_log($exception->getMessage());
				$erreurs[] = $t['artist_form_unavailable'];
			}
		} else {
			$erreurs[] = $t['artist_form_unavailable'];
		}
	}
}

$escape = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="<?= $escape($language) ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $escape($t['artist_creation_title']) ?> - LE SCOPE</title>
	<link rel="stylesheet" href="css/styles.css">
	<link rel="stylesheet" href="css/creationstyle.css">
</head>
<body>
	<header class="creation-header">
		<a class="creation-logo" href="index.php" aria-label="LE SCOPE">LE SCOPE</a>
	</header>

	<main class="creation-main">
		<section class="creation-panel" aria-labelledby="creation-title">
			<div class="creation-heading">
				<a class="back-link" href="index.php" aria-label="<?= $escape($t['back_home']) ?>">←</a>
				<h1 id="creation-title"><?= $escape($t['artist_creation_title']) ?></h1>
			</div>

			<?php if ($creationReussie): ?>
				<p class="form-alert form-alert--success" role="status"><?= $escape($t['artist_creation_success']) ?></p>
			<?php endif; ?>

			<?php if ($erreurs !== []): ?>
				<div class="form-alert form-alert--error" role="alert">
					<?php foreach (array_unique($erreurs) as $erreur): ?>
						<p><?= $escape($erreur) ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<form class="creation-form" action="creation.php" method="post" enctype="multipart/form-data">
				<input type="hidden" name="_csrf" value="<?= $escape($_SESSION['creation_artiste_csrf']) ?>">

				<input class="creation-input" type="text" name="nom" maxlength="150" required
					placeholder="<?= $escape($t['artist_name']) ?>*" aria-label="<?= $escape($t['artist_name']) ?>"
					value="<?= $escape($donnees['nom']) ?>">

				<div class="creation-row">
					<input class="creation-input" type="text" name="npa" inputmode="numeric" maxlength="4"
						placeholder="NPA" aria-label="NPA" value="<?= $escape($donnees['npa']) ?>">
					<input class="creation-input" type="text" name="localite" maxlength="100"
						placeholder="<?= $escape($t['artist_locality']) ?>" aria-label="<?= $escape($t['artist_locality']) ?>"
						value="<?= $escape($donnees['localite']) ?>">
				</div>

				<label class="select-wrap">
					<span class="visually-hidden"><?= $escape($t['artist_canton']) ?>*</span>
					<select class="creation-input" name="id_canton" required>
						<option value="" disabled <?= $donnees['id_canton'] === '' ? 'selected' : '' ?>><?= $escape($t['artist_canton']) ?>*</option>
						<?php foreach ($cantons as $canton): ?>
							<option value="<?= $canton->getIdCanton() ?>" <?= $donnees['id_canton'] === (string) $canton->getIdCanton() ? 'selected' : '' ?>>
								<?= $escape($t['canton_names'][$canton->getNom()] ?? $canton->getNom()) ?>
							</option>
						<?php endforeach; ?>
					</select>
					<span class="select-arrow" aria-hidden="true">↓</span>
				</label>

				<label class="select-wrap">
					<span class="visually-hidden"><?= $escape($t['artist_profession']) ?>*</span>
					<select class="creation-input" name="id_metier" required>
						<option value="" disabled <?= $donnees['id_metier'] === '' ? 'selected' : '' ?>><?= $escape($t['artist_profession']) ?>*</option>
						<?php foreach ($metiers as $metier): ?>
							<option value="<?= $metier->getIdMetier() ?>" <?= $donnees['id_metier'] === (string) $metier->getIdMetier() ? 'selected' : '' ?>>
								<?= $escape($t['profession_names'][$metier->getNom()] ?? $metier->getNom()) ?>
							</option>
						<?php endforeach; ?>
					</select>
					<span class="select-arrow" aria-hidden="true">↓</span>
				</label>

				<details class="genre-picker" <?= $genresSelectionnes !== [] ? 'open' : '' ?>>
					<summary><?= $escape($t['artist_genre']) ?>*</summary>
					<div class="genre-options">
						<?php foreach ($genres as $genre): ?>
							<label class="genre-option">
								<input type="checkbox" name="genres[]" value="<?= $genre->getIdGenre() ?>"
									<?= in_array($genre->getIdGenre(), $genresSelectionnes, true) ? 'checked' : '' ?>>
								<span><?= $escape($t['genre_names'][$genre->getNom()] ?? $genre->getNom()) ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</details>

				<input class="creation-input" type="email" name="email_contact" maxlength="150" required
					placeholder="<?= $escape($t['artist_email']) ?>*" aria-label="<?= $escape($t['artist_email']) ?>"
					value="<?= $escape($donnees['email_contact']) ?>">
				<input class="creation-input" type="url" name="lien"
					placeholder="<?= $escape($t['artist_link']) ?>" aria-label="<?= $escape($t['artist_link']) ?>"
					value="<?= $escape($donnees['lien']) ?>">
				<input class="creation-input" type="url" name="url_insta"
					placeholder="URL Instagram" aria-label="URL Instagram" value="<?= $escape($donnees['url_insta']) ?>">
				<input class="creation-input" type="url" name="url_youtube"
					placeholder="URL YouTube" aria-label="URL YouTube" value="<?= $escape($donnees['url_youtube']) ?>">
				<input class="creation-input" type="url" name="url_tiktok"
					placeholder="URL TikTok" aria-label="URL TikTok" value="<?= $escape($donnees['url_tiktok']) ?>">
				<input class="creation-input" type="url" name="url_facebook"
					placeholder="URL Facebook" aria-label="URL Facebook" value="<?= $escape($donnees['url_facebook']) ?>">

				<textarea class="creation-input creation-description" name="description" maxlength="2000" required
					placeholder="<?= $escape($t['artist_description']) ?>" aria-label="<?= $escape($t['artist_description']) ?>"><?= $escape($donnees['description']) ?></textarea>

				<div class="photo-upload">
					<label class="photo-picker" for="photo">
						<span class="photo-placeholder" aria-hidden="true">+</span>
					</label>
					<div class="photo-instructions">
						<label for="photo"><?= $escape($t['artist_photo_instructions']) ?></label>
						<span><?= $escape($t['artist_photo_dimensions']) ?></span>
					</div>
					<input class="photo-input" type="file" name="photo" id="photo" accept="image/png,image/jpeg" required>
				</div>

				<button class="creation-submit" type="submit"><?= $escape($t['artist_submit']) ?></button>
			</form>
		</section>
	</main>

	<?php include __DIR__ . '/view/footer.php'; ?>
</body>
</html>
