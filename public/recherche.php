<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../src/lang/multilingue.php';
require_once __DIR__ . '/../src/repositories/ReferenceRepository.php';
require_once __DIR__ . '/../src/repositories/ArtisteRepository.php';

function selectedIds(string $key): array
{
    $values = $_GET[$key] ?? [];

    // Accepte aussi bien ?canton=1 (depuis la map) que ?canton[]=1&canton[]=2 (depuis le formulaire)
    if (!is_array($values)) {
        $values = [$values];
    }

    $ids = [];
    foreach ($values as $value) {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0) {
            $ids[] = $id;
        }
    }

    return array_values(array_unique($ids));
}

function renderFilterOptions(array $options, callable $getId, string $name, array $selected, string $style, array $labels = []): void
{
    foreach ($options as $option) {
        $id = (int) $getId($option);
        $nom = $option->getNom();
        $label = $labels[$nom] ?? $nom;
        ?>
        <label class="filter-chip filter-chip--<?= htmlspecialchars($style, ENT_QUOTES, 'UTF-8') ?>">
            <input type="checkbox" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>[]" value="<?= $id ?>"
                <?= in_array($id, $selected, true) ? 'checked' : '' ?>>
            <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
        </label>
        <?php
    }
}

$selectedCantons = selectedIds('canton');
$selectedMetiers = selectedIds('metier');
$selectedGenres  = selectedIds('genre');
$searchTerm      = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

$cantons = [];
$metiers = [];
$genres  = [];
$artists = [];
$databaseError = null;

$allSelected = $cantons !== []
    && $genres !== []
    && $metiers !== []
    && count($selectedCantons) === count($cantons)
    && count($selectedGenres) === count($genres)
    && count($selectedMetiers) === count($metiers);

try {
    require_once __DIR__ . '/../src/config/database.php';

    $refRepo     = new ReferenceRepository($bdd);
    $artisteRepo = new ArtisteRepository($bdd);

    $cantons = $refRepo->getCantons();
    $metiers = $refRepo->getMetiers();
    $genres  = $refRepo->getGenres();
    $artists = $artisteRepo->search($selectedCantons, $selectedMetiers, $selectedGenres, $searchTerm);
} catch (PDOException | RuntimeException $exception) {
    error_log('Erreur sur recherche.php : ' . $exception->getMessage());
    $databaseError = $t['search_unavailable'];
}

$professionLabels = $t['profession_names'];
$genreLabels = $t['genre_names'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($t['search_page_title'], ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="css/styles.css">
     <link rel="stylesheet" href="css/recherchestyle.css">
     <script type="module" src="js/recherche.js"></script>
</head>
<body>
 <?php include 'view/nav.php'; ?>

    <main>
        <form class="search-form" method="get" action="recherche.php">
            <div class="search-box">
                <input type="search" name="q" value="<?= htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="<?= htmlspecialchars($t['search'], ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($t['search_artist'], ENT_QUOTES, 'UTF-8') ?>">
                <button class="search-submit" type="submit" aria-label="<?= htmlspecialchars($t['launch_search'], ENT_QUOTES, 'UTF-8') ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="10.8" cy="10.8" r="6.3"></circle>
                        <path d="m15.5 15.5 4.2 4.2"></path>
                    </svg>
                </button>
            </div>

            <section class="filter-group" aria-label="<?= htmlspecialchars($t['filter_canton'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="filter-options">
                    <?php renderFilterOptions($cantons, fn(Canton $c) => $c->getIdCanton(), 'canton', $selectedCantons, 'region', $t['canton_names']); ?>
                </div>
            </section>

            <section class="filter-group" aria-label="<?= htmlspecialchars($t['filter_genre'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="filter-options">
                    <?php renderFilterOptions($genres, fn(Genre $g) => $g->getIdGenre(), 'genre', $selectedGenres, 'genre', $genreLabels); ?>
                </div>
            </section>

            <section class="filter-group" aria-label="<?= htmlspecialchars($t['filter_profession'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="filter-options">
                    <?php renderFilterOptions($metiers, fn(Metier $m) => $m->getIdMetier(), 'metier', $selectedMetiers, 'profession', $professionLabels); ?>
                </div>
            <div class="filter-actions">
    <button
        type="button"
        id="toggle-all-filters"
        class="apply-filters<?= $allSelected ? ' is-active' : '' ?>"
        aria-pressed="<?= $allSelected ? 'true' : 'false' ?>"
    >
        <?= htmlspecialchars($t['select_all'], ENT_QUOTES, 'UTF-8') ?>
    </button>
</div>
            </section>
        </form>

<div class="results-heading">
    <h1><?= count($artists) ?> <?= htmlspecialchars(count($artists) === 1 ? $t['result_singular'] : $t['result_plural'], ENT_QUOTES, 'UTF-8') ?></h1>
    <a class="clear-filters" href="recherche.php"><?= htmlspecialchars($t['clear_filters'], ENT_QUOTES, 'UTF-8') ?></a>
</div>

        <?php if ($databaseError !== null): ?>
            <p class="error-state"><?= htmlspecialchars($databaseError, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif ($artists === []): ?>
            <p class="empty-state"><?= htmlspecialchars($t['no_search_results'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
          <section class="artist-grid" aria-label="<?= htmlspecialchars($t['search_results'], ENT_QUOTES, 'UTF-8') ?>">
                <?php foreach ($artists as $artist): ?>
                    <?php
                    $artistId = (int) ($artist['id_artiste'] ?? $artist['id'] ?? 0);
                    $rawGenres = array_filter(array_map('trim', explode(',', (string) ($artist['genres'] ?? ''))));
                    $translatedGenres = array_map(
                        static fn(string $g): string => (string) ($t['genre_names'][$g] ?? $g),
                        $rawGenres
                    );
                    $genresAffichage = implode(', ', $translatedGenres);
                    $npaLocalite = trim(implode(' ', array_filter([
                        trim((string) ($artist['npa'] ?? '')),
                        trim((string) ($artist['localite'] ?? '')),
                    ])));
                    $cantonAffichage = (string) ($t['canton_names'][$artist['canton']] ?? $artist['canton']);
                    $nbLikes = (int) ($artist['nb_likes'] ?? 0);
                    ?>
                    <a class="artist-card-link" href="artiste.php?id=<?= $artistId ?>">
                        <article class="artist-card">
                            <div class="artist-portrait">
                                <?php if (!empty($artist['photo'])): ?>
                                    <img src="<?= htmlspecialchars($artist['photo'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($t['photo_of'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($artist['nom'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="portrait-placeholder" aria-hidden="true"></div>
                                <?php endif; ?>
                            </div>

                            <h2 class="artist-name"><?= htmlspecialchars($artist['nom'], ENT_QUOTES, 'UTF-8') ?></h2>

                            <?php if ($genresAffichage !== ''): ?>
                                <p class="artist-genre"><?= htmlspecialchars($genresAffichage, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>

                            <div class="artist-meta">
                                <span class="artist-location">
                                    <?php if ($npaLocalite !== ''): ?>
                                        <?= htmlspecialchars($npaLocalite, ENT_QUOTES, 'UTF-8') ?><br>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($cantonAffichage, ENT_QUOTES, 'UTF-8') ?>
                                </span>

                                <span class="card-likes" aria-label="<?= $nbLikes ?> likes">
                                    <span><?= $nbLikes ?></span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M20.5 8.8c0 5-8.5 10-8.5 10s-8.5-5-8.5-10a4.5 4.5 0 0 1 8.5-2.1 4.5 4.5 0 0 1 8.5 2.1z"></path>
                                    </svg>
                                </span>
                            </div>
                        </article>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
  <?php include 'view/footer.php'; ?>
</body>
</html>