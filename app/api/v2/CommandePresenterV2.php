<?php

declare(strict_types=1);

namespace app\api\v2;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Format d'une commande dans la version 2 de l'API.
 * Différences avec la v1 : « date_cmd » devient « date_commande », le montant devient {valeur, devise}.
 * Le modèle ne change pas : seule cette transformation diffère d'une version à l'autre.
 */
class CommandePresenterV2
{
	/**
	 * @param array<string, mixed> $c ligne renvoyée par OrderModel
	 * @return array<string, mixed>
	 */
	public static function presenter(array $c): array
	{
		return [
			'id'            => (int) $c['id'],
			'numero'        => $c['numero'],
			'client'        => trim($c['client_prenom'] . ' ' . $c['client_nom']),
			'montant'       => ['valeur' => (int) $c['total'], 'devise' => 'MGA'],
			'statut'        => $c['statut'],
			'date_commande' => self::dateLocale((string) $c['created_at']),
		];
	}

	/** La base garde les dates en UTC ; l'API donne le jour local, au format AAAA-MM-JJ. */
	private static function dateLocale(string $utc): string
	{
		return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
			->setTimezone(new DateTimeZone(date_default_timezone_get()))
			->format('Y-m-d');
	}
}
