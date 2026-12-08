<?php
/**
 * Vue : gestion/dashboard — maquette design/Dashboard.dc.html
 * Phase 13.1 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $prenom, $du, $au (DateTimeImmutable), $periode (date_debut, date_fin), $erreur, $parDefaut,
 *             $ca, $jours (date, ca), $top (nom, quantite), $aTraiter, $duJour, $stock, $ruptures, $faibles, $maintenant
 *
 * ⚠️ CSP : pas de style="…". Les barres sont des <rect> SVG dont la taille est donnée par des ATTRIBUTS
 * (x, y, width, height en %), et les couleurs par des classes de gestion.css.
 */
$fmtJour   = static fn (DateTimeImmutable $d) => $d->format('d/m');
$texteDu   = $du->format('Y') === $au->format('Y') ? $fmtJour($du) : $du->format('d/m/Y');
$texteAu   = $au->format('d/m/Y');
$sousTitre = $parDefaut ? '30 derniers jours' : "Du $texteDu au $texteAu";
$lienCommandes = '/gestion/commandes?' . http_build_query($periode);

/* Échelle du graphique en milliers d'Ariary : 3 graduations « rondes » (1, 2, 2,5 ou 5 × 10^n). */
$maxK = max(array_column($jours, 'ca')) / 1000;
$pas  = 1;
if ($maxK > 0) {
	$brut  = $maxK / 3;
	$puiss = 10 ** floor(log10($brut));
	foreach ([1, 2, 2.5, 5, 10] as $m) {
		if ($m * $puiss >= $brut) { $pas = $m * $puiss; break; }
	}
}
$echelle = $pas * 3; // en k Ar
$fmtK    = static fn (float $k) => str_replace('.', ',', (string) round($k, 1));
$nb      = count($jours);
$largeur = 100 / $nb;
// 5 dates sous l'axe : la première, la dernière et 3 entre les deux.
$reperes = array_values(array_unique(array_map(static fn ($k) => (int) round($k * ($nb - 1) / 4), range(0, 4))));

$maxTop = $top === [] ? 1 : max(array_column($top, 'quantite'));
$alertes = $ruptures !== [] || $faibles !== [] || $aTraiter['attente_24h'] > 0;
$liste = static fn (array $produits, bool $avecStock) => implode(', ', array_map(
	static fn ($p) => $p['nom'] . ($avecStock ? ' (' . $p['stock'] . ')' : ' (' . $p['reference'] . ')'), $produits
));
?>
<div class="gestion tableau-de-bord">
	<div class="gestion-entete entete-bas">
		<div class="titre-page titre-espace">
			<h1>Tableau de bord</h1>
			<span class="doux">Bonjour <?= e($prenom) ?> — voici l'activité du magasin.</span>
		</div>
		<!-- Période en GET : elle reste dans l'URL (favori, F5, lien partagé). -->
		<form class="periode" method="get" action="/gestion" aria-label="Période">
			<div class="filtre"><label for="du">Du</label><input id="du" name="du" type="date" value="<?= e($du->format('Y-m-d')) ?>" max="<?= e($maintenant->format('Y-m-d')) ?>"></div>
			<div class="filtre"><label for="au">Au</label><input id="au" name="au" type="date" value="<?= e($au->format('Y-m-d')) ?>"></div>
			<button type="submit" class="bouton-noir">Appliquer</button>
		</form>
	</div>
	<?php include __DIR__ . '/../layout/flash.php'; ?>
	<?php if ($erreur !== null): ?>
		<div class="flash flash-alerte" role="alert"><?= icone_message('alerte') ?><span><?= e($erreur) ?></span></div>
	<?php endif; ?>

	<section class="indicateurs" aria-label="Indicateurs clés">
		<div class="indicateur indicateur-sombre">
			<span class="indicateur-libelle">Chiffre d'affaires</span>
			<strong><?= e(montant($ca)) ?></strong>
			<small>Du <?= e($texteDu) ?> au <?= e($texteAu) ?> · source : commandes enregistrées, hors annulées</small>
			<a href="<?= e($lienCommandes) ?>">Voir les commandes →</a>
		</div>
		<div class="indicateur">
			<span class="indicateur-libelle"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#7A4D00" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>Commandes à traiter</span>
			<strong><?= (int) $aTraiter['total'] ?></strong>
			<small>En attente (<?= (int) $aTraiter['en_attente'] ?>) ou confirmées (<?= (int) $aTraiter['confirmee'] ?>) · au <?= e($maintenant->format('d/m/Y, H:i')) ?>
				<br><a class="lien-discret" href="/gestion/commandes?<?= e(http_build_query(['date_debut' => $maintenant->format('Y-m-d'), 'date_fin' => $maintenant->format('Y-m-d')])) ?>">Commandes du jour : <?= (int) $duJour ?></a></small>
			<a href="/gestion/commandes?statut=a_traiter">Traiter les commandes →</a>
		</div>
		<div class="indicateur">
			<span class="indicateur-libelle"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B42318" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2z"></path><path d="M12 10v5M12 18h.01"></path></svg>Produits en rupture ou sous le seuil</span>
			<strong><?= $stock['rupture'] + $stock['faible'] ?></strong>
			<small><?= (int) $stock['rupture'] ?> en rupture, <?= (int) $stock['faible'] ?> sous le seuil d'alerte · source : stock actuel</small>
			<a href="/gestion/produits?stock=faible">Voir les produits →</a>
		</div>
	</section>

	<div class="rangee">
		<section class="panneau panneau-large" aria-labelledby="titre-ca">
			<div class="panneau-titre">
				<h2 id="titre-ca">Chiffre d'affaires par jour</h2>
				<span>En milliers d'Ariary · <?= e($sousTitre) ?></span>
			</div>
			<?php if ($maxK <= 0): ?>
				<p class="liste-vide">Aucune vente sur cette période.</p>
			<?php else: ?>
				<div class="graphique" aria-hidden="true">
					<div class="graduations"><span><?= $fmtK($echelle) ?></span><span><?= $fmtK($pas * 2) ?></span><span><?= $fmtK($pas) ?></span><span>0</span></div>
					<div class="graphique-zone">
						<svg class="barres" width="100%" height="220" preserveAspectRatio="none">
							<?php foreach ($jours as $i => $j): ?>
								<?php $h = round($j['ca'] / 1000 / $echelle * 100, 2); ?>
								<rect class="<?= $i === $nb - 1 ? 'barre-actuelle' : 'barre' ?>" x="<?= round($i * $largeur + $largeur * 0.1, 3) ?>%" y="<?= 100 - $h ?>%" width="<?= round($largeur * 0.8, 3) ?>%" height="<?= $h ?>%" rx="2"><title><?= e($fmtJour($j['date']) . ' : ' . $fmtK($j['ca'] / 1000) . ' k Ar') ?></title></rect>
							<?php endforeach; ?>
						</svg>
						<div class="axe-dates"><?php foreach ($reperes as $k): ?><span><?= e($fmtJour($jours[$k]['date'])) ?></span><?php endforeach; ?></div>
					</div>
				</div>
			<?php endif; ?>
			<!-- Les mêmes chiffres pour les lecteurs d'écran (le graphique est aria-hidden). -->
			<table class="visuellement-cache">
				<caption>Chiffre d'affaires par jour, en Ariary, du <?= e($texteDu) ?> au <?= e($texteAu) ?></caption>
				<thead><tr><th scope="col">Jour</th><th scope="col">Chiffre d'affaires</th></tr></thead>
				<tbody>
					<?php foreach ($jours as $j): ?>
						<tr><td><?= e($j['date']->format('d/m/Y')) ?></td><td><?= e(montant($j['ca'])) ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>

		<section class="panneau" aria-labelledby="titre-top">
			<div class="panneau-titre">
				<h2 id="titre-top">Top 5 des produits vendus</h2>
				<span>Quantités · même période</span>
			</div>
			<?php if ($top === []): ?>
				<p class="liste-vide">Aucun produit vendu sur cette période.</p>
			<?php else: ?>
				<ol class="top-produits">
					<?php foreach ($top as $t): ?>
						<li>
							<span class="top-ligne"><span><?= e($t['nom']) ?></span><strong><?= (int) $t['quantite'] ?><span class="visuellement-cache"> vendus</span></strong></span>
							<svg aria-hidden="true" class="jauge" width="100%" height="10"><rect class="jauge-fond" width="100%" height="10" rx="5"></rect><rect class="jauge-valeur" width="<?= round($t['quantite'] / $maxTop * 100, 1) ?>%" height="10" rx="5"></rect></svg>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</section>
	</div>

	<div class="rangee">
		<section class="panneau panneau-large panneau-serre" aria-labelledby="titre-alertes">
			<h2 id="titre-alertes">Alertes</h2>
			<?php if (!$alertes): ?>
				<p class="alerte alerte-ok"><?= icone_message('succes') ?><span>Aucune alerte : pas de rupture, pas de stock faible, pas de commande en attente depuis plus de 24 h.</span></p>
			<?php endif; ?>
			<?php if ($ruptures !== []): ?>
				<a class="alerte alerte-rouge" href="/gestion/produits?stock=rupture">
					<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2z"></path><path d="M12 10v5M12 18h.01"></path></svg>
					<span><strong>Rupture :</strong> <?= e($liste($ruptures, false)) ?><?= $stock['rupture'] > count($ruptures) ? ' et ' . ($stock['rupture'] - count($ruptures)) . ' autre(s)' : '' ?></span><span aria-hidden="true">→</span>
				</a>
			<?php endif; ?>
			<?php if ($faibles !== []): ?>
				<a class="alerte alerte-jaune" href="/gestion/produits?stock=faible">
					<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 7l9-4 9 4-9 4z"></path><path d="M3 7v10l9 4 9-4V7"></path></svg>
					<span><strong>Stock faible :</strong> <?= e($liste($faibles, true)) ?><?= $stock['faible'] > count($faibles) ? ' et ' . ($stock['faible'] - count($faibles)) . ' autre(s)' : '' ?></span><span aria-hidden="true">→</span>
				</a>
			<?php endif; ?>
			<?php if ($aTraiter['attente_24h'] > 0): ?>
				<a class="alerte alerte-jaune" href="/gestion/commandes?statut=en_attente">
					<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
					<span><strong><?= (int) $aTraiter['attente_24h'] ?> commande<?= $aTraiter['attente_24h'] > 1 ? 's' : '' ?></strong> en attente depuis plus de 24 h</span><span aria-hidden="true">→</span>
				</a>
			<?php endif; ?>
		</section>

		<section class="panneau panneau-raccourcis" aria-labelledby="titre-raccourcis">
			<h2 id="titre-raccourcis">Raccourcis</h2>
			<a class="raccourci raccourci-principal" href="/gestion/produits/nouveau"><span aria-hidden="true">+</span>Nouveau produit</a>
			<a class="raccourci" href="/gestion/clients/nouveau"><span aria-hidden="true">+</span>Nouveau client</a>
			<a class="raccourci" href="/gestion/commandes?statut=confirmee">Commandes à préparer</a>
		</section>
	</div>
</div>
