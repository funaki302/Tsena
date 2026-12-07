<?php

declare(strict_types=1);

namespace app\utils;

use app\models\UserModel;
use Flight;

/**
 * Qui est connecté ? [Besoins 1 et 2]
 *
 * La session ne contient QUE l'id de l'utilisateur et l'heure de sa dernière activité.
 * Le reste (nom, RÔLE, compte actif ou non) est TOUJOURS relu en base, une fois par requête :
 * un rôle retiré ou un compte désactivé par l'admin prend effet dès la page suivante,
 * et un rôle ne peut jamais venir d'un formulaire ou d'un cookie.
 *
 * Phase 5.4 du TO-DO — responsable : A — ETU004169
 */
final class Auth
{
    private const CLE_ID       = 'utilisateur_id';
    private const CLE_ACTIVITE = 'derniere_activite';

    /** Cache de la requête en cours : false = pas encore lu, null = personne / compte invalide. */
    private static array|null|false $utilisateur = false;

    /** À appeler après avoir vérifié le mot de passe (AuthController::connexion, phase 7). */
    public static function connecter(array $utilisateur): void
    {
        // Nouvel identifiant de session : un identifiant volé AVANT la connexion ne sert plus à rien
        // (fixation de session). Le contenu de $_SESSION (le panier !) est conservé.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION[self::CLE_ID]       = (int) $utilisateur['id'];
        $_SESSION[self::CLE_ACTIVITE] = time();
        Csrf::renouveler();
        self::$utilisateur = false;
    }

    /** Vide la session, supprime le cookie et détruit la session côté serveur. */
    public static function deconnecter(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 3600,
                'path'     => $p['path'],
                'domain'   => $p['domain'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?: 'Lax',
            ]);
            session_destroy();
        }
        self::$utilisateur = false;
    }

    /** Id de la session (sans vérifier en base). Pour savoir si un compte valide est connecté : estConnecte(). */
    public static function id(): ?int
    {
        $id = $_SESSION[self::CLE_ID] ?? null;
        return is_int($id) && $id > 0 ? $id : null;
    }

    /**
     * L'utilisateur connecté, relu en base (une seule requête par page grâce au cache) ;
     * null si personne n'est connecté, ou si le compte a été supprimé ou désactivé.
     * Ne contient JAMAIS le hash du mot de passe.
     *
     * @return array{id:int, nom:string, prenom:string, email:string, role:string, customer_id:?int, ...}|null
     */
    public static function utilisateur(): ?array
    {
        if (self::$utilisateur === false) {
            $id = self::id();
            self::$utilisateur = $id === null ? null : (new UserModel(Flight::app()))->trouverPourSession($id);
        }
        return self::$utilisateur;
    }

    public static function estConnecte(): bool
    {
        return self::utilisateur() !== null;
    }

    public static function role(): ?string
    {
        return self::utilisateur()['role'] ?? null;
    }

    public static function estClient(): bool
    {
        return self::role() === 'client';
    }

    /** Vrai pour le gestionnaire ET l'admin : l'admin peut tout ce que peut le gestionnaire. */
    public static function estGestionnaire(): bool
    {
        return in_array(self::role(), ['gestionnaire', 'admin'], true);
    }

    public static function estAdmin(): bool
    {
        return self::role() === 'admin';
    }

    /** Id de la fiche client liée au compte connecté (panier, commandes) ; null pour le personnel. */
    public static function customerId(): ?int
    {
        $id = self::utilisateur()['customer_id'] ?? null;
        return $id === null ? null : (int) $id;
    }

    /** Plus de $duree secondes sans activité ? (utilisé par AuthMiddleware, phase 8.1) */
    public static function sessionExpiree(int $duree): bool
    {
        $derniere = $_SESSION[self::CLE_ACTIVITE] ?? null;
        return !is_int($derniere) || time() - $derniere > $duree;
    }

    /** Note l'activité de la page en cours (appelé par AuthMiddleware à chaque page). */
    public static function noterActivite(): void
    {
        $_SESSION[self::CLE_ACTIVITE] = time();
    }

    /** Force la relecture en base (après une modification du profil, par exemple). */
    public static function oublierCache(): void
    {
        self::$utilisateur = false;
    }
}
