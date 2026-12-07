<?php
/**
 * Mise en page PROVISOIRE (phase 7), pour tester la connexion avant la vraie mise en page de B.
 * Reprend les couleurs de design/Charte.dc.html, sans le menu complet.
 * TODO (B, phase 6) : remplacée par layout/layout.php ; ce fichier et public/css/provisoire.css seront alors supprimés.
 *
 * Variables : $titre, $contenu, $ariane
 * ⚠️ La CSP interdit les attributs style="…" et les polices Google : tout le style est dans provisoire.css.
 */
use app\utils\{Auth, Csrf, Flash};

$utilisateur = Auth::utilisateur();
$icones = ['succes' => '✔', 'erreur' => '✖', 'alerte' => '⚠', 'info' => 'ℹ'];
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($titre ?? 'Tsena') ?> — Tsena</title>
	<link rel="stylesheet" href="/css/provisoire.css">
	<link rel="stylesheet" href="/css/gestion.css">
</head>
<body>
	<header class="entete">
		<a class="logo" href="/">Tsena</a>
		<nav class="entete-nav" aria-label="Compte">
			<?php if ($utilisateur !== null): ?>
				<span>Bonjour, <?= e($utilisateur['prenom']) ?> <span class="badge"><?= e($utilisateur['role']) ?></span></span>
				<?php $nbNotifs = (new \app\models\NotificationModel(\Flight::app()))->nonLues((int) $utilisateur['id']); ?>
				<a href="/notifications"><span aria-hidden="true">🔔</span> Notifications<?php if ($nbNotifs > 0): ?> <span class="badge"><?= $nbNotifs ?><span class="visuellement-cache"> non lues</span></span><?php endif; ?></a>
				<a href="/profil">Mon profil</a>
				<form method="post" action="/deconnexion">
					<?= Csrf::champ() ?>
					<button type="submit" class="lien-bouton">Se déconnecter</button>
				</form>
			<?php else: ?>
				<a href="/connexion">Connexion</a>
				<a href="/inscription">Créer un compte</a>
			<?php endif; ?>
		</nav>
	</header>

	<main class="page">
		<?php if (!empty($ariane)): ?>
			<nav class="ariane" aria-label="Fil d'Ariane">
				<?php foreach ($ariane as $i => [$libelle, $lien]): ?>
					<?php if ($i > 0): ?><span aria-hidden="true">›</span><?php endif; ?>
					<?php if ($lien !== null): ?><a href="<?= e($lien) ?>"><?= e($libelle) ?></a><?php else: ?><span aria-current="page"><?= e($libelle) ?></span><?php endif; ?>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<?php foreach (Flash::recuperer() as $m): ?>
			<div class="flash flash-<?= e($m['type']) ?>" role="<?= $m['type'] === 'erreur' ? 'alert' : 'status' ?>">
				<span class="flash-icone" aria-hidden="true"><?= $icones[$m['type']] ?? 'ℹ' ?></span>
				<span><?= e($m['message']) ?></span>
				<?php if (!empty($m['action'])): ?>
					<form method="post" action="<?= e($m['action']['url']) ?>" class="flash-action">
						<?= Csrf::champ() ?>
						<button type="submit" class="lien-bouton"><?= e($m['action']['libelle']) ?></button>
					</form>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<?= $contenu ?? '' ?>
	</main>

	<footer class="pied">Tsena — supermarché en ligne · mise en page provisoire</footer>
</body>
</html>
