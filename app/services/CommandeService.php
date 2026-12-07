<?php

declare(strict_types=1);

namespace app\services;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Seule façon de créer / annuler / faire avancer une commande (transactions + stock).
 *
 * Phase 12.1 du TO-DO — responsable : B — ETU004250
 *
 * TODO : passer(), annuler(), changerStatut()
 */
class CommandeService
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }
}
