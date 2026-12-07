<?php
/**
 * Un champ de formulaire avec son libellé et son erreur (affichée SOUS le champ) [Besoin 6].
 * Variables : $nom, $libelle, $type, $autocomplete, $valeur, $erreur, ?$aide, ?$placeholder
 * L'erreur est reliée au champ (aria-describedby) : un lecteur d'écran la lit avec le champ.
 */
$id       = 'champ-' . $nom;
$idErreur = $id . '-erreur';
?>
<div class="champ<?= $erreur ? ' invalide' : '' ?>">
	<label for="<?= e($id) ?>"><?= e($libelle) ?><?php if (!empty($aide)): ?> <small>(<?= e($aide) ?>)</small><?php endif; ?></label>
	<input id="<?= e($id) ?>" name="<?= e($nom) ?>" type="<?= e($type) ?>" autocomplete="<?= e($autocomplete) ?>"
		value="<?= e($valeur ?? '') ?>"<?php if (!empty($placeholder)): ?> placeholder="<?= e($placeholder) ?>"<?php endif; ?>
		required<?php if ($erreur): ?> aria-invalid="true" aria-describedby="<?= e($idErreur) ?>"<?php endif; ?>>
	<?php if ($erreur): ?><p class="erreur-champ" id="<?= e($idErreur) ?>"><?= e($erreur) ?></p><?php endif; ?>
</div>
