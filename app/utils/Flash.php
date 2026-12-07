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
 * (Version écrite en avance par A pour la phase 7, action « Annuler » ajoutée en phase 15 : B la relit et peut la compléter.)
 */
final class Flash
{
    public const TYPES = ['succes', 'erreur', 'info', 'alerte'];
    private const CLE  = 'flash';

    /**
     * @param array{url: string, libelle: string}|null $action bouton facultatif affiché dans le message, envoyé en POST
     *        (avec le jeton CSRF), par ex. « Annuler » après une suppression :
     *        Flash::ajouter('succes', 'Fiche placée dans la corbeille.', ['url' => '/gestion/clients/5/restaurer', 'libelle' => 'Annuler']);
     */
    public static function ajouter(string $type, string $message, ?array $action = null): void
    {
        if (!in_array($type, self::TYPES, true)) {
            $type = 'info';
        }
        // Seul un chemin du site est accepté pour l'action (« /… », pas « //autre-site »).
        if ($action !== null && (!isset($action['url'], $action['libelle']) || preg_match('#^/(?![/\\\\])#', (string) $action['url']) !== 1)) {
            $action = null;
        }
        $_SESSION[self::CLE][] = ['type' => $type, 'message' => $message, 'action' => $action];
    }

    /**
     * Les messages en attente, PUIS on les efface (affichés une seule fois).
     *
     * @return list<array{type:string, message:string, action:?array}>
     */
    public static function recuperer(): array
    {
        $messages = $_SESSION[self::CLE] ?? [];
        unset($_SESSION[self::CLE]);
        return is_array($messages) ? array_values($messages) : [];
    }
}
