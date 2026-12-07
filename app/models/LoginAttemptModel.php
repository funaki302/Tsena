<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table login_attempts : limite le nombre d'essais de mot de passe [Besoin 1, piège « aucune limite de tentatives »].
 *
 * Phase 7.2 du TO-DO — responsable : A — ETU004169
 */
class LoginAttemptModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }

    public function enregistrer(string $email, string $ip, bool $reussie): void
    {
        $this->db->runQuery(
            'INSERT INTO login_attempts (email, ip, reussie) VALUES (?, ?, ?)',
            [mb_substr(trim($email), 0, 190), mb_substr($ip, 0, 45), $reussie ? 1 : 0]
        );
    }

    /**
     * Nombre d'échecs pour cet e-mail pendant les $minutes dernières minutes,
     * en ne comptant que ceux APRÈS la dernière connexion réussie
     * (4 erreurs, puis une connexion réussie : le compteur repart de zéro).
     * La colonne email est COLLATE NOCASE : « Hery@… » et « hery@… » comptent ensemble.
     * « Après » se compare par id (toujours croissant) et non par created_at : created_at est à la seconde près,
     * des échecs dans la même seconde que la réussite n'auraient pas été comptés.
     */
    public function nbEchecsRecents(string $email, int $minutes): int
    {
        return (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM login_attempts
              WHERE email = ? AND reussie = 0
                AND created_at > datetime('now', ?)
                AND id > COALESCE(
                      (SELECT MAX(id) FROM login_attempts WHERE email = ? AND reussie = 1), 0)",
            [trim($email), '-' . $minutes . ' minutes', trim($email)]
        );
    }
}
