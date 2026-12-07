<?php
/**
 * Vue : errors/403
 * Phase 6.5 du TO-DO — responsable : B — ETU004250
 * Variables : $message, $ariane, $lienRetour, $libelleRetour.
 */
?>
<section class="gestion erreur-page">
	<div class="titre-page">
		<?php include __DIR__ . '/../layout/breadcrumb.php'; ?>
		<h1>Vous n’avez pas accès à cette page</h1>
		<p class="chapo-page"><?= e($message) ?></p>
	</div>
	<p><a class="bouton-contour" href="<?= e($lienRetour) ?>"><?= e($libelleRetour) ?></a></p>
</section>
