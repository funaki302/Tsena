<?php

declare(strict_types=1);

namespace app\controllers;

use app\utils\MiseEnPage;
use flight\Engine;

/**
 * Parent de tous les contrôleurs.
 *
 * Phase 6.1 du TO-DO — responsable : B — ETU004250
 * (Version écrite en avance par A — ETU004169 ; mises en page faites d'après design/.)
 */
abstract class BaseController
{
    /**
     * true : la vue occupe toute la largeur sous l'en-tête de la boutique (pages de compte, accueil…) ;
     * false : elle est centrée dans un bloc de 1200 px.
     */
    protected bool $pleinePage = false;

    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Rend $vue dans la variable $contenu, puis la mise en page autour : celle de la gestion
     * (barre latérale) ou celle de la boutique (en-tête + pied), choisie par MiseEnPage::choisir().
     * $ariane est aussi passée à la vue, qui l'affiche au-dessus de son h1 (layout/breadcrumb).
     *
     * @param array<string, mixed>       $donnees variables passées à la vue
     * @param list<array{0:string, 1:?string}> $ariane fil d'Ariane : [['Accueil', '/'], ['Connexion', null]]
     */
    protected function afficher(string $vue, array $donnees, string $titre, array $ariane = []): void
    {
        $this->app->render($vue, $donnees + ['ariane' => $ariane], 'contenu');
        $this->app->render(MiseEnPage::choisir(), ['titre' => $titre, 'pleinePage' => $this->pleinePage]);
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
