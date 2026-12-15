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
}
