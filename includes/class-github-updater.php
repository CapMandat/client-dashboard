<?php
/**
 * GitHub Release Update Checker
 * Checks for plugin updates from GitHub Releases
 * Compatible with manual ZIP uploads in releases
 */

if (!defined('ABSPATH')) {
    exit;
}

class CD_GitHub_Updater {
    
    private $file;
    private $plugin;
    private $basename;
    private $active;
    private $github_username;
    private $github_repo;
    private $github_response;
    
    public function __construct($file) {
        $this->file = $file;
        $this->plugin = get_plugin_data($this->file);
        $this->basename = plugin_basename($this->file);
        $this->active = is_plugin_active($this->basename);
        
        // Configuration GitHub - À PERSONNALISER
        $this->github_username = get_option('cd_github_username', 'VOTRE-USERNAME');
        $this->github_repo = get_option('cd_github_repo', 'client-dashboard');
        
        add_filter('pre_set_site_transient_update_plugins', array($this, 'modify_transient'), 10, 1);
        add_filter('plugins_api', array($this, 'plugin_popup'), 10, 3);
        add_filter('upgrader_post_install', array($this, 'after_install'), 10, 3);
        add_filter('plugin_action_links_' . $this->basename, array($this, 'add_action_links'));
        
        // Clear cache on demand
        add_action('admin_init', array($this, 'maybe_clear_cache'));
    }
    
    public function maybe_clear_cache() {
        if (isset($_GET['cd_clear_update_cache'])) {
            delete_transient('cd_github_update_' . md5($this->basename));
            // Also clear WordPress update cache to force immediate check
            delete_site_transient('update_plugins');
            wp_redirect(remove_query_arg('cd_clear_update_cache'));
            exit;
        }
    }
    
    public function add_action_links($links) {
        $check_link = add_query_arg('cd_clear_update_cache', '1');
        $custom_links = array(
            '<a href="' . esc_url($check_link) . '" title="Vérifier immédiatement si une nouvelle version est disponible">⟳ Vérifier les mises à jour</a>'
        );
        return array_merge($custom_links, $links);
    }
    
    private function get_repository_info() {
        if (is_null($this->github_response)) {
            // Check cache first
            $cache_key = 'cd_github_update_' . md5($this->basename);
            $cached = get_transient($cache_key);
            
            if ($cached !== false) {
                $this->github_response = $cached;
                return;
            }
            
            $request_uri = sprintf(
                'https://api.github.com/repos/%s/%s/releases/latest',
                $this->github_username,
                $this->github_repo
            );
            
            $response = wp_remote_get($request_uri, array(
                'timeout' => 10,
                'headers' => array(
                    'Accept' => 'application/vnd.github.v3+json'
                )
            ));
            
            if (is_wp_error($response)) {
                return;
            }
            
            $response_code = wp_remote_retrieve_response_code($response);
            
            if ($response_code === 200) {
                $body = json_decode(wp_remote_retrieve_body($response));
                
                if ($body && isset($body->tag_name)) {
                    $this->github_response = $body;
                    // Cache for 1 hour only
                    set_transient($cache_key, $body, 1 * HOUR_IN_SECONDS);
                }
            }
        }
    }
    
    private function get_download_url() {
        if (empty($this->github_response)) {
            return false;
        }
        
        // Look for a ZIP asset in the release
        if (isset($this->github_response->assets) && !empty($this->github_response->assets)) {
            foreach ($this->github_response->assets as $asset) {
                if (pathinfo($asset->name, PATHINFO_EXTENSION) === 'zip') {
                    return $asset->browser_download_url;
                }
            }
        }
        
        return false;
    }
    
    public function modify_transient($transient) {
        if (!property_exists($transient, 'checked') || empty($transient->checked)) {
            return $transient;
        }
        
        $this->get_repository_info();
        
        if (empty($this->github_response)) {
            return $transient;
        }
        
        $version = ltrim($this->github_response->tag_name, 'v');
        
        // Only show update if new version is greater
        if (version_compare($this->plugin['Version'], $version, '<')) {
            $download_url = $this->get_download_url();
            
            if ($download_url) {
                $plugin = array(
                    'slug' => dirname($this->basename),
                    'plugin' => $this->basename,
                    'new_version' => $version,
                    'url' => $this->plugin['PluginURI'],
                    'package' => $download_url,
                    'tested' => '6.7',
                    'requires_php' => '7.4'
                );
                
                $transient->response[$this->basename] = (object) $plugin;
            }
        }
        
        return $transient;
    }
    
    public function plugin_popup($result, $action, $args) {
        if ($action !== 'plugin_information') {
            return $result;
        }
        
        if (empty($args->slug) || $args->slug !== dirname($this->basename)) {
            return $result;
        }
        
        $this->get_repository_info();
        
        if (empty($this->github_response)) {
            return $result;
        }
        
        $version = ltrim($this->github_response->tag_name, 'v');
        $download_url = $this->get_download_url();
        
        $plugin = array(
            'name' => $this->plugin['Name'],
            'slug' => dirname($this->basename),
            'version' => $version,
            'author' => $this->plugin['AuthorName'],
            'author_profile' => $this->plugin['AuthorURI'],
            'last_updated' => $this->github_response->published_at,
            'homepage' => $this->plugin['PluginURI'],
            'short_description' => $this->plugin['Description'],
            'sections' => array(
                'description' => $this->plugin['Description'],
                'changelog' => $this->parse_changelog($this->github_response->body)
            ),
            'download_link' => $download_url,
            'banners' => array(),
            'requires' => '5.8',
            'tested' => '6.7',
            'requires_php' => '7.4'
        );
        
        return (object) $plugin;
    }
    
    private function parse_changelog($body) {
        if (empty($body)) {
            return 'Nouvelle version disponible.';
        }
        
        // Convert markdown to HTML
        $changelog = wpautop($body);
        return $changelog;
    }
    
    public function after_install($response, $hook_extra, $result) {
        global $wp_filesystem;
        
        $install_directory = plugin_dir_path($this->file);
        
        // Move to correct directory
        $wp_filesystem->move($result['destination'], $install_directory);
        $result['destination'] = $install_directory;
        
        // Reactivate if it was active
        if ($this->active) {
            activate_plugin($this->basename);
        }
        
        return $result;
    }
}
