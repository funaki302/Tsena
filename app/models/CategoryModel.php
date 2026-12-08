<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Table categories.
 *
 * Phase 10.1 du TO-DO — responsable : B — ETU004250
 */
class CategoryModel implements Corbeillable
{
    private const SQL_SUPPRIMES = "SELECT c.id, c.nom AS libelle, c.description AS detail, c.deleted_at,
                   (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS nb
              FROM categories c
             WHERE c.deleted_at IS NOT NULL";

    protected PdoWrapper $db;

    public function __construct(Engine $app)
    {
        $this->db = $app->db();
    }

    /** @return list<array<string, mixed>> */
    public function lister(): array
    {
        $lignes = $this->db->fetchAll(
            'SELECT c.id, c.nom, c.description, c.ordre, c.created_at, c.updated_at,
                    COUNT(p.id) AS nb_produits
               FROM categories c
               LEFT JOIN products p ON p.category_id = c.id AND p.deleted_at IS NULL
              WHERE c.deleted_at IS NULL
              GROUP BY c.id
              ORDER BY c.ordre, c.nom COLLATE NOCASE, c.id'
        );
        return array_map(static fn ($ligne) => is_array($ligne) ? $ligne : $ligne->getData(), $lignes);
    }

    /** @return list<array<string, mixed>> */
    public function listerBoutique(): array
    {
        $lignes = $this->db->fetchAll(
            'SELECT c.id, c.nom, c.description, COUNT(p.id) AS nb_produits
               FROM categories c
               LEFT JOIN products p
                 ON p.category_id = c.id AND p.deleted_at IS NULL AND p.en_vente = 1
              WHERE c.deleted_at IS NULL
              GROUP BY c.id
              ORDER BY c.ordre, c.nom COLLATE NOCASE, c.id'
        );
        return array_map(static fn ($ligne) => is_array($ligne) ? $ligne : $ligne->getData(), $lignes);
    }

    public function trouver(int $id): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT id, nom, description, ordre, created_at, updated_at
               FROM categories
              WHERE id = ? AND deleted_at IS NULL',
            [$id]
        );
        return $ligne !== null && count($ligne) > 0 ? $ligne->getData() : null;
    }

    public function creer(array $donnees): int
    {
        $v = $this->garder($donnees);
        $this->db->runQuery(
            'INSERT INTO categories (nom, description, ordre) VALUES (?, ?, ?)',
            [$v['nom'], $v['description'], $v['ordre']]
        );
        return (int) $this->db->lastInsertId();
    }

    public function modifier(int $id, array $donnees): bool
    {
        $v = $this->garder($donnees);
        return $this->db->runQuery(
            'UPDATE categories
                SET nom = ?, description = ?, ordre = ?, updated_at = CURRENT_TIMESTAMP
              WHERE id = ? AND deleted_at IS NULL',
            [$v['nom'], $v['description'], $v['ordre'], $id]
        )->rowCount() === 1;
    }

    public function nomExiste(string $nom, ?int $saufId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM categories WHERE nom = ? COLLATE NOCASE';
        $params = [trim($nom)];
        if ($saufId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $saufId;
        }
        return (int) $this->db->fetchField($sql, $params) > 0;
    }

    /** Une catégorie ne peut être placée dans la corbeille que si aucun produit actif ne lui est rattaché. */
    public function raisonRefusSuppression(int $id): ?string
    {
        $nombre = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM products WHERE category_id = ? AND deleted_at IS NULL',
            [$id]
        );
        return $nombre > 0
            ? 'Cette catégorie contient ' . $nombre . ' produit' . ($nombre > 1 ? 's' : '')
                . ' actif' . ($nombre > 1 ? 's' : '') . ' : déplacez-les ou supprimez-les avant de la mettre dans la corbeille.'
            : null;
    }

    public function supprimer(int $id): bool
    {
        return $this->db->runQuery(
            'UPDATE categories
                SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
              WHERE id = ? AND deleted_at IS NULL
                AND NOT EXISTS (
                    SELECT 1 FROM products p
                     WHERE p.category_id = categories.id AND p.deleted_at IS NULL
                )',
            [$id]
        )->rowCount() === 1;
    }

    public function restaurer(int $id): bool
    {
        return $this->db->runQuery(
            'UPDATE categories SET deleted_at = NULL, updated_at = CURRENT_TIMESTAMP
              WHERE id = ? AND deleted_at IS NOT NULL',
            [$id]
        )->rowCount() === 1;
    }

    /** Une catégorie ne peut être supprimée définitivement tant qu'un produit, même supprimé, la référence. */
    public function raisonRefusDefinitif(int $id): ?string
    {
        $nombre = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM products WHERE category_id = ?',
            [$id]
        );
        return $nombre > 0
            ? 'Suppression définitive impossible : cette catégorie est encore liée à '
                . $nombre . ' produit' . ($nombre > 1 ? 's' : '') . ', y compris dans la corbeille.'
            : null;
    }

    public function supprimerDefinitivement(int $id): bool
    {
        return $this->db->runQuery(
            'DELETE FROM categories
              WHERE id = ? AND deleted_at IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM products p WHERE p.category_id = categories.id)',
            [$id]
        )->rowCount() === 1;
    }

    public function listerSupprimes(): array
    {
        $lignes = $this->db->fetchAll(self::SQL_SUPPRIMES . ' ORDER BY c.deleted_at DESC, c.id DESC');
        return array_map([$this, 'ligneCorbeille'], array_map(
            static fn ($ligne) => is_array($ligne) ? $ligne : $ligne->getData(),
            $lignes
        ));
    }

    public function compterSupprimes(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM categories WHERE deleted_at IS NOT NULL');
    }

    public function trouverSupprime(int $id): ?array
    {
        $ligne = $this->db->fetchRow(self::SQL_SUPPRIMES . ' AND c.id = ?', [$id]);
        return count($ligne) > 0 ? $this->ligneCorbeille($ligne->getData()) : null;
    }

    private function ligneCorbeille(array $ligne): array
    {
        $nombre = (int) $ligne['nb'];
        $ligne['info'] = $nombre === 0
            ? 'Aucun produit'
            : $nombre . ' produit' . ($nombre > 1 ? 's' : '');
        unset($ligne['nb']);
        return $ligne;
    }

    private function garder(array $donnees): array
    {
        $description = trim((string) ($donnees['description'] ?? ''));
        return [
            'nom'         => trim((string) ($donnees['nom'] ?? '')),
            'description' => $description === '' ? null : $description,
            'ordre'       => (int) ($donnees['ordre'] ?? 0),
        ];
    }
}
