<?php
/**
 * Plugin Name: Tableau de Bord Client
 * Plugin URI: https://votre-site.com
 * Description: Un tableau de bord moderne pour permettre aux clients de gérer leurs articles, flyers, formulaires et voir les statistiques
 * Version: 1.4.1
 * Author: Votre Nom
 * Text Domain: client-dashboard
 */

if (!defined('ABSPATH')) {
    exit;
}

// Include GitHub Updater
require_once plugin_dir_path(__FILE__) . 'includes/class-github-updater.php';

class ClientDashboard {
    
    private $options;
    
    public function __construct() {
        // Load options
        $this->options = get_option('cd_settings', $this->get_default_options());
        
        add_action('init', array($this, 'register_dashboard_page'));
        add_action('init', array($this, 'register_flyer_post_type'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_styles'));
        
        // Admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        
        // Article AJAX handlers
        add_action('wp_ajax_cd_create_article', array($this, 'ajax_create_article'));
        add_action('wp_ajax_cd_update_article', array($this, 'ajax_update_article'));
        add_action('wp_ajax_cd_delete_article', array($this, 'ajax_delete_article'));
        add_action('wp_ajax_cd_get_articles', array($this, 'ajax_get_articles'));
        add_action('wp_ajax_cd_get_article', array($this, 'ajax_get_article'));
        add_action('wp_ajax_cd_upload_image', array($this, 'ajax_upload_image'));
        
        // Flyer AJAX handlers
        add_action('wp_ajax_cd_upload_flyer', array($this, 'ajax_upload_flyer'));
        add_action('wp_ajax_cd_get_flyers', array($this, 'ajax_get_flyers'));
        add_action('wp_ajax_cd_delete_flyer', array($this, 'ajax_delete_flyer'));
        
        // Statistics AJAX handlers
        add_action('wp_ajax_cd_get_stats_summary', array($this, 'ajax_get_stats_summary'));
        add_action('wp_ajax_cd_get_stats_chart', array($this, 'ajax_get_stats_chart'));
        add_action('wp_ajax_cd_get_top_articles', array($this, 'ajax_get_top_articles'));
        add_action('wp_ajax_cd_get_traffic_sources', array($this, 'ajax_get_traffic_sources'));
        add_action('wp_ajax_cd_get_browsers', array($this, 'ajax_get_browsers'));
        add_action('wp_ajax_cd_get_countries', array($this, 'ajax_get_countries'));
        
        // Formidable Forms AJAX handlers
        add_action('wp_ajax_cd_get_form_entries', array($this, 'ajax_get_form_entries'));
        add_action('wp_ajax_cd_get_form_entry', array($this, 'ajax_get_form_entry'));
        
        // Shortcodes
        add_shortcode('client_dashboard', array($this, 'render_dashboard'));
        add_shortcode('flyers_display', array($this, 'render_flyers_display'));
    }
    
    private function get_default_options() {
        return array(
            'tab_articles' => '1',
            'tab_flyers' => '1',
            'tab_stats' => '1',
            'tab_forms' => '0',
            'formidable_form_id' => '',
            'dashboard_page_url' => ''
        );
    }
    
    public function register_dashboard_page() {
        add_rewrite_rule('^tableau-de-bord/?$', 'index.php?client_dashboard=1', 'top');
        add_rewrite_tag('%client_dashboard%', '1');
    }
    
    public function register_flyer_post_type() {
        register_post_type('cd_flyer', array(
            'labels' => array(
                'name' => 'Flyers',
                'singular_name' => 'Flyer',
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'supports' => array('title', 'thumbnail'),
            'menu_icon' => 'dashicons-media-document',
        ));
    }
    
    // ==================== ADMIN MENU ====================
    
    public function add_admin_menu() {
        $current_user = wp_get_current_user();
        
        // Main menu item
        add_menu_page(
            'Tableau de Bord Client',
            'Dashboard Client',
            'edit_posts',
            'client-dashboard',
            array($this, 'render_admin_page'),
            'dashicons-dashboard',
            30
        );
        
        // Only show settings submenu for administrators
        if (current_user_can('manage_options')) {
            add_submenu_page(
                'client-dashboard',
                'Réglages',
                'Réglages',
                'manage_options',
                'client-dashboard-settings',
                array($this, 'render_settings_page')
            );
        }
    }
    
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'client-dashboard') === false) {
            return;
        }
        
        wp_enqueue_style('cd-admin-css', plugin_dir_url(__FILE__) . 'assets/css/admin.css', array(), '1.4.1');
    }
    
    public function render_admin_page() {
        $current_user = wp_get_current_user();
        $dashboard_url = $this->options['dashboard_page_url'];
        
        // For editors (non-admins), show redirect page
        if (!current_user_can('manage_options')) {
            ?>
            <div class="wrap cd-admin-wrap">
                <div class="cd-admin-redirect-card">
                    <div class="cd-admin-redirect-icon">
                        <span class="dashicons dashicons-external"></span>
                    </div>
                    <h1>Tableau de Bord Client</h1>
                    <p>Accédez à votre tableau de bord pour gérer vos contenus.</p>
                    <?php if (!empty($dashboard_url)) : ?>
                        <a href="<?php echo esc_url($dashboard_url); ?>" class="button button-primary button-hero">
                            Accéder au Tableau de Bord
                        </a>
                    <?php else : ?>
                        <p class="cd-admin-notice">L'URL du tableau de bord n'a pas encore été configurée. Contactez l'administrateur.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php
        } else {
            // For admins, show overview
            ?>
            <div class="wrap cd-admin-wrap">
                <h1>Tableau de Bord Client - Administration</h1>
                
                <div class="cd-admin-cards">
                    <div class="cd-admin-card">
                        <div class="cd-admin-card-icon">
                            <span class="dashicons dashicons-admin-settings"></span>
                        </div>
                        <h2>Réglages</h2>
                        <p>Configurez les onglets visibles et les options du dashboard.</p>
                        <a href="<?php echo admin_url('admin.php?page=client-dashboard-settings'); ?>" class="button button-primary">
                            Configurer
                        </a>
                    </div>
                    
                    <?php if (!empty($dashboard_url)) : ?>
                    <div class="cd-admin-card">
                        <div class="cd-admin-card-icon">
                            <span class="dashicons dashicons-external"></span>
                        </div>
                        <h2>Voir le Dashboard</h2>
                        <p>Accédez au tableau de bord frontend.</p>
                        <a href="<?php echo esc_url($dashboard_url); ?>" class="button button-secondary" target="_blank">
                            Ouvrir
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <div class="cd-admin-card">
                        <div class="cd-admin-card-icon">
                            <span class="dashicons dashicons-info"></span>
                        </div>
                        <h2>Version</h2>
                        <p>Plugin Tableau de Bord Client</p>
                        <span class="cd-version-badge">v1.4.1</span>
                    </div>
                </div>
                
                <div class="cd-admin-status">
                    <h2>État des modules</h2>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th>Module</th>
                                <th>État</th>
                                <th>Dépendance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Articles</strong></td>
                                <td><?php echo $this->options['tab_articles'] ? '<span class="cd-status-on">Activé</span>' : '<span class="cd-status-off">Désactivé</span>'; ?></td>
                                <td>-</td>
                            </tr>
                            <tr>
                                <td><strong>Flyers</strong></td>
                                <td><?php echo $this->options['tab_flyers'] ? '<span class="cd-status-on">Activé</span>' : '<span class="cd-status-off">Désactivé</span>'; ?></td>
                                <td>-</td>
                            </tr>
                            <tr>
                                <td><strong>Statistiques</strong></td>
                                <td><?php echo $this->options['tab_stats'] ? '<span class="cd-status-on">Activé</span>' : '<span class="cd-status-off">Désactivé</span>'; ?></td>
                                <td><?php echo $this->is_wp_statistics_active() ? '<span class="cd-dep-ok">WP Statistics ✓</span>' : '<span class="cd-dep-missing">WP Statistics requis</span>'; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Formulaires</strong></td>
                                <td><?php echo $this->options['tab_forms'] ? '<span class="cd-status-on">Activé</span>' : '<span class="cd-status-off">Désactivé</span>'; ?></td>
                                <td><?php echo $this->is_formidable_active() ? '<span class="cd-dep-ok">Formidable Forms ✓</span>' : '<span class="cd-dep-missing">Formidable Forms requis</span>'; ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php
        }
    }
    
    public function register_settings() {
        register_setting('cd_settings_group', 'cd_settings', array($this, 'sanitize_settings'));
        
        // Section: Tabs
        add_settings_section(
            'cd_tabs_section',
            'Onglets du Dashboard',
            array($this, 'render_tabs_section'),
            'client-dashboard-settings'
        );
        
        add_settings_field(
            'tab_articles',
            'Onglet Articles',
            array($this, 'render_checkbox_field'),
            'client-dashboard-settings',
            'cd_tabs_section',
            array('field' => 'tab_articles', 'label' => 'Permettre la création et gestion d\'articles')
        );
        
        add_settings_field(
            'tab_flyers',
            'Onglet Flyers',
            array($this, 'render_checkbox_field'),
            'client-dashboard-settings',
            'cd_tabs_section',
            array('field' => 'tab_flyers', 'label' => 'Permettre l\'upload et gestion de flyers')
        );
        
        add_settings_field(
            'tab_stats',
            'Onglet Statistiques',
            array($this, 'render_checkbox_field'),
            'client-dashboard-settings',
            'cd_tabs_section',
            array('field' => 'tab_stats', 'label' => 'Afficher les statistiques du site (nécessite WP Statistics)')
        );
        
        add_settings_field(
            'tab_forms',
            'Onglet Formulaires',
            array($this, 'render_checkbox_field'),
            'client-dashboard-settings',
            'cd_tabs_section',
            array('field' => 'tab_forms', 'label' => 'Afficher les réponses aux formulaires (nécessite Formidable Forms)')
        );
        
        // Section: Formidable Forms
        add_settings_section(
            'cd_formidable_section',
            'Configuration Formidable Forms',
            array($this, 'render_formidable_section'),
            'client-dashboard-settings'
        );
        
        add_settings_field(
            'formidable_form_id',
            'Formulaire à afficher',
            array($this, 'render_form_select_field'),
            'client-dashboard-settings',
            'cd_formidable_section'
        );
        
        // Section: General
        add_settings_section(
            'cd_general_section',
            'Paramètres généraux',
            array($this, 'render_general_section'),
            'client-dashboard-settings'
        );
        
        add_settings_field(
            'dashboard_page_url',
            'URL du Dashboard',
            array($this, 'render_url_field'),
            'client-dashboard-settings',
            'cd_general_section'
        );
        
        // Section: GitHub Updates
        add_settings_section(
            'cd_github_section',
            'Mises à jour automatiques (GitHub)',
            array($this, 'render_github_section'),
            'client-dashboard-settings'
        );
        
        add_settings_field(
            'github_username',
            'Nom d\'utilisateur GitHub',
            array($this, 'render_github_username_field'),
            'client-dashboard-settings',
            'cd_github_section'
        );
        
        add_settings_field(
            'github_repo',
            'Nom du dépôt GitHub',
            array($this, 'render_github_repo_field'),
            'client-dashboard-settings',
            'cd_github_section'
        );
    }
    
    public function sanitize_settings($input) {
        $sanitized = array();
        
        $sanitized['tab_articles'] = isset($input['tab_articles']) ? '1' : '0';
        $sanitized['tab_flyers'] = isset($input['tab_flyers']) ? '1' : '0';
        $sanitized['tab_stats'] = isset($input['tab_stats']) ? '1' : '0';
        $sanitized['tab_forms'] = isset($input['tab_forms']) ? '1' : '0';
        $sanitized['formidable_form_id'] = isset($input['formidable_form_id']) ? intval($input['formidable_form_id']) : '';
        $sanitized['dashboard_page_url'] = isset($input['dashboard_page_url']) ? esc_url_raw($input['dashboard_page_url']) : '';
        
        // Save GitHub settings separately for the updater
        if (isset($input['github_username'])) {
            update_option('cd_github_username', sanitize_text_field($input['github_username']));
        }
        if (isset($input['github_repo'])) {
            update_option('cd_github_repo', sanitize_text_field($input['github_repo']));
        }
        
        return $sanitized;
    }
    
    public function render_tabs_section() {
        echo '<p>Sélectionnez les fonctionnalités que vous souhaitez activer pour ce client.</p>';
    }
    
    public function render_formidable_section() {
        if (!$this->is_formidable_active()) {
            echo '<p class="cd-warning">⚠️ Formidable Forms n\'est pas installé ou activé. Cette fonctionnalité ne sera pas disponible.</p>';
        } else {
            echo '<p>Sélectionnez le formulaire dont les entrées seront affichées dans le dashboard.</p>';
        }
    }
    
    public function render_general_section() {
        echo '<p>Paramètres généraux du tableau de bord.</p>';
    }
    
    public function render_checkbox_field($args) {
        $field = $args['field'];
        $label = $args['label'];
        $checked = isset($this->options[$field]) && $this->options[$field] === '1';
        ?>
        <label>
            <input type="checkbox" name="cd_settings[<?php echo esc_attr($field); ?>]" value="1" <?php checked($checked); ?>>
            <?php echo esc_html($label); ?>
        </label>
        <?php
    }
    
    public function render_form_select_field() {
        if (!$this->is_formidable_active()) {
            echo '<p><em>Formidable Forms non disponible</em></p>';
            return;
        }
        
        $forms = $this->get_formidable_forms();
        $selected = isset($this->options['formidable_form_id']) ? $this->options['formidable_form_id'] : '';
        ?>
        <select name="cd_settings[formidable_form_id]">
            <option value="">— Sélectionner un formulaire —</option>
            <?php foreach ($forms as $form) : ?>
                <option value="<?php echo esc_attr($form->id); ?>" <?php selected($selected, $form->id); ?>>
                    <?php echo esc_html($form->name); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description">Les entrées de ce formulaire seront visibles dans l'onglet Formulaires.</p>
        <?php
    }
    
    public function render_url_field() {
        $value = isset($this->options['dashboard_page_url']) ? $this->options['dashboard_page_url'] : '';
        ?>
        <input type="url" name="cd_settings[dashboard_page_url]" value="<?php echo esc_attr($value); ?>" class="regular-text" placeholder="https://votresite.com/tableau-de-bord">
        <p class="description">URL de la page contenant le shortcode [client_dashboard]</p>
        <?php
    }
    
    public function render_github_section() {
        ?>
        <p>Configurez les mises à jour automatiques via GitHub Releases.</p>
        <p class="description">
            <strong>Instructions :</strong> 
            1. Créez un dépôt GitHub (public ou privé)<br>
            2. Créez une Release avec le ZIP du plugin en pièce jointe<br>
            3. Renseignez vos informations ci-dessous<br>
            <a href="#" onclick="alert('Consultez le guide GUIDE-MISES-A-JOUR-GITHUB.md pour les instructions détaillées'); return false;">📖 Voir le guide complet</a>
        </p>
        <?php
    }
    
    public function render_github_username_field() {
        $value = get_option('cd_github_username', '');
        ?>
        <input type="text" name="cd_settings[github_username]" value="<?php echo esc_attr($value); ?>" class="regular-text" placeholder="votre-username">
        <p class="description">Votre nom d'utilisateur ou organisation GitHub</p>
        <?php
    }
    
    public function render_github_repo_field() {
        $value = get_option('cd_github_repo', 'client-dashboard');
        ?>
        <input type="text" name="cd_settings[github_repo]" value="<?php echo esc_attr($value); ?>" class="regular-text" placeholder="client-dashboard">
        <p class="description">Nom du dépôt GitHub (repository)</p>
        <?php
        
        // Show current status
        $username = get_option('cd_github_username', '');
        $repo = get_option('cd_github_repo', '');
        
        if (!empty($username) && !empty($repo)) {
            echo '<p class="description">';
            echo '✅ Configuré : <code>https://github.com/' . esc_html($username) . '/' . esc_html($repo) . '</code><br>';
            echo '<a href="https://github.com/' . esc_attr($username) . '/' . esc_attr($repo) . '/releases" target="_blank">Voir les releases →</a>';
            echo '</p>';
        }
    }
    
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap cd-admin-wrap">
            <h1>Réglages du Dashboard Client</h1>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('cd_settings_group');
                do_settings_sections('client-dashboard-settings');
                submit_button('Enregistrer les modifications');
                ?>
            </form>
        </div>
        <?php
    }
    
    // ==================== FRONTEND ASSETS ====================
    
    public function enqueue_assets() {
        wp_enqueue_style('google-fonts-dashboard', 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap', array(), null);
        wp_enqueue_style('client-dashboard-css', plugin_dir_url(__FILE__) . 'assets/css/dashboard.css', array(), '1.4.1');
        wp_enqueue_media();
        wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', array(), '4.4.1', true);
        wp_enqueue_script('client-dashboard-js', plugin_dir_url(__FILE__) . 'assets/js/dashboard.js', array('jquery', 'chart-js'), '1.4.1', true);
        
        wp_localize_script('client-dashboard-js', 'cdAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('client_dashboard_nonce'),
            'uploadsUrl' => wp_upload_dir()['baseurl'],
            'hasWpStats' => $this->is_wp_statistics_active() && $this->options['tab_stats'] === '1',
            'hasFormidable' => $this->is_formidable_active() && $this->options['tab_forms'] === '1',
            'tabs' => array(
                'articles' => $this->options['tab_articles'] === '1',
                'flyers' => $this->options['tab_flyers'] === '1',
                'stats' => $this->options['tab_stats'] === '1' && $this->is_wp_statistics_active(),
                'forms' => $this->options['tab_forms'] === '1' && $this->is_formidable_active()
            )
        ));
    }
    
    public function enqueue_frontend_styles() {
        // Enqueue frontend styles on single posts and archives
        if (is_single() || is_archive() || is_home() || is_search()) {
            wp_enqueue_style('client-dashboard-frontend', plugin_dir_url(__FILE__) . 'assets/css/frontend.css', array(), '1.4.1');
        }
    }
    
    private function is_wp_statistics_active() {
        return class_exists('WP_Statistics') || function_exists('wp_statistics_pages');
    }
    
    private function is_formidable_active() {
        return class_exists('FrmForm') || function_exists('frm_forms_autoloader');
    }
    
    private function get_formidable_forms() {
        if (!$this->is_formidable_active()) {
            return array();
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'frm_forms';
        
        return $wpdb->get_results("SELECT id, name FROM {$table} WHERE status = 'published' ORDER BY name ASC");
    }
    
    // ==================== DASHBOARD RENDER ====================
    
    public function render_dashboard($atts) {
        if (!is_user_logged_in()) {
            return '<div class="cd-dashboard"><div class="cd-access-denied">
                <h2>Accès Refusé</h2>
                <p>Vous devez être connecté pour accéder à cette page.</p>
                <a href="' . wp_login_url(get_permalink()) . '" class="cd-btn cd-btn-primary">Se connecter</a>
            </div></div>';
        }
        
        $user = wp_get_current_user();
        $allowed_roles = array('administrator', 'editor', 'author');
        
        if (!array_intersect($allowed_roles, $user->roles)) {
            return '<div class="cd-dashboard"><div class="cd-access-denied">
                <h2>Accès Refusé</h2>
                <p>Vous n\'avez pas les permissions nécessaires pour accéder à cette page.</p>
            </div></div>';
        }
        
        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/dashboard.php';
        return ob_get_clean();
    }
    
    public function render_flyers_display($atts) {
        $atts = shortcode_atts(array(
            'limit' => 6,
            'columns' => 3,
        ), $atts);
        
        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/flyers-display.php';
        return ob_get_clean();
    }
    
    // ==================== ARTICLE AJAX HANDLERS ====================
    
    public function ajax_create_article() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('publish_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        $title = sanitize_text_field($_POST['title']);
        $content = wp_kses_post($_POST['content']);
        $excerpt = sanitize_textarea_field($_POST['excerpt']);
        $status = sanitize_text_field($_POST['status']);
        $thumbnail_id = intval($_POST['thumbnail_id']);
        $category = intval($_POST['category']);
        
        $post_data = array(
            'post_title' => $title,
            'post_content' => $content,
            'post_excerpt' => $excerpt,
            'post_status' => $status,
            'post_type' => 'post',
            'post_author' => get_current_user_id()
        );
        
        if ($category > 0) {
            $post_data['post_category'] = array($category);
        }
        
        $post_id = wp_insert_post($post_data);
        
        if (is_wp_error($post_id)) {
            wp_send_json_error(array('message' => $post_id->get_error_message()));
        }
        
        if ($thumbnail_id > 0) {
            set_post_thumbnail($post_id, $thumbnail_id);
        }
        
        wp_send_json_success(array(
            'message' => 'Article créé avec succès',
            'post_id' => $post_id
        ));
    }
    
    public function ajax_update_article() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        $post_id = intval($_POST['post_id']);
        $title = sanitize_text_field($_POST['title']);
        $content = wp_kses_post($_POST['content']);
        $excerpt = sanitize_textarea_field($_POST['excerpt']);
        $status = sanitize_text_field($_POST['status']);
        $thumbnail_id = intval($_POST['thumbnail_id']);
        $category = intval($_POST['category']);
        
        if (!current_user_can('edit_post', $post_id)) {
            wp_send_json_error(array('message' => 'Vous ne pouvez pas modifier cet article'));
        }
        
        $post_data = array(
            'ID' => $post_id,
            'post_title' => $title,
            'post_content' => $content,
            'post_excerpt' => $excerpt,
            'post_status' => $status
        );
        
        if ($category > 0) {
            $post_data['post_category'] = array($category);
        }
        
        $result = wp_update_post($post_data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        if ($thumbnail_id > 0) {
            set_post_thumbnail($post_id, $thumbnail_id);
        } else {
            delete_post_thumbnail($post_id);
        }
        
        wp_send_json_success(array('message' => 'Article mis à jour avec succès'));
    }
    
    public function ajax_delete_article() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        $post_id = intval($_POST['post_id']);
        
        if (!current_user_can('delete_post', $post_id)) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        $result = wp_trash_post($post_id);
        
        if (!$result) {
            wp_send_json_error(array('message' => 'Erreur lors de la suppression'));
        }
        
        wp_send_json_success(array('message' => 'Article supprimé avec succès'));
    }
    
    public function ajax_get_articles() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        $paged = isset($_POST['paged']) ? intval($_POST['paged']) : 1;
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $status_filter = isset($_POST['status_filter']) ? sanitize_text_field($_POST['status_filter']) : 'any';
        
        $args = array(
            'post_type' => 'post',
            'posts_per_page' => 10,
            'paged' => $paged,
            'post_status' => $status_filter === 'any' ? array('publish', 'draft', 'pending') : $status_filter
        );
        
        if (!current_user_can('edit_others_posts')) {
            $args['author'] = get_current_user_id();
        }
        
        if (!empty($search)) {
            $args['s'] = $search;
        }
        
        $query = new WP_Query($args);
        $articles = array();
        
        foreach ($query->posts as $post) {
            $thumbnail_id = get_post_thumbnail_id($post->ID);
            $thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'thumbnail') : '';
            $categories = get_the_category($post->ID);
            
            $articles[] = array(
                'id' => $post->ID,
                'title' => $post->post_title,
                'excerpt' => wp_trim_words($post->post_excerpt ?: $post->post_content, 20),
                'status' => $post->post_status,
                'status_label' => get_post_status_object($post->post_status)->label,
                'date' => get_the_date('d/m/Y', $post->ID),
                'modified' => get_the_modified_date('d/m/Y H:i', $post->ID),
                'thumbnail' => $thumbnail_url,
                'thumbnail_id' => $thumbnail_id,
                'category' => !empty($categories) ? $categories[0]->name : '',
                'category_id' => !empty($categories) ? $categories[0]->term_id : 0,
                'permalink' => get_permalink($post->ID),
                'edit_link' => get_edit_post_link($post->ID, 'raw')
            );
        }
        
        wp_send_json_success(array(
            'articles' => $articles,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages,
            'current_page' => $paged
        ));
    }
    
    public function ajax_get_article() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        $post_id = intval($_POST['post_id']);
        
        if (!current_user_can('edit_post', $post_id)) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        $post = get_post($post_id);
        
        if (!$post) {
            wp_send_json_error(array('message' => 'Article non trouvé'));
        }
        
        $thumbnail_id = get_post_thumbnail_id($post_id);
        $categories = get_the_category($post_id);
        
        wp_send_json_success(array(
            'id' => $post->ID,
            'title' => $post->post_title,
            'content' => $post->post_content,
            'excerpt' => $post->post_excerpt,
            'status' => $post->post_status,
            'thumbnail_id' => $thumbnail_id,
            'thumbnail_url' => $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'medium') : '',
            'category_id' => !empty($categories) ? $categories[0]->term_id : 0
        ));
    }
    
    public function ajax_upload_image() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('upload_files')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        if (!isset($_FILES['image'])) {
            wp_send_json_error(array('message' => 'Aucune image envoyée'));
        }
        
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        $attachment_id = media_handle_upload('image', 0);
        
        if (is_wp_error($attachment_id)) {
            wp_send_json_error(array('message' => $attachment_id->get_error_message()));
        }
        
        wp_send_json_success(array(
            'attachment_id' => $attachment_id,
            'url' => wp_get_attachment_image_url($attachment_id, 'medium')
        ));
    }
    
    // ==================== FLYER AJAX HANDLERS ====================
    
    public function ajax_upload_flyer() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('upload_files')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        if (!isset($_FILES['flyer'])) {
            wp_send_json_error(array('message' => 'Aucun fichier envoyé'));
        }
        
        $file = $_FILES['flyer'];
        $allowed_types = array('image/png', 'image/jpeg', 'image/jpg', 'application/pdf');
        
        if (!in_array($file['type'], $allowed_types)) {
            wp_send_json_error(array('message' => 'Type de fichier non autorisé. Utilisez PNG, JPG ou PDF.'));
        }
        
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        $attachment_id = media_handle_upload('flyer', 0);
        
        if (is_wp_error($attachment_id)) {
            wp_send_json_error(array('message' => $attachment_id->get_error_message()));
        }
        
        $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        if (empty($title)) {
            $title = pathinfo($file['name'], PATHINFO_FILENAME);
        }
        
        $flyer_id = wp_insert_post(array(
            'post_title' => $title,
            'post_type' => 'cd_flyer',
            'post_status' => 'publish',
            'post_author' => get_current_user_id()
        ));
        
        if (is_wp_error($flyer_id)) {
            wp_send_json_error(array('message' => $flyer_id->get_error_message()));
        }
        
        update_post_meta($flyer_id, '_flyer_attachment_id', $attachment_id);
        update_post_meta($flyer_id, '_flyer_file_type', $file['type']);
        
        if (strpos($file['type'], 'image') !== false) {
            set_post_thumbnail($flyer_id, $attachment_id);
        }
        
        wp_send_json_success(array(
            'message' => 'Flyer uploadé avec succès',
            'flyer_id' => $flyer_id
        ));
    }
    
    public function ajax_get_flyers() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        $paged = isset($_POST['paged']) ? intval($_POST['paged']) : 1;
        
        $args = array(
            'post_type' => 'cd_flyer',
            'posts_per_page' => 12,
            'paged' => $paged,
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC'
        );
        
        $query = new WP_Query($args);
        $flyers = array();
        
        foreach ($query->posts as $post) {
            $attachment_id = get_post_meta($post->ID, '_flyer_attachment_id', true);
            $file_type = get_post_meta($post->ID, '_flyer_file_type', true);
            $file_url = wp_get_attachment_url($attachment_id);
            
            $preview_url = '';
            if (strpos($file_type, 'image') !== false) {
                $preview_url = wp_get_attachment_image_url($attachment_id, 'medium');
            }
            
            $flyers[] = array(
                'id' => $post->ID,
                'title' => $post->post_title,
                'date' => get_the_date('d/m/Y', $post->ID),
                'file_url' => $file_url,
                'file_type' => $file_type,
                'preview_url' => $preview_url,
                'is_pdf' => strpos($file_type, 'pdf') !== false
            );
        }
        
        wp_send_json_success(array(
            'flyers' => $flyers,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages,
            'current_page' => $paged
        ));
    }
    
    public function ajax_delete_flyer() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        $flyer_id = intval($_POST['flyer_id']);
        
        if (!current_user_can('delete_post', $flyer_id)) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        $attachment_id = get_post_meta($flyer_id, '_flyer_attachment_id', true);
        if ($attachment_id) {
            wp_delete_attachment($attachment_id, true);
        }
        
        $result = wp_delete_post($flyer_id, true);
        
        if (!$result) {
            wp_send_json_error(array('message' => 'Erreur lors de la suppression'));
        }
        
        wp_send_json_success(array('message' => 'Flyer supprimé avec succès'));
    }
    
    // ==================== STATISTICS AJAX HANDLERS ====================
    
    public function ajax_get_stats_summary() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        if (!$this->is_wp_statistics_active()) {
            wp_send_json_error(array('message' => 'WP Statistics n\'est pas installé'));
        }
        
        global $wpdb;
        $table_visits = $wpdb->prefix . 'statistics_visits';
        $table_visitor = $wpdb->prefix . 'statistics_visitor';
        
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $week_start = date('Y-m-d', strtotime('-7 days'));
        $month_start = date('Y-m-d', strtotime('-30 days'));
        
        $visitors_today = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT ip) FROM {$table_visitor} WHERE DATE(last_counter) = %s",
            $today
        ));
        
        $visitors_yesterday = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT ip) FROM {$table_visitor} WHERE DATE(last_counter) = %s",
            $yesterday
        ));
        
        $visitors_week = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT ip) FROM {$table_visitor} WHERE DATE(last_counter) >= %s",
            $week_start
        ));
        
        $visitors_month = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT ip) FROM {$table_visitor} WHERE DATE(last_counter) >= %s",
            $month_start
        ));
        
        $views_today = $wpdb->get_var($wpdb->prepare(
            "SELECT visit FROM {$table_visits} WHERE DATE(last_counter) = %s",
            $today
        ));
        
        $views_yesterday = $wpdb->get_var($wpdb->prepare(
            "SELECT visit FROM {$table_visits} WHERE DATE(last_counter) = %s",
            $yesterday
        ));
        
        $views_week = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(visit) FROM {$table_visits} WHERE DATE(last_counter) >= %s",
            $week_start
        ));
        
        $views_month = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(visit) FROM {$table_visits} WHERE DATE(last_counter) >= %s",
            $month_start
        ));
        
        $total_visitors = $wpdb->get_var("SELECT COUNT(DISTINCT ip) FROM {$table_visitor}");
        $total_views = $wpdb->get_var("SELECT SUM(visit) FROM {$table_visits}");
        
        $visitor_trend = $visitors_yesterday > 0 ? round((($visitors_today - $visitors_yesterday) / $visitors_yesterday) * 100) : 0;
        $views_trend = $views_yesterday > 0 ? round((($views_today - $views_yesterday) / $views_yesterday) * 100) : 0;
        
        $online = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT ip) FROM {$table_visitor} WHERE last_counter >= %s",
            date('Y-m-d H:i:s', strtotime('-5 minutes'))
        ));
        
        wp_send_json_success(array(
            'visitors' => array(
                'today' => intval($visitors_today) ?: 0,
                'yesterday' => intval($visitors_yesterday) ?: 0,
                'week' => intval($visitors_week) ?: 0,
                'month' => intval($visitors_month) ?: 0,
                'total' => intval($total_visitors) ?: 0,
                'trend' => $visitor_trend
            ),
            'views' => array(
                'today' => intval($views_today) ?: 0,
                'yesterday' => intval($views_yesterday) ?: 0,
                'week' => intval($views_week) ?: 0,
                'month' => intval($views_month) ?: 0,
                'total' => intval($total_views) ?: 0,
                'trend' => $views_trend
            ),
            'online' => intval($online) ?: 0
        ));
    }
    
    public function ajax_get_stats_chart() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        if (!$this->is_wp_statistics_active()) {
            wp_send_json_error(array('message' => 'WP Statistics n\'est pas installé'));
        }
        
        global $wpdb;
        $table_visits = $wpdb->prefix . 'statistics_visits';
        $table_visitor = $wpdb->prefix . 'statistics_visitor';
        
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : '30';
        $days = intval($period);
        
        $data = array(
            'labels' => array(),
            'visitors' => array(),
            'views' => array()
        );
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $display_date = date('d/m', strtotime("-{$i} days"));
            
            $visitors = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT ip) FROM {$table_visitor} WHERE DATE(last_counter) = %s",
                $date
            ));
            
            $views = $wpdb->get_var($wpdb->prepare(
                "SELECT visit FROM {$table_visits} WHERE DATE(last_counter) = %s",
                $date
            ));
            
            $data['labels'][] = $display_date;
            $data['visitors'][] = intval($visitors) ?: 0;
            $data['views'][] = intval($views) ?: 0;
        }
        
        wp_send_json_success($data);
    }
    
    public function ajax_get_top_articles() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        if (!$this->is_wp_statistics_active()) {
            wp_send_json_error(array('message' => 'WP Statistics n\'est pas installé'));
        }
        
        global $wpdb;
        $table_pages = $wpdb->prefix . 'statistics_pages';
        
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : '30';
        $days = intval($period);
        $date_from = date('Y-m-d', strtotime("-{$days} days"));
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT id, uri, SUM(count) as total_views 
             FROM {$table_pages} 
             WHERE type = 'post' AND DATE(date) >= %s 
             GROUP BY id 
             ORDER BY total_views DESC 
             LIMIT 10",
            $date_from
        ));
        
        $articles = array();
        
        foreach ($results as $row) {
            $post = get_post($row->id);
            if ($post && $post->post_status === 'publish') {
                $thumbnail = get_the_post_thumbnail_url($post->ID, 'thumbnail');
                
                $articles[] = array(
                    'id' => $post->ID,
                    'title' => $post->post_title,
                    'views' => intval($row->total_views),
                    'url' => get_permalink($post->ID),
                    'thumbnail' => $thumbnail ?: '',
                    'date' => get_the_date('d/m/Y', $post->ID)
                );
            }
        }
        
        wp_send_json_success(array('articles' => $articles));
    }
    
    public function ajax_get_traffic_sources() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        if (!$this->is_wp_statistics_active()) {
            wp_send_json_error(array('message' => 'WP Statistics n\'est pas installé'));
        }
        
        global $wpdb;
        $table_visitor = $wpdb->prefix . 'statistics_visitor';
        
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : '30';
        $days = intval($period);
        $date_from = date('Y-m-d', strtotime("-{$days} days"));
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT referred, COUNT(*) as count 
             FROM {$table_visitor} 
             WHERE DATE(last_counter) >= %s AND referred != '' 
             GROUP BY referred 
             ORDER BY count DESC 
             LIMIT 10",
            $date_from
        ));
        
        $sources = array();
        $search_engines = array('google', 'bing', 'yahoo', 'duckduckgo', 'baidu', 'yandex');
        $social = array('facebook', 'twitter', 'instagram', 'linkedin', 'pinterest', 'tiktok', 'youtube');
        
        $categorized = array(
            'search' => 0,
            'social' => 0,
            'direct' => 0,
            'referral' => 0
        );
        
        foreach ($results as $row) {
            $domain = parse_url($row->referred, PHP_URL_HOST);
            $domain = str_replace('www.', '', $domain);
            
            $is_search = false;
            $is_social = false;
            
            foreach ($search_engines as $se) {
                if (strpos($domain, $se) !== false) {
                    $is_search = true;
                    $categorized['search'] += $row->count;
                    break;
                }
            }
            
            if (!$is_search) {
                foreach ($social as $soc) {
                    if (strpos($domain, $soc) !== false) {
                        $is_social = true;
                        $categorized['social'] += $row->count;
                        break;
                    }
                }
            }
            
            if (!$is_search && !$is_social) {
                $categorized['referral'] += $row->count;
            }
            
            $sources[] = array(
                'source' => $domain ?: 'Direct',
                'count' => intval($row->count),
                'url' => $row->referred
            );
        }
        
        $direct = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_visitor} 
             WHERE DATE(last_counter) >= %s AND (referred = '' OR referred IS NULL)",
            $date_from
        ));
        $categorized['direct'] = intval($direct);
        
        wp_send_json_success(array(
            'sources' => $sources,
            'categorized' => $categorized
        ));
    }
    
    public function ajax_get_browsers() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        if (!$this->is_wp_statistics_active()) {
            wp_send_json_error(array('message' => 'WP Statistics n\'est pas installé'));
        }
        
        global $wpdb;
        $table_visitor = $wpdb->prefix . 'statistics_visitor';
        
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : '30';
        $days = intval($period);
        $date_from = date('Y-m-d', strtotime("-{$days} days"));
        
        $browsers = $wpdb->get_results($wpdb->prepare(
            "SELECT agent, COUNT(*) as count 
             FROM {$table_visitor} 
             WHERE DATE(last_counter) >= %s AND agent != '' 
             GROUP BY agent 
             ORDER BY count DESC 
             LIMIT 6",
            $date_from
        ));
        
        $platforms = $wpdb->get_results($wpdb->prepare(
            "SELECT platform, COUNT(*) as count 
             FROM {$table_visitor} 
             WHERE DATE(last_counter) >= %s AND platform != '' 
             GROUP BY platform 
             ORDER BY count DESC 
             LIMIT 6",
            $date_from
        ));
        
        $browser_data = array();
        foreach ($browsers as $b) {
            $browser_data[] = array(
                'name' => ucfirst($b->agent),
                'count' => intval($b->count)
            );
        }
        
        $platform_data = array();
        foreach ($platforms as $p) {
            $platform_data[] = array(
                'name' => ucfirst($p->platform),
                'count' => intval($p->count)
            );
        }
        
        wp_send_json_success(array(
            'browsers' => $browser_data,
            'platforms' => $platform_data
        ));
    }
    
    public function ajax_get_countries() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        if (!$this->is_wp_statistics_active()) {
            wp_send_json_error(array('message' => 'WP Statistics n\'est pas installé'));
        }
        
        global $wpdb;
        $table_visitor = $wpdb->prefix . 'statistics_visitor';
        
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : '30';
        $days = intval($period);
        $date_from = date('Y-m-d', strtotime("-{$days} days"));
        
        $countries = $wpdb->get_results($wpdb->prepare(
            "SELECT location, COUNT(*) as count 
             FROM {$table_visitor} 
             WHERE DATE(last_counter) >= %s AND location != '' AND location != 'Unknown'
             GROUP BY location 
             ORDER BY count DESC 
             LIMIT 10",
            $date_from
        ));
        
        $country_names = array(
            'FR' => 'France', 'US' => 'États-Unis', 'GB' => 'Royaume-Uni', 'DE' => 'Allemagne',
            'ES' => 'Espagne', 'IT' => 'Italie', 'BE' => 'Belgique', 'CH' => 'Suisse',
            'CA' => 'Canada', 'NL' => 'Pays-Bas', 'PT' => 'Portugal', 'BR' => 'Brésil',
            'MA' => 'Maroc', 'DZ' => 'Algérie', 'TN' => 'Tunisie', 'SN' => 'Sénégal',
            'CI' => 'Côte d\'Ivoire', 'CM' => 'Cameroun', 'MG' => 'Madagascar', 'ML' => 'Mali'
        );
        
        $data = array();
        foreach ($countries as $c) {
            $code = strtoupper($c->location);
            $data[] = array(
                'code' => $code,
                'name' => isset($country_names[$code]) ? $country_names[$code] : $code,
                'count' => intval($c->count)
            );
        }
        
        wp_send_json_success(array('countries' => $data));
    }
    
    // ==================== FORMIDABLE FORMS AJAX HANDLERS ====================
    
    public function ajax_get_form_entries() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        if (!$this->is_formidable_active()) {
            wp_send_json_error(array('message' => 'Formidable Forms n\'est pas installé'));
        }
        
        $form_id = isset($this->options['formidable_form_id']) ? intval($this->options['formidable_form_id']) : 0;
        
        if (!$form_id) {
            wp_send_json_error(array('message' => 'Aucun formulaire configuré'));
        }
        
        global $wpdb;
        $items_table = $wpdb->prefix . 'frm_items';
        $metas_table = $wpdb->prefix . 'frm_item_metas';
        $fields_table = $wpdb->prefix . 'frm_fields';
        $forms_table = $wpdb->prefix . 'frm_forms';
        
        $paged = isset($_POST['paged']) ? intval($_POST['paged']) : 1;
        $per_page = 15;
        $offset = ($paged - 1) * $per_page;
        
        // Get form name
        $form = $wpdb->get_row($wpdb->prepare(
            "SELECT name FROM {$forms_table} WHERE id = %d",
            $form_id
        ));
        
        // Get fields for this form
        $fields = $wpdb->get_results($wpdb->prepare(
            "SELECT id, name, type, field_order FROM {$fields_table} WHERE form_id = %d AND type NOT IN ('hidden', 'captcha', 'html', 'divider', 'end_divider') ORDER BY field_order ASC",
            $form_id
        ));
        
        // Get total entries count
        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$items_table} WHERE form_id = %d AND is_draft = 0",
            $form_id
        ));
        
        // Get entries
        $entries = $wpdb->get_results($wpdb->prepare(
            "SELECT id, created_at, ip, user_id FROM {$items_table} WHERE form_id = %d AND is_draft = 0 ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $form_id, $per_page, $offset
        ));
        
        $entries_data = array();
        
        foreach ($entries as $entry) {
            // Get meta values for this entry
            $metas = $wpdb->get_results($wpdb->prepare(
                "SELECT field_id, meta_value FROM {$metas_table} WHERE item_id = %d",
                $entry->id
            ));
            
            $meta_values = array();
            foreach ($metas as $meta) {
                $meta_values[$meta->field_id] = maybe_unserialize($meta->meta_value);
            }
            
            $user_name = '';
            if ($entry->user_id) {
                $user = get_user_by('id', $entry->user_id);
                if ($user) {
                    $user_name = $user->display_name;
                }
            }
            
            $entries_data[] = array(
                'id' => $entry->id,
                'date' => date('d/m/Y H:i', strtotime($entry->created_at)),
                'ip' => $entry->ip,
                'user' => $user_name,
                'values' => $meta_values
            );
        }
        
        $fields_data = array();
        foreach ($fields as $field) {
            $fields_data[] = array(
                'id' => $field->id,
                'name' => $field->name,
                'type' => $field->type
            );
        }
        
        wp_send_json_success(array(
            'form_name' => $form ? $form->name : 'Formulaire',
            'fields' => $fields_data,
            'entries' => $entries_data,
            'total' => intval($total),
            'pages' => ceil($total / $per_page),
            'current_page' => $paged
        ));
    }
    
    public function ajax_get_form_entry() {
        check_ajax_referer('client_dashboard_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permissions insuffisantes'));
        }
        
        if (!$this->is_formidable_active()) {
            wp_send_json_error(array('message' => 'Formidable Forms n\'est pas installé'));
        }
        
        $entry_id = isset($_POST['entry_id']) ? intval($_POST['entry_id']) : 0;
        
        if (!$entry_id) {
            wp_send_json_error(array('message' => 'ID d\'entrée manquant'));
        }
        
        global $wpdb;
        $items_table = $wpdb->prefix . 'frm_items';
        $metas_table = $wpdb->prefix . 'frm_item_metas';
        $fields_table = $wpdb->prefix . 'frm_fields';
        
        // Get entry
        $entry = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$items_table} WHERE id = %d",
            $entry_id
        ));
        
        if (!$entry) {
            wp_send_json_error(array('message' => 'Entrée non trouvée'));
        }
        
        // Get fields for this form
        $fields = $wpdb->get_results($wpdb->prepare(
            "SELECT id, name, type FROM {$fields_table} WHERE form_id = %d AND type NOT IN ('hidden', 'captcha', 'html', 'divider', 'end_divider') ORDER BY field_order ASC",
            $entry->form_id
        ));
        
        // Get meta values
        $metas = $wpdb->get_results($wpdb->prepare(
            "SELECT field_id, meta_value FROM {$metas_table} WHERE item_id = %d",
            $entry_id
        ));
        
        $meta_values = array();
        foreach ($metas as $meta) {
            $meta_values[$meta->field_id] = maybe_unserialize($meta->meta_value);
        }
        
        $user_name = '';
        if ($entry->user_id) {
            $user = get_user_by('id', $entry->user_id);
            if ($user) {
                $user_name = $user->display_name;
            }
        }
        
        $entry_data = array(
            'id' => $entry->id,
            'date' => date('d/m/Y H:i', strtotime($entry->created_at)),
            'ip' => $entry->ip,
            'user' => $user_name,
            'fields' => array()
        );
        
        foreach ($fields as $field) {
            $value = isset($meta_values[$field->id]) ? $meta_values[$field->id] : '';
            
            // Handle arrays (checkboxes, etc.)
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            
            $entry_data['fields'][] = array(
                'name' => $field->name,
                'type' => $field->type,
                'value' => $value
            );
        }
        
        wp_send_json_success($entry_data);
    }
}

// Initialize GitHub Updater
if (is_admin()) {
    new CD_GitHub_Updater(__FILE__);
}

new ClientDashboard();

register_activation_hook(__FILE__, function() {
    // Set default options
    if (!get_option('cd_settings')) {
        add_option('cd_settings', array(
            'tab_articles' => '1',
            'tab_flyers' => '1',
            'tab_stats' => '1',
            'tab_forms' => '0',
            'formidable_form_id' => '',
            'dashboard_page_url' => ''
        ));
    }
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function() {
    flush_rewrite_rules();
});
