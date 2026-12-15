<?php

declare(strict_types=1);

namespace app\api\v1;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Format d'une commande dans la version 1 de l'API.
 *
 * Le modèle renvoie beaucoup de colonnes (e-mail et téléphone du client, jeton d'envoi…).
 * La v1 n'en expose que quelques-unes, toujours avec les mêmes noms et les mêmes types.
 * Ce format ne doit plus changer : les clients de la v1 en dépendent.
 */
class CommandePresenterV1
{
	/**
	 * @param array<string, mixed> $c ligne renvoyée par OrderModel
	 * @return array{id: int, numero: string|null, client: string, montant: int, statut: string, date_cmd: string}
	 */
	public static function presenter(array $c): array
	{
		return [
			'id'       => (int) $c['id'],
			'numero'   => $c['numero'],
			'client'   => trim($c['client_prenom'] . ' ' . $c['client_nom']),
			'montant'  => (int) $c['total'],
			'statut'   => $c['statut'],
			'date_cmd' => self::dateLocale((string) $c['created_at']),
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
