<?php

require_once __DIR__ . '/../modele/Artiste.php';

class ArtisteRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Crée un nouvel artiste et renvoie son ID (0 si échec).
     */
    public function create(Artiste $artiste): int {
        $sql = "INSERT INTO artiste (
                    nom, email_contact, description, photo, npa, localite,
                    lien, url_insta, url_facebook, url_youtube, url_tiktok,
                    id_utilisateur, id_metier, id_canton, id_statut
                ) VALUES (
                    :nom, :email_contact, :description, :photo, :npa, :localite,
                    :lien, :url_insta, :url_facebook, :url_youtube, :url_tiktok,
                    :id_utilisateur, :id_metier, :id_canton, :id_statut
                )";

        $stmt = $this->db->prepare($sql);

        $result = $stmt->execute([
            ':nom'            => $artiste->getNom(),
            ':email_contact'  => $artiste->getEmailContact(),
            ':description'    => $artiste->getDescription(),
            ':photo'          => $artiste->getPhoto() ?? '',
            ':npa'            => $artiste->getNpa(),
            ':localite'       => $artiste->getLocalite(),
            ':lien'           => $artiste->getLien(),
            ':url_insta'      => $artiste->getUrlInsta(),
            ':url_facebook'   => $artiste->getUrlFacebook(),
            ':url_youtube'    => $artiste->getUrlYoutube(),
            ':url_tiktok'     => $artiste->getUrlTiktok(),
            ':id_utilisateur' => $artiste->getIdUser(),
            ':id_metier'      => $artiste->getIdMetier(),
            ':id_canton'      => $artiste->getIdCanton(),
            ':id_statut'      => $artiste->getIdStatut(),
        ]);

        return $result ? (int) $this->db->lastInsertId() : 0;
    }

    /**
     * Récupère un artiste par son ID.
     */
    public function findById(int $id): ?Artiste {
        $sql = "SELECT * FROM artiste WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        return $data ? new Artiste($data) : null;
    }

    /**
     * Associe les genres sélectionnés à un artiste dans artiste_genre.
     */
    public function syncGenres(int $idArtiste, array $genreIds): void
    {
        $deleteStmt = $this->db->prepare("DELETE FROM artiste_genre WHERE id_artiste = :id_artiste");
        $deleteStmt->execute([':id_artiste' => $idArtiste]);

        if ($genreIds === []) {
            return;
        }

        $insertStmt = $this->db->prepare(
            "INSERT INTO artiste_genre (id_artiste, id_genre) VALUES (:id_artiste, :id_genre)"
        );

        foreach ($genreIds as $idGenre) {
            $insertStmt->execute([
                ':id_artiste' => $idArtiste,
                ':id_genre'   => (int) $idGenre,
            ]);
        }
    }

    /**
     * Recherche multi-filtres des artistes.
     */
/**
     * Recherche multi-filtres des artistes.
     */
    public function search(array $cantons = [], array $metiers = [], array $genres = [], string $searchTerm = ''): array {
        $conditions = ["s.nom = :published_status"];
        $parameters = [':published_status' => 'publié'];

        $filters = [
            'a.id_canton' => $cantons,
            'a.id_metier' => $metiers,
        ];

        foreach ($filters as $column => $ids) {
            if ($ids === []) {
                continue;
            }

            $placeholders = [];
            foreach ($ids as $index => $id) {
                $param = ':' . str_replace('.', '_', $column) . '_' . $index;
                $placeholders[] = $param;
                $parameters[$param] = $id;
            }
            $conditions[] = $column . ' IN (' . implode(', ', $placeholders) . ')';
        }

        if ($genres !== []) {
            $placeholders = [];
            foreach ($genres as $index => $id) {
                $param = ':genre_' . $index;
                $placeholders[] = $param;
                $parameters[$param] = $id;
            }

            $conditions[] = 'EXISTS (
                SELECT 1
                FROM artiste_genre ag
                WHERE ag.id_artiste = a.id
                  AND ag.id_genre IN (' . implode(', ', $placeholders) . ')
            )';
        }

        if ($searchTerm !== '') {
            $conditions[] = '(a.nom LIKE :artist_name OR a.localite LIKE :artist_locality OR a.npa LIKE :artist_postal_code)';
            $like = '%' . $searchTerm . '%';
            $parameters[':artist_name'] = $like;
            $parameters[':artist_locality'] = $like;
            $parameters[':artist_postal_code'] = $like;
        }

        $sql = 'SELECT
                    a.id,
                    a.nom,
                    a.photo,
                    a.localite,
                    a.npa,
                    c.nom AS canton,
                    m.nom AS metier,
                    GROUP_CONCAT(DISTINCT g.nom ORDER BY g.nom SEPARATOR \', \') AS genres,
                    (SELECT COUNT(*) FROM likes l WHERE l.id_artiste = a.id) AS nb_likes
                FROM artiste a
                INNER JOIN canton c ON c.id = a.id_canton
                INNER JOIN metier m ON m.id = a.id_metier
                INNER JOIN statut s ON s.id = a.id_statut
                LEFT JOIN artiste_genre ag_aff ON ag_aff.id_artiste = a.id
                LEFT JOIN genre g ON g.id = ag_aff.id_genre
                WHERE ' . implode(' AND ', $conditions) . '
                GROUP BY a.id, a.nom, a.photo, a.localite, a.npa, c.nom, m.nom
                ORDER BY a.nom ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($parameters);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
   

    /**
 * Récupère la fiche artiste appartenant à un utilisateur (ou null s'il n'en a pas).
 */
public function findAllByUserId(int $idUtilisateur): array
{
    $sql = "SELECT id, nom, id_statut FROM artiste WHERE id_utilisateur = :id_utilisateur ORDER BY id ASC";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id_utilisateur' => $idUtilisateur]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
     * Récupère les noms des genres d'un artiste.
     */
    public function getGenreNamesByArtisteId(int $idArtiste): array
    {
        $sql = "SELECT g.nom
                FROM genre g
                INNER JOIN artiste_genre ag ON ag.id_genre = g.id
                WHERE ag.id_artiste = :id_artiste
                ORDER BY g.nom ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_artiste' => $idArtiste]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Récupère les libellés associés à la fiche (canton, métier, statut).
     */
    public function getDetailsAffichage(int $idCanton, int $idMetier, int $idStatut): array
    {
        $sql = "SELECT
                    (SELECT nom FROM canton WHERE id = :id_canton LIMIT 1) AS canton_nom,
                    (SELECT nom FROM metier WHERE id = :id_metier LIMIT 1) AS metier_nom,
                    (SELECT nom FROM statut WHERE id = :id_statut LIMIT 1) AS statut_nom";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_canton' => $idCanton,
            ':id_metier' => $idMetier,
            ':id_statut' => $idStatut,
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

/**
     * Récupère les pages artistes en attente de vérification.
     */
    public function findEnAttenteValidation(): array
    {
        $sql = "SELECT a.id, a.nom, a.id_statut
                FROM artiste a
                INNER JOIN statut s ON s.id = a.id_statut
                WHERE s.nom = :statut
                ORDER BY a.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':statut' => 'en vérification']);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Passe le statut d'un artiste à 'publié'.
     */
    public function validerArtiste(int $idArtiste): bool
    {
        $sql = "UPDATE artiste
                SET id_statut = (SELECT id FROM statut WHERE nom = :statut LIMIT 1)
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':statut' => 'publié',
            ':id'     => $idArtiste,
        ]);
    }

    /**
     * Passe le statut d'un artiste à 'refusé'.
     */
    public function refuserArtiste(int $idArtiste): bool
    {
        $sql = "UPDATE artiste
                SET id_statut = (SELECT id FROM statut WHERE nom = :statut LIMIT 1)
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':statut' => 'refusé',
            ':id'     => $idArtiste,
        ]);
    }
/**
     * Récupère les pages artistes modifiées non encore vérifiées par un admin.
     */
    public function findModifiesRecemment(): array
    {
        $sql = "SELECT id, nom
                FROM artiste
                WHERE a_verifier_modif = 1
                ORDER BY id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Marque la modification comme vue (fait disparaître la ligne de la liste).
     */
    public function marquerModifVue(int $idArtiste): bool
    {
        $sql = "UPDATE artiste
                SET a_verifier_modif = 0
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id' => $idArtiste,
        ]);
    }

    /**
     * Compte le nombre total de likes d'un artiste.
     */
    public function countLikes(int $idArtiste): int
    {
        $sql = "SELECT COUNT(*) FROM likes WHERE id_artiste = :id_artiste";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_artiste' => $idArtiste]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Indique si un utilisateur a liké cet artiste.
     */
    public function hasUserLiked(int $idArtiste, int $idUtilisateur): bool
    {
        $sql = "SELECT 1 FROM likes WHERE id_artiste = :id_artiste AND id_utilisateur = :id_utilisateur LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_artiste'     => $idArtiste,
            ':id_utilisateur' => $idUtilisateur,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Ajoute ou retire le like d'un utilisateur sur un artiste.
     */
    public function toggleLike(int $idArtiste, int $idUtilisateur): void
    {
        if ($this->hasUserLiked($idArtiste, $idUtilisateur)) {
            $stmt = $this->db->prepare("DELETE FROM likes WHERE id_artiste = :id_artiste AND id_utilisateur = :id_utilisateur");
        } else {
            $stmt = $this->db->prepare("INSERT INTO likes (id_artiste, id_utilisateur) VALUES (:id_artiste, :id_utilisateur)");
        }

        $stmt->execute([
            ':id_artiste'     => $idArtiste,
            ':id_utilisateur' => $idUtilisateur,
        ]);
    }

    /**
     * Indique si un utilisateur a mis cet artiste en favori.
     */
    public function isFavorite(int $idArtiste, int $idUtilisateur): bool
    {
        $sql = "SELECT 1 FROM favori WHERE id_artiste = :id_artiste AND id_utilisateur = :id_utilisateur LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_artiste'     => $idArtiste,
            ':id_utilisateur' => $idUtilisateur,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Ajoute ou retire l'artiste des favoris d'un utilisateur.
     */
    public function toggleFavorite(int $idArtiste, int $idUtilisateur): void
    {
        if ($this->isFavorite($idArtiste, $idUtilisateur)) {
            $stmt = $this->db->prepare("DELETE FROM favori WHERE id_artiste = :id_artiste AND id_utilisateur = :id_utilisateur");
        } else {
            $stmt = $this->db->prepare("INSERT INTO favori (id_artiste, id_utilisateur) VALUES (:id_artiste, :id_utilisateur)");
        }

        $stmt->execute([
            ':id_artiste'     => $idArtiste,
            ':id_utilisateur' => $idUtilisateur,
        ]);
    }

    /**
     * Supprime une page artiste par son identifiant.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM artiste WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
 * Met à jour une fiche artiste existante.
 */
public function update(Artiste $artiste): bool
{
    $sql = "UPDATE artiste SET
                nom = :nom,
                email_contact = :email_contact,
                description = :description,
                photo = :photo,
                npa = :npa,
                localite = :localite,
                lien = :lien,
                url_insta = :url_insta,
                url_facebook = :url_facebook,
                url_youtube = :url_youtube,
                url_tiktok = :url_tiktok,
                id_metier = :id_metier,
                id_canton = :id_canton,
                id_statut = :id_statut,
                a_verifier_modif = :a_verifier_modif
            WHERE id = :id";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
        ':id'               => $artiste->getIdArtiste(),
        ':nom'              => $artiste->getNom(),
        ':email_contact'    => $artiste->getEmailContact(),
        ':description'      => $artiste->getDescription(),
        ':photo'            => $artiste->getPhoto() ?? '',
        ':npa'              => $artiste->getNpa(),
        ':localite'         => $artiste->getLocalite(),
        ':lien'             => $artiste->getLien(),
        ':url_insta'        => $artiste->getUrlInsta(),
        ':url_facebook'     => $artiste->getUrlFacebook(),
        ':url_youtube'      => $artiste->getUrlYoutube(),
        ':url_tiktok'       => $artiste->getUrlTiktok(),
        ':id_metier'        => $artiste->getIdMetier(),
        ':id_canton'        => $artiste->getIdCanton(),
        ':id_statut'        => $artiste->getIdStatut(),
        ':a_verifier_modif' => 1,
    ]);
}

/**
 * Récupère les IDs des genres associés à un artiste (pour pré-cocher le formulaire).
 */
public function getGenreIdsByArtisteId(int $idArtiste): array
{
    $sql = "SELECT id_genre FROM artiste_genre WHERE id_artiste = :id_artiste";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id_artiste' => $idArtiste]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

}