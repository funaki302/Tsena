# Note de recherche — ETU004250

Cette note couvre les pistes attribuées à ETU004250. Les sujets attribués à ETU004169 restent dans son périmètre.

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
