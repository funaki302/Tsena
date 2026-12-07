<?php

declare(strict_types=1);

namespace app\utils;

use Flight;

/**
 * Choix de la mise en page d'après design/ :
 * - layout/gestion (barre latérale) pour le personnel sur /gestion, /admin, /profil et /notifications ;
 * - layout/layout (en-tête et pied de la boutique) partout ailleurs, et toujours pour un client ou un visiteur
 *   (un client qui tape /gestion voit sa page 403 dans la boutique, sans le menu de la gestion).
 *
 * Écrit par A — ETU004169. Utilisé par BaseController::afficher(), BaseMiddleware::interdire() et routes.php.
 */
final class MiseEnPage
{
    public const BOUTIQUE = 'layout/layout';
    public const GESTION  = 'layout/gestion';

    public static function choisir(): string
    {
        $chemin = parse_url(Flight::request()->url, PHP_URL_PATH) ?: '/';
        $espacePersonnel = preg_match('#^/(gestion|admin|profil|notifications)(/|$)#', $chemin) === 1;
        return $espacePersonnel && Auth::estGestionnaire() ? self::GESTION : self::BOUTIQUE;
    }

    /** Rend une page simple (titre + paragraphe) dans la bonne mise en page — pages provisoires, 403. */
    public static function pageSimple(string $titre, string $texte, array $ariane = [], ?string $lien = null, ?string $libelleLien = null): string
    {
        $vue = Flight::view();
        $contenu = $vue->fetch('layout/page_simple', compact('titre', 'texte', 'ariane', 'lien', 'libelleLien'));
        return $vue->fetch(self::choisir(), ['titre' => $titre, 'contenu' => $contenu, 'pleinePage' => false]);
    }
}
