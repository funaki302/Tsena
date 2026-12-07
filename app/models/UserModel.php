<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table users.
 *
 * Phase 7.1 du TO-DO — responsable : A — ETU004169
 *
 * TODO (phase 7) : trouverParEmail(), trouverParId() (sans le hash), motDePasseHash(), creerClient() (transaction users + customers), marquerEmailVerifie(), changerMotDePasse()
 */
class UserModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }

    /**
     * L'utilisateur connecté, pour Auth::utilisateur() (phase 5.4), avec l'id de sa fiche client
     * en une seule requête. null si le compte n'existe pas, est supprimé ou désactivé.
     * Les colonnes sont listées : le hash du mot de passe n'en fait JAMAIS partie [piège besoin 5].
     *
     * @return array<string, mixed>|null
     */
    public function trouverPourSession(int $id): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT u.id, u.nom, u.prenom, u.email, u.role, u.email_verifie_at, u.langue, u.notif_email,
                    c.id AS customer_id
               FROM users u
               LEFT JOIN customers c ON c.user_id = u.id AND c.deleted_at IS NULL
              WHERE u.id = ? AND u.deleted_at IS NULL AND u.actif = 1',
            [$id]
        );
        return count($ligne) > 0 ? $ligne->getData() : null; // fetchRow() renvoie une Collection vide, pas null
    }
}
