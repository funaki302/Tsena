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

	/** Format d'erreur v1 : un simple message. */
	public function erreur(string $message, int $code): void
	{
		$this->app->json(['erreur' => $message], $code, true, 'utf-8', JSON_UNESCAPED_UNICODE);
	}

	/**
	 * Format d'erreur v2 : {"erreur": {"code": "VALIDATION", "message": "...", "champs": {"champ": "message"}}}.
	 * « champs » est toujours présent (objet vide s'il n'y a pas d'erreur de champ) : un client peut le lire sans test.
	 *
	 * @param array<string, string> $champs
	 */
	public function erreurV2(string $codeErreur, string $message, int $code, array $champs = []): void
	{
		$this->app->json(
			['erreur' => ['code' => $codeErreur, 'message' => $message, 'champs' => (object) $champs]],
			$code,
			true,
			'utf-8',
			JSON_UNESCAPED_UNICODE
		);
	}

	/**
	 * Erreurs générales (route inconnue, verbe non prévu, erreur interne) : format v1 sous /api/v1,
	 * format v2 partout ailleurs sous /api (v2, mais aussi une version inexistante comme /api/v9).
	 */
	public function erreurSelonVersion(string $codeErreur, string $message, int $code): void
	{
		$chemin = parse_url($this->app->request()->url, PHP_URL_PATH) ?: '/';
		if ($chemin === '/api/v1' || str_starts_with($chemin, '/api/v1/')) {
			// Ces erreurs ne passent pas par le middleware du groupe. Une route v1 inconnue n'a pas d'équivalent
			// en v2 : le lien de remplacement pointe alors vers la racine de la v2.
			DeprecationMiddleware::ajouterEntetes($this->app, $code === 404 ? '/api/v2' : null);
			$this->erreur($message, $code);
			return;
		}
		$this->erreurV2($codeErreur, $message, $code);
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
