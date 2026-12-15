<?php

declare(strict_types=1);

namespace app\api\v2;

use app\api\CorpsCommande;
use app\api\Reponse;
use app\models\AuditLogModel;
use app\models\OrderModel;
use app\services\CommandeService;
use DomainException;
use flight\Engine;
use InvalidArgumentException;

/**
 * API v2 — commandes. Mêmes modèles que la v1 et que les pages web ; seuls changent :
 *   1. l'enveloppe {"data": …, "meta": …}          4. la pagination ?page=1&limite=10
 *   2. « date_cmd » → « date_commande »             5. le filtre ?statut=livree
 *   3. le montant {valeur, devise}                  6. les erreurs {"erreur": {code, message, champs}}
 *
 * Codes d'erreur : VALIDATION et CORPS_INVALIDE (400), INTROUVABLE (404), CONFLIT (409).
 * Les erreurs générales (ROUTE_INTROUVABLE, METHODE_NON_AUTORISEE, ERREUR_INTERNE) viennent de app/config/routes.php.
 */
class CommandeControllerV2
{
	public const LIMITE_DEFAUT = 10;
	public const LIMITE_MAX = 100;

	/** Champs qu'un PUT peut renvoyer (objet v2 complet), mais pas modifier. */
	private const CHAMPS_NON_MODIFIABLES = ['id', 'numero', 'client', 'montant', 'date_commande'];

	private Reponse $reponse;

	public function __construct(private Engine $app)
	{
		$this->reponse = new Reponse($app);
	}

	/** GET /api/v2/commandes?page=1&limite=10&statut=livree */
	public function lister(): void
	{
		$query = $this->app->request()->query;
		$champs = [];
		$page = $this->entierParametre($query['page'] ?? null, 1, null, 'page', $champs);
		$limite = $this->entierParametre($query['limite'] ?? null, self::LIMITE_DEFAUT, self::LIMITE_MAX, 'limite', $champs);
		$statut = $query['statut'] ?? null;
		if ($statut !== null) {
			$champs += (new OrderModel($this->app))->valider(['statut' => $statut]);
		}
		if ($champs !== []) {
			$this->reponse->erreurV2('VALIDATION', 'Paramètres de liste invalides', 400, $champs);
			return;
		}

		$filtres = $statut === null ? [] : ['statut' => $statut];
		$modele = new OrderModel($this->app);
		$total = $modele->compter($filtres);
		$lignes = $modele->lister($filtres, 'date', 'asc', $limite, ($page - 1) * $limite);

		$this->reponse->ok([
			'data' => array_map([CommandePresenterV2::class, 'presenter'], $lignes),
			'meta' => ['page' => $page, 'limite' => $limite, 'total' => $total],
		]);
	}

	/** GET /api/v2/commandes/@id */
	public function lire(string $id): void
	{
		$commande = (new OrderModel($this->app))->trouver((int) $id);
		if ($commande === null) {
			$this->introuvable();
			return;
		}
		$this->reponse->ok(['data' => CommandePresenterV2::presenter($commande)]);
	}

	/**
	 * POST /api/v2/commandes — même corps qu'en v1 :
	 * {"client_id": 1, "lignes": [{"produit_id": 3, "quantite": 2}], "mode_reception": "retrait", "adresse_livraison": "…"}
	 * Toutes les erreurs de champ sont renvoyées ensemble dans « champs ».
	 */
	public function creer(): void
	{
		$data = $this->lireCorps();
		if ($data === null) {
			return;
		}

		// Règles de gestion partagées (partie 5) : celles du modèle, sur les champs que la création utilise.
		$champs = (new OrderModel($this->app))->valider(array_intersect_key($data, ['client_id' => true]));
		if (!isset($champs['client_id']) && !is_int($data['client_id'] ?? null)) {
			$champs['client_id'] = 'entier obligatoire';
		}
		$lignes = CorpsCommande::lignes($data['lignes'] ?? null);
		if (is_string($lignes)) {
			[$champ, $message] = explode(' : ', $lignes, 2);
			$champs[$champ] = $message;
		}
		if (!is_string($data['mode_reception'] ?? null)) {
			$champs['mode_reception'] = '« livraison » ou « retrait » attendu';
		}
		foreach (['adresse_livraison', 'jeton_envoi'] as $champ) {
			if (isset($data[$champ]) && !is_string($data[$champ])) {
				$champs[$champ] = 'texte attendu';
			}
		}
		if ($champs !== []) {
			$this->reponse->erreurV2('VALIDATION', 'Données invalides', 400, $champs);
			return;
		}

		$id = $this->executer(fn () => (new CommandeService($this->app))->passerPourClient(
			$data['client_id'],
			$lignes,
			$data['mode_reception'],
			$data['adresse_livraison'] ?? null,
			$data['jeton_envoi'] ?? null
		));
		if ($id === null) {
			return;
		}

		$this->app->response()->header('Location', "/api/v2/commandes/$id");
		$this->reponse->ok(['data' => CommandePresenterV2::presenter((new OrderModel($this->app))->trouver($id))], 201);
	}

	/** PUT /api/v2/commandes/@id — {"statut": "confirmee"} ou l'objet v2 complet (seul le statut peut changer). */
	public function modifier(string $id): void
	{
		$modele = new OrderModel($this->app);
		$commande = $modele->trouver((int) $id);
		if ($commande === null) {
			$this->introuvable();
			return;
		}
		$data = $this->lireCorps();
		if ($data === null) {
			return;
		}

		$champs = array_key_exists('statut', $data)
			? $modele->valider(['statut' => $data['statut']])
			: ['statut' => 'obligatoire'];
		$actuelle = CommandePresenterV2::presenter($commande);
		foreach (self::CHAMPS_NON_MODIFIABLES as $champ) {
			// != : l'ordre des clés de l'objet « montant » envoyé n'a pas d'importance.
			if (array_key_exists($champ, $data) && $data[$champ] != $actuelle[$champ]) {
				$champs[$champ] = 'ne peut pas être modifié (seul le statut peut changer)';
			}
		}
		if ($champs !== []) {
			$this->reponse->erreurV2('VALIDATION', 'Données invalides', 400, $champs);
			return;
		}

		$service = new CommandeService($this->app);
		$fait = $this->executer(function () use ($service, $id, $data) {
			$service->appliquerStatut((int) $id, $data['statut'], $service->idCompteApi());
			return true;
		});
		if ($fait === null) {
			return;
		}

		$this->reponse->ok(['data' => CommandePresenterV2::presenter($modele->trouver((int) $id))]);
	}

	/** DELETE /api/v2/commandes/@id — même règle qu'en v1 : seulement une commande livrée ou annulée. */
	public function supprimer(string $id): void
	{
		$modele = new OrderModel($this->app);
		$commande = $modele->trouver((int) $id);
		if ($commande === null) {
			$this->introuvable();
			return;
		}
		$refus = $modele->raisonRefusSuppression((int) $id);
		if ($refus !== null || !$modele->supprimer((int) $id)) {
			$this->reponse->erreurV2('CONFLIT', $refus ?? 'La commande a changé entre-temps. Réessayez.', 409);
			return;
		}

		(new AuditLogModel($this->app))->ajouter(
			(new CommandeService($this->app))->idCompteApi(),
			AuditLogModel::SUPPRESSION,
			'orders',
			(int) $id,
			'Commande ' . $commande['numero'] . ' supprimée par l’API REST'
		);

		$this->app->response()->status(204);
	}

	/**
	 * Paramètre d'URL entier facultatif (« 2 »), avec sa valeur par défaut et son maximum.
	 * Une valeur invalide est notée dans $champs.
	 *
	 * @param array<string, string> $champs
	 */
	private function entierParametre(mixed $valeur, int $defaut, ?int $maximum, string $nom, array &$champs): int
	{
		if ($valeur === null || $valeur === '') {
			return $defaut;
		}
		if (!is_string($valeur) || preg_match('/^[1-9]\d{0,8}$/', $valeur) !== 1 || ($maximum !== null && (int) $valeur > $maximum)) {
			$champs[$nom] = $maximum === null ? 'entier positif attendu' : "entier entre 1 et $maximum attendu";
			return $defaut;
		}
		return (int) $valeur;
	}

	private function lireCorps(): ?array
	{
		$data = CorpsCommande::decoder($this->app->request()->getBody());
		if ($data === null) {
			$this->reponse->erreurV2('CORPS_INVALIDE', 'Le corps de la requête doit être un objet JSON', 400);
		}
		return $data;
	}

	private function introuvable(): void
	{
		$this->reponse->erreurV2('INTROUVABLE', 'Commande introuvable', 404);
	}

	/** Refus du service : donnée refusée → 400 VALIDATION, état incompatible → 409 CONFLIT. */
	private function executer(callable $operation): mixed
	{
		try {
			return $operation();
		} catch (InvalidArgumentException $e) {
			$this->reponse->erreurV2('VALIDATION', $e->getMessage(), 400);
		} catch (DomainException $e) {
			$this->reponse->erreurV2('CONFLIT', $e->getMessage(), 409);
		}
		return null;
	}
}
