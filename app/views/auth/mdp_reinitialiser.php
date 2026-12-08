<?php
/**
 * Vue : auth/mdp_reinitialiser
 * Phase 7.4 du TO-DO — responsable : A — ETU004169
 * Variables : $token (vérifié par le contrôleur : 64 caractères hexadécimaux), $erreurs
 */
use app\utils\Csrf;

$champ = function (string $nom, string $libelle, ?string $aide = null) use ($erreurs) {
	$type = 'password'; $autocomplete = 'new-password'; $valeur = '';
	$erreur = $erreurs[$nom] ?? null;
	include __DIR__ . '/_champ.php';
};
?>
<div class="compte">
	<?php include __DIR__ . '/_illustration.php'; ?>

	<section class="compte-panneau">
		<div class="compte-titre">
			<h1>Nouveau mot de passe</h1>
			<p class="chapo">Choisissez un mot de passe que vous n'utilisez pas ailleurs.</p>
		</div>

		<?php include __DIR__ . "/../layout/flash.php"; ?>

		<form class="formulaire" method="post" data-anti-double action="/reinitialiser/<?= e($token) ?>" novalidate>
			<?= Csrf::champ() ?>
			<?php $champ('mot_de_passe', 'Nouveau mot de passe', '8 caractères minimum'); ?>
			<?php $champ('mot_de_passe_confirmation', 'Confirmer le mot de passe'); ?>
			<button type="submit" class="bouton bouton-large">Enregistrer le mot de passe</button>
		</form>
	</section>
</div>
