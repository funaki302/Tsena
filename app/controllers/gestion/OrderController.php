<?php

declare(strict_types=1);

namespace app\controllers\gestion;

use app\controllers\BaseController;
use app\models\OrderModel;
use app\services\CommandeService;
use app\utils\Auth;
use app\utils\Flash;
use app\utils\Pagination;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;
use flight\Engine;

/**
 * Commandes (back-office).
 *
 * Phase 12.3 du TO-DO — responsable : B — ETU004250
 */
class OrderController extends BaseController
{
    private const CLE_RETOUR = 'commandes_retour';

    private OrderModel $commandes;
    private CommandeService $service;

    public function __construct(Engine $app)
    {
        parent::__construct($app);
        $this->commandes = new OrderModel($app);
        $this->service = new CommandeService($app);
    }

    /** GET /gestion/commandes */
    public function index(): void
    {
        $get = $this->app->request()->query;
        $filtres = [
            'q'              => mb_substr(trim(is_string($get['q'] ?? null) ? $get['q'] : ''), 0, 100),
            'statut'         => is_string($get['statut'] ?? null) ? $get['statut'] : '',
            'mode_reception' => is_string($get['mode_reception'] ?? null) ? $get['mode_reception'] : '',
            'date_debut'     => $this->dateFiltre($get['date_debut'] ?? ''),
            'date_fin'       => $this->dateFiltre($get['date_fin'] ?? ''),
        ];
        $erreurs = [];
        if (!in_array($filtres['statut'], ['', 'a_traiter', 'en_retard', ...OrderModel::STATUTS], true)) {
            $filtres['statut'] = '';
        }
        if (!in_array($filtres['mode_reception'], ['', 'livraison', 'retrait'], true)) {
            $filtres['mode_reception'] = '';
        }
        if (is_string($get['date_debut'] ?? null) && $get['date_debut'] !== '' && $filtres['date_debut'] === '') {
            $erreurs[] = 'La date de début est invalide.';
        }
        if (is_string($get['date_fin'] ?? null) && $get['date_fin'] !== '' && $filtres['date_fin'] === '') {
            $erreurs[] = 'La date de fin est invalide.';
        }
        if ($filtres['date_debut'] !== '' && $filtres['date_fin'] !== ''
            && $filtres['date_debut'] > $filtres['date_fin']) {
            $erreurs[] = 'La date de début doit précéder la date de fin.';
            $filtres['date_debut'] = '';
            $filtres['date_fin'] = '';
        }

        $tri = array_key_exists((string) ($get['tri'] ?? ''), OrderModel::TRIS)
            ? (string) $get['tri']
            : OrderModel::TRI_DEFAUT;
        $sens = ($get['sens'] ?? '') === 'asc' ? 'asc' : 'desc';
        $page = filter_var($get['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $pagination = new Pagination(
            $this->commandes->compter($filtres),
            $page,
            $this->configurationEntiere('par_page')
        );
        $liste = $this->commandes->lister(
            $filtres,
            $tri,
            $sens,
            $pagination->parPage(),
            $pagination->offset()
        );
        $query = array_filter($filtres + ['tri' => $tri, 'sens' => $sens], static fn ($v) => $v !== '');
        if ($tri === OrderModel::TRI_DEFAUT && $sens === 'desc') {
            unset($query['tri'], $query['sens']);
        }
        $_SESSION[self::CLE_RETOUR] = $pagination->lien($pagination->page(), $query, '/gestion/commandes');

        $this->afficher('gestion/commandes/index', [
            'commandes'  => $liste,
            'filtres'    => $filtres,
            'tri'        => $tri,
            'sens'       => $sens,
            'query'      => $query,
            'pagination' => $pagination,
            'total'      => $this->commandes->total($filtres),
            'erreurs'    => $erreurs,
        ], 'Commandes', [['Gestion', '/gestion'], ['Commandes', null]]);
    }

    /**
     * GET /gestion/commandes/@id.
     * « afficher » est déjà la méthode de rendu de BaseController ; la route utilise donc « voir ».
     */
    public function voir(string $id): void
    {
        $commande = $this->commandes->trouver((int) $id);
        if ($commande === null) {
            $this->app->notFound();
            return;
        }
        $statut = (string) $commande['statut'];
        $this->afficher('gestion/commandes/afficher', [
            'commande'     => $commande,
            'lignes'        => $this->commandes->lignes((int) $id),
            'historique'    => $this->commandes->historique((int) $id),
            'transitions'   => OrderModel::TRANSITIONS[$statut] ?? [],
            'peut_annuler'  => in_array('annulee', OrderModel::TRANSITIONS[$statut] ?? [], true),
            'statut_libelle'=> OrderModel::LIBELLES_STATUTS[$statut] ?? $statut,
            'retour'        => $_SESSION[self::CLE_RETOUR] ?? '/gestion/commandes',
        ], 'Commande ' . $commande['numero'], [
            ['Gestion', '/gestion'],
            ['Commandes', $_SESSION[self::CLE_RETOUR] ?? '/gestion/commandes'],
            [$commande['numero'], null],
        ]);
    }

    /** POST /gestion/commandes/@id/statut */
    public function changerStatut(string $id): void
    {
        $nouveau = $this->champ('statut');

        // Même règle que l'API (partie 5 du TP) : la liste des statuts autorisés vit dans OrderModel::valider().
        $erreurs = $this->commandes->valider(['statut' => $nouveau]);
        if ($erreurs !== []) {
            Flash::ajouter('erreur', 'statut : ' . reset($erreurs));
            $this->app->redirect('/gestion/commandes/' . (int) $id);
            return;
        }

        $userId = Auth::id();
        try {
            if ($userId === null) {
                throw new DomainException('Votre session a expiré. Reconnectez-vous.');
            }
            $this->service->changerStatut((int) $id, $nouveau, $userId);
            Flash::ajouter('succes', 'Le statut de la commande a été mis à jour.');
        } catch (DomainException | InvalidArgumentException $e) {
            Flash::ajouter('erreur', $e->getMessage());
        }
        $this->app->redirect('/gestion/commandes/' . (int) $id);
    }

    /** POST /gestion/commandes/@id/annuler */
    public function annuler(string $id): void
    {
        $motif = trim($this->champ('motif'));
        if ($motif === '') {
            Flash::ajouter('erreur', 'Le motif d’annulation est obligatoire.');
            $this->app->redirect('/gestion/commandes/' . (int) $id);
            return;
        }
        if (mb_strlen($motif) > 500) {
            Flash::ajouter('erreur', 'Le motif ne peut pas dépasser 500 caractères.');
            $this->app->redirect('/gestion/commandes/' . (int) $id);
            return;
        }

        $userId = Auth::id();
        try {
            if ($userId === null) {
                throw new DomainException('Votre session a expiré. Reconnectez-vous.');
            }
            $this->service->annuler((int) $id, $userId, $motif);
            Flash::ajouter('succes', 'La commande a été annulée et le stock a été remis à jour.');
        } catch (DomainException | InvalidArgumentException $e) {
            Flash::ajouter('erreur', $e->getMessage());
        }
        $this->app->redirect('/gestion/commandes/' . (int) $id);
    }

    private function dateFiltre(mixed $valeur): string
    {
        if (!is_string($valeur) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur) !== 1) {
            return '';
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur, new DateTimeZone(date_default_timezone_get()));
        $erreurs = DateTimeImmutable::getLastErrors();
        return $date !== false && ($erreurs === false || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0))
            ? $valeur
            : '';
    }

    private function configurationEntiere(string $cle): int
    {
        $valeur = $this->config($cle);
        if (!is_int($valeur) || $valeur < 1) {
            throw new \RuntimeException('Configuration invalide : ' . $cle);
        }
        return $valeur;
    }
}
