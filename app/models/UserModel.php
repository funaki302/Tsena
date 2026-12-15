<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;
use Throwable;

/**
 * Table users (comptes) — et la fiche customers créée avec un compte client.
 *
 * Seules trouverParEmail() et motDePasseHash() lisent le hash du mot de passe : aucune autre méthode
 * ne le renvoie, il ne peut donc jamais arriver dans une vue [piège besoin 5].
 *
 * Phase 7.1 du TO-DO — responsable : A — ETU004169
 */
class UserModel implements Corbeillable
{
    /** Colonnes « publiques » d'un compte (JAMAIS mot_de_passe). */
    private const COLONNES = 'u.id, u.nom, u.prenom, u.email, u.role, u.email_verifie_at, u.email_en_attente, u.langue, u.notif_email, u.actif, u.created_at';

    /**
     * Compte technique au nom duquel l'API REST agit (historique des statuts, commandes sans compte client).
     * Il est désactivé et n'a pas de vrai mot de passe : personne ne peut s'y connecter.
     */
    public const EMAIL_COMPTE_API = 'api@supermarche.test';

    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }

    /**
     * Pour la CONNEXION uniquement : le compte avec son hash. null si inconnu ou supprimé.
     * (Un compte désactivé est renvoyé : le contrôleur affiche alors un message adapté.)
     *
     * @return array<string, mixed>|null
     */
    public function trouverParEmail(string $email): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT ' . self::COLONNES . ', u.mot_de_passe FROM users u WHERE u.email = ? AND u.deleted_at IS NULL',
            [trim($email)]
        );
        return count($ligne) > 0 ? $ligne->getData() : null;
    }

    /** Identifiant du compte technique de l'API, ou null s'il manque (base créée sans le seed). */
    public function idCompteApi(): ?int
    {
        $id = $this->db->fetchField('SELECT id FROM users WHERE email = ? AND deleted_at IS NULL', [self::EMAIL_COMPTE_API]);
        return $id === false || $id === null ? null : (int) $id;
    }

    /** @return array<string, mixed>|null le compte SANS le hash ; null si inconnu ou supprimé */
    public function trouverParId(int $id): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT ' . self::COLONNES . ' FROM users u WHERE u.id = ? AND u.deleted_at IS NULL',
            [$id]
        );
        return count($ligne) > 0 ? $ligne->getData() : null;
    }

    /**
     * L'utilisateur connecté, pour Auth::utilisateur() (phase 5.4), avec l'id de sa fiche client
     * en une seule requête. null si le compte n'existe pas, est supprimé ou désactivé.
     *
     * @return array<string, mixed>|null
     */
    public function trouverPourSession(int $id): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT ' . self::COLONNES . ', c.id AS customer_id
               FROM users u
               LEFT JOIN customers c ON c.user_id = u.id AND c.deleted_at IS NULL
              WHERE u.id = ? AND u.deleted_at IS NULL AND u.actif = 1',
            [$id]
        );
        return count($ligne) > 0 ? $ligne->getData() : null; // fetchRow() renvoie une Collection vide, pas null
    }

    /** Pour vérifier l'ancien mot de passe (profil, phase 14). */
    public function motDePasseHash(int $id): ?string
    {
        $hash = $this->db->fetchField('SELECT mot_de_passe FROM users WHERE id = ? AND deleted_at IS NULL', [$id]);
        return is_string($hash) ? $hash : null;
    }

    /**
     * L'e-mail est-il déjà pris ? Les comptes SUPPRIMÉS comptent aussi :
     * la contrainte UNIQUE de la colonne les inclut.
     */
    public function emailExiste(string $email, ?int $saufId = null): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?',
            [trim($email), $saufId ?? 0]
        ) > 0;
    }

    /**
     * Inscription d'un client : le compte ET sa fiche client, dans UNE transaction
     * (jamais un compte sans fiche, ni l'inverse).
     * Le rôle est écrit EN DUR dans le SQL : il ne vient jamais du formulaire [piège besoin 2].
     *
     * @param array{nom:string, prenom:string, email:string, telephone:string, mot_de_passe:string} $d
     * @return int id du compte créé
     */
    public function creerClient(array $d): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                "INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, 'client')",
                [$d['nom'], $d['prenom'], $d['email'], password_hash($d['mot_de_passe'], PASSWORD_DEFAULT)]
            );
            $id = (int) $this->db->lastInsertId();
            $this->db->runQuery(
                'INSERT INTO customers (user_id, nom, prenom, telephone, email) VALUES (?, ?, ?, ?, ?)',
                [$id, $d['nom'], $d['prenom'], $d['telephone'], $d['email']]
            );
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function marquerEmailVerifie(int $id): void
    {
        $this->db->runQuery(
            "UPDATE users SET email_verifie_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
              WHERE id = ? AND email_verifie_at IS NULL",
            [$id]
        );
    }

    public function changerMotDePasse(int $id, string $nouveau): void
    {
        $this->db->runQuery(
            'UPDATE users SET mot_de_passe = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [password_hash($nouveau, PASSWORD_DEFAULT), $id]
        );
    }

    /* ------------------------------------------------------------ profil (phase 14) */

    /** Fiche client liée au compte (téléphone, adresse…), ou null pour le personnel. */
    public function ficheClient(int $userId): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT id, telephone, adresse_livraison, quartier, ville FROM customers WHERE user_id = ? AND deleted_at IS NULL',
            [$userId]
        );
        return count($ligne) > 0 ? $ligne->getData() : null;
    }

    /**
     * Nom et prénom du compte ; pour un client, aussi sa fiche (mêmes nom et prénom, téléphone, adresse par défaut).
     * Une transaction : le compte et la fiche ne peuvent pas se contredire.
     * Seules les colonnes écrites ici peuvent changer : le rôle, l'e-mail ou l'état du compte jamais [piège besoin 2].
     *
     * @param array{nom:string, prenom:string} $infos
     * @param array{telephone:string, adresse_livraison:?string, quartier:?string, ville:string}|null $fiche null = personnel
     */
    public function modifierInfos(int $id, array $infos, ?array $fiche): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'UPDATE users SET nom = ?, prenom = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL',
                [$infos['nom'], $infos['prenom'], $id]
            );
            if ($fiche !== null) {
                $this->db->runQuery(
                    'UPDATE customers
                        SET nom = ?, prenom = ?, telephone = ?, adresse_livraison = ?, quartier = ?, ville = ?,
                            updated_at = CURRENT_TIMESTAMP
                      WHERE user_id = ? AND deleted_at IS NULL',
                    [$infos['nom'], $infos['prenom'], $fiche['telephone'], $fiche['adresse_livraison'],
                     $fiche['quartier'], $fiche['ville'], $id]
                );
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Changement d'e-mail, 1re étape : la nouvelle adresse est seulement MISE EN ATTENTE.
     * L'adresse actuelle reste celle de connexion (et reste vérifiée) jusqu'à la confirmation par le lien.
     */
    public function demanderChangementEmail(int $id, string $email): void
    {
        $this->db->runQuery(
            'UPDATE users SET email_en_attente = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL',
            [trim($email), $id]
        );
    }

    /** Annule la demande de changement d'e-mail en cours (l'adresse actuelle ne bouge pas). */
    public function annulerChangementEmail(int $id): void
    {
        $this->db->runQuery(
            'UPDATE users SET email_en_attente = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND email_en_attente IS NOT NULL',
            [$id]
        );
    }

    /**
     * Clic sur un lien de vérification qui confirme l'adresse $email :
     * - c'est l'adresse actuelle      → elle est marquée vérifiée ;
     * - c'est l'adresse en attente    → elle REMPLACE l'adresse actuelle (vérifiée), la fiche client suit ;
     * - ni l'une ni l'autre (demande annulée ou remplacée entre-temps) → rien, renvoie null.
     * Lève une PDOException 23000 si la nouvelle adresse a été prise entre-temps par un autre compte (contrainte UNIQUE).
     *
     * @return array{resultat: 'verifiee'|'remplacee', ancienne: string}|null
     */
    public function confirmerEmail(int $id, ?string $email): ?array
    {
        $compte = $this->trouverParId($id);
        if ($compte === null) {
            return null;
        }
        $ancienne = (string) $compte['email'];
        // Ancien lien sans adresse enregistrée : il confirme l'adresse actuelle.
        if ($email === null || mb_strtolower($email) === mb_strtolower($ancienne)) {
            $this->marquerEmailVerifie($id);
            return ['resultat' => 'verifiee', 'ancienne' => $ancienne];
        }
        if ($compte['email_en_attente'] === null || mb_strtolower($email) !== mb_strtolower((string) $compte['email_en_attente'])) {
            return null;
        }

        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'UPDATE users SET email = email_en_attente, email_en_attente = NULL, email_verifie_at = CURRENT_TIMESTAMP,
                        updated_at = CURRENT_TIMESTAMP
                  WHERE id = ? AND email_en_attente = ? AND deleted_at IS NULL',
                [$id, $email]
            );
            $this->db->runQuery(
                'UPDATE customers SET email = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND deleted_at IS NULL',
                [$email, $id]
            );
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return ['resultat' => 'remplacee', 'ancienne' => $ancienne];
    }

    /** Préférences enregistrées EN BASE (elles suivent l'utilisateur d'un appareil à l'autre) [Besoin 9]. */
    public function modifierPreferences(int $id, string $langue, bool $notifEmail): void
    {
        $this->db->runQuery(
            'UPDATE users SET langue = ?, notif_email = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL',
            [$langue, $notifEmail ? 1 : 0, $id]
        );
    }

    /* ------------------------------------------------------------ administration des comptes (phase 16) */

    public const ROLES = ['client' => 'Client', 'gestionnaire' => 'Gestionnaire', 'admin' => 'Administrateur'];

    /** Dernière connexion réussie (une sous-requête par ligne affichée, sur un index : pas de requête PHP en boucle). */
    private const DERNIERE_CONNEXION = '(SELECT MAX(la.created_at) FROM login_attempts la WHERE la.email = u.email AND la.reussie = 1)';

    /**
     * @param array{q?: string, role?: string, etat?: string} $filtres déjà ramenés à des valeurs permises
     * @return array{0: string, 1: list<mixed>}
     */
    private function whereComptes(array $filtres): array
    {
        $conditions = ['u.deleted_at IS NULL'];
        $params     = [];
        $q = trim((string) ($filtres['q'] ?? ''));
        if ($q !== '') {
            $motif = '%' . addcslashes($q, '%_\\') . '%';
            $conditions[] = "(u.nom LIKE ? ESCAPE '\\' OR u.prenom LIKE ? ESCAPE '\\' OR u.email LIKE ? ESCAPE '\\'
                              OR (u.prenom || ' ' || u.nom) LIKE ? ESCAPE '\\')";
            array_push($params, $motif, $motif, $motif, $motif);
        }
        $role = $filtres['role'] ?? '';
        if ($role === 'equipe') {
            $conditions[] = "u.role IN ('gestionnaire', 'admin')";
        } elseif (isset(self::ROLES[$role])) {
            $conditions[] = 'u.role = ?';
            $params[]     = $role;
        }
        $etat = $filtres['etat'] ?? '';
        if ($etat === 'actif' || $etat === 'desactive') {
            $conditions[] = 'u.actif = ' . ($etat === 'actif' ? 1 : 0);
        }
        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }

    /** Comptes (non supprimés) : l'équipe d'abord (admin, gestionnaires), puis les clients, par nom. */
    public function listerComptes(array $filtres, int $limite, int $offset): array
    {
        [$where, $params] = $this->whereComptes($filtres);
        $lignes = $this->db->fetchAll(
            'SELECT ' . self::COLONNES . ', ' . self::DERNIERE_CONNEXION . " AS derniere_connexion
               FROM users u
               $where
              ORDER BY CASE u.role WHEN 'admin' THEN 0 WHEN 'gestionnaire' THEN 1 ELSE 2 END,
                       u.nom COLLATE NOCASE, u.prenom COLLATE NOCASE, u.id
              LIMIT " . max(1, $limite) . ' OFFSET ' . max(0, $offset),
            $params
        );
        return array_map(static fn ($l) => $l->getData(), $lignes);
    }

    public function compterComptes(array $filtres): int
    {
        [$where, $params] = $this->whereComptes($filtres);
        return (int) $this->db->fetchField("SELECT COUNT(*) FROM users u $where", $params);
    }

    /** Un compte (non supprimé) avec sa dernière connexion et sa fiche client éventuelle. */
    public function trouverPourAdmin(int $id): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT ' . self::COLONNES . ', ' . self::DERNIERE_CONNEXION . ' AS derniere_connexion, c.id AS customer_id
               FROM users u
               LEFT JOIN customers c ON c.user_id = u.id AND c.deleted_at IS NULL
              WHERE u.id = ? AND u.deleted_at IS NULL',
            [$id]
        );
        return count($ligne) > 0 ? $ligne->getData() : null;
    }

    /** Administrateurs actifs (jamais 0 : le dernier ne peut être ni rétrogradé, ni désactivé, ni supprimé). */
    public function nbAdminsActifs(): int
    {
        return (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM users WHERE role = 'admin' AND actif = 1 AND deleted_at IS NULL"
        );
    }

    /**
     * Change le rôle. Un compte qui devient client reçoit une fiche client s'il n'en a pas
     * (téléphone à compléter dans son profil), sinon il ne pourrait pas commander.
     */
    public function changerRole(int $id, string $role): void
    {
        if (!isset(self::ROLES[$role])) {
            throw new \InvalidArgumentException("Rôle inconnu : $role");
        }
        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'UPDATE users SET role = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL',
                [$role, $id]
            );
            if ($role === 'client') {
                $this->db->runQuery(
                    "INSERT INTO customers (user_id, nom, prenom, telephone, email)
                     SELECT u.id, u.nom, u.prenom, '', u.email FROM users u
                      WHERE u.id = ? AND NOT EXISTS (SELECT 1 FROM customers c WHERE c.user_id = u.id)",
                    [$id]
                );
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Désactive (false) ou réactive (true). Un compte désactivé est déconnecté à sa page suivante (AuthMiddleware). */
    public function changerActif(int $id, bool $actif): bool
    {
        return $this->db->runQuery(
            'UPDATE users SET actif = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL AND actif <> ?',
            [$actif ? 1 : 0, $id, $actif ? 1 : 0]
        )->rowCount() === 1;
    }

    /**
     * Compte gestionnaire : rôle écrit EN DUR ; mot de passe aléatoire que personne ne connaît
     * (la personne choisit le sien avec le lien reçu par e-mail).
     * @return int id créé (PDOException 23000 si l'e-mail est pris entre-temps)
     */
    public function creerGestionnaire(string $nom, string $prenom, string $email): int
    {
        $this->db->runQuery(
            "INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, 'gestionnaire')",
            [$nom, $prenom, $email, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT)]
        );
        return (int) $this->db->lastInsertId();
    }

    /* ------------------------------------------------------------ corbeille (phase 15) */

    /**
     * Suppression LOGIQUE d'un compte (l'admin seul ; les règles « pas le sien, pas le dernier admin »
     * sont vérifiées par admin/UserController, phase 16). Le compte ne peut plus se connecter.
     */
    public function supprimer(int $id): bool
    {
        return $this->db->runQuery(
            'UPDATE users SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL',
            [$id]
        )->rowCount() === 1;
    }

    public function restaurer(int $id): bool
    {
        return $this->db->runQuery(
            'UPDATE users SET deleted_at = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NOT NULL',
            [$id]
        )->rowCount() === 1;
    }

    /** Un compte n'est JAMAIS supprimé définitivement : le journal des actions s'y rattache. */
    public function raisonRefusDefinitif(int $id): ?string
    {
        return 'Un compte ne se supprime jamais définitivement : le journal des actions doit toujours dire qui a fait quoi.';
    }

    public function supprimerDefinitivement(int $id): bool
    {
        return false; // voir raisonRefusDefinitif()
    }

    private const SQL_SUPPRIMES = "SELECT u.id, u.prenom || ' ' || u.nom AS libelle, u.email AS detail, u.deleted_at, u.role
              FROM users u
             WHERE u.deleted_at IS NOT NULL";

    public function listerSupprimes(): array
    {
        return array_map([$this, 'ligneCorbeille'], array_map(
            static fn ($l) => $l->getData(),
            $this->db->fetchAll(self::SQL_SUPPRIMES . ' ORDER BY u.deleted_at DESC, u.id DESC')
        ));
    }

    public function compterSupprimes(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM users WHERE deleted_at IS NOT NULL');
    }

    public function trouverSupprime(int $id): ?array
    {
        $ligne = $this->db->fetchRow(self::SQL_SUPPRIMES . ' AND u.id = ?', [$id]);
        return count($ligne) > 0 ? $this->ligneCorbeille($ligne->getData()) : null;
    }

    private function ligneCorbeille(array $l): array
    {
        $l['info'] = ['client' => 'Client', 'gestionnaire' => 'Gestionnaire', 'admin' => 'Administrateur'][$l['role']] ?? $l['role'];
        unset($l['role']);
        return $l;
    }
}
