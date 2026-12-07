<?php

declare(strict_types=1);

/**
 * Fonctions globales d'affichage, chargées par bootstrap.php (require).
 *
 * Phase 5.7 du TO-DO — responsable : B — ETU004250
 * (e() écrite en avance par A pour les vues de la phase 7.)
 *
 * TODO (B) : montant(int $ar), date_fr(?string $utc), libelle_statut(string $statut)
 */

if (!function_exists('e')) {
    /**
     * Échappe une valeur pour l'afficher dans du HTML (anti-XSS) : TOUTE donnée affichée passe par e().
     *     <p><?= e($produit['nom']) ?></p>      <input value="<?= e($valeurs['email'] ?? '') ?>">
     */
    function e(mixed $valeur): string
    {
        return htmlspecialchars((string) ($valeur ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
