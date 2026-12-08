<?php
/**
 * Vue : auth/inscription — maquette design/Connexion.dc.html (onglet « Créer un compte »)
 * Phase 7.4 du TO-DO — responsable : A — ETU004169
 * Variables : $valeurs (saisie conservée, SANS les mots de passe), $erreurs ('champ' => 'message')
 */
use app\utils\Csrf;

$champ = function (string $nom, string $libelle, string $type, string $autocomplete, ?string $aide = null, ?string $placeholder = null) use ($valeurs, $erreurs) {
	$valeur = $type === 'password' ? '' : ($valeurs[$nom] ?? '');
	$erreur = $erreurs[$nom] ?? null;
	include __DIR__ . '/_champ.php';
};
?>
<div class="compte">
	<?php include __DIR__ . '/_illustration.php'; ?>

	<section class="compte-panneau">
		<nav class="onglets" aria-label="Accès au compte">
			<a href="/connexion">Connexion</a>
			<a href="/inscription" aria-current="page">Créer un compte</a>
		</nav>

		<div class="compte-titre">
			<h1>Créer un compte</h1>
			<p class="chapo">Pour commander et suivre vos livraisons.</p>
		</div>

		<?php include __DIR__ . "/../layout/flash.php"; ?>

		<?php if (!empty($erreurs)): ?>
			<div class="flash flash-erreur" role="alert">
				<?= icone_message('erreur') ?>
				<span>Le formulaire contient <?= count($erreurs) ?> erreur<?= count($erreurs) > 1 ? 's' : '' ?> : corrigez les champs indiqués.</span>
			</div>
		<?php endif; ?>

		<form class="formulaire formulaire-serre" method="post" data-anti-double="Création du compte…" action="/inscription" novalidate>
			<?= Csrf::champ() ?>
			<div class="deux-colonnes">
				<?php $champ('nom', 'Nom', 'text', 'family-name'); ?>
				<?php $champ('prenom', 'Prénom', 'text', 'given-name'); ?>
			</div>
			<?php $champ('telephone', 'Téléphone', 'tel', 'tel', null, '034 12 345 67'); ?>
			<?php $champ('email', 'Adresse e-mail', 'email', 'email'); ?>
			<?php $champ('mot_de_passe', 'Mot de passe', 'password', 'new-password', '8 caractères minimum'); ?>
			<?php $champ('mot_de_passe_confirmation', 'Confirmer le mot de passe', 'password', 'new-password'); ?>
			<button type="submit" class="bouton bouton-large">Créer mon compte</button>
		</form>
	</section>
</div>
