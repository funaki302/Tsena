<?php

use app\controllers\AuthController;
use app\controllers\NotificationController;
use app\controllers\ProfilController;
use app\controllers\admin\{CorbeilleController, JournalController, UserController};
use app\controllers\gestion\CustomerController;
use app\middlewares\{AdminMiddleware, AuthMiddleware, ClientMiddleware, CsrfMiddleware, GestionMiddleware, GuestMiddleware, SecurityHeadersMiddleware};
use flight\Engine;
use flight\net\Router;

/**
 * Toutes les routes passent par un groupe : une route ajoutée hors de son groupe n'est protégée par rien
 * [Besoin 2 — piège « route oubliée »]. Phase 8.2 du TO-DO — structure : A — ETU004169.
 *
 * Ordre des middlewares : en-têtes de sécurité → CSRF (tout POST) → connexion → rôle.
 *
 * @var Router $router
 * @var Engine $app
 */

// Page provisoire (mise en page provisoire) tant que la vraie page n'existe pas.
$provisoire = function (string $titre, string $texte) use ($app) {
	$app->render('layout/provisoire', [
		'titre'   => $titre,
		'ariane'  => [],
		'contenu' => '<h1>' . e($titre) . '</h1><p>' . e($texte) . '</p>',
	]);
};

$router->group('', function (Router $router) use ($provisoire) {

	// ── Boutique publique (tout le monde) : accueil, catalogue, fiche produit, panier ──────────
	// TODO (B, phases 10-11) : routes du catalogue et du panier ici ; remplacer '/' par l'accueil.
	$router->get('/', function () use ($provisoire) {
		$provisoire('Accueil', 'La boutique arrive bientôt.');
	});

	// Liens reçus par e-mail : ils doivent marcher connecté ou non.
	$router->get('/verifier-email/@token:[a-f0-9]{64}', [AuthController::class, 'verifierEmail']);

	// ── Visiteurs seulement : connexion, inscription, mot de passe oublié ─────────────────────
	$router->group('', function (Router $router) {
		$router->get('/connexion', [AuthController::class, 'formConnexion']);
		$router->post('/connexion', [AuthController::class, 'connexion']);
		$router->get('/inscription', [AuthController::class, 'formInscription']);
		$router->post('/inscription', [AuthController::class, 'inscription']);
		$router->get('/mot-de-passe-oublie', [AuthController::class, 'formMdpOublie']);
		$router->post('/mot-de-passe-oublie', [AuthController::class, 'mdpOublie']);
		$router->get('/reinitialiser/@token:[a-f0-9]{64}', [AuthController::class, 'formReinitialiser']);
		$router->post('/reinitialiser/@token:[a-f0-9]{64}', [AuthController::class, 'reinitialiser']);
	}, [GuestMiddleware::class]);

	// ── Connecté (tous rôles) : profil, notifications, déconnexion ───────────────────────────
	$router->group('', function (Router $router) use ($provisoire) {
		$router->post('/deconnexion', [AuthController::class, 'deconnexion']);

		// Profil — phase 14 (A) : une seule page ; l'utilisateur modifié est toujours Auth::id().
		$router->get('/profil', [ProfilController::class, 'index']);
		$router->post('/profil/infos', [ProfilController::class, 'modifierInfos']);
		$router->post('/profil/email', [ProfilController::class, 'modifierEmail']);
		$router->post('/profil/verification', [ProfilController::class, 'renvoyerVerification']);
		$router->post('/profil/mot-de-passe', [ProfilController::class, 'modifierMotDePasse']);
		$router->post('/profil/preferences', [ProfilController::class, 'modifierPreferences']);

		// Notifications — phase 17 (A) : toujours celles de Auth::id().
		$router->get('/notifications', [NotificationController::class, 'index']);
		$router->post('/notifications/tout-lire', [NotificationController::class, 'toutLire']);
		$router->post('/notifications/@id:[0-9]+/lue', [NotificationController::class, 'marquerLue']);

		// Client seulement
		$router->group('', function (Router $router) {
			// TODO (B, phase 12) : /commander, /mes-commandes, /mes-commandes/@id:[0-9]+, /mes-commandes/@id:[0-9]+/annuler
			//      → détail et annulation via OrderModel::trouverPourClient($id, Auth::id()) ; null → 404.
		}, [ClientMiddleware::class]);

		// Gestionnaire + admin
		$router->group('/gestion', function (Router $router) use ($provisoire) {
			// TODO (A, phase 13) : remplacer par le tableau de bord.
			$router->get('', function () use ($provisoire) {
				$provisoire('Gestion', 'Le tableau de bord arrive bientôt.');
			});
			// Clients — phase 9 (A). « nouveau » est déclaré AVANT @id, et @id n'accepte que des chiffres.
			$router->get('/clients', [CustomerController::class, 'index']);
			$router->get('/clients/nouveau', [CustomerController::class, 'creer']);
			$router->post('/clients', [CustomerController::class, 'enregistrer']);
			$router->get('/clients/@id:[0-9]+', [CustomerController::class, 'voir']);
			$router->get('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'editer']);
			$router->post('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'mettreAJour']);
			$router->post('/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'supprimer']);
			$router->post('/clients/@id:[0-9]+/restaurer', [CustomerController::class, 'restaurer']);

			// TODO (B, phases 10-12) : catégories, produits, commandes.
		}, [GestionMiddleware::class]);

		// Admin seulement
		$router->group('/admin', function (Router $router) {
			// Corbeille et journal — phase 15 (A). @onglet est vérifié par la liste blanche du contrôleur.
			$router->get('/corbeille', [CorbeilleController::class, 'index']);
			$router->post('/corbeille/@onglet:[a-z]+/@id:[0-9]+/restaurer', [CorbeilleController::class, 'restaurer']);
			$router->get('/corbeille/@onglet:[a-z]+/@id:[0-9]+/supprimer', [CorbeilleController::class, 'confirmerSuppression']);
			$router->post('/corbeille/@onglet:[a-z]+/@id:[0-9]+/supprimer', [CorbeilleController::class, 'supprimerDefinitivement']);
			$router->get('/journal', [JournalController::class, 'index']);
			// Comptes et rôles — phase 16 (A).
			$router->get('/comptes', [UserController::class, 'index']);
			$router->post('/comptes', [UserController::class, 'enregistrer']);
			$router->get('/comptes/@id:[0-9]+', [UserController::class, 'voir']);
			$router->post('/comptes/@id:[0-9]+/role', [UserController::class, 'changerRole']);
			$router->post('/comptes/@id:[0-9]+/desactiver', [UserController::class, 'desactiver']);
			$router->post('/comptes/@id:[0-9]+/reactiver', [UserController::class, 'reactiver']);
			$router->post('/comptes/@id:[0-9]+/supprimer', [UserController::class, 'supprimer']);
		}, [AdminMiddleware::class]);

	}, [AuthMiddleware::class]);

}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);
