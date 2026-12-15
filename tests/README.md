# Tests CSV Group Viewer

Ce dossier contient les tests unitaires pour le plugin CSV Group Viewer.

## Structure des tests

```
tests/
├── bootstrap.php              # Configuration initiale des tests
├── phpunit.xml                # Configuration PHPUnit
├── test-runner.php            # Script d'exécution principal
├── TestRunner.php             # Classe de runner simple (sans PHPUnit)
├── run-tests.php              # Alternative d'exécution
├── fixtures/                  # Fichiers CSV pour les tests
│   ├── sample-dates.csv       # Échantillon avec dates
│   ├── sample-groups.csv      # Échantillon complet
│   ├── multi-week.csv         # Données multi-semaines
│   ├── no-date.csv            # Sans colonne de date
│   ├── simple-table.csv       # Tableau simple
│   ├── multi-person.csv       # Plusieurs personnes par groupe
│   ├── invalid.csv            # Fichier invalide (PHP)
│   ├── test-stop-on-empty.csv # Test arrêt sur nom vide
│   ├── test-invalid-group.csv # Groupe non valide
│   ├── count-lines-test.csv   # Pour comptage de lignes
│   ├── special-chars.csv      # Caractères spéciaux
│   └── mixed.csv              # Données mixtes
├── test-csv-handler.php       # Tests du traitement CSV
├── test-admin-settings.php    # Tests des paramètres admin
└── test-shortcode-display.php # Tests du shortcode display
```

## Exécution des tests

### Avec PHPUnit (recommandé)

```bash
# Installer PHPUnit via Composer
composer install

# Lancer les tests
vendor/bin/phpunit tests/phpunit.xml

# Ou depuis le dossier plugin
cd /workspace/planning_vtt/wp-content/plugins/csv-group-viewer
php vendor/bin/phpunit tests/
```

### Sans PHPUnit (mode simple)

```bash
# Exécuter les tests directement
php tests/test-runner.php

# Ou utiliser le script PHP simple
php tests/run-tests.php
```

### Via WordPress CLI

```bash
wp plugin test csv-group-viewer --path=/workspace/planning_vtt
```

## Description des tests

### test-csv-handler.php
- `test_get_saturday_returns_correct_date()` - Calcul du samedi
- `test_get_delimiter_default()` - Délimiteur par défaut
- `test_find_target_column_matches_date()` - Recherche de colonne par date
- `test_find_target_column_handles_no_leading_zero()` - Dates sans zéro initial
- `test_find_target_column_handles_different_separators()` - Séparateurs variés
- `test_process_rows_assigns_people_to_groups()` - Traitement des lignes
- `test_process_rows_stops_on_empty_name()` - Arrêt sur nom vide
- `test_process_rows_ignores_invalid_groups()` - Ignorer les groupes invalides
- `test_check_filetype_csv()` - Validation MIME
- `test_csv_extension_validation()` - Validation extension
- `test_next_saturday_is_7_days_later()` - Samedi suivant

### test-admin-settings.php
- `test_csv_extension_validation()` - Validation extension CSV
- `test_file_size_validation()` - Validation taille fichier (5 Mo max)
- `test_upload_error_codes()` - Codes d'erreur upload
- `test_header_line_index_validation()` - Validation index ligne
- `test_delimiter_validation()` - Validation délimiteur
- `test_count_lines()` - Comptage de lignes
- `test_private_dir_creation()` - Création dossier privé
- `test_nonce_validation()` - Validation nonces
- `test_sanitize_text_field()` - Sanitization entrées

### test-shortcode-display.php
- `test_shortcode_without_file()` - Sans fichier
- `test_shortcode_with_invalid_file()` - Fichier invalide
- `test_shortcode_with_missing_date()` - Date introuvable
- `test_date_format_with_leading_zero()` - Format date zéro initial
- `test_date_format_without_leading_zero()` - Format date sans zéro
- `test_table_html_structure()` - Structure HTML tableau
- `test_second_table_generation()` - Second tableau (samedi suivant)
- `test_html_escaping()` - Échappement HTML
- `test_multi_line_names()` - Noms multi-lignes

## Fixtures de test

Les fichiers CSV dans `fixtures/` servent à tester :
- Le parsing CSV avec différents formats
- La gestion des dates (avec/sans zéro initial)
- Les groupes valides et invalides
- L'arrêt du traitement sur nom vide
- Les caractères spéciaux et échappement HTML

## Couverture de code

Pour générer un rapport de couverture :

```bash
vendor/bin/phpunit --coverage-text tests/
```

## Notes importantes

- Les tests nécessitent WordPress 5.0+
- Certains tests peuvent être skipés dans l'environnement de test si `wp_upload_dir()` n'est pas disponible
- Les tests vérifient la sécurité (échappement HTML, validation MIME, etc.)
- Les performances sont testées via le comptage de lignes

## Contribuer aux tests

Pour ajouter un nouveau test :

1. Créer une méthode `test_*()` dans une classe existante ou créer un nouveau fichier
2. Utiliser les fixtures appropriés dans `fixtures/`
3. Lancer les tests pour vérifier qu'ils passent
4. Ajouter le test au README si nécessaire
