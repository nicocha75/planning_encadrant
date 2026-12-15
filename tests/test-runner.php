<?php
/**
 * Script principal pour exécuter les tests CSV Group Viewer
 * 
 * Usage :
 *   php test-runner.php
 *   ou via WordPress : wp plugin test csv-group-viewer
 */

// Charger WordPress (nécessaire pour les tests)
define( 'WP_USE_THEMES', false );
define( 'TESTING', true );

if ( file_exists( dirname( __DIR__ ) . '/../../../wp-load.php' ) ) {
    require_once dirname( __DIR__ ) . '/../../../wp-load.php';
} else {
    die( "WordPress non trouvé. Assurez-vous d'exécuter ce script depuis le dossier du plugin.\n" );
}

// Charger PHPUnit si disponible
if ( file_exists( dirname( __DIR__ ) . '/../../../vendor/autoload.php' ) ) {
    require_once dirname( __DIR__ ) . '/../../../vendor/autoload.php';
} else {
    echo "[*] PHPUnit non trouvé. Installation requise :\n";
    echo "  composer require phpunit/phpunit\n";
    echo "  ou utilisez wp-tests-cli\n";
    exit( 1 );
}

// Charger le bootstrap des tests
require_once dirname( __DIR__ ) . '/bootstrap.php';

echo "\n========================================\n";
echo "  CSV Group Viewer - Tests Unitaires\n";
echo "========================================\n\n";

// Lancer PHPUnit
$test_files = array(
    dirname( __DIR__ ) . '/tests/test-csv-handler.php',
    dirname( __DIR__ ) . '/tests/test-admin-settings.php',
    dirname( __DIR__ ) . '/tests/test-shortcode-display.php',
);

$args = array(
    'colors' => 'always',
    'verbose' => true,
    'bootstrap' => dirname( __DIR__ ) . '/tests/bootstrap.php',
);

if ( class_exists( '\PHPUnit\TextUI\Command' ) ) {
    // PHPUnit 9+
    $result = \PHPUnit\TextUI\Command::run( ...$test_files );
} else {
    // PHPUnit 8 ou antérieur
    echo "[*] Lance les tests avec le runner simple...\n";
    
    $runner = new TestRunner();
    $runner->run();
}

// Résumé
echo "\n========================================\n";
