<?php

declare(strict_types=1);

namespace app\controllers\admin;

use app\controllers\BaseController;
use app\models\AuditLogModel;
use app\utils\Pagination;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Journal des actions (admin seul, lecture seule) — maquette design/Journal.dc.html.
 *
 * Phase 15.3 du TO-DO — responsable : A — ETU004169
 */
class JournalController extends BaseController
{
    /** GET /admin/journal?user=&action=&du=&au=&page= */
    public function index(): void
    {
        $get     = $this->app->request()->query;
        $journal = new AuditLogModel($this->app);
        $auteurs = $journal->auteurs();

        // Chaque filtre est ramené à une valeur permise (liste blanche ou date valide).
        $user   = filter_var($get['user'] ?? null, FILTER_VALIDATE_INT);
        $user   = $user !== false && isset($auteurs[$user]) ? $user : null;
        $action = is_string($get['action'] ?? null) && isset(AuditLogModel::ACTIONS[$get['action']]) ? $get['action'] : '';
        $du     = $this->date($get['du'] ?? null);
        $au     = $this->date($get['au'] ?? null);

        $filtres = [
            'user'   => $user,
            'action' => $action,
            // Dates choisies en heure de Madagascar ; created_at est en UTC.
            'du'     => $du?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'au'     => $au?->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'), // « au » inclus
        ];
        $page       = filter_var($get['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $pagination = new Pagination($journal->compter($filtres), $page, 20);

        $query = array_filter([
            'user'   => $user,
            'action' => $action,
            'du'     => $du?->format('Y-m-d'),
            'au'     => $au?->format('Y-m-d'),
        ], static fn ($v) => $v !== null && $v !== '');

        $this->afficher('admin/journal/index', [
            'lignes'     => $journal->lister($filtres, $pagination->parPage(), $pagination->offset()),
            'auteurs'    => $auteurs,
            'query'      => $query,
            'pagination' => $pagination,
        ], 'Journal des actions', [['Administration', '/admin/corbeille'], ['Journal des actions', null]]);
    }

    /** « 2026-12-07 » (minuit, heure locale) ou null si absent ou invalide. */
    private function date(mixed $valeur): ?DateTimeImmutable
    {
        if (!is_string($valeur) || $valeur === '') {
            return null;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur, new DateTimeZone(date_default_timezone_get()));
        return $d !== false && $d->format('Y-m-d') === $valeur ? $d : null;
    }
}
