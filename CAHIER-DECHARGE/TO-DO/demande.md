# Reste à faire — Niveau 3, partie 1 (sécurité du compte et traçabilité)

> **Objet :** tâches encore à faire pour satisfaire `Avancement_binome_niveau3_partie1.md`
> (étapes 1 à 6), croisées avec `TO-DO.md`, `TO-DO-ETU004250.md` et `TO-DO-ETU004169.md`,
> puis **vérifiées dans le code** au 11/12/2026.
>
> **Légende :** ❌ manquant · ⚠️ partiel ou non conforme · ✅ fait en code (reste à tester/documenter) · 📝 rédactionnel.
>
> **Répartition conseillée :** A = ETU004169 (auth, e-mail, journal, README) ·
> B = ETU004250 (commandes, historique, tests de transitions) · A+B = doc., tests, démo.

## Topo en une page

| Étape de l'avancement partie 1 | Code | Reste essentiellement |
|---|---|---|
| 1. Mot de passe oublié | ✅ quasi complet | ❌ limite du nombre de demandes · ⚠️ fuite démo « message identique » · 📝 justifications |
| 2. Vérification de l'e-mail | ⚠️ socle fait | ⚠️ accès non limité · ❌ changement d'e-mail non conforme (remplacement immédiat) |
| 3. Journal des actions | ✅ quasi complet | ⚠️ connexions échouées hors journal · 📝 tableau des actions |
| 4. Historique des statuts | ✅ complet | 📝 tableau des transitions à valider/remplir · test de refus |
| 5. Tests de sécurité | ❌ non documentés | les 6 tests à exécuter et consigner |
| 6. Jalon partie 1 | ⚠️ partiel | 📝 remplir tout l'avancement · README (envoi d'e-mails) · Git propre + clone testé |

**Conclusion :** le code des étapes 1, 3 et 4 est largement en place (souvent déjà coché
dans les TO-DO individuels). Il reste **3 vrais manques fonctionnels** (limite anti-spam du
reset, accès non vérifié, changement d'e-mail), **1 manque de traçabilité** (connexions
échouées absentes du journal), puis **les tests de l'étape 5** et **la documentation
(étapes 5-6 + remplissage de l'avancement, aujourd'hui presque vide)**.

---

## Étape 1 — Mot de passe oublié

**Déjà fait en code (ne pas refaire) :**

- Page de demande + page de saisie : routes `GET/POST /mot-de-passe-oublie` et
  `GET/POST /reinitialiser/@token` (`app/config/routes.php:92-95`), vues `auth/mdp_oublie.php`,
  `auth/mdp_reinitialiser.php`, méthodes dans `AuthController.php:217-302`.
- Jeton aléatoire avec expiration, **haché** : `random_bytes(32)` + `hash('sha256', …)` stocké,
  `expire_at` (reset = 60 min) — `TokenModel.php:32-40`, `AuthController.php:33`.
- Lien **simulé** : écrit dans `app/log/mails.log` (`Mail.php:10-33`), URL construite depuis
  `url_site` de la config, jamais l'en-tête `Host` (`Mail.php:40-44`).
- Usage unique : `valider()` exige `utilise_at IS NULL AND expire_at > now`
  (`TokenModel.php:57`) ; `marquerUtilise()` avant le changement de mot de passe
  (`AuthController.php:289-293`) ; les anciens jetons sont annulés à chaque nouvelle demande
  et après usage (`invaliderTous()`).
- Message générique identique : flash « Si un compte existe avec cette adresse… » +
  redirection `/connexion` dans les deux cas (`AuthController.php:251-253`).

**Reste à faire :**

- [x] ✅ **[A] Limite du nombre de demandes de réinitialisation** — fait le 11/12/2026 :
  `TokenModel::nbRecents()` + contrôle dans `mdpOublie()`, 3 demandes/heure par compte
  (clés `reset_mdp_max` et `reset_mdp_fenetre_min` dans `config_sample.php`), testé.
  Ancienne description : (ligne « Limite du nombre
  de demandes par adresse ou par période » de l'avancement) : aujourd'hui `mdpOublie()`
  (`AuthController.php:226-254`) crée un jeton et un e-mail **à chaque POST**, sans aucun
  compteur — spam de liens illimité. Implémenter p. ex. max. 3 demandes/heure par e-mail
  (compter les lignes `tokens` par `created_at`, ou réutiliser le principe de
  `LoginAttemptModel`) : au-delà, **ne pas** créer de jeton ni d'e-mail, mais afficher
  **le même message générique** (sinon on révèle que le compte existe). Ajouter les clés
  dans `config_sample.php` et le test associé (étape 5).
- [x] ✅ **[A] Cas « message identique » en développement** — tranché le 11/12/2026 : le bouton
  « Ouvrir le lien » est gardé comme simple aide à la simulation, documenté dans le README ;
  `afficher_liens_mail` à `false` en production et pour le test de l'étape 5.
  Ancienne description : Corriger/vérifier le cas « message identique » en développement :
  `montrerLienEnDev()` (`AuthController.php:248`) n'affiche le lien que si le compte existe,
  et `afficher_liens_mail => true` est la valeur par défaut de `config_sample.php:86`.
  En démo, un e-mail connu produit donc un flash différent d'un e-mail inconnu.
  Trancher : test de l'étape 5 avec le flag à `false`, et/ou ne pas afficher le lien de
  reset à l'écran (juste le log). Documenter le choix.
- [x] 📝 **[A+B — à écrire dans l'avancement]** (déjà écrit) : durée 1 h et sa raison ; jeton **haché**
  (SHA-256, jamais en clair) et sa raison ; envoi **simulé** (`app/log/mails.log` + flash dev) ;
  explication en 3 lignes « pourquoi le jeton expire et ne sert qu'une fois ».

## Étape 2 — Vérification de l'adresse e-mail

**Déjà fait en code :**

- Champ de suivi : `users.email_verifie_at` (`DATA-BASE/schema.sql:42`).
- Lien envoyé à l'inscription : `AuthController.php:190` → `OutilsCompte.php:31-41`
  (jeton 24 h, e-mail simulé). Renvoi possible : `POST /profil/verification`
  (`ProfilController.php:140-151`, bouton dans `views/profil/index.php:107-112`).
- Compte de démo non vérifié prévu pour les tests : `client4@supermarche.test`
  (`DATA-BASE/seed.sql:27-28`, `email_verifie_at = NULL`).

**Reste à faire :**

- [x] ✅ **[A] Accès limité** — fait le 11/12/2026 : la validation de commande (`GET`/`POST /commander`)
  est bloquée tant que l'e-mail n'est pas vérifié (`CommandeClientController::emailVerifie()`),
  retour au panier avec un bouton « Renvoyer le lien » ; catalogue, panier et profil libres. Testé.
  Ancienne description : « Accès limité tant que l'adresse n'est pas vérifiée » : non appliqué.
  Aucun middleware ni contrôleur ne bloque un compte non vérifié (vérifié par recherche
  dans `app/middlewares/` : aucune mention de `email_verifie_at`) : l'inscription connecte
  directement (`AuthController.php:193`), la connexion se contente d'un flash d'alerte
  (`AuthController.php:114-116`), et un client non vérifié peut commander immédiatement
  (`CommandeClientController.php` ne contrôle pas ce champ). À faire : trancher la règle —
  recommandé : catalogue/panier/profil libres, mais **validation de commande bloquée**
  tant que l'e-mail n'est pas vérifié (contrôle dans `formCommander()`/`commander()` +
  message + bouton « Renvoyer le lien ») — puis l'appliquer et écrire la règle retenue
  dans l'avancement (étape 2, « Règle retenue pour l'accès avant vérification »).
- [x] ✅ **[A] Changement d'e-mail** — fait le 11/12/2026 : colonnes `users.email_en_attente` et
  `tokens.email` (schéma), `UserModel::demanderChangementEmail()` / `confirmerEmail()` /
  `annulerChangementEmail()`, routes `POST /profil/email/renvoyer` et `/profil/email/annuler`,
  bloc « Changement en attente » dans le profil. Testé (5 scénarios).
  Ancienne description : Changement d'e-mail non conforme aux deux lignes de l'avancement
  (« nouvelle adresse vérifiée avant remplacement » / « ancienne adresse conservée
  jusqu'à la confirmation »). Aujourd'hui `UserModel::changerEmail()` (`UserModel.php:188-205`)
  remplace **immédiatement** l'e-mail et remet `email_verifie_at = NULL` (la fiche client
  suit dans la même transaction) ; l'ancienne adresse est seulement **prévenue** par e-mail
  (`ProfilController.php:123-131`). Refonte à faire : colonne `users.email_en_attente`
  (schéma + seed + `init.php`), l'ancien e-mail reste l'adresse de connexion, le jeton de
  vérification porte la nouvelle adresse, et l'échange a lieu uniquement quand le lien est
  cliqué (`verifierEmail()`) ; gérer expiration/annulation de la demande en attente et
  l'affichage « en attente de confirmation » dans le profil.
- [x] 📝 **[A] Rédiger la règle d'accès avant vérification** (fait le 11/12/2026) (fonctions bloquées ou non,
  avec justification) dans l'avancement, étape 2.

## Étape 3 — Journal des actions sensibles

**Déjà fait en code :**

- Table `audit_logs` au schéma (`DATA-BASE/schema.sql:199-207`), modèle
  `AuditLogModel.php` (constantes d'action : suppression, restauration, suppression
  définitive, annulation, changement de rôle, désactivation/réactivation, ajustement de
  stock, création de compte).
- Écran `/admin/journal` réservé à l'admin seul : route dans le groupe `AdminMiddleware`
  (`routes.php:164-170`), `JournalController.php` + vue `admin/journal/index.php`,
  liste **paginée** (20/page) avec filtres **utilisateur, action, dates** du/du-au.
- Suppressions (logiques **et** définitives, via corbeille), restaurations, annulations de
  commande (avec motif, `CommandeService.php:249-255`), ajustements de stock
  (`ProductModel.php:389-391`) et changements de rôle (`UserController.php:124-125`) sont
  effectivement journalisés (appels à `AuditLogModel::ajouter()` dans les contrôleurs
  produits, catégories, clients, comptes et corbeille).
- Aucune donnée sensible dans les `details` relevés : noms, références, anciens/nouveaux
  rôles, motif d'annulation — ni mot de passe, ni hash, ni jeton.

**Reste à faire :**

- [x] ✅ **[A] Connexions échouées dans le journal** — fait le 11/12/2026 : `audit_logs.user_id` et
  `cible_id` acceptent NULL, action `connexion_echouee` (`AuditLogModel::connexionEchouee()`) appelée
  à la connexion (e-mail inconnu, mauvais mot de passe, compte désactivé) et sur le profil
  (mot de passe actuel faux) ; `LEFT JOIN` dans `lister()`, auteur « Visiteur non connecté ». Testé.
  Ancienne description : Connexions échouées : enregistrées, mais pas dans le journal.
  Les échecs sont bien écrits dans `login_attempts` (`LoginAttemptModel`, via
  `AuthController.php:91` et `ProfilController.php:231`) — c'est ce qui alimente le blocage
  après 5 échecs/15 min et la « dernière connexion » des comptes. En revanche, **aucune
  ligne `audit_logs`** n'est créée : les connexions échouées sont invisibles sur
  `/admin/journal` et il n'existe pas d'action `connexion_echouee` dans `AuditLogModel`.
  À faire : soit rendre `audit_logs.user_id` nullable (un e-mail inconnu n'a pas d'utilisateur)
  + action dédiée sans mot de passe (e-mail et IP suffisent) et `LEFT JOIN` dans
  `AuditLogModel::lister()`, soit assumer et justifier que `login_attempts` joue ce rôle —
  mais alors la ligne « Connexions échouées enregistrées » de l'étape 3 doit être expliquée
  comme telle dans l'avancement.
- [ ] ⚠️ **[A+B] Relecture croisée d'exhaustivité du journal** : passer au crible tous les
  appels `AuditLogModel::ajouter()` (suppression logique/définitive de chaque entité,
  changement de rôle, annulation, stock) et confirmer qu'aucun `details` ne reçoit de
  mot de passe, hash ou jeton — y compris le motif d'annulation saisi librement
  (consigne : ne jamais y coller de donnée sensible). À rattacher à la checklist 18.1,
  encore non cochée dans les deux TO-DO.
- [x] 📝 **[A] Remplir le tableau « actions journalisées et justification »** (déjà écrit) de l'avancement
  (étape 3) à partir des constantes de `AuditLogModel::ACTIONS`.

## Étape 4 — Historique des changements de statut des commandes

**Déjà fait en code :**

- Table `order_status_history` (commande, ancien/nouveau statut, utilisateur, date, commentaire)
  au schéma (`DATA-BASE/schema.sql:147-156`), données de démo seedées (`seed.sql:185-209`).
- Enregistrement automatique à chaque changement **et** à la création (`NULL → en_attente`),
  dans la même transaction que le changement : `CommandeService.php:167-170` (création),
  `:244-248` (annulation), `:301-305` (changement de statut).
- Affichage chronologique : `OrderModel::historique()` (`ORDER BY h.id`,
  `OrderModel.php:247-257`), rendu dans le détail gestion
  (`views/gestion/commandes/afficher.php:93-107`) et dans le suivi client
  (`views/boutique/commande.php:78-...`).
- Transitions autorisées définies et contrôlées côté serveur : liste blanche
  `OrderModel::TRANSITIONS` (`OrderModel.php:38-45`) appliquée dans
  `CommandeService::changerStatut()` avec `UPDATE … WHERE statut = ancien` (protection
  anti-double-changement) ; côté client, annulation limitée à `en_attente` sur sa propre
  commande (`CommandeClientController.php:192-196`).

**Reste à faire :**

- [ ] 📝 **[A+B] Valider ensemble puis remplir le tableau des transitions** de l'avancement
  (étape 4) : `en_attente → confirmee, annulee` ; `confirmee → en_preparation, annulee` ;
  `en_preparation → prete, annulee` ; `prete → livree, annulee` ; `livree → ∅` ;
  `annulee → ∅` ; rôle autorisé = gestionnaire/admin via `/gestion`, plus annulation par le
  client propriétaire uniquement si `en_attente`. (La case « Valider les transitions »
  phase 2.2 est encore décochée dans les deux TO-DO individuels.)
- [ ] **[B] Test de refus** (à consigner en étape 5) : POST bricolé vers
  `/gestion/commandes/@id/statut` avec une transition interdite (ex. `livree → en_attente`)
  → refus, statut inchangé, aucune ligne d'historique ajoutée.

## Étape 5 — Tests de sécurité de la partie 1

**État :** ❌ aucun des 6 tests n'est consigné dans l'avancement (tableau de l'étape 5
entièrement vide), et il n'existe aucun script de test dans le dépôt (recherche
`*test*.php` : aucun fichier). Les TO-DO individuels cochent des tests en prose
(phases 7, 8, 15), mais pas ces 6 cas précis avec résultat constaté et date.

- [ ] **[A+B] Jeton de réinitialisation expiré** : forcer un jeton expiré en base
  (`UPDATE tokens SET expire_at = datetime('now','-1 minute') …`) puis ouvrir le lien →
  refus avec message clair, redirection vers la demande.
- [ ] **[A+B] Jeton de réinitialisation déjà utilisé** : réutiliser le même lien après un
  reset réussi → refus (jeton marqué utilisé / `utilise_at`).
- [ ] **[A+B] Demande pour une adresse inconnue** : même flash et même page que pour une
  adresse connue, **avec `afficher_liens_mail = false`** (voir étape 1), et vérifier qu'aucun
  jeton ni e-mail n'est créé pour l'adresse inconnue.
- [ ] **[A+B] Plusieurs demandes rapprochées** : après l'implémentation de la limite
  (étape 1), dépasser le quota → plus aucun e-mail envoyé, message générique inchangé.
- [ ] **[A+B] Accès au journal en non-administrateur** : visiteur, client et gestionnaire
  sur `GET /admin/journal` → redirection connexion (visiteur) ou **403** (client/gestionnaire).
- [ ] **[A+B] Changement de statut non autorisé** : transition interdite en POST bricolé,
  et tentative côté client → refus, statut et historique inchangés.
- [ ] **[A+B] Tests bonus recommandés** : renvoi du lien de vérification ; connexion avec
  `client4` (e-mail non vérifié) puis commande (comportement selon la règle choisie en
  étape 2) ; 1 connexion échouée → ligne visible dans le journal (si étape 3 implémentée
  dans `audit_logs`) ; changement d'e-mail → ancien e-mail toujours valable tant que le
  lien n'est pas cliqué (après refonte étape 2) ; aucun mot de passe/jeton dans
  `audit_logs.details` après ces actions.
- [x] ✅ Les 6 tests de l'étape 5 ont été faits et notés le 11/12/2026, tous OK.
- [x] 📝 **[A+B] Consigner** chaque résultat constaté (date + « réalisé par ») dans le
  tableau de l'étape 5 de l'avancement.

## Étape 6 — Jalon de la partie 1

**État :** ⚠️ partiel. `schema.sql` et `seed.sql` sont à jour (tables `tokens`,
`audit_logs`, `order_status_history`, `email_verifie_at`, comptes et historique de démo) —
à re-synchroniser seulement si les étapes 2/3 modifient le schéma. Le reste est à faire :

- [ ] 📝 **[A+B] Remplir `Avancement_binome_niveau3_partie1.md`** : aujourd'hui presque
  tout est vide (statuts « À faire », cases décochées, dates `…`). À compléter : vue
  d'ensemble, tableaux des étapes 1 à 4 (cases, dates, ETU 1/ETU 2/les deux), les
  « choix à justifier », le tableau des transitions, les résultats de l'étape 5, puis
  usage de l'IA, journal de séance, répartition du travail et bilan. Les prérequis niveau 2
  sont déjà cochés dans la copie de travail — attention, le 5ᵉ (« README à jour ») n'est
  vrai qu'après l'ajout ci-dessous.
- [x] ✅ **[A] `README.md` : méthode d'envoi des e-mails** — fait le 11/12/2026 : section
  « Envoi des e-mails (simulé) » (mails.log, `url_site`, `afficher_liens_mail`, bouton « Ouvrir le
  lien » présenté comme simple aide à la simulation, `false` en production, limite des demandes).
  Ancienne description : ajouter la méthode d'envoi des e-mails (exigée par l'étape 6,
  absente aujourd'hui) : envoi **simulé** dans `app/log/mails.log` (pas de serveur SMTP),
  rôle de `url_site` et d'`afficher_liens_mail` dans `config.php` (copie de
  `config_sample.php`), où trouver les liens en démo, et avertissement « false en production ».
  Installation, lancement et comptes de démo y sont déjà documentés.
- [ ] ⚠️ **[A+B] Dépôt Git propre** : au 11/12/2026 l'arbre de travail n'est pas propre
  (avancement modifié non commité, ce fichier `demande.md` nouveau). Commiter par
  fonctionnalité avec des messages en français à l'impératif (convention déjà dans le
  README), pousser, et inscrire l'adresse du dernier commit dans l'avancement (étape 6).
  Ne pas réécrire l'historique existant.
- [ ] **[A+B] Test `git clone` propre** sur une machine fraîche (ou dossier temporaire) :
  `composer install` → copie de `config_sample.php` → `php DATA-BASE/init.php` →
  `composer start` → les 3 fonctions marchent. (Cases phase 18 encore décochées des deux côtés.)
- [ ] **[A+B] Répétition de démonstration de la partie 1** (chacun seul) : mot de passe
  oublié complet ; inscription → lien de vérification → renvoi du lien ; journal admin
  filtré sur les actions faites pendant la démo ; historique visible dans le détail d'une
  commande ; un refus 403 (journal) et un refus de transition.
- [ ] 📝 **[A+B] Cocher le jalon** (étape 6) seulement quand les points ci-dessus sont faits.

## Ordre de travail conseillé

1. **[A]** Limite des demandes de reset (étape 1) — petit changement, débloque le test n° 4.
2. **[A]** Connexions échouées dans le journal (étape 3) **et** refonte e-mail en attente +
   accès non vérifié (étape 2) — ces deux points peuvent exiger une évolution de
   `schema.sql`/`seed.sql` : les faire avant de figer la démo.
3. **[A+B]** Les 6 tests de l'étape 5 (+ tests bonus), consignés au fur et à mesure.
4. **[A+B]** Rédaction : justifications, tableau des transitions, tableau du journal,
   section e-mails du `README`.
5. **[A+B]** Jalon : commits propres, clone testé, démo répétée, avancement partie 1 rempli.

## Hors périmètre de cette partie 1 (non compté ici)

Les cases encore décochées des TO-DO individuels qui ne relèvent **pas** de
`Avancement_binome_niveau3_partie1.md` ne sont pas reprises ci-dessus, notamment :
formulaire de commande téléphonique `/gestion/commandes/nouvelle` (A, phase 12),
notification aux gestionnaires à chaque nouvelle commande (A, phase 17 —
`creerPourPersonnel()` existe mais `CommandeService::passer()` ne l'appelle pas encore),
pistes A de la note de recherche et « points laissés ouverts », personas/parcours et
mini-test de maquette, relectures croisées des phases 5/9/18, démonstration complète 18.2.
Elles restent à traiter pour la partie 2 et la fin du niveau 3.