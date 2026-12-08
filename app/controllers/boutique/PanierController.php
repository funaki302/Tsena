<?php

declare(strict_types=1);

namespace app\controllers\boutique;

use app\controllers\BaseController;
use app\models\ProductModel;
use app\utils\Flash;
use app\utils\Panier;
use flight\Engine;
use OverflowException;
use RuntimeException;

/**
 * Panier (en session).
 *
 * Phase 11.2 du TO-DO — responsable : B — ETU004250
 */
class PanierController extends BaseController
{
    private ProductModel $produits;

    public function __construct(Engine $app)
    {
        parent::__construct($app);
        $this->produits = new ProductModel($app);
    }

    /** GET /panier */
    public function index(): void
    {
        $contenu = Panier::contenu();
        $parId = [];
        foreach ($this->produits->trouverPourPanier(array_keys($contenu)) as $produit) {
            $parId[(int) $produit['id']] = $produit;
        }

        $lignes = [];
        $sousTotal = 0;
        foreach ($contenu as $id => $quantite) {
            $produit = $parId[$id] ?? null;
            if ($produit === null || $produit['deleted_at'] !== null || (int) $produit['en_vente'] !== 1) {
                Panier::retirer($id);
                Flash::ajouter('alerte', $produit === null
                    ? 'Un produit de votre panier n’existe plus et a été retiré.'
                    : '« ' . $produit['nom'] . ' » n’est plus en vente et a été retiré du panier.');
                continue;
            }

            $stock = (int) $produit['stock'];
            if ($stock < 1) {
                Panier::retirer($id);
                Flash::ajouter('alerte', '« ' . $produit['nom'] . ' » est en rupture de stock et a été retiré du panier.');
                continue;
            }
            if ($quantite > $stock) {
                $quantite = $stock;
                Panier::modifier($id, $quantite);
                Flash::ajouter('alerte', 'Quantité ajustée : il ne reste que ' . $stock . ' « '
                    . $produit['nom'] . ' » en stock. Votre panier a été mis à jour.');
            }

            $prix = (int) $produit['prix'];
            $ligneTotal = $this->multiplierMontant($prix, $quantite);
            $sousTotal = $this->additionnerMontant($sousTotal, $ligneTotal);
            $produit['quantite'] = $quantite;
            $produit['sous_total'] = $ligneTotal;
            $produit['image_url'] = $this->urlImage($produit['image'] ?? null);
            $lignes[] = $produit;
        }

        $fraisLivraison = $this->configurationEntiere('frais_livraison', true);
        $minimumCommande = $this->configurationEntiere('commande_minimum');
        $maxParLigne = $this->configurationEntiere('quantite_max_par_ligne');
        $this->afficher('boutique/panier', [
            'lignes'            => $lignes,
            'nb_articles'       => Panier::nbArticles(),
            'sous_total'        => $sousTotal,
            'frais_livraison'   => $fraisLivraison,
            'total_estime'      => $this->additionnerMontant($sousTotal, $fraisLivraison),
            'minimum_commande'  => $minimumCommande,
            'commande_possible' => $sousTotal >= $minimumCommande,
            'reste_minimum'     => max(0, $minimumCommande - $sousTotal),
            'max_par_ligne'     => $maxParLigne,
        ], 'Mon panier', [['Accueil', '/'], ['Panier', null]]);
    }

    /** POST /panier/ajouter */
    public function ajouter(): void
    {
        $id = $this->entierPost($this->champ('product_id'), false);
        $quantite = $this->entierPost($this->champ('quantite'), false);
        if ($id === null || $quantite === null || $quantite < 1) {
            Flash::ajouter('erreur', 'Le produit et une quantité positive sont requis.');
            $this->app->redirect('/catalogue');
            return;
        }

        $produit = $this->produits->trouverCatalogue($id);
        if ($produit === null) {
            Flash::ajouter('erreur', 'Ce produit n’est plus disponible à la vente.');
            $this->app->redirect('/catalogue');
            return;
        }

        $contenu = Panier::contenu();
        $dejaDansPanier = $contenu[$id] ?? 0;
        $maximum = $this->configurationEntiere('quantite_max_par_ligne');
        $stock = (int) $produit['stock'];
        if ($quantite > $maximum || $quantite > $stock || $dejaDansPanier > $maximum - $quantite
            || $dejaDansPanier > $stock - $quantite) {
            Flash::ajouter('erreur', 'La quantité demandée dépasse le stock disponible ou la limite de '
                . $maximum . ' par produit.');
            $this->app->redirect('/panier');
            return;
        }

        Panier::ajouter($id, $quantite);
        Flash::ajouter('succes', $produit['nom'] . ' × ' . $quantite . ' ajouté au panier.');
        $this->app->redirect('/panier');
    }

    /** POST /panier/modifier */
    public function modifier(): void
    {
        $id = $this->entierPost($this->champ('product_id'), false);
        $variation = $this->champ('variation');
        if ($id === null || !in_array($variation, ['-1', '1'], true)) {
            Flash::ajouter('erreur', 'Identifiant ou action de quantité invalide.');
            $this->app->redirect('/panier');
            return;
        }

        $contenu = Panier::contenu();
        if (!array_key_exists($id, $contenu)) {
            Flash::ajouter('erreur', 'Cet article ne se trouve pas dans votre panier.');
            $this->app->redirect('/panier');
            return;
        }

        $produit = $this->produits->trouverCatalogue($id);
        if ($produit === null) {
            Panier::retirer($id);
            Flash::ajouter('alerte', 'Cet article n’est plus disponible et a été retiré du panier.');
            $this->app->redirect('/panier');
            return;
        }

        $maximum = $this->configurationEntiere('quantite_max_par_ligne');
        $quantiteActuelle = $contenu[$id];
        if ($variation === '1'
            && ($quantiteActuelle >= $maximum || $quantiteActuelle >= (int) $produit['stock'])) {
            Flash::ajouter('erreur', 'La quantité demandée dépasse le stock disponible ou la limite de '
                . $maximum . ' par produit.');
            $this->app->redirect('/panier');
            return;
        }

        $quantite = $quantiteActuelle + (int) $variation;
        Panier::modifier($id, $quantite);
        Flash::ajouter('succes', $quantite === 0
            ? 'L’article a été retiré du panier.'
            : 'Quantité mise à jour : ' . $quantite . '.');
        $this->app->redirect('/panier');
    }

    /** POST /panier/retirer */
    public function retirer(): void
    {
        $id = $this->entierPost($this->champ('product_id'), false);
        if ($id === null) {
            Flash::ajouter('erreur', 'Identifiant de produit invalide.');
            $this->app->redirect('/panier');
            return;
        }
        Panier::retirer($id);
        Flash::ajouter('info', 'L’article a été retiré du panier.');
        $this->app->redirect('/panier');
    }

    /** POST /panier/vider */
    public function vider(): void
    {
        Panier::vider();
        Flash::ajouter('info', 'Votre panier a été vidé.');
        $this->app->redirect('/panier');
    }

    private function entierPost(string $valeur, bool $zeroAutorise): ?int
    {
        if (preg_match('/^\d{1,15}$/', $valeur) !== 1) {
            return null;
        }
        $minimum = $zeroAutorise ? 0 : 1;
        $entier = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum]]);
        return $entier === false ? null : $entier;
    }

    private function configurationEntiere(string $cle, bool $zeroAutorise = false): int
    {
        $valeur = $this->config($cle);
        $minimum = $zeroAutorise ? 0 : 1;
        if (!is_int($valeur) || $valeur < $minimum) {
            throw new RuntimeException('Configuration invalide : ' . $cle);
        }
        return $valeur;
    }

    private function multiplierMontant(int $prix, int $quantite): int
    {
        if ($prix < 0 || $quantite < 0 || ($quantite > 0 && $prix > intdiv(PHP_INT_MAX, $quantite))) {
            throw new OverflowException('Le montant du panier dépasse la limite autorisée.');
        }
        return $prix * $quantite;
    }

    private function additionnerMontant(int $a, int $b): int
    {
        if ($b < 0 || $a > PHP_INT_MAX - $b) {
            throw new OverflowException('Le montant du panier dépasse la limite autorisée.');
        }
        return $a + $b;
    }

    private function urlImage(mixed $nom): ?string
    {
        if (!is_string($nom) || preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/i', $nom) !== 1) {
            return null;
        }
        $chemin = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR
            . 'uploads' . DIRECTORY_SEPARATOR . 'produits' . DIRECTORY_SEPARATOR . $nom;
        return is_file($chemin) ? '/uploads/produits/' . $nom : null;
    }
}
