<?php
/**
 * Vue : layout/gestion — mise en page de l'ESPACE GESTION : barre latérale (design/GestionSidebar.dc.html)
 * + contenu sur fond #F7F7F7 (design/Clients.dc.html, Corbeille, Journal, Comptes…).
 * Écrit par A — ETU004169 ; B l'utilise pour les produits, catégories, commandes (rien à faire :
 * BaseController::afficher() la choisit seule pour toute URL /gestion et /admin).
 *
 * Variables : $titre, $contenu. Le fil d'Ariane est dans la vue (layout/breadcrumb), au-dessus du h1.
 */
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($titre ?? 'Gestion') ?> — Gestion Tsena</title>
	<link rel="preload" href="/fonts/poppins-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
	<link rel="stylesheet" href="/css/style.css">
	<link rel="stylesheet" href="/css/gestion.css">
</head>
<body class="fond-gestion">
	<a class="saut-contenu" href="#contenu">Aller au contenu</a>
	<div class="espace-gestion">
		<div class="colonne-laterale">
			<?php include __DIR__ . '/menu.php'; ?>
		</div>
		<main id="contenu" class="gestion-main">
			<?php include __DIR__ . '/flash.php'; ?>
			<?= $contenu ?? '' ?>
		</main>
	</div>
	<script src="/js/app.js" nonce="<?= e(\Flight::get('csp_nonce')) ?>"></script>
</body>
</html>
