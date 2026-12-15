<?php
/**
 * Logique d'affichage du shortcode pour CSV Group Viewer.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Gestionnaire de shortcode pour afficher le tableau des groupes.
 * Cette fonction coordonne la récupération des données depuis le CSV et génère le rendu HTML final.
 */
add_shortcode('csv_groups', 'csv_group_viewer_display');
function csv_group_viewer_display() {
    // csv-handler.php est déjà inclus via csv-group-viewer.php

    $file_path = get_option('csv_group_viewer_file_path');
    $header_line_index = get_option('csv_group_viewer_header_line');

    // Validation initiale
    if (!$file_path || !file_exists($file_path)) {
        return "<p>Veuillez configurer le fichier CSV dans les paramètres du plugin.</p>";
    }

    // L'index 0 est une ligne d'en-tête valide (l'admin le propose).
    if (!is_numeric($header_line_index) || (int)$header_line_index < 0) {
        return "<p>Veuillez configurer la ligne d'en-tête dans les paramètres du plugin.</p>";
    }

    $header_line_index = (int)$header_line_index;

    // Chargement du contenu du fichier
    $handle = fopen($file_path, "r");
    if (!$handle) {
        return "<p>Impossible d'ouvrir le fichier CSV.</p>";
    }

    $lines = [];
    while (($data = fgets($handle)) !== false) {
        $lines[] = $data;
    }
    fclose($handle);

    if (count($lines) <= $header_line_index) {
        return "<p>Le fichier CSV semble incomplet ou la ligne d'en-tête est incorrecte.</p>";
    }

    // Extraction de la ligne d'en-tête pour trouver la colonne de date cible
    // trim() retire un éventuel \r final (fichiers CRLF).
    $delimiter   = csv_group_viewer_get_delimiter();
    $header_line = str_getcsv(trim($lines[$header_line_index]), $delimiter);
    
    if (!is_array($header_line)) {
        return "<p>La ligne d'en-tête sélectionnée n'est pas valide.</p>";
    }

    // Calcul de la date du samedi concerné (aujourd'hui si samedi, sinon le prochain)
    $saturday = csv_group_viewer_get_saturday();
    $target_date_csv = $saturday->format('d/m');
    $display_date = $saturday->format('d/m/Y');
    
    // Recherche de l'index de la colonne correspondant à la date cible
    list($target_col_index, $found_date_val) = csv_group_viewer_find_target_column($header_line, $target_date_csv);

    if ($target_col_index === -1) {
        $message = "<p>La date du samedi ($target_date_csv) n'a pas été trouvée dans la ligne d'en-tête sélectionnée.</p>";

        // Le détail de l'en-tête n'est affiché qu'aux administrateurs.
        if (current_user_can('manage_options')) {
            $header_dump = implode(' | ', array_map(function($v) { return "[" . trim($v) . "]"; }, $header_line));
            $message .= "<p><strong>Debug - Valeurs de la ligne d'en-tête trouvée :</strong><br>" . esc_html($header_dump) . "</p>";
        }

        return $message;
    }

    // Traitement des données via le handler
    $data = csv_group_viewer_process_rows($lines, $header_line_index, $target_col_index, $delimiter);
    $groups = $data['groups'];
    $debug_log = $data['debug_log'];
    $group_map = $data['group_map'];

    // Mise à jour du log de configuration avec les valeurs réelles
    $debug_log[0] = "--- CONFIGURATION ---";
    $debug_log[1] = "Date cible recherchée : $target_date_csv";
    $debug_log[2] = "Date cible trouvée à l'index : $target_col_index (Valeur : $found_date_val)";
    $debug_log[3] = "Nom encadrant vérifié à l'index : 2 (Colonne C)";
    $debug_log[4] = "--------------------";

    // Construction de la sortie HTML finale
    $output = "<h3>Les encadrants pour le samedi $display_date sont</h3>";
    $output .= "<table class='csv-groups-table' style='border-collapse: collapse; width: 100%; border: 1px solid #ccc; margin-top:10px; font-family: sans-serif;'>";
    $output .= "<thead style='background-color: #f2f2f2;'>";
    $output .= "<tr>";
    $output .= "<th style='border: 1px solid #ccc; padding: 12px; text-align: left;'>Groupe</th>";
    $output .= "<th style='border: 1px solid #ccc; padding: 12px; text-align: left;'>Personnes</th>";
    $output .= "</tr>";
    $output .= "</thead>";
    $output .= "<tbody>";
    
    $count = 0;
    foreach ($group_map as $key => $name) {
        $people = isset($groups[$name]) ? $groups[$name] : [];
        
        // Style pour les lignes alternées (grisées)
        $bg_color = ($count % 2 === 0) ? "#ffffff" : "#f9f9f9";
        
        $output .= "<tr style='background-color: $bg_color;'>";
        $output .= "<td style='border: 1px solid #ccc; padding: 12px; font-weight: bold;'>" . esc_html($name) . "</td>";
        
        if (empty($people)) {
            $people_list = "Aucun";
        } else {
            $escaped_names = array_map('esc_html', $people);
            $people_list = implode('<br>', $escaped_names);
        }
        
        $output .= "<td style='border: 1px solid #ccc; padding: 12px; line-height: 1.5;'>" . $people_list . "</td>";
        $output .= "</tr>";
        $count++;
    }
    $output .= "</tbody>";
    $output .= "</table>";

    // --- Tableau compact : encadrants du samedi suivant (+7 jours) ---
    $next_saturday = clone $saturday;
    $next_saturday->modify('+7 days');
    $next_target_date  = $next_saturday->format('d/m');
    $next_display_date = $next_saturday->format('d/m/Y');
    list($next_col_index) = csv_group_viewer_find_target_column($header_line, $next_target_date);

    $output .= "<h4 style='margin-top: 24px;'>Les encadrants pour le samedi suivant ($next_display_date)</h4>";

    if ($next_col_index === -1) {
        $output .= "<p style='font-size: 13px;'><em>Aucune colonne trouvée pour le samedi $next_target_date.</em></p>";
    } else {
        // Utilisation des mêmes données que le tableau principal si possible, sinon re-traitement
        $next_data = csv_group_viewer_process_rows($lines, $header_line_index, $next_col_index, $delimiter);
        $next_groups    = $next_data['groups'];
        $next_group_map = $next_data['group_map'];

        // Tous les groupes sont affichés, comme dans le tableau principal.
        $output .= "<table class='csv-groups-table csv-groups-table-compact' style='border-collapse: collapse; width: 100%; max-width: 520px; border: 1px solid #ddd; margin-top: 8px; font-family: sans-serif; font-size: 13px;'>";
        $output .= "<thead style='background-color: #f2f2f2;'>";
        $output .= "<tr>";
        $output .= "<th style='border: 1px solid #ddd; padding: 6px 8px; text-align: left;'>Groupe</th>";
        $output .= "<th style='border: 1px solid #ddd; padding: 6px 8px; text-align: left;'>Personnes</th>";
        $output .= "</tr>";
        $output .= "</thead>";
        $output .= "<tbody>";

        $next_count = 0;
        foreach ($next_group_map as $name) {
            $people      = isset($next_groups[$name]) ? $next_groups[$name] : [];
            $bg_color    = ($next_count % 2 === 0) ? "#ffffff" : "#f9f9f9";
            $people_list = empty($people) ? "Aucun" : implode('<br>', array_map('esc_html', $people));

            $output .= "<tr style='background-color: $bg_color;'>";
            $output .= "<td style='border: 1px solid #ddd; padding: 6px 8px; font-weight: bold;'>" . esc_html($name) . "</td>";
            $output .= "<td style='border: 1px solid #ddd; padding: 6px 8px; line-height: 1.4;'>" . $people_list . "</td>";
            $output .= "</tr>";
            $next_count++;
        }

        $output .= "</tbody>";
        $output .= "</table>";
    }

    return $output;
}
