<?php

declare(strict_types=1);

namespace app\controllers\admin;

use app\controllers\BaseController;
use app\models\{AuditLogModel, Corbeillable, CustomerModel, UserModel};
use app\utils\{Auth, Flash};
use PDOException;

/**
 * Corbeille (admin seul) : restaurer, ou supprimer définitivement après une page de confirmation [Besoin 7].
 * Maquette : design/Corbeille.dc.html
 *
 * Phase 15.2 du TO-DO — responsable : A — ETU004169
 *
 * L'onglet vient de l'URL : il passe par la LISTE BLANCHE ONGLETS (jamais un nom de table pris tel quel).
 * Un onglet n'apparaît que si son modèle implémente Corbeillable : Produits et Catégories s'activeront
 * dès que B l'aura fait dans ProductModel et CategoryModel.
 */
class CorbeilleController extends BaseController
{
    /** onglet de l'URL => [libellé, classe du modèle, table (journal)] */
    private const ONGLETS = [
        'produits'   => ['Produits', 'app\models\ProductModel', 'products'],
        'categories' => ['Catégories', 'app\models\CategoryModel', 'categories'],
        'clients'    => ['Clients', CustomerModel::class, 'customers'],
        'comptes'    => ['Comptes', UserModel::class, 'users'],
    ];

    /** GET /admin/corbeille?onglet=clients */
    public function index(): void
    {
        $disponibles = $this->ongletsDisponibles();
        $demande     = (string) ($this->app->request()->query['onglet'] ?? '');
        $onglet      = isset($disponibles[$demande]) ? $demande : array_key_first($disponibles);

        $modele   = $disponibles[$onglet];
        $elements = $modele->listerSupprimes();
        $auteurs  = (new AuditLogModel($this->app))->auteursSuppression(self::ONGLETS[$onglet][2], array_column($elements, 'id'));
        foreach ($elements as &$el) {
            $el['par']         = $auteurs[(int) $el['id']] ?? '—';
            $el['refusDefinitif'] = $modele->raisonRefusDefinitif((int) $el['id']);
        }
        unset($el);

        $compteurs = [];
        foreach ($disponibles as $cle => $m) {
            $compteurs[$cle] = $m->compterSupprimes();
        }

        $this->afficher('admin/corbeille/index', [
            'onglets'   => array_map(static fn ($o) => $o[0], array_intersect_key(self::ONGLETS, $disponibles)),
            'compteurs' => $compteurs,
            'onglet'    => $onglet,
            'elements'  => $elements,
        ], 'Corbeille', [['Administration', '/admin/corbeille'], ['Corbeille', null]]);
    }

    /** POST /admin/corbeille/@onglet/@id/restaurer */
    public function restaurer(string $onglet, string $id): void
    {
        $modele  = $this->modeleOu404($onglet);
        $element = $modele?->trouverSupprime((int) $id);
        if ($element === null) {
            $this->app->notFound();
            return;
        }
        $modele->restaurer((int) $id);
        (new AuditLogModel($this->app))->ajouter(
            (int) Auth::id(), AuditLogModel::RESTAURATION, self::ONGLETS[$onglet][2], (int) $id,
            '« ' . $element['libelle'] . ' » restauré depuis la corbeille'
        );
        Flash::ajouter('succes', '« ' . $element['libelle'] . ' » a été restauré.');
        $this->app->redirect('/admin/corbeille?onglet=' . $onglet);
    }

    /** GET /admin/corbeille/@onglet/@id/supprimer — page de confirmation dédiée (« Cette action est irréversible »). */
    public function confirmerSuppression(string $onglet, string $id): void
    {
        $modele  = $this->modeleOu404($onglet);
        $element = $modele?->trouverSupprime((int) $id);
        if ($element === null) {
            $this->app->notFound();
            return;
        }
        $this->afficher('admin/corbeille/confirmer', [
            'onglet'  => $onglet,
            'type'    => self::ONGLETS[$onglet][0],
            'element' => $element,
            'refus'   => $modele->raisonRefusDefinitif((int) $id),
        ], 'Supprimer définitivement', [
            ['Administration', '/admin/corbeille'], ['Corbeille', '/admin/corbeille?onglet=' . $onglet], ['Supprimer définitivement', null],
        ]);
    }

    /** POST /admin/corbeille/@onglet/@id/supprimer */
    public function supprimerDefinitivement(string $onglet, string $id): void
    {
        $modele  = $this->modeleOu404($onglet);
        $element = $modele?->trouverSupprime((int) $id);
        if ($element === null) {
            $this->app->notFound();
            return;
        }
        $retour = '/admin/corbeille?onglet=' . $onglet;

        $refus = $modele->raisonRefusDefinitif((int) $id);
        if ($refus !== null) {
            Flash::ajouter('erreur', $refus);
            $this->app->redirect($retour);
            return;
        }
        try {
            $modele->supprimerDefinitivement((int) $id);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            // Clé étrangère : une autre table utilise encore cet élément (la règle métier aurait dû le voir).
            Flash::ajouter('erreur', '« ' . $element['libelle'] . " » est encore utilisé ailleurs dans l'application : il reste dans la corbeille.");
            $this->app->redirect($retour);
            return;
        }
        (new AuditLogModel($this->app))->ajouter(
            (int) Auth::id(), AuditLogModel::SUPPRESSION_DEFINITIVE, self::ONGLETS[$onglet][2], (int) $id,
            '« ' . $element['libelle'] . ' » supprimé définitivement (' . $element['info'] . ')'
        );
        Flash::ajouter('succes', '« ' . $element['libelle'] . ' » a été supprimé définitivement.');
        $this->app->redirect($retour);
    }

    /* ------------------------------------------------------------------ outils */

    /** @return array<string, Corbeillable> onglets dont le modèle sait gérer la corbeille */
    private function ongletsDisponibles(): array
    {
        $liste = [];
        foreach (self::ONGLETS as $cle => [, $classe]) {
            if (class_exists($classe)) {
                $modele = new $classe($this->app);
                if ($modele instanceof Corbeillable) {
                    $liste[$cle] = $modele;
                }
            }
        }
        return $liste;
    }

    private function modeleOu404(string $onglet): ?Corbeillable
    {
        return $this->ongletsDisponibles()[$onglet] ?? null; // onglet hors liste blanche → null → 404
    }
}
