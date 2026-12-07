<?php
/**
 * Vue : gestion/categories/form
 * Phase 10.1 du TO-DO — responsable : B — ETU004250
 */
use app\utils\Csrf;

$champ = function (string $nom, string $libelle, array $options = []) use ($valeurs, $erreurs) {
	$id = 'champ-' . $nom;
	$erreur = $erreurs[$nom] ?? null;
	?>
	<div class="champ-cadre<?= $erreur ? ' invalide' : '' ?><?= !empty($options['large']) ? ' champ-large' : '' ?>">
		<label for="<?= e($id) ?>"><?= e($libelle) ?><?php if (!empty($options['requis'])): ?> <span class="obligatoire" aria-hidden="true">*</span><?php endif; ?></label>
		<?php if (($options['type'] ?? '') === 'textarea'): ?>
			<textarea id="<?= e($id) ?>" name="<?= e($nom) ?>" rows="3" maxlength="<?= (int) $options['max'] ?>"
				<?= $erreur ? 'aria-invalid="true" aria-describedby="' . e($id) . '-erreur"' : '' ?>><?= e($valeurs[$nom] ?? '') ?></textarea>
		<?php else: ?>
			<input id="<?= e($id) ?>" name="<?= e($nom) ?>" type="<?= e($options['type'] ?? 'text') ?>"
				value="<?= e($valeurs[$nom] ?? '') ?>" maxlength="<?= (int) ($options['max'] ?? 80) ?>"
				<?= isset($options['min']) ? 'min="' . (int) $options['min'] . '"' : '' ?>
				<?= isset($options['max']) ? 'max="' . (int) $options['max'] . '"' : '' ?>
				<?= isset($options['step']) ? 'step="' . (int) $options['step'] . '"' : '' ?>
				<?= !empty($options['requis']) ? 'required' : '' ?>
				<?= $erreur ? 'aria-invalid="true" aria-describedby="' . e($id) . '-erreur"' : '' ?>>
		<?php endif; ?>
		<?php if ($erreur): ?><p class="erreur-champ" id="<?= e($id) ?>-erreur"><?= e($erreur) ?></p><?php endif; ?>
	</div>
	<?php
};
?>
<div class="gestion">
	<div class="titre-page">
		<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
		<h1><?= e($titre) ?></h1>
	</div>
	<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<?php if ($erreurs !== []): ?>
		<div class="flash flash-erreur" role="alert">
			<?= icone_message('erreur') ?>
			<span>La catégorie n'a pas été enregistrée. Corrigez les champs signalés.</span>
		</div>
	<?php endif; ?>

	<p class="doux">Les champs marqués d'un <span class="obligatoire">*</span> sont obligatoires.</p>
	<form class="formulaire-gestion" method="post" action="<?= e($action) ?>" data-anti-double novalidate>
		<?= Csrf::champ() ?>
		<fieldset class="carte carte-interieur grille-champs">
			<legend>Informations de la catégorie</legend>
			<?php $champ('nom', 'Nom', ['requis' => true, 'max' => 80]); ?>
			<?php $champ('ordre', "Ordre d'affichage", ['type' => 'number', 'requis' => true, 'min' => 0, 'max' => 9999, 'step' => 1]); ?>
			<?php $champ('description', 'Description', ['type' => 'textarea', 'max' => 1000, 'large' => true]); ?>
		</fieldset>
		<div class="boutons boutons-fin">
			<a class="bouton-contour bouton-grand" href="/gestion/categories">Annuler</a>
			<button type="submit" class="bouton-principal bouton-grand"><?= $categorie === null ? 'Créer la catégorie' : 'Enregistrer' ?></button>
		</div>
	</form>
</div>
