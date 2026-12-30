=== CSV Group Viewer ===

Contributors: Nicolas Charrier
Tested up to: 6.4
Requires at least: 5.0
Stable tag: 3.31.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

== Tests ==
Ce plugin inclut un ensemble complet de tests unitaires pour garantir la qualité et la sécurité du code.

Pour exécuter les tests :

1. Installez PHPUnit :
   ```bash
   composer install
   vendor/bin/phpunit tests/phpunit.xml
   ```

2. Ou utilisez le runner simple (sans PHPUnit) :
   ```bash
   php tests/test-runner.php
   ```

3. Via WordPress CLI :
   ```bash
   wp plugin test csv-group-viewer --path=/chemin/vers/le/plugin
   ```

Pour plus d'informations, consultez `tests/README.md`.

== Description ==
Ce plugin lit un fichier CSV contenant les données des encadrants et affiche automatiquement les attributions de groupe pour le samedi concerné : le jour même si l'on est samedi, sinon le samedi à venir le plus proche. Il identifie la colonne correspondant à cette date, parcourt les lignes pour extraire les noms des encadrants (colonne C) et les associe aux groupes correspondants (Balade, Groupe 1-5, Sportif).

== Installation ==
1. Copiez le dossier csv-group-viewer dans votre répertoire wp-content/plugins/.
2. Activez le plugin dans votre tableau de bord WordPress.
3. Configurez le fichier, la ligne d'en-tête et le délimiteur dans le menu CSV Group Viewer.
4. Insérez le shortcode [csv_groups] là où vous souhaitez afficher le tableau.

== Utilisation ==
=== Configuration ===
1. Téléversez votre fichier CSV (.csv, 5 Mo maximum) via la page de réglages du plugin.
2. Identifiez et sélectionnez la ligne qui contient les en-têtes (dates, noms de groupes, etc.). L'index 0 (première ligne du fichier) est accepté.
3. Choisissez le délimiteur utilisé par le fichier : virgule, point-virgule ou tabulation.
4. Visualisez l'aperçu des 50 premières lignes pour confirmer votre sélection.

=== Affichage ===
1. Utilisez le shortcode [csv_groups] sur n'importe quelle page ou article WordPress.
2. Le plugin calcule automatiquement la date du samedi concerné (aujourd'hui si l'on est samedi, sinon le prochain samedi).
3. Il affiche deux tableaux :
   - Le tableau principal avec les encadrants du samedi actuel
   - Un second tableau compact pour le samedi suivant (+7 jours)

== Fonctionnalités principales ==
* **Upload sécurisé** : Validation de l'extension .csv et vérification du type MIME
* **Stockage privé** : Les fichiers CSV sont stockés dans un dossier protégé avec .htaccess (Apache)
* **Configuration flexible** : Choix de la ligne d'en-tête et du délimiteur
* **Traitement intelligent** : Calcul automatique du samedi concerné, correspondance de date flexible (JJ/MM, JJ.MM, JJ-MM, avec/sans zéro)
* **Affichage optimisé** : Deux tableaux (principal + compact), lignes alternées, noms multi-lignes
* **Sécurité renforcée** : Droits d'accès restreints, nonces CSRF, escaping HTML approprié

== Architecture des fichiers ==
Le plugin est structuré de manière modulaire pour faciliter la maintenance et la lecture du code :

1. **csv-group-viewer.php** : Point d'entrée principal. Il contient les métadonnées du plugin et inclut tous les composants nécessaires.
2. **includes/admin-settings.php** : Gère l'interface d'administration. Il contient le menu, la page de configuration (upload du fichier, sélection de la ligne d'en-tête, choix du délimiteur) et la génération de l'aperçu du fichier.
3. **includes/csv-handler.php** : Le moteur de traitement. Il contient la logique pure : calcul de la date du samedi, lecture du délimiteur configuré, recherche de la colonne de date dans l'en-tête et algorithme de parsing des lignes pour extraire les groupes.
4. **includes/shortcode-display.php** : Gère le rendu final. Il contient le shortcode [csv_groups] qui coordonne les données et génère le tableau HTML avec un style visuel épuré (lignes alternées et noms sur plusieurs lignes).

== Détails techniques ==
=== Calcul de la date ===
Utilise l'objet DateTime avec le fuseau horaire de WordPress. Si l'on est samedi, la date affichée est celle du jour ; sinon, c'est le samedi à venir le plus proche.

=== Correspondance de date ===
Accepte les formats avec ou sans zéro initial (ex : 05/12 et 5/12) et les séparateurs /, . et -. Le regex utilise des lookarounds pour éviter les faux positifs dans les dates complètes comme "2026/12/12".

=== Parsing CSV ===
Utilise str_getcsv avec le délimiteur configuré (point-virgule par défaut). La validation MIME s'assure que seuls les fichiers text/csv ou text/plain sont acceptés.

=== Gestion des groupes ===
Le script nettoie les valeurs extraites pour ne conserver que les identifiants valides (B, 1, 2, 3, 4, 5, S). Les groupes sont : Balade, Groupe 1, Groupe 2, Groupe 3, Groupe 4, Groupe 5 et Sportif.

=== Sécurité du fichier ===
Le CSV est renommé aléatoirement puis stocké dans un dossier privé (uploads/wp-content/uploads/csv-group-viewer-private) protégé par un .htaccess sur Apache :
- .htaccess avec "Require all denied" pour Apache 2.4+
- Fallback "Order allow,deny / Deny from all" pour Apache 2.2
- Fichier index.php de protection contre la listing de dossiers

Seuls les fichiers .csv de moins de 5 Mo sont acceptés. Sur Nginx ou autres serveurs sans mod_rewrite Apache, ajoutez une règle de blocage équivalente :
```
location ~* /csv-group-viewer-private/ {
    deny all;
}
```

=== Style visuel ===
Le tableau utilise des couleurs alternées pour une meilleure lisibilité et affiche les noms sur plusieurs lignes si nécessaire. Le second tableau est plus compact (police 13px, padding réduit, largeur max 520px).

== Notes importantes ==
=== Sécurité ===
- Le détail de l'en-tête en cas d'erreur n'est affiché qu'aux administrateurs connectés.
- Un fichier CSV volumineux est lu intégralement en mémoire à chaque affichage du shortcode (limité à 5 Mo pour des raisons de sécurité).
- En cas d'échec de création du dossier privé (permissions insuffisantes, serveur Nginx sans règle équivalente), le fichier est stocké dans le dossier public uploads avec un message d'avertissement.

=== Performance ===
- Le parsing CSV utilise str_getcsv qui est optimisé pour les grands fichiers.
- Les lignes vides sont ignorées pour accélérer le traitement.
- La lecture s'arrête dès que la colonne C (nom de l'encadrant) est vide sur une ligne, évitant de parcourir tout le fichier inutilement.

=== Limitations ===
- Le plugin ne gère pas les formats de date avec année (ex : 12/12/2026) dans les en-têtes - il compare uniquement jour et mois.
- Si plusieurs colonnes contiennent la même date, la première trouvée est utilisée.
- Les noms des encadrants ne sont pris que depuis la colonne C (index 2).

== Changelog ==

=== 3.31.7 (30 décembre 2026) ===
* Correction : Erreur "Page introuvable" lors de la sélection d'un samedi — le séparateur d'URL (? ou &) est désormais calculé à partir de REQUEST_URI et la valeur est échappée

=== 3.31.6 (30 décembre 2026) ===
* Amélioration : Grisage léger (une ligne sur deux, couleur #f0f0f0) dans les tableaux principal et compact pour améliorer la lisibilité

=== 3.31.1 (21 décembre 2026) ===
* Nouvelle fonctionnalité : Ajout d'un sélecteur de samedi dans le tableau compact pour choisir quelle semaine afficher
* Amélioration : Le samedi par défaut sélectionné correspond à la date calculée par le plugin

=== 3.30 (13 décembre 2026) ===
* Sécurité : Ajout de validation MIME explicite avec wp_check_filetype_and_ext()
* Sécurité : Vérification que .htaccess est bien créé et lisible
* Sécurité : Message d'avertissement si stockage dans dossier public
* Performance : Suppression de l'inclusion redondante de csv-handler.php
* Robustesse : Utilisation de rtrim() au lieu de trim() pour préserver les tabulations finales
* Code propre : Remplacement des comparaisons == par === pour plus de rigueur
* Documentation : Ajout d'un README.txt complet avec changelog

=== 3.29 (12 décembre 2026) ===
* Fonctionnalité : Ajout d'un second tableau compact pour le samedi suivant (+7 jours)
* Affichage : Tous les groupes sont affichés (avec "Aucun" si vide) dans le second tableau
* Documentation : Mise à jour du README avec mention du second tableau

=== 3.28 (11 décembre 2026) ===
* Sécurité : Ajout de current_user_can() sur la page admin
* Sécurité : Protection du debug log réservé aux administrateurs
* Upload : Validation plus stricte (extension .csv, taille max 5 Mo)
* Stockage : Renommage aléatoire des fichiers uploadés
* Code : Correction de la fonction csv_group_viewer_get_delimiter()

=== 3.27 (10 décembre 2026) ===
* Fonctionnalité : Utilisation réelle du délimiteur configuré (virgule, point-virgule ou tabulation)
* Correspondance de date : Accepte les formats avec ou sans zéro initial
* Code : Renommage de csv_group_viewer_get_next_saturday() en csv_group_viewer_get_saturday()
* Documentation : Harmonisation des textes sur "samedi concerné"

=== 3.26 (09 décembre 2026) ===
* Hygiène du code : Correction des problèmes identifiés
* Sécurité : Utilisation de plugin_dir_path() au lieu d'ABSPATH hardcoded
* Robustesse : Validation de la gestion fopen() avec if ($handle)
* Correction : Acceptation de l'index 0 pour la ligne d'en-tête
* Performance : Limitation de l'aperçu à 50 lignes (compte total des lignes non limité)
* Code : Suppression du double return dans shortcode-display.php

=== 3.25 ===
* Ajout du support du délimiteur configurable
* Amélioration de la gestion des erreurs d'upload

== Support ==
Pour toute question ou problème, veuillez consulter la documentation WordPress.org ou contacter le développeur.

== Traduction ==
Ce plugin est distribué avec tous les codes sources et peut être traduit dans d'autres langues.

== Licence ==
GPLv2 ou supérieur