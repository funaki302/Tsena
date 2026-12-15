<?php

declare(strict_types=1);

namespace app\api;

use flight\Engine;

/**
 * Aide aux réponses JSON de l'API (partie 3 du TP).
*/
final class Reponse
{
	public function __construct(private Engine $app)
	{
	}

	public function ok(mixed $data, int $code = 200): void
	{
		$this->app->json($data, $code, true, 'utf-8', JSON_UNESCAPED_UNICODE);
	}

	public function erreur(string $message, int $code): void
	{
		$this->app->json(['erreur' => $message], $code, true, 'utf-8', JSON_UNESCAPED_UNICODE);
	}

	/**
	 * Vrai si la requête vise l'API (/api ou /api/...) : les erreurs 404, 405 et 500 répondent alors en JSON.
	 * parse_url() retire la query string, comme dans les vues (layout/menu.php).
	 */
	public static function estRequeteApi(Engine $app): bool
	{
		$chemin = parse_url($app->request()->url, PHP_URL_PATH) ?: '/';
		return $chemin === '/api' || str_starts_with($chemin, '/api/');
	}
}
