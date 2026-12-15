<?php

declare(strict_types=1);

namespace app\api;

use flight\Engine;

/**
 * Annonce le retrait de la v1 par des en-têtes HTTP (partie 8 du TP) :
 *   Deprecation : la version est dépréciée ;
 *   Sunset      : date de retrait prévue ;
 *   Link        : adresse de remplacement en v2 (la même ressource quand elle existe).
 *
 * Posé sur le groupe /api/v1 (app/api/routes.php) et aussi sur les erreurs générales de la v1
 * (route inconnue, verbe non prévu, erreur interne), qui ne passent pas par les middlewares du groupe.
 * Rien n'est ajouté à la v2 ni aux pages web.
 */
class DeprecationMiddleware
{
	/** Date de dépréciation de la v1 (annonce) et date de retrait : à garder identiques dans docs/API.md. */
	public const DATE_DEPRECIATION = '2026-12-15';
	public const SUNSET = 'Wed, 30 Jun 2027 23:59:59 GMT';

	public function __construct(private Engine $app)
	{
	}

	public function before(array $params): void
	{
		self::ajouterEntetes($this->app);
	}

	/**
	 * @param string|null $successeur adresse de remplacement ; par défaut la même ressource en v2
	 *                               (/api/v1/commandes/3 → /api/v2/commandes/3)
	 */
	public static function ajouterEntetes(Engine $app, ?string $successeur = null): void
	{
		if ($successeur === null) {
			$chemin = parse_url($app->request()->url, PHP_URL_PATH) ?: '/api/v1';
			$successeur = '/api/v2' . substr($chemin, strlen('/api/v1'));
		}

		$reponse = $app->response();
		$reponse->header('Deprecation', 'true');
		$reponse->header('Sunset', self::SUNSET);
		$reponse->header('Link', '<' . $successeur . '>; rel="successor-version"');
	}
}
