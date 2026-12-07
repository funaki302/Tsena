<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table categories.
 *
 * Phase 10.1 du TO-DO — responsable : B — ETU004250
 *
 * TODO : lister() (avec nb de produits), creer(), modifier(), nomExiste() + (phase 15) supprimer(), restaurer()…
 */
class CategoryModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }
}
