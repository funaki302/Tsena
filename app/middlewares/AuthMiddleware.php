<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

/**
 * Utilisateur connecté obligatoire ; session expirée → déconnexion.
 *
 * Phase 8.1 du TO-DO — responsable : A — ETU004169
 */
class AuthMiddleware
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
