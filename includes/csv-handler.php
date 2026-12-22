<?php
/**
 * Logique de traitement CSV principale pour CSV Group Viewer.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Calcule la date du samedi concerné.
 * Règle : si nous sommes samedi, retourne aujourd'hui ; sinon, le samedi à venir le plus proche.
 * @return DateTime
 */
function csv_group_viewer_get_saturday() {
    // wp_timezone() utilise le fuseau horaire configuré dans WordPress
    // (évite un décalage d'un jour autour de minuit, PHP étant en UTC sous WP).
    // Utiliser @ pour suppressor les warnings et fournir un fallback en cas d'échec.
    $tz = @wp_timezone();
    if (!$tz) {
        $tz = new DateTimeZone('UTC');
    }
    $today = new DateTime('today', $tz);
    $days_to_add = (6 - (int)$today->format('w') + 7) % 7;
    $saturday = clone $today;
    $saturday->modify("+$days_to_add days");
    return $saturday;
}

/**
 * Retourne le délimiteur CSV configuré (point-virgule par défaut).
 * La valeur "\t" (deux caractères) est convertie en vraie tabulation.
 * @return string
 */
function csv_group_viewer_get_delimiter() {
    $stored = get_option('csv_group_viewer_delimiter', ';');

    if ($stored === '\t') {
        return "\t";
    }

    return in_array($stored, array(',', ';', "\t"), true) ? $stored : ';';
}

/**
 * Trouve l'index de la colonne pour une date spécifique dans l'en-tête CSV.
 * Accepte JJ/MM, JJ.MM et JJ-MM, avec ou sans zéro initial.
 * @param array $header_line La ligne d'en-tête parsée.
 * @param string $target_date_csv La date à rechercher (ex: "05/12").
 * @return array [index, found_value]
 */
function csv_group_viewer_find_target_column($header_line, $target_date_csv) {
    $parts = explode('/', $target_date_csv);
    if (count($parts) !== 2) {
        return [null, ''];
    }

    $target_day   = (int) $parts[0];
    $target_month = (int) $parts[1];

    foreach ($header_line as $index => $val) {
        // Ex : "5/12", "05/12", "12/12/2026" -> on compare jour et mois.
        if (preg_match('/(?<!\d)(\d{1,2})\s*[\/.-]\s*(\d{1,2})(?!\d)/', (string) $val, $matches)) {
            if ((int) $matches[1] === $target_day && (int) $matches[2] === $target_month) {
                return [$index, $val];
            }
        }
    }

    return [null, ''];
}

/**
 * Traite les lignes du CSV pour extraire les attributions de groupe.
 * @param array $lines Le tableau complet des lignes CSV.
 * @param int $header_line_index L'index de la ligne d'en-tête.
 * @param int $target_col_index L'index de la colonne à lire.
 * @return array Un tableau de groupes avec leurs membres, et un log de debug.
 */
function csv_group_viewer_process_rows($lines, $header_line_index, $target_col_index, $delimiter = ';') {
    // Guard: si aucune colonne cible n'est trouvée, retourner un résultat vide
    if ($target_col_index === null) {
        return ['groups' => [], 'group_map' => [], 'debug_log' => []];
    }

    $groups = [];
    $group_map = [
        'B' => 'Balade',
        '1' => 'Groupe 1',
        '2' => 'Groupe 2',
        '3' => 'Groupe 3',
        '4' => 'Groupe 4',
        '5' => 'Groupe 5',
        'S' => 'Sportif'
    ];

    foreach ($group_map as $key => $name) {
        $groups[$name] = [];
    }

    $debug_log = [];
    $debug_log[] = "--- CONFIGURATION ---";
    $debug_log[] = "Date cible recherchée : " . $target_col_index; 
    $debug_log[] = "--------------------";

    for ($i = $header_line_index + 1; $i < count($lines); $i++) {
        $line_content = trim($lines[$i]);
        if (empty($line_content)) {
            $debug_log[] = "[Ligne $i] IGNORÉE (Ligne vide)";
            continue;
        }

        $row = str_getcsv($line_content, $delimiter);
        
        if (empty($row) || !isset($row[$target_col_index])) {
            $debug_log[] = "[Ligne $i] IGNORÉE (Ligne vide ou manque de colonnes)";
            continue;
        }

        $person_name = isset($row[2]) ? trim($row[2]) : '';
        $raw_val = trim($row[$target_col_index]);

        // Si la ligne n'a pas de nom, on arrête la lecture du fichier.
        if (empty($person_name)) {
            $debug_log[] = "[Ligne $i] FIN DE LECTURE (Nom vide)";
            break;
        }

        // Extraction de l'ID de groupe
        $clean_val = preg_replace('/[^0-9BS]/', '', $raw_val);
        
        if ($raw_val === '' || $clean_val === '') {
            $debug_log[] = "[Ligne $i] Personne: $person_name | Valeur brute: [$raw_val] | ID: [$clean_val] -> Pas d'encadrement ce jour-là.";
            continue;
        }

        if (array_key_exists($clean_val, $group_map)) {
            $group_name = $group_map[$clean_val];
            $debug_log[] = "[Ligne $i] Personne: $person_name | Valeur brute: $raw_val | ID: $clean_val -> Assigné à $group_name";
            
            if (!in_array($person_name, $groups[$group_name])) {
                $groups[$group_name][] = $person_name;
            }
        } else {
            $debug_log[] = "[Ligne $i] Personne: $person_name | Valeur brute: $raw_val | ID: $clean_val -> Valeur non reconnue comme un groupe valide.";
        }
    }

    $debug_log[] = "--- RÉSUMÉ DES GROUPES ---";
    foreach ($group_map as $key => $name) {
        $debug_log[] = "$name : " . implode(', ', $groups[$name]);
    }

    return [
        'groups' => $groups,
        'debug_log' => $debug_log,
        'group_map' => $group_map
    ];
}
