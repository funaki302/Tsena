<?php

declare(strict_types=1);

namespace app\middlewares;

use app\utils\Csrf;

/**
 * Tout POST sans jeton CSRF valide → 403 [Besoins 6 et 7].
 *
 * Phase 8.1 du TO-DO — responsable : A — ETU004169
 */
class CsrfMiddleware extends BaseMiddleware
{
    public function before(array $params): void
    {
        $requete = $this->app->request();
        if ($requete->method !== 'POST') {
            return;
        }
        if (!Csrf::verifier($requete->data[Csrf::CHAMP] ?? null)) {
            $this->interdire('Formulaire expiré : rechargez la page puis réessayez.');
        }
    }
}
