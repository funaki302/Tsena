<?php

declare(strict_types=1);

namespace app\api\v1;

use app\models\OrderModel;
use flight\Engine;

/**
 * API v1 — commandes. Aucun SQL ici : tout passe par OrderModel, comme les pages web.
 */
class CommandeControllerV1
{
	public function __construct(private Engine $app)
	{
	}

	/** GET /api/v1/commandes — toutes les commandes, sans pagination (format v1). */
	public function lister(): void
	{
		$modele = new OrderModel($this->app);
		$total = $modele->compter([]);
		$lignes = $total === 0 ? [] : $modele->lister([], 'date', 'asc', $total, 0);

		$this->app->json(array_map([CommandePresenterV1::class, 'presenter'], $lignes), 200, true, 'utf-8', JSON_UNESCAPED_UNICODE);
	}

	/** GET /api/v1/commandes/@id — une commande. */
	public function lire(string $id): void
	{
		$commande = (new OrderModel($this->app))->trouver((int) $id);
		if ($commande === null) {
			$this->app->notFound(); // réponse 404 en JSON : partie 3
			return;
		}

		$this->app->json(CommandePresenterV1::presenter($commande), 200, true, 'utf-8', JSON_UNESCAPED_UNICODE);
	}
}
