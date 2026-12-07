<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table customers — le modèle CRUD de référence (B s'en inspire pour les produits).
 *
 * Phase 9.1 du TO-DO — responsable : A — ETU004169
 *
 * Règles suivies partout :
 * - requêtes préparées (?) pour TOUTE valeur venant de l'utilisateur ;
 * - ce qui ne peut pas être un paramètre (colonne de tri, sens) passe par une LISTE BLANCHE ;
 * - lister() et compter() partagent construireWhere() : le total affiché correspond toujours à la liste ;
 * - les fiches supprimées (deleted_at) sont invisibles ici (corbeille : phase 15).
 *
 * TODO (phase 15) : supprimer(), restaurer(), supprimerDefinitivement(), listerSupprimes()
 */
class CustomerModel
{
    /** Tri autorisé : clé reçue dans l'URL => expression SQL. Rien d'autre n'arrive dans ORDER BY. */
    public const TRIS = [
        'nom'          => 'c.nom COLLATE NOCASE {sens}, c.prenom COLLATE NOCASE {sens}',
        'ville'        => 'c.ville COLLATE NOCASE {sens}',
        'created_at'   => 'c.created_at {sens}',
        'nb_commandes' => 'nb_commandes {sens}',
        'total_achats' => 'total_achats {sens}',
    ];
    public const TRI_DEFAUT = 'nom';

    /** Statuts d'une commande « en cours » (ni livrée, ni annulée). */
    public const STATUTS_EN_COURS = ['en_attente', 'confirmee', 'en_preparation', 'prete'];

    /** Colonnes modifiables par le formulaire (liste blanche pour creer/modifier). */
    private const CHAMPS = ['nom', 'prenom', 'telephone', 'email', 'adresse_livraison', 'quartier', 'ville'];

    /**
     * Nombre de commandes (toutes) et total des achats (hors annulées) de CHAQUE client, en UNE sous-requête
     * agrégée jointe à la liste : pas de requête par ligne (pas de N+1).
     */
    private const STATS = "LEFT JOIN (
            SELECT customer_id,
                   COUNT(*) AS nb,
                   COALESCE(SUM(CASE WHEN statut <> 'annulee' THEN total END), 0) AS total
              FROM orders
             WHERE deleted_at IS NULL
             GROUP BY customer_id
        ) s ON s.customer_id = c.id";

    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }

    /**
     * WHERE commun à lister() et compter().
     *
     * @param array{q?: string, ville?: string, compte?: string} $filtres déjà nettoyés par le contrôleur
     * @return array{0: string, 1: list<mixed>} [« WHERE … », paramètres]
     */
    public function construireWhere(array $filtres): array
    {
        $conditions = ['c.deleted_at IS NULL'];
        $params     = [];

        $q = trim((string) ($filtres['q'] ?? ''));
        if ($q !== '') {
            // % et _ tapés par l'utilisateur sont cherchés tels quels (échappés), pas comme jokers.
            $motif = '%' . addcslashes($q, '%_\\') . '%';
            $ou = [
                "c.nom LIKE ? ESCAPE '\\'", "c.prenom LIKE ? ESCAPE '\\'", "c.email LIKE ? ESCAPE '\\'",
                "(c.prenom || ' ' || c.nom) LIKE ? ESCAPE '\\'", "(c.nom || ' ' || c.prenom) LIKE ? ESCAPE '\\'",
            ];
            array_push($params, $motif, $motif, $motif, $motif, $motif);
            // Téléphone : « 0341234567 » doit trouver « 034 12 345 67 » → on compare aussi sans espaces.
            $chiffres = preg_replace('/[\s.\-]/', '', $q) ?? '';
            if ($chiffres !== '') { // « - » seul donnerait « %% », c'est-à-dire tous les clients
                $ou[]     = "REPLACE(c.telephone, ' ', '') LIKE ? ESCAPE '\\'";
                $params[] = '%' . addcslashes($chiffres, '%_\\') . '%';
            }
            $conditions[] = '(' . implode(' OR ', $ou) . ')';
        }

        $ville = trim((string) ($filtres['ville'] ?? ''));
        if ($ville !== '') {
            $conditions[] = 'c.ville = ?';
            $params[]     = $ville;
        }

        $compte = $filtres['compte'] ?? '';
        if ($compte === 'avec') {
            $conditions[] = 'c.user_id IS NOT NULL';
        } elseif ($compte === 'sans') {
            $conditions[] = 'c.user_id IS NULL';
        }

        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }

    /**
     * Une page de clients, avec nb_commandes et total_achats.
     *
     * @return list<array<string, mixed>>
     */
    public function lister(array $filtres, string $tri, string $sens, int $limite, int $offset): array
    {
        [$where, $params] = $this->construireWhere($filtres);

        // Liste blanche : une valeur inconnue (ou « nom;DROP TABLE… ») donne le tri par défaut.
        if (!array_key_exists($tri, self::TRIS)) {
            $tri = self::TRI_DEFAUT;
        }
        $sens    = strtoupper($sens) === 'DESC' ? 'DESC' : 'ASC';
        $orderBy = str_replace('{sens}', $sens, self::TRIS[$tri]);

        $sql = "SELECT c.id, c.user_id, c.nom, c.prenom, c.telephone, c.email, c.quartier, c.ville, c.created_at,
                       COALESCE(s.nb, 0) AS nb_commandes, COALESCE(s.total, 0) AS total_achats
                  FROM customers c
                  " . self::STATS . "
                  $where
                 ORDER BY $orderBy, c.id
                 LIMIT " . max(1, $limite) . ' OFFSET ' . max(0, $offset);

        return $this->enTableaux($this->db->fetchAll($sql, $params));
    }

    /** Nombre de clients pour les MÊMES filtres que lister(). */
    public function compter(array $filtres): int
    {
        [$where, $params] = $this->construireWhere($filtres);
        return (int) $this->db->fetchField("SELECT COUNT(*) FROM customers c $where", $params);
    }

    /** Villes présentes (pour le filtre « Ville »). @return list<string> */
    public function villes(): array
    {
        $villes = [];
        foreach ($this->db->fetchAll('SELECT DISTINCT ville FROM customers WHERE deleted_at IS NULL ORDER BY ville COLLATE NOCASE') as $ligne) {
            $villes[] = (string) $ligne['ville'];
        }
        return $villes;
    }

    /**
     * Fiche d'un client (non supprimé) avec ses chiffres, ou null → 404.
     * Chiffres : nb_commandes (toutes), nb_annulees, nb_en_cours, total_achats (hors annulées).
     */
    public function trouver(int $id): ?array
    {
        $enCours = implode(',', array_fill(0, count(self::STATUTS_EN_COURS), '?'));
        $ligne = $this->db->fetchRow(
            "SELECT c.*,
                    u.email AS email_compte,
                    (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.deleted_at IS NULL) AS nb_commandes,
                    (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.deleted_at IS NULL AND o.statut = 'annulee') AS nb_annulees,
                    (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.deleted_at IS NULL AND o.statut IN ($enCours)) AS nb_en_cours,
                    (SELECT COALESCE(SUM(o.total), 0) FROM orders o WHERE o.customer_id = c.id AND o.deleted_at IS NULL AND o.statut <> 'annulee') AS total_achats
               FROM customers c
               LEFT JOIN users u ON u.id = c.user_id
              WHERE c.id = ? AND c.deleted_at IS NULL",
            [...self::STATUTS_EN_COURS, $id]
        );
        return count($ligne) > 0 ? $ligne->getData() : null; // fetchRow() renvoie une Collection vide, pas null
    }

    /** Dernières commandes d'un client, en UNE requête. @return list<array<string, mixed>> */
    public function dernieresCommandes(int $customerId, int $nombre = 5): array
    {
        return $this->enTableaux($this->db->fetchAll(
            'SELECT id, numero, statut, total, created_at
               FROM orders
              WHERE customer_id = ? AND deleted_at IS NULL
              ORDER BY created_at DESC, id DESC
              LIMIT ' . max(1, $nombre),
            [$customerId]
        ));
    }

    /** Crée une fiche client SANS compte en ligne (client par téléphone). @return int l'id créé */
    public function creer(array $d): int
    {
        $d = $this->garder($d);
        $this->db->runQuery(
            'INSERT INTO customers (nom, prenom, telephone, email, adresse_livraison, quartier, ville)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            array_values($d)
        );
        return (int) $this->db->lastInsertId();
    }

    /** Met à jour la fiche (et updated_at). @return bool false si la fiche n'existe pas (ou plus) */
    public function modifier(int $id, array $d): bool
    {
        $d = $this->garder($d);
        $requete = $this->db->runQuery(
            'UPDATE customers
                SET nom = ?, prenom = ?, telephone = ?, email = ?, adresse_livraison = ?, quartier = ?, ville = ?,
                    updated_at = CURRENT_TIMESTAMP
              WHERE id = ? AND deleted_at IS NULL',
            [...array_values($d), $id]
        );
        return $requete->rowCount() === 1;
    }

    /** Seules les colonnes autorisées, dans l'ordre de CHAMPS (les autres clés sont ignorées). */
    private function garder(array $d): array
    {
        $propres = [];
        foreach (self::CHAMPS as $champ) {
            $propres[$champ] = $d[$champ] ?? null;
        }
        return $propres;
    }

    /** fetchAll() renvoie des Collection : on les convertit en tableaux simples pour les vues. */
    private function enTableaux(array $lignes): array
    {
        return array_map(static fn ($l) => is_array($l) ? $l : $l->getData(), $lignes);
    }
}
