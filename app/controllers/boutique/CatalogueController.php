<?php

declare(strict_types=1);

namespace app\controllers\boutique;

use app\controllers\BaseController;
use app\models\CategoryModel;
use app\models\ProductModel;
use app\utils\Pagination;
use flight\Engine;

/**
 * Boutique publique : accueil, catalogue, fiche produit.
 *
 * Phase 11.1 du TO-DO — responsable : B — ETU004250
 */
class CatalogueController extends BaseController
{
    private CategoryModel $categories;
    private ProductModel $produits;

    public function __construct(Engine $app)
    {
        parent::__construct($app);
        $this->categories = new CategoryModel($app);
        $this->produits = new ProductModel($app);
    }

    /** GET / */
    public function accueil(): void
    {
        $categories = $this->categories->listerBoutique();
        $produits = $this->produits->listerCatalogue([], 'nouveaute', 'desc', 8, 0);

        $this->afficher('boutique/accueil', [
            'categories' => $categories,
            'produits'   => array_map([$this, 'avecUrlImage'], $produits),
        ], 'Accueil', [['Accueil', null]]);
    }

    /** GET /catalogue */
    public function catalogue(): void
    {
        $get = $this->app->request()->query;
        $q = mb_substr(trim(is_string($get['q'] ?? null) ? $get['q'] : ''), 0, 100);
        $categorieId = $this->entierFiltre($get['categorie'] ?? null);
        $categorie = $categorieId !== '' ? $this->categories->trouver((int) $categorieId) : null;
        if ($categorie === null) {
            $categorieId = '';
        }
        $prixMax = $this->entierFiltre($get['prix_max'] ?? null);
        $dispo = ($get['dispo'] ?? '') === '1' ? '1' : '';
        $triDemande = is_string($get['tri'] ?? null) ? $get['tri'] : '';
        [$tri, $sens] = match ($triDemande) {
            'prix_asc'  => ['prix', 'asc'],
            'prix_desc' => ['prix', 'desc'],
            'nom'       => ['nom', 'asc'],
            default     => ['nouveaute', 'desc'],
        };

        $filtres = [
            'q'         => $q,
            'categorie' => $categorieId,
            'prix_max'  => $prixMax,
            'dispo'     => $dispo,
        ];
        $pagination = new Pagination(
            $this->produits->compterCatalogue($filtres),
            $this->lirePage($get['page'] ?? null),
            $this->configurationEntiere('par_page')
        );
        $produits = $this->produits->listerCatalogue(
            $filtres,
            $tri,
            $sens,
            $pagination->parPage(),
            $pagination->offset()
        );
        $query = array_filter($filtres, static fn ($valeur) => $valeur !== '');
        if ($triDemande !== '' && in_array($triDemande, ['prix_asc', 'prix_desc', 'nom'], true)) {
            $query['tri'] = $triDemande;
        }

        $this->afficher('boutique/catalogue', [
            'categories' => $this->categories->listerBoutique(),
            'categorie'  => $categorie,
            'filtres'    => $filtres,
            'produits'   => array_map([$this, 'avecUrlImage'], $produits),
            'pagination' => $pagination,
            'query'      => $query,
            'tri'        => in_array($triDemande, ['prix_asc', 'prix_desc', 'nom'], true) ? $triDemande : 'nouveaute',
        ], $categorie !== null ? (string) $categorie['nom'] : 'Catalogue', [
            ['Accueil', '/'],
            ['Catalogue', $categorie !== null ? '/catalogue' : null],
            ...($categorie !== null ? [[$categorie['nom'], null]] : []),
        ]);
    }

    /** GET /produit/@id */
    public function produit(string $id): void
    {
        $produit = $this->produits->trouverCatalogue((int) $id);
        if ($produit === null) {
            $this->app->notFound();
            return;
        }

        $similaires = $this->produits->listerCatalogue(
            ['categorie' => (string) $produit['category_id']],
            'nouveaute',
            'desc',
            5,
            0
        );
        $similaires = array_values(array_filter(
            $similaires,
            static fn (array $ligne): bool => (int) $ligne['id'] !== (int) $produit['id']
        ));
        $maxParLigne = $this->configurationEntiere('quantite_max_par_ligne');

        $this->afficher('boutique/produit', [
            'produit'      => $this->avecUrlImage($produit),
            'similaires'   => array_map([$this, 'avecUrlImage'], array_slice($similaires, 0, 4)),
            'max_quantite' => min((int) $produit['stock'], $maxParLigne),
            'frais_livraison' => $this->configurationEntiere('frais_livraison', true),
        ], (string) $produit['nom'], [
            ['Accueil', '/'],
            ['Catalogue', '/catalogue'],
            [$produit['categorie_nom'], '/catalogue?categorie=' . (int) $produit['category_id']],
            [$produit['nom'], null],
        ]);
    }

    private function entierFiltre(mixed $valeur): string
    {
        if (!is_scalar($valeur) || preg_match('/^\d{1,15}$/', trim((string) $valeur)) !== 1) {
            return '';
        }
        $entier = filter_var((string) $valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        return $entier === false ? '' : (string) $entier;
    }

    private function lirePage(mixed $valeur): int
    {
        if (!is_scalar($valeur)) {
            return 1;
        }
        return filter_var((string) $valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    }

    private function configurationEntiere(string $cle): int
    {
        $valeur = $this->config($cle);
        if (!is_int($valeur) || $valeur < 1) {
            throw new \RuntimeException('Configuration invalide : ' . $cle);
        }
        return $valeur;
    }

    /** @param array<string, mixed> $produit */
    private function avecUrlImage(array $produit): array
    {
        $nom = $produit['image'] ?? null;
        $chemin = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR
            . 'uploads' . DIRECTORY_SEPARATOR . 'produits' . DIRECTORY_SEPARATOR;
        $produit['image_url'] = is_string($nom)
            && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/i', $nom) === 1
            && is_file($chemin . $nom)
                ? '/uploads/produits/' . $nom
                : null;
        return $produit;
    }
}
