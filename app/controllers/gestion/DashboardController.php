<?php

declare(strict_types=1);

namespace app\controllers\gestion;

use app\controllers\BaseController;
use app\models\StatistiqueModel;
use app\utils\Auth;
use DateTimeImmutable;

/**
 * Tableau de bord /gestion — maquette design/Dashboard.dc.html.
 *
 * Phase 13.1 du TO-DO — responsable : A — ETU004169
 *
 * Période en GET (du, au), 30 derniers jours par défaut. Chaque chiffre dit sa période et sa source,
 * et mène à la liste filtrée correspondante. Le CA vient de OrderModel::total() (même calcul que la liste).
 */
class DashboardController extends BaseController
{
    /** Période par défaut : aujourd'hui et les 29 jours d'avant. */
    private const JOURS_PAR_DEFAUT = 30;

    /** Au-delà, le graphique serait illisible (une barre par jour). */
    private const JOURS_MAX = 366;

    /** GET /gestion */
    public function index(): void
    {
        [$du, $au, $erreur] = $this->periode();
        $periode = ['date_debut' => $du->format('Y-m-d'), 'date_fin' => $au->format('Y-m-d')];
        $stats   = new StatistiqueModel($this->app);

        // Une barre par jour, y compris les jours sans vente (0) : les jours viennent de PHP, les montants du SQL.
        $ventes = $stats->caParJour($periode);
        $jours  = [];
        for ($j = $du; $j <= $au; $j = $j->modify('+1 day')) {
            $jours[] = ['date' => $j, 'ca' => $ventes[$j->format('Y-m-d')] ?? 0];
        }

        $this->afficher('gestion/dashboard', [
            'prenom'      => Auth::utilisateur()['prenom'] ?? '',
            'du'          => $du,
            'au'          => $au,
            'periode'     => $periode,
            'erreur'      => $erreur,
            'parDefaut'   => $erreur === null && !isset($this->app->request()->query['du']),
            'ca'          => $stats->chiffreAffaires($periode),
            'jours'       => $jours,
            'top'         => $stats->topProduits($periode),
            'aTraiter'    => $stats->commandesATraiter(),
            'duJour'      => $stats->commandesDuJour(),
            'stock'       => $stats->compteursStock(),
            'ruptures'    => $stats->produitsAlerte('rupture'),
            'faibles'     => $stats->produitsAlerte('faible'),
            'maintenant'  => new DateTimeImmutable('now'),
        ], 'Tableau de bord');
    }

    /**
     * Période demandée (du, au) en dates locales ; valeurs par défaut et message si la saisie est invalide.
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable, 2: ?string}
     */
    private function periode(): array
    {
        $get        = $this->app->request()->query;
        $aujourdhui = new DateTimeImmutable('today');
        $defaut     = [$aujourdhui->modify('-' . (self::JOURS_PAR_DEFAUT - 1) . ' days'), $aujourdhui, null];

        $saisieDu = is_string($get['du'] ?? null) ? $get['du'] : '';
        $saisieAu = is_string($get['au'] ?? null) ? $get['au'] : '';
        if ($saisieDu === '' && $saisieAu === '') {
            return $defaut;
        }
        $du = $this->date($saisieDu);
        $au = $saisieAu === '' ? $aujourdhui : $this->date($saisieAu);
        if ($du === null || $au === null) {
            return [$defaut[0], $defaut[1], 'Date invalide : la période des 30 derniers jours est affichée.'];
        }
        if ($du > $au) {
            return [$defaut[0], $defaut[1], 'La date de début doit précéder la date de fin : la période des 30 derniers jours est affichée.'];
        }
        if ($du->diff($au)->days >= self::JOURS_MAX) {
            return [$au->modify('-' . (self::JOURS_MAX - 1) . ' days'), $au, 'Période limitée à un an : elle a été raccourcie.'];
        }
        return [$du, $au, null];
    }

    /** 'AAAA-MM-JJ' valide → date (minuit local), sinon null. */
    private function date(string $valeur): ?DateTimeImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur) !== 1) {
            return null;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        return $d !== false && $d->format('Y-m-d') === $valeur ? $d : null;
    }
}
