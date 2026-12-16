# Tests CSV Group Viewer

Ce dossier contient les scripts d'analyse et de vérification du plugin **sans nécessiter WordPress**.

## 📁 Structure du dossier `tests/`

```
tests/
├── static-analysis.php          # Analyse statique du code (structure, headers)
├── coding-rules.php             # Vérification des règles de codage
├── version-check.php            # Vérification de la synchronisation des versions
├── README.md                    # Cette documentation
└── unit/                        # Tests unitaires (vide - à peupler si besoin)
```

## 🎯 Ce que couvrent les tests

### Analyse Statique (`static-analysis.php`)

Vérifie la structure du code :
- ✅ Structure des fichiers principaux (csv-group-viewer.php)
- ✅ Headers PHP présents dans les includes
- ✅ Protection ABSPATH dans le code
- ✅ Format de version sémantique (MAJEUR.MINEUR.CORRECTIF)

### Vérification des Règles de Codage (`coding-rules.php`)

Vérifie les bonnes pratiques :
- ✅ Indentation cohérente (espaces ou tabs uniformes)
- ✅ Commentaires PHPDoc sur les fonctions publiques
- ✅ Gestion des erreurs appropriée (retour de valeurs)
- ✅ Utilisation de `require_once` plutôt que `include`
- ✅ Absence d'utilisation de `_SESSION` sans `session_start()`

### Vérification des Versions (`version-check.php`)

Assure la synchronisation des versions :
- ✅ Version dans `csv-group-viewer.php` (header PHPDoc)
- ✅ Format de version sémantique valide (MAJEUR.MINEUR.CORRECTIF)
- ✅ Comparaison avec le tag Git (si présent)
- ✅ Comparaison avec `readme.txt` (si présent)
- ✅ Comparaison avec `composer.json` (si présent)

## 🚀 Utilisation

### Exécuter l'analyse statique

```bash
cd /workspace/planning_vtt/wp-content/plugins/csv-group-viewer
php tests/static-analysis.php
```

**Ce qui est vérifié :**
- Structure des fichiers principaux
- Headers PHP présents dans les includes
- Protection ABSPATH dans le code
- Format de version sémantique

### Vérifier la version du plugin

```bash
php tests/version-check.php
```

**Ce qui est vérifié :**
- Version dans `csv-group-viewer.php`
- Format de version sémantique (MAJEUR.MINEUR.CORRECTIF)
- Synchronisation avec le tag Git (si présent)
- Comparaison avec `readme.txt` et `composer.json`

### Vérifier les règles de codage

```bash
php tests/coding-rules.php
```

**Ce qui est vérifié :**
- Indentation cohérente
- Commentaires PHPDoc sur les fonctions publiques
- Gestion des erreurs appropriée
- Utilisation de `require_once` plutôt que `include`

### Exécuter toutes les vérifications

```bash
# Exécute tous les scripts de test en une commande
php tests/static-analysis.php && \
php tests/version-check.php && \
php tests/coding-rules.php
```

## 📋 Types de vérifications disponibles

| Type | Fichier | Couverture | Nécessite WordPress ? |
|------|---------|------------|----------------------|
| **Analyse Statique** | `static-analysis.php` | Structure fichiers, headers, version | ❌ Non |
| **Règles de codage** | `coding-rules.php` | Indentation, PHPDoc, includes | ❌ Non |
| **Vérification Version** | `version-check.php` | Synchronisation versions, tags Git | ❌ Non |

## 🧪 Comment ajouter un nouveau script d'analyse

1. Créez un fichier dans `tests/` avec un nom descriptif (ex: `check-something.php`)
2. Implémentez les vérifications nécessaires
3. Assurez-vous que le script fonctionne **sans WordPress**
4. Mettez à jour ce README pour documenter le nouveau script

```php
<?php
/**
 * Script d'analyse pour [nom]
 * 
 * @package CSV_Group_Viewer
 */

// Vos vérifications ici - sans dépendance WordPress

if (condition_est_fausse) {
    throw new Exception( 'Votre message d\'erreur' );
}
```

## ⚠️ Limitations

Ces scripts d'analyse **ne peuvent pas tester** :
- Le rendu de shortcode (nécessite `add_shortcode()`)
- Les uploads de fichiers (nécessite `wp_upload_dir()`, `wp_handle_upload()`)
- Les nonces et sécurité WordPress (`wp_nonce_field()`, `check_admin_referer()`)
- L'intégration avec les options WordPress (`get_option()`, `update_option()`)

Pour ces cas, utilisez :
- Les tests dans WordPress (avec `WP_UnitTestCase`)
- L'analyse statique pour vérifier la structure du code

## 🔄 Différence avec les tests WordPress

| Scripts d'analyse | Tests WordPress |
|-------------------|-----------------|
| Pas de dépendance à WordPress | Nécessitent WordPress |
| Fonctions pures en PHP natif | Utilisent `WP_UnitTestCase` |
| Exécutables n'importe où | Exécutables uniquement sur WordPress |
| Tests rapides et légers | Tests plus complets mais lourds |
| Idéal pour CI/CD rapide | Idéal pour tests d'intégration complets |

## 📝 Version actuelle du plugin

- **Version :** 3.31.0
- **Format :** Sémantique (MAJEUR.MINEUR.CORRECTIF)
- **Tags Git :** `v3.31.0`
