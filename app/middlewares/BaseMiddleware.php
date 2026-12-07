<?php

declare(strict_types=1);

namespace app\middlewares;

use app\utils\{Auth, MiseEnPage};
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
        // Dans la mise en page de la gestion pour le personnel, de la boutique sinon (MiseEnPage::choisir()).
        $retour = Auth::estGestionnaire() ? ['/gestion', 'Retour au tableau de bord'] : ['/', "Retour à l'accueil"];
        $contenu = $this->app->view()->fetch('errors/403', [
            'message'      => $message,
            'ariane'       => [['Accueil', '/'], ['Accès refusé', null]],
            'lienRetour'   => $retour[0],
            'libelleRetour'=> $retour[1],
        ]);
        $html = $this->app->view()->fetch(MiseEnPage::choisir(), [
            'titre'      => 'Accès refusé',
            'contenu'    => $contenu,
            'pleinePage' => false,
        ]);
        $this->app->halt(403, $html);
    }
}
