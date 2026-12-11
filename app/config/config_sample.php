<?php

/**********************************************
 *      FlightPHP Skeleton Sample Config      *
 **********************************************
 *
 * Copy this file to config.php and update values as needed.
 * All settings are required unless marked as optional.
 *
 * Example:
 *   cp app/config/config_sample.php app/config/config.php
 *
 * This file is NOT tracked by git. Store sensitive credentials here.
 **********************************************/

/**********************************************
 *         Application Environment            *
 **********************************************/
// Fuseau horaire de Madagascar (UTC+3). Attention : SQLite enregistre CURRENT_TIMESTAMP en UTC,
// la conversion se fait à l'affichage (helper date_fr(), phase 5.7).
date_default_timezone_set('Indian/Antananarivo');

// Error reporting level (E_ALL recommended for development)
error_reporting(E_ALL);

// Character encoding
if (function_exists('mb_internal_encoding') === true) {
	mb_internal_encoding('UTF-8');
}

// Default Locale Change as needed or feel free to remove.
if (function_exists('setlocale') === true) {
	setlocale(LC_ALL, 'fr_FR.UTF-8', 'fr_FR', 'French_France.1252', 'fr');
}

/**********************************************
 *           FlightPHP Core Settings          *
 **********************************************/

// Get the $app var to use below
if (empty($app) === true) {
	$app = Flight::app();
}

// This autoloads your code in the app directory so you don't have to require_once everything
// You'll need to namespace your classes with "app\folder\" to include them properly
$app->path(__DIR__ . $ds . '..' . $ds . '..');

// Core config variables
$app->set('flight.base_url', '/',);           // Base URL for your app. Change if app is in a subdirectory (e.g., '/myapp/')
$app->set('flight.case_sensitive', false);    // Set true for case sensitive routes. Default: false
$app->set('flight.log_errors', true);         // Log errors to file. Recommended: true in production
$app->set('flight.handle_errors', false);     // Let Tracy handle errors if false. Set true to use Flight's error handler
$app->set('flight.views.path', __DIR__ . $ds . '..' . $ds . 'views'); // Path to views/templates
$app->set('flight.views.extension', '.php');  // View file extension (e.g., '.php', '.latte')
$app->set('flight.content_length', false);    // Send content length header. Usually false unless required by proxy

// Generate a CSP nonce for each request and store in $app
$nonce = bin2hex(random_bytes(16));
$app->set('csp_nonce', $nonce);

/**********************************************
 *           User Configuration               *
 **********************************************/
return [
	/**************************************
	 *         Database Settings          *
	 **************************************/
	'database' => [
		// MySQL Example:
		// 'host'     => 'localhost',      // Database host (e.g., 'localhost', 'db.example.com')
		// 'dbname'   => 'your_db_name',   // Database name (e.g., 'flightphp')
		// 'user'     => 'your_username',  // Database user (e.g., 'root')
		// 'password' => 'your_password',  // Database password (never commit real passwords)

		// SQLite : fichier créé par « php DATA-BASE/init.php » (jamais versionné)
		'file_path' => __DIR__ . $ds . '..' . $ds . '..' . $ds . 'DATA-BASE' . $ds . 'supermarche.sqlite',
	],

	/**************************************
	 *     Paramètres de l'application    *
	 **************************************/
	'app' => [
		'nom'                      => 'Tsena',
		'url_site'                 => 'http://localhost:8000', // pour les liens dans les e-mails (jamais l'en-tête Host)
		'afficher_liens_mail'      => true,  // DÉVELOPPEMENT : affiche aussi les liens des e-mails à l'écran (false en production)
		'session_nom'              => 'tsena_session', // nom du cookie de session
		'session_duree_inactivite' => 1800,  // 30 min sans activité → déconnexion [Besoin 1]
		'tentatives_max'           => 5,     // échecs de connexion avant blocage [Besoin 1]
		'tentatives_fenetre_min'   => 15,    // durée du blocage, en minutes
		'reset_mdp_max'            => 3,     // demandes « mot de passe oublié » par compte sur la fenêtre ci-dessous
		'reset_mdp_fenetre_min'    => 60,    // fenêtre de la limite, en minutes
		'par_page'                 => 12,    // 12 cartes produit = grille 4×3 ou 3×4 [Besoin 4]
		'frais_livraison'          => 3000,  // Ar
		'commande_minimum'         => 5000,  // Ar
		'quantite_max_par_ligne'   => 50,
	],

	// Google OAuth Credentials
	// 'google_oauth' => [
	//     'client_id'     => 'your_client_id',     // Google API client ID
	//     'client_secret' => 'your_client_secret', // Google API client secret
	//     'redirect_uri'  => 'your_redirect_uri',  // Redirect URI for OAuth callback
	// ],

	// Add more configuration sections below as needed
];
