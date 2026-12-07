<?php

declare(strict_types=1);

namespace app\utils;

/**
 * Messages à afficher sur la PAGE SUIVANTE, après une redirection (pattern PRG : POST → Redirect → GET) [Besoin 10].
 * Ils sont gardés en session, affichés une fois, puis effacés.
 *
 *     Flash::ajouter('succes', 'Commande enregistrée.');   // types : succes, erreur, info, alerte
 *     $this->app->redirect('/mes-commandes/42');
 *
 * Phase 5.1 du TO-DO — responsable : B — ETU004250
 * (Version écrite en avance par A pour la phase 7 : B la relit et peut la compléter.)
 */
final class Flash
{
    public const TYPES = ['succes', 'erreur', 'info', 'alerte'];
    private const CLE  = 'flash';

    public static function ajouter(string $type, string $message): void
    {
        if (!in_array($type, self::TYPES, true)) {
            $type = 'info';
        }
        $_SESSION[self::CLE][] = ['type' => $type, 'message' => $message];
    }

    /**
     * Les messages en attente, PUIS on les efface (affichés une seule fois).
     *
     * @return list<array{type:string, message:string}>
     */
    public static function recuperer(): array
    {
        $messages = $_SESSION[self::CLE] ?? [];
        unset($_SESSION[self::CLE]);
        return is_array($messages) ? array_values($messages) : [];
    }
}
