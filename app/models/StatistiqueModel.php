<?php

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use flight\database\PdoWrapper;
use flight\Engine;

/**
 * Chiffres du tableau de bord (design/Dashboard.dc.html). Tout est calculé EN SQL (SUM, COUNT, GROUP BY).
 *
 * Phase 13 du TO-DO — responsable : A — ETU004169
 *
 * Les filtres de période sont ceux de la liste des commandes (date_debut, date_fin, AAAA-MM-JJ, dates locales) :
 * le WHERE vient de OrderModel::construireWhere(), donc le chiffre d'affaires du tableau de bord est
 * TOUJOURS égal au total en bas de /gestion/commandes pour les mêmes dates.
 */
class StatistiqueModel
{
    protected PdoWrapper $db;
    private OrderModel $commandes;

    public function __construct(Engine $app)
    {
        $this->db        = $app->db();
        $this->commandes = new OrderModel($app);
    }

    /** Chiffre d'affaires de la période, hors annulées : la méthode de la liste des commandes. */
    public function chiffreAffaires(array $periode): int
    {
        return $this->commandes->total($periode);
    }

    /** Commandes reçues aujourd'hui (date locale, tous statuts) : le comptage de la liste des commandes. */
    public function commandesDuJour(): int
    {
        $aujourdhui = (new DateTimeImmutable('today'))->format('Y-m-d');
        return $this->commandes->compter(['date_debut' => $aujourdhui, 'date_fin' => $aujourdhui]);
    }

    /**
     * Chiffre d'affaires par jour LOCAL (les dates sont stockées en UTC), hors annulées.
     * @return array<string, int> 'AAAA-MM-JJ' => total ; seuls les jours avec des ventes sont présents
     */
    public function caParJour(array $periode): array
    {
        [$where, $params] = $this->commandes->construireWhere($periode);
        $decalage = $this->decalageLocal();
        $jours = [];
        foreach ($this->db->fetchAll(
            "SELECT date(o.created_at, ?) AS jour, SUM(o.total) AS ca
               FROM orders o JOIN customers c ON c.id = o.customer_id
              $where AND o.statut <> 'annulee'
              GROUP BY jour",
            array_merge([$decalage], $params)
        ) as $l) {
            $jours[(string) $l['jour']] = (int) $l['ca'];
        }
        return $jours;
    }

    /**
     * Les 5 produits les plus vendus (quantités) sur la période, hors commandes annulées.
     * @return list<array{product_id:int, nom:string, quantite:int}>
     */
    public function topProduits(array $periode, int $nombre = 5): array
    {
        [$where, $params] = $this->commandes->construireWhere($periode);
        $lignes = $this->db->fetchAll(
            "SELECT ol.product_id, COALESCE(p.nom, ol.libelle) AS nom, SUM(ol.quantite) AS quantite
               FROM order_lines ol
               JOIN orders o ON o.id = ol.order_id
               JOIN customers c ON c.id = o.customer_id
               LEFT JOIN products p ON p.id = ol.product_id
              $where AND o.statut <> 'annulee'
              GROUP BY ol.product_id
              ORDER BY quantite DESC, nom COLLATE NOCASE
              LIMIT " . max(1, $nombre),
            $params
        );
        return array_map(static fn ($l) => [
            'product_id' => (int) $l['product_id'],
            'nom'        => (string) $l['nom'],
            'quantite'   => (int) $l['quantite'],
        ], $lignes);
    }

    /**
     * Commandes à traiter MAINTENANT (pas de période) : en attente ou confirmées.
     * @return array{total:int, en_attente:int, confirmee:int, attente_24h:int}
     */
    public function commandesATraiter(): array
    {
        $l = $this->db->fetchRow(
            "SELECT COALESCE(SUM(statut = 'en_attente'), 0) AS en_attente,
                    COALESCE(SUM(statut = 'confirmee'), 0) AS confirmee,
                    COALESCE(SUM(statut = 'en_attente' AND created_at < datetime('now', '-1 day')), 0) AS attente_24h
               FROM orders
              WHERE deleted_at IS NULL AND statut IN ('en_attente', 'confirmee')"
        );
        $enAttente = (int) ($l['en_attente'] ?? 0);
        $confirmee = (int) ($l['confirmee'] ?? 0);
        return [
            'total'       => $enAttente + $confirmee,
            'en_attente'  => $enAttente,
            'confirmee'   => $confirmee,
            'attente_24h' => (int) ($l['attente_24h'] ?? 0),
        ];
    }

    /**
     * Produits en rupture (stock 0) et sous le seuil d'alerte (0 < stock <= seuil), produits non supprimés.
     * @return array{rupture:int, faible:int}
     */
    public function compteursStock(): array
    {
        $l = $this->db->fetchRow(
            'SELECT COALESCE(SUM(stock = 0), 0) AS rupture,
                    COALESCE(SUM(stock > 0 AND stock <= seuil_alerte), 0) AS faible
               FROM products WHERE deleted_at IS NULL'
        );
        return ['rupture' => (int) ($l['rupture'] ?? 0), 'faible' => (int) ($l['faible'] ?? 0)];
    }

    /**
     * Produits à surveiller pour les alertes : $type = 'rupture' ou 'faible'.
     * @return list<array{id:int, nom:string, reference:string, stock:int}>
     */
    public function produitsAlerte(string $type, int $nombre = 5): array
    {
        $condition = $type === 'rupture' ? 'stock = 0' : 'stock > 0 AND stock <= seuil_alerte';
        $lignes = $this->db->fetchAll(
            "SELECT id, nom, reference, stock FROM products
              WHERE deleted_at IS NULL AND $condition
              ORDER BY stock, nom COLLATE NOCASE
              LIMIT " . max(1, $nombre)
        );
        return array_map(static fn ($l) => [
            'id' => (int) $l['id'], 'nom' => (string) $l['nom'], 'reference' => (string) $l['reference'], 'stock' => (int) $l['stock'],
        ], $lignes);
    }

    /** Décalage du fuseau du site pour SQLite, ex. '+10800 seconds' (Antananarivo, UTC+3, sans heure d'été). */
    private function decalageLocal(): string
    {
        $secondes = (new DateTimeImmutable('now'))->getOffset();
        return sprintf('%+d seconds', $secondes);
    }
}
