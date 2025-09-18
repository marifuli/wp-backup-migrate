<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get existing backups
$wp_backup_migrate = new WP_Backup_Migrate();
$existing_backups = $wp_backup_migrate->get_backups();
?>

<div class="wrap wp-backup-migrate-wrap">
    <h1><?php _e('WP Backup & Migrate', 'wp-backup-migrate'); ?></h1>
    <p><?php _e('Create backups and restore your WordPress site with flexible options. No paid restrictions on imports!', 'wp-backup-migrate'); ?></p>

    <div class="wp-backup-migrate-container">
        <!-- Create Backup Section -->
        <div class="wp-backup-migrate-section">
            <h2><?php _e('Create Backup', 'wp-backup-migrate'); ?></h2>
            
            <form id="wp-backup-migrate-form" method="post">
                <?php wp_nonce_field('wp_backup_migrate_nonce', 'wp_backup_migrate_nonce'); ?>
                
                <div class="backup-options">
                    <h3><?php _e('What to include in backup:', 'wp-backup-migrate'); ?></h3>
                    
                    <div class="option-group">
                        <label>
                            <input type="checkbox" name="include_database" value="1" checked>
                            <strong><?php _e('Database', 'wp-backup-migrate'); ?></strong>
                            <span class="description"><?php _e('All posts, pages, comments, settings, users, etc.', 'wp-backup-migrate'); ?></span>
                        </label>
                    </div>

                    <div class="option-group">
                        <label>
                            <input type="checkbox" name="include_themes" value="1" checked>
                            <strong><?php _e('Themes', 'wp-backup-migrate'); ?></strong>
                            <span class="description"><?php _e('All installed themes and their files', 'wp-backup-migrate'); ?></span>
                        </label>
                    </div>

                    <div class="option-group">
                        <label>
                            <input type="checkbox" name="include_plugins" value="1" checked>
                            <strong><?php _e('Plugins', 'wp-backup-migrate'); ?></strong>
                            <span class="description"><?php _e('All installed plugins and their files', 'wp-backup-migrate'); ?></span>
                        </label>
                    </div>

                    <div class="option-group">
                        <label>
                            <input type="checkbox" name="include_uploads" value="1" checked>
                            <strong><?php _e('Media/Uploads', 'wp-backup-migrate'); ?></strong>
                            <span class="description"><?php _e('All uploaded media files, images, documents, etc.', 'wp-backup-migrate'); ?></span>
                        </label>
                    </div>

                    <div class="option-group">
                        <label>
                            <input type="checkbox" name="include_files" value="1" checked>
                            <strong><?php _e('Configuration Files', 'wp-backup-migrate'); ?></strong>
                            <span class="description"><?php _e('wp-config.php, .htaccess and other config files', 'wp-backup-migrate'); ?></span>
                        </label>
                    </div>

                    <div class="option-group">
                        <label>
                            <input type="checkbox" name="include_core" value="0">
                            <strong><?php _e('WordPress Core', 'wp-backup-migrate'); ?></strong>
                            <span class="description"><?php _e('WordPress core files (wp-admin, wp-includes, etc.) - Usually not needed', 'wp-backup-migrate'); ?></span>
                        </label>
                    </div>
                </div>

                <div class="backup-actions">
                    <button type="submit" id="create-backup-btn" class="button button-primary button-hero">
                        <span class="dashicons dashicons-backup"></span>
                        <?php _e('Create Backup', 'wp-backup-migrate'); ?>
                    </button>
                    <div id="backup-progress" class="backup-progress" style="display: none;">
                        <div class="progress-bar">
                            <div class="progress-fill"></div>
                        </div>
                        <p class="progress-text"><?php _e('Creating backup...', 'wp-backup-migrate'); ?></p>
                    </div>
                </div>
            </form>
        </div>

        <!-- Restore Backup Section -->
        <div class="wp-backup-migrate-section">
            <h2><?php _e('Restore Backup', 'wp-backup-migrate'); ?></h2>
            
            <div class="restore-section">
                <h3><?php _e('Upload Backup File', 'wp-backup-migrate'); ?></h3>
                <p><?php _e('Select a backup ZIP file to restore. This will overwrite your current site data!', 'wp-backup-migrate'); ?></p>
                
                <form id="wp-restore-backup-form" method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field('wp_backup_migrate_nonce', 'wp_backup_migrate_restore_nonce'); ?>
                    
                    <div class="upload-area">
                        <input type="file" id="backup-file" name="backup_file" accept=".zip" required>
                        <label for="backup-file" class="upload-label">
                            <span class="dashicons dashicons-upload"></span>
                            <?php _e('Choose Backup File', 'wp-backup-migrate'); ?>
                        </label>
                        <p class="file-info" style="display: none;"></p>
                    </div>

                    <div class="restore-warning">
                        <div class="notice notice-warning">
                            <p><strong><?php _e('Warning:', 'wp-backup-migrate'); ?></strong> <?php _e('Restoring a backup will replace your current website content, files, and database. Make sure you have a current backup before proceeding!', 'wp-backup-migrate'); ?></p>
                        </div>
                        
                        <label class="confirm-restore">
                            <input type="checkbox" id="confirm-restore" required>
                            <?php _e('I understand that this will replace my current website', 'wp-backup-migrate'); ?>
                        </label>
                    </div>

                    <div class="restore-actions">
                        <button type="submit" id="restore-backup-btn" class="button button-secondary button-hero" disabled>
                            <span class="dashicons dashicons-restore"></span>
                            <?php _e('Restore Backup', 'wp-backup-migrate'); ?>
                        </button>
                        <div id="restore-progress" class="backup-progress" style="display: none;">
                            <div class="progress-bar">
                                <div class="progress-fill"></div>
                            </div>
                            <p class="progress-text"><?php _e('Restoring backup...', 'wp-backup-migrate'); ?></p>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Existing Backups Section -->
        <div class="wp-backup-migrate-section">
            <h2><?php _e('Existing Backups', 'wp-backup-migrate'); ?></h2>
            
            <?php if (!empty($existing_backups)): ?>
                <div class="backups-list">
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('Backup Name', 'wp-backup-migrate'); ?></th>
                                <th><?php _e('Date Created', 'wp-backup-migrate'); ?></th>
                                <th><?php _e('File Size', 'wp-backup-migrate'); ?></th>
                                <th><?php _e('Actions', 'wp-backup-migrate'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($existing_backups as $backup): ?>
                                <tr>
                                    <td><strong><?php echo esc_html($backup['name']); ?></strong></td>
                                    <td><?php echo esc_html($backup['date']); ?></td>
                                    <td><?php echo esc_html($backup['size']); ?></td>
                                    <td>
                                        <a href="<?php echo esc_url(WP_CONTENT_URL . '/wp-backup-migrate/' . $backup['name']); ?>" 
                                           class="button button-small" download>
                                            <span class="dashicons dashicons-download"></span>
                                            <?php _e('Download', 'wp-backup-migrate'); ?>
                                        </a>
                                        <button type="button" 
                                                class="button button-small delete-backup" 
                                                data-backup="<?php echo esc_attr($backup['name']); ?>">
                                            <span class="dashicons dashicons-trash"></span>
                                            <?php _e('Delete', 'wp-backup-migrate'); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-backups">
                    <p><?php _e('No backups found. Create your first backup above!', 'wp-backup-migrate'); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Help Section -->
        <div class="wp-backup-migrate-section">
            <h2><?php _e('Help & Information', 'wp-backup-migrate'); ?></h2>
            
            <div class="help-content">
                <div class="help-box">
                    <h4><?php _e('What gets backed up?', 'wp-backup-migrate'); ?></h4>
                    <ul>
                        <li><strong><?php _e('Database:', 'wp-backup-migrate'); ?></strong> <?php _e('All your content, settings, users, and configurations', 'wp-backup-migrate'); ?></li>
                        <li><strong><?php _e('Themes:', 'wp-backup-migrate'); ?></strong> <?php _e('All theme files and customizations', 'wp-backup-migrate'); ?></li>
                        <li><strong><?php _e('Plugins:', 'wp-backup-migrate'); ?></strong> <?php _e('All plugin files and their data', 'wp-backup-migrate'); ?></li>
                        <li><strong><?php _e('Media:', 'wp-backup-migrate'); ?></strong> <?php _e('All uploaded images, documents, and media files', 'wp-backup-migrate'); ?></li>
                        <li><strong><?php _e('Configuration:', 'wp-backup-migrate'); ?></strong> <?php _e('wp-config.php, .htaccess, and other config files', 'wp-backup-migrate'); ?></li>
                    </ul>
                </div>

                <div class="help-box">
                    <h4><?php _e('Migration Tips', 'wp-backup-migrate'); ?></h4>
                    <ul>
                        <li><?php _e('Always test the backup on a staging site first', 'wp-backup-migrate'); ?></li>
                        <li><?php _e('Update URLs in the database after migration to a new domain', 'wp-backup-migrate'); ?></li>
                        <li><?php _e('Check file permissions after restoration', 'wp-backup-migrate'); ?></li>
                        <li><?php _e('Clear any caching after migration', 'wp-backup-migrate'); ?></li>
                    </ul>
                </div>

                <div class="help-box">
                    <h4><?php _e('System Requirements', 'wp-backup-migrate'); ?></h4>
                    <ul>
                        <li><?php _e('PHP ZipArchive extension (for creating ZIP files)', 'wp-backup-migrate'); ?></li>
                        <li><?php _e('Sufficient disk space for backup files', 'wp-backup-migrate'); ?></li>
                        <li><?php _e('Adequate PHP memory limit and execution time', 'wp-backup-migrate'); ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Messages -->
    <div id="wp-backup-migrate-messages"></div>
</div>