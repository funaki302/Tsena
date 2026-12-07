<?php

declare(strict_types=1);

namespace app\models;

use app\utils\Auth;
use flight\database\PdoWrapper;
use flight\Engine;
use InvalidArgumentException;
use LogicException;
use Throwable;

/**
 * Table products.
 *
 * Phase 10.2 du TO-DO — responsable : B — ETU004250
 */
class ProductModel
{
    public const TRIS = [
        'reference' => 'p.reference COLLATE NOCASE {sens}',
        'nom'       => 'p.nom COLLATE NOCASE {sens}',
        'categorie' => 'c.nom COLLATE NOCASE {sens}',
        'prix'      => 'p.prix {sens}',
        'stock'     => 'p.stock {sens}',
        'en_vente'  => 'p.en_vente {sens}',
    ];
    public const TRI_DEFAUT = 'nom';
    public const UNITES = [
        'piece'  => 'Pièce',
        'kg'     => 'Kilogramme',
        'litre'  => 'Litre',
        'paquet' => 'Paquet',
        'sachet' => 'Sachet',
    ];

    private const CHAMPS = [
        'category_id', 'reference', 'nom', 'description', 'prix',
        'unite', 'stock', 'seuil_alerte', 'image', 'en_vente',
    ];

    protected PdoWrapper $db;
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->db = $app->db();
    }

    /**
     * WHERE partagé par lister() et compter().
     *
     * @param array{q?: string, categorie?: string|int, prix_min?: string|int, prix_max?: string|int, stock?: string, en_vente?: string|int} $filtres
     * @return array{0: string, 1: list<mixed>}
     */
    public function construireWhere(array $filtres): array
    {
        $conditions = ['p.deleted_at IS NULL'];
        $params = [];

        $q = trim(is_scalar($filtres['q'] ?? null) ? (string) $filtres['q'] : '');
        if ($q !== '') {
            $motif = '%' . addcslashes($q, '%_\\') . '%';
            $conditions[] = "(p.nom LIKE ? ESCAPE '\\' OR p.reference LIKE ? ESCAPE '\\')";
            array_push($params, $motif, $motif);
        }

        $categorie = $this->entierFiltre($filtres['categorie'] ?? null);
        if ($categorie !== null && $categorie > 0) {
            $conditions[] = 'p.category_id = ?';
            $params[] = $categorie;
        }

        foreach (['prix_min' => '>=', 'prix_max' => '<='] as $champ => $operateur) {
            $prix = $this->entierFiltre($filtres[$champ] ?? null);
            if ($prix !== null && $prix >= 0) {
                $conditions[] = 'p.prix ' . $operateur . ' ?';
                $params[] = $prix;
            }
        }

        $stock = $filtres['stock'] ?? '';
        if ($stock === 'rupture') {
            $conditions[] = 'p.stock = 0';
        } elseif ($stock === 'faible') {
            $conditions[] = 'p.stock <= p.seuil_alerte';
        } elseif ($stock === 'disponible') {
            $conditions[] = 'p.stock > p.seuil_alerte';
        }

        $enVente = $filtres['en_vente'] ?? '';
        if ($enVente === '0' || $enVente === '1' || $enVente === 0 || $enVente === 1) {
            $conditions[] = 'p.en_vente = ?';
            $params[] = (int) $enVente;
        }

        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }

    /** @return list<array<string, mixed>> */
    public function lister(array $filtres, string $tri, string $sens, int $limite, int $offset): array
    {
        [$where, $params] = $this->construireWhere($filtres);
        if (!array_key_exists($tri, self::TRIS)) {
            $tri = self::TRI_DEFAUT;
        }
        $sens = strtoupper($sens) === 'DESC' ? 'DESC' : 'ASC';
        $orderBy = str_replace('{sens}', $sens, self::TRIS[$tri]);

        $lignes = $this->db->fetchAll(
            "SELECT p.id, p.category_id, p.reference, p.nom, p.description, p.prix, p.unite,
                    p.stock, p.seuil_alerte, p.image, p.en_vente, p.created_at,
                    c.nom AS categorie_nom
               FROM products p
               JOIN categories c ON c.id = p.category_id
              $where
              ORDER BY $orderBy, p.id
              LIMIT " . max(1, $limite) . ' OFFSET ' . max(0, $offset),
            $params
        );
        return $this->enTableaux($lignes);
    }

    public function compter(array $filtres): int
    {
        [$where, $params] = $this->construireWhere($filtres);
        return (int) $this->db->fetchField("SELECT COUNT(*) FROM products p $where", $params);
    }

    /** Produit et catégorie, avec le nombre de commandes, en une requête. */
    public function trouver(int $id): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT p.*, c.nom AS categorie_nom,
                    (SELECT COUNT(DISTINCT ol.order_id)
                       FROM order_lines ol
                       JOIN orders o ON o.id = ol.order_id
                      WHERE ol.product_id = p.id AND o.deleted_at IS NULL) AS nb_commandes
               FROM products p
               JOIN categories c ON c.id = p.category_id
              WHERE p.id = ? AND p.deleted_at IS NULL',
            [$id]
        );
        return count($ligne) > 0 ? $ligne->getData() : null;
    }

    /** Les cinq dernières commandes non annulées contenant ce produit. @return list<array<string, mixed>> */
    public function ventesRecentes(int $id): array
    {
        $lignes = $this->db->fetchAll(
            "SELECT o.id AS commande_id, o.numero, o.statut, o.created_at,
                    c.prenom || ' ' || c.nom AS client,
                    ol.quantite, ol.prix_unitaire, ol.sous_total
               FROM order_lines ol
               JOIN orders o ON o.id = ol.order_id
               JOIN customers c ON c.id = o.customer_id
              WHERE ol.product_id = ? AND o.deleted_at IS NULL AND o.statut <> 'annulee'
              ORDER BY o.created_at DESC, o.id DESC
              LIMIT 5",
            [$id]
        );
        return $this->enTableaux($lignes);
    }

    public function creer(array $donnees): int
    {
        $v = $this->garder($donnees);
        $this->db->runQuery(
            'INSERT INTO products
                (category_id, reference, nom, description, prix, unite, stock, seuil_alerte, image, en_vente)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $v['category_id'], $v['reference'], $v['nom'], $v['description'],
                $v['prix'], $v['unite'], $v['stock'], $v['seuil_alerte'], $v['image'], $v['en_vente'],
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    public function modifier(int $id, array $donnees): bool
    {
        $v = $this->garder($donnees);
        return $this->db->runQuery(
            'UPDATE products
                SET category_id = ?, reference = ?, nom = ?, description = ?, prix = ?, unite = ?,
                    stock = ?, seuil_alerte = ?, image = ?, en_vente = ?, updated_at = CURRENT_TIMESTAMP
              WHERE id = ? AND deleted_at IS NULL',
            [
                $v['category_id'], $v['reference'], $v['nom'], $v['description'],
                $v['prix'], $v['unite'], $v['stock'], $v['seuil_alerte'], $v['image'], $v['en_vente'], $id,
            ]
        )->rowCount() === 1;
    }

    public function referenceExiste(string $reference, ?int $saufId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM products WHERE reference = ? COLLATE NOCASE';
        $params = [trim($reference)];
        if ($saufId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $saufId;
        }
        return (int) $this->db->fetchField($sql, $params) > 0;
    }

    /** Ajustement atomique du stock et journalisation de son motif. */
    public function ajusterStock(int $id, int $delta, string $motif): bool
    {
        $motif = trim($motif);
        if ($delta === 0) {
            throw new InvalidArgumentException('La variation de stock doit être différente de zéro.');
        }
        if ($motif === '') {
            throw new InvalidArgumentException('Le motif de l’ajustement est obligatoire.');
        }
        $userId = Auth::id();
        if ($userId === null) {
            throw new LogicException('Un utilisateur connecté est requis pour ajuster le stock.');
        }

        $this->db->beginTransaction();
        try {
            $modifie = $this->db->runQuery(
                'UPDATE products
                    SET stock = stock + ?, updated_at = CURRENT_TIMESTAMP
                  WHERE id = ? AND deleted_at IS NULL AND stock + ? >= 0',
                [$delta, $id, $delta]
            )->rowCount() === 1;
            if (!$modifie) {
                $this->db->rollBack();
                return false;
            }

            $stock = (int) $this->db->fetchField('SELECT stock FROM products WHERE id = ?', [$id]);
            (new AuditLogModel($this->app))->ajouter(
                $userId,
                AuditLogModel::AJUSTEMENT_STOCK,
                'products',
                $id,
                sprintf('Stock modifié de %+d à %d. Motif : %s', $delta, $stock, $motif)
            );
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function garder(array $donnees): array
    {
        $description = trim((string) ($donnees['description'] ?? ''));
        $image = trim((string) ($donnees['image'] ?? ''));
        return [
            'category_id'  => (int) ($donnees['category_id'] ?? 0),
            'reference'    => trim((string) ($donnees['reference'] ?? '')),
            'nom'          => trim((string) ($donnees['nom'] ?? '')),
            'description'  => $description === '' ? null : $description,
            'prix'         => (int) ($donnees['prix'] ?? 0),
            'unite'        => trim((string) ($donnees['unite'] ?? '')),
            'stock'        => (int) ($donnees['stock'] ?? 0),
            'seuil_alerte' => (int) ($donnees['seuil_alerte'] ?? 0),
            'image'        => $image === '' ? null : $image,
            'en_vente'     => (int) ($donnees['en_vente'] ?? 0),
        ];
    }

    private function entierFiltre(mixed $valeur): ?int
    {
        if (!is_scalar($valeur) || preg_match('/^\d{1,15}$/', trim((string) $valeur)) !== 1) {
            return null;
        }
        return (int) $valeur;
    }

    /** @param list<mixed> $lignes @return list<array<string, mixed>> */
    private function enTableaux(array $lignes): array
    {
        return array_map(static fn ($ligne) => is_array($ligne) ? $ligne : $ligne->getData(), $lignes);
    }
}
