<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table tokens : liens « vérifier mon e-mail » et « choisir un nouveau mot de passe ».
 *
 * - Le jeton envoyé par e-mail n'est JAMAIS stocké : seulement son empreinte SHA-256.
 *   Quelqu'un qui lit la base ne peut donc pas utiliser les liens.
 * - Un jeton a TOUJOURS une date d'expiration et ne sert qu'UNE fois [Besoin 1].
 *
 * Phase 7.2 du TO-DO — responsable : A — ETU004169
 */
class TokenModel
{
    public const VERIFICATION_EMAIL = 'verification_email';
    public const RESET_MDP          = 'reset_mdp';

    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }

    /**
     * Crée un jeton et renvoie sa valeur EN CLAIR (pour le lien). Seule son empreinte est enregistrée.
     * $email : pour une vérification d'e-mail, l'adresse que ce lien confirme (actuelle ou nouvelle adresse demandée).
     */
    public function creer(int $userId, string $type, int $dureeMinutes, ?string $email = null): string
    {
        $jeton = bin2hex(random_bytes(32)); // 64 caractères hexadécimaux, impossibles à deviner
        $this->db->runQuery(
            "INSERT INTO tokens (user_id, type, token_hash, email, expire_at) VALUES (?, ?, ?, ?, datetime('now', ?))",
            [$userId, $type, hash('sha256', $jeton), $email, '+' . $dureeMinutes . ' minutes']
        );
        return $jeton;
    }

    /**
     * Le jeton est-il valable ? (bon type, pas expiré, pas déjà utilisé, compte toujours là)
     *
     * @return array{id:int, user_id:int, email:?string}|null
     */
    public function valider(string $jeton, string $type): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $jeton) !== 1) {
            return null; // inutile d'interroger la base pour une valeur qui n'a pas le bon format
        }
        $ligne = $this->db->fetchRow(
            "SELECT t.id, t.user_id, t.email
               FROM tokens t
               JOIN users u ON u.id = t.user_id AND u.deleted_at IS NULL AND u.actif = 1
              WHERE t.token_hash = ? AND t.type = ?
                AND t.utilise_at IS NULL AND t.expire_at > datetime('now')",
            [hash('sha256', $jeton), $type]
        );
        return count($ligne) > 0
            ? ['id' => (int) $ligne['id'], 'user_id' => (int) $ligne['user_id'], 'email' => $ligne['email'] !== null ? (string) $ligne['email'] : null]
            : null;
    }

    /**
     * Marque le jeton comme utilisé. Renvoie false s'il l'était déjà
     * (double clic, deux onglets) : la condition « utilise_at IS NULL » garantit un seul usage.
     */
    public function marquerUtilise(int $id): bool
    {
        return $this->db->runQuery(
            'UPDATE tokens SET utilise_at = CURRENT_TIMESTAMP WHERE id = ? AND utilise_at IS NULL',
            [$id]
        )->rowCount() === 1;
    }

    /**
     * Nombre de jetons d'un type créés pour ce compte pendant les $minutes dernières minutes,
     * utilisés ou non : sert à limiter les demandes répétées (anti-spam de liens).
     */
    public function nbRecents(int $userId, string $type, int $minutes): int
    {
        $ligne = $this->db->fetchRow(
            "SELECT COUNT(*) AS n FROM tokens WHERE user_id = ? AND type = ? AND created_at > datetime('now', ?)",
            [$userId, $type, '-' . $minutes . ' minutes']
        );
        return (int) ($ligne['n'] ?? 0);
    }

    /**
     * Vérification d'e-mail : annule les liens non utilisés qui confirment CETTE adresse (un seul lien valable à la fois
     * par adresse). Le lien de l'adresse actuelle et celui de la nouvelle adresse demandée restent indépendants.
     */
    public function invaliderVerification(int $userId, string $email): void
    {
        $this->db->runQuery(
            'UPDATE tokens SET utilise_at = CURRENT_TIMESTAMP
              WHERE user_id = ? AND type = ? AND utilise_at IS NULL AND (email = ? OR email IS NULL)',
            [$userId, self::VERIFICATION_EMAIL, $email]
        );
    }

    /** Annule tous les jetons non utilisés d'un type pour ce compte (un seul lien valable à la fois). */
    public function invaliderTous(int $userId, string $type): void
    {
        $this->db->runQuery(
            'UPDATE tokens SET utilise_at = CURRENT_TIMESTAMP WHERE user_id = ? AND type = ? AND utilise_at IS NULL',
            [$userId, $type]
        );
    }
}
