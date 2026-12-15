<?php

/**
 * Routes de l'API REST (TP webservices).
 *
 * Elles sont volontairement hors du groupe des pages web : pas de jeton CSRF ni de session à fournir.
 * Les contrôleurs d'API appellent les mêmes modèles que les pages web ; seule la sortie change (JSON).
 *
 * Chargé à la fin de app/config/routes.php.
 *
 * @var flight\net\Router $router
 */

use app\api\DeprecationMiddleware;
use app\api\v1\CommandeControllerV1;
use app\api\v2\CommandeControllerV2;
use flight\net\Router;

$router->group('/api/v1', function (Router $router) {
	$router->get('/commandes', [CommandeControllerV1::class, 'lister']);
	$router->get('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
	$router->post('/commandes', [CommandeControllerV1::class, 'creer']);
	$router->put('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
	$router->delete('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
}, [DeprecationMiddleware::class]); // v1 dépréciée : en-têtes Deprecation, Sunset et Link (partie 8)

$router->group('/api/v2', function (Router $router) {
	$router->get('/commandes', [CommandeControllerV2::class, 'lister']);
	$router->get('/commandes/@id:[0-9]+', [CommandeControllerV2::class, 'lire']);
	$router->post('/commandes', [CommandeControllerV2::class, 'creer']);
	$router->put('/commandes/@id:[0-9]+', [CommandeControllerV2::class, 'modifier']);
	$router->delete('/commandes/@id:[0-9]+', [CommandeControllerV2::class, 'supprimer']);
});
