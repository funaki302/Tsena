<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table tokens.
 *
 * Phase 7.2 du TO-DO — responsable : A — ETU004169
 *
 * TODO : creer(), valider(), marquerUtilise()
 */
class TokenModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }
}
