<?php
/**
 * Plugin Name: WP Backup & Migrate
 * Plugin URI: https://github.com/marifuli/wp-backup-migrate
 * Description: A simple, free WordPress backup and migration plugin with flexible options and no paid restrictions on imports.
 * Version: 1.0.1
 * Author: Md Ariful Islam
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-backup-migrate
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WP_BACKUP_MIGRATE_VERSION', '1.0.0');
define('WP_BACKUP_MIGRATE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WP_BACKUP_MIGRATE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WP_BACKUP_MIGRATE_PLUGIN_FILE', __FILE__);

/**
 * Main WP Backup & Migrate Class
 */
class WP_Backup_Migrate {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
        add_action('wp_ajax_wp_backup_migrate_create_backup', array($this, 'ajax_create_backup'));
        add_action('wp_ajax_wp_backup_migrate_restore_backup', array($this, 'ajax_restore_backup'));
        add_action('wp_ajax_wp_backup_migrate_delete_backup', array($this, 'ajax_delete_backup'));
        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for internationalization
        load_plugin_textdomain('wp-backup-migrate', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Create backup directory
        $this->create_backup_directory();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up if needed
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_management_page(
            __('WP Backup & Migrate', 'wp-backup-migrate'),
            __('Backup & Migrate', 'wp-backup-migrate'),
            'manage_options',
            'wp-backup-migrate',
            array($this, 'admin_page')
        );
    }

    /**
     * Load admin scripts and styles
     */
    public function admin_scripts($hook) {
        if ('tools_page_wp-backup-migrate' !== $hook) {
            return;
        }

        wp_enqueue_script(
            'wp-backup-migrate-admin',
            WP_BACKUP_MIGRATE_PLUGIN_URL . 'assets/admin.js',
            array('jquery'),
            WP_BACKUP_MIGRATE_VERSION,
            true
        );

        wp_enqueue_style(
            'wp-backup-migrate-admin',
            WP_BACKUP_MIGRATE_PLUGIN_URL . 'assets/admin.css',
            array(),
            WP_BACKUP_MIGRATE_VERSION
        );

        wp_localize_script('wp-backup-migrate-admin', 'wpBackupMigrate', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wp_backup_migrate_nonce'),
            'strings' => array(
                'creating_backup' => __('Creating backup...', 'wp-backup-migrate'),
                'backup_created' => __('Backup created successfully!', 'wp-backup-migrate'),
                'backup_failed' => __('Backup creation failed.', 'wp-backup-migrate'),
                'restoring_backup' => __('Restoring backup...', 'wp-backup-migrate'),
                'backup_restored' => __('Backup restored successfully!', 'wp-backup-migrate'),
                'restore_failed' => __('Backup restore failed.', 'wp-backup-migrate'),
            )
        ));
    }

    /**
     * Admin page content
     */
    public function admin_page() {
        include_once WP_BACKUP_MIGRATE_PLUGIN_DIR . 'includes/admin-page.php';
    }

    /**
     * Create backup directory
     */
    private function create_backup_directory() {
        $backup_dir = WP_CONTENT_DIR . '/wp-backup-migrate';
        if (!file_exists($backup_dir)) {
            wp_mkdir_p($backup_dir);
            
            // Create .htaccess to protect backups
            $htaccess_content = ""; // "Order deny,allow\nDeny from all";
            file_put_contents($backup_dir . '/.htaccess', $htaccess_content);
            
            // Create index.php to prevent directory listing
            file_put_contents($backup_dir . '/index.php', '<?php // Silence is golden');
        }
    }

    /**
     * AJAX handler for creating backup
     */
    public function ajax_create_backup() {
        check_ajax_referer('wp_backup_migrate_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'wp-backup-migrate'));
        }

        $backup_options = array(
            'files' => isset($_POST['include_files']) && $_POST['include_files'] === '1',
            'database' => isset($_POST['include_database']) && $_POST['include_database'] === '1',
            'themes' => isset($_POST['include_themes']) && $_POST['include_themes'] === '1',
            'plugins' => isset($_POST['include_plugins']) && $_POST['include_plugins'] === '1',
            'core' => isset($_POST['include_core']) && $_POST['include_core'] === '1',
            'uploads' => isset($_POST['include_uploads']) && $_POST['include_uploads'] === '1',
        );

        $result = $this->create_backup($backup_options);

        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    /**
     * AJAX handler for restoring backup
     */
    public function ajax_restore_backup() {
        check_ajax_referer('wp_backup_migrate_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'wp-backup-migrate'));
        }

        if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(array('message' => __('Please select a valid backup file.', 'wp-backup-migrate')));
        }

        $result = $this->restore_backup($_FILES['backup_file']);

        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    /**
     * AJAX handler for deleting backup
     */
    public function ajax_delete_backup() {
        check_ajax_referer('wp_backup_migrate_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'wp-backup-migrate'));
        }

        if (!isset($_POST['backup_name'])) {
            wp_send_json_error(array('message' => __('Backup name not provided.', 'wp-backup-migrate')));
        }

        $backup_name = sanitize_file_name($_POST['backup_name']);
        $backup_file = WP_CONTENT_DIR . '/wp-backup-migrate/' . $backup_name;

        if (!file_exists($backup_file) || !preg_match('/^wp-backup-\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}-[a-zA-Z0-9]{32}\.zip$/', $backup_name)) {
            wp_send_json_error(array('message' => __('Invalid backup file.', 'wp-backup-migrate')));
        }

        if (unlink($backup_file)) {
            wp_send_json_success(array('message' => __('Backup deleted successfully.', 'wp-backup-migrate')));
        } else {
            wp_send_json_error(array('message' => __('Failed to delete backup file.', 'wp-backup-migrate')));
        }
    }

    /**
     * Create backup
     */
    private function create_backup($options) {
        try {
            $backup_dir = WP_CONTENT_DIR . '/wp-backup-migrate';
            $timestamp = date('Y-m-d_H-i-s');
            $random_string = $this->generate_random_string(32);
            $backup_name = 'wp-backup-' . $timestamp . '-' . $random_string;
            $temp_dir = $backup_dir . '/' . $backup_name;
            
            // Create temporary directory
            wp_mkdir_p($temp_dir);
            
            $backup_info = array(
                'timestamp' => $timestamp,
                'site_url' => home_url(),
                'wp_version' => get_bloginfo('version'),
                'php_version' => PHP_VERSION,
                'mysql_version' => $this->get_mysql_version(),
                'options' => $options
            );

            // Save backup info
            file_put_contents($temp_dir . '/backup-info.json', json_encode($backup_info, JSON_PRETTY_PRINT));

            // Database backup
            if ($options['database']) {
                $this->backup_database($temp_dir);
            }

            // Files backup
            if ($options['files'] || $options['themes'] || $options['plugins'] || $options['uploads']) {
                $this->backup_files($temp_dir, $options);
            }

            // WordPress core backup
            if ($options['core']) {
                $this->backup_core($temp_dir);
            }

            // Create ZIP archive
            $zip_file = $backup_dir . '/' . $backup_name . '.zip';
            $this->create_zip($temp_dir, $zip_file);

            // Clean up temporary directory
            $this->delete_directory($temp_dir);

            return array(
                'success' => true,
                'message' => __('Backup created successfully!', 'wp-backup-migrate'),
                'file' => $backup_name . '.zip',
                'size' => $this->format_bytes(filesize($zip_file))
            );

        } catch (Exception $e) {
            return array(
                'success' => false,
                'message' => __('Backup creation failed: ', 'wp-backup-migrate') . $e->getMessage()
            );
        }
    }

    /**
     * Restore backup
     */
    private function restore_backup($file) {
        try {
            $backup_dir = WP_CONTENT_DIR . '/wp-backup-migrate';
            $temp_dir = $backup_dir . '/restore_' . time();
            
            // Create temporary directory
            wp_mkdir_p($temp_dir);
            
            // Move uploaded file
            $zip_file = $temp_dir . '/backup.zip';
            move_uploaded_file($file['tmp_name'], $zip_file);
            
            // Extract ZIP
            $extract_dir = $temp_dir . '/extracted';
            $this->extract_zip($zip_file, $extract_dir);
            
            // Read backup info
            $backup_info_file = $extract_dir . '/backup-info.json';
            if (!file_exists($backup_info_file)) {
                throw new Exception(__('Invalid backup file format.', 'wp-backup-migrate'));
            }
            
            $backup_info = json_decode(file_get_contents($backup_info_file), true);
            
            // Restore database
            if (file_exists($extract_dir . '/database.sql')) {
                $this->restore_database($extract_dir . '/database.sql');
            }
            
            // Restore files
            $this->restore_files($extract_dir, $backup_info['options']);
            
            // Clean up
            $this->delete_directory($temp_dir);
            
            return array(
                'success' => true,
                'message' => __('Backup restored successfully!', 'wp-backup-migrate')
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'message' => __('Backup restore failed: ', 'wp-backup-migrate') . $e->getMessage()
            );
        }
    }

    /**
     * Backup database
     */
    private function backup_database($backup_dir) {
        global $wpdb;
        
        $sql_file = $backup_dir . '/database.sql';
        $handle = fopen($sql_file, 'w');
        
        if (!$handle) {
            throw new Exception(__('Could not create database backup file.', 'wp-backup-migrate'));
        }
        
        // Get all tables
        $tables = $wpdb->get_results('SHOW TABLES', ARRAY_N);
        
        foreach ($tables as $table) {
            $table_name = $table[0];
            
            // Table structure
            $create_table = $wpdb->get_row("SHOW CREATE TABLE `$table_name`", ARRAY_N);
            fwrite($handle, "DROP TABLE IF EXISTS `$table_name`;\n");
            fwrite($handle, $create_table[1] . ";\n\n");
            
            // Table data
            $rows = $wpdb->get_results("SELECT * FROM `$table_name`", ARRAY_A);
            
            if (!empty($rows)) {
                $columns = array_keys($rows[0]);
                $columns_str = '`' . implode('`, `', $columns) . '`';
                
                foreach ($rows as $row) {
                    $values = array();
                    foreach ($row as $value) {
                        $values[] = is_null($value) ? 'NULL' : "'" . $wpdb->_real_escape($value) . "'";
                    }
                    $values_str = implode(', ', $values);
                    fwrite($handle, "INSERT INTO `$table_name` ($columns_str) VALUES ($values_str);\n");
                }
                fwrite($handle, "\n");
            }
        }
        
        fclose($handle);
    }

    /**
     * Backup files
     */
    private function backup_files($backup_dir, $options) {
        $files_dir = $backup_dir . '/files';
        wp_mkdir_p($files_dir);
        
        if ($options['themes']) {
            $this->copy_directory(WP_CONTENT_DIR . '/themes', $files_dir . '/themes');
        }
        
        if ($options['plugins']) {
            $this->copy_directory(WP_CONTENT_DIR . '/plugins', $files_dir . '/plugins');
        }
        
        if ($options['uploads']) {
            $this->copy_directory(WP_CONTENT_DIR . '/uploads', $files_dir . '/uploads');
        }
        
        if ($options['files']) {
            // Copy wp-config.php
            if (file_exists(ABSPATH . 'wp-config.php')) {
                copy(ABSPATH . 'wp-config.php', $files_dir . '/wp-config.php');
            }
            
            // Copy .htaccess
            if (file_exists(ABSPATH . '.htaccess')) {
                copy(ABSPATH . '.htaccess', $files_dir . '/.htaccess');
            }
        }
    }

    /**
     * Backup WordPress core
     */
    private function backup_core($backup_dir) {
        $core_dir = $backup_dir . '/wp-core';
        wp_mkdir_p($core_dir);
        
        // Copy core WordPress files (excluding wp-content)
        $core_files = array('wp-admin', 'wp-includes');
        
        foreach ($core_files as $file) {
            if (is_dir(ABSPATH . $file)) {
                $this->copy_directory(ABSPATH . $file, $core_dir . '/' . $file);
            }
        }
        
        // Copy root files
        $root_files = glob(ABSPATH . '*.php');
        foreach ($root_files as $file) {
            if (basename($file) !== 'wp-config.php') {
                copy($file, $core_dir . '/' . basename($file));
            }
        }
    }

    /**
     * Restore database
     */
    private function restore_database($sql_file) {
        global $wpdb;
        
        $sql = file_get_contents($sql_file);
        
        // Split SQL into individual queries
        $queries = explode(";\n", $sql);
        
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query)) {
                $wpdb->query($query);
            }
        }
    }

    /**
     * Restore files
     */
    private function restore_files($extract_dir, $options) {
        $files_dir = $extract_dir . '/files';
        
        if (!is_dir($files_dir)) {
            return;
        }
        
        if ($options['themes'] && is_dir($files_dir . '/themes')) {
            $this->copy_directory($files_dir . '/themes', WP_CONTENT_DIR . '/themes');
        }
        
        if ($options['plugins'] && is_dir($files_dir . '/plugins')) {
            $this->copy_directory($files_dir . '/plugins', WP_CONTENT_DIR . '/plugins');
        }
        
        if ($options['uploads'] && is_dir($files_dir . '/uploads')) {
            $this->copy_directory($files_dir . '/uploads', WP_CONTENT_DIR . '/uploads');
        }
        
        if ($options['files']) {
            if (file_exists($files_dir . '/wp-config.php')) {
                copy($files_dir . '/wp-config.php', ABSPATH . 'wp-config.php');
            }
            
            if (file_exists($files_dir . '/.htaccess')) {
                copy($files_dir . '/.htaccess', ABSPATH . '.htaccess');
            }
        }
        
        // Restore WordPress core if included
        if ($options['core'] && is_dir($extract_dir . '/wp-core')) {
            $this->copy_directory($extract_dir . '/wp-core', ABSPATH);
        }
    }

    /**
     * Copy directory recursively
     */
    private function copy_directory($src, $dst) {
        if (!is_dir($src)) {
            return;
        }
        
        wp_mkdir_p($dst);
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $item) {
            $dest_path = $dst . DIRECTORY_SEPARATOR . $iterator->getSubPathName();
            
            if ($item->isDir()) {
                wp_mkdir_p($dest_path);
            } else {
                copy($item, $dest_path);
            }
        }
    }

    /**
     * Delete directory recursively
     */
    private function delete_directory($dir) {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), array('.', '..'));
        
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            is_dir($path) ? $this->delete_directory($path) : unlink($path);
        }
        
        rmdir($dir);
    }

    /**
     * Create ZIP archive
     */
    private function create_zip($source, $destination) {
        if (!class_exists('ZipArchive')) {
            throw new Exception(__('ZipArchive class not found. Please install ZIP extension.', 'wp-backup-migrate'));
        }
        
        $zip = new ZipArchive();
        if ($zip->open($destination, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            throw new Exception(__('Cannot create ZIP file.', 'wp-backup-migrate'));
        }
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $file) {
            if ($file->isDir()) {
                $zip->addEmptyDir(str_replace($source . '/', '', $file . '/'));
            } elseif ($file->isFile()) {
                $zip->addFile($file, str_replace($source . '/', '', $file));
            }
        }
        
        $zip->close();
    }

    /**
     * Extract ZIP archive
     */
    private function extract_zip($zip_file, $destination) {
        if (!class_exists('ZipArchive')) {
            throw new Exception(__('ZipArchive class not found. Please install ZIP extension.', 'wp-backup-migrate'));
        }
        
        $zip = new ZipArchive();
        if ($zip->open($zip_file) !== TRUE) {
            throw new Exception(__('Cannot open ZIP file.', 'wp-backup-migrate'));
        }
        
        wp_mkdir_p($destination);
        $zip->extractTo($destination);
        $zip->close();
    }

    /**
     * Get MySQL version
     */
    private function get_mysql_version() {
        global $wpdb;
        return $wpdb->get_var('SELECT VERSION()');
    }

    /**
     * Format bytes to human readable format
     */
    private function format_bytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }

    /**
     * Get existing backups
     */
    public function get_backups() {
        $backup_dir = WP_CONTENT_DIR . '/wp-backup-migrate';
        $backups = array();
        
        if (!is_dir($backup_dir)) {
            return $backups;
        }
        
        $files = glob($backup_dir . '/*.zip');
        
        foreach ($files as $file) {
            $backups[] = array(
                'name' => basename($file),
                'path' => $file,
                'size' => $this->format_bytes(filesize($file)),
                'date' => date('Y-m-d H:i:s', filemtime($file))
            );
        }
        
        // Sort by date (newest first)
        usort($backups, function($a, $b) {
            return filemtime($b['path']) - filemtime($a['path']);
        });
        
        return $backups;
    }

    /**
     * Generate a cryptographically secure random string
     */
    private function generate_random_string($length = 32) {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $random_string = '';
        
        // Try to use cryptographically secure random methods
        if (function_exists('random_bytes')) {
            // PHP 7+ cryptographically secure
            try {
                $random_bytes = random_bytes($length);
                for ($i = 0; $i < $length; $i++) {
                    $random_string .= $characters[ord($random_bytes[$i]) % strlen($characters)];
                }
                return $random_string;
            } catch (Exception $e) {
                // Fall through to other methods
            }
        }
        
        if (function_exists('openssl_random_pseudo_bytes')) {
            // OpenSSL method
            $random_bytes = openssl_random_pseudo_bytes($length);
            for ($i = 0; $i < $length; $i++) {
                $random_string .= $characters[ord($random_bytes[$i]) % strlen($characters)];
            }
            return $random_string;
        }
        
        // Fallback to WordPress wp_rand or mt_rand
        if (function_exists('wp_rand')) {
            for ($i = 0; $i < $length; $i++) {
                $random_string .= $characters[wp_rand(0, strlen($characters) - 1)];
            }
        } else {
            // Final fallback
            for ($i = 0; $i < $length; $i++) {
                $random_string .= $characters[mt_rand(0, strlen($characters) - 1)];
            }
        }
        
        return $random_string;
    }
}

// Initialize the plugin
new WP_Backup_Migrate();