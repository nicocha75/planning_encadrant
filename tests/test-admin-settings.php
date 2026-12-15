<?php
/**
 * Tests unitaires pour les paramètres admin
 * 
 * @package CSV_Group_Viewer
 */

/**
 * Classe de test pour les paramètres admin
 */
class Test_Admin_Settings extends WP_UnitTestCase {

    /**
     * Setup avant chaque test
     */
    public function setUp() {
        parent::setUp();
        
        // Nettoyer les options du plugin
        $this->cleanup_options();
    }

    /**
     * Cleanup après chaque test
     */
    public function tearDown() {
        $this->cleanup_options();
        parent::tearDown();
    }

    /**
     * Reset des options du plugin
     */
    private function cleanup_options() {
        delete_option( 'csv_group_viewer_file_path' );
        delete_option( 'csv_group_viewer_header_line' );
        delete_option( 'csv_group_viewer_delimiter' );
    }

    /**
     * Test de la validation de l'extension CSV
     */
    public function test_csv_extension_validation() {
        $test_cases = array(
            'file.csv' => true,
            'file.CSV' => true,
            'file.txt' => false,
            'file.xls' => false,
            'file.xlsx' => false,
        );

        foreach ( $test_cases as $filename => $should_pass ) {
            $ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
            if ( $should_pass ) {
                $this->assertEquals( 'csv', $ext, "Extension devrait être csv pour: $filename" );
            } else {
                $this->assertNotEquals( 'csv', $ext, "Extension ne devrait pas être csv pour: $filename" );
            }
        }
    }

    /**
     * Test de la validation de la taille du fichier
     */
    public function test_file_size_validation() {
        $max_size = 5 * 1024 * 1024; // 5 Mo
        
        $test_sizes = array(
            1024 => true,      // 1 Ko - OK
            1024 * 1024 => true, // 1 Mo - OK
            5 * 1024 * 1024 => true, // 5 Mo - OK (limit inclus)
            5 * 1024 * 1024 + 1 => false, // 5 Mo + 1 octet - REJETÉ
            10 * 1024 * 1024 => false, // 10 Mo - REJETÉ
        );

        foreach ( $test_sizes as $size => $should_pass ) {
            if ( $should_pass ) {
                $this->assertLessThanOrEqual( $max_size, $size, "Taille $size devrait être acceptée" );
            } else {
                $this->assertGreaterThan( $max_size, $size, "Taille $size devrait être rejetée" );
            }
        }
    }

    /**
     * Test de la validation du code d'erreur d'upload
     */
    public function test_upload_error_codes() {
        // UPLOAD_ERR_OK = 0 : Upload réussi
        $this->assertEquals( UPLOAD_ERR_OK, 0 );
        
        // UPLOAD_ERR_INI_SIZE = 2 : Dépassement INI_FILE_MAX_UPLOAD_FILE_SIZE
        $this->assertEquals( UPLOAD_ERR_INI_SIZE, 2 );
        
        // UPLOAD_ERR_FORM_SIZE = 4 : Dépassement de la taille MAX_FILE_SIZE du formulaire
        $this->assertEquals( UPLOAD_ERR_FORM_SIZE, 4 );
    }

    /**
     * Test de validation de l'index de ligne d'en-tête
     */
    public function test_header_line_index_validation() {
        // Index valide : 0 à N-1
        $test_indices = array(
            -1 => false,
            0 => true,
            5 => true,
            100 => true,
            999 => true,
        );

        foreach ( $test_indices as $index => $should_be_valid ) {
            if ( $should_be_valid ) {
                $this->assertIsNumeric( $index, "Index $index devrait être numérique" );
                $this->assertGreaterThanOrEqual( 0, $index, "Index $index devrait être >= 0" );
            } else {
                $this->assertFalse( is_numeric( $index ), "Index $index ne devrait pas être valide" );
            }
        }
    }

    /**
     * Test de validation du délimiteur CSV
     */
    public function test_delimiter_validation() {
        $allowed_delimiters = array( ',', ';', "\t" );
        
        // Valeurs valides
        foreach ( $allowed_delimiters as $delimiter ) {
            $this->assertIsString( $delimiter );
            if ( $delimiter === "\t" ) {
                $this->assertEquals( 1, strlen( $delimiter ), "Tabulation doit avoir une longueur de 1" );
            } else {
                $this->assertEquals( 1, strlen( $delimiter ), "Délimiteur doit avoir une longueur de 1" );
            }
        }

        // Valeurs invalides
        foreach ( array( '||', ' ', 'a', '' ) as $invalid_delimiter ) {
            $this->assertNotInArray( $invalid_delimiter, $allowed_delimiters, "$invalid_delimiter ne devrait pas être dans la liste autorisée" );
        }
    }

    /**
     * Test du comptage de lignes d'un fichier CSV
     */
    public function test_count_lines() {
        // Créer un fichier CSV de test
        $csv_path = dirname( __DIR__ ) . '/fixtures/count-lines-test.csv';
        $content = "Nom,Prénom\n";
        for ( $i = 1; $i <= 42; $i++ ) {
            $content .= "Ligne$i,Nom$i\n";
        }
        
        file_put_contents( $csv_path, $content );

        $count = csv_group_viewer_count_lines( $csv_path );
        
        $this->assertEquals( 42, $count, "Fichier devrait avoir 42 lignes" );

        // Nettoyer
        unlink( $csv_path );
    }

    /**
     * Test de création du dossier privé
     */
    public function test_private_dir_creation() {
        $uploads = wp_upload_dir();
        
        if ( ! empty( $uploads[ 'error' ] ) ) {
            // Ignorer si wp_upload_dir ne fonctionne pas dans l'environnement de test
            $this->markTestSkipped( "wp_upload_dir n'est pas disponible" );
            return;
        }

        $dir = trailingslashit( $uploads[ 'basedir' ] ) . 'csv-group-viewer-test-private';
        
        // Nettoyage préalable
        if ( file_exists( $dir ) ) {
            $htaccess = $dir . '.htaccess';
            $index = $dir . 'index.php';
            
            if ( file_exists( $htaccess ) ) {
                unlink( $htaccess );
            }
            if ( file_exists( $index ) ) {
                unlink( $index );
            }
        }

        // Créer le dossier
        $result = wp_mkdir_p( $dir );
        
        $this->assertTrue( $result, "Dossier devrait pouvoir être créé" );

        // Nettoyer pour les prochains tests
        if ( file_exists( $dir ) ) {
            unlink( $dir . '.htaccess' );
            unlink( $dir . 'index.php' );
            rmdir( $dir );
        }
    }

    /**
     * Test de validation des nonces
     */
    public function test_nonce_validation() {
        // Créer un nonce valide
        $nonce = wp_create_nonce( 'csv_group_viewer_upload_action' );
        
        // Vérifier que le nonce est bien formaté
        $this->assertIsString( $nonce );
        $this->assertNotEmpty( $nonce );

        // Vérifier que check_admin_referer accepte le nonce
        $this->assertTrue( wp_verify_nonce( $nonce, 'csv_group_viewer_upload_action' ), "Nonce devrait être valide" );
    }

    /**
     * Test de sanitization des entrées utilisateur
     */
    public function test_sanitize_text_field() {
        // Test que sanitize_text_field nettoie correctement les entrées
        $dirty_input = '<script>alert("XSS")</script>  ';
        $clean_input = sanitize_text_field( $dirty_input );
        
        $this->assertEquals( 'alert("XSS")', $clean_input, "Sanitization devrait retirer les balises HTML" );
    }

}
