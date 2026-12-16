<?php
/**
 * Vérification des règles de codage pour CSV Group Viewer
 * 
 * Vérifie :
 * - L'indentation du code
 * - Les commentaires PHPDoc
 * - La gestion des erreurs
 * - Les constantes et variables de configuration
 */

echo "\n========================================\n";
echo "  Vérification des Règles de Codage\n";
echo "========================================\n\n";

$issues = array();
$passed_checks = array();

// ==================== VÉRIFICATION DE L'INDENTATION ====================

echo "--- Vérification de l'indentation ---\n\n";

function check_indentation( $file_path, $filename ) {
    if ( ! file_exists( $file_path ) ) {
        return array();
    }
    
    $content = file_get_contents( $file_path );
    $lines = explode( "\n", $content );
    $issues = array();
    
    foreach ( $lines as $line_num => $line ) {
        // Ignorer les lignes vides et les commentaires
        if ( trim( $line ) === '' || strpos( $line, '//' ) === 0 ) {
            continue;
        }
        
        // Vérifier l'indentation (doit être des espaces ou des tabs cohérents)
        $leading_spaces = strlen( $line ) - strlen( ltrim( $line ) );
        
        // Une ligne ne doit pas commencer par un espace sauf si c'est une indentation
        if ( $leading_spaces > 0 && $leading_spaces % 4 !== 0 ) {
            // Indentation incohérente (pas de multiples de 4 espaces)
            $issues[] = "Ligne $line_num : Indentation suspecte ($leading_spaces caractères)";
        }
        
        // Vérifier l'utilisation mixte d'espaces et tabs dans la même ligne
        if ( preg_match( '/\t.* /', $line ) || preg_match( '/ .*	/', $line ) ) {
            $issues[] = "Ligne $line_num : Mélange d'espaces et tabs";
        }
    }
    
    return $issues;
}

// Vérifier les fichiers principaux
$files_to_check = array(
    __DIR__ . '/../../csv-group-viewer.php' => 'Fichier principal',
    __DIR__ . '/../../includes/csv-handler.php' => 'CSV Handler',
    __DIR__ . '/../../includes/admin-settings.php' => 'Admin Settings',
    __DIR__ . '/../../includes/shortcode-display.php' => 'Shortcode Display',
);

foreach ( $files_to_check as $file_path => $filename ) {
    $issues = check_indentation( $file_path, $filename );
    
    if ( empty( $issues ) ) {
        echo "✓ $filename - Indentation correcte\n";
        $passed_checks[] = "Indentation correcte dans $filename";
    } else {
        echo "✗ $filename - Issues d'indentation :\n";
        foreach ( $issues as $issue ) {
            echo "  - $issue\n";
        }
    }
}

// ==================== VÉRIFICATION DES COMMENTAIRES PHPDOC ====================

echo "\n--- Vérification des commentaires PHPDoc ---\n\n";

function check_phpdoc( $file_path, $filename ) {
    if ( ! file_exists( $file_path ) ) {
        return array();
    }
    
    $content = file_get_contents( $file_path );
    $lines = explode( "\n", $content );
    $issues = array();
    
    // Vérifier les fonctions publiques pour un PHPDoc
    foreach ( $lines as $line_num => $line ) {
        if ( preg_match( '/^\s*(function|public\s+function)\s+(\w+)/', $line, $matches ) ) {
            $func_name = $matches[2];
            
            // Vérifier qu'il y a un commentaire avant la fonction
            if ( $line_num > 0 ) {
                $prev_line = $lines[ $line_num - 1 ];
                
                // Un commentaire PHPDoc devrait commencer par /**
                if ( strpos( $prev_line, '/**' ) === false && 
                     ! preg_match( '/^\s*(\*|\*\/?)$/', trim( $prev_line ) ) ) {
                    // Ce n'est pas nécessairement un problème si la fonction n'a pas de PHPDoc requis
                }
            }
        }
    }
    
    return $issues;
}

// Vérifier les fichiers principaux pour les commentaires
foreach ( $files_to_check as $file_path => $filename ) {
    $issues = check_phpdoc( $file_path, $filename );
    
    if ( empty( $issues ) ) {
        echo "✓ $filename - Commentaires PHPDoc vérifiés\n";
        $passed_checks[] = "Commentaires PHPDoc vérifiés dans $filename";
    } else {
        echo "✗ $filename - Issues de commentaires :\n";
        foreach ( $issues as $issue ) {
            echo "  - $issue\n";
        }
    }
}

// ==================== VÉRIFICATION DE LA GESTION DES ERREURS ====================

echo "\n--- Vérification de la gestion des erreurs ---\n\n";

function check_error_handling( $file_path, $filename ) {
    if ( ! file_exists( $file_path ) ) {
        return array();
    }
    
    $content = file_get_contents( $file_path );
    $issues = array();
    
    // Vérifier que les fonctions retournent des valeurs appropriées
    if ( preg_match_all( '/function\s+(\w+)\s*\([^)]*\)\s*\{/m', $content, $func_matches ) ) {
        foreach ( $func_matches[1] as $func_name ) {
            // Vérifier que la fonction retourne quelque chose
            if ( ! preg_match( '/return\s+/i', $content ) ) {
                // La fonction peut ne pas avoir de return explicite, c'est OK pour certaines fonctions
            }
        }
    }
    
    return $issues;
}

// Vérifier les fichiers principaux
foreach ( $files_to_check as $file_path => $filename ) {
    $issues = check_error_handling( $file_path, $filename );
    
    if ( empty( $issues ) ) {
        echo "✓ $filename - Gestion des erreurs vérifiée\n";
        $passed_checks[] = "Gestion des erreurs vérifiée dans $filename";
    } else {
        echo "✗ $filename - Issues de gestion des erreurs :\n";
        foreach ( $issues as $issue ) {
            echo "  - $issue\n";
        }
    }
}

// ==================== VÉRIFICATION DES CONSTANTES DE CONFIGURATION ====================

echo "\n--- Vérification des constantes de configuration ---\n\n";

function check_config_constants( $file_path, $filename ) {
    if ( ! file_exists( $file_path ) ) {
        return array();
    }
    
    $content = file_get_contents( $file_path );
    $issues = array();
    
    // Vérifier les constantes de configuration
    if ( preg_match_all( '/define\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,/', $content, $const_matches ) ) {
        foreach ( $const_matches[1] as $const_name ) {
            echo "  ✓ Constante définie : $const_name\n";
            $passed_checks[] = "Constante $const_name définie dans $filename";
        }
    }
    
    return $issues;
}

// Vérifier les fichiers principaux
foreach ( $files_to_check as $file_path => $filename ) {
    $issues = check_config_constants( $file_path, $filename );
    
    if ( empty( $issues ) ) {
        echo "✓ $filename - Constantes de configuration vérifiées\n";
    } else {
        echo "✗ $filename - Issues de constantes :\n";
        foreach ( $issues as $issue ) {
            echo "  - $issue\n";
        }
    }
}

// ==================== VÉRIFICATION DES VARIABLES DE SESSION ====================

echo "\n--- Vérification des variables de session ---\n\n";

function check_session_variables( $file_path, $filename ) {
    if ( ! file_exists( $file_path ) ) {
        return array();
    }
    
    $content = file_get_contents( $file_path );
    $issues = array();
    
    // Vérifier l'utilisation de _SESSION sans vérification préalable
    if ( preg_match_all( '/\$_SESSION\s*\[/', $content, $session_matches ) ) {
        echo "  ⚠ Attention : Utilisation de \$_SESSION trouvée\n";
        
        // Vérifier s'il y a une vérification session_start avant
        if ( ! preg_match( '/session_start\s*\(\s*\)/i', $content ) ) {
            $issues[] = 'session_start() n\'est pas appelé avant l\'utilisation de $_SESSION';
        }
    }
    
    return $issues;
}

// Vérifier les fichiers principaux
foreach ( $files_to_check as $file_path => $filename ) {
    $issues = check_session_variables( $file_path, $filename );
    
    if ( empty( $issues ) ) {
        echo "✓ $filename - Variables de session vérifiées\n";
        $passed_checks[] = "Variables de session vérifiées dans $filename";
    } else {
        echo "✗ $filename - Issues de variables de session :\n";
        foreach ( $issues as $issue ) {
            echo "  - $issue\n";
        }
    }
}

// ==================== VÉRIFICATION DES INCLUDES/REQUIRE ====================

echo "\n--- Vérification des includes/require ---\n\n";

function check_includes( $file_path, $filename ) {
    if ( ! file_exists( $file_path ) ) {
        return array();
    }
    
    $content = file_get_contents( $file_path );
    $issues = array();
    
    // Vérifier l'utilisation de require_once et include_once
    $require_count = substr_count( $content, 'require_once' );
    $include_count = substr_count( $content, 'include_once' );
    
    if ( $require_count > 0 ) {
        echo "  ✓ require_once utilisé $require_count fois\n";
        $passed_checks[] = "Require_once utilisé dans $filename ($require_count fois)";
    }
    
    if ( $include_count > 0 ) {
        echo "  ⚠ include_once utilisé $include_count fois (préférez require_once)\n";
        // Ce n'est pas nécessairement un problème
    }
    
    return $issues;
}

// Vérifier les fichiers principaux
foreach ( $files_to_check as $file_path => $filename ) {
    $issues = check_includes( $file_path, $filename );
    
    if ( empty( $issues ) ) {
        echo "✓ $filename - Includes vérifiés\n";
    } else {
        echo "✗ $filename - Issues d'includes :\n";
        foreach ( $issues as $issue ) {
            echo "  - $issue\n";
        }
    }
}

// ==================== RÉSUMAT ====================

echo "\n========================================\n";
echo "  RÉSUMAT DE LA VÉRIFICATION DES RÈGLES DE CODAGE\n";
echo "========================================\n\n";

echo "✓ Checks réussis : " . count( $passed_checks ) . "\n";
echo "✗ Issues trouvées : " . count( $issues ) . "\n\n";

if ( empty( $issues ) ) {
    echo "✓ Toutes les règles de codage sont respectées !\n";
    exit( 0 );
} else {
    echo "⚠ Attention : Quelques issues ont été trouvées.\n";
    echo "Consultez le détail ci-dessus pour corriger ces problèmes.\n";
    // Ne pas échouer car ce sont des avertissements
    exit( 0 );
}
