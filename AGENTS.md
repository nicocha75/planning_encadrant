## 9. Gestion obligatoire des versions

Chaque modification du code validée doit obligatoirement
entraîner une incrémentation du numéro de version du plugin.

Cette règle est impérative.

### Format des versions

Utiliser le versionnement sémantique :

MAJEUR.MINEUR.CORRECTIF

Exemple : 1.2.3

Règles :
- Correction de bug : 1.2.3 -> 1.2.4
- Nouvelle fonctionnalité : 1.2.3 -> 1.3.0
- Modification majeure incompatible : 1.2.3 -> 2.0.0

Ne jamais réutiliser un numéro de version existant.

### Synchronisation WordPress

À chaque nouvelle version :

1. Identifier la version actuelle du plugin.
2. Déterminer le nouveau numéro de version.
3. Modifier l'en-tête Version du fichier PHP principal.
4. Modifier la constante de version si elle existe.
5. Modifier la version dans readme.txt si nécessaire.
6. Modifier les références de version utilisées par les
   scripts CSS et JavaScript.
7. Vérifier que toutes les références correspondent.

Une seule version doit être utilisée pour le plugin.

### Synchronisation Git et GitHub

Le numéro de version WordPress doit correspondre
exactement au numéro utilisé dans Git et GitHub.

Exemple :

Version WordPress : 1.3.0
Tag Git : v1.3.0
Release GitHub : v1.3.0

Le préfixe "v" est utilisé uniquement pour les tags
et les releases GitHub.

### Création automatique du tag

Après validation des tests :

1. Mettre à jour la version du plugin.
2. Vérifier les fichiers modifiés.
3. Créer un commit Git contenant la nouvelle version.
4. Créer un tag Git annoté correspondant à cette version.
5. Vérifier que le tag pointe vers le bon commit.

Ne jamais créer un tag si les tests échouent.

Ne jamais déplacer ou remplacer un tag existant.

### Publication sur GitHub

Les commits et tags sont créés localement automatiquement.

Le push GitHub nécessite une demande explicite.

Lorsqu'un push est demandé :

1. Vérifier la branche actuelle.
2. Vérifier les commits à envoyer.
3. Vérifier le tag de version.
4. Envoyer les commits sur GitHub.
5. Envoyer le tag correspondant.
6. Vérifier la synchronisation avec GitHub.

Ne jamais effectuer de push forcé.

### Releases GitHub

Une release GitHub doit utiliser exactement
le même numéro que le plugin WordPress.

Exemple :

Plugin : 1.4.2
Tag : v1.4.2
Release : v1.4.2
Archive : csv-group-viewer-1.4.2.zip

Ne jamais publier une release avec un numéro différent.

La publication d'une release nécessite une autorisation
explicite, sauf si un workflow GitHub Actions déjà autorisé
effectue automatiquement cette publication.

### Contrôles obligatoires

Avant de terminer une tâche, vérifier :

- La version a été incrémentée.
- Tous les fichiers utilisent la bonne version.
- Le commit contient la modification de version.
- Le tag Git correspond à la version WordPress.
- Le tag pointe vers le commit validé.
- Aucun tag existant n'a été écrasé.
- Aucun push non autorisé n'a été effectué.

### Compte rendu

Après chaque modification, indiquer :

- Ancienne version.
- Nouvelle version.
- Numéro du commit.
- Tag Git créé.
- État de synchronisation GitHub.
- État de la release GitHub.
