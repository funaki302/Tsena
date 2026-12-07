<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table customers.
 *
 * Phase 9.1 du TO-DO — responsable : A — ETU004169
 *
 * TODO : construireWhere(), lister(), compter(), trouver(), creer(), modifier() + (phase 15) supprimer(), restaurer(), supprimerDefinitivement(), listerSupprimes()
 */
class CustomerModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }
}
