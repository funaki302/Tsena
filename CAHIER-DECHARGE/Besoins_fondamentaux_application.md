# X<sup>ITuniversity</sup> 

**Les besoins fondamentaux d'une application** 

Dix besoins : présenter, détailler, repérer les pièges 

Rojo RABENANAHARY  ·  ITUniversity 

### **Chaque besoin se déroule en trois temps** 

**1** 

**Présenter et questionner** 

Une question pour la salle 

**2 3 Lister les Repérer éléments typiques les pièges** Les écrans et fonctions Les erreurs fréquentes en attendus projet 



#### **BESOIN 1 SUR 10  ·  AUTHENTIFICATION** 

**Toute application commence par savoir qui est devant l'écran** 

**POUR ÉCHANGER** 

Pourquoi ne jamais stocker un mot de passe en clair ? 



### **Authentification : les éléments typiques** 

Inscription Connexion et déconnexion Mot de passe oublié Session ou jeton (JWT) Vérification de l'adresse e-mail 



### **Authentification : les pièges à éviter** 

Mot de passe en clair en base Jeton sans date d'expiration Erreur trop précise (« e-mail inconnu ») Aucune limite de tentatives Secret JWT écrit dans le code 



#### **BESOIN 2 SUR 10  ·  AUTORISATION** 

## **Être connecté ne donne pas tous les droits** 

**POUR ÉCHANGER** 

Masquer un bouton suffit-il à protéger une action ? 



### **Autorisation : les éléments typiques** 

Rôles (admin, utilisateur) Pages protégées Routes d'API protégées 

Droits par action Propriété des données 



### **Autorisation : les pièges à éviter** 

Contrôle uniquement côté interface Rôle envoyé par le client Route d'API oubliée Accès aux données d'autrui par l'id Trop de rôles à maintenir 



**BESOIN 3 SUR 10  ·  NAVIGATION** 

## **L'utilisateur doit toujours savoir où il est et comment repartir** 

**POUR ÉCHANGER** 

Que voit un visiteur qui tape une adresse inexistante ? 



### **Navigation : les éléments typiques** 

Menu principal Routes (une adresse par écran) Fil d'Ariane Page d'accueil Page 404 



### **Navigation : les pièges à éviter** 

Même menu pour tous les rôles Aucun retour arrière possible Liens morts 

État perdu au rafraîchissement Trop de niveaux à traverser 



**BESOIN 4 SUR 10  ·  LISTE** 

## **Une liste inutilisable rend l'application inutilisable** 

**POUR ÉCHANGER** 

Que se passe-t-il avec 100 000 lignes à afficher ? 



### **Liste : les éléments typiques** 

Tableau ou cartes Tri par colonne Recherche 

Filtres 

Pagination 



### **Liste : les pièges à éviter** 

Tout charger d'un seul coup Recherche à chaque frappe sans délai Tri limité à la page courante Liste vide sans message Filtres perdus au retour 



**BESOIN 5 SUR 10  ·  DÉTAIL** 

## **Le détail relie un élément à tout son contexte** 

**POUR ÉCHANGER** 

Quelles données liées afficher sans ralentir la page ? 



### **Détail : les éléments typiques** 

Informations principales Données liées Historique Actions possibles Retour vers la liste 



### **Détail : les pièges à éviter** 

Identifiant inexistant non géré Requêtes multiples pour une page (N+1) Données sensibles exposées Actions visibles sans droit Lien impossible à partager 



**BESOIN 6 SUR 10  ·  FORMULAIRE** 

## **Un formulaire transforme une intention en données fiables** 

**POUR ÉCHANGER** 

Qui valide en dernier : le client ou le serveur ? 



### **Formulaire : les éléments typiques** 

Champs typés Validation Messages d'erreur Valeurs par défaut Annuler et enregistrer 



### **Formulaire : les pièges à éviter** 

Validation côté client seulement Message d'erreur vague Double envoi du formulaire Saisie perdue après une erreur Trop de champs d'un coup 



**BESOIN 7 SUR 10  ·  SUPPRESSION** 

## **Supprimer est l'action la plus difficile à rattraper** 

**POUR ÉCHANGER** 

Faut-il vraiment effacer la ligne en base ? 



### **Suppression : les éléments typiques** 

Confirmation Suppression logique Suppression définitive Corbeille 

Journal de l'action 



### **Suppression : les pièges à éviter** 

Aucune confirmation Données liées orphelines Cascade mal maîtrisée Suppression sans contrôle de droit Restauration impossible 



**BESOIN 8 SUR 10  ·  TABLEAU DE BORD** 

**Un tableau de bord répond en un coup d'œil aux questions du métier** 

**POUR ÉCHANGER** 

Quels trois chiffres le directeur veut-il voir en premier ? 



### **Tableau de bord : les éléments typiques** 

Indicateurs clés Graphiques 

Période choisie 

Alertes 

Raccourcis vers les actions 



### **Tableau de bord : les pièges à éviter** 

Trop d'indicateurs Chiffres sans date ni source Calculs lourds à chaque ouverture Graphique inadapté aux données Totaux différents de ceux des listes 



**BESOIN 9 SUR 10  ·  PROFIL ET PARAMÈTRES** 

## **L'utilisateur garde la main sur son compte** 

**POUR ÉCHANGER** 

Quelles modifications exigent de retaper le mot de passe ? 



### **Profil et paramètres : les éléments typiques** 

Informations personnelles Changement de mot de passe Préférences Langue 

Notifications 



### **Profil et paramètres : les pièges à éviter** 

● Mot de passe changé sans vérifier l'ancien Rôle modifiable depuis le profil Préférences perdues à la déconnexion 

- E-mail modifié sans vérification 

Paramètres éparpillés 



#### **BESOIN 10 SUR 10  ·  RETOUR UTILISATEUR** 

## **Sans retour, l'utilisateur doute de chaque clic** 

**POUR ÉCHANGER** 

Comment l'utilisateur sait-il qu'une action a réussi ? 



### **Retour utilisateur : les éléments typiques** 

Message de succès Message d'erreur Indicateur de chargement État « liste vide » Notifications 



### **Retour utilisateur : les pièges à éviter** 

Erreur technique affichée telle quelle Chargement sans fin Message qui disparaît trop vite Couleur seule pour signaler Aucun retour après une action 



**Quel besoin est le plus souvent oublié ?** 

Quel piège avez-vous déjà rencontré dans vos projets ? 



