<?php

declare(strict_types=1);

namespace app\controllers\gestion;

use app\controllers\BaseController;
use app\models\{AuditLogModel, CategoryModel, ProductModel};
use app\utils\{Auth, Flash};
use app\utils\Pagination;
use app\utils\Validator;
use flight\Engine;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

/**
 * Produits (back-office).
 *
 * Phase 10.3 du TO-DO — responsable : B — ETU004250
 */
class ProductController extends BaseController
{
    private const CLE_RETOUR = 'produits_retour';
    private const LIMITE_IMAGE = 2 * 1024 * 1024;
    private const LIBELLES = [
        'category_id'  => 'La catégorie',
        'reference'    => 'La référence',
        'nom'          => 'Le nom',
        'description'  => 'La description',
        'prix'         => 'Le prix',
        'unite'        => "L'unité",
        'stock'        => 'Le stock',
        'seuil_alerte' => "Le seuil d'alerte",
        'en_vente'     => 'La disponibilité à la vente',
        'image'        => "L'image",
    ];

    private ProductModel $produits;
    private CategoryModel $categories;

    public function __construct(Engine $app)
    {
        parent::__construct($app);
        $this->produits = new ProductModel($app);
        $this->categories = new CategoryModel($app);
    }

    /** GET /gestion/produits */
    public function index(): void
    {
        $get = $this->app->request()->query;
        $filtres = [
            'q'         => mb_substr(trim(is_string($get['q'] ?? null) ? $get['q'] : ''), 0, 100),
            'categorie' => $this->entierFiltre($get['categorie'] ?? null),
            'prix_min'  => $this->entierFiltre($get['prix_min'] ?? null),
            'prix_max'  => $this->entierFiltre($get['prix_max'] ?? null),
            'stock'     => in_array($get['stock'] ?? '', ['rupture', 'faible', 'disponible'], true) ? $get['stock'] : '',
            'en_vente'  => in_array($get['en_vente'] ?? '', ['0', '1'], true) ? $get['en_vente'] : '',
        ];
        $triParam = is_string($get['tri'] ?? null) ? $get['tri'] : '';
        $tri = array_key_exists($triParam, ProductModel::TRIS)
            ? $triParam
            : ProductModel::TRI_DEFAUT;
        $sens = ($get['sens'] ?? '') === 'desc' ? 'desc' : 'asc';
        $page = filter_var($get['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

        $pagination = new Pagination(
            $this->produits->compter($filtres),
            $page,
            (int) $this->config('par_page')
        );
        $liste = $this->produits->lister(
            $filtres,
            $tri,
            $sens,
            $pagination->parPage(),
            $pagination->offset()
        );

        $query = array_filter($filtres + ['tri' => $tri, 'sens' => $sens], static fn ($v) => $v !== '');
        if ($tri === ProductModel::TRI_DEFAUT && $sens === 'asc') {
            unset($query['tri'], $query['sens']);
        }
        $_SESSION[self::CLE_RETOUR] = $pagination->lien($pagination->page(), $query, '/gestion/produits');

        $this->afficher('gestion/produits/index', [
            'produits'   => $liste,
            'filtres'    => $filtres,
            'tri'        => $tri,
            'sens'       => $sens,
            'query'      => $query,
            'pagination' => $pagination,
            'categories' => $this->categories->lister(),
        ], 'Produits', [['Gestion', '/gestion'], ['Produits', null]]);
    }

    /** GET /gestion/produits/nouveau */
    public function creer(): void
    {
        $categories = $this->categories->lister();
        $this->afficherFormulaire(null, [
            'category_id'  => (string) ($categories[0]['id'] ?? ''),
            'unite'        => 'piece',
            'prix'         => '1',
            'stock'        => '0',
            'seuil_alerte' => '5',
            'en_vente'     => '1',
        ], []);
    }

    /** POST /gestion/produits */
    public function enregistrer(): void
    {
        $v = $this->valider();
        $valeurs = $v->valeurs();
        $reference = strtoupper((string) ($valeurs['reference'] ?? ''));
        if ($v->estValide() && $this->categories->trouver((int) $valeurs['category_id']) === null) {
            $v->ajouterErreur('category_id', 'Choisissez une catégorie existante.');
        }
        if ($v->estValide() && $this->produits->referenceExiste($reference)) {
            $v->ajouterErreur('reference', 'Cette référence est déjà utilisée.');
        }
        if (!$v->estValide()) {
            $this->afficherFormulaire(null, $this->donneesPost(), $v->erreurs());
            return;
        }

        try {
            $image = $this->stockerImage();
        } catch (InvalidArgumentException $e) {
            $v->ajouterErreur('image', $e->getMessage());
            $this->afficherFormulaire(null, $this->donneesPost(), $v->erreurs());
            return;
        }

        $valeurs['reference'] = $reference;
        $valeurs['image'] = $image;
        try {
            $id = $this->produits->creer($valeurs);
        } catch (PDOException $e) {
            $this->supprimerFichierImage($image);
            if (!$this->estDoublonReference($e)) {
                throw $e;
            }
            $v->ajouterErreur('reference', 'Cette référence est déjà utilisée.');
            $this->afficherFormulaire(null, $valeurs, $v->erreurs());
            return;
        }

        Flash::ajouter('succes', 'Le produit « ' . $valeurs['nom'] . ' » a été créé.');
        $this->app->redirect('/gestion/produits/' . $id);
    }

    /** GET /gestion/produits/@id */
    public function voir(string $id): void
    {
        $produit = $this->trouverOu404((int) $id);
        if ($produit === null) {
            return;
        }
        $nom = (string) $produit['nom'];
        $this->afficher('gestion/produits/afficher', [
            'produit'   => $produit,
            'ventes'    => $this->produits->ventesRecentes((int) $produit['id']),
            'imageUrl'  => $this->urlImage($produit['image'] ?? null),
            'retour'    => $this->urlRetour(),
        ], $nom, [
            ['Gestion', '/gestion'],
            ['Produits', $this->urlRetour()],
            [$nom, null],
        ]);
    }

    /** GET /gestion/produits/@id/modifier */
    public function editer(string $id): void
    {
        $produit = $this->trouverOu404((int) $id);
        if ($produit !== null) {
            $this->afficherFormulaire($produit, $produit, []);
        }
    }

    /** POST /gestion/produits/@id/modifier */
    public function mettreAJour(string $id): void
    {
        $produit = $this->trouverOu404((int) $id);
        if ($produit === null) {
            return;
        }

        $v = $this->valider();
        $valeurs = $v->valeurs();
        $reference = strtoupper((string) ($valeurs['reference'] ?? ''));
        if ($v->estValide() && $this->categories->trouver((int) $valeurs['category_id']) === null) {
            $v->ajouterErreur('category_id', 'Choisissez une catégorie existante.');
        }
        if ($v->estValide() && $this->produits->referenceExiste($reference, (int) $produit['id'])) {
            $v->ajouterErreur('reference', 'Cette référence est déjà utilisée.');
        }
        if (!$v->estValide()) {
            $this->afficherFormulaire($produit, $this->donneesPost(), $v->erreurs());
            return;
        }

        try {
            $nouvelleImage = $this->stockerImage();
        } catch (InvalidArgumentException $e) {
            $v->ajouterErreur('image', $e->getMessage());
            $this->afficherFormulaire($produit, $this->donneesPost(), $v->erreurs());
            return;
        }

        $valeurs['reference'] = $reference;
        $valeurs['image'] = $nouvelleImage ?? $produit['image'];
        try {
            if (!$this->produits->modifier((int) $produit['id'], $valeurs)) {
                $this->supprimerFichierImage($nouvelleImage);
                $this->app->notFound();
                return;
            }
        } catch (PDOException $e) {
            $this->supprimerFichierImage($nouvelleImage);
            if (!$this->estDoublonReference($e)) {
                throw $e;
            }
            $v->ajouterErreur('reference', 'Cette référence est déjà utilisée.');
            $this->afficherFormulaire($produit, $valeurs, $v->erreurs());
            return;
        }

        if ($nouvelleImage !== null && $produit['image'] !== $nouvelleImage) {
            $this->supprimerFichierImage($produit['image']);
        }
        Flash::ajouter('succes', 'Le produit « ' . $valeurs['nom'] . ' » a été mis à jour.');
        $this->app->redirect('/gestion/produits/' . $produit['id']);
    }

    /** POST /gestion/produits/@id/supprimer */
    public function supprimer(string $id): void
    {
        $produit = $this->trouverOu404((int) $id);
        if ($produit === null) {
            return;
        }
        if (!$this->produits->supprimer((int) $produit['id'])) {
            $this->app->notFound();
            return;
        }

        (new AuditLogModel($this->app))->ajouter(
            (int) Auth::id(),
            AuditLogModel::SUPPRESSION,
            'products',
            (int) $produit['id'],
            'Produit ' . $produit['reference'] . ' « ' . $produit['nom'] . ' » placé dans la corbeille'
        );
        Flash::ajouter('succes', 'Le produit « ' . $produit['nom'] . ' » a été placé dans la corbeille.', [
            'url' => '/gestion/produits/' . $produit['id'] . '/restaurer',
            'libelle' => 'Annuler',
        ]);
        $this->app->redirect($this->urlRetour());
    }

    /** POST /gestion/produits/@id/restaurer — action « Annuler » après la mise à la corbeille. */
    public function restaurer(string $id): void
    {
        $produit = $this->produits->trouverSupprime((int) $id);
        if ($produit === null) {
            $this->app->notFound();
            return;
        }
        if (!$this->produits->restaurer((int) $id)) {
            $this->app->notFound();
            return;
        }

        $produitActif = $this->produits->trouver((int) $id);
        if ($produitActif === null) {
            $this->app->notFound();
            return;
        }
        (new AuditLogModel($this->app))->ajouter(
            (int) Auth::id(),
            AuditLogModel::RESTAURATION,
            'products',
            (int) $id,
            'Produit ' . $produit['detail'] . ' « ' . $produit['libelle'] . ' » restauré'
        );
        Flash::ajouter('succes', 'Le produit « ' . $produit['libelle'] . ' » est de retour dans la liste.');
        $this->app->redirect('/gestion/produits/' . (int) $id);
    }

    private function valider(): Validator
    {
        $v = (new Validator($this->donneesPost(), self::LIBELLES))
            ->requis('category_id')->entier('category_id')->positif('category_id')
            ->requis('reference')->max('reference', 40)
            ->requis('nom')->max('nom', 120)
            ->max('description', 2000)
            ->requis('prix')->entier('prix')->entre('prix', 1, 999999999999999)
            ->requis('unite')->dansListe('unite', array_keys(ProductModel::UNITES))
            ->requis('stock')->entier('stock')->entre('stock', 0, 999999999999999)
            ->requis('seuil_alerte')->entier('seuil_alerte')->entre('seuil_alerte', 0, 999999999999999)
            ->requis('en_vente')->dansListe('en_vente', ['0', '1']);
        $reference = strtoupper($v->ancienne('reference'));
        if ($reference !== '' && preg_match('/^[A-Z0-9][A-Z0-9_-]{0,39}$/', $reference) !== 1) {
            $v->ajouterErreur('reference', 'Utilisez au plus 40 lettres, chiffres, tirets ou tirets bas.');
        }
        return $v;
    }

    private function afficherFormulaire(?array $produit, array $valeurs, array $erreurs): void
    {
        if ($erreurs !== []) {
            $this->app->response()->status(422);
        }
        $titre = $produit === null ? 'Nouveau produit' : 'Modifier le produit';
        $champs = ['category_id', 'reference', 'nom', 'description', 'prix', 'unite', 'stock', 'seuil_alerte', 'en_vente'];
        $propres = [];
        foreach ($champs as $champ) {
            $valeur = $valeurs[$champ] ?? $produit[$champ] ?? '';
            $propres[$champ] = is_scalar($valeur) ? (string) $valeur : '';
        }
        $this->afficher('gestion/produits/form', [
            'produit'   => $produit,
            'valeurs'   => $propres,
            'erreurs'   => $erreurs,
            'categories' => $this->categories->lister(),
            'unites'    => ProductModel::UNITES,
            'imageUrl'  => $this->urlImage($produit['image'] ?? null),
            'action'    => $produit === null ? '/gestion/produits' : '/gestion/produits/' . $produit['id'] . '/modifier',
            'annuler'   => $produit === null ? $this->urlRetour() : '/gestion/produits/' . $produit['id'],
            'titre'     => $titre,
        ], $titre, [
            ['Gestion', '/gestion'],
            ['Produits', $this->urlRetour()],
            [$titre, null],
        ]);
    }

    private function trouverOu404(int $id): ?array
    {
        $produit = $this->produits->trouver($id);
        if ($produit === null) {
            $this->app->notFound();
        }
        return $produit;
    }

    private function urlRetour(): string
    {
        $url = $_SESSION[self::CLE_RETOUR] ?? '';
        return is_string($url) && str_starts_with($url, '/gestion/produits') ? $url : '/gestion/produits';
    }

    private function entierFiltre(mixed $valeur): string
    {
        if (!is_scalar($valeur) || preg_match('/^\d{1,15}$/', trim((string) $valeur)) !== 1) {
            return '';
        }
        return (string) (int) $valeur;
    }

    private function estDoublonReference(PDOException $e): bool
    {
        return $e->getCode() === '23000' && str_contains($e->getMessage(), 'products.reference');
    }

    private function stockerImage(): ?string
    {
        $fichier = $_FILES['image'] ?? null;
        if ($fichier === null) {
            return null;
        }
        if (!is_array($fichier) || !is_int($fichier['error'] ?? null)) {
            throw new InvalidArgumentException('Le fichier envoyé est invalide.');
        }
        if ($fichier['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Le téléversement a échoué. Choisissez une image de 2 Mo maximum.');
        }

        $temporaire = $fichier['tmp_name'] ?? null;
        if (!is_string($temporaire) || !is_uploaded_file($temporaire)) {
            throw new InvalidArgumentException('Le fichier envoyé est invalide.');
        }
        $taille = filesize($temporaire);
        if ($taille === false || $taille > self::LIMITE_IMAGE) {
            throw new InvalidArgumentException('L’image doit peser au maximum 2 Mo.');
        }

        if (!extension_loaded('fileinfo')) {
            throw new RuntimeException('L’extension PHP fileinfo est nécessaire pour valider les images téléversées.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaire);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!is_string($mime) || !isset($extensions[$mime])) {
            throw new InvalidArgumentException('Le fichier doit être une image JPEG, PNG ou WebP valide.');
        }

        $nom = bin2hex(random_bytes(8)) . '.' . $extensions[$mime];
        $destination = $this->cheminImage($nom);
        if (!move_uploaded_file($temporaire, $destination)) {
            throw new RuntimeException('Impossible d’enregistrer l’image du produit.');
        }
        return $nom;
    }

    private function urlImage(mixed $nom): ?string
    {
        if (!is_string($nom) || preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/i', $nom) !== 1) {
            return null;
        }
        return '/uploads/produits/' . $nom;
    }

    private function supprimerFichierImage(mixed $nom): void
    {
        if (!is_string($nom) || preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/i', $nom) !== 1) {
            return;
        }
        $chemin = $this->cheminImage($nom);
        if (is_file($chemin) && !@unlink($chemin)) {
            error_log('Tsena : impossible de supprimer le fichier image ' . $nom);
        }
    }

    private function cheminImage(string $nom): string
    {
        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR
            . 'uploads' . DIRECTORY_SEPARATOR . 'produits' . DIRECTORY_SEPARATOR . $nom;
    }
}
