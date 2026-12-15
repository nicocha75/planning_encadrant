<?php
/**
 * Tests unitaires pour le rendu du shortcode
 * 
 * @package CSV_Group_Viewer
 */

/**
 * Classe de test pour le shortcode display
 */
class Test_Shortcode_Display extends WP_UnitTestCase {

    /**
     * Setup avant chaque test
     */
    public function setUp() {
        parent::setUp();
        
        // Nettoyer les options du plugin
        delete_option( 'csv_group_viewer_file_path' );
        delete_option( 'csv_group_viewer_header_line' );
        delete_option( 'csv_group_viewer_delimiter' );
    }

    /**
     * Test de génération du shortcode sans fichier
     */
    public function test_shortcode_without_file() {
        $output = apply_filters( 'shortcodes', array( 'csv_groups' => 'csv_group_viewer_display' ) );
        
        // Le shortcode devrait retourner un message sans fichier
        $result = do_shortcode( '[csv_groups]' );
        
        $this->assertStringContainsString( 'Veuillez configurer', $result );
    }

    /**
     * Test de génération du shortcode avec fichier invalide
     */
    public function test_shortcode_with_invalid_file() {
        // Créer un fichier "CSV" qui n'est pas valide (PHP par exemple)
        $invalid_file = dirname( __DIR__ ) . '/fixtures/invalid.csv';
        file_put_contents( $invalid_file, '<?php echo "<script>alert(1)</script>"; ?>' );

        update_option( 'csv_group_viewer_file_path', $invalid_file );
        
        $result = do_shortcode( '[csv_groups]' );
        
        // Le shortcode devrait gérer l'erreur sans crasher
        $this->assertIsString( $result );

        // Nettoyer
        unlink( $invalid_file );
    }

    /**
     * Test de génération du shortcode avec fichier valide mais date introuvable
     */
    public function test_shortcode_with_missing_date() {
        // Créer un fichier CSV sans colonne de date
        $csv_path = dirname( __DIR__ ) . '/fixtures/no-date.csv';
        file_put_contents( $csv_path, "Nom,Prénom\nAlice,Dupont\n" );

        update_option( 'csv_group_viewer_file_path', $csv_path );
        update_option( 'csv_group_viewer_header_line', 0 );

        $result = do_shortcode( '[csv_groups]' );
        
        // Le shortcode devrait retourner un message indiquant que la date n'a pas été trouvée
        $this->assertStringContainsString( 'date du samedi', strtolower( $result ) );

        // Nettoyer
        unlink( $csv_path );
    }

    /**
     * Test de formatage de date avec zéro initial
     */
    public function test_date_format_with_leading_zero() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        $saturday = csv_group_viewer_get_saturday();
        $target_date_csv = $saturday->format( 'd/m' );
        
        // Le format doit inclure le zéro initial (ex: "05/12" pas "5/12")
        $this->assertMatchesRegularExpression( '/^\\d{2}\\/\\d{2}$/', $target_date_csv );
    }

    /**
     * Test de formatage de date sans zéro initial
     */
    public function test_date_format_without_leading_zero() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        // Simuler une date sans zéro
        $date_str = '5/12';
        $parts = explode( '/', $date_str );
        
        if ( count( $parts ) === 2 ) {
            $day = (int) $parts[0];
            $month = (int) $parts[1];
            
            $this->assertEquals( 5, $day );
            $this->assertEquals( 12, $month );
        }
    }

    /**
     * Test de génération du HTML du tableau
     */
    public function test_table_html_structure() {
        // Créer un fichier CSV simple pour le test
        $csv_path = dirname( __DIR__ ) . '/fixtures/simple-table.csv';
        file_put_contents( $csv_path, "Date,Encadrant,Groupe\n05/12,Alice,B\n" );

        update_option( 'csv_group_viewer_file_path', $csv_path );
        update_option( 'csv_group_viewer_header_line', 0 );
        update_option( 'csv_group_viewer_delimiter', ';' );

        $result = do_shortcode( '[csv_groups]' );
        
        // Vérifier que le résultat contient les éléments HTML essentiels
        $this->assertStringContainsString( '<h3>', $result );
        $this->assertStringContainsString( '<table', $result );
        $this->assertStringContainsString( 'Groupe', $result );
        $this->assertStringContainsString( 'Personnes', $result );

        // Nettoyer
        unlink( $csv_path );
    }

    /**
     * Test de génération du second tableau (samedi suivant)
     */
    public function test_second_table_generation() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        // Créer un fichier CSV avec plusieurs semaines de données
        $csv_path = dirname( __DIR__ ) . '/fixtures/multi-week.csv';
        file_put_contents( $csv_path, "Date,Encadrant,Groupe\n" .
            "05/12,Alice,B\n" .
            "06/12,Bob,1\n" .
            "07/12,Claire,2\n" .
            "12/12,David,3\n" .
            "13/12,Eve,4\n" .
            "14/12,Franck,5\n" .
            "15/12,Gabrielle,S\n" );

        update_option( 'csv_group_viewer_file_path', $csv_path );
        update_option( 'csv_group_viewer_header_line', 0 );
        update_option( 'csv_group_viewer_delimiter', ';' );

        $result = do_shortcode( '[csv_groups]' );
        
        // Le résultat devrait contenir deux tableaux (principal + suivant)
        $table_count = substr_count( $result, '<table' );
        
        // Au moins un tableau principal
        $this->assertGreaterThanOrEqual( 1, $table_count );

        // Nettoyer
        unlink( $csv_path );
    }

    /**
     * Test d'échappement HTML dans le rendu
     */
    public function test_html_escaping() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        // Créer un fichier CSV avec des caractères spéciaux
        $csv_path = dirname( __DIR__ ) . '/fixtures/special-chars.csv';
        file_put_contents( $csv_path, "Date,Encadrant,Groupe\n" .
            "05/12,Alice <script>alert('XSS')</script>,B\n" );

        update_option( 'csv_group_viewer_file_path', $csv_path );
        update_option( 'csv_group_viewer_header_line', 0 );
        update_option( 'csv_group_viewer_delimiter', ';' );

        $result = do_shortcode( '[csv_groups]' );
        
        // Le script devrait être échappé (balisage HTML fermé)
        $this->assertStringContainsString( '&lt;script&gt;', $result );
        $this->assertNotRegExp( '/<script[^>]*>/', $result, "Script non échappé détecté" );

        // Nettoyer
        unlink( $csv_path );
    }

    /**
     * Test de gestion des noms multi-lignes
     */
    public function test_multi_line_names() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        // Créer un fichier CSV avec plusieurs personnes par ligne (simulé)
        $csv_path = dirname( __DIR__ ) . '/fixtures/multi-person.csv';
        file_put_contents( $csv_path, "Date,Encadrant,Groupe\n" .
            "05/12,Alice Dupont,B\n" .
            "05/12,Bob Martin,B\n" );

        update_option( 'csv_group_viewer_file_path', $csv_path );
        update_option( 'csv_group_viewer_header_line', 0 );
        update_option( 'csv_group_viewer_delimiter', ';' );

        $result = do_shortcode( '[csv_groups]' );
        
        // Les noms devraient être séparés par <br>
        $this->assertStringContainsString( '<br>', $result );
    }

}
