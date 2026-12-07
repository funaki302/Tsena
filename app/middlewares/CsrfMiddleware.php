<?php

declare(strict_types=1);

namespace app\middlewares;

use app\utils\Csrf;
use flight\Engine;

/**
 * Tout POST sans jeton CSRF valide → 403 [Besoins 6 et 7].
 *
 * Phase 8.1 du TO-DO — responsable : A — ETU004169
 * (Écrit en avance pour protéger les formulaires de la phase 7.)
 */
class CsrfMiddleware
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        $requete = $this->app->request();
        if ($requete->method !== 'POST') {
            return;
        }
        if (!Csrf::verifier($requete->data[Csrf::CHAMP] ?? null)) {
            // TODO (phase 8) : afficher la vue errors/403 de B au lieu d'un texte brut.
            $this->app->halt(403, 'Formulaire expiré : rechargez la page puis réessayez.');
        }
    }
}
