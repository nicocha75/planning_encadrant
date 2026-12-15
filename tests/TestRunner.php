<?php
/**
 * Classe de runner simple pour exécuter les tests sans PHPUnit
 */

class TestRunner {
    
    private $total_tests = 0;
    private $passed_tests = 0;
    private $failed_tests = array();
    private $skipped_tests = array();
    
    public function run() {
        echo "\n========================================\n";
        echo "  CSV Group Viewer - Tests Unitaires\n";
        echo "========================================\n\n";
        
        $test_classes = array(
            'Test_CSV_Handler' => dirname( __DIR__ ) . '/tests/test-csv-handler.php',
            'Test_Admin_Settings' => dirname( __DIR__ ) . '/tests/test-admin-settings.php',
            'Test_Shortcode_Display' => dirname( __DIR__ ) . '/tests/test-shortcode-display.php',
        );
        
        foreach ( $test_classes as $class_name => $file_path ) {
            echo "----------------------------------------\n";
            echo "Chargement de : $class_name\n";
            
            if ( ! file_exists( $file_path ) ) {
                echo "[!] Fichier inexistant : $file_path\n\n";
                continue;
            }
            
            // Charger le fichier de test
            require_once $file_path;
            
            if ( ! class_exists( $class_name ) ) {
                echo "[!] Classe $class_name non trouvée\n\n";
                continue;
            }
            
            echo "Classe chargée ✓\n\n";
            
            // Créer une instance de la classe de test
            $test_instance = new $class_name();
            
            // Récupérer les méthodes de test
            $methods = get_class_methods( $class_name );
            $test_methods = array_filter( $methods, function( $method ) {
                return strpos( $method, 'test_' ) === 0;
            } );
            
            echo "Méthodes de test : " . count( $test_methods ) . "\n\n";
            
            // Exécuter chaque test
            foreach ( $test_methods as $method ) {
                $this->total_tests++;
                
                try {
                    $test_instance->$method();
                    $this->passed_tests++;
                    echo "  ✓ {$method}()\n";
                } catch ( Exception $e ) {
                    $this->failed_tests[] = array(
                        'class' => $class_name,
                        'method' => $method,
                        'message' => $e->getMessage(),
                    );
                    echo "  ✗ {$method}() - ÉCHEC\n";
                    echo "    Message : " . esc_html( substr( $e->getMessage(), 0, 100 ) ) . "...\n";
                } catch ( Error $e ) {
                    $this->failed_tests[] = array(
                        'class' => $class_name,
                        'method' => $method,
                        'message' => $e->getMessage(),
                    );
                    echo "  ✗ {$method}() - ERREUR\n";
                    echo "    Message : " . esc_html( substr( $e->getMessage(), 0, 100 ) ) . "...\n";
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
            
            echo "\n";
        }
        
        // Résumé
        echo "========================================\n";
        echo "  RÉSUMAT DES TESTS\n";
        echo "========================================\n\n";
        
        $passed = $this->total_tests - count( $this->failed_tests );
        
        echo "Tests totaux      : {$this->total_tests}\n";
        echo "Tests réussis     : $passed\n";
        echo "Tests échoués     : " . count( $this->failed_tests ) . "\n";
        
        if ( empty( $this->failed_tests ) ) {
            echo "\n✓ Tous les tests ont réussi !\n";
        } else {
            echo "\n✗ Tests échoués :\n";
            foreach ( $this->failed_tests as $failure ) {
                echo "  - {$failure['class']}::{$failure['method']}\n";
                echo "    Message : " . esc_html( $failure['message'] ) . "\n\n";
            }
        }
        
        echo "\n========================================\n";
        
        return count( $this->failed_tests ) === 0;
    }
}
