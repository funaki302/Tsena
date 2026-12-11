# Note de recherche — ETU004169 et ETU004250

La première partie contient les pistes de ETU004169, la deuxième celles de ETU004250. Chaque piste donne une réponse courte et au moins une source.

## Pistes de ETU004169

### Stocker un mot de passe en sécurité

On ne garde jamais un mot de passe en clair, ni chiffré d'une façon qu'on peut inverser. On garde seulement son « hachage », fait avec une fonction prévue pour ça. À la connexion, on compare le mot de passe tapé avec ce hachage. Dans Tsena : `password_hash()` à l'enregistrement, `password_verify()` à la connexion, et `password_needs_rehash()` pour mettre à jour un ancien hachage.

Sources : [PHP — password_hash](https://www.php.net/manual/fr/function.password-hash.php) ; [OWASP — Password Storage Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html).

### Session ou jeton : quelle différence ?

Avec une session, les informations restent sur le serveur ; le navigateur garde seulement un numéro de session dans un cookie. Avec un jeton (par exemple un JWT), c'est le client qui présente une preuve à chaque demande ; elle peut contenir elle-même les informations. Un jeton est pratique pour une API, mais il est plus dur à annuler avant sa fin. Tsena est un site classique : il utilise la session PHP, avec un cookie `HttpOnly` et `SameSite`, et un nouveau numéro de session après la connexion.

Sources : [OWASP — Session Management Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html) ; [IETF — RFC 7519 (JWT)](https://www.rfc-editor.org/rfc/rfc7519).

### Authentification et autorisation

L'authentification répond à « qui es-tu ? » : on vérifie l'identité (e-mail et mot de passe). L'autorisation répond à « as-tu le droit ? » : on décide ce que cette personne peut voir ou faire, selon son rôle. On peut être bien connecté et quand même ne pas avoir le droit d'ouvrir une page.

Sources : [OWASP — Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html) ; [OWASP — Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).

### Où vérifier les droits ?

Toujours sur le serveur, à chaque demande. Cacher un bouton ne protège rien : on peut taper l'adresse à la main. Dans Tsena, les routes sont protégées par des middlewares (connecté, gestionnaire, administrateur), et chaque contrôleur vérifie aussi que la donnée appartient bien à la personne (un client ne voit que ses commandes). Le rôle n'est jamais lu dans un champ envoyé par le navigateur.

Source : [OWASP — Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).

### Où valider les données ?

Les contrôles dans le navigateur (`required`, `type="email"`…) aident l'utilisateur, mais on peut les contourner. La vraie vérification se fait sur le serveur, avant d'écrire quoi que ce soit en base. Dans Tsena, chaque formulaire passe par une classe de validation ; en cas d'erreur, la page revient avec le message près du champ et la saisie gardée.

Sources : [OWASP — Input Validation Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html) ; [MDN — Validation des formulaires](https://developer.mozilla.org/fr/docs/Learn_web_development/Extensions/Forms/Form_validation).

### Comment éviter le double envoi ?

Trois protections ensemble. Le bouton est bloqué après le premier clic. Après un envoi réussi, le serveur redirige vers une autre page (« POST puis redirection »), donc actualiser ne renvoie pas le formulaire. Pour une commande, un numéro unique est envoyé avec le formulaire et la base refuse deux commandes avec le même numéro (contrainte `UNIQUE`).

Sources : [MDN — Redirections HTTP (303 See Other)](https://developer.mozilla.org/fr/docs/Web/HTTP/Status/303) ; [MDN — Idempotence](https://developer.mozilla.org/fr/docs/Glossary/Idempotent).

### Suppression logique ou définitive ?

La suppression logique ne retire pas la ligne : on remplit une date `deleted_at`. L'élément disparaît des listes, mais on peut le retrouver dans la corbeille et le restaurer. La suppression définitive efface vraiment la ligne. Tsena utilise la suppression logique pour les produits, catégories, clients et comptes ; la suppression définitive n'est possible que si rien n'est encore lié à l'élément.

Source : [SQLite — DELETE](https://www.sqlite.org/lang_delete.html).

### Que devient une donnée liée ?

Les clés étrangères protègent les liens entre tables. `ON DELETE RESTRICT` refuse d'effacer une ligne encore utilisée : par exemple, un produit présent dans une commande ne peut pas être effacé, pour garder l'historique. `ON DELETE CASCADE` efface aussi les lignes liées : Tsena l'utilise seulement pour des données sans valeur seules (jetons, notifications d'un compte).

Source : [SQLite — Foreign Key Support](https://www.sqlite.org/foreignkeys.html).

### Quels indicateurs pour ce métier ?

Pour une supérette, il faut surtout savoir : combien on vend (chiffre d'affaires sur une période), ce qu'il reste à faire (commandes en attente, commandes en retard) et ce qu'il faut racheter (produits en rupture ou sous le seuil). Le tableau de bord de Tsena montre ces chiffres, et chaque alerte mène vers la liste filtrée.

Source : [Cahier des charges Tsena — fonctionnalités attendues](../CAHIER-DECHARGE/Cahier_des_charges_application.md).

### Quel graphique pour quelle donnée ?

Pour une évolution dans le temps (ventes par jour), on prend des barres verticales ou une courbe. Pour comparer des éléments entre eux (produits les plus vendus), des barres horizontales se lisent mieux. On évite le camembert quand il y a beaucoup de parts ou des parts proches. Les mêmes chiffres doivent aussi exister en texte, pour les lecteurs d'écran ; c'est le cas dans Tsena.

Sources : [Financial Times — Visual Vocabulary](https://github.com/Financial-Times/chart-doctor/tree/main/visual-vocabulary) ; [W3C — Complex Images](https://www.w3.org/WAI/tutorials/images/complex/).

### Quelles modifications demandent une vérification supplémentaire ?

Les changements qui permettent de prendre le compte : mot de passe et adresse e-mail. Dans Tsena, il faut retaper le mot de passe actuel. La nouvelle adresse ne remplace l'ancienne qu'après un clic sur le lien reçu à la nouvelle adresse, et l'ancienne adresse est prévenue. Ainsi, quelqu'un qui a volé une session ne peut pas prendre le compte facilement.

Source : [OWASP — Authentication Cheat Sheet (Require re-authentication for sensitive features)](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).

### Que désigne un persona ? Un parcours utilisateur ?

Un persona est un utilisateur imaginaire mais réaliste, construit à partir de ce qu'on sait des vrais utilisateurs : ses buts, son matériel, ses difficultés. Il aide à décider pour quelqu'un de précis. Un parcours utilisateur raconte, étape par étape, ce que fait cette personne pour atteindre un but (par exemple « commander un panier sur téléphone »), avec ce qu'elle pense et où elle peut bloquer.

Sources : [Nielsen Norman Group — Personas](https://www.nngroup.com/articles/persona/) ; [Nielsen Norman Group — Journey Mapping 101](https://www.nngroup.com/articles/journey-mapping-101/).

## Pistes de ETU004250

## Routes et adresses inexistantes

Une route associe une méthode HTTP et un motif d’URL à une action de l’application, par exemple un contrôleur Flight. L’ordre des déclarations compte lorsque plusieurs motifs peuvent correspondre : les chemins spécifiques doivent précéder les paramètres génériques. Si la page ou la ressource demandée n’existe pas, l’application renvoie un statut HTTP 404 et propose un chemin de retour sans révéler de détails techniques.

Sources : [Flight PHP — Routing](https://docs.flightphp.com/learn/routing?lang=en) ; [MDN — 404 Not Found](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/404).

## Pagination, tri et filtres

Pour une liste volumineuse, le serveur applique les filtres et le tri dans la requête SQL, puis ne récupère que la page demandée avec `LIMIT` et `OFFSET`. La pagination côté navigateur obligerait à charger toutes les lignes avant de les découper et ne convient donc pas à la liste de 5 000 produits prévue. Les valeurs sont liées par paramètres ; les noms de colonnes de tri proviennent d’une liste blanche, et les filtres restent dans les paramètres GET pour survivre au rafraîchissement et au partage du lien.

Sources : [SQLite — SELECT, ORDER BY et LIMIT](https://www.sqlite.org/lang_select.html) ; [OWASP — SQL Injection Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html).

## Problème N+1 et identifiant inexistant

Le problème N+1 apparaît quand une requête charge une liste, puis qu’une requête supplémentaire est exécutée pour chaque élément afin de charger ses données liées. Il faut regrouper les lectures liées avec un `JOIN` ou une sous-requête agrégée, plutôt que d’interroger la base dans une boucle. Si un identifiant ne correspond à aucune ressource accessible, l’écran renvoie une 404 avec une action de retour, sans exposer de trace SQL.

Sources : [Microsoft Learn — Lazy loading et problème N+1](https://learn.microsoft.com/en-us/ef/core/querying/related-data/lazy) ; [MDN — 404 Not Found](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/404).

## États d’écran et présentation des erreurs

Chaque écran prévoit un état normal, un état vide avec une action utile, un état de chargement et un état d’erreur. Une erreur de formulaire identifie le champ concerné et décrit en texte ce qui doit être corrigé ; la couleur seule ne suffit pas. Les messages de succès, d’attente ou d’erreur doivent aussi être exposés aux technologies d’assistance sans déplacer le focus, tandis que les détails techniques restent dans les journaux côté serveur.

Sources : [W3C — Error Identification, WCAG 3.3.1](https://www.w3.org/WAI/WCAG22/Understanding/error-identification.html) ; [W3C — Status Messages, WCAG 4.1.3](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html).

## Menu et tri par cartes

Un menu doit regrouper les destinations selon les tâches et les mots compris par les utilisateurs ; dans Tsena, la boutique et la gestion ont donc des navigations distinctes selon le rôle. Le tri par cartes demande aux participants de regrouper des intitulés selon leur logique et aide à révéler leur modèle mental de l’information. Cette méthode informe l’architecture du menu, mais ne valide pas à elle seule tous les parcours de navigation.

Sources : [Nielsen Norman Group — Card Sorting](https://www.nngroup.com/articles/card-sorting-definition/) ; [Maquettes du menu Tsena](../design/ShopHeader.dc.html) et [GestionSidebar](../design/GestionSidebar.dc.html).

## Charte graphique, grille et typographie

Une charte rassemble les couleurs, la typographie, les espacements et les règles réutilisées par les composants afin de garder une interface cohérente. La charte Tsena définit Inter pour les titres, Poppins pour le texte, une hiérarchie de 46, 34, 20, 15 et 13 px, une grille responsive et une échelle d’espacement de 4, 8, 16, 24, 32 et 48 px. Les maquettes chargent actuellement les polices depuis Google Fonts ; l’intégration devra les fournir localement ou utiliser les polices de repli, car la CSP du projet limite les ressources externes.

Sources : [Charte Tsena](../design/Charte.dc.html) ; [GOV.UK Design System](https://design-system.service.gov.uk/) ; [CSP du projet](../app/middlewares/SecurityHeadersMiddleware.php).

## Contraste et zones tactiles

WCAG 2.2 demande un contraste d’au moins 4,5:1 pour le texte courant et 3:1 pour le grand texte. Le critère de taille minimale des cibles demande 24 × 24 pixels CSS, sous réserve de ses exceptions ; les maquettes Tsena privilégient des contrôles de 44 à 48 px de hauteur. Des vérifications des principales combinaisons de texte et de fond de la charte donnent notamment 5,06:1 pour le rouge primaire sur blanc et 5,74:1 pour le gris `#666666` sur blanc.

Sources : [W3C — WCAG 2.2, Contrast Minimum](https://www.w3.org/TR/WCAG22/#contrast-minimum) ; [W3C — WCAG 2.2, Target Size Minimum](https://www.w3.org/TR/WCAG22/#target-size-minimum) ; [W3C — WCAG 2.2, Target Size Enhanced](https://www.w3.org/TR/WCAG22/#target-size-enhanced) ; [calculs de contrôle de la palette Tsena](../design/Charte.dc.html).

## Design system et états de composants

Un design system réunit des décisions visuelles et des composants réutilisables afin que les mêmes éléments se comportent de façon cohérente d’un écran à l’autre. Pour les composants interactifs, la maquette doit distinguer au minimum l’état normal, le survol, le focus clavier et l’état désactivé ; les formulaires et actions ajoutent les états erreur, chargement et vide lorsque nécessaire. Un indicateur de focus visible est indispensable à la navigation au clavier et les retours d’état doivent inclure du texte, pas seulement une couleur.

Sources : [GOV.UK Design System — Focus states](https://design-system.service.gov.uk/get-started/focus-states/) ; [W3C — Status Messages, WCAG 4.1.3](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html) ; [états des composants Tsena](../design/Charte.dc.html).

## Relecture des pistes déjà rédigées par ETU004169

Les éléments sur la différence entre authentification et autorisation, la validation côté serveur et la suppression logique sont cohérents avec les principes du projet. Les réponses déjà présentes dans le fichier d’avancement restent toutefois un brouillon : plusieurs sources sont encore notées `…`, et certaines pistes de recherche de A ne sont pas encore rédigées. La distinction session/JWT devra aussi préciser que ces mécanismes ont des modèles de stockage différents et que le choix dépend du contexte ; cette relecture ne remplace pas la rédaction finale de A.

Référence relue : [Flightphp-Avancement-20260712.md](../CAHIER-DECHARGE/Flightphp-Avancement-20260712.md).

## Points laissés ouverts

Ces décisions ne sont pas encore prises ou pas encore faites :

- **Traduction** : le choix de la langue est enregistré, mais le site reste en français. Il faudrait des fichiers de textes par langue.
- **Commande par téléphone** : le gestionnaire ne peut pas encore saisir une commande pour un client.
- **Prévenir les gestionnaires** : rien ne les avertit d'une nouvelle commande ; il faut décider entre une notification dans le site ou un e-mail.
- **Envoi réel des e-mails** : aujourd'hui ils sont écrits dans un fichier ; il faudra choisir un service d'envoi.
- **Polices** : les maquettes chargent les polices depuis Google Fonts, ce que la CSP bloque ; il faut les mettre dans le projet ou garder les polices de repli.
- **Tests avec de vrais utilisateurs** : les personas et le mini-test de la maquette du panier restent à faire.

