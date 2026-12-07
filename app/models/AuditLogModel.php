<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table audit_logs.
 *
 * Phase 15.3 du TO-DO — responsable : A — ETU004169
 *
 * TODO : ajouter(), derniers(), lister(), compter()
 */
class AuditLogModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }
}
