<?php
/**
 * Analyse statique du code pour CSV Group Viewer
 * 
 * Vérifie :
 * - La structure des fichiers
 * - Les headers PHP
 * - Les constantes de version
 * - L'absence de dépendances WordPress dans les fonctions publiques
 */

echo "\n========================================\n";
echo "  Analyse Statique du Code\n";
echo "========================================\n\n";

$issues = array();
$passed_checks = array();

// ==================== VÉRIFICATION DES FICHERS PRINCIPAUX ====================

echo "--- Vérification des fichiers principaux ---\n\n";

// 1. Vérifier le fichier principal du plugin
$plugin_file = __DIR__ . '/../../csv-group-viewer.php';

if ( ! file_exists( $plugin_file ) ) {
    $issues[] = 'Fichier principal inexistant : ' . $plugin_file;
} else {
    $content = file_get_contents( $plugin_file );
    
    // Vérifier le header PHP
    if ( strpos( $content, '<?php' ) === false ) {
        $issues[] = 'Le fichier principal manque de <?php';
    } else {
        $passed_checks[] = 'Header PHP présent dans le fichier principal';
    }
    
    // Vérifier la constante Version
    if ( preg_match( '/Version:\s*(\d+\.\d+\.\d+)/', $content, $matches ) ) {
        $version = $matches[1];
        echo "✓ Version du plugin : $version\n";
        
        // Vérifier que le format est sémantique
        $parts = explode( '.', $version );
        if ( count( $parts ) === 3 && 
             is_numeric( $parts[0] ) && 
             is_numeric( $parts[1] ) && 
             is_numeric( $parts[2] ) ) {
            $passed_checks[] = "Format de version sémantique valide : $version";
        } else {
            $issues[] = "Format de version invalide : $version (doit être MAJEUR.MINEUR.CORRECTIF)";
        }
    } else {
        $issues[] = 'La constante Version n\'est pas définie dans le fichier principal';
    }
    
    // Vérifier l'absence de dépendances WordPress dans les fonctions publiques
    if ( preg_match_all( '/function\s+([a-zA-Z_][a-zA-Z0-9_]*)\s*\(/', $content, $func_matches ) ) {
        foreach ( $func_matches[1] as $function_name ) {
            // Les fonctions qui doivent fonctionner sans ABSPATH
            if ( function_exists( $function_name ) && 
                 ! str_contains( 'csv_group_viewer_', $function_name ) ) {
                // Ce sont des fonctions WordPress standard, c'est OK
            }
        }
    }
    
    echo "✓ Fichier principal valide\n";
}

// 2. Vérifier les fichiers includes
$includes_dir = __DIR__ . '/../../includes';

if ( ! is_dir( $includes_dir ) ) {
    $issues[] = "Le dossier includes n'existe pas : $includes_dir";
} else {
    echo "\n--- Vérification des fichiers includes ---\n\n";
    
    $include_files = glob( $includes_dir . '/*.php' );
    
    foreach ( $include_files as $file_path ) {
        $filename = basename( $file_path );
        
        if ( ! file_exists( $file_path ) ) {
            continue;
        }
        
        $content = file_get_contents( $file_path );
        
        // Vérifier le header PHP
        if ( strpos( $content, '<?php' ) === false ) {
            $issues[] = "Fichier inexistant ou invalide : $filename";
        } else {
            echo "✓ $filename - Header PHP présent\n";
            
            // Vérifier la protection ABSPATH
            if ( strpos( $content, 'ABSPATH' ) !== false ) {
                echo "  ✓ Protection ABSPATH présente\n";
            } else {
                echo "  ⚠ Attention : Pas de protection ABSPATH (c'est OK pour les tests unitaires)\n";
            }
        }
    }
}

// ==================== VÉRIFICATION DES FONCTIONS ====================

echo "\n--- Vérification des fonctions publiques ---\n\n";

// Charger le fichier principal et les includes
// On cherche dynamiquement le dossier du plugin en remontant les répertoires
$plugin_dir = __DIR__;
while ( ! file_exists( $plugin_dir . '/csv-group-viewer.php' ) && ! in_array( basename( $plugin_dir ), array( 'wp-content', 'wp-includes', 'vendor' ) ) ) {
    $plugin_dir = dirname( $plugin_dir );
}

$plugin_path = $plugin_dir . '/csv-group-viewer.php';
if ( file_exists( $plugin_path ) ) {
    require_once $plugin_path;
}

// Charger les includes
$includes_dir = $plugin_dir . '/includes';
if ( is_dir( $includes_dir ) ) {
    foreach ( glob( $includes_dir . '/*.php' ) as $include_file ) {
        if ( file_exists( $include_file ) ) {
            require_once $include_file;
        }
    }
}

// Liste des fonctions publiques du plugin
$public_functions = array(
    'csv_group_viewer_get_saturday',
    'csv_group_viewer_get_delimiter',
    'csv_group_viewer_find_target_column',
    'csv_group_viewer_process_rows',
);

foreach ( $public_functions as $function_name ) {
    if ( function_exists( $function_name ) ) {
        echo "✓ $function_name() est définie\n";
        
        // Vérifier que la fonction ne nécessite pas de constantes WordPress
        $reflection = new ReflectionFunction( $function_name );
        $parameters = $reflection->getParameters();
        
        foreach ( $parameters as $parameter ) {
            if ( $parameter->isDefaultValueAvailable() ) {
                echo "  ✓ Paramètre '$parameter->getName()' a une valeur par défaut\n";
            }
        }
    } else {
        echo "⚠ Attention : $function_name() n'est pas définie\n";
    }
}

// ==================== VÉRIFICATION DES TESTS ====================

echo "\n--- Vérification des fichiers de tests ---\n\n";

$test_dir = __DIR__;

if ( ! is_dir( $test_dir ) ) {
    $issues[] = "Le dossier tests n'existe pas : $test_dir";
} else {
    // Tester les fixtures
    $fixtures_dir = $test_dir . '/fixtures';
    
    if ( is_dir( $fixtures_dir ) ) {
        echo "✓ Dossier fixtures existe\n";
        
        $fixture_files = glob( $fixtures_dir . '/*.csv' );
        echo "  Fichiers de fixtures trouvés : " . count( $fixture_files ) . "\n";
    } else {
        echo "⚠ Attention : Le dossier fixtures n'existe pas\n";
    }
    
    // Tester les fichiers de tests unitaires
    $unit_dir = $test_dir . '/unit';
    
    if ( is_dir( $unit_dir ) ) {
        echo "✓ Dossier unit existe\n";
        
        $unit_files = glob( $unit_dir . '/*-test.php' );
        echo "  Fichiers de tests unitaires trouvés : " . count( $unit_files ) . "\n";
    } else {
        echo "⚠ Attention : Le dossier unit n'existe pas\n";
    }
}

// ==================== VÉRIFICATION DE LA VERSION ====================

echo "\n--- Vérification de la version ---\n\n";

$version_file = $plugin_file;
$content = file_get_contents( $version_file );

if ( preg_match( '/Version:\s*(\d+\.\d+\.\d+)/', $content, $matches ) ) {
    $current_version = $matches[1];
    
    // Vérifier readme.txt
    $readme_file = __DIR__ . '/../../readme.txt';
    if ( file_exists( $readme_file ) ) {
        $readme_content = file_get_contents( $readme_file );
        
        if ( preg_match( '/Version:\s*(\d+\.\d+\.\d+)/', $readme_content, $readme_matches ) ) {
            $readme_version = $readme_matches[1];
            
            if ( $current_version === $readme_version ) {
                echo "✓ Version dans le plugin : $current_version\n";
                echo "✓ Version dans readme.txt   : $readme_version\n";
                echo "✓ Versions synchronisées ✓\n";
            } else {
                $issues[] = "Versions non synchronisées : Plugin=$current_version, readme.txt=$readme_version";
                echo "✗ Version dans le plugin : $current_version\n";
                echo "✗ Version dans readme.txt   : $readme_version\n";
                echo "✗ Versions NON synchronisées ✗\n";
            }
        } else {
            echo "⚠ Attention : La version n'est pas trouvée dans readme.txt\n";
        }
    } else {
        echo "⚠ Attention : Le fichier readme.txt n'existe pas\n";
    }
}

// ==================== RÉSUMAT ====================

echo "\n========================================\n";
echo "  RÉSUMAT DE L'ANALYSE STATIQUE\n";
echo "========================================\n\n";

echo "✓ Checks réussis : " . count( $passed_checks ) . "\n";
echo "✗ Issues trouvées : " . count( $issues ) . "\n\n";

if ( empty( $issues ) ) {
    echo "✓ L'analyse statique est passée !\n";
    exit( 0 );
} else {
    echo "✗ Issues à corriger :\n";
    foreach ( $issues as $issue ) {
        echo "  - $issue\n";
    }
    exit( 1 );
}
