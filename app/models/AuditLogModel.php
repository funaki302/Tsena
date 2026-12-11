<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table audit_logs : qui a fait quoi, et quand [Besoin 7]. Lecture seule pour l'admin (JournalController).
 *
 * Phase 15.3 du TO-DO — responsable : A — ETU004169
 *
 * Utilisation (A et B) :
 *     (new AuditLogModel($app))->ajouter(Auth::id(), AuditLogModel::SUPPRESSION, 'products', 12, 'Produit EPI-0012 « Biscuits » placé dans la corbeille');
 * B : ANNULATION (annulation de commande), AJUSTEMENT_STOCK (réassort, casse).
 */
class AuditLogModel
{
    public const SUPPRESSION            = 'suppression';
    public const RESTAURATION           = 'restauration';
    public const SUPPRESSION_DEFINITIVE = 'suppression_definitive';
    public const ANNULATION             = 'annulation';
    public const CHANGEMENT_ROLE        = 'changement_role';
    public const DESACTIVATION          = 'desactivation';
    public const REACTIVATION           = 'reactivation';
    public const AJUSTEMENT_STOCK       = 'ajustement_stock';
    public const CREATION_COMPTE        = 'creation_compte';
    /** Niveau 3, étape 3 : auteur NULL (personne n'est connecté), cible = le compte visé s'il existe, sinon NULL. */
    public const CONNEXION_ECHOUEE      = 'connexion_echouee';

    /** Libellés affichés et classe CSS du badge (liste blanche des actions du filtre). */
    public const ACTIONS = [
        self::SUPPRESSION            => ['Suppression', 'action-suppression'],
        self::RESTAURATION           => ['Restauration', 'action-restauration'],
        self::SUPPRESSION_DEFINITIVE => ['Suppression définitive', 'action-definitive'],
        self::ANNULATION             => ['Annulation', 'action-annulation'],
        self::CHANGEMENT_ROLE        => ['Changement de rôle', 'action-role'],
        self::DESACTIVATION          => ['Désactivation', 'action-desactivation'],
        self::REACTIVATION           => ['Réactivation', 'action-restauration'],
        self::AJUSTEMENT_STOCK       => ['Ajustement de stock', 'action-stock'],
        self::CREATION_COMPTE        => ['Création de compte', 'action-stock'],
        self::CONNEXION_ECHOUEE      => ['Connexion échouée', 'action-annulation'],
    ];

    /** Nom affiché des tables (colonne « Élément »). */
    public const TABLES = [
        'products'   => 'Produit',
        'categories' => 'Catégorie',
        'customers'  => 'Client',
        'users'      => 'Compte',
        'orders'     => 'Commande',
    ];

    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }

    /**
     * @param int|null $userId  auteur ; null pour un visiteur non connecté (connexion échouée)
     * @param int|null $cibleId élément visé ; null s'il n'existe pas (e-mail sans compte)
     * JAMAIS de mot de passe, de hash ni de jeton dans $details.
     */
    public function ajouter(?int $userId, string $action, string $table, ?int $cibleId, ?string $details = null): void
    {
        $this->db->runQuery(
            'INSERT INTO audit_logs (user_id, action, table_cible, cible_id, details) VALUES (?, ?, ?, ?, ?)',
            [$userId, $action, $table, $cibleId, $details]
        );
    }

    /**
     * Connexion échouée (ou mot de passe actuel faux sur le profil). On note l'e-mail SAISI, l'IP et le motif :
     * jamais le mot de passe tapé. $auteurId : le compte connecté (profil), null sur la page de connexion.
     */
    public function connexionEchouee(?int $auteurId, ?int $compteId, string $emailSaisi, string $ip, string $motif): void
    {
        $email = mb_substr($emailSaisi, 0, 190); // un « e-mail » démesuré ne doit pas remplir le journal
        $this->ajouter($auteurId, self::CONNEXION_ECHOUEE, 'users', $compteId, "$motif · e-mail saisi : $email · IP : $ip");
    }

    /**
     * WHERE commun à lister() et compter().
     * @param array{user?: int, action?: string, du?: string, au?: string} $filtres déjà validés ; du/au en UTC « Y-m-d H:i:s »
     */
    private function construireWhere(array $filtres): array
    {
        $conditions = ['1 = 1'];
        $params     = [];
        if (!empty($filtres['user'])) {
            $conditions[] = 'a.user_id = ?';
            $params[]     = (int) $filtres['user'];
        }
        if (!empty($filtres['action'])) {
            $conditions[] = 'a.action = ?';
            $params[]     = $filtres['action'];
        }
        if (!empty($filtres['du'])) {
            $conditions[] = 'a.created_at >= ?';
            $params[]     = $filtres['du'];
        }
        if (!empty($filtres['au'])) {
            $conditions[] = 'a.created_at < ?';
            $params[]     = $filtres['au'];
        }
        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }

    /** @return list<array<string, mixed>> les plus récentes d'abord, avec le nom de l'auteur */
    public function lister(array $filtres, int $limite, int $offset): array
    {
        [$where, $params] = $this->construireWhere($filtres);
        $lignes = $this->db->fetchAll(
            "SELECT a.*, COALESCE(u.prenom || ' ' || u.nom, 'Visiteur non connecté') AS auteur,
                    -- Nom lisible de l'élément visé (NULL s'il a été supprimé définitivement).
                    CASE a.table_cible
                        WHEN 'products'   THEN (SELECT p.nom FROM products p WHERE p.id = a.cible_id)
                        WHEN 'categories' THEN (SELECT c.nom FROM categories c WHERE c.id = a.cible_id)
                        WHEN 'customers'  THEN (SELECT c.prenom || ' ' || c.nom FROM customers c WHERE c.id = a.cible_id)
                        WHEN 'users'      THEN (SELECT x.prenom || ' ' || x.nom FROM users x WHERE x.id = a.cible_id)
                        WHEN 'orders'     THEN (SELECT o.numero FROM orders o WHERE o.id = a.cible_id)
                    END AS cible_nom,
                    CASE a.table_cible
                        WHEN 'products' THEN (SELECT p.reference FROM products p WHERE p.id = a.cible_id)
                    END AS cible_ref
               FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
               $where
              ORDER BY a.created_at DESC, a.id DESC
              LIMIT " . max(1, $limite) . ' OFFSET ' . max(0, $offset),
            $params
        );
        return array_map(static fn ($l) => $l->getData(), $lignes);
    }

    public function compter(array $filtres): int
    {
        [$where, $params] = $this->construireWhere($filtres);
        return (int) $this->db->fetchField("SELECT COUNT(*) FROM audit_logs a $where", $params);
    }

    /** Les auteurs présents dans le journal (filtre « Utilisateur »). @return array<int, string> id => nom */
    public function auteurs(): array
    {
        $liste = [];
        foreach ($this->db->fetchAll(
            "SELECT DISTINCT u.id, u.prenom || ' ' || u.nom AS nom FROM audit_logs a JOIN users u ON u.id = a.user_id ORDER BY nom"
        ) as $l) {
            $liste[(int) $l['id']] = (string) $l['nom'];
        }
        return $liste;
    }

    /** Dernières actions (tableau de bord, phase 13). */
    public function derniers(int $nombre = 5): array
    {
        return $this->lister([], $nombre, 0);
    }

    /**
     * Qui a mis chaque élément dans la corbeille (dernière « suppression » de chaque id), en UNE requête.
     * @param list<int> $ids
     * @return array<int, string> cible_id => nom de l'auteur
     */
    public function auteursSuppression(string $table, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marques = implode(',', array_fill(0, count($ids), '?'));
        $resultat = [];
        foreach ($this->db->fetchAll(
            "SELECT a.cible_id, u.prenom || ' ' || u.nom AS auteur
               FROM audit_logs a JOIN users u ON u.id = a.user_id
              WHERE a.table_cible = ? AND a.action = ? AND a.cible_id IN ($marques)
              ORDER BY a.id",
            [$table, self::SUPPRESSION, ...$ids]
        ) as $l) {
            $resultat[(int) $l['cible_id']] = (string) $l['auteur']; // la dernière écrase les précédentes
        }
        return $resultat;
    }
}
