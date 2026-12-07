<?php

declare(strict_types=1);

namespace app\controllers\gestion;

use app\controllers\BaseController;
use app\models\{AuditLogModel, CustomerModel};
use app\utils\{Auth, Flash, Pagination, Validator};
use flight\Engine;

/**
 * Clients (CRUD de référence, niveau 1) — accès : gestionnaire et admin (GestionMiddleware).
 *
 * Phase 9.2 du TO-DO — responsable : A — ETU004169
 *
 * Schéma suivi (B le reprend pour les produits) :
 * - liste : filtres, tri et page en GET (l'URL contient tout : F5, favori, bouton Retour gardent l'état) ;
 * - formulaire : POST → erreurs ? on ré-affiche (saisie conservée) : sinon enregistrement, flash, REDIRECTION (PRG) ;
 * - id inexistant → 404 ;
 * - suppression : POST seulement, règles métier, suppression LOGIQUE, journal, flash avec « Annuler » (phase 15).
 */
class CustomerController extends BaseController
{
    /** Clé de session : dernière URL de la liste, pour « ← Retour à la liste » (tri et filtres conservés). */
    private const CLE_RETOUR = 'clients_retour';

    private const LIBELLES = [
        'nom'               => 'Le nom',
        'prenom'            => 'Le prénom',
        'telephone'         => 'Le téléphone',
        'email'             => "L'adresse e-mail",
        'adresse_livraison' => "L'adresse de livraison",
        'quartier'          => 'Le quartier',
        'ville'             => 'La ville',
    ];

    private CustomerModel $clients;

    public function __construct(Engine $app)
    {
        parent::__construct($app);
        $this->clients = new CustomerModel($app);
    }

    /** GET /gestion/clients */
    public function index(): void
    {
        $get = $this->app->request()->query;

        // Chaque paramètre est ramené à une valeur permise : rien de ce qui arrive de l'URL n'est pris tel quel.
        $filtres = [
            'q'      => mb_substr(trim(is_string($get['q'] ?? null) ? $get['q'] : ''), 0, 100),
            'ville'  => is_string($get['ville'] ?? null) ? trim($get['ville']) : '',
            'compte' => in_array($get['compte'] ?? '', ['avec', 'sans'], true) ? $get['compte'] : '',
        ];
        $tri  = array_key_exists((string) ($get['tri'] ?? ''), CustomerModel::TRIS) ? (string) $get['tri'] : CustomerModel::TRI_DEFAUT;
        $sens = ($get['sens'] ?? '') === 'desc' ? 'desc' : 'asc';
        $page = filter_var($get['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

        $pagination = new Pagination($this->clients->compter($filtres), $page, (int) $this->config('par_page'));
        $liste      = $this->clients->lister($filtres, $tri, $sens, $pagination->parPage(), $pagination->offset());

        // Paramètres actuels de l'URL (sans les vides) : base des liens de tri et de pagination.
        $query = array_filter($filtres + ['tri' => $tri, 'sens' => $sens], static fn ($v) => $v !== '');
        if ($tri === CustomerModel::TRI_DEFAUT && $sens === 'asc') {
            unset($query['tri'], $query['sens']);
        }
        $_SESSION[self::CLE_RETOUR] = $pagination->lien($pagination->page(), $query, '/gestion/clients');

        $this->afficher('gestion/clients/index', [
            'clients'    => $liste,
            'filtres'    => $filtres,
            'tri'        => $tri,
            'sens'       => $sens,
            'query'      => $query,
            'pagination' => $pagination,
            'villes'     => $this->clients->villes(),
        ], 'Clients', [['Gestion', '/gestion'], ['Clients', null]]);
    }

    /** GET /gestion/clients/nouveau */
    public function creer(): void
    {
        $this->afficherFormulaire(null, ['ville' => 'Antananarivo'], []);
    }

    /** POST /gestion/clients */
    public function enregistrer(): void
    {
        $v = $this->valider();
        if (!$v->estValide()) {
            $this->afficherFormulaire(null, $this->donneesPost(), $v->erreurs());
            return;
        }
        $valeurs = $v->valeurs();
        $id = $this->clients->creer($valeurs);
        Flash::ajouter('succes', 'La fiche de ' . $valeurs['prenom'] . ' ' . $valeurs['nom'] . ' a été créée.');
        $this->app->redirect('/gestion/clients/' . $id);
    }

    /**
     * GET /gestion/clients/@id — la fiche.
     * ⚠️ S'appelle voir() et non afficher() : afficher() est déjà la méthode de rendu de BaseController.
     */
    public function voir(string $id): void
    {
        $client = $this->trouverOu404((int) $id);
        if ($client === null) {
            return;
        }
        $nom = $client['prenom'] . ' ' . $client['nom'];
        $this->afficher('gestion/clients/afficher', [
            'client'    => $client,
            'commandes' => $this->clients->dernieresCommandes((int) $client['id']),
            'retour'    => $this->urlRetour(),
        ], $nom, [['Gestion', '/gestion'], ['Clients', $this->urlRetour()], [$nom, null]]);
    }

    /** GET /gestion/clients/@id/modifier */
    public function editer(string $id): void
    {
        $client = $this->trouverOu404((int) $id);
        if ($client !== null) {
            $this->afficherFormulaire($client, $client, []);
        }
    }

    /** POST /gestion/clients/@id/modifier */
    public function mettreAJour(string $id): void
    {
        $client = $this->trouverOu404((int) $id);
        if ($client === null) {
            return;
        }
        $v = $this->valider();
        if (!$v->estValide()) {
            $this->afficherFormulaire($client, $this->donneesPost(), $v->erreurs());
            return;
        }
        $valeurs = $v->valeurs();
        if (!$this->clients->modifier((int) $client['id'], $valeurs)) {
            $this->app->notFound(); // supprimée entre-temps
            return;
        }
        Flash::ajouter('succes', 'La fiche de ' . $valeurs['prenom'] . ' ' . $valeurs['nom'] . ' a été mise à jour.');
        $this->app->redirect('/gestion/clients/' . $client['id']);
    }

    /** POST /gestion/clients/@id/supprimer — met la fiche dans la corbeille (phase 15). */
    public function supprimer(string $id): void
    {
        $client = $this->trouverOu404((int) $id);
        if ($client === null) {
            return;
        }
        $nom   = $client['prenom'] . ' ' . $client['nom'];
        $refus = $this->clients->raisonRefusSuppression((int) $client['id']);
        if ($refus !== null) {
            Flash::ajouter('erreur', $refus);
            $this->app->redirect('/gestion/clients/' . $client['id']);
            return;
        }
        if ($this->clients->supprimer((int) $client['id'])) {
            (new AuditLogModel($this->app))->ajouter(
                (int) Auth::id(), AuditLogModel::SUPPRESSION, 'customers', (int) $client['id'], "Fiche de $nom placée dans la corbeille"
            );
        }
        Flash::ajouter('succes', "La fiche de $nom a été placée dans la corbeille.", [
            'url' => '/gestion/clients/' . $client['id'] . '/restaurer', 'libelle' => 'Annuler',
        ]);
        $this->app->redirect($this->urlRetour());
    }

    /** POST /gestion/clients/@id/restaurer — le bouton « Annuler » du message de suppression. */
    public function restaurer(string $id): void
    {
        if (!$this->clients->restaurer((int) $id)) {
            $this->app->notFound(); // pas dans la corbeille (déjà restaurée, ou id inconnu)
            return;
        }
        $client = $this->clients->trouver((int) $id);
        $nom    = $client['prenom'] . ' ' . $client['nom'];
        (new AuditLogModel($this->app))->ajouter(
            (int) Auth::id(), AuditLogModel::RESTAURATION, 'customers', (int) $id, "Fiche de $nom restaurée"
        );
        Flash::ajouter('succes', "La fiche de $nom est de retour dans la liste des clients.");
        $this->app->redirect('/gestion/clients/' . (int) $id);
    }

    /* ------------------------------------------------------------------ outils */

    /** Règles du formulaire (création et modification). */
    private function valider(): Validator
    {
        return (new Validator($this->donneesPost(), self::LIBELLES))
            ->requis('nom')->max('nom', 100)
            ->requis('prenom')->max('prenom', 100)
            ->requis('telephone')->telephone('telephone')
            ->email('email')
            ->max('adresse_livraison', 255)
            ->max('quartier', 100)
            ->requis('ville')->max('ville', 100);
    }

    /**
     * @param array|null $client  null = création
     * @param array      $valeurs valeurs à mettre dans les champs (fiche ou saisie à corriger)
     */
    private function afficherFormulaire(?array $client, array $valeurs, array $erreurs): void
    {
        if ($erreurs !== []) {
            $this->app->response()->status(422); // formulaire refusé (le navigateur affiche quand même la page)
        }
        $titre  = $client === null ? 'Nouveau client' : 'Modifier la fiche';
        $ariane = [['Gestion', '/gestion'], ['Clients', $this->urlRetour()]];
        if ($client !== null) {
            $ariane[] = [$client['prenom'] . ' ' . $client['nom'], '/gestion/clients/' . $client['id']];
        }
        $ariane[] = [$titre, null];

        // Seuls les champs du formulaire, en texte (un tableau envoyé par un formulaire bricolé devient '').
        $propres = [];
        foreach (array_keys(self::LIBELLES) as $champ) {
            $propres[$champ] = is_scalar($valeurs[$champ] ?? null) ? (string) $valeurs[$champ] : '';
        }

        $this->afficher('gestion/clients/form', [
            'client'  => $client,
            'valeurs' => $propres,
            'erreurs' => $erreurs,
            'action'  => $client === null ? '/gestion/clients' : '/gestion/clients/' . $client['id'] . '/modifier',
            'annuler' => $client === null ? $this->urlRetour() : '/gestion/clients/' . $client['id'],
            'titre'   => $titre,
        ], $titre, $ariane);
    }

    private function trouverOu404(int $id): ?array
    {
        $client = $this->clients->trouver($id);
        if ($client === null) {
            $this->app->notFound();
        }
        return $client;
    }

    /** Dernière URL de la liste (avec ses filtres), seulement si c'est bien une adresse de la liste. */
    private function urlRetour(): string
    {
        $url = $_SESSION[self::CLE_RETOUR] ?? '';
        return is_string($url) && str_starts_with($url, '/gestion/clients') ? $url : '/gestion/clients';
    }
}
