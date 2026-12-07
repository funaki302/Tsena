<?php

declare(strict_types=1);

namespace app\models;

/**
 * Ce qu'un modèle doit savoir faire pour apparaître dans la corbeille (admin/CorbeilleController) [Besoin 7].
 *
 * Écrit par A — ETU004169 (phase 15). Implémenté par CustomerModel et UserModel (A),
 * à implémenter par ProductModel et CategoryModel (B) : l'onglet correspondant s'active tout seul.
 *
 * Suppression LOGIQUE : deleted_at = CURRENT_TIMESTAMP (la ligne reste, elle est seulement cachée partout).
 * Suppression DÉFINITIVE : DELETE, seulement si rien ne la référence (sinon raisonRefusDefinitif() le dit).
 */
interface Corbeillable
{
    /**
     * Éléments supprimés, les plus récents d'abord.
     * Chaque ligne : id, libelle (« Riz blanc 1 kg »), detail (référence, e-mail…), deleted_at,
     * info (texte de la colonne « Utilisation », ex. « 3 commandes » ou « Jamais commandé »).
     *
     * @return list<array{id:int, libelle:string, detail:?string, deleted_at:string, info:string}>
     */
    public function listerSupprimes(): array;

    public function compterSupprimes(): int;

    /** Un élément SUPPRIMÉ (pour la page de confirmation), ou null. Mêmes clés que listerSupprimes(). */
    public function trouverSupprime(int $id): ?array;

    /** @return bool false si l'élément n'était pas dans la corbeille */
    public function restaurer(int $id): bool;

    /** null = suppression définitive autorisée ; sinon la raison, en français, à afficher. */
    public function raisonRefusDefinitif(int $id): ?string;

    /** DELETE réel. Peut lever une PDOException 23000 (clé étrangère) : le contrôleur la transforme en message. */
    public function supprimerDefinitivement(int $id): bool;
}
