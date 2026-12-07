<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\NotificationModel;
use app\utils\{Auth, Flash, Pagination};

/**
 * Notifications de l'utilisateur connecté (tous les rôles) [Besoin 10].
 *
 * Phase 17.1 du TO-DO — responsable : A — ETU004169
 * L'utilisateur est toujours Auth::id() ; une notification d'un autre compte répond 404.
 */
class NotificationController extends BaseController
{
    /** GET /notifications(?filtre=non-lues) */
    public function index(): void
    {
        $userId   = (int) Auth::id();
        $modele   = new NotificationModel($this->app);
        $nonLues  = ($this->app->request()->query['filtre'] ?? '') === 'non-lues';
        $page     = filter_var($this->app->request()->query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

        $pagination = new Pagination($modele->compter($userId, $nonLues), $page, 20);
        $espace     = Auth::estGestionnaire() ? ['Gestion', '/gestion'] : ['Accueil', '/'];

        $this->afficher('notifications/index', [
            'notifications' => $modele->lister($userId, $nonLues, $pagination->parPage(), $pagination->offset()),
            'nbNonLues'     => $modele->nonLues($userId),
            'filtreNonLues' => $nonLues,
            'pagination'    => $pagination,
        ], 'Notifications', [$espace, ['Notifications', null]]);
    }

    /**
     * POST /notifications/@id/lue — marque comme lue ; avec « ouvrir=1 », va ensuite à la page concernée.
     */
    public function marquerLue(string $id): void
    {
        $modele = new NotificationModel($this->app);
        $notif  = $modele->trouver((int) $id, (int) Auth::id());
        if ($notif === null) {
            $this->app->notFound();
            return;
        }
        $modele->marquerLue((int) $notif['id'], (int) Auth::id());

        $ouvrir = ($this->app->request()->data['ouvrir'] ?? '') === '1';
        // Le lien a été filtré à la création (chemin du site seulement) : pas de redirection vers un autre site.
        $this->app->redirect($ouvrir && $notif['lien'] !== null ? $notif['lien'] : '/notifications');
    }

    /** POST /notifications/tout-lire */
    public function toutLire(): void
    {
        $n = (new NotificationModel($this->app))->toutMarquerLues((int) Auth::id());
        Flash::ajouter($n > 0 ? 'succes' : 'info', $n > 0
            ? ($n > 1 ? "$n notifications marquées comme lues." : '1 notification marquée comme lue.')
            : 'Toutes vos notifications étaient déjà lues.');
        $this->app->redirect('/notifications');
    }
}
