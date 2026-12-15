<?php

declare(strict_types=1);

namespace app\api\v1;

use app\api\Reponse;
use app\models\AuditLogModel;
use app\models\OrderModel;
use app\services\CommandeService;
use DomainException;
use flight\Engine;
use InvalidArgumentException;

/**
 * API v1 — commandes. Aucun SQL ici : tout passe par OrderModel et CommandeService, comme les pages web.
 *
 * Codes d'erreur :
 *   400 : corps JSON absent ou invalide, donnée refusée (client inconnu, statut inconnu, panier vide…)
 *   404 : commande introuvable
 *   409 : demande valide mais impossible dans l'état actuel (stock insuffisant, transition interdite,
 *         suppression d'une commande en cours)
 */
class CommandeControllerV1
{
	/** Champs du format v1 qu'un PUT peut renvoyer, mais pas modifier (le montant est calculé par le serveur). */
	private const CHAMPS_NON_MODIFIABLES = ['id', 'numero', 'client', 'montant', 'date_cmd'];

	private Reponse $reponse;

	public function __construct(private Engine $app)
	{
		$this->reponse = new Reponse($app);
	}

	/** GET /api/v1/commandes — toutes les commandes, sans pagination (format v1). */
	public function lister(): void
	{
		$modele = new OrderModel($this->app);
		$total = $modele->compter([]);
		$lignes = $total === 0 ? [] : $modele->lister([], 'date', 'asc', $total, 0);

		$this->reponse->ok(array_map([CommandePresenterV1::class, 'presenter'], $lignes));
	}

	/** GET /api/v1/commandes/@id — une commande. */
	public function lire(string $id): void
	{
		$commande = (new OrderModel($this->app))->trouver((int) $id);
		if ($commande === null) {
			$this->reponse->erreur('Commande introuvable', 404);
			return;
		}

		$this->reponse->ok(CommandePresenterV1::presenter($commande));
	}

	/**
	 * POST /api/v1/commandes — crée une commande.
	 * Corps : {"client_id": 1, "lignes": [{"produit_id": 3, "quantite": 2}], "mode_reception": "retrait",
	 *          "adresse_livraison": "…" (si livraison), "jeton_envoi": "…" (facultatif, 64 caractères hexadécimaux)}
	 * Le montant n'est pas envoyé : le serveur le calcule avec les prix du jour.
	 */
	public function creer(): void
	{
		$data = $this->lireCorps();
		if ($data === null) {
			return;
		}

		if ($this->repondreSiInvalide($data)) {
			return;
		}
		if (!isset($data['client_id']) || !is_int($data['client_id'])) {
			$this->reponse->erreur('client_id : entier obligatoire', 400);
			return;
		}
		$lignes = $this->lignesDuCorps($data['lignes'] ?? null);
		if (is_string($lignes)) {
			$this->reponse->erreur($lignes, 400);
			return;
		}
		if (!isset($data['mode_reception']) || !is_string($data['mode_reception'])) {
			$this->reponse->erreur('mode_reception : « livraison » ou « retrait » attendu', 400);
			return;
		}
		$adresse = $data['adresse_livraison'] ?? null;
		$jeton = $data['jeton_envoi'] ?? null;
		if (($adresse !== null && !is_string($adresse)) || ($jeton !== null && !is_string($jeton))) {
			$this->reponse->erreur('adresse_livraison et jeton_envoi : texte attendu', 400);
			return;
		}

		$id = $this->executer(fn () => (new CommandeService($this->app))
			->passerPourClient($data['client_id'], $lignes, $data['mode_reception'], $adresse, $jeton));
		if ($id === null) {
			return;
		}

		$this->app->response()->header('Location', "/api/v1/commandes/$id");
		$this->reponse->ok(CommandePresenterV1::presenter((new OrderModel($this->app))->trouver($id)), 201);
	}

	/**
	 * PUT /api/v1/commandes/@id — change le statut d'une commande.
	 * Corps : l'objet au format v1 (seul « statut » est pris en compte) ou simplement {"statut": "confirmee"}.
	 * Les autres champs ne sont pas modifiables : s'ils sont envoyés avec une autre valeur, la demande est refusée.
	 */
	public function modifier(string $id): void
	{
		$modele = new OrderModel($this->app);
		$commande = $modele->trouver((int) $id);
		if ($commande === null) {
			$this->reponse->erreur('Commande introuvable', 404);
			return;
		}
		$data = $this->lireCorps();
		if ($data === null) {
			return;
		}

		if ($this->repondreSiInvalide($data)) {
			return;
		}
		if (!isset($data['statut']) || !is_string($data['statut'])) {
			$this->reponse->erreur('statut : obligatoire', 400);
			return;
		}
		$actuelle = CommandePresenterV1::presenter($commande);
		foreach (self::CHAMPS_NON_MODIFIABLES as $champ) {
			if (array_key_exists($champ, $data) && $data[$champ] !== $actuelle[$champ]) {
				$this->reponse->erreur("$champ : ne peut pas être modifié (seul le statut peut changer)", 400);
				return;
			}
		}

		$service = new CommandeService($this->app);
		$fait = $this->executer(function () use ($service, $id, $data) {
			$service->appliquerStatut((int) $id, $data['statut'], $service->idCompteApi());
			return true;
		});
		if ($fait === null) {
			return;
		}

		$this->reponse->ok(CommandePresenterV1::presenter($modele->trouver((int) $id)));
	}

	/**
	 * DELETE /api/v1/commandes/@id — suppression logique d'une commande livrée ou annulée.
	 * Une commande en cours garde du stock : il faut d'abord la passer au statut « annulee » (PUT).
	 */
	public function supprimer(string $id): void
	{
		$modele = new OrderModel($this->app);
		$commande = $modele->trouver((int) $id);
		if ($commande === null) {
			$this->reponse->erreur('Commande introuvable', 404);
			return;
		}
		$refus = $modele->raisonRefusSuppression((int) $id);
		if ($refus !== null || !$modele->supprimer((int) $id)) {
			$this->reponse->erreur($refus ?? 'La commande a changé entre-temps. Réessayez.', 409);
			return;
		}

		$service = new CommandeService($this->app);
		(new AuditLogModel($this->app))->ajouter(
			$service->idCompteApi(),
			AuditLogModel::SUPPRESSION,
			'orders',
			(int) $id,
			'Commande ' . $commande['numero'] . ' supprimée par l’API REST'
		);

		$this->app->response()->status(204); // aucun corps avec un 204
	}

	/**
	 * Validation partagée du modèle (partie 5) : OrderModel::valider() ne contrôle que les champs
	 * présents (le POST calcule montant/statut/date côté serveur, le PUT ne modifie que le statut) ;
	 * les champs obligatoires du contrat sont vérifiés ensuite, dans chaque méthode.
	 * Format v1 imposé : UN seul message « champ : message ».
	 * Retourne true si une réponse 400 a été envoyée.
	 */
	private function repondreSiInvalide(array $data): bool
	{
		$erreurs = (new OrderModel($this->app))->valider($data);
		if ($erreurs === []) {
			return false;
		}
		$champ = array_key_first($erreurs);
		$this->reponse->erreur($champ . ' : ' . $erreurs[$champ], 400);
		return true;
	}

	/** Corps JSON décodé en tableau, ou null après avoir répondu 400. */
	private function lireCorps(): ?array
	{
		$data = json_decode($this->app->request()->getBody(), true);
		if (!is_array($data) || array_is_list($data) && $data !== []) {
			$this->reponse->erreur('Corps JSON invalide', 400);
			return null;
		}
		return $data;
	}

	/**
	 * [{"produit_id": 3, "quantite": 2}, …] → [3 => 2, …], ou un message d'erreur.
	 *
	 * @return array<int, int>|string
	 */
	private function lignesDuCorps(mixed $lignes): array|string
	{
		if (!is_array($lignes) || $lignes === [] || !array_is_list($lignes)) {
			return 'lignes : liste non vide attendue, par exemple [{"produit_id": 1, "quantite": 2}]';
		}
		$resultat = [];
		foreach ($lignes as $i => $ligne) {
			if (!is_array($ligne) || !is_int($ligne['produit_id'] ?? null) || !is_int($ligne['quantite'] ?? null)) {
				return "lignes[$i] : produit_id et quantite entiers obligatoires";
			}
			if (isset($resultat[$ligne['produit_id']])) {
				return "lignes[$i] : le produit {$ligne['produit_id']} est déjà dans la commande";
			}
			$resultat[$ligne['produit_id']] = $ligne['quantite'];
		}
		return $resultat;
	}

	/**
	 * Lance une opération du service et traduit ses refus en codes HTTP.
	 * Renvoie le résultat, ou null après avoir répondu (400 donnée refusée, 409 état incompatible).
	 * Les autres erreurs remontent jusqu'au gestionnaire 500 (JSON, sans détail technique).
	 */
	private function executer(callable $operation): mixed
	{
		try {
			return $operation();
		} catch (InvalidArgumentException $e) {
			$this->reponse->erreur($e->getMessage(), 400);
		} catch (DomainException $e) {
			$this->reponse->erreur($e->getMessage(), 409);
		}
		return null;
	}
}
