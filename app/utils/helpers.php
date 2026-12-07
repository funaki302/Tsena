<?php

declare(strict_types=1);

/**
 * Fonctions globales d'affichage, chargées par bootstrap.php (require).
 *
 * Phase 5.7 du TO-DO — responsable : B — ETU004250
 * (Écrites en avance par A : e() pour la phase 7 ; montant(), date_fr(), statut_commande() pour la phase 9.)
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

if (!function_exists('montant')) {
    /** 241600 → « 241 600 Ar » (espaces insécables : un montant ne se coupe jamais en fin de ligne). */
    function montant(int|string|null $ariary): string
    {
        return number_format((int) $ariary, 0, ',', "\u{202F}") . "\u{00A0}Ar";
    }
}

if (!function_exists('date_fr')) {
    /**
     * Date SQLite (UTC, « 2026-12-07 08:30:00 ») → heure de Madagascar : « 07/12/2026 » ou « 07/12/2026 à 11:30 ».
     * '' si la date est vide ou illisible.
     */
    function date_fr(?string $utc, bool $avecHeure = false): string
    {
        if ($utc === null || $utc === '') {
            return '';
        }
        try {
            $date = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
        } catch (Exception) {
            return '';
        }
        $date = $date->setTimezone(new DateTimeZone(date_default_timezone_get()));
        return $date->format($avecHeure ? 'd/m/Y \à H:i' : 'd/m/Y');
    }
}

if (!function_exists('statut_commande')) {
    /**
     * Libellé d'un statut de commande et classe CSS de son badge
     * (le libellé est toujours affiché : l'information ne passe jamais par la couleur seule).
     *
     * @return array{0: string, 1: string} [libellé, classe]
     */
    function statut_commande(string $statut): array
    {
        return [
            'en_attente'     => ['En attente', 'statut-attente'],
            'confirmee'      => ['Confirmée', 'statut-confirmee'],
            'en_preparation' => ['En préparation', 'statut-preparation'],
            'prete'          => ['Prête', 'statut-prete'],
            'livree'         => ['Livrée', 'statut-livree'],
            'annulee'        => ['Annulée', 'statut-annulee'],
        ][$statut] ?? [$statut, 'statut-annulee'];
    }
}

if (!function_exists('libelle_statut')) {
    /** Renvoie le libellé lisible d'un statut de commande. */
    function libelle_statut(string $statut): string
    {
        return statut_commande($statut)[0];
    }
}

if (!function_exists('initiales')) {
    /** « Hery Rakoto » → « HR » (pastilles des maquettes). */
    function initiales(string $prenom, string $nom): string
    {
        return mb_strtoupper(mb_substr(trim($prenom), 0, 1) . mb_substr(trim($nom), 0, 1));
    }
}

if (!function_exists('icone_message')) {
    /** Icône SVG d'un message (succes, erreur, alerte, info), décorative : le texte dit déjà tout. */
    function icone_message(string $type): string
    {
        $traits = [
            'succes' => '<circle cx="12" cy="12" r="9"></circle><path d="M8 12l3 3 5-6"></path>',
            'erreur' => '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v6M12 16.5h.01"></path>',
            'alerte' => '<path d="M12 3l10 18H2z"></path><path d="M12 10v5M12 18h.01"></path>',
            'info'   => '<circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 7.5h.01"></path>',
        ][$type] ?? '<circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 7.5h.01"></path>';
        return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
            . $traits . '</svg>';
    }
}
