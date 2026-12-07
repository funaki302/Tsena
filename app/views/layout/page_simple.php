<?php
/**
 * Vue : layout/page_simple — titre + texte (+ lien), pour les pages provisoires et la page 403.
 * Écrit par A — ETU004169. Variables : $titre, $texte, $ariane, $lien, $libelleLien
 */
?>
<div class="gestion">
	<div class="titre-page">
		<?php include __DIR__ . '/breadcrumb.php'; ?>
		<h1><?= e($titre) ?></h1>
		<p class="chapo-page"><?= e($texte) ?></p>
	</div>
	<?php if ($lien !== null): ?>
		<p><a class="bouton-contour" href="<?= e($lien) ?>"><?= e($libelleLien ?? 'Continuer') ?></a></p>
	<?php endif; ?>
</div>
