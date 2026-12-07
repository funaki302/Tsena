<?php

declare(strict_types=1);

namespace app\controllers;

use flight\Engine;

/**
 * Parent de tous les contrôleurs.
 *
 * Phase 6.1 du TO-DO — responsable : B — ETU004250
 *
 * TODO : afficher(string $vue, array $donnees, string $titre, array $ariane = []) : rend la vue dans $contenu puis layout/layout
 */
abstract class BaseController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }
}
