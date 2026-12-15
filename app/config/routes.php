<?php

use app\api\Reponse;
use app\controllers\AuthController;
use app\controllers\NotificationController;
use app\controllers\ProfilController;
use app\controllers\boutique\{CatalogueController, CommandeClientController, PanierController};
use app\controllers\admin\{CorbeilleController, JournalController, UserController};
use app\controllers\gestion\{CategoryController, CustomerController, DashboardController, OrderController, ProductController};
use app\middlewares\{AdminMiddleware, AuthMiddleware, ClientMiddleware, CsrfMiddleware, GestionMiddleware, GuestMiddleware, SecurityHeadersMiddleware};
use app\utils\MiseEnPage;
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

// Flight doit laisser notre handler afficher une page 500 sûre au lieu du détail technique.
$app->set('flight.handle_errors', true);

$app->map('notFound', static function () use ($app): void {
    (new SecurityHeadersMiddleware($app))->before([]);
    $app->response()->cache(0);

    // API (partie 3 du TP) : une URL inconnue sous /api répond en JSON, jamais en page HTML
    // (format d'erreur v1 sous /api/v1, format v2 ailleurs — /api/v9 compris).
    if (Reponse::estRequeteApi($app)) {
        (new Reponse($app))->erreurSelonVersion('ROUTE_INTROUVABLE', 'Route introuvable', 404);
        return;
    }

    $contenu = $app->view()->fetch('errors/404');
    $html = $app->view()->fetch(MiseEnPage::choisir(), [
        'titre'      => 'Page introuvable',
        'contenu'    => $contenu,
        'pleinePage' => false,
    ]);

    $response = $app->response();
    $response->cache(0);
    $response->clearBody();
    $response->status(404);
    $response->header('Content-Type', 'text/html; charset=UTF-8');
    $response->write($html)->send();
});

// API : verbe non prévu sur une route qui existe (ex. PATCH /api/v1/commandes/1) → 405 en JSON.
// Les pages web gardent le comportement de Flight (texte « Method Not Allowed »).
$app->map('methodNotFound', static function (flight\net\Route $route) use ($app): void {
    if (Reponse::estRequeteApi($app)) {
        // Flight ne retient que la dernière route trouvée : on rassemble les verbes de toutes les routes de cette adresse.
        $url = $app->request()->url;
        $methodes = [];
        foreach ($app->router()->getRoutes() as $candidate) {
            if ((clone $candidate)->matchUrl($url)) {
                array_push($methodes, ...array_diff($candidate->methods, ['OPTIONS']));
            }
        }
        $methodes = array_values(array_unique($methodes));
        $app->response()->header('Allow', implode(', ', $methodes));
        (new Reponse($app))->erreurSelonVersion('METHODE_NON_AUTORISEE', 'Méthode non autorisée sur cette route. Méthodes acceptées : ' . implode(', ', $methodes), 405);
        $app->response()->send();
        return;
    }
    $app->response()->header('Allow', implode(', ', $route->methods));
    $app->halt(405, 'Method Not Allowed. Allowed Methods are: ' . implode(', ', $route->methods));
});

$app->map('error', static function (Throwable $erreur) use ($app): void {
    (new SecurityHeadersMiddleware($app))->before([]);
    $codeIncident = strtoupper(bin2hex(random_bytes(6)));
    $entree = json_encode([
        'date'      => date(DATE_ATOM),
        'incident'  => $codeIncident,
        'classe'    => get_class($erreur),
        'message'   => $erreur->getMessage(),
        'fichier'   => $erreur->getFile(),
        'ligne'     => $erreur->getLine(),
        'trace'     => $erreur->getTraceAsString(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

    $cheminJournal = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'log' . DIRECTORY_SEPARATOR . 'errors.log';
    if ($entree === false || @file_put_contents($cheminJournal, $entree . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
        error_log(sprintf('Tsena 500 [%s]: impossible d’écrire le journal d’erreurs.', $codeIncident));
    }

    // API : même journal, mais réponse JSON sans aucun détail technique (seulement le code d'incident).
    if (Reponse::estRequeteApi($app)) {
        $app->response()->clearBody();
        (new Reponse($app))->erreurSelonVersion('ERREUR_INTERNE', 'Erreur interne. Code d’incident : ' . $codeIncident, 500);
        $app->response()->send();
        return;
    }

    $html = $app->view()->fetch('errors/500', ['code' => $codeIncident]);
    $response = $app->response();
    $response->cache(0);
    $response->clearBody();
    $response->status(500);
    $response->header('Content-Type', 'text/html; charset=UTF-8');
    $response->write($html)->send();
});

$router->group('', function (Router $router) {

	// ── Boutique publique (tout le monde) : accueil, catalogue, fiche produit, panier ──────────
	$router->get('/', [CatalogueController::class, 'accueil']);
	$router->get('/catalogue', [CatalogueController::class, 'catalogue']);
	$router->get('/produit/@id:[0-9]+', [CatalogueController::class, 'produit']);
	$router->get('/panier', [PanierController::class, 'index']);
	$router->post('/panier/ajouter', [PanierController::class, 'ajouter']);
	$router->post('/panier/modifier', [PanierController::class, 'modifier']);
	$router->post('/panier/retirer', [PanierController::class, 'retirer']);
	$router->post('/panier/vider', [PanierController::class, 'vider']);

	// Perte de connexion (niveau 3, partie 2) : app.js vérifie ici que le serveur répond AVANT d'envoyer un formulaire.
	// Réponse vide (204), jamais mise en cache, sans toucher à la session ni aux messages.
	$router->get('/ping', function () {
		\Flight::app()->response()->cache(0);
		\Flight::app()->response()->status(204);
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
	$router->group('', function (Router $router) {
		$router->post('/deconnexion', [AuthController::class, 'deconnexion']);

		// Profil — phase 14 (A) : une seule page ; l'utilisateur modifié est toujours Auth::id().
		$router->get('/profil', [ProfilController::class, 'index']);
		$router->post('/profil/infos', [ProfilController::class, 'modifierInfos']);
		$router->post('/profil/email', [ProfilController::class, 'modifierEmail']);
		$router->post('/profil/verification', [ProfilController::class, 'renvoyerVerification']);
		$router->post('/profil/email/renvoyer', [ProfilController::class, 'renvoyerConfirmationEmail']);
		$router->post('/profil/email/annuler', [ProfilController::class, 'annulerChangementEmail']);
		$router->post('/profil/mot-de-passe', [ProfilController::class, 'modifierMotDePasse']);
		$router->post('/profil/preferences', [ProfilController::class, 'modifierPreferences']);

		// Notifications — phase 17 (A) : toujours celles de Auth::id().
		$router->get('/notifications', [NotificationController::class, 'index']);
		$router->post('/notifications/tout-lire', [NotificationController::class, 'toutLire']);
		$router->post('/notifications/@id:[0-9]+/lue', [NotificationController::class, 'marquerLue']);

		// Client seulement
		$router->group('', function (Router $router) {
			$router->get('/commander', [CommandeClientController::class, 'formCommander']);
			$router->post('/commander', [CommandeClientController::class, 'commander']);
			$router->get('/mes-commandes', [CommandeClientController::class, 'mesCommandes']);
			$router->get('/mes-commandes/@id:[0-9]+', [CommandeClientController::class, 'detail']);
			$router->post('/mes-commandes/@id:[0-9]+/annuler', [CommandeClientController::class, 'annuler']);
		}, [ClientMiddleware::class]);

		// Gestionnaire + admin
		$router->group('/gestion', function (Router $router) {
			// Tableau de bord — phase 13 (A).
			$router->get('', [DashboardController::class, 'index']);
			// Clients — phase 9 (A). « nouveau » est déclaré AVANT @id, et @id n'accepte que des chiffres.
			$router->get('/clients', [CustomerController::class, 'index']);
			$router->get('/clients/nouveau', [CustomerController::class, 'creer']);
			$router->post('/clients', [CustomerController::class, 'enregistrer']);
			$router->get('/clients/@id:[0-9]+', [CustomerController::class, 'voir']);
			$router->get('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'editer']);
			$router->post('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'mettreAJour']);
			$router->post('/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'supprimer']);
			$router->post('/clients/@id:[0-9]+/restaurer', [CustomerController::class, 'restaurer']);

			// Catégories et produits — phase 10 (B).
			$router->get('/categories', [CategoryController::class, 'index']);
			$router->get('/categories/nouveau', [CategoryController::class, 'creer']);
			$router->post('/categories', [CategoryController::class, 'enregistrer']);
			$router->post('/categories/@id:[0-9]+/supprimer', [CategoryController::class, 'supprimer']);
			$router->post('/categories/@id:[0-9]+/restaurer', [CategoryController::class, 'restaurer']);
			$router->get('/categories/@id:[0-9]+/modifier', [CategoryController::class, 'editer']);
			$router->post('/categories/@id:[0-9]+/modifier', [CategoryController::class, 'mettreAJour']);

			$router->get('/produits', [ProductController::class, 'index']);
			$router->get('/produits/nouveau', [ProductController::class, 'creer']);
			$router->post('/produits', [ProductController::class, 'enregistrer']);
			$router->post('/produits/@id:[0-9]+/supprimer', [ProductController::class, 'supprimer']);
			$router->post('/produits/@id:[0-9]+/restaurer', [ProductController::class, 'restaurer']);
			$router->get('/produits/@id:[0-9]+/modifier', [ProductController::class, 'editer']);
			$router->post('/produits/@id:[0-9]+/modifier', [ProductController::class, 'mettreAJour']);
			$router->get('/produits/@id:[0-9]+', [ProductController::class, 'voir']);

			// Commandes — phase 12 (B). La création de commande téléphonique [A+B] reste hors périmètre.
			$router->get('/commandes', [OrderController::class, 'index']);
			$router->get('/commandes/@id:[0-9]+', [OrderController::class, 'voir']);
			$router->post('/commandes/@id:[0-9]+/statut', [OrderController::class, 'changerStatut']);
			$router->post('/commandes/@id:[0-9]+/annuler', [OrderController::class, 'annuler']);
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

// API REST (TP webservices) : groupes /api/v1 et /api/v2, sans jeton CSRF.
require dirname(__DIR__) . '/api/routes.php';
