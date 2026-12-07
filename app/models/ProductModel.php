<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table products.
 *
 * Phase 10.2 du TO-DO — responsable : B — ETU004250
 *
 * TODO : construireWhere(), lister(), compter(), trouver(), creer(), modifier(), referenceExiste(), ajusterStock() + (phase 15) supprimer(), restaurer()…
 */
class ProductModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }
}
