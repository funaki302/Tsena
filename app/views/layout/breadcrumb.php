<?php
/**
 * Vue : layout/breadcrumb — fil d'Ariane « Gestion / Clients » au-dessus du h1 (design/Clients.dc.html).
 * Phase 6.4 du TO-DO — responsable : B — ETU004250 (écrit en avance par A — ETU004169).
 *
 * Variable : $ariane = [['Gestion', '/gestion'], ['Clients', null]] (null = pas de lien ; le dernier est la page actuelle).
 * BaseController::afficher() la passe à TOUTES les vues : une vue l'inclut dans son en-tête :
 *   <div class="titre-page"><?php include __DIR__ . '/../../layout/breadcrumb.php'; ?><h1>…</h1></div>
 */
if (empty($ariane)) {
	return;
}
?>
<nav class="ariane" aria-label="Fil d'Ariane">
	<?php foreach ($ariane as $i => [$libelle, $lien]): ?>
		<?php if ($i > 0): ?><span aria-hidden="true">›</span><?php endif; ?>
		<?php if ($i === array_key_last($ariane)): ?><span aria-current="page"><?= e($libelle) ?></span>
		<?php elseif ($lien !== null): ?><a href="<?= e($lien) ?>"><?= e($libelle) ?></a>
		<?php else: ?><span><?= e($libelle) ?></span><?php endif; ?>
	<?php endforeach; ?>
</nav>
