<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table login_attempts.
 *
 * Phase 7.2 du TO-DO — responsable : A — ETU004169
 *
 * TODO : enregistrer(), nbEchecsRecents()
 */
class LoginAttemptModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }
}
