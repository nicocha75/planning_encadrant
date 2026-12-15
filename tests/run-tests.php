<?php
/**
 * Script d'exécution des tests CSV Group Viewer
 * 
 * Usage : php run-tests.php
 *        ou phpunit tests/phpunit.xml
 */

// Charger WordPress (nécessaire pour les tests)
define( 'WP_USE_THEMES', false );
require_once dirname( __DIR__ ) . '/../../../wp-load.php';

echo "\n========================================\n";
echo "  CSV Group Viewer - Tests Unitaires\n";
echo "========================================\n\n";

$test_files = array(
    'test-csv-handler.php' => 'Tests de traitement CSV',
    'test-admin-settings.php' => 'Tests des paramètres admin',
    'test-shortcode-display.php' => 'Tests du shortcode display',
);

$total_tests = 0;
$total_assertions = 0;
$failed_tests = array();

foreach ( $test_files as $file => $description ) {
    echo "----------------------------------------\n";
    echo "Test : $file\n";
    echo "Description : $description\n\n";

    if ( ! file_exists( dirname( __DIR__ ) . "/$file" ) ) {
        echo "[!] Fichier inexistant, skipped.\n\n";
        continue;
    }

    // Charger les fixtures
    require_once dirname( __DIR__ ) . '/fixtures/sample-dates.csv';
    require_once dirname( __DIR__ ) . '/fixtures/sample-groups.csv';
    require_once dirname( __DIR__ ) . '/fixtures/mixed.csv';

    // Inclure le fichier de test
    require_once dirname( __DIR__ ) . "/$file";

    // Récupérer les tests
    $tests = array();
    if ( class_exists( 'Test_CSV_Handler' ) ) {
        $tests['csv-handler'] = 'Test_CSV_Handler';
    }
    if ( class_exists( 'Test_Admin_Settings' ) ) {
        $tests['admin-settings'] = 'Test_Admin_Settings';
    }
    if ( class_exists( 'Test_Shortcode_Display' ) ) {
        $tests['shortcode-display'] = 'Test_Shortcode_Display';
    }

    foreach ( $tests as $name => $class_name ) {
        echo "  Exécution de : $class_name\n";

        // Créer une instance du test
        $test_instance = new $class_name();

        // Lister les méthodes de test
        $methods = get_class_methods( $class_name );
        $test_methods = array_filter( $methods, function( $method ) {
            return strpos( $method, 'test_' ) === 0;
        } );

        foreach ( $test_methods as $method ) {
            $total_tests++;
            
            try {
                // Exécuter le test
                $test_instance->$method();
                echo "    ✓ {$method}() - OK\n";
            } catch ( Exception $e ) {
                echo "    ✗ {$method}() - ÉCHEC\n";
                echo "      Message : " . esc_html( $e->getMessage() ) . "\n";
                $failed_tests[] = array( 'file' => $file, 'test' => $method, 'message' => $e->getMessage() );
            } catch ( Error $e ) {
                echo "    ✗ {$method}() - ERREUR\n";
                echo "      Message : " . esc_html( $e->getMessage() ) . "\n";
                $failed_tests[] = array( 'file' => $file, 'test' => $method, 'message' => $e->getMessage() );
            }
        }

        // Cleanup après chaque classe de test
        foreach ( get_class_methods( $class_name ) as $method ) {
            if ( strpos( $method, 'tearDown' ) !== false ) {
                try {
                    $test_instance->$method();
                } catch ( Exception $e ) {
                    // Ignorer les erreurs de cleanup
                }
            }
        }
    }

    echo "\n";
}

// Résumé
echo "========================================\n";
echo "  RÉSUMAT DES TESTS\n";
echo "========================================\n\n";

echo "Tests totaux : $total_tests\n";
echo "Tests réussis : " . count( array_diff( range( 1, $total_tests ), array_map( function( $f ) { return count( $f[ 'tests' ] ); }, $failed_tests ) ) ) . "\n";

if ( ! empty( $failed_tests ) ) {
    echo "\nTests échoués : " . count( $failed_tests ) . "\n\n";
    foreach ( $failed_tests as $failure ) {
        echo "[!] {$failure['file']}::{$failure['test']}\n";
        echo "    Message : {$failure['message']}\n";
        echo "\n";
    }
} else {
    echo "\nTous les tests ont réussi ! ✓\n";
}

echo "\n========================================\n";
