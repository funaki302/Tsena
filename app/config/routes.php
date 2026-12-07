<?php

use app\controllers\AuthController;
use app\middlewares\CsrfMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use app\utils\Auth;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

// En-têtes de sécurité (CSP, X-Frame-Options…) sur toutes les routes, puis vérification CSRF de tout POST.
$router->group('', function (Router $router) use ($app) {

	// ── Authentification — phase 7 (A — ETU004169) ─────────────────────────────
	$router->get('/connexion', [AuthController::class, 'formConnexion']);
	$router->post('/connexion', [AuthController::class, 'connexion']);
	$router->post('/deconnexion', [AuthController::class, 'deconnexion']);

	$router->get('/inscription', [AuthController::class, 'formInscription']);
	$router->post('/inscription', [AuthController::class, 'inscription']);
	$router->get('/verifier-email/@token:[a-f0-9]{64}', [AuthController::class, 'verifierEmail']);

	$router->get('/mot-de-passe-oublie', [AuthController::class, 'formMdpOublie']);
	$router->post('/mot-de-passe-oublie', [AuthController::class, 'mdpOublie']);
	$router->get('/reinitialiser/@token:[a-f0-9]{64}', [AuthController::class, 'formReinitialiser']);
	$router->post('/reinitialiser/@token:[a-f0-9]{64}', [AuthController::class, 'reinitialiser']);

	// ── Pages PROVISOIRES : les redirections après connexion y mènent ──────────
	// TODO (B, phase 11) : remplacer '/' par l'accueil de la boutique.
	// TODO (A, phase 13) : remplacer '/gestion' par le tableau de bord (protégé par GestionMiddleware).
	$provisoire = function (string $titre, string $texte) use ($app) {
		$app->render('layout/provisoire', [
			'titre'   => $titre,
			'ariane'  => [],
			'contenu' => '<h1>' . e($titre) . '</h1><p>' . e($texte) . '</p>',
		]);
	};
	$router->get('/', function () use ($provisoire) {
		$provisoire('Accueil', 'La boutique arrive bientôt.');
	});
	$router->get('/gestion', function () use ($app, $provisoire) {
		if (!Auth::estGestionnaire()) {
			$app->redirect('/connexion');
			return;
		}
		$provisoire('Gestion', 'Le tableau de bord arrive bientôt.');
	});

}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);
