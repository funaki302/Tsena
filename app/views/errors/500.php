<?php
/**
 * Vue : errors/500
 * Phase 6.5 du TO-DO — responsable : B — ETU004250
 * Page autonome : aucune mise en page de l’application ni détail technique.
 * Variable : $code identifiant d’incident à transmettre au support.
 */
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Erreur temporaire — Tsena</title>
	<link rel="stylesheet" href="/css/style.css">
</head>
<body>
	<main class="erreur-autonome">
		<h1>Une erreur est survenue</h1>
		<p>Le service rencontre un problème temporaire. Réessayez dans quelques instants.</p>
		<p>Code d’incident : <strong><?= e($code) ?></strong></p>
		<div class="erreur-actions">
			<a class="bouton-principal" href="/">Retour à l’accueil</a>
			<a class="bouton-contour" href="/catalogue">Parcourir le catalogue</a>
		</div>
	</main>
</body>
</html>
