<?php

declare(strict_types=1);

namespace app\controllers\boutique;

use app\controllers\BaseController;
use app\models\CustomerModel;
use app\models\OrderModel;
use app\models\ProductModel;
use app\services\CommandeService;
use app\utils\Auth;
use app\utils\Flash;
use app\utils\Pagination;
use app\utils\Panier;
use DomainException;
use InvalidArgumentException;
use OverflowException;
use RuntimeException;
use flight\Engine;

/**
 * Commandes côté client.
 *
 * Phase 12.2 du TO-DO — responsable : B — ETU004250
 */
class CommandeClientController extends BaseController
{
    private CustomerModel $clients;
    private OrderModel $commandes;
    private ProductModel $produits;
    private CommandeService $service;

    public function __construct(Engine $app)
    {
        parent::__construct($app);
        $this->clients = new CustomerModel($app);
        $this->commandes = new OrderModel($app);
        $this->produits = new ProductModel($app);
        $this->service = new CommandeService($app);
    }

    /** GET /commander */
    public function formCommander(): void
    {
        if (!$this->emailVerifie()) {
            return;
        }
        $this->afficherFormulaire(bin2hex(random_bytes(32)), [], '', true);
    }

    /** POST /commander */
    public function commander(): void
    {
        if (!$this->emailVerifie()) {
            return;
        }
        $userId = Auth::id();
        $customerId = Auth::customerId();
        if ($userId === null || $customerId === null) {
            Flash::ajouter('erreur', 'Votre fiche client liée au compte est indisponible. Contactez le magasin.');
            $this->app->redirect('/panier');
            return;
        }

        $donnees = $this->donneesPost();
        $mode = $this->champ('mode_reception');
        $adresse = $this->champ('adresse');
        $jeton = $this->champ('jeton_envoi');
        if (!in_array($mode, ['livraison', 'retrait'], true)) {
            $this->afficherFormulaire($jeton, $donnees, 'Choisissez un mode de réception valide.', false);
            return;
        }
        if ($mode === 'livraison' && trim($adresse) === '') {
            $this->afficherFormulaire($jeton, $donnees, 'Une adresse est obligatoire pour une livraison.', false);
            return;
        }
        if ($adresse !== '' && mb_strlen(trim($adresse)) > 300) {
            $this->afficherFormulaire($jeton, $donnees, 'L’adresse ne peut pas dépasser 300 caractères.', false);
            return;
        }
        if (preg_match('/^[a-f0-9]{64}$/', $jeton) !== 1) {
            $this->afficherFormulaire(bin2hex(random_bytes(32)), $donnees, 'Le formulaire a expiré. Vérifiez les informations puis réessayez.', false);
            return;
        }

        try {
            $id = $this->service->passer(
                $customerId,
                $userId,
                Panier::contenu(),
                $mode,
                $mode === 'livraison' ? trim($adresse) : null,
                $jeton
            );
        } catch (DomainException | InvalidArgumentException $e) {
            $this->afficherFormulaire($jeton, $donnees, $e->getMessage(), false);
            return;
        }

        Panier::vider();
        $commande = $this->commandes->trouverPourClient($id, $userId);
        if ($commande === null) {
            throw new RuntimeException('La commande créée ne peut pas être retrouvée pour son propriétaire.');
        }
        Flash::ajouter('succes', 'Merci ! Votre commande ' . $commande['numero'] . ' est enregistrée.');
        $this->app->redirect('/mes-commandes/' . $id);
    }

    /** GET /mes-commandes */
    public function mesCommandes(): void
    {
        $customerId = Auth::customerId();
        if ($customerId === null) {
            Flash::ajouter('erreur', 'Votre fiche client liée au compte est indisponible. Contactez le magasin.');
            $this->app->redirect('/');
            return;
        }

        $get = $this->app->request()->query;
        $statut = is_string($get['statut'] ?? null) ? $get['statut'] : '';
        $statutsFiltres = ['en_cours', 'livree', 'annulee', ...OrderModel::STATUTS];
        if (!in_array($statut, $statutsFiltres, true)) {
            $statut = '';
        }
        $filtres = ['statut' => $statut];
        $page = filter_var($get['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $pagination = new Pagination(
            $this->commandes->compter($filtres, $customerId),
            $page,
            $this->configurationEntiere('par_page')
        );
        $liste = $this->commandes->lister(
            $filtres,
            'date',
            'desc',
            $pagination->parPage(),
            $pagination->offset(),
            $customerId
        );
        $query = $statut === '' ? [] : ['statut' => $statut];

        $this->afficher('boutique/mes_commandes', [
            'commandes'  => $liste,
            'statut'     => $statut,
            'query'      => $query,
            'pagination' => $pagination,
        ], 'Mes commandes', [['Accueil', '/'], ['Mes commandes', null]]);
    }

    /** GET /mes-commandes/@id */
    public function detail(string $id): void
    {
        $userId = Auth::id();
        $commande = $userId === null ? null : $this->commandes->trouverPourClient((int) $id, $userId);
        if ($commande === null) {
            $this->app->notFound();
            return;
        }

        $historique = $this->commandes->historique((int) $commande['id']);
        $historiqueParStatut = [];
        foreach ($historique as $evenement) {
            $historiqueParStatut[$evenement['nouveau_statut']] = $evenement;
        }
        $etapes = [];
        foreach (['en_attente', 'confirmee', 'en_preparation', 'prete', 'livree'] as $statut) {
            $evenement = $historiqueParStatut[$statut] ?? null;
            $etapes[] = [
                'statut' => $statut,
                'libelle' => OrderModel::LIBELLES_STATUTS[$statut],
                'date' => $evenement === null ? null : date_fr((string) $evenement['created_at'], true),
                'auteur' => $evenement === null ? null : trim($evenement['auteur_prenom'] . ' ' . $evenement['auteur_nom']),
                'actif' => $evenement !== null,
                'courant' => $statut === $commande['statut'],
            ];
        }

        $this->afficher('boutique/commande', [
            'commande'      => $commande,
            'lignes'         => $this->commandes->lignes((int) $commande['id']),
            'historique'     => $historique,
            'etapes'         => $etapes,
            'peut_annuler'   => $commande['statut'] === 'en_attente',
            'statut_libelle' => OrderModel::LIBELLES_STATUTS[$commande['statut']] ?? $commande['statut'],
        ], 'Commande ' . $commande['numero'], [['Accueil', '/'], ['Mes commandes', '/mes-commandes'], [$commande['numero'], null]]);
    }

    /** POST /mes-commandes/@id/annuler */
    public function annuler(string $id): void
    {
        $userId = Auth::id();
        $commande = $userId === null ? null : $this->commandes->trouverPourClient((int) $id, $userId);
        if ($commande === null) {
            $this->app->notFound();
            return;
        }
        if ($commande['statut'] !== 'en_attente') {
            Flash::ajouter('erreur', 'Seules les commandes en attente peuvent être annulées par le client.');
            $this->app->redirect('/mes-commandes/' . (int) $id);
            return;
        }

        try {
            $this->service->annuler((int) $id, (int) $userId, null);
            Flash::ajouter('succes', 'Votre commande ' . $commande['numero'] . ' a été annulée.');
        } catch (DomainException | InvalidArgumentException $e) {
            Flash::ajouter('erreur', $e->getMessage());
        }
        $this->app->redirect('/mes-commandes/' . (int) $id);
    }

    /**
     * Prépare le formulaire et revérifie le panier lors de son affichage initial.
     *
     * @param array<string, mixed> $ancienne
     */
    /**
     * Niveau 3, étape 2 (A — ETU004169) : la VALIDATION d'une commande exige une adresse e-mail vérifiée
     * (c'est à cette adresse que partent les suivis de commande). Catalogue, panier et profil restent libres.
     * Sinon : retour au panier (conservé) avec un bouton pour renvoyer le lien.
     */
    private function emailVerifie(): bool
    {
        $utilisateur = Auth::utilisateur();
        if ($utilisateur === null || $utilisateur['email_verifie_at'] !== null) {
            return true;
        }
        Flash::ajouter(
            'alerte',
            'Confirmez votre adresse e-mail ' . $utilisateur['email'] . ' avant de valider une commande : cliquez sur le lien reçu par e-mail. Votre panier est conservé.',
            ['url' => '/profil/verification', 'libelle' => 'Renvoyer le lien']
        );
        $this->app->redirect('/panier');
        return false;
    }

    private function afficherFormulaire(string $jeton, array $ancienne, string $erreur, bool $verifierPanier): void
    {
        $customerId = Auth::customerId();
        if ($customerId === null) {
            Flash::ajouter('erreur', 'Votre fiche client liée au compte est indisponible. Contactez le magasin.');
            $this->app->redirect('/panier');
            return;
        }
        $client = $this->clients->trouver($customerId);
        if ($client === null) {
            Flash::ajouter('erreur', 'Votre fiche client est introuvable. Contactez le magasin.');
            $this->app->redirect('/panier');
            return;
        }

        $contenu = Panier::contenu();
        if ($verifierPanier && $contenu === []) {
            Flash::ajouter('info', 'Votre panier est vide. Ajoutez des produits avant de commander.');
            $this->app->redirect('/panier');
            return;
        }

        $parId = [];
        foreach ($this->produits->trouverPourPanier(array_keys($contenu)) as $produit) {
            $parId[(int) $produit['id']] = $produit;
        }
        $lignes = [];
        $sousTotal = 0;
        foreach ($contenu as $id => $quantite) {
            $produit = $parId[$id] ?? null;
            if ($produit === null || $produit['deleted_at'] !== null || (int) $produit['en_vente'] !== 1
                || (int) $produit['stock'] < $quantite) {
                if ($verifierPanier) {
                    Flash::ajouter('alerte', 'Le panier a changé (produit indisponible ou stock insuffisant). Vérifiez-le avant de commander.');
                    $this->app->redirect('/panier');
                    return;
                }
                continue;
            }
            $prix = (int) $produit['prix'];
            $ligneTotal = $this->multiplierMontant($prix, $quantite);
            $sousTotal = $this->additionnerMontant($sousTotal, $ligneTotal);
            $produit['quantite'] = $quantite;
            $produit['sous_total'] = $ligneTotal;
            $lignes[] = $produit;
        }

        $minimum = $this->configurationEntiere('commande_minimum', true);
        if ($verifierPanier && $sousTotal < $minimum) {
            Flash::ajouter('erreur', 'Le minimum de commande est de ' . montant($minimum) . '.');
            $this->app->redirect('/panier');
            return;
        }

        $mode = is_string($ancienne['mode_reception'] ?? null)
            && in_array($ancienne['mode_reception'], ['livraison', 'retrait'], true)
            ? $ancienne['mode_reception']
            : 'livraison';
        $adresseParDefaut = implode(', ', array_values(array_filter([
            trim((string) ($client['adresse_livraison'] ?? '')),
            trim((string) ($client['quartier'] ?? '')),
            trim((string) ($client['ville'] ?? '')),
        ], static fn (string $valeur): bool => $valeur !== '')));
        $adresse = is_string($ancienne['adresse'] ?? null) ? trim($ancienne['adresse']) : $adresseParDefaut;
        $tarifLivraison = $this->configurationEntiere('frais_livraison', true);
        $frais = $mode === 'livraison' ? $tarifLivraison : 0;

        $this->afficher('boutique/commander', [
            'lignes'          => $lignes,
            'sous_total'      => $sousTotal,
            'frais_livraison' => $frais,
            'tarif_livraison' => $tarifLivraison,
            'total_livraison' => $this->additionnerMontant($sousTotal, $tarifLivraison),
            'total'           => $this->additionnerMontant($sousTotal, $frais),
            'minimum'         => $minimum,
            'mode_reception'  => $mode,
            'adresse'         => $adresse,
            'jeton_envoi'     => $jeton,
            'erreur'          => $erreur,
        ], 'Valider ma commande', [['Accueil', '/'], ['Panier', '/panier'], ['Valider ma commande', null]]);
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
            throw new OverflowException('Le montant de la commande dépasse la limite autorisée.');
        }
        return $prix * $quantite;
    }

    private function additionnerMontant(int $a, int $b): int
    {
        if ($b < 0 || $a > PHP_INT_MAX - $b) {
            throw new OverflowException('Le montant de la commande dépasse la limite autorisée.');
        }
        return $a + $b;
    }
}
