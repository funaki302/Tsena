<?php
/**
 * Vue : auth/mdp_oublie
 * Phase 7.4 du TO-DO — responsable : A — ETU004169
 * Variables : $valeurs, $erreurs
 */
use app\utils\Csrf;

$nom = 'email'; $libelle = 'Adresse e-mail'; $type = 'email'; $autocomplete = 'email';
$valeur = $valeurs['email'] ?? ''; $erreur = $erreurs['email'] ?? null;
?>
<div class="compte">
	<?php include __DIR__ . '/_illustration.php'; ?>

	<section class="compte-panneau">
		<div class="compte-titre">
			<h1>Mot de passe oublié</h1>
			<p class="chapo">Saisissez l'adresse e-mail de votre compte : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>
		</div>

		<?php include __DIR__ . "/../layout/flash.php"; ?>

		<form class="formulaire" method="post" data-anti-double="Envoi…" action="/mot-de-passe-oublie" novalidate>
			<?= Csrf::champ() ?>
			<?php include __DIR__ . '/_champ.php'; ?>
			<div class="actions">
				<button type="submit" class="bouton">Envoyer le lien</button>
				<a href="/connexion">← Retour à la connexion</a>
			</div>
		</form>
	</section>
</div>
