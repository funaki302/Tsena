<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table notifications.
 *
 * Phase 17.1 du TO-DO — responsable : A — ETU004169
 *
 * TODO : creer(), nonLues(), lister(), marquerLue($id, $userId)
 */
class NotificationModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }
}
