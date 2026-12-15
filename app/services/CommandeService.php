<?php

declare(strict_types=1);

namespace app\services;

use app\models\AuditLogModel;
use app\models\CustomerModel;
use app\models\NotificationModel;
use app\models\OrderModel;
use app\models\UserModel;
use flight\database\PdoWrapper;
use flight\Engine;
use DomainException;
use InvalidArgumentException;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Seule façon de créer / annuler / faire avancer une commande (transactions + stock).
 *
 * Phase 12.1 du TO-DO — responsable : B — ETU004250
 */
class CommandeService
{
    protected PdoWrapper $db;
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->db = $app->db();
    }

    /**
     * Crée une commande depuis un tableau [product_id => quantite].
     *
     * @param array<int|string, int|string> $lignes
     */
    public function passer(
        int $customerId,
        int $saisiePar,
        array $lignes,
        string $modeReception,
        ?string $adresse,
        string $jetonEnvoi
    ): int {
        if ($customerId < 1 || $saisiePar < 1) {
            throw new InvalidArgumentException('Le client et l’auteur de la commande sont requis.');
        }
        if (preg_match('/^[a-f0-9]{64}$/', $jetonEnvoi) !== 1) {
            throw new InvalidArgumentException('Le jeton de validation est invalide.');
        }

        $existante = $this->commandeExistante($customerId, $saisiePar, $jetonEnvoi);
        if ($existante !== null) {
            return $existante;
        }

        if (!in_array($modeReception, ['livraison', 'retrait'], true)) {
            throw new InvalidArgumentException('Choisissez un mode de réception valide.');
        }
        $adresse = $adresse === null ? null : trim($adresse);
        if ($modeReception === 'livraison' && ($adresse === null || $adresse === '')) {
            throw new InvalidArgumentException('Une adresse est obligatoire pour une livraison.');
        }
        if ($modeReception === 'retrait') {
            $adresse = null;
        } elseif ($adresse !== null && mb_strlen($adresse) > 300) {
            throw new InvalidArgumentException('L’adresse ne peut pas dépasser 300 caractères.');
        }

        $lignes = $this->normaliserLignes($lignes);
        if ($lignes === []) {
            throw new InvalidArgumentException('Le panier ne contient aucun article.');
        }

        $maximum = $this->configurationEntiere('quantite_max_par_ligne');
        foreach ($lignes as $quantite) {
            if ($quantite > $maximum) {
                throw new InvalidArgumentException('La quantité maximale par produit est de ' . $maximum . '.');
            }
        }
        $fraisLivraison = $modeReception === 'livraison'
            ? $this->configurationEntiere('frais_livraison', true)
            : 0;
        $minimumCommande = $this->configurationEntiere('commande_minimum', true);

        $this->db->beginTransaction();
        try {
            $placeholders = implode(', ', array_fill(0, count($lignes), '?'));
            $produits = $this->db->fetchAll(
                "SELECT id, nom, prix, stock
                   FROM products
                  WHERE id IN ($placeholders) AND deleted_at IS NULL AND en_vente = 1",
                array_keys($lignes)
            );
            $parId = [];
            foreach ($produits as $produit) {
                $produit = is_array($produit) ? $produit : $produit->getData();
                $parId[(int) $produit['id']] = $produit;
            }
            if (count($parId) !== count($lignes)) {
                throw new DomainException('Un ou plusieurs produits du panier ne sont plus disponibles.');
            }

            $sousTotal = 0;
            foreach ($lignes as $productId => $quantite) {
                $produit = $parId[$productId];
                $stock = (int) $produit['stock'];
                if ($stock < $quantite) {
                    throw new DomainException(
                        'Stock insuffisant : il ne reste que ' . $stock . ' « ' . $produit['nom'] . ' ».'
                    );
                }
                $prix = (int) $produit['prix'];
                $ligneTotal = $this->multiplierMontant($prix, $quantite);
                $sousTotal = $this->additionnerMontant($sousTotal, $ligneTotal);
            }
            if ($sousTotal < $minimumCommande) {
                throw new DomainException(
                    'Le minimum de commande est de ' . montant($minimumCommande) . '.'
                );
            }
            $total = $this->additionnerMontant($sousTotal, $fraisLivraison);

            foreach ($lignes as $productId => $quantite) {
                $modifie = $this->db->runQuery(
                    'UPDATE products
                        SET stock = stock - ?, updated_at = CURRENT_TIMESTAMP
                      WHERE id = ? AND stock >= ? AND deleted_at IS NULL AND en_vente = 1',
                    [$quantite, $productId, $quantite]
                )->rowCount() === 1;
                if (!$modifie) {
                    $stockCourant = $this->stockCourant($productId);
                    $nom = (string) $parId[$productId]['nom'];
                    if ($stockCourant === null) {
                        throw new DomainException('« ' . $nom . ' » n’est plus disponible à la vente.');
                    }
                    throw new DomainException(
                        'Stock insuffisant : il ne reste que ' . $stockCourant . ' « ' . $nom . ' ».'
                    );
                }
            }

            $this->db->runQuery(
                'INSERT INTO orders
                    (customer_id, saisie_par, statut, mode_reception, adresse_livraison,
                     frais_livraison, total, jeton_envoi)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$customerId, $saisiePar, 'en_attente', $modeReception, $adresse, $fraisLivraison, $total, $jetonEnvoi]
            );
            $orderId = (int) $this->db->lastInsertId();
            $numero = sprintf('CMD-%s-%06d', date('Y'), $orderId);
            $this->db->runQuery('UPDATE orders SET numero = ? WHERE id = ?', [$numero, $orderId]);

            foreach ($lignes as $productId => $quantite) {
                $produit = $parId[$productId];
                $prix = (int) $produit['prix'];
                $sousTotalLigne = $this->multiplierMontant($prix, $quantite);
                $this->db->runQuery(
                    'INSERT INTO order_lines (order_id, product_id, libelle, prix_unitaire, quantite, sous_total)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [$orderId, $productId, $produit['nom'], $prix, $quantite, $sousTotalLigne]
                );
            }
            $this->db->runQuery(
                'INSERT INTO order_status_history (order_id, ancien_statut, nouveau_statut, user_id)
                 VALUES (?, NULL, ?, ?)',
                [$orderId, 'en_attente', $saisiePar]
            );
            $commandeNotification = $this->commandePourChangement($orderId);
            if ($commandeNotification === null) {
                throw new RuntimeException('La commande créée ne peut pas être retrouvée pour sa notification.');
            }
            $this->notifierClient(
                $commandeNotification,
                'Votre commande ' . $numero . ' a bien été reçue et est en attente de confirmation.',
                $orderId
            );
            $this->db->commit();
            return $orderId;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($this->estDoublonJeton($e)) {
                $existante = $this->commandeExistante($customerId, $saisiePar, $jetonEnvoi);
                if ($existante !== null) {
                    return $existante;
                }
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Crée une commande pour une fiche client, sans personne connectée (API REST).
     * L'auteur est le compte du client s'il en a un, sinon le compte technique de l'API.
     * Le numéro anti-doublon est créé ici s'il n'est pas fourni.
     *
     * @param array<int|string, int|string> $lignes [product_id => quantite]
     */
    public function passerPourClient(
        int $customerId,
        array $lignes,
        string $modeReception,
        ?string $adresse,
        ?string $jetonEnvoi = null
    ): int {
        $client = $customerId > 0 ? (new CustomerModel($this->app))->trouver($customerId) : null;
        if ($client === null) {
            throw new InvalidArgumentException('Ce client est introuvable.');
        }
        $saisiePar = $client['user_id'] !== null ? (int) $client['user_id'] : $this->idCompteApi();

        return $this->passer(
            $customerId,
            $saisiePar,
            $lignes,
            $modeReception,
            $adresse,
            $jetonEnvoi ?? bin2hex(random_bytes(32))
        );
    }

    /**
     * Applique un nouveau statut en choisissant la bonne opération :
     * « annulee » passe par annuler() (le stock est remis), les autres par changerStatut().
     * Un statut identique à l'actuel ne change rien.
     */
    public function appliquerStatut(int $orderId, string $statut, int $parUserId): void
    {
        $actuel = (new OrderModel($this->app))->trouver($orderId)['statut'] ?? null;
        if ($actuel === $statut) {
            return;
        }
        if ($statut === 'annulee') {
            $this->annuler($orderId, $parUserId, null);
            return;
        }
        $this->changerStatut($orderId, $statut, $parUserId);
    }

    /** Compte technique de l'API ; erreur claire s'il manque dans la base. */
    public function idCompteApi(): int
    {
        $id = (new UserModel($this->app))->idCompteApi();
        if ($id === null) {
            throw new RuntimeException('Le compte technique de l’API est absent : relancez php DATA-BASE/init.php.');
        }
        return $id;
    }

    /** Annule une commande non livrée, remet le stock et inscrit historique, journal et notification. */
    public function annuler(int $orderId, int $parUserId, ?string $motif): void
    {
        if ($orderId < 1 || $parUserId < 1) {
            throw new InvalidArgumentException('La commande et l’auteur de l’annulation sont requis.');
        }
        $motif = $motif === null ? null : trim($motif);
        if ($motif !== null && mb_strlen($motif) > 500) {
            throw new InvalidArgumentException('Le motif ne peut pas dépasser 500 caractères.');
        }

        $this->db->beginTransaction();
        try {
            $commande = $this->commandePourChangement($orderId);
            if ($commande === null) {
                throw new DomainException('Cette commande est introuvable.');
            }
            $ancien = (string) $commande['statut'];
            if (!in_array('annulee', OrderModel::TRANSITIONS[$ancien] ?? [], true)) {
                throw new DomainException('Cette commande ne peut plus être annulée.');
            }

            $modifie = $this->db->runQuery(
                'UPDATE orders
                    SET statut = ?, updated_at = CURRENT_TIMESTAMP
                  WHERE id = ? AND statut = ? AND deleted_at IS NULL',
                ['annulee', $orderId, $ancien]
            )->rowCount() === 1;
            if (!$modifie) {
                throw new DomainException('Le statut de cette commande a changé. Rechargez la page.');
            }

            foreach ($this->db->fetchAll(
                'SELECT product_id, quantite FROM order_lines WHERE order_id = ?',
                [$orderId]
            ) as $ligne) {
                $ligne = is_array($ligne) ? $ligne : $ligne->getData();
                $this->db->runQuery(
                    'UPDATE products SET stock = stock + ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
                    [(int) $ligne['quantite'], (int) $ligne['product_id']]
                );
            }

            $this->db->runQuery(
                'INSERT INTO order_status_history (order_id, ancien_statut, nouveau_statut, user_id, commentaire)
                 VALUES (?, ?, ?, ?, ?)',
                [$orderId, $ancien, 'annulee', $parUserId, $motif]
            );
            (new AuditLogModel($this->app))->ajouter(
                $parUserId,
                AuditLogModel::ANNULATION,
                'orders',
                $orderId,
                'Commande ' . $commande['numero'] . ' annulée' . ($motif ? ' : ' . $motif : '.')
            );
            $this->notifierClient($commande, 'Votre commande ' . $commande['numero'] . ' a été annulée.', $orderId);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Applique uniquement la prochaine transition autorisée, avec contrôle de concurrence optimiste. */
    public function changerStatut(int $orderId, string $nouveau, int $parUserId): void
    {
        if ($orderId < 1 || $parUserId < 1) {
            throw new InvalidArgumentException('La commande et l’auteur du changement sont requis.');
        }
        if (!in_array($nouveau, OrderModel::STATUTS, true) || $nouveau === 'annulee') {
            throw new InvalidArgumentException('Choisissez un nouveau statut valide.');
        }

        $this->db->beginTransaction();
        try {
            $commande = $this->commandePourChangement($orderId);
            if ($commande === null) {
                throw new DomainException('Cette commande est introuvable.');
            }
            $ancien = (string) $commande['statut'];
            if (!in_array($nouveau, OrderModel::TRANSITIONS[$ancien] ?? [], true)) {
                throw new DomainException(
                    'Transition interdite : une commande « '
                    . (OrderModel::LIBELLES_STATUTS[$ancien] ?? $ancien)
                    . ' » ne peut pas devenir « '
                    . (OrderModel::LIBELLES_STATUTS[$nouveau] ?? $nouveau) . ' ».'
                );
            }

            $modifie = $this->db->runQuery(
                'UPDATE orders
                    SET statut = ?, updated_at = CURRENT_TIMESTAMP
                  WHERE id = ? AND statut = ? AND deleted_at IS NULL',
                [$nouveau, $orderId, $ancien]
            )->rowCount() === 1;
            if (!$modifie) {
                throw new DomainException('Le statut de cette commande a changé. Rechargez la page.');
            }
            $this->db->runQuery(
                'INSERT INTO order_status_history (order_id, ancien_statut, nouveau_statut, user_id)
                 VALUES (?, ?, ?, ?)',
                [$orderId, $ancien, $nouveau, $parUserId]
            );
            $libelle = OrderModel::LIBELLES_STATUTS[$nouveau];
            $this->notifierClient(
                $commande,
                'Le statut de votre commande ' . $commande['numero'] . ' est maintenant « ' . $libelle . ' ».',
                $orderId
            );
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** @param array<int|string, int|string> $lignes @return array<int, int> */
    private function normaliserLignes(array $lignes): array
    {
        $propres = [];
        foreach ($lignes as $id => $quantite) {
            if ((!is_int($id) && (!is_string($id) || preg_match('/^[1-9]\d{0,14}$/', $id) !== 1))
                || (!is_int($quantite) && !is_string($quantite))
                || preg_match('/^[1-9]\d{0,14}$/', (string) $quantite) !== 1) {
                throw new InvalidArgumentException('Le panier contient une quantité ou un produit invalide.');
            }
            $productId = filter_var((string) $id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $qte = filter_var((string) $quantite, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($productId === false || $qte === false || isset($propres[$productId])) {
                throw new InvalidArgumentException('Le panier contient une quantité ou un produit invalide.');
            }
            $propres[$productId] = $qte;
        }
        return $propres;
    }

    private function commandeExistante(int $customerId, int $saisiePar, string $jetonEnvoi): ?int
    {
        $id = $this->db->fetchField(
            'SELECT id FROM orders WHERE jeton_envoi = ? AND customer_id = ? AND saisie_par = ?',
            [$jetonEnvoi, $customerId, $saisiePar]
        );
        return $id === false ? null : (int) $id;
    }

    private function estDoublonJeton(PDOException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        return $sqlState === '23000'
            && str_contains($e->getMessage(), 'orders.jeton_envoi');
    }

    private function commandePourChangement(int $orderId): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT o.id, o.numero, o.customer_id, o.statut, c.user_id AS client_user_id
               FROM orders o
               JOIN customers c ON c.id = o.customer_id
              WHERE o.id = ? AND o.deleted_at IS NULL',
            [$orderId]
        );
        return count($ligne) > 0 ? $ligne->getData() : null;
    }

    private function notifierClient(array $commande, string $message, int $orderId): void
    {
        if ($commande['client_user_id'] !== null) {
            (new NotificationModel($this->app))->creer(
                (int) $commande['client_user_id'],
                $message,
                '/mes-commandes/' . $orderId
            );
        }
    }

    private function stockCourant(int $productId): ?int
    {
        $ligne = $this->db->fetchRow(
            'SELECT stock FROM products WHERE id = ? AND deleted_at IS NULL AND en_vente = 1',
            [$productId]
        );
        return count($ligne) === 0 ? null : (int) $ligne['stock'];
    }

    private function configurationEntiere(string $cle, bool $zeroAutorise = false): int
    {
        $config = $this->app->get('config');
        $valeur = is_array($config) ? ($config['app'][$cle] ?? null) : null;
        $minimum = $zeroAutorise ? 0 : 1;
        if (!is_int($valeur) || $valeur < $minimum) {
            throw new RuntimeException('Configuration invalide : ' . $cle);
        }
        return $valeur;
    }

    private function multiplierMontant(int $prix, int $quantite): int
    {
        if ($prix < 0 || $quantite < 0 || ($quantite > 0 && $prix > intdiv(PHP_INT_MAX, $quantite))) {
            throw new DomainException('Le total de la commande dépasse la limite autorisée.');
        }
        return $prix * $quantite;
    }

    private function additionnerMontant(int $a, int $b): int
    {
        if ($b < 0 || $a > PHP_INT_MAX - $b) {
            throw new DomainException('Le total de la commande dépasse la limite autorisée.');
        }
        return $a + $b;
    }
}
