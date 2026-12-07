<?php

declare(strict_types=1);

namespace app\models;

use app\utils\Mail;
use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table notifications (cloche 🔔) [Besoin 10].
 *
 * Phase 17.1 du TO-DO — responsable : A — ETU004169
 *
 * Utilisation par B (CommandeService, phase 12) :
 *     $notifs = new NotificationModel($app);
 *     $notifs->creer($userIdDuClient, 'Votre commande CMD-2026-000042 est prête à être retirée.', '/mes-commandes/42');
 *     $notifs->creerPourPersonnel('Nouvelle commande CMD-2026-000042 de Hery Randria (33 300 Ar).', '/gestion/commandes/42');
 * Une fiche client SANS compte (commande par téléphone) n'a pas de user_id : pas de notification à créer.
 *
 * Toute lecture ou modification d'une notification passe par user_id = ? : on ne touche jamais celle d'un autre.
 */
class NotificationModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }

    /**
     * Crée une notification ; si l'utilisateur l'a choisi dans son profil (notif_email = 1), l'envoie aussi par e-mail.
     *
     * @param string|null $lien chemin du site (« /mes-commandes/42 ») ; tout autre valeur est ignorée
     * @return int id créé (0 si le compte n'existe pas ou plus)
     */
    public function creer(int $userId, string $message, ?string $lien = null): int
    {
        $destinataire = $this->db->fetchRow(
            'SELECT email, prenom, notif_email FROM users WHERE id = ? AND actif = 1 AND deleted_at IS NULL',
            [$userId]
        );
        if (count($destinataire) === 0) {
            return 0;
        }
        $lien = self::lienInterne($lien);
        $this->db->runQuery('INSERT INTO notifications (user_id, message, lien) VALUES (?, ?, ?)', [$userId, $message, $lien]);
        $id = (int) $this->db->lastInsertId();

        if ((int) $destinataire['notif_email'] === 1) {
            Mail::envoyer(
                (string) $destinataire['email'],
                'Tsena — ' . mb_strimwidth($message, 0, 70, '…'),
                "Bonjour {$destinataire['prenom']},\n\n$message\n"
                . ($lien !== null ? "\n" . Mail::lienAbsolu($lien) . "\n" : '')
                . "\nVous recevez cet e-mail car les notifications par e-mail sont activées dans votre profil."
            );
        }
        return $id;
    }

    /**
     * Même notification pour tout le personnel actif (gestionnaires et admin), par ex. à chaque nouvelle commande.
     * @return int nombre de notifications créées
     */
    public function creerPourPersonnel(string $message, ?string $lien = null): int
    {
        $ids = $this->db->fetchAll(
            "SELECT id FROM users WHERE role IN ('gestionnaire', 'admin') AND actif = 1 AND deleted_at IS NULL"
        );
        $n = 0;
        foreach ($ids as $ligne) {
            $n += $this->creer((int) $ligne['id'], $message, $lien) > 0 ? 1 : 0;
        }
        return $n;
    }

    /** Nombre de non lues (badge de la cloche). */
    public function nonLues(int $userId): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu_at IS NULL', [$userId]);
    }

    /** @return list<array<string, mixed>> les plus récentes d'abord */
    public function lister(int $userId, bool $seulementNonLues, int $limite, int $offset): array
    {
        $lignes = $this->db->fetchAll(
            'SELECT id, message, lien, lu_at, created_at
               FROM notifications
              WHERE user_id = ?' . ($seulementNonLues ? ' AND lu_at IS NULL' : '') . '
              ORDER BY created_at DESC, id DESC
              LIMIT ' . max(1, $limite) . ' OFFSET ' . max(0, $offset),
            [$userId]
        );
        return array_map(static fn ($l) => $l->getData(), $lignes);
    }

    public function compter(int $userId, bool $seulementNonLues): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ?' . ($seulementNonLues ? ' AND lu_at IS NULL' : ''),
            [$userId]
        );
    }

    /**
     * Notification de CET utilisateur, ou null (celle d'un autre = inexistante → 404).
     */
    public function trouver(int $id, int $userId): ?array
    {
        $ligne = $this->db->fetchRow('SELECT id, message, lien, lu_at FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
        return count($ligne) > 0 ? $ligne->getData() : null;
    }

    /** Marque comme lue, seulement si elle appartient à $userId. */
    public function marquerLue(int $id, int $userId): void
    {
        $this->db->runQuery(
            'UPDATE notifications SET lu_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ? AND lu_at IS NULL',
            [$id, $userId]
        );
    }

    /** @return int nombre de notifications passées à « lue » */
    public function toutMarquerLues(int $userId): int
    {
        return $this->db->runQuery(
            'UPDATE notifications SET lu_at = CURRENT_TIMESTAMP WHERE user_id = ? AND lu_at IS NULL',
            [$userId]
        )->rowCount();
    }

    /** Seul un chemin du site est gardé (« /… », pas « //site.com » ni « javascript:… »). */
    private static function lienInterne(?string $lien): ?string
    {
        return $lien !== null && preg_match('#^/(?![/\\\\])#', $lien) === 1 ? $lien : null;
    }
}
