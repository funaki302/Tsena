<?php

declare(strict_types=1);

namespace app\middlewares;

use app\utils\Auth;

/**
 * Visiteur seulement : un utilisateur connecté est renvoyé vers son espace.
 *
 * Phase 8.1 du TO-DO — responsable : A — ETU004169
 */
class GuestMiddleware extends BaseMiddleware
{
    public function before(array $params): void
    {
        if (Auth::estConnecte()) {
            $this->rediriger(Auth::estGestionnaire() ? '/gestion' : '/');
        }
    }
}
