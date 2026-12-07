<?php
/**
 * Vue : gestion/produits/form
 * Phase 10.3 du TO-DO — responsable : B — ETU004250
 */
use app\models\ProductModel;
use app\utils\Csrf;

$nbErreurs = count($erreurs);
$erreur = static fn (string $nom): ?string => $erreurs[$nom] ?? null;
$valeur = static fn (string $nom): string => (string) ($valeurs[$nom] ?? '');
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
			<span>Le produit n'a pas été enregistré : <?= $nbErreurs ?> champ<?= $nbErreurs > 1 ? 's sont' : ' est' ?> à corriger. Vos autres saisies sont conservées.</span>
		</div>
	<?php endif; ?>

	<p class="doux">Les champs marqués d'un <span class="obligatoire">*</span> sont obligatoires.</p>
	<form class="formulaire-gestion" method="post" action="<?= e($action) ?>" enctype="multipart/form-data" data-anti-double novalidate>
		<?= Csrf::champ() ?>

		<fieldset class="carte carte-interieur grille-champs">
			<legend>Informations générales</legend>
			<div class="champ-cadre<?= $erreur('reference') ? ' invalide' : '' ?>">
				<label for="champ-reference">Référence <span class="obligatoire" aria-hidden="true">*</span></label>
				<input id="champ-reference" name="reference" type="text" maxlength="40" value="<?= e($valeur('reference')) ?>" required autocomplete="off"
					<?= $erreur('reference') ? 'aria-invalid="true" aria-describedby="champ-reference-erreur"' : '' ?>>
				<?php if ($erreur('reference')): ?><p class="erreur-champ" id="champ-reference-erreur"><?= e($erreur('reference')) ?></p><?php endif; ?>
			</div>
			<div class="champ-cadre<?= $erreur('nom') ? ' invalide' : '' ?>">
				<label for="champ-nom">Nom <span class="obligatoire" aria-hidden="true">*</span></label>
				<input id="champ-nom" name="nom" type="text" maxlength="120" value="<?= e($valeur('nom')) ?>" required
					<?= $erreur('nom') ? 'aria-invalid="true" aria-describedby="champ-nom-erreur"' : '' ?>>
				<?php if ($erreur('nom')): ?><p class="erreur-champ" id="champ-nom-erreur"><?= e($erreur('nom')) ?></p><?php endif; ?>
			</div>
			<div class="champ-cadre<?= $erreur('category_id') ? ' invalide' : '' ?>">
				<label for="champ-category_id">Catégorie <span class="obligatoire" aria-hidden="true">*</span></label>
				<select id="champ-category_id" name="category_id" required
					<?= $erreur('category_id') ? 'aria-invalid="true" aria-describedby="champ-category_id-erreur"' : '' ?>>
					<option value="">Choisir une catégorie</option>
					<?php foreach ($categories as $categorie): ?>
						<option value="<?= (int) $categorie['id'] ?>"<?= $valeur('category_id') === (string) $categorie['id'] ? ' selected' : '' ?>><?= e($categorie['nom']) ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ($erreur('category_id')): ?><p class="erreur-champ" id="champ-category_id-erreur"><?= e($erreur('category_id')) ?></p><?php endif; ?>
			</div>
			<div class="champ-cadre champ-large<?= $erreur('description') ? ' invalide' : '' ?>">
				<label for="champ-description">Description</label>
				<textarea id="champ-description" name="description" rows="3" maxlength="2000"
					<?= $erreur('description') ? 'aria-invalid="true" aria-describedby="champ-description-erreur"' : '' ?>><?= e($valeur('description')) ?></textarea>
				<?php if ($erreur('description')): ?><p class="erreur-champ" id="champ-description-erreur"><?= e($erreur('description')) ?></p><?php endif; ?>
			</div>
		</fieldset>

		<fieldset class="carte carte-interieur grille-champs">
			<legend>Prix et stock</legend>
			<div class="champ-cadre<?= $erreur('prix') ? ' invalide' : '' ?>">
				<label for="champ-prix">Prix (Ar) <span class="obligatoire" aria-hidden="true">*</span></label>
				<input id="champ-prix" name="prix" type="number" min="1" step="1" value="<?= e($valeur('prix')) ?>" required
					<?= $erreur('prix') ? 'aria-invalid="true" aria-describedby="champ-prix-erreur"' : '' ?>>
				<?php if ($erreur('prix')): ?><p class="erreur-champ" id="champ-prix-erreur"><?= e($erreur('prix')) ?></p><?php endif; ?>
			</div>
			<div class="champ-cadre<?= $erreur('unite') ? ' invalide' : '' ?>">
				<label for="champ-unite">Unité <span class="obligatoire" aria-hidden="true">*</span></label>
				<select id="champ-unite" name="unite" required
					<?= $erreur('unite') ? 'aria-invalid="true" aria-describedby="champ-unite-erreur"' : '' ?>>
					<?php foreach ($unites as $code => $libelle): ?>
						<option value="<?= e($code) ?>"<?= $valeur('unite') === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ($erreur('unite')): ?><p class="erreur-champ" id="champ-unite-erreur"><?= e($erreur('unite')) ?></p><?php endif; ?>
			</div>
			<div class="champ-cadre<?= $erreur('stock') ? ' invalide' : '' ?>">
				<label for="champ-stock">Stock <span class="obligatoire" aria-hidden="true">*</span></label>
				<input id="champ-stock" name="stock" type="number" min="0" step="1" value="<?= e($valeur('stock')) ?>" required
					<?= $erreur('stock') ? 'aria-invalid="true" aria-describedby="champ-stock-erreur"' : '' ?>>
				<?php if ($erreur('stock')): ?><p class="erreur-champ" id="champ-stock-erreur"><?= e($erreur('stock')) ?></p><?php endif; ?>
			</div>
			<div class="champ-cadre<?= $erreur('seuil_alerte') ? ' invalide' : '' ?>">
				<label for="champ-seuil_alerte">Seuil d'alerte <span class="obligatoire" aria-hidden="true">*</span></label>
				<input id="champ-seuil_alerte" name="seuil_alerte" type="number" min="0" step="1" value="<?= e($valeur('seuil_alerte')) ?>" required
					<?= $erreur('seuil_alerte') ? 'aria-invalid="true" aria-describedby="champ-seuil_alerte-erreur"' : '' ?>>
				<?php if ($erreur('seuil_alerte')): ?><p class="erreur-champ" id="champ-seuil_alerte-erreur"><?= e($erreur('seuil_alerte')) ?></p><?php endif; ?>
			</div>
			<div class="champ-cadre champ-large<?= $erreur('en_vente') ? ' invalide' : '' ?>">
				<span class="libelle-champ">Disponibilité</span>
				<input type="hidden" name="en_vente" value="0">
				<label class="case-produit" for="champ-en_vente">
					<input id="champ-en_vente" name="en_vente" type="checkbox" value="1"<?= $valeur('en_vente') === '1' ? ' checked' : '' ?>
						<?= $erreur('en_vente') ? 'aria-invalid="true" aria-describedby="champ-en_vente-erreur"' : '' ?>>
					En vente
				</label>
				<?php if ($erreur('en_vente')): ?><p class="erreur-champ" id="champ-en_vente-erreur"><?= e($erreur('en_vente')) ?></p><?php endif; ?>
			</div>
		</fieldset>

		<fieldset class="carte carte-interieur grille-champs">
			<legend>Image du produit</legend>
			<?php if ($imageUrl !== null): ?>
				<div class="champ-large image-actuelle">
					<img src="<?= e($imageUrl) ?>" alt="Image actuelle de <?= e($produit['nom']) ?>">
					<span class="doux">Choisissez une nouvelle image pour la remplacer.</span>
				</div>
			<?php endif; ?>
			<div class="champ-cadre champ-large<?= $erreur('image') ? ' invalide' : '' ?>">
				<label for="champ-image">Image (facultative)</label>
				<input id="champ-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
					<?= $erreur('image') ? 'aria-invalid="true" aria-describedby="champ-image-aide champ-image-erreur"' : 'aria-describedby="champ-image-aide"' ?>>
				<small id="champ-image-aide">JPEG, PNG ou WebP, 2 Mo maximum.</small>
				<?php if ($erreur('image')): ?><p class="erreur-champ" id="champ-image-erreur"><?= e($erreur('image')) ?></p><?php endif; ?>
			</div>
		</fieldset>

		<div class="boutons boutons-fin">
			<a class="bouton-contour bouton-grand" href="<?= e($annuler) ?>">Annuler</a>
			<button type="submit" class="bouton-principal bouton-grand"><?= $produit === null ? 'Créer le produit' : 'Enregistrer' ?></button>
		</div>
	</form>
</div>
