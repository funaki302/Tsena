<?php

declare(strict_types=1);

namespace app\utils;

/**
 * Panier en session : [product_id => quantite], JAMAIS de prix.
 *
 * Phase 5.6 du TO-DO — responsable : B — ETU004250
 */
final class Panier
{
    private const CLE = 'panier';

    public static function ajouter(int $id, int $qte): void
    {
        self::validerId($id);
        if ($qte <= 0) {
            throw new \InvalidArgumentException('La quantité à ajouter doit être un entier positif.');
        }

        $contenu = self::contenu();
        $actuelle = $contenu[$id] ?? 0;
        if ($qte > PHP_INT_MAX - $actuelle) {
            throw new \OverflowException('La quantité totale du produit dépasse la limite autorisée.');
        }

        $contenu[$id] = $actuelle + $qte;
        $_SESSION[self::CLE] = $contenu;
    }

    public static function modifier(int $id, int $qte): void
    {
        self::validerId($id);
        if ($qte < 0) {
            throw new \InvalidArgumentException('La quantité ne peut pas être négative.');
        }

        $contenu = self::contenu();
        if (!array_key_exists($id, $contenu)) {
            throw new \InvalidArgumentException('Ce produit ne se trouve pas dans le panier.');
        }

        if ($qte === 0) {
            unset($contenu[$id]);
        } else {
            $contenu[$id] = $qte;
        }

        $_SESSION[self::CLE] = $contenu;
    }

    public static function retirer(int $id): void
    {
        self::validerId($id);
        $contenu = self::contenu();
        unset($contenu[$id]);
        $_SESSION[self::CLE] = $contenu;
    }

    public static function vider(): void
    {
        unset($_SESSION[self::CLE]);
    }

    /**
     * @return array<int, int> Identifiants de produits associés à leurs quantités.
     */
    public static function contenu(): array
    {
        $contenu = $_SESSION[self::CLE] ?? [];
        if (!is_array($contenu)) {
            throw new \UnexpectedValueException('Le contenu de la session du panier est invalide.');
        }

        foreach ($contenu as $id => $qte) {
            if (!is_int($id) || $id <= 0 || !is_int($qte) || $qte <= 0) {
                throw new \UnexpectedValueException('Une ligne du panier contient des données invalides.');
            }
        }

        return $contenu;
    }

    public static function nbArticles(): int
    {
        $total = 0;
        foreach (self::contenu() as $qte) {
            if ($qte > PHP_INT_MAX - $total) {
                throw new \OverflowException('Le nombre total d’articles dépasse la limite autorisée.');
            }
            $total += $qte;
        }
        return $total;
    }

    private static function validerId(int $id): void
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException('L’identifiant du produit doit être un entier positif.');
        }
    }
}
