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
 * TODO : trouverParEmail(), trouverParId() (sans le hash), motDePasseHash(), creerClient() (transaction users + customers), marquerEmailVerifie(), changerMotDePasse()
 */
class UserModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }
}
