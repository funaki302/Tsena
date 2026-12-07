<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

/**
 * Rôle gestionnaire ou admin obligatoire, sinon 403.
 *
 * Phase 8.1 du TO-DO — responsable : A — ETU004169
 */
class GestionMiddleware
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        // TODO
    }
}
