<?php

declare(strict_types=1);

namespace app\controllers\gestion;

use app\controllers\BaseController;
use app\models\AuditLogModel;
use app\models\CategoryModel;
use app\utils\{Auth, Flash};
use app\utils\Validator;
use flight\Engine;
use PDOException;

/**
 * Catégories (back-office).
 *
 * Phase 10.1 du TO-DO — responsable : B — ETU004250
 */
class CategoryController extends BaseController
{
    private const LIBELLES = [
        'nom'         => 'Le nom',
        'description' => 'La description',
        'ordre'       => "L'ordre d'affichage",
    ];

    private CategoryModel $categories;

    public function __construct(Engine $app)
    {
        parent::__construct($app);
        $this->categories = new CategoryModel($app);
    }

    /** GET /gestion/categories */
    public function index(): void
    {
        $this->afficher('gestion/categories/index', [
            'categories' => $this->categories->lister(),
        ], 'Catégories', [['Gestion', '/gestion'], ['Catégories', null]]);
    }

    /** GET /gestion/categories/nouveau */
    public function creer(): void
    {
        $this->afficherFormulaire(null, ['ordre' => '0'], []);
    }

    /** POST /gestion/categories */
    public function enregistrer(): void
    {
        $v = $this->valider();
        $valeurs = $v->valeurs();
        if ($v->estValide() && $this->categories->nomExiste((string) $valeurs['nom'])) {
            $v->ajouterErreur('nom', 'Une catégorie porte déjà ce nom.');
        }
        if (!$v->estValide()) {
            $this->afficherFormulaire(null, $this->donneesPost(), $v->erreurs());
            return;
        }

        try {
            $this->categories->creer($valeurs);
        } catch (PDOException $e) {
            if (!$this->estDoublonNom($e)) {
                throw $e;
            }
            $v->ajouterErreur('nom', 'Une catégorie porte déjà ce nom.');
            $this->afficherFormulaire(null, $valeurs, $v->erreurs());
            return;
        }

        Flash::ajouter('succes', 'La catégorie « ' . $valeurs['nom'] . ' » a été créée.');
        $this->app->redirect('/gestion/categories');
    }

    /** GET /gestion/categories/@id/modifier */
    public function editer(string $id): void
    {
        $categorie = $this->trouverOu404((int) $id);
        if ($categorie !== null) {
            $this->afficherFormulaire($categorie, $categorie, []);
        }
    }

    /** POST /gestion/categories/@id/modifier */
    public function mettreAJour(string $id): void
    {
        $categorie = $this->trouverOu404((int) $id);
        if ($categorie === null) {
            return;
        }

        $v = $this->valider();
        $valeurs = $v->valeurs();
        if ($v->estValide() && $this->categories->nomExiste((string) $valeurs['nom'], (int) $categorie['id'])) {
            $v->ajouterErreur('nom', 'Une catégorie porte déjà ce nom.');
        }
        if (!$v->estValide()) {
            $this->afficherFormulaire($categorie, $this->donneesPost(), $v->erreurs());
            return;
        }

        try {
            if (!$this->categories->modifier((int) $categorie['id'], $valeurs)) {
                $this->app->notFound();
                return;
            }
        } catch (PDOException $e) {
            if (!$this->estDoublonNom($e)) {
                throw $e;
            }
            $v->ajouterErreur('nom', 'Une catégorie porte déjà ce nom.');
            $this->afficherFormulaire($categorie, $valeurs, $v->erreurs());
            return;
        }

        Flash::ajouter('succes', 'La catégorie « ' . $valeurs['nom'] . ' » a été mise à jour.');
        $this->app->redirect('/gestion/categories');
    }

    /** POST /gestion/categories/@id/supprimer */
    public function supprimer(string $id): void
    {
        $categorie = $this->trouverOu404((int) $id);
        if ($categorie === null) {
            return;
        }

        $refus = $this->categories->raisonRefusSuppression((int) $categorie['id']);
        if ($refus !== null) {
            Flash::ajouter('erreur', $refus);
            $this->app->redirect('/gestion/categories');
            return;
        }
        if (!$this->categories->supprimer((int) $categorie['id'])) {
            Flash::ajouter('erreur', 'La catégorie a changé ou contient maintenant des produits actifs.');
            $this->app->redirect('/gestion/categories');
            return;
        }

        (new AuditLogModel($this->app))->ajouter(
            (int) Auth::id(),
            AuditLogModel::SUPPRESSION,
            'categories',
            (int) $categorie['id'],
            'Catégorie « ' . $categorie['nom'] . ' » placée dans la corbeille'
        );
        Flash::ajouter('succes', 'La catégorie « ' . $categorie['nom'] . ' » a été placée dans la corbeille.', [
            'url' => '/gestion/categories/' . $categorie['id'] . '/restaurer',
            'libelle' => 'Annuler',
        ]);
        $this->app->redirect('/gestion/categories');
    }

    /** POST /gestion/categories/@id/restaurer — action « Annuler » après la mise à la corbeille. */
    public function restaurer(string $id): void
    {
        if (!$this->categories->restaurer((int) $id)) {
            $this->app->notFound();
            return;
        }
        $categorie = $this->categories->trouver((int) $id);
        if ($categorie === null) {
            $this->app->notFound();
            return;
        }

        (new AuditLogModel($this->app))->ajouter(
            (int) Auth::id(),
            AuditLogModel::RESTAURATION,
            'categories',
            (int) $id,
            'Catégorie « ' . $categorie['nom'] . ' » restaurée'
        );
        Flash::ajouter('succes', 'La catégorie « ' . $categorie['nom'] . ' » est de retour dans la liste.');
        $this->app->redirect('/gestion/categories');
    }

    private function valider(): Validator
    {
        return (new Validator($this->donneesPost(), self::LIBELLES))
            ->requis('nom')->max('nom', 80)
            ->max('description', 1000)
            ->requis('ordre')->entier('ordre')->entre('ordre', 0, 9999);
    }

    private function afficherFormulaire(?array $categorie, array $valeurs, array $erreurs): void
    {
        if ($erreurs !== []) {
            $this->app->response()->status(422);
        }
        $titre = $categorie === null ? 'Nouvelle catégorie' : 'Modifier la catégorie';
        $propres = [];
        foreach (array_keys(self::LIBELLES) as $champ) {
            $propres[$champ] = is_scalar($valeurs[$champ] ?? null) ? (string) $valeurs[$champ] : '';
        }
        $this->afficher('gestion/categories/form', [
            'categorie' => $categorie,
            'valeurs'   => $propres,
            'erreurs'   => $erreurs,
            'action'    => $categorie === null ? '/gestion/categories' : '/gestion/categories/' . $categorie['id'] . '/modifier',
            'titre'     => $titre,
        ], $titre, [['Gestion', '/gestion'], ['Catégories', '/gestion/categories'], [$titre, null]]);
    }

    private function trouverOu404(int $id): ?array
    {
        $categorie = $this->categories->trouver($id);
        if ($categorie === null) {
            $this->app->notFound();
        }
        return $categorie;
    }

    private function estDoublonNom(PDOException $e): bool
    {
        return $e->getCode() === '23000' && str_contains($e->getMessage(), 'categories.nom');
    }
}
