# Tsena — tâches restantes

> Liste établie à partir du suivi d'avancement du 08/12/2026 et des fichiers de tâches individuels.  
> Les tâches cochées comme terminées dans ces suivis ne sont pas répétées ici. Après réalisation, mettre aussi à jour le fichier de suivi et le TO-DO individuel concerné.

## ETU004169

### Priorités fonctionnelles

- [ ] **Corriger et tester la suppression avec confirmation**, signalée comme fragile : vérifier qu'une annulation ne modifie aucune donnée et qu'une confirmation applique la suppression logique attendue.
- [ ] **Réaliser le tableau de bord gestionnaire** : commandes du jour, chiffre d'affaires, commandes à traiter, période sélectionnable, graphique par jour, raccourcis et alertes utiles. Vérifier que les totaux correspondent à la liste des commandes pour la même période et rendre le graphique compréhensible sans support visuel.
- [ ] **Créer le formulaire de commande téléphonique** dans `/gestion/commandes/nouvelle?client=@id` : sélection du client, jusqu'à cinq lignes produit/quantité et mode de réception. Il doit appeler `CommandeService::passer()` et valider les données côté serveur. **Dépend de la transmission du service par ETU004250.**
- [ ] **Notifier les gestionnaires lors d'une nouvelle commande** et tester la notification avec les rôles et destinataires attendus.

### Recherche et conception

- [ ] Compléter dans `docs/note-de-recherche.md` les pistes qui me sont attribuées, avec les sources : mots de passe et sessions/jetons, authentification et autorisation, validation et double envoi, suppression et données liées, indicateurs et graphiques, vérifications supplémentaires.
- [ ] Créer deux personas et deux parcours : commander un panier sur téléphone et préparer une commande côté gestionnaire.
- [ ] Relire les utilitaires de ETU004250 (`Flash`, `Panier`, `helpers`) et noter les éventuels ajustements nécessaires.
- [ ] Vérifier les retours, erreurs, états de chargement, états vides et l'accessibilité sur les écrans dont j'ai la responsabilité.

## ETU004250

### Priorités fonctionnelles

- [x] **Transmettre à ETU004169 l'utilisation de `CommandeService::passer()`** : contrat, paramètres, résultat, exceptions et contrôles à garder dans le contrôleur consignés dans `TO-DO-ETU004250.md`. L'intégration du formulaire téléphonique reste à faire par ETU004169.
- [ ] Tester le tri, la recherche, les filtres et la pagination avec les 5 000 produits de test ; noter le volume et le temps observé dans le suivi.
- [ ] Vérifier sur les écrans de la boutique, du panier et des commandes les messages de succès et d'erreur, les retours visuels après action, les états vides et l'accessibilité ; corriger les défauts constatés.
- [ ] Faire tester la maquette du panier par 2 ou 3 camarades et le parcours de commande par au moins une personne extérieure au binôme ; noter les observations et les améliorations apportées.
- [ ] Clarifier avec ETU004169 si une commande peut être modifiée après sa création. Si oui, recalculer le total côté serveur à chaque modification des lignes; sinon, consigner pourquoi le recalcul à la modification ne s'applique pas au fonctionnement actuel et mettre le suivi à jour.

### Recherche et conception

- [x] Compléter la piste attribuée sur les outils de maquette et les tests utilisateurs, avec des sources, dans `docs/note-de-recherche.md`. Les tests utilisateurs eux-mêmes restent à réaliser.
- [ ] Relire les pistes de recherche rédigées par ETU004169 et lui transmettre les corrections ou questions.

## À faire ensemble — ETU004169 et ETU004250

- [ ] Produire le schéma du modèle de données et la description des attributs, types, clés et contraintes dans `docs/`.
- [ ] Valider et documenter les transitions autorisées du cycle de vie d'une commande.
- [ ] Compléter la note de recherche : ajouter les sources manquantes et une section « Points laissés ouverts » avec les décisions restant à confirmer.
- [ ] Vérifier les formulaires de bout en bout : règles de validation documentées, erreurs affichées près des champs, saisie conservée et protection contre le double envoi testée. Corriger les formulaires qui ne répondent pas à ces critères.
- [ ] Faire une installation depuis un clone propre sur les deux machines ; vérifier la configuration, la création de la base et des données de démonstration, puis le lancement de l'application.
- [ ] Réaliser la démonstration complète sans erreur : inscription/connexion, formulaire client avec correction d'une erreur, commande à plusieurs lignes, recherche/tri/filtre, refus d'une action interdite, suppression confirmée, tableau de bord et changement de mot de passe.
- [ ] Finaliser le fichier de suivi : journal des séances, répartition, bilan, résultat des tests, adresse du dernier commit et champs encore marqués `…`.
- [ ] Faire une dernière relecture croisée des livrables et du code, puis vérifier que `schema.sql`, `seed.sql`, les maquettes, le README et la note de recherche sont à jour dans Git.