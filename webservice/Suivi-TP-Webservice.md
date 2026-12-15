# Suivi — TP Webservices REST avec versions

**Binôme** : funaki302(ETU004169), Coralie(ETU004250)
**Classe / promotion** : Prom 18
**Dépôt Git** : https://github.com/funaki302/Tsena.git

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 5 | les todo |
| 1 | Isoler le modèle | Fait | | deja adapter a notre structure de depart |
| 2 | Première route API v1 | Fait | 55 | feat(api): GET /api/v1/commandes |
| 3 | Codes HTTP et erreurs JSON | Fait | 20 | feat(api): réponses d'erreur JSON |
| 4 | POST, PUT, DELETE | Fait | 40 | feat(api): création, modification, suppression |
| 5 | Validation et format d'erreur v1 | Fait | 35 | feat(api): validation partagée |
| 6 | Pourquoi versionner (exercice) | À faire | 22 | suivi: Partie 6 |
| 7 | Version 2 | Fait | 50 | feat(api): version 2 |
| 8 | Dépréciation de la v1 | Fait | 12 | feat(api): dépréciation de la v1 |
| 9 | Documentation | Fait | | docs(api): documentation de l’API |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
(commande + réponse)
curl.exe -i http://localhost:8000/api/v1/commandes :
[{"id":1,"numero":"CMD-2026-000001","client":"Hery Randria","montant":38500,"statut":"livree","date_cmd":"2026-11-17"},{"id":2,"numero":"CMD-2026-000002","client":"Fanja Rabe","montant":30000,"statut":"livree","date_cmd":"2026-11-20"},{"id":3,"numero":"CMD-2026-000003","client":"Jean Rakotobe","montant":104000,"statut":"livree","date_cmd":"2026-11-23"},{"id":4,"numero":"CMD-2026-000004","client":"Tojo Andrianina","montant":51000,"statut":"livree","date_cmd":"2026-11-27"},{"id":5,"numero":"CMD-2026-000005","client":"Hery Randria","montant":50200,"statut":"livree","date_cmd":"2026-12-01"},{"id":6,"numero":"CMD-2026-000006","client":"Mialy Razafy","montant":26000,"statut":"annulee","date_cmd":"2026-12-03"},{"id":7,"numero":"CMD-2026-000007","client":"Fanja Rabe","montant":23600,"statut":"prete","date_cmd":"2026-12-10"},{"id":8,"numero":"CMD-2026-000008","client":"Lalao Ravao","montant":30500,"statut":"prete","date_cmd":"2026-12-11"},{"id":9,"numero":"CMD-2026-000009","client":"Tojo Andrianina","montant":38500,"statut":"en_preparation","date_cmd":"2026-12-12"},{"id":10,"numero":"CMD-2026-000010","client":"Hery Randria","montant":32200,"statut":"en_preparation","date_cmd":"2026-12-13"},{"id":11,"numero":"CMD-2026-000011","client":"Mialy Razafy","montant":35000,"statut":"confirmee","date_cmd":"2026-12-13"},{"id":12,"numero":"CMD-2026-000012","client":"Jean Rakotobe","montant":22500,"statut":"confirmee","date_cmd":"2026-12-14"},{"id":13,"numero":"CMD-2026-000013","client":"Fanja Rabe","montant":18000,"statut":"en_attente","date_cmd":"2026-12-14"},{"id":14,"numero":"CMD-2026-000014","client":"Tojo Andrianina","montant":13500,"statut":"en_attente","date_cmd":"2026-12-15"},{"id":15,"numero":"CMD-2026-000015","client":"Lalao Ravao","montant":42000,"statut":"en_attente","date_cmd":"2026-12-15"},{"id":16,"numero":"CMD-2026-000016","client":"Funaki Live","montant":12000,"statut":"en_attente","date_cmd":"2026-12-15"}]


curl.exe -i http://localhost:8000/api/v1/commandes/2
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:09:57 GMT
Connection: close
X-Powered-By: PHP/8.2.12
Set-Cookie: tracy-session=ab5ce38888; expires=Wed, 15 Dec 2027 13:09:57 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: tsena_session=5ffuh2cfe3ns0ettv8o1p3163s; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"id":2,"numero":"CMD-2026-000002","client":"Fanja Rabe","montant":30000,"statut":"livree","date_cmd":"2026-11-20"}
```

### Partie 3 — 404 JSON

```
(commande + réponse)
curl -i http://localhost:8000/api/v1/commandes/99999
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:24:06 GMT
Connection: close
X-Powered-By: PHP/8.3.32
Set-Cookie: tracy-session=8eabf54779; expires=Wed, 15 Dec 2027 13:24:06 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: tsena_session=bdd8h8q02bp4d79khfu738doi3; path=/; HttpOnly; SameSite=Lax
X-Frame-Options: SAMEORIGIN
Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-13c81b5a4fbd782d310ea0d4b955bc09' 'strict-dynamic'; style-src 'self'  'unsafe-inline'; img-src 'self' data:;
X-XSS-Protection: 1; mode=block
X-Content-Type-Options: nosniff
Referrer-Policy: no-referrer-when-downgrade
Strict-Transport-Security: max-age=31536000; includeSubDomains; preload
Permissions-Policy: geolocation=()
Expires: Mon, 26 Jul 1997 05:00:00 GMT
Cache-Control: no-store, no-cache, must-revalidate, max-age=0
Pragma: no-cache
Content-Type: application/json
{"erreur":"Commande introuvable"}


curl -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:24:52 GMT
Connection: close
X-Powered-By: PHP/8.3.32
Set-Cookie: tracy-session=e19ef58306; expires=Wed, 15 Dec 2027 13:24:52 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: tsena_session=kqbp7j7lu8cn6ha8v5rap0dg6o; path=/; HttpOnly; SameSite=Lax
X-Frame-Options: SAMEORIGIN
Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-3e259b132d5a7d400e73e67131e30b04' 'strict-dynamic'; style-src 'self'  'unsafe-inline'; img-src 'self' data:;
X-XSS-Protection: 1; mode=block
X-Content-Type-Options: nosniff
Referrer-Policy: no-referrer-when-downgrade
Strict-Transport-Security: max-age=31536000; includeSubDomains; preload
Permissions-Policy: geolocation=()
Expires: Mon, 26 Jul 1997 05:00:00 GMT
Cache-Control: no-store, no-cache, must-revalidate, max-age=0
Pragma: no-cache
Content-Type: application/json
{"erreur":"Route introuvable"}
```

### Partie 4 — POST / PUT / DELETE

Adaptation à notre application : une commande n'a pas un montant libre. Le client envoie la fiche client, les produits et les quantités ; le serveur calcule le montant avec les prix du jour et retire le stock (même fonction que la boutique : `CommandeService::passer()`). Le `PUT` ne change que le statut, en suivant les étapes autorisées ; `annulee` remet le stock. Le `DELETE` est une suppression logique, permise seulement pour une commande livrée ou annulée.

```
# Création
curl -i -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" \
  -d '{"client_id":1,"lignes":[{"produit_id":1,"quantite":2},{"produit_id":2,"quantite":3}],"mode_reception":"retrait"}'
HTTP/1.1 201 Created
Location: /api/v1/commandes/16
{"id":16,"numero":"CMD-2026-000016","client":"Hery Randria","montant":19600,"statut":"en_attente","date_cmd":"2026-12-15"}

# Modification du statut
curl -i -X PUT http://localhost:8000/api/v1/commandes/16 -H "Content-Type: application/json" -d '{"statut":"confirmee"}'
HTTP/1.1 200 OK
{"id":16,"numero":"CMD-2026-000016","client":"Hery Randria","montant":19600,"statut":"confirmee","date_cmd":"2026-12-15"}

# Suppression d'une commande en cours : refusée
curl -i -X DELETE http://localhost:8000/api/v1/commandes/16
HTTP/1.1 409 Conflict
{"erreur":"Seule une commande livrée ou annulée peut être supprimée. Annulez-la d’abord."}

# Annulation puis suppression
curl -i -X PUT http://localhost:8000/api/v1/commandes/16 -H "Content-Type: application/json" -d '{"statut":"annulee"}'
HTTP/1.1 200 OK
curl -i -X DELETE http://localhost:8000/api/v1/commandes/16
HTTP/1.1 204 No Content
curl -i http://localhost:8000/api/v1/commandes/16
HTTP/1.1 404 Not Found
{"erreur":"Commande introuvable"}
```

Autres codes obtenus :

| Appel | Code |
|---|---|
| POST avec un corps JSON cassé | 400 `Corps JSON invalide` |
| POST client inconnu, livraison sans adresse, panier vide | 400 |
| POST stock insuffisant | 409 `Stock insuffisant : il ne reste que 2 « Déodorant spray 150 ml ».` |
| PUT montant modifié | 400 `montant : ne peut pas être modifié (seul le statut peut changer)` |
| PUT confirmee → livree (saut d'étape) | 409 `Transition interdite…` |
| PUT / DELETE sur une commande inexistante | 404 `Commande introuvable` |
| PATCH sur `/api/v1/commandes/1` | 405, en-tête `Allow: GET, HEAD, PUT, DELETE` |
| Base de données inaccessible | 500 `Erreur interne. Code d’incident : …` (détail seulement dans `app/log/errors.log`) |

Preuve que le web et l'API partagent le modèle : une commande créée par l'API apparaît dans `/gestion/commandes`, et son historique indique « API REST » comme auteur.

### Partie 5 — Validation (400)

```
(commande + réponse)
curl -i -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" -d "{\"client\":\"\",\"montant\":-5}"
HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:05:41 GMT
Connection: close
X-Powered-By: PHP/8.3.32
Set-Cookie: tracy-session=40aa407f13; expires=Wed, 15 Dec 2027 14:05:41 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: tsena_session=gfcil7euotem06t6a6ee5jf0c7; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"montant : entier positif attendu"}
```

### Partie 7 — Liste v2 avec pagination et filtre

```
$ curl -s "http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=livree"
{"data":[{"id":1,"numero":"CMD-2026-000001","client":"Hery Randria","montant":{"valeur":38500,"devise":"MGA"},"statut":"livree","date_commande":"2026-11-17"},
         {"id":2,"numero":"CMD-2026-000002","client":"Fanja Rabe","montant":{"valeur":30000,"devise":"MGA"},"statut":"livree","date_commande":"2026-11-20"}],
 "meta":{"page":1,"limite":2,"total":5}}

$ curl -s "http://localhost:8000/api/v2/commandes?statut=payee&limite=500"
{"erreur":{"code":"VALIDATION","message":"Paramètres de liste invalides","champs":{"limite":"entier entre 1 et 100 attendu","statut":"statut invalide"}}}

$ curl -s http://localhost:8000/api/v1/commandes      # inchangé
[{"id":1,"numero":"CMD-2026-000001","client":"Hery Randria","montant":38500,"statut":"livree","date_cmd":"2026-11-17"}, ...]
```

Tests : `bash tests/v2.sh` vérifie les six changements du cahier (32 vérifications, toutes réussies) ; `bash tests/v1.sh` compare la v1 à sa référence (14 réponses, toutes identiques).

Codes d'erreur v2 : `VALIDATION` et `CORPS_INVALIDE` (400), `INTROUVABLE` et `ROUTE_INTROUVABLE` (404), `METHODE_NON_AUTORISEE` (405), `CONFLIT` (409), `ERREUR_INTERNE` (500). Une version inexistante (`/api/v9/...`) répond au format v2.

### Partie 8 — En-têtes de dépréciation sur la v1

```
$ curl -i http://localhost:8000/api/v1/commandes | head -n 12
HTTP/1.1 200 OK
...
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/commandes>; rel="successor-version"
Content-Type: application/json

$ curl -i http://localhost:8000/api/v1/commandes/3      → Link: </api/v2/commandes/3>; rel="successor-version"
$ curl -i http://localhost:8000/api/v1/inconnu          → 404, mêmes en-têtes, Link: </api/v2>
$ curl -i http://localhost:8000/api/v2/commandes        → 200, aucun en-tête de dépréciation
$ curl -i http://localhost:8000/api/v9/commandes        → 404 {"erreur":{"code":"ROUTE_INTROUVABLE",...}}
```

`app/api/DeprecationMiddleware.php` est posé sur le groupe `/api/v1`. Les erreurs générales de la v1 (route inconnue, verbe non prévu, erreur interne) ne passent pas par les middlewares du groupe : elles reçoivent les mêmes en-têtes depuis `Reponse::erreurSelonVersion()`. Le lien `Link` donne la même ressource en v2 quand elle existe.

`tests/v1.sh` relancé : les 14 corps et codes sont toujours identiques à la référence, et le script vérifie maintenant les en-têtes (3/3 sur la v1, 0 sur la v2). `tests/v2.sh` : 32/32.

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|

| 1 | Ajouter le champ `email` | Compatible | Un client existant ignore un champ qu'il ne connaît pas : tous les champs qu'il lisait sont toujours là, avec le même nom et le même type. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Un client qui lit `date_cmd` ne le trouve plus et reçoit une valeur vide. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le champ garde son nom mais change de type : un client qui fait un calcul ou un affichage avec un nombre reçoit un objet. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Un client qui ne l'envoie pas reçoit exactement la même réponse qu'avant. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Le client attend une liste et reçoit un objet : sa boucle sur les commandes ne fonctionne plus. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Un client qui recevait `200` et `[]` voit maintenant une erreur : il affiche un message d'erreur au lieu de « aucune commande ». |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `[]` (une liste vide) avec le code `200`. C'est du JSON valide. Testé en masquant toutes les commandes de la base : `curl -i http://localhost:8000/api/v1/commandes` → `HTTP/1.1 200 OK`, `Content-Type: application/json`, corps `[]`. Une liste vide n'est pas une erreur : il n'y a simplement aucune commande.

**Partie 2 — Comparez la page `/gestion/commandes` et la réponse JSON : quelles données sont identiques, lesquelles diffèrent ?**

Identiques : le numéro, le nom du client, le montant total et le statut de chaque commande (elles viennent du même modèle, `OrderModel`).
Différences : la page montre le montant mis en forme (« 38 500 Ar »), le statut en français (« Livrée »), la date avec l'heure, le nombre d'articles et le mode de réception ; elle est paginée, filtrable et réservée au personnel connecté. Le JSON donne des valeurs brutes (montant en nombre entier, statut en code `livree`, date `AAAA-MM-JJ`), toutes les commandes d'un coup, sans e-mail ni téléphone du client.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que les deux versions demandent les mêmes données : seule leur présentation change. Le SQL est dans `OrderModel` et `CommandeService`, appelés par la v1, la v2 et les pages web. La différence est faite après, par un présentateur par version (`CommandePresenterV1` / `CommandePresenterV2`). Notre modèle avait même déjà le filtre par statut, la limite et le décalage : la pagination de la v2 n'a demandé aucune modification du modèle.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Un seul fichier : `app/models/OrderModel.php`, dans `valider()` (ou `CommandeService` pour une règle liée au stock ou aux étapes du statut). La règle s'applique alors à la fois à la v1, à la v2 et au formulaire web. Seule la façon d'afficher l'erreur diffère : un message en v1, le détail par champ en v2.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre `?statut=` (changement 5) : c'est un paramètre facultatif, un client v1 qui ne l'envoie pas reçoit la même réponse. On ne l'a pas fait parce que la v1 est figée : elle va être dépréciée (partie 8), et toute nouveauté va dans la v2 pour pousser les clients à y passer. La pagination, elle, aurait cassé la v1 : sans paramètre, un client ne recevrait plus que 10 commandes au lieu de toutes.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | oui | |
| Un élément | oui | |
| Élément inexistant (404) | oui | |
| Création | oui | |
| Validation (400) | oui | |
| Suppression | oui | |

Le script `tests/v1.sh` compare 14 réponses (code + corps) : les 6 ci-dessus, plus route inconnue, corps JSON cassé, changement de statut, transition interdite, suppression refusée, annulation, lecture après suppression et verbe non prévu (405). Référence enregistrée **avant** d'écrire la v2 (`tests/v1/reference/`), puis comparée après chaque étape : aucune différence. Seule adaptation : les dates du seed dépendent du jour, le script remplace donc une date bien formée par `AAAA-MM-JJ` avant de comparer.

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 4 | Le format du TP (montant libre, client en texte) ne convient pas à nos commandes : le montant est calculé et le stock doit suivre. | Le POST reçoit le client, les produits et les quantités ; le montant reste calculé par le serveur. Le PUT ne change que le statut. |
| 4 | Une commande en cours ne peut pas être supprimée sans fausser le stock. | DELETE refusé (409) tant qu'elle n'est pas livrée ou annulée. 409 n'est pas dans le tableau du TP : il signifie « demande correcte mais impossible dans l'état actuel ». |
| 4 | Flight répond aux verbes non prévus (405) et aux erreurs (500) en texte ou en HTML. | Réponses JSON pour toutes les adresses `/api`, sans détail technique. |
| 7 | `tests/v1.sh` disait « le serveur ne répond pas » alors qu'il tournait : sous Git Bash, l'option `MSYS_NO_PATHCONV=1` faisait passer `/dev/null` tel quel au curl de Windows, qui ne pouvait pas y écrire. | Option retirée du script : elle n'y servait à rien. |
| 7 | Dans `tests/v2.sh`, la condition à vérifier était passée à PHP en trois morceaux : tous les tests échouaient alors que les réponses étaient justes. | La condition est passée comme un seul argument ; vérifié qu'une condition fausse est bien vue comme un échec. |
| 7 | Les dates du seed changent chaque jour : la référence de la v1 aurait été fausse dès le lendemain. | `tests/v1.sh` remplace une date au bon format par `AAAA-MM-JJ` avant de comparer. |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 2 et 4 | Claude (Anthropic) | Réutiliser les fonctions existantes du modèle pour l'API plutôt que d'en écrire de nouvelles ; écrire les routes POST, PUT, DELETE. | Adaptée : le format du TP a été changé pour nos commandes (montant calculé par le serveur, seul le statut modifiable, suppression seulement des commandes terminées). | curl sur chaque route et chaque code d'erreur ; commande créée par l'API vérifiée sur la page web du gestionnaire. |
| 7 | Claude (Anthropic) | Écrire la v2 (présentateur, contrôleur, erreurs détaillées) et les scripts `tests/v1.sh` et `tests/v2.sh`. | Adaptée : référence de la v1 enregistrée avant d'écrire la v2, dates normalisées dans la comparaison. | `tests/v1.sh` (14 réponses identiques) et `tests/v2.sh` (32 vérifications réussies). |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

Le script `tests/v2.sh` proposé passait la condition à vérifier à PHP en trois morceaux séparés au lieu d'un seul texte : PHP refusait le code et les 31 tests échouaient, alors que les réponses de l'API étaient justes. On l'a vu en lisant le message d'erreur (« Unclosed '(' ») et en regardant les réponses affichées. Après correction, on a aussi vérifié qu'une condition fausse donne bien un échec, pour être sûr que le test ne réussit pas toujours.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| funaki302 ETU004169 | Partie 0, Partie 2, Partie 3, Partie 4, Partie 6, Partie 7, Partie 8 | Partie 4, Partie 6 |
| Coralie ETU004250 | Partie 1, Partie 3, Partie 5, Partie 6 | Partie 3, Partie 5 |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


