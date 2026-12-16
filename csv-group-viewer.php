<?php
/**
 * Plugin Name: CSV Group Viewer
 * Description: Lit un fichier CSV pour afficher les attributions de groupe pour le samedi concerné dans un tableau.
 * Version: 3.31.0
 * Author: Nicolas Charrier
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Inclusion des fichiers nécessaires du plugin.
 */
require_once(plugin_dir_path(__FILE__) . 'includes/admin-settings.php');
require_once(plugin_dir_path(__FILE__) . 'includes/csv-handler.php');
require_once(plugin_dir_path(__FILE__) . 'includes/shortcode-display.php');
