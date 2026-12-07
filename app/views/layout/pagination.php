<?php
/**
 * Vue : layout/pagination
 * Phase 6.4 du TO-DO — responsable : B — ETU004250
 * Variables : $pagination (Pagination), $query, $chemin, $libelle (nom singulier des éléments).
 */
use app\utils\Pagination;

if (!isset($pagination) || !$pagination instanceof Pagination) {
	throw new InvalidArgumentException('La vue de pagination attend une instance de Pagination.');
}
$query = $query ?? [];
$chemin = $chemin ?? '';
$libelle = $libelle ?? 'élément';
if (!is_array($query) || !is_string($chemin) || !is_string($libelle)) {
	throw new InvalidArgumentException('Les paramètres de la vue de pagination sont invalides.');
}
if ($pagination->total() === 0) {
	return;
}
$libelleAffiche = $libelle . ($pagination->total() === 1 ? '' : 's');
$formater = static fn (int $nombre): string => number_format($nombre, 0, ',', "\u{202F}");
?>
<div class="pied-liste">
	<span><?= $formater($pagination->premier()) ?>–<?= $formater($pagination->dernier()) ?> sur <?= $formater($pagination->total()) ?> <?= e($libelleAffiche) ?></span>
	<?php if ($pagination->nbPages() > 1): ?>
		<nav class="pagination" aria-label="Pagination">
			<?php if ($pagination->aPrecedente()): ?>
				<a href="<?= e($pagination->lien($pagination->page() - 1, $query, $chemin)) ?>" rel="prev">← Précédent</a>
			<?php endif; ?>
			<?php foreach ($pagination->pages() as $page): ?>
				<?php if ($page === null): ?>
					<span class="pagination-ellipsis" aria-hidden="true">…</span>
				<?php else: ?>
					<a href="<?= e($pagination->lien($page, $query, $chemin)) ?>"<?= $page === $pagination->page() ? ' aria-current="page"' : '' ?>>
						<span class="visuellement-cache">Page </span><?= $page ?>
					</a>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ($pagination->aSuivante()): ?>
				<a href="<?= e($pagination->lien($pagination->page() + 1, $query, $chemin)) ?>" rel="next">Suivant →</a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
</div>
