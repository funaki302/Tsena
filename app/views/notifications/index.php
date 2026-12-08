<?php
/**
 * Vue : notifications/index
 * Phase 17.1 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $notifications, $nbNonLues, $filtreNonLues, $pagination
 */
use app\utils\Csrf;

$query = $filtreNonLues ? ['filtre' => 'non-lues'] : [];
?>
<div class="gestion notifications">
	<div class="gestion-entete">
		<div class="titre-page">
			<?php include __DIR__ . '/../layout/breadcrumb.php'; ?>
			<h1>Notifications</h1>
			<p class="chapo-page"><?= $nbNonLues === 0 ? 'Tout est lu.' : ($nbNonLues > 1 ? "$nbNonLues non lues" : '1 non lue') ?></p>
		</div>
		<?php if ($nbNonLues > 0): ?>
			<form method="post" data-anti-double action="/notifications/tout-lire" class="en-ligne">
				<?= Csrf::champ() ?>
				<button type="submit" class="bouton-contour">Tout marquer comme lu</button>
			</form>
		<?php endif; ?>
	</div>

<?php include __DIR__ . '/../layout/flash.php'; ?>

	<nav class="sommaire" aria-label="Filtrer les notifications">
		<a href="/notifications"<?= $filtreNonLues ? '' : ' aria-current="page"' ?>>Toutes</a>
		<a href="/notifications?filtre=non-lues"<?= $filtreNonLues ? ' aria-current="page"' : '' ?>>Non lues (<?= (int) $nbNonLues ?>)</a>
	</nav>

	<section class="carte" aria-label="Liste des notifications">
		<?php if ($notifications === []): ?>
			<div class="liste-vide">
				<?php if ($filtreNonLues): ?>
					<p><strong>Aucune notification non lue.</strong></p>
					<p><a href="/notifications">Voir toutes les notifications</a></p>
				<?php else: ?>
					<p><strong>Aucune notification pour l'instant.</strong></p>
					<p>Vous serez prévenu ici à chaque étape de vos commandes.</p>
				<?php endif; ?>
			</div>
		<?php else: ?>
			<ul class="liste-notifs">
				<?php foreach ($notifications as $n): ?>
					<?php $lue = $n['lu_at'] !== null; ?>
					<li class="<?= $lue ? 'notif-lue' : 'notif-non-lue' ?>">
						<span class="notif-pastille" aria-hidden="true"><?= $lue ? '' : '●' ?></span>
						<div class="notif-texte">
							<p><?php if (!$lue): ?><span class="visuellement-cache">Non lue : </span><?php endif; ?><?= e($n['message']) ?></p>
							<small class="doux"><?= e(date_fr($n['created_at'], true)) ?></small>
						</div>
						<div class="boutons">
							<?php if ($n['lien'] !== null): ?>
								<form method="post" action="/notifications/<?= (int) $n['id'] ?>/lue" class="en-ligne" data-anti-double>
									<?= Csrf::champ() ?>
									<input type="hidden" name="ouvrir" value="1">
									<button type="submit" class="bouton-contour">Voir</button>
								</form>
							<?php endif; ?>
							<?php if (!$lue): ?>
								<form method="post" action="/notifications/<?= (int) $n['id'] ?>/lue" class="en-ligne" data-anti-double>
									<?= Csrf::champ() ?>
									<button type="submit" class="lien-bouton">Marquer comme lue</button>
								</form>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ($pagination->nbPages() > 1): ?>
			<div class="pied-liste">
				<span><?= $pagination->premier() ?>–<?= $pagination->dernier() ?> sur <?= $pagination->total() ?></span>
				<nav class="pagination" aria-label="Pagination">
					<?php foreach ($pagination->pages() as $p): ?>
						<?php if ($p === null): ?>
							<span aria-hidden="true">…</span>
						<?php else: ?>
							<a href="<?= e($pagination->lien($p, $query, '/notifications')) ?>"<?= $p === $pagination->page() ? ' aria-current="page"' : '' ?>><?= $p ?></a>
						<?php endif; ?>
					<?php endforeach; ?>
				</nav>
			</div>
		<?php endif; ?>
	</section>
</div>
