<?php
/**
 * Vérification de la version du plugin CSV Group Viewer
 * 
 * Assure que toutes les références à la version sont synchronisées :
 * - csv-group-viewer.php (header)
 * - readme.txt
 * - composer.json
 * - Git tag (si disponible)
 */

echo "\n========================================\n";
echo "  Vérification de la Version\n";
echo "========================================\n\n";

$version_issues = array();
$version_sources = array();

// ==================== EXTRAIRE LA VERSION DU FICHIER PRINCIPAL ====================

echo "--- Extraction de la version du fichier principal ---\n\n";

// Trouver le chemin du plugin en utilisant glob ou le chemin direct
$plugin_path = __DIR__ . '/../../csv-group-viewer.php';

if ( ! file_exists( $plugin_path ) ) {
    // Chercher dynamiquement en remontant les répertoires
    $plugin_dir = __DIR__;
    while ( ! file_exists( $plugin_dir . '/csv-group-viewer.php' ) && ! in_array( basename( $plugin_dir ), array( 'wp-content', 'wp-includes', 'vendor' ) ) ) {
        $plugin_dir = dirname( $plugin_dir );
    }
    
    $plugin_path = $plugin_dir . '/csv-group-viewer.php';
}

if ( ! file_exists( $plugin_path ) ) {
    echo "⚠ Fichier inexistant : $plugin_path\n";
    $version_issues[] = "Fichier inexistant : $plugin_path";
} else {
    echo "✓ Fichier trouvé : $plugin_path\n";
    
    $content = file_get_contents( $plugin_path );
    echo "✓ Contenu chargé (" . strlen($content) . " octets)\n";
    
    // Extraire la version du header PHPDoc (format: * Version: X.X.X)
    if ( preg_match( '/\* Version:\s*(\d+\.\d+\.\d+)/', $content, $matches ) ) {
        $plugin_version = $matches[1];
        echo "✓ Version dans csv-group-viewer.php : {$plugin_version}\n";
        
        // Vérifier le format de version sémantique
        $parts = explode( '.', $plugin_version );
        if ( count( $parts ) !== 3 ) {
            $version_issues[] = "Format de version invalide : $plugin_version (doit être MAJEUR.MINEUR.CORRECTIF)";
        } elseif ( ! is_numeric( $parts[0] ) || 
                  ! is_numeric( $parts[1] ) || 
                  ! is_numeric( $parts[2] ) ) {
            $version_issues[] = "Format de version invalide : $plugin_version (tous les nombres doivent être numériques)";
        } else {
            echo "  ✓ Format de version sémantique valide\n";
        }
        
        $version_sources['plugin'] = $plugin_version;
    } else {
        // Regex alternative sans le motif "* " - avec des délimiteurs explicites
        if ( preg_match( '/Version:\s*([\d.]+)/', $content, $matches ) ) {
            $plugin_version = $matches[1];
            echo "✓ Version dans csv-group-viewer.php : {$plugin_version}\n";
            
            // Vérifier le format de version sémantique
            $parts = explode( '.', $plugin_version );
            if ( count( $parts ) !== 3 ) {
                $version_issues[] = "Format de version invalide : $plugin_version (doit être MAJEUR.MINEUR.CORRECTIF)";
            } elseif ( ! is_numeric( $parts[0] ) || 
                      ! is_numeric( $parts[1] ) || 
                      ! is_numeric( $parts[2] ) ) {
                $version_issues[] = "Format de version invalide : $plugin_version (tous les nombres doivent être numériques)";
            } else {
                echo "  ✓ Format de version sémantique valide\n";
            }
            
            $version_sources['plugin'] = $plugin_version;
        } else {
            echo "⚠ La regex n'a pas trouvé la version dans le fichier\n";
            // Afficher les lignes contenant "Version" pour déboguer
            if (preg_match_all('/Version.*?/', $content, $version_lines)) {
                echo "Lignes trouvées : " . implode(", ", $version_lines[0]) . "\n";
            }
            $version_issues[] = "La constante Version n'est pas trouvée dans csv-group-viewer.php";
        }
    }
}

// ==================== EXTRAIRE LA VERSION DE README.TXT ====================

echo "\n--- Extraction de la version de readme.txt ---\n\n";

$readme_path = dirname(dirname(__DIR__)) . '/readme.txt';

if ( file_exists( $readme_path ) ) {
    $content = file_get_contents( $readme_path );
    
    if ( preg_match( '/Version:\s*(\d+\.\d+\.\d+)/', $content, $matches ) ) {
        $readme_version = $matches[1];
        echo "✓ Version dans readme.txt : $readme_version\n";
        
        if ( isset( $version_sources['plugin'] ) && $plugin_version !== $readme_version ) {
            $version_issues[] = "Version incohérente entre plugin ($plugin_version) et readme.txt ($readme_version)";
        } else {
            echo "  ✓ Version synchronisée avec le plugin\n";
        }
        
        $version_sources['readme'] = $readme_version;
    } else {
        echo "⚠ Attention : La version n'est pas trouvée dans readme.txt\n";
    }
} else {
    echo "⚠ Attention : Le fichier readme.txt n'existe pas\n";
}

// ==================== EXTRAIRE LA VERSION DE COMPOSER.JSON ====================

echo "\n--- Extraction de la version de composer.json ---\n\n";

$composer_path = dirname(dirname(__DIR__)) . '/composer.json';

if ( file_exists( $composer_path ) ) {
    $content = file_get_contents( $composer_path );
    
    if ( preg_match( '/"version"\s*:\s*"(\d+\.\d+\.\d+)"/', $content, $matches ) ) {
        $composer_version = $matches[1];
        echo "✓ Version dans composer.json : $composer_version\n";
        
        if ( isset( $version_sources['plugin'] ) && $plugin_version !== $composer_version ) {
            $version_issues[] = "Version incohérente entre plugin ($plugin_version) et composer.json ($composer_version)";
        } else {
            echo "  ✓ Version synchronisée avec le plugin\n";
        }
        
        $version_sources['composer'] = $composer_version;
    } else {
        echo "⚠ Attention : La version n'est pas trouvée dans composer.json\n";
    }
} else {
    echo "⚠ Attention : Le fichier composer.json n'existe pas\n";
}

// ==================== VÉRIFICATION DU TAG GIT (SI DISPONIBLE) ====================

echo "\n--- Vérification du tag Git ---\n\n";

$git_tag_file = dirname(dirname(__DIR__)) . '/.git/refs/tags';

if ( is_dir( $git_tag_file ) ) {
    // Liste des tags Git
    $tags = glob( $git_tag_file . '/*' );
    
    if ( ! empty( $tags ) ) {
        foreach ( $tags as $tag_path ) {
            $tag_name = basename( $tag_path );
            echo "  Tag Git trouvé : $tag_name\n";
            
            // Le tag devrait commencer par 'v' et correspondre à la version
            if ( preg_match( '/^v(\d+\.\d+\.\d+)$/', $tag_name, $tag_matches ) ) {
                $tag_version = $tag_matches[1];
                
                if ( isset( $version_sources['plugin'] ) && $plugin_version !== $tag_version ) {
                    $version_issues[] = "Version incohérente entre plugin ($plugin_version) et tag Git ($tag_version)";
                } else {
                    echo "    ✓ Tag Git synchronisé avec le plugin\n";
                }
            } else {
                echo "    ⚠ Format de tag inattendu : $tag_name\n";
            }
        }
    } else {
        echo "  ⚠ Aucun tag Git trouvé\n";
    }
} else {
    echo "  ⚠ Le dossier .git/refs/tags n'existe pas (pas d'informations Git disponibles)\n";
}

// ==================== RÉSUMAT DES VERSIONS ====================

echo "\n========================================\n";
echo "  RÉSUMAT DES VERSIONS\n";
echo "========================================\n\n";

if ( ! empty( $version_sources ) ) {
    echo "Sources de version :\n";
    foreach ( $version_sources as $source => $version ) {
        echo "  - $source : $version\n";
    }
}

// ==================== RÉSUMAT DES ISSUES ====================

echo "\n========================================\n";
echo "  RÉSUMAT DES ISSUES\n";
echo "========================================\n\n";

if ( empty( $version_issues ) ) {
    echo "✓ Toutes les versions sont synchronisées !\n";
    exit( 0 );
} else {
    echo "✗ Issues de version trouvées :\n";
    foreach ( $version_issues as $issue ) {
        echo "  - $issue\n";
    }
    
    echo "\n⚠ Attention : Veuillez corriger les incohérences de version.\n";
    exit( 1 );
}
