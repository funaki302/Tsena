<?php
/**
 * Vue : layout/entete — en-tête de la boutique, copie de design/ShopHeader.dc.html.
 * Écrit par A — ETU004169 (pour les pages de compte, profil et notifications) ; B le réutilise tel quel.
 *
 * Bandeau (livraison, minimum de commande, lus dans config.php) · logo · navigation · recherche (GET /catalogue)
 * · panier · cloche des notifications et prénom (connecté) OU Connexion / Inscription (visiteur).
 */
use app\models\NotificationModel;
use app\utils\{Auth, Csrf, Panier};

$app         = \Flight::app();
$configApp   = $app->get('config')['app'] ?? [];
$utilisateur = Auth::utilisateur();
$chemin      = parse_url($app->request()->url, PHP_URL_PATH) ?: '/';
$actif       = match (true) {
	$chemin === '/'                                => 'accueil',
	str_starts_with($chemin, '/catalogue'), str_starts_with($chemin, '/produit') => 'catalogue',
	str_starts_with($chemin, '/mes-commandes')     => 'commandes',
	str_starts_with($chemin, '/panier')            => 'panier',
	str_starts_with($chemin, '/notifications')     => 'notifications',
	str_starts_with($chemin, '/profil')            => 'profil',
	$chemin === '/connexion'                       => 'connexion',
	$chemin === '/inscription'                     => 'inscription',
	default                                        => '',
};
$courant  = static fn (string $cle) => $actif === $cle ? ' aria-current="page"' : '';
$nbPanier = method_exists(Panier::class, 'nbArticles') ? (int) Panier::nbArticles() : 0;
$nbNotifs = $utilisateur !== null ? (new NotificationModel($app))->nonLues((int) $utilisateur['id']) : 0;
$recherche = $app->request()->query['q'] ?? '';
?>
<header class="boutique-entete">
	<div class="bandeau">
		<span>Livraison dans Antananarivo : <?= e(montant($configApp['frais_livraison'] ?? 0)) ?> · Retrait gratuit en magasin · Commande minimum <?= e(montant($configApp['commande_minimum'] ?? 0)) ?></span>
		<a href="/catalogue">Voir le catalogue</a>
	</div>
	<div class="entete-ligne">
		<a class="logo" href="/">Tsena<span>.</span></a>
		<nav class="nav-principale" aria-label="Navigation principale">
			<a href="/"<?= $courant('accueil') ?>>Accueil</a>
			<a href="/catalogue"<?= $courant('catalogue') ?>>Catalogue</a>
			<?php if ($utilisateur !== null && $utilisateur['role'] === 'client'): ?>
				<a href="/mes-commandes"<?= $courant('commandes') ?>>Mes commandes</a>
			<?php endif; ?>
		</nav>
		<form class="recherche" role="search" method="get" action="/catalogue">
			<label for="q-entete" class="visuellement-cache">Rechercher un produit</label>
			<input id="q-entete" name="q" type="search" maxlength="100" value="<?= e(is_string($recherche) ? $recherche : '') ?>" placeholder="Que cherchez-vous ? riz, huile, savon…">
			<button type="submit" aria-label="Rechercher">
				<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg>
			</button>
		</form>
		<div class="entete-icones">
			<a class="icone-lien" href="/panier" aria-label="Panier, <?= $nbPanier ?> article<?= $nbPanier > 1 ? 's' : '' ?>"<?= $courant('panier') ?>>
				<svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2"></path><circle cx="10" cy="20.5" r="1.2"></circle><circle cx="17" cy="20.5" r="1.2"></circle></svg>
				<?php if ($nbPanier > 0): ?><span class="pastille-nombre" aria-hidden="true"><?= $nbPanier ?></span><?php endif; ?>
			</a>
			<?php if ($utilisateur !== null): ?>
				<a class="icone-lien" href="/notifications" aria-label="Notifications, <?= $nbNotifs ?> non lue<?= $nbNotifs > 1 ? 's' : '' ?>"<?= $courant('notifications') ?>>
					<svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"></path><path d="M10 20.5a2 2 0 0 0 4 0"></path></svg>
					<?php if ($nbNotifs > 0): ?><span class="pastille-point"></span><?php endif; ?>
				</a>
				<a class="entete-personne" href="<?= $utilisateur['role'] === 'client' ? '/profil' : '/gestion' ?>"<?= $utilisateur['role'] === 'client' ? $courant('profil') : '' ?>>
					<span class="avatar" aria-hidden="true"><?= e(initiales($utilisateur['prenom'], $utilisateur['nom'])) ?></span>
					<?= e($utilisateur['prenom']) ?><span class="visuellement-cache"> — <?= $utilisateur['role'] === 'client' ? 'mon profil' : 'espace gestion' ?></span>
				</a>
				<form class="entete-deconnexion" method="post" data-anti-double="Déconnexion…" action="/deconnexion">
					<?= Csrf::champ() ?>
					<button type="submit">Déconnexion</button>
				</form>
			<?php else: ?>
				<a class="lien-connexion" href="/connexion"<?= $courant('connexion') ?>>Connexion</a>
				<a class="bouton-inscription" href="/inscription"<?= $courant('inscription') ?>>Inscription</a>
			<?php endif; ?>
		</div>
	</div>
</header>
