<?php
/**
 * Vue : gestion/clients/form — UN SEUL formulaire pour créer et modifier (style de design/ProduitForm.dc.html)
 * Phase 9.3 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $client (null = création), $valeurs (champ => texte, saisie conservée), $erreurs, $action, $annuler, $titre
 */
use app\utils\Csrf;

/** Un champ : libellé (* si obligatoire), saisie, erreur SOUS le champ reliée par aria-describedby. */
$champ = function (string $nom, string $libelle, array $options = []) use ($valeurs, $erreurs) {
	$id       = 'champ-' . $nom;
	$erreur   = $erreurs[$nom] ?? null;
	$requis   = $options['requis'] ?? false;
	$type     = $options['type'] ?? 'text';
	?>
	<div class="champ-cadre<?= $erreur ? ' invalide' : '' ?><?= !empty($options['large']) ? ' champ-large' : '' ?>">
		<label for="<?= e($id) ?>"><?= e($libelle) ?><?php if ($requis): ?> <span class="obligatoire" aria-hidden="true">*</span><?php endif; ?></label>
		<?php if ($type === 'textarea'): ?>
			<textarea id="<?= e($id) ?>" name="<?= e($nom) ?>" rows="2" maxlength="<?= (int) ($options['max'] ?? 255) ?>"
				<?= $erreur ? 'aria-invalid="true" aria-describedby="' . e($id) . '-erreur"' : '' ?>><?= e($valeurs[$nom] ?? '') ?></textarea>
		<?php else: ?>
			<input id="<?= e($id) ?>" name="<?= e($nom) ?>" type="<?= e($type) ?>" value="<?= e($valeurs[$nom] ?? '') ?>"
				maxlength="<?= (int) ($options['max'] ?? 100) ?>"<?= isset($options['autocomplete']) ? ' autocomplete="' . e($options['autocomplete']) . '"' : '' ?>
				<?= isset($options['placeholder']) ? ' placeholder="' . e($options['placeholder']) . '"' : '' ?>
				<?= $requis ? ' required' : '' ?><?= $erreur ? ' aria-invalid="true" aria-describedby="' . e($id) . '-erreur"' : '' ?>>
		<?php endif; ?>
		<?php if ($erreur): ?><p class="erreur-champ" id="<?= e($id) ?>-erreur"><?= e($erreur) ?></p><?php endif; ?>
	</div>
	<?php
};
$nbErreurs = count($erreurs);
?>
<div class="gestion">
	<div class="titre-page">
		<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
		<h1><?= e($titre) ?></h1>
	</div>
	<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<?php if ($nbErreurs > 0): ?>
		<div class="flash flash-erreur" role="alert">
			<?= icone_message('erreur') ?>
			<span>La fiche n'a pas été enregistrée : <?= $nbErreurs ?> champ<?= $nbErreurs > 1 ? 's sont' : ' est' ?> à corriger. Vos autres saisies sont conservées.</span>
		</div>
	<?php endif; ?>

	<p class="doux">Les champs marqués d'un <span class="obligatoire">*</span> sont obligatoires.</p>

	<form class="formulaire-gestion" method="post" data-anti-double action="<?= e($action) ?>" novalidate>
		<?= Csrf::champ() ?>

		<fieldset class="carte carte-interieur grille-champs">
			<legend>Identité</legend>
			<?php $champ('nom', 'Nom', ['requis' => true, 'autocomplete' => 'off']); ?>
			<?php $champ('prenom', 'Prénom', ['requis' => true, 'autocomplete' => 'off']); ?>
		</fieldset>

		<fieldset class="carte carte-interieur grille-champs">
			<legend>Coordonnées</legend>
			<?php $champ('telephone', 'Téléphone', ['requis' => true, 'type' => 'tel', 'max' => 20, 'placeholder' => '034 12 345 67', 'autocomplete' => 'off']); ?>
			<?php $champ('email', 'Adresse e-mail', ['type' => 'email', 'max' => 190, 'autocomplete' => 'off']); ?>
		</fieldset>

		<fieldset class="carte carte-interieur grille-champs">
			<legend>Livraison</legend>
			<?php $champ('adresse_livraison', 'Adresse', ['type' => 'textarea', 'max' => 255, 'large' => true]); ?>
			<?php $champ('quartier', 'Quartier'); ?>
			<?php $champ('ville', 'Ville', ['requis' => true]); ?>
		</fieldset>

		<div class="boutons boutons-fin">
			<a class="bouton-contour bouton-grand" href="<?= e($annuler) ?>">Annuler</a>
			<button type="submit" class="bouton-principal bouton-grand"><?= $client === null ? 'Créer la fiche' : 'Enregistrer' ?></button>
		</div>
	</form>
</div>
