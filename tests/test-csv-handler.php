<?php
/**
 * Tests unitaires pour le traitement CSV
 * 
 * @package CSV_Group_Viewer
 */

/**
 * Classe de test pour les fonctions de traitement CSV
 */
class Test_CSV_Handler extends WP_UnitTestCase {

    /**
     * Test du calcul de la date du samedi
     */
    public function test_get_saturday_returns_correct_date() {
        $saturday = csv_group_viewer_get_saturday();
        
        $this->assertInstanceOf( 'DateTime', $saturday );
        $day_of_week = (int) $saturday->format('w');
        $this->assertEquals( 6, $day_of_week, 'La fonction doit retourner un samedi' );
    }

    /**
     * Test que le délimiteur par défaut est point-virgule
     */
    public function test_get_delimiter_default() {
        // Réinitialiser l'option pour tester le défaut
        delete_option( 'csv_group_viewer_delimiter' );
        
        $delimiter = csv_group_viewer_get_delimiter();
        $this->assertEquals( ';', $delimiter );
    }

    /**
     * Test de la recherche de colonne par date
     */
    public function test_find_target_column_matches_date() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        // Charger les données de test
        $csv_path = dirname( __DIR__ ) . '/fixtures/sample-dates.csv';
        $handle = fopen( $csv_path, 'r' );
        $lines = array();
        while ( ( $data = fgets( $handle ) ) !== false ) {
            $lines[] = $data;
        }
        fclose( $handle );
        
        // Ligne 1 contient les en-têtes (index 0)
        $header_line_index = 0;
        $delimiter = ';';
        $header_line = str_getcsv( trim( $lines[ $header_line_index ] ), $delimiter );
        
        $target_date_csv = '05/12';
        list( $target_col_index, $found_value ) = csv_group_viewer_find_target_column( $header_line, $target_date_csv );
        
        $this->assertEquals( 2, $target_col_index, 'La colonne Date doit être à l\'index 2' );
        $this->assertEquals( '05/12', $found_value );
    }

    /**
     * Test que la recherche de colonne gère les dates sans zéro initial
     */
    public function test_find_target_column_handles_no_leading_zero() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        $header_line = array( 'Date', 'Encadrant', '5/12' ); // Sans zéro
        $target_date_csv = '05/12'; // Avec zéro
        
        list( $target_col_index, $found_value ) = csv_group_viewer_find_target_column( $header_line, $target_date_csv );
        
        $this->assertEquals( 2, $target_col_index );
    }

    /**
     * Test que la recherche de colonne gère les séparateurs différents
     */
    public function test_find_target_column_handles_different_separators() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        // Test avec point au lieu de slash
        $header_line = array( 'Date', 'Encadrant', '05.12' );
        $target_date_csv = '05/12';
        
        list( $target_col_index, $found_value ) = csv_group_viewer_find_target_column( $header_line, $target_date_csv );
        
        $this->assertEquals( 2, $target_col_index );
    }

    /**
     * Test de traitement des lignes CSV
     */
    public function test_process_rows_assigns_people_to_groups() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        // Charger les données de test
        $csv_path = dirname( __DIR__ ) . '/fixtures/sample-groups.csv';
        $handle = fopen( $csv_path, 'r' );
        $lines = array();
        while ( ( $data = fgets( $handle ) ) !== false ) {
            $lines[] = $data;
        }
        fclose( $handle );
        
        // Ligne 1 contient les en-têtes (index 0)
        $header_line_index = 0;
        $delimiter = ';';
        $header_line = str_getcsv( trim( $lines[ $header_line_index ] ), $delimiter );
        
        // La colonne date est à l'index 2
        $target_col_index = 2;
        
        $data = csv_group_viewer_process_rows( $lines, $header_line_index, $target_col_index, $delimiter );
        
        $this->assertArrayHasKey( 'groups', $data );
        $this->assertArrayHasKey( 'group_map', $data );
        
        // Vérifier que tous les groupes sont présents
        $expected_groups = array( 'Balade', 'Groupe 1', 'Groupe 2', 'Groupe 3', 'Groupe 4', 'Groupe 5', 'Sportif' );
        foreach ( $expected_groups as $group_name ) {
            $this->assertArrayHasKey( $group_name, $data[ 'groups' ] );
        }
    }

    /**
     * Test que le traitement s'arrête quand un nom est vide
     */
    public function test_process_rows_stops_on_empty_name() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        // Créer un CSV avec une ligne vide pour tester l'arrêt
        $csv_content = "Date,Encadrant,Groupe\n05/12,Alice,B\n06/12,,1\n";
        $csv_path = dirname( __DIR__ ) . '/fixtures/test-stop-on-empty.csv';
        
        file_put_contents( $csv_path, $csv_content );
        
        $handle = fopen( $csv_path, 'r' );
        $lines = array();
        while ( ( $data = fgets( $handle ) ) !== false ) {
            $lines[] = $data;
        }
        fclose( $handle );
        
        $header_line_index = 0;
        $delimiter = ';';
        $header_line = str_getcsv( trim( $lines[ $header_line_index ] ), $delimiter );
        
        list( $target_col_index, ) = csv_group_viewer_find_target_column( $header_line, '05/12' );
        
        $data = csv_group_viewer_process_rows( $lines, $header_line_index, $target_col_index, $delimiter );
        
        // Seule Alice doit être assignée (la ligne suivante a un nom vide)
        $this->assertEquals( 1, count( $data[ 'groups' ][ 'Balade' ] ) );
    }

    /**
     * Test de la gestion des groupes non reconnus
     */
    public function test_process_rows_ignores_invalid_groups() {
        require_once dirname( __DIR__ ) . '/includes/csv-handler.php';
        
        // Créer un CSV avec un groupe invalide
        $csv_content = "Date,Encadrant,Groupe\n05/12,Alice,B\n06/12,Bob,99\n";
        $csv_path = dirname( __DIR__ ) . '/fixtures/test-invalid-group.csv';
        
        file_put_contents( $csv_path, $csv_content );
        
        $handle = fopen( $csv_path, 'r' );
        $lines = array();
        while ( ( $data = fgets( $handle ) ) !== false ) {
            $lines[] = $data;
        }
        fclose( $handle );
        
        $header_line_index = 0;
        $delimiter = ';';
        $header_line = str_getcsv( trim( $lines[ $header_line_index ] ), $delimiter );
        
        list( $target_col_index, ) = csv_group_viewer_find_target_column( $header_line, '05/12' );
        
        $data = csv_group_viewer_process_rows( $lines, $header_line_index, $target_col_index, $delimiter );
        
        // Seul le groupe B doit être présent (99 n'est pas valide)
        $this->assertArrayHasKey( 'Balade', $data[ 'groups' ] );
        $this->assertEquals( 1, count( $data[ 'groups' ][ 'Balade' ] ) );
    }

    /**
     * Test de la validation MIME du fichier upload
     */
    public function test_check_filetype_csv() {
        // Test que wp_check_filetype détecte correctement les fichiers CSV
        $file_type = wp_check_filetype( 'csv', array( 'csv' => 'text/csv', 'txt' => 'text/plain' ) );
        
        $this->assertEquals( 'text/csv', $file_type[ 'type' ] );
    }

    /**
     * Test de validation des extensions CSV
     */
    public function test_csv_extension_validation() {
        $test_files = array(
            'test.csv' => true,
            'test.CSV' => true, // Majuscules
            'test.txt' => false,
            'test.xls' => false,
        );
        
        foreach ( $test_files as $filename => $should_be_csv ) {
            $ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
            if ( $should_be_csv ) {
                $this->assertEquals( 'csv', $ext );
            } else {
                $this->assertNotEquals( 'csv', $ext );
            }
        }
    }

    /**
     * Test de calcul du samedi suivant
     */
    public function test_next_saturday_is_7_days_later() {
        $saturday = csv_group_viewer_get_saturday();
        $next_saturday = clone $saturday;
        $next_saturday->modify( '+7 days' );
        
        $this->assertGreaterThan( strtotime( $saturday->format( 'Y-m-d' ) ), strtotime( $next_saturday->format( 'Y-m-d' ) ) );
    }

}
