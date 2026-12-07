# TO-DO de B — ETU004250

> **Rôle dans le binôme** : design, navigation, catalogue, panier, commandes.
>
> - Ce fichier ne contient **que mes tâches**. Je coche ici, et **seulement ici**.
> - Le détail de chaque tâche (code, SQL, pièges, tests) est dans [TO-DO.md](TO-DO.md), à la phase indiquée.
> - Les tâches **[A+B]** se font avec ETU004169 : je les coche quand j'ai fait ma part.
> - Les tâches de mon binôme sont dans [TO-DO-ETU004169.md](TO-DO-ETU004169.md) : je n'y touche pas.
>
> **Légende** : `[ ]` à faire · `[~]` en cours · `[x]` terminé · `[!]` bloqué (écrire pourquoi à côté)

---

## Phase 1 — Organiser le binôme

- [ ] **[A+B]** Choisir le nom du supermarché et du projet → en-tête de `Flightphp-Avancement-20260712.md`
- [ ] **[A+B]** Lire ensemble le cahier des charges et les 10 besoins fondamentaux
- [ ] **[A+B]** Valider le tableau des rôles (0.2) et le tableau des droits (2.3)
- [ ] **[A+B]** Se répartir les pistes de recherche (2.4)
- [ ] Accepter l'invitation GitHub, cloner le dépôt, `composer install`
- [ ] Copier `app/config/config_sample.php` → `app/config/config.php`
- [ ] **[A+B]** Écrire les règles Git dans le `README.md` (branches, pas de push direct sur `master`, messages de commit)
- [ ] Installer PHP ≥ 8.0, Composer, `pdo_sqlite` ; noter les versions dans le fichier d'avancement
- [ ] **[A+B]** `composer start` → la page d'accueil Flight s'affiche
- [ ] **[A+B]** Lire `bootstrap.php`, `config.php`, `services.php`, `routes.php` ; écrire le chemin d'une requête en 3 lignes

## Phase 2 — Concevoir

- [ ] **[A+B]** Dessiner le modèle de données → `docs/modele-donnees.png`
- [ ] **[A+B]** Lister attributs, types, clés, contraintes de chaque entité
- [ ] **[A+B]** Valider les transitions de statut d'une commande (2.2)
- [ ] Note de recherche — mes pistes (3 à 5 lignes + source) dans `docs/note-de-recherche.md` :
  - [ ] Route ; adresse inexistante
  - [ ] Pagination côté client ou serveur ; trier et filtrer sans tout charger
  - [ ] Problème N+1 ; identifiant inexistant
  - [ ] États à prévoir par écran ; erreur sans détail technique
  - [ ] Organiser un menu ; tri par cartes
  - [ ] Charte graphique ; grille, espacement, hiérarchie typographique
  - [ ] Contraste minimal ; taille d'une zone tactile (**valeurs chiffrées → source obligatoire**, ex. WCAG 2.2)
  - [ ] Design system ; états d'un composant
  - [ ] **[A+B]** Outils de maquette ; test avec peu d'utilisateurs
- [ ] **[A+B]** Section « Points laissés ouverts » de la note de recherche
- [ ] Relire les pistes de ETU004169
- [ ] Charte graphique : couleurs (principales + états), polices, échelle d'espacement
- [ ] Maquettes : accueil, catalogue, fiche produit, panier, commander, mes commandes, liste back-office, formulaire produit, détail commande, tableau de bord → `docs/maquettes/`
- [ ] États de chaque composant : normal, survol, focus, désactivé, erreur, chargement, vide
- [ ] **[A+B]** Mini-test de la maquette du panier avec 2 ou 3 camarades

## Phase 3 — Données de démonstration

- [ ] `DATA-BASE/seed.sql` : 1 admin, 1 gestionnaire, 4 clients avec compte, 2 sans compte
- [ ] 6 catégories, ~40 produits réalistes (3 sous le seuil, 1 en rupture)
- [ ] ~15 commandes sur 30 jours, tous les statuts, dont 1 annulée
- [ ] Mots de passe hachés (`password_hash`), jamais en clair
- [ ] `DATA-BASE/seed_masse.php` : 5 000 produits
- [ ] ✅ Tests de la phase 3 (`GROUP BY statut`, RESTRICT, CHECK)

## Phase 5 — Utilitaires

- [ ] `Flash.php` : `ajouter`, `recuperer` (pattern PRG)
- [ ] `Panier.php` : id + quantités seulement (jamais de prix) ; `ajouter`, `modifier`, `retirer`, `vider`, `contenu`, `nbArticles`
- [ ] `helpers.php` : `e()`, `montant()`, `date_fr()` (UTC → Antananarivo), `libelle_statut()` ; chargé dans `bootstrap.php`
- [ ] 🔁 Relire `Auth`, `Csrf`, `Validator` de ETU004169

## Phase 6 — Layout, navigation, erreurs

- [ ] `BaseController::afficher()` (vue dans le layout)
- [ ] `layout/layout.php` (viewport, CSS, menu, Ariane, flash, script avec `nonce`)
- [ ] `layout/menu.php` : un menu par rôle (visiteur, client, gestionnaire, admin), badge 🛒, page courante, recherche
- [ ] `layout/flash.php` (icône + texte + couleur, bouton ×, `role="alert"`), `breadcrumb.php`, `pagination.php`
- [ ] Pages `errors/404.php`, `403.php`, `500.php` (sans layout, code d'incident, erreur loggée)
- [ ] `style.css` : variables de la charte, contraste ≥ 4.5:1, grille responsive des cartes, tableaux qui défilent
- [ ] ✅ `/nimporte-quoi` → 404 ; menu testé avec chaque rôle (dès que la phase 7 de ETU004169 est poussée)

## Phase 10 — Catégories et produits (back-office)

- [ ] 🔁 Relire d'abord la phase 9 (clients) de ETU004169 : c'est le modèle à recopier
- [ ] `CategoryModel` + `CategoryController` + vues (nb de produits par catégorie, nom unique)
- [ ] `ProductModel` : `construireWhere` (q, catégorie, prix, stock, en vente), `lister` avec `JOIN`, `compter`, `trouver`, `creer`, `modifier`, `referenceExiste`, `ajusterStock`
- [ ] `ProductController` + vues : liste (badges stock), détail (ventes récentes), formulaire
- [ ] (Bonus) Upload d'image sécurisé (`finfo`, 2 Mo, nom aléatoire)
- [ ] `app.js` : recherche avec délai 300 ms, anti double envoi, confirmation `data-confirmer`
- [ ] Placer mes routes dans le groupe `/gestion` une fois les middlewares de ETU004169 poussés
- [ ] ✅ Tests de la phase 10 (5 000 produits rapides, filtres combinés, référence en double, faux `.jpg`)

## Phase 11 — Boutique : catalogue public et panier

- [ ] `CatalogueController` : accueil, catalogue (filtres, tri, pagination), fiche produit (404 si supprimé ou hors vente)
- [ ] Cartes produit (image, prix, unité, rupture, bouton « Ajouter »), liste vide avec action
- [ ] `PanierController` : index, ajouter, modifier, retirer, vider (tous en POST sauf index)
- [ ] Contrôles serveur à l'ajout : produit existe, en vente, quantité ≤ stock et ≤ maximum
- [ ] Affichage du panier : prix relus en BDD en une requête, alerte si stock baissé ou produit retiré
- [ ] Totaux, frais de livraison, minimum de commande, panier vide
- [ ] ✅ Tests de la phase 11 (panier visiteur, quantité trafiquée, prix modifié en back-office)

## Phase 12 — Commandes (cœur métier)

- [ ] **En premier** : `OrderModel::total(array $filtres)` (même WHERE que la liste) → prévenir ETU004169 (tableau de bord)
- [ ] `CommandeService::passer()` : transaction, stock décrémenté sous condition, total calculé serveur, `jeton_envoi`, prix copiés, numéro, historique
- [ ] Double envoi (`23000` sur `jeton_envoi`) → renvoie la commande déjà créée
- [ ] `CommandeService::annuler()` (stock remis) et `changerStatut()` (liste blanche des transitions)
- [ ] `CommandeClientController` : commander, mes commandes, détail (propriété), annuler si en attente
- [ ] Page de confirmation de commande
- [ ] `OrderController` (gestion) : liste filtrée + total, détail avec historique, changement de statut, annulation avec motif
- [ ] **[A+B]** Fournir `CommandeService::passer()` à ETU004169 pour la commande téléphonique
- [ ] ✅ Tests de la phase 12 (stock, double clic, dernier article dans 2 onglets, annulation, prix trafiqué, transition interdite)

## Phase 15 — Suppression (ma part)

- [ ] `supprimer`, `restaurer`, `supprimerDefinitivement`, `listerSupprimes` dans `ProductModel` et `CategoryModel`
- [ ] Règles : catégorie non vide refusée ; produit déjà commandé jamais supprimé définitivement
- [ ] Vérifier `AND deleted_at IS NULL` dans **mes** modèles (catalogue public compris)
- [ ] Boutons « Supprimer » avec `data-confirmer` sur mes écrans

## Phase 17 — Notifications et retours

- [ ] Appeler `NotificationModel::creer()` (de ETU004169) depuis `CommandeService` : reçue, confirmée, prête, livrée, annulée
- [ ] Vérifier sur **mes** écrans : succès précis, erreurs humaines, chargement, liste/panier vide, accessibilité

## Phase 18 — Finitions et livrables

- [ ] 🔁 Relire **tout le code de ETU004169** avec la checklist de sécurité (18.1)
- [ ] Tester un produit nommé `<script>alert(1)</script>` partout où il s'affiche
- [ ] `DATA-BASE/seed.sql` final
- [ ] Maquettes finales dans `docs/maquettes/`
- [ ] **[A+B]** Note de recherche complète (sources + points ouverts)
- [ ] **[A+B]** `Flightphp-Avancement-20260712.md` rempli (journal de séance, répartition, bilan)
- [ ] **[A+B]** `git clone` propre → l'application marche sur les deux machines
- [ ] Faire **seul** la démonstration complète (18.2), y compris les parties de ETU004169

---

## Mon journal

| Date | Fait | Reste à faire | Blocage / besoin de ETU004169 |
|---|---|---|---|
| … | … | … | … |
