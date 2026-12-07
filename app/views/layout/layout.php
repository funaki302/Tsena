<?php
/**
 * Vue : layout/layout — mise en page de la BOUTIQUE : en-tête (design/ShopHeader.dc.html),
 * contenu, pied de page (design/ShopFooter.dc.html).
 * Phase 6.2 du TO-DO — responsable : B — ETU004250 (écrit en avance par A — ETU004169, d'après design/).
 *
 * Variables : $titre, $contenu, $pleinePage (true : la vue gère sa largeur, ex. pages de compte)
 * Les messages flash s'affichent en haut du contenu, sauf si la vue les a déjà affichés (layout/flash).
 * ⚠️ CSP : aucun style="…", aucune police externe — tout est dans public/css.
 */
$vueFlash = __DIR__ . '/flash.php';
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($titre ?? 'Tsena') ?> — Tsena</title>
	<link rel="preload" href="/fonts/poppins-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
	<link rel="stylesheet" href="/css/style.css">
	<link rel="stylesheet" href="/css/gestion.css">
</head>
<body>
	<a class="saut-contenu" href="#contenu">Aller au contenu</a>
	<?php include __DIR__ . '/entete.php'; ?>

	<main id="contenu"<?= empty($pleinePage) ? ' class="boutique-page"' : '' ?>>
		<?php if (empty($pleinePage)): ?>
			<?php include $vueFlash; ?>
		<?php endif; ?>
		<?= $contenu ?? '' ?>
	</main>

	<?php include __DIR__ . '/pied.php'; ?>
	<script src="/js/app.js" nonce="<?= e(\Flight::get('csp_nonce')) ?>"></script>
</body>
</html>
