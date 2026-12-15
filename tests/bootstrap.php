<?php
/**
 * Bootstrap pour les tests CSV Group Viewer
 * Configure l'environnement de test avec WordPress
 */

// Charger le fichier principal du plugin (pour charger les fonctions)
define( 'CSV_GROUP_VIEWER_PLUGIN_PATH', __DIR__ . '/../../csv-group-viewer.php' );

if ( file_exists( CSV_GROUP_VIEWER_PLUGIN_PATH ) ) {
    require_once CSV_GROUP_VIEWER_PLUGIN_PATH;
}

// Charger les tests de traitement CSV
require_once __DIR__ . '/fixtures/sample-dates.csv';
require_once __DIR__ . '/fixtures/sample-groups.csv';
require_once __DIR__ . '/fixtures/sample-mixed.csv';
