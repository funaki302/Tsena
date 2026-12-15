<?php

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use DateTimeZone;
use flight\database\PdoWrapper;
use flight\Engine;
use InvalidArgumentException;

/**
 * Tables orders, order_lines, order_status_history.
 *
 * Phase 12 du TO-DO — responsable : B — ETU004250
 */
class OrderModel
{
    public const STATUTS = [
        'en_attente',
        'confirmee',
        'en_preparation',
        'prete',
        'livree',
        'annulee',
    ];

    public const LIBELLES_STATUTS = [
        'en_attente'     => 'En attente',
        'confirmee'      => 'Confirmée',
        'en_preparation' => 'En préparation',
        'prete'          => 'Prête',
        'livree'         => 'Livrée',
        'annulee'        => 'Annulée',
    ];

    public const TRANSITIONS = [
        'en_attente'     => ['confirmee', 'annulee'],
        'confirmee'      => ['en_preparation', 'annulee'],
        'en_preparation' => ['prete', 'annulee'],
        'prete'          => ['livree', 'annulee'],
        'livree'         => [],
        'annulee'        => [],
    ];

    public const TRIS = [
        'date'   => 'o.created_at {sens}',
        'numero' => 'o.numero COLLATE NOCASE {sens}',
        'client' => 'c.nom COLLATE NOCASE {sens}, c.prenom COLLATE NOCASE {sens}',
        'total'  => 'o.total {sens}',
        'statut' => 'o.statut COLLATE NOCASE {sens}',
    ];
    public const TRI_DEFAUT = 'date';

    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }

    /**
     * WHERE partagé par lister(), compter() et total().
     *
     * @param array{q?: string, statut?: string, date_debut?: string, date_fin?: string, mode_reception?: string} $filtres
     * @return array{0: string, 1: list<mixed>}
     */
    public function construireWhere(array $filtres, ?int $customerId = null): array
    {
        $conditions = ['o.deleted_at IS NULL'];
        $params = [];

        if ($customerId !== null) {
            if ($customerId < 1) {
                throw new InvalidArgumentException('L’identifiant du client doit être positif.');
            }
            $conditions[] = 'o.customer_id = ?';
            $params[] = $customerId;
        }

        $q = trim(is_scalar($filtres['q'] ?? null) ? (string) $filtres['q'] : '');
        if ($q !== '') {
            $motif = '%' . addcslashes($q, '%_\\') . '%';
            $conditions[] = "(o.numero LIKE ? ESCAPE '\\'
                OR c.nom LIKE ? ESCAPE '\\'
                OR c.prenom LIKE ? ESCAPE '\\'
                OR (c.prenom || ' ' || c.nom) LIKE ? ESCAPE '\\'
                OR (c.nom || ' ' || c.prenom) LIKE ? ESCAPE '\\')";
            array_push($params, $motif, $motif, $motif, $motif, $motif);
        }

        $statut = $filtres['statut'] ?? '';
        if ($statut === 'a_traiter') {
            $conditions[] = "o.statut IN ('en_attente', 'confirmee')";
        } elseif ($statut === 'en_retard') {
            // Même règle que l'alerte du tableau de bord (StatistiqueModel::commandesATraiter) :
            // en attente depuis plus de 24 h, personne ne l'a encore confirmée.
            $conditions[] = "o.statut = 'en_attente' AND o.created_at < datetime('now', '-1 day')";
        } elseif ($statut === 'en_cours') {
            $conditions[] = "o.statut IN ('en_attente', 'confirmee', 'en_preparation', 'prete')";
        } elseif (is_string($statut) && $statut !== '') {
            if (!in_array($statut, self::STATUTS, true)) {
                throw new InvalidArgumentException('Le statut de commande est invalide.');
            }
            $conditions[] = 'o.statut = ?';
            $params[] = $statut;
        }

        $mode = $filtres['mode_reception'] ?? '';
        if ($mode !== '') {
            if (!in_array($mode, ['livraison', 'retrait'], true)) {
                throw new InvalidArgumentException('Le mode de réception est invalide.');
            }
            $conditions[] = 'o.mode_reception = ?';
            $params[] = $mode;
        }

        $dateDebut = $filtres['date_debut'] ?? '';
        $dateFin = $filtres['date_fin'] ?? '';
        $debutUtc = $dateDebut === '' ? null : $this->dateLocaleEnUtc($dateDebut, false);
        $finUtc = $dateFin === '' ? null : $this->dateLocaleEnUtc($dateFin, true);
        if ($debutUtc !== null && $finUtc !== null && $debutUtc >= $finUtc) {
            throw new InvalidArgumentException('La période de dates est invalide.');
        }
        if ($debutUtc !== null) {
            $conditions[] = 'o.created_at >= ?';
            $params[] = $debutUtc;
        }
        if ($finUtc !== null) {
            $conditions[] = 'o.created_at < ?';
            $params[] = $finUtc;
        }

        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lister(
        array $filtres,
        string $tri = self::TRI_DEFAUT,
        string $sens = 'desc',
        int $limite = 20,
        int $offset = 0,
        ?int $customerId = null
    ): array {
        [$where, $params] = $this->construireWhere($filtres, $customerId);
        if (!array_key_exists($tri, self::TRIS)) {
            $tri = self::TRI_DEFAUT;
        }
        $sens = strtoupper($sens) === 'ASC' ? 'ASC' : 'DESC';
        $orderBy = str_replace('{sens}', $sens, self::TRIS[$tri]);
        $ordreSecondaire = $tri === 'date' ? 'o.id DESC' : 'o.created_at DESC, o.id DESC';

        $lignes = $this->db->fetchAll(
            "SELECT o.*,
                    c.prenom AS client_prenom, c.nom AS client_nom, c.telephone AS client_telephone,
                    c.email AS client_email, c.user_id AS client_user_id,
                    u.prenom || ' ' || u.nom AS saisie_par_nom,
                    (SELECT COUNT(*) FROM order_lines ol WHERE ol.order_id = o.id) AS nb_lignes,
                    (SELECT COALESCE(SUM(ol.quantite), 0) FROM order_lines ol WHERE ol.order_id = o.id) AS nb_articles
               FROM orders o
               JOIN customers c ON c.id = o.customer_id
               JOIN users u ON u.id = o.saisie_par
              $where
              ORDER BY $orderBy, $ordreSecondaire
              LIMIT " . max(1, $limite) . ' OFFSET ' . max(0, $offset),
            $params
        );
        return $this->enTableaux($lignes);
    }

    public function compter(array $filtres, ?int $customerId = null): int
    {
        [$where, $params] = $this->construireWhere($filtres, $customerId);
        return (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM orders o JOIN customers c ON c.id = o.customer_id $where",
            $params
        );
    }

    /**
     * Chiffre d’affaires filtré, toujours hors commandes annulées.
     * Le WHERE est strictement le même que pour lister() et compter().
     */
    public function total(array $filtres): int
    {
        [$where, $params] = $this->construireWhere($filtres);
        return (int) $this->db->fetchField(
            "SELECT COALESCE(SUM(CASE WHEN o.statut <> 'annulee' THEN o.total ELSE 0 END), 0)
               FROM orders o
               JOIN customers c ON c.id = o.customer_id
              $where",
            $params
        );
    }

    /**
     * Règles de gestion d'une commande (partie 5 du TP), communes à l'API et au formulaire web.
     *
     * Champs adaptés à notre schéma, avec les noms du format v1 : le client est une clé étrangère
     * (customer_id dans le modèle, client_id dans le corps du POST — le « client » du TP est un nom
     * libre, inexprimable ici), montant (colonne total, en Ariary), statut (liste self::STATUTS)
     * et date_cmd (jour local de created_at, AAAA-MM-JJ).
     * Seuls les champs PRÉSENTS sont contrôlés : le POST calcule montant, statut et date côté
     * serveur, le PUT ne modifie que le statut et le formulaire web du statut ne soumet que ce
     * champ. L'obligation d'un champ propre à chaque contrat (client_id entier du POST, statut
     * du PUT) reste vérifiée par l'appelant.
     *
     * @param array<string, mixed> $data
     * @return array<string, string> erreurs par champ, message SANS le préfixe « champ : »
     */
    public function valider(array $data): array
    {
        $erreurs = [];

        // Le nom « client » du format v1 (un nom affichable) n'est jamais un identifiant : ignoré ici.
        $cleClient = array_key_exists('customer_id', $data) ? 'customer_id'
            : (array_key_exists('client_id', $data) ? 'client_id' : null);
        if ($cleClient !== null && (($entier = $this->entierOuNull($data[$cleClient])) === null || $entier < 1)) {
            $erreurs[$cleClient] = 'entier positif attendu';
        }

        if (array_key_exists('montant', $data) || array_key_exists('total', $data)) {
            if (($entier = $this->entierOuNull($data['montant'] ?? $data['total'])) === null || $entier < 0) {
                $erreurs['montant'] = 'entier positif attendu';
            }
        }

        if (array_key_exists('statut', $data)) {
            $statut = $data['statut'];
            if (!is_string($statut) || !in_array($statut, self::STATUTS, true)) {
                $erreurs['statut'] = 'statut invalide';
            }
        }

        if (array_key_exists('date_cmd', $data) && $data['date_cmd'] !== null) {
            $date = $data['date_cmd'];
            $jour = is_string($date) ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
            if ($jour === false || $jour->format('Y-m-d') !== $date) {
                $erreurs['date_cmd'] = 'date invalide (AAAA-MM-JJ attendu)';
            }
        }

        return $erreurs;
    }

    /** Entier JSON ou chaîne d'entiers (« 15000 »), null sinon — les montants sont des entiers, jamais des flottants. */
    private function entierOuNull(mixed $valeur): ?int
    {
        if (is_int($valeur)) {
            return $valeur;
        }
        return is_string($valeur) && preg_match('/^-?\d{1,15}$/', trim($valeur)) === 1 ? (int) trim($valeur) : null;
    }

    /** Commande pour le personnel, ou null si elle n’existe pas ou a été supprimée. */
    public function trouver(int $id): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT o.*,
                    c.prenom AS client_prenom, c.nom AS client_nom, c.telephone AS client_telephone,
                    c.email AS client_email, c.user_id AS client_user_id,
                    c.adresse_livraison AS client_adresse, c.quartier AS client_quartier, c.ville AS client_ville,
                    u.prenom || \' \' || u.nom AS saisie_par_nom
               FROM orders o
               JOIN customers c ON c.id = o.customer_id
               JOIN users u ON u.id = o.saisie_par
              WHERE o.id = ? AND o.deleted_at IS NULL',
            [$id]
        );
        return $ligne !== null && count($ligne) > 0 ? $ligne->getData() : null;
    }

    /**
     * Commande du client connecté, ou null si elle n’existe pas ou appartient à quelqu’un d’autre.
     * La propriété est vérifiée dans le SQL pour ne pas révéler l’existence d’une commande tierce.
     */
    public function trouverPourClient(int $id, int $userId): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT o.*,
                    c.prenom AS client_prenom, c.nom AS client_nom,
                    c.telephone AS client_telephone, c.email AS client_email,
                    c.adresse_livraison AS client_adresse, c.quartier AS client_quartier, c.ville AS client_ville
               FROM orders o
               JOIN customers c ON c.id = o.customer_id
              WHERE o.id = ? AND c.user_id = ? AND o.deleted_at IS NULL',
            [$id, $userId]
        );
        return $ligne !== null && count($ligne) > 0 ? $ligne->getData() : null;
    }

    /** Lignes et prix copiés au moment de la commande. @return list<array<string, mixed>> */
    public function lignes(int $orderId): array
    {
        return $this->enTableaux($this->db->fetchAll(
            'SELECT ol.*, p.reference, p.unite
               FROM order_lines ol
               JOIN products p ON p.id = ol.product_id
              WHERE ol.order_id = ?
              ORDER BY ol.id',
            [$orderId]
        ));
    }

    /** Historique chronologique et nom de chaque auteur. @return list<array<string, mixed>> */
    public function historique(int $orderId): array
    {
        return $this->enTableaux($this->db->fetchAll(
            'SELECT h.*, u.prenom AS auteur_prenom, u.nom AS auteur_nom
               FROM order_status_history h
               JOIN users u ON u.id = h.user_id
              WHERE h.order_id = ?
              ORDER BY h.id',
            [$orderId]
        ));
    }

    /** Statuts pour lesquels une commande peut être supprimée : elle est terminée, le stock n'est plus en jeu. */
    public const STATUTS_SUPPRIMABLES = ['livree', 'annulee'];

    /**
     * Raison pour laquelle la commande ne peut pas être supprimée, ou null si elle peut l'être.
     * Une commande en cours garde du stock réservé : il faut d'abord l'annuler (le stock est alors remis).
     */
    public function raisonRefusSuppression(int $id): ?string
    {
        $statut = $this->db->fetchField('SELECT statut FROM orders WHERE id = ? AND deleted_at IS NULL', [$id]);
        if ($statut === false || $statut === null) {
            return 'Cette commande est introuvable.';
        }
        if (!in_array($statut, self::STATUTS_SUPPRIMABLES, true)) {
            return 'Seule une commande livrée ou annulée peut être supprimée. Annulez-la d’abord.';
        }
        return null;
    }

    /** Suppression logique : la commande disparaît des listes, mais son historique reste en base. */
    public function supprimer(int $id): bool
    {
        return $this->db->runQuery(
            "UPDATE orders
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
              WHERE id = ? AND deleted_at IS NULL AND statut IN ('livree', 'annulee')",
            [$id]
        )->rowCount() === 1;
    }

    private function dateLocaleEnUtc(mixed $valeur, bool $lendemain): string
    {
        if (!is_string($valeur) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur) !== 1) {
            throw new InvalidArgumentException('La date doit être au format AAAA-MM-JJ.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur, new DateTimeZone(date_default_timezone_get()));
        $erreurs = DateTimeImmutable::getLastErrors();
        if ($date === false || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))) {
            throw new InvalidArgumentException('La date saisie est invalide.');
        }
        if ($lendemain) {
            $date = $date->modify('+1 day');
        }
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /** @param list<mixed> $lignes @return list<array<string, mixed>> */
    private function enTableaux(array $lignes): array
    {
        return array_map(static fn ($ligne) => is_array($ligne) ? $ligne : $ligne->getData(), $lignes);
    }
}
