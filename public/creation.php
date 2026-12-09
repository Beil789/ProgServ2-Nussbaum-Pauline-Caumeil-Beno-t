<?php

session_start();
require_once __DIR__ . '/../src/lang/multilingue.php';

if (empty($_SESSION['user_id'])) {
	header('Location: connexion.php');
	exit;
}
// La page vérifie qu'un id utilisateur existe dans la session, si c'est pas le cas elle redirige vers la page de connexion
// exit arrête le script pour éviter que le reste du code s'exécute après la redirection

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/repositories/ArtisteRepository.php';
require_once __DIR__ . '/../src/repositories/ReferenceRepository.php';

$erreurs = [];
$referenceRepo = new ReferenceRepository($bdd);
$cantons = $referenceRepo->getCantons();
$metiers = $referenceRepo->getMetiers();
$genres = $referenceRepo->getGenres();
$creationReussie = !empty($_SESSION['creation_artiste_reussie']); // C’est un message de succès temporaire, souvent appelé flash message. La page lit l’indicateur de réussite puis le supprime de la session, afin qu’il ne réapparaisse pas lors d’une visite ultérieure.
unset($_SESSION['creation_artiste_reussie']);  //  La page lit l’indicateur de réussite puis le supprime de la session, afin qu’il ne réapparaisse pas lors d’une visite ultérieure. 

if (empty($_SESSION['creation_artiste_csrf'])) { // Si le jeton CSRF existe pas dans la session, on le crée.
	$_SESSION['creation_artiste_csrf'] = bin2hex(random_bytes(32)); // Génère un jeton CSRF aléatoire de 32 octets (64 caractères hexadécimaux) pour protéger le formulaire contre les attaques CSRF.
}
// Ce bout de code sert à vérifier que le formulaire vient de la page du site et pas une requête fabriquée de on ne sait pas où.

$champs = ['nom', 'npa', 'localite', 'id_canton', 'id_metier', 'email_contact', 'lien', 'url_insta', 'url_youtube', 'url_tiktok', 'url_facebook', 'description'];
$donnees = array_fill_keys($champs, '');
$genresSelectionnes = []; // Tableau qui contiendra les identifiants des genres sélectionnés.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	foreach ($champs as $champ) {
		$donnees[$champ] = is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : ''; // On récupère les données du formulaire et on les nettoie (trim) pour enlever les espaces inutiles au début et à la fin.
	} // Le traitement se déclenche seulement si la navigateur a envoyé une requête POST.

	$genresPostes = $_POST['genres'] ?? []; // Récupère les genres sélectionnés dans le formulaire. Si aucun genre n'est sélectionné, on obtient un tableau vide.
	$genresSelectionnes = is_array($genresPostes) // Si le tableau $genrePostes est bien un tableau.
		? array_map('intval', array_filter($genresPostes, 'is_numeric')) // On filtre les valeurs pour ne garder que celles qui sont numériques, puis on les convertit en entiers.
		: []; // Si ce n'est pas un tableau, on initialise $genresSelectionnes à un tableau vide.
	$genresSelectionnes = array_values(array_unique($genresSelectionnes));  // On supprime les doublons et on réindexe le tableau. 

	if (!hash_equals($_SESSION['creation_artiste_csrf'], $_POST['_csrf'] ?? '')) { // Vérifie que le jeton de session est celui reçu dans le formulaire.
		$erreurs[] = $t['artist_form_invalid'];  // Si le jeton ne correspond pas, on ajoute un message d'erreur à la liste des erreurs.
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

	foreach (['lien', 'url_insta', 'url_youtube', 'url_tiktok', 'url_facebook'] as $champ) { // Pour chaque lien en tant que champ du formulaire.
		if ($donnees[$champ] !== '' && !filter_var($donnees[$champ], FILTER_VALIDATE_URL)) { // Si le champ n'est pas vide et que ce n'est pas une URL valide.
			$erreurs[] = $t['artist_url_invalid']; // On ajoute un message d'erreur à la liste des erreurs.
			break; // On sort de la boucle quand on trouve une URL invalide.
		}
	}

	$photo = $_FILES['photo'] ?? null; // Récupère le fichier téléchargé depuis le formulaire.
	$image = $photo && $photo['error'] === UPLOAD_ERR_OK ? @getimagesize($photo['tmp_name']) : false; // Vérifie si le fichier a été téléchargé sans erreur et obtient ses dimensions et son type MIME. Le @ supprime les messages d'erreur éventuels de getimagesize.
	if (!$image || !in_array($image['mime'], ['image/png', 'image/jpeg'], true) // Si le fichier n'est pas une image PNG ou JPEG.
		|| $image[0] !== 400 || $image[1] !== 500) { //ou si ses dimensions sont pas 400x500 pixels
		$erreurs[] = $t['artist_photo_invalid']; // On ajoute un message d'erreur à la liste des erreurs.
	}

	if ($erreurs === []) { // Traitement de création commence que si le tableau d'erreurs est vide.
		$repertoire = __DIR__ . '/uploads/artistes'; // Chemin du répertoire où les photos des artistes seront stockées.
		if (!is_dir($repertoire)) { // Vérifie si le répertoire n'existe pas.
			mkdir($repertoire, 0755, true); // Crée le répertoire avec les permissions 0755 (lecture et exécution pour tous, écriture pour le propriétaire) et true pour créer les répertoires parents si nécessaire.
		}
		$nomFichier = bin2hex(random_bytes(16)) . ($image['mime'] === 'image/png' ? '.png' : '.jpg'); // Génère un nom de fichier aléatoire pour la photo de l'artiste avec une extension appropriée en fonction du type MIME.
		$chemin = $repertoire . '/' . $nomFichier; // Chemin complet du fichier où la photo sera enregistrée.

		if (move_uploaded_file($photo['tmp_name'], $chemin)) { // PHP déplace le fichier téléchargé depuis son emplacement temporaire avec le répertoire de destination.
			$artiste = new Artiste($donnees + [ // Objet artiste créer avec :
				'photo' => 'uploads/artistes/' . $nomFichier, // Chemin relatif de la photo de l'artiste.
				'id_utilisateur' => (int) $_SESSION['user_id'], // ID de l'utilisateur connecté qui crée la page artiste.
				'id_statut' => 2, // Statut de l'artiste (2 = en attente de validation par un admin).
			]);
			$artisteRepo = new ArtisteRepository($bdd); // Création d'une instance de ArtisteRepository pour interagir avec la base de données.

			try {
				if ($artisteRepo->create($artiste, $genresSelectionnes) === 0) { // Si la création de l'artiste échoue (retourne 0).
					throw new RuntimeException('Creation failed'); // On lance une exception
				}
				$_SESSION['creation_artiste_reussie'] = true; 
				$_SESSION['creation_artiste_csrf'] = bin2hex(random_bytes(32)); // On régénère un nouveau jeton CSRF pr le formulaire.
				header('Location: creation.php');
				exit;
			} catch (Throwable $exception) { // Si une exception est levée lors de la création de l'artiste.
				unlink($chemin); // Supprime le fichier photo téléchargé
				error_log($exception->getMessage()); // On enregistre le msg d'erreur 
				$erreurs[] = $t['artist_form_unavailable']; // On ajoute un msg d'erreur à la liste des erreurs pour informer l'utilisateur que le formulaire n'est pas disponible.
			}
		} else {
			$erreurs[] = $t['artist_form_unavailable']; 
		}
	}
}

$escape = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); // Fonction qui convertit une valeur en texte sûr pour l'affichage dans une page HTML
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
	 <?php include 'view/nav.php'; ?>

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
