<?php

use flight\Engine;
use flight\database\PdoWrapper;
use flight\debug\database\PdoQueryCapture;
use flight\debug\tracy\TracyExtensionLoader;
use Tracy\Debugger;

/*********************************************
 *         FlightPHP Service Setup           *
 *********************************************
 * This file registers services and integrations
 * for your FlightPHP application. Edit as needed.
 *
 * @var array  $config  From config.php
 * @var Engine $app     FlightPHP app instance
 **********************************************/



/*********************************************
 *           Session Service Setup           *
 *********************************************
 * To enable sessions in FlightPHP, register the session service.
 * Docs: https://docs.flightphp.com/awesome-plugins/session
 *
 * Example:
 *   $app->register('session', \flight\Session::class, [
 *       [
 *           'prefix' 		=> 'flight_session_', 	  // Prefix for the session cookie
 *           'save_path'    => 'path/to/my/sessions', // Path to save session files
 *           // ...other options...
 *       ]
 *   ]);
 *
 * For advanced options, see the plugin documentation above.
 **********************************************/

/*********************************************
 *           Tracy Debugger Setup            *
 *********************************************
 * Tracy is a powerful error handler and debugger for PHP.
 * Docs: https://tracy.nette.org/
 *
 * Key Tracy configuration options:
 *   - Debugger::enable([mode], [ip]);
 *       - mode: Debugger::Development or Debugger::Production
 *       - ip: restrict debug bar to specific IP(s)
 *   - Debugger::$logDirectory: where error logs are stored
 *   - Debugger::$strictMode: show all errors (true/E_ALL), or filter out deprecated notices
 *   - Debugger::$showBar: show/hide debug bar (auto-detected, can be forced)
 *   - Debugger::$maxLen: max length of dumped variables
 *   - Debugger::$maxDepth: max depth of dumped structures
 *   - Debugger::$editor: configure clickable file links (see docs)
 *   - Debugger::$email: send error notifications to email
 *
 * Example Tracy setups:
 *   Debugger::enable(); // Auto-detects environment
 *   Debugger::enable(Debugger::Development); // Explicitly set environment
 *   Debugger::enable('23.75.345.200'); // Restrict debug bar to specific IPs
 *
 * For more options, see https://tracy.nette.org/en/configuration
 **********************************************/
Debugger::enable(); // Auto-detects environment
// Debugger::enable(Debugger::Development); // Explicitly set environment
// Debugger::enable('23.75.345.200'); // Restrict debug bar to specific IPs
Debugger::$logDirectory = __DIR__ . $ds . '..' . $ds . 'log'; // Log directory
Debugger::$strictMode = true; // Show all errors (set to E_ALL & ~E_DEPRECATED for less noise)
// Debugger::$maxLen = 1000; // Max length of dumped variables (default: 150)
// Debugger::$maxDepth = 5; // Max depth of dumped structures (default: 3)
// Debugger::$editor = 'vscode'; // Enable clickable file links in debug bar
// Debugger::$email = 'your@email.com'; // Send error notifications
if (Debugger::$showBar === true && php_sapi_name() !== 'cli') {
	(new TracyExtensionLoader($app)); // Load FlightPHP Tracy extensions
}

/**********************************************
 *           Database Service Setup           *
 **********************************************/
// La configuration (section 'app' : durée de session, pagination…) devient accessible partout :
// $app->get('config')['app']['par_page']
$app->set('config', $config);

// SQLite : la base est un simple fichier, créé par « php DATA-BASE/init.php »
$dsn = 'sqlite:' . $config['database']['file_path'];

// En développement, PdoQueryCapture affiche les requêtes dans la barre Tracy ; en production, PdoWrapper.
$pdoClass = Debugger::$showBar === true ? PdoQueryCapture::class : PdoWrapper::class;

$app->register('db', $pdoClass, [ $dsn, null, null, [
	PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // une erreur SQL lève une exception (jamais ignorée)
	PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // ['nom' => ...] et pas aussi [0 => ...]
	PDO::ATTR_EMULATE_PREPARES   => false,                  // vraies requêtes préparées (LIMIT ? OFFSET ? fonctionne)
	// Ouvrir le fichier SANS jamais le créer : par défaut, SQLite crée silencieusement une base VIDE
	// si le fichier manque. Ici on obtient l'erreur « unable to open database file »
	// → il faut lancer « php DATA-BASE/init.php ».
	PDO::SQLITE_ATTR_OPEN_FLAGS  => PDO::SQLITE_OPEN_READWRITE,
] ], function (PdoWrapper $db) {
	// SQLite désactive les clés étrangères par défaut, et ce réglage vaut pour UNE connexion :
	// on l'active donc à chaque connexion, sinon les ON DELETE RESTRICT ne servent à rien. [Besoin 7]
	$db->exec('PRAGMA foreign_keys = ON');
	// Si deux requêtes écrivent en même temps, attendre 5 s au lieu d'échouer avec « database is locked ».
	$db->exec('PRAGMA busy_timeout = 5000');
});

/**********************************************
 *           Session sécurisée                *
 **********************************************/
// Démarrée ici, une seule fois par requête (pas en ligne de commande).
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
	ini_set('session.use_strict_mode', '1');  // refuse un identifiant de session inventé par le client
	ini_set('session.use_only_cookies', '1'); // jamais d'identifiant de session dans l'URL
	session_name($config['app']['session_nom']);
	session_set_cookie_params([
		'lifetime' => 0,                       // cookie supprimé à la fermeture du navigateur
		'path'     => '/',
		'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', // HTTPS seulement si le site est en HTTPS
		'httponly' => true,                    // JavaScript ne peut pas lire le cookie (vol de session par XSS)
		'samesite' => 'Lax',                   // le cookie n'est pas envoyé par les formulaires d'autres sites
	]);
	session_start();
}

/**********************************************
 *         Third-Party Integrations           *
 **********************************************/
// Google OAuth Example:
// $app->register('google_oauth', Google_Client::class, [ $config['google_oauth'] ]);

// Redis Example:
// $app->register('redis', Redis::class, [ $config['redis']['host'], $config['redis']['port'] ]);

// Add more service registrations below as needed
