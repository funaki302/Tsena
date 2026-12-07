<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Tables orders, order_lines, order_status_history.
 *
 * Phase 12 du TO-DO — responsable : B — ETU004250
 *
 * TODO : total(array $filtres) (EN PREMIER : utilisé par le tableau de bord), lister(), compter(), trouver(), lignes(), historique()
 */
class OrderModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }
}
