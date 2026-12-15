<?php
/**
 * Paramètres admin pour CSV Group Viewer.
 * Gère l'enregistrement du menu et la page de configuration.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enregistre la page de réglages et le menu.
 */
add_action('admin_menu', 'csv_group_viewer_menu');
function csv_group_viewer_menu() {
    add_menu_page(
        'CSV Group Viewer Settings',
        'CSV Group Viewer',
        'manage_options',
        'csv-group-viewer-settings',
        'csv_group_viewer_settings_page',
        'dashicons-files'
    );
}

/**
 * Compte le nombre de lignes d'un fichier CSV.
 * @param string|false $file_path Chemin du fichier.
 * @return int Nombre de lignes, 0 si le fichier est absent ou illisible.
 */
function csv_group_viewer_count_lines($file_path) {
    if (!$file_path || !file_exists($file_path) || !is_readable($file_path)) {
        return 0;
    }

    $count  = 0;
    $handle = fopen($file_path, 'r');
    if (!$handle) {
        return 0;
    }
    while (fgets($handle) !== false) {
        $count++;
    }
    fclose($handle);

    return $count;
}

/**
 * Retourne (et crée si besoin) le dossier privé de stockage des CSV.
 * Le dossier est protégé par un .htaccess sur Apache.
 * @return string Chemin du dossier, ou chaîne vide en cas d'échec.
 */
function csv_group_viewer_get_private_dir() {
    $uploads = wp_upload_dir();
    if (!empty($uploads['error'])) {
        return '';
    }

    $dir = trailingslashit($uploads['basedir']) . 'csv-group-viewer-private';
    if (!wp_mkdir_p($dir)) {
        error_log('CSV Group Viewer: Impossible de créer le dossier privé : ' . $dir);
        return '';
    }

    $htaccess = trailingslashit($dir) . '.htaccess';
    if (!file_exists($htaccess)) {
        // Vérifier que les permissions du dossier permettent l'écriture
        if (is_writable($dir)) {
            file_put_contents(
                $htaccess,
                "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n"
            );
        } else {
            error_log('CSV Group Viewer: Dossier privé non writable : ' . $dir);
            return '';
        }
    }

    $index = trailingslashit($dir) . 'index.php';
    if (!file_exists($index)) {
        file_put_contents($index, "<?php\n// Silence is golden.\n");
    }

    // Vérifier que les fichiers sont bien créés et lisibles
    if (!is_readable($htaccess) || !is_readable($index)) {
        error_log('CSV Group Viewer: Fichiers de protection non lisibles');
        return '';
    }

    return $dir;
}

/**
 * Supprime l'ancien fichier CSV s'il se trouve dans notre dossier privé.
 */
function csv_group_viewer_delete_old_file() {
    $old_path = get_option('csv_group_viewer_file_path');
    if (!$old_path || !file_exists($old_path)) {
        return;
    }

    $private_dir = csv_group_viewer_get_private_dir();
    if ($private_dir && strpos($old_path, trailingslashit($private_dir)) === 0) {
        @unlink($old_path);
    }
}

/**
 * Affiche la page de réglages.
 * Cette fonction gère :
 * 1. Le téléchargement de fichier : Enregistre le chemin du CSV dans la base de données.
 * 2. La configuration de l'en-tête : Enregistre l'index de la ligne d'en-tête.
 * 3. Le délimiteur : Permet de choisir entre virgule, point-virgule ou tabulation.
 * 4. L'aperçu : Affiche les 50 premières lignes du CSV téléchargé.
 */
function csv_group_viewer_settings_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Accès refusé.');
    }

    if (isset($_POST['csv_group_viewer_submit']) && check_admin_referer('csv_group_viewer_upload_action')) {
        // Gère le téléchargement du fichier
        if (!empty($_FILES['csv_file']['name'])) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');

            $file_error = isset($_FILES['csv_file']['error']) ? (int) $_FILES['csv_file']['error'] : UPLOAD_ERR_NO_FILE;
            $file_size  = isset($_FILES['csv_file']['size']) ? (int) $_FILES['csv_file']['size'] : 0;
            $file_ext   = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));
            $max_size   = 5 * 1024 * 1024; // 5 Mo

            if ($file_error !== UPLOAD_ERR_OK) {
                echo '<div class="error"><p>Erreur lors du téléchargement du fichier (code ' . esc_html($file_error) . ').</p></div>';
            } elseif ($file_ext !== 'csv') {
                echo '<div class="error"><p>Seuls les fichiers au format CSV (.csv) sont autorisés.</p></div>';
            } elseif ($file_size > $max_size) {
                echo '<div class="error"><p>Le fichier dépasse la taille maximale autorisée de 5 Mo.</p></div>';
            } else {
                // Vérification MIME explicite avant upload
                $file_type = wp_check_filetype($file_ext, array('csv' => 'text/csv', 'txt' => 'text/plain'));
                if ($file_type['type'] === 'text/csv' || $file_type['type'] === 'text/plain') {
                    $uploaded_file = wp_handle_upload($_FILES['csv_file'], array(
                        'test_form' => false,
                        'mimes' => array('csv' => 'text/csv', 'txt' => 'text/plain'),
                    ));

                    if (isset($uploaded_file['file'])) {
                        $private_dir = csv_group_viewer_get_private_dir();
                        $new_path    = '';
                        $htaccess_ok = false;

                        // Vérifier que .htaccess est bien créé
                        if ($private_dir) {
                            $candidate = trailingslashit($private_dir) . 'csv-group-viewer-' . wp_generate_password(20, false, false) . '.csv';
                            if (@rename($uploaded_file['file'], $candidate)) {
                                $new_path = $candidate;
                                // Vérifier que .htaccess existe et est lisible
                                if (file_exists(trailingslashit($private_dir) . '.htaccess') && is_readable(trailingslashit($private_dir) . '.htaccess')) {
                                    $htaccess_ok = true;
                                }
                            }
                        }

                        if (!$new_path || !$htaccess_ok) {
                            // Repli : stockage standard dans uploads (avec avertissement).
                            csv_group_viewer_delete_old_file();
                            update_option('csv_group_viewer_file_path', $uploaded_file['file']);
                            echo '<div class="error"><p>Fichier CSV téléchargé avec succès, mais stocké dans le dossier public (problème de configuration détecté).</p></div>';
                        } else {
                            csv_group_viewer_delete_old_file();
                            update_option('csv_group_viewer_file_path', $new_path);
                            echo '<div class="updated"><p>Fichier CSV téléchargé avec succès !</p></div>';
                        }
                    } else {
                        $message = isset($uploaded_file['error']) ? $uploaded_file['error'] : 'Erreur inconnue.';
                        echo '<div class="error"><p>Erreur lors du téléchargement : ' . esc_html($message) . '</p></div>';
                    }
                } else {
                    echo '<div class="error"><p>Le type MIME détecté ne correspond pas à un fichier CSV valide.</p></div>';
                }
            }
        }

        // Gère la sélection de la ligne d'en-tête (index borné au fichier courant)
        if (isset($_POST['csv_header_line']) && $_POST['csv_header_line'] !== '') {
            $new_index    = intval($_POST['csv_header_line']);
            $current_file = get_option('csv_group_viewer_file_path');
            $max_lines    = csv_group_viewer_count_lines($current_file);

            if ($new_index >= 0 && ($max_lines === 0 || $new_index < $max_lines)) {
                update_option('csv_group_viewer_header_line', $new_index);
            } else {
                echo '<div class="error"><p>La ligne d\'en-tête sélectionnée est invalide (hors du fichier).</p></div>';
            }
        }

        // Gère la sélection du délimiteur (valeurs autorisées uniquement)
        if (isset($_POST['csv_delimiter'])) {
            $posted_delimiter = sanitize_text_field($_POST['csv_delimiter']);
            if (in_array($posted_delimiter, array(',', ';', '\t'), true)) {
                update_option('csv_group_viewer_delimiter', $posted_delimiter);
            }
        }
    }

    $file_path = get_option('csv_group_viewer_file_path');
    $header_line_index = get_option('csv_group_viewer_header_line');
    $delimiter = get_option('csv_group_viewer_delimiter', ';'); // Par défaut point-virgule

    $preview       = '';
    $preview_count = 0;
    $total_lines   = 0;
    // Génère un aperçu (50 premières lignes) et compte le total des lignes.
    if ($file_path && file_exists($file_path)) {
        $handle = fopen($file_path, "r");
        if ($handle) {
            while (($data = fgets($handle)) !== false) {
                if ($preview_count < 50) {
                    $preview .= "<tr style='border-bottom: 1px solid #eee;'>";
                    $preview .= "<td style='padding:5px; width:40px; background:#f9f9f9;'>$preview_count</td>";
                    $preview .= "<td style='padding:5px; font-family:monospace; font-size:12px;'>" . esc_html(rtrim($data, "\r\n")) . "</td>";
                    $preview .= "</tr>";
                    $preview_count++;
                }
                $total_lines++;
            }
            fclose($handle);
        }
    }

    ?>
    <div class="wrap">
        <h1>Configuration du CSV Group Viewer</h1>
        
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('csv_group_viewer_upload_action'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="csv_file">Fichier CSV des encadrants</label></th>
                    <td>
                        <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
                        <p class="description">Sélectionnez le fichier CSV contenant les données des encadrants.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Chemin actuel</th>
                    <td><code style="background:#eee; padding:3px;"><?php echo esc_html($file_path ? $file_path : 'Aucun fichier sélectionné'); ?></code></td>
                </tr>
            </table>
            <?php submit_button('Télécharger le fichier CSV', 'primary', 'csv_group_viewer_submit'); ?>
        </form>
    
        <hr>
    
        <h2>Configuration de la ligne d'en-tête</h2>
        <p>Veuillez identifier la ligne qui contient les en-têtes (dates, noms de groupes, etc.) et la sélectionner ci-dessous.</p>
        
        <form method="post" action="">
            <?php wp_nonce_field('csv_group_viewer_upload_action'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="csv_header_line">Ligne d'en-tête (Index 0 basé)</label></th>
                    <td>
                        <select name="csv_header_line" id="csv_header_line" style="width: 200px;">
                            <?php 
                            if ($total_lines > 0) {
                                $selected_value = isset($header_line_index) && is_numeric($header_line_index) ? (int)$header_line_index : null;
                                // Générer les options en batch pour éviter la boucle inefficace
                                for ($i = 0; $i < $total_lines; $i++) {
                                    $selected = isset($selected_value) && $i === $selected_value ? ' selected' : '';
                                    echo "<option value='$i'$selected>$i</option>";
                                }
                            } else {
                                echo "<option value=''>Aucun fichier chargé</option>";
                            }
                            ?>
                        </select>
                        <p class="description">Choisissez le numéro de la ligne (index commençant à 0) qui définit les colonnes du tableau.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button('Enregistrer la configuration de la ligne', 'secondary', 'csv_group_viewer_submit'); ?>
        </form>
    
        <hr>
    
        <h2>Configuration du délimiteur</h2>
        <p>Indiquez le caractère utilisé pour séparer les colonnes dans votre fichier CSV.</p>
        
        <form method="post" action="">
            <?php wp_nonce_field('csv_group_viewer_upload_action'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="csv_delimiter">Délimiteur CSV</label></th>
                    <td>
                        <select name="csv_delimiter" id="csv_delimiter" style="width: 200px;">
                            <option value="," <?php echo isset($delimiter) && $delimiter === ',' ? ' selected' : ''; ?>>Virgule (,)</option>
                            <option value=";" <?php echo isset($delimiter) && $delimiter === ';' ? ' selected' : ''; ?>>Point-virgule (;)</option>
                            <option value="\t" <?php echo isset($delimiter) && $delimiter === "\t" ? ' selected' : ''; ?>>Tabulation (\t)</option>
                        </select>
                        <p class="description">Choisissez le caractère qui sépare les colonnes dans votre fichier.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button('Enregistrer le délimiteur', 'secondary', 'csv_group_viewer_submit'); ?>
        </form>
    
        <hr>
    
        <h2>Aperçu du fichier</h2>
        <p>Visualisez le contenu du fichier CSV pour confirmer votre sélection.</p>
        
        <table style="width: 100%; border: 1px solid #ccc; margin-top: 10px; max-height: 400px; overflow: auto;">
            <thead style="background: #f2f2f2;">
                <tr>
                    <th style="padding: 8px; border: 1px solid #ccc;">Ligne (Index)</th>
                    <th style="padding: 8px; border: 1px solid #ccc;">Contenu</th>
                </tr>
            </thead>
            <tbody>
                <?php echo $preview; ?>
            </tbody>
        </table>
    </div>
    <?php
}
