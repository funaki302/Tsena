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
class CategoryModel
{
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
