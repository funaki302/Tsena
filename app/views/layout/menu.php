<?php
/**
 * Vue : layout/menu — barre latérale de la gestion, copie de design/GestionSidebar.dc.html.
 * Phase 6.3 du TO-DO — responsable : B — ETU004250 (écrit en avance par A — ETU004169).
 *
 * Le lien actif vient de l'URL ; la section « Administration » n'existe que pour l'admin
 * (cacher un lien ne protège rien : AdminMiddleware vérifie côté serveur) [Besoin 2].
 * Pastille rouge de « Commandes » = commandes à traiter (en attente ou confirmées).
 */
use app\models\NotificationModel;
use app\utils\{Auth, Csrf};

$app         = \Flight::app();
$utilisateur = Auth::utilisateur();
$estAdmin    = Auth::estAdmin();
$chemin      = rtrim(parse_url($app->request()->url, PHP_URL_PATH) ?: '/', '/') ?: '/';
$dans        = static fn (string $prefixe) => $chemin === $prefixe || str_starts_with($chemin, $prefixe . '/');
$courant     = static fn (bool $actif) => $actif ? ' aria-current="page"' : '';

$aTraiter = (int) $app->db()->fetchField("SELECT COUNT(*) FROM orders WHERE statut IN ('en_attente', 'confirmee')");
$nbNotifs = (new NotificationModel($app))->nonLues((int) $utilisateur['id']);

/** Icônes 20 px, trait 1,8 (maquette). */
$icone = static fn (string $traits) => '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $traits . '</svg>';
?>
<aside class="barre-laterale">
	<div class="bl-marque">
		<a href="/gestion">Tsena<span>.</span></a>
		<small><?= $estAdmin ? 'Espace administration' : 'Espace gestion' ?></small>
	</div>

	<nav class="bl-nav" aria-label="Menu gestion">
		<a class="bl-lien" href="/gestion"<?= $courant($chemin === '/gestion') ?>>
			<?= $icone('<rect x="3" y="3" width="7" height="9" rx="1.5"></rect><rect x="14" y="3" width="7" height="5" rx="1.5"></rect><rect x="14" y="12" width="7" height="9" rx="1.5"></rect><rect x="3" y="16" width="7" height="5" rx="1.5"></rect>') ?>
			Tableau de bord
		</a>
		<a class="bl-lien" href="/gestion/commandes"<?= $courant($dans('/gestion/commandes')) ?>>
			<?= $icone('<path d="M6 3h12l1 4H5z"></path><path d="M5 7v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7"></path><path d="M9 11a3 3 0 0 0 6 0"></path>') ?>
			<span class="bl-libelle">Commandes</span>
			<?php if ($aTraiter > 0): ?><span class="bl-badge"><?= $aTraiter ?><span class="visuellement-cache"> à traiter</span></span><?php endif; ?>
		</a>
		<a class="bl-lien" href="/gestion/produits"<?= $courant($dans('/gestion/produits')) ?>>
			<?= $icone('<path d="M3 7l9-4 9 4-9 4z"></path><path d="M3 7v10l9 4 9-4V7"></path><path d="M12 11v10"></path>') ?>
			Produits
		</a>
		<a class="bl-lien" href="/gestion/categories"<?= $courant($dans('/gestion/categories')) ?>>
			<?= $icone('<path d="M3 6h7l2 2h9v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"></path>') ?>
			Catégories
		</a>
		<a class="bl-lien" href="/gestion/clients"<?= $courant($dans('/gestion/clients')) ?>>
			<?= $icone('<circle cx="9" cy="8" r="3.5"></circle><path d="M2.5 20a6.5 6.5 0 0 1 13 0"></path><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"></path>') ?>
			Clients
		</a>
	</nav>

	<?php if ($estAdmin): ?>
		<nav class="bl-nav" aria-labelledby="bl-admin">
			<span class="bl-titre" id="bl-admin">Administration</span>
			<a class="bl-lien" href="/admin/comptes"<?= $courant($dans('/admin/comptes')) ?>>
				<?= $icone('<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"></path><path d="M9 12l2 2 4-4"></path>') ?>
				Comptes et rôles
			</a>
			<a class="bl-lien" href="/admin/corbeille"<?= $courant($dans('/admin/corbeille')) ?>>
				<?= $icone('<path d="M4 7h16M10 11v6M14 11v6"></path><path d="M6 7l1 13h10l1-13M9 7V4h6v3"></path>') ?>
				Corbeille
			</a>
			<a class="bl-lien" href="/admin/journal"<?= $courant($dans('/admin/journal')) ?>>
				<?= $icone('<path d="M6 3h9l4 4v14H6z"></path><path d="M9 11h7M9 15h7M9 7h4"></path>') ?>
				Journal des actions
			</a>
		</nav>
	<?php endif; ?>

	<div class="bl-bas">
		<a class="bl-lien" href="/notifications"<?= $courant($dans('/notifications')) ?>>
			<?= $icone('<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"></path><path d="M10 20.5a2 2 0 0 0 4 0"></path>') ?>
			<span class="bl-libelle">Notifications</span>
			<?php if ($nbNotifs > 0): ?><span class="bl-badge"><?= $nbNotifs ?><span class="visuellement-cache"> non lue<?= $nbNotifs > 1 ? 's' : '' ?></span></span><?php endif; ?>
		</a>
		<a class="bl-lien" href="/profil"<?= $courant($dans('/profil')) ?>>
			<span class="avatar-noir" aria-hidden="true"><?= e(initiales($utilisateur['prenom'], $utilisateur['nom'])) ?></span>
			<span class="bl-personne">
				<strong><?= e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></strong>
				<small><?= $estAdmin ? 'Administrateur' : 'Gestionnaire' ?> · Mon profil</small>
			</span>
		</a>
		<form method="post" data-anti-double="Déconnexion…" action="/deconnexion">
			<?= Csrf::champ() ?>
			<button type="submit" class="bl-lien">
				<?= $icone('<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"></path><path d="M10 16l-4-4 4-4M6 12h10"></path>') ?>
				Déconnexion
			</button>
		</form>
	</div>
</aside>
