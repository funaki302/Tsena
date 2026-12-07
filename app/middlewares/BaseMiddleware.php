<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

/**
 * Parent des middlewares d'accès : redirection et page 403 qui ARRÊTENT la requête.
 *
 * Phase 8.1 du TO-DO — responsable : A — ETU004169
 *
 * ⚠️ Dans Flight, un middleware qui renvoie false déclenche un 403 « Forbidden » brut,
 * qui écraserait une redirection : on arrête donc avec halt(), qui garde les en-têtes déjà posés (CSP…).
 */
abstract class BaseMiddleware
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /** Redirige (303) et arrête la requête : la route n'est jamais exécutée. */
    protected function rediriger(string $url): void
    {
        $this->app->response()->header('Location', $url);
        $this->app->halt(303);
    }

    /** Page 403 et arrêt de la requête [Besoin 2]. */
    protected function interdire(string $message = "Vous n'avez pas accès à cette page."): void
    {
        // TODO (B, phase 6.5) : rendre la vue errors/403 dans la vraie mise en page.
        $html = $this->app->view()->fetch('layout/provisoire', [
            'titre'   => 'Accès refusé',
            'ariane'  => [],
            'contenu' => '<h1>Accès refusé</h1><p>' . e($message) . '</p><p><a href="/">Retour à l\'accueil</a></p>',
        ]);
        $this->app->halt(403, $html);
    }
}
