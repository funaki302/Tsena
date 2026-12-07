<?php

declare(strict_types=1);

namespace app\controllers;

use flight\Engine;

/**
 * Parent de tous les contrôleurs.
 *
 * Phase 6.1 du TO-DO — responsable : B — ETU004250
 * (Version écrite en avance par A pour la phase 7, avec une mise en page PROVISOIRE.)
 */
abstract class BaseController
{
    /**
     * Mise en page utilisée par afficher().
     * TODO (B, phase 6) : remplacer par 'layout/layout' une fois la vraie mise en page faite d'après design/.
     */
    protected const LAYOUT = 'layout/provisoire';

    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Rend $vue dans la variable $contenu, puis la mise en page autour.
     *
     * @param array<string, mixed>       $donnees variables passées à la vue
     * @param list<array{0:string, 1:?string}> $ariane fil d'Ariane : [['Accueil', '/'], ['Connexion', null]]
     */
    protected function afficher(string $vue, array $donnees, string $titre, array $ariane = []): void
    {
        $this->app->render($vue, $donnees, 'contenu');
        $this->app->render(static::LAYOUT, ['titre' => $titre, 'ariane' => $ariane]);
    }

    /** Valeur d'un champ POST, toujours en chaîne (un tableau envoyé par un formulaire bricolé devient ''). */
    protected function champ(string $nom): string
    {
        $v = $this->app->request()->data[$nom] ?? null;
        return is_scalar($v) ? (string) $v : '';
    }

    /** Toutes les données POST, en tableau. */
    protected function donneesPost(): array
    {
        return $this->app->request()->data->getData();
    }

    /** Paramètres de configuration de la section 'app' de config.php. */
    protected function config(string $cle): mixed
    {
        return $this->app->get('config')['app'][$cle] ?? null;
    }
}
