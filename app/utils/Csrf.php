<?php

declare(strict_types=1);

namespace app\utils;

/**
 * Jeton anti-CSRF [Besoins 6 et 7].
 *
 * Un autre site peut faire envoyer un formulaire POST à notre site par le navigateur de l'utilisateur
 * (avec son cookie de session). Il ne peut pas, en revanche, lire le jeton caché dans nos pages :
 * un POST sans le bon jeton est donc refusé (par CsrfMiddleware, phase 8.1).
 *
 * Utilisation dans une vue :      <form method="post"> <?= Csrf::champ() ?> ... </form>
 * Vérification (CsrfMiddleware) :  Csrf::verifier($app->request()->data->_csrf)
 *
 * Phase 5.2 du TO-DO — responsable : A — ETU004169
 */
final class Csrf
{
    /** Nom du champ caché ET de la clé en session. */
    public const CHAMP = '_csrf';

    /** Renvoie le jeton de la session (le crée au premier appel). Un seul jeton par session. */
    public static function jeton(): string
    {
        if (empty($_SESSION[self::CHAMP]) || !is_string($_SESSION[self::CHAMP])) {
            $_SESSION[self::CHAMP] = bin2hex(random_bytes(32)); // 64 caractères imprévisibles
        }
        return $_SESSION[self::CHAMP];
    }

    /** Le champ caché à mettre dans CHAQUE formulaire POST. */
    public static function champ(): string
    {
        return '<input type="hidden" name="' . self::CHAMP . '" value="'
            . htmlspecialchars(self::jeton(), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Le jeton envoyé est-il celui de la session ?
     * hash_equals() compare en temps constant : on ne peut pas deviner le jeton caractère par caractère
     * en mesurant la durée de la comparaison.
     */
    public static function verifier(mixed $jeton): bool
    {
        $attendu = $_SESSION[self::CHAMP] ?? '';
        return is_string($attendu) && $attendu !== ''
            && is_string($jeton) && hash_equals($attendu, $jeton);
    }

    /** Oublie le jeton : un nouveau sera créé. Appelé à la connexion et à la déconnexion (Auth). */
    public static function renouveler(): void
    {
        unset($_SESSION[self::CHAMP]);
    }
}
