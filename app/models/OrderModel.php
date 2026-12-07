<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Tables orders, order_lines, order_status_history.
 *
 * Phase 12 du TO-DO — responsable : B — ETU004250
 *
 * TODO : total(array $filtres) (EN PREMIER : utilisé par le tableau de bord), lister(), compter(), trouver(), lignes(), historique()
 */
class OrderModel
{
    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }

    /**
     * Commande du client CONNECTÉ, ou null [Besoin 2 — piège « données d'autrui par l'id »].
     * La propriété est vérifiée DANS LE SQL (c.user_id = ?) : une commande d'un autre client
     * renvoie null exactement comme une commande inexistante → le contrôleur répond 404 (pas 403 :
     * on ne révèle pas qu'elle existe).
     *
     * Phase 8.3 du TO-DO — écrit par A — ETU004169 (utilisé par CommandeClientController::detail() et annuler() de B).
     */
    public function trouverPourClient(int $id, int $userId): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT o.*
               FROM orders o
               JOIN customers c ON c.id = o.customer_id
              WHERE o.id = ? AND c.user_id = ? AND o.deleted_at IS NULL',
            [$id, $userId]
        );
        return count($ligne) > 0 ? $ligne->getData() : null; // fetchRow() renvoie une Collection vide, pas null
    }
}
