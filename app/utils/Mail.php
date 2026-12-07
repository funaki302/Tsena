<?php

declare(strict_types=1);

namespace app\utils;

use Flight;

/**
 * Envoi d'e-mails SIMULÉ : pas de serveur mail dans ce projet, chaque e-mail est ajouté à app/log/mails.log.
 * En développement, le contrôleur affiche aussi le lien dans un message flash « info ».
 *
 *     Mail::envoyer($email, 'Confirmez votre adresse e-mail', "Cliquez ici : " . Mail::lienAbsolu('/verifier-email/' . $jeton));
 *
 * Phase 7.3 du TO-DO (préparée en phase 5) — responsable : A — ETU004169
 */
final class Mail
{
    public static function envoyer(string $destinataire, string $sujet, string $corps): void
    {
        // Retours à la ligne interdits dans l'en-tête : sinon on pourrait injecter d'autres destinataires.
        $destinataire = str_replace(["\r", "\n"], '', $destinataire);
        $sujet        = str_replace(["\r", "\n"], ' ', $sujet);

        $message = sprintf(
            "==================== %s ====================\nÀ : %s\nSujet : %s\n\n%s\n\n",
            date('d/m/Y H:i:s'),
            $destinataire,
            $sujet,
            $corps
        );
        file_put_contents(self::fichier(), $message, FILE_APPEND | LOCK_EX);
    }

    /**
     * URL complète d'une page, pour un lien dans un e-mail : « http://localhost:8000/reinitialiser/abc… ».
     * L'adresse du site vient de config.php ('url_site'), PAS de l'en-tête Host envoyé par le navigateur :
     * sinon un pirate pourrait faire envoyer un lien de réinitialisation pointant vers SON site.
     */
    public static function lienAbsolu(string $chemin): string
    {
        $base = Flight::get('config')['app']['url_site'] ?? 'http://localhost:8000';
        return rtrim($base, '/') . '/' . ltrim($chemin, '/');
    }

    private static function fichier(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'log' . DIRECTORY_SEPARATOR . 'mails.log';
    }
}
