<?php
/**
 * Vue : auth/connexion — maquette design/Connexion.dc.html (onglet « Connexion »)
 * Phase 7.4 du TO-DO — responsable : A — ETU004169
 * Variables : $email (saisie conservée après une erreur ; le mot de passe n'est JAMAIS ré-affiché)
 */
use app\utils\{Csrf, Panier};

$champ = function (string $nom, string $libelle, string $type, string $autocomplete, string $valeur = '') {
	$erreur = null;
	include __DIR__ . '/_champ.php';
};
?>
<div class="compte">
	<?php include __DIR__ . '/_illustration.php'; ?>

	<section class="compte-panneau">
		<nav class="onglets" aria-label="Accès au compte">
			<a href="/connexion" aria-current="page">Connexion</a>
			<a href="/inscription">Créer un compte</a>
		</nav>

		<div class="compte-titre">
			<h1>Bon retour !</h1>
			<p class="chapo">Connectez-vous pour valider votre commande.</p>
		</div>

		<?php include __DIR__ . "/../layout/flash.php"; ?>

		<?php if (method_exists(Panier::class, 'nbArticles') && Panier::nbArticles() > 0): ?>
			<div class="flash flash-info" role="status">
				<?= icone_message('info') ?>
				<span>Votre panier (<?= (int) Panier::nbArticles() ?> articles) est conservé après la connexion.</span>
			</div>
		<?php endif; ?>

		<form class="formulaire" method="post" data-anti-double="Connexion…" action="/connexion" novalidate>
			<?= Csrf::champ() ?>
			<?php $champ('email', 'Adresse e-mail', 'email', 'email', $email ?? ''); ?>
			<?php $champ('mot_de_passe', 'Mot de passe', 'password', 'current-password'); ?>
			<div class="actions">
				<button type="submit" class="bouton">Se connecter</button>
				<a href="/mot-de-passe-oublie">Mot de passe oublié ?</a>
			</div>
		</form>
	</section>
</div>
