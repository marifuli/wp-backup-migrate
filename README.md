# WP Backup & Migrate

A simple, free WordPress backup and migration plugin with no paid restrictions on imports. Create flexible backups and restore them easily without any limitations.

## Features

✅ **Completely Free** - No paid restrictions on backup imports/restores  
✅ **Flexible Backup Options** - Choose what to include in your backups  
✅ **Database Backup** - Complete MySQL database backup  
✅ **File Backup** - Themes, plugins, uploads, configuration files  
✅ **WordPress Core Backup** - Optional WordPress core files backup  
✅ **Easy Restore** - Simple drag-and-drop or file upload restore  
✅ **Security First** - Nonce verification and user capability checks  
✅ **Modern UI** - Clean, responsive admin interface  
✅ **Progress Indicators** - Real-time backup/restore progress  
✅ **Backup Management** - View, download, and delete existing backups  

## Installation

1. Upload the `wp-backup-migrate` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to **Tools > Backup & Migrate** to start using the plugin

## Usage

### Creating a Backup

1. Navigate to **Tools > Backup & Migrate**
2. In the "Create Backup" section, select what you want to include:
   - **Database** - All posts, pages, comments, settings, users, etc.
   - **Themes** - All installed themes and their files
   - **Plugins** - All installed plugins and their files  
   - **Media/Uploads** - All uploaded media files, images, documents, etc.
   - **Configuration Files** - wp-config.php, .htaccess and other config files
   - **WordPress Core** - WordPress core files (usually not needed)
3. Click "Create Backup"
4. Wait for the backup to complete
5. Download the backup ZIP file when ready

### Restoring a Backup

1. Navigate to **Tools > Backup & Migrate**
2. In the "Restore Backup" section, click "Choose Backup File"
3. Select your backup ZIP file
4. Check the confirmation checkbox (this will replace your current site!)
5. Click "Restore Backup"
6. Wait for the restore process to complete

**⚠️ Warning:** Restoring a backup will replace your current website content, files, and database. Always create a current backup before restoring!

## What Gets Backed Up?

### Database
- All WordPress tables
- Posts, pages, comments
- User accounts and roles
- Settings and options
- Custom post types
- Plugin data

### Files
- **Themes**: All theme files and customizations
- **Plugins**: All plugin files and configurations
- **Media**: Images, videos, documents in wp-content/uploads
- **Configuration**: wp-config.php, .htaccess files
- **Core** (optional): WordPress core files (wp-admin, wp-includes, etc.)

## System Requirements

- WordPress 4.0 or higher
- PHP 7.0 or higher
- PHP ZipArchive extension
- Sufficient disk space for backup files
- Adequate PHP memory limit and execution time

## File Structure

```
wp-backup-migrate/
├── wp-backup-migrate.php      # Main plugin file
├── includes/
│   └── admin-page.php         # Admin interface
├── assets/
│   ├── admin.css              # Stylesheet
│   └── admin.js               # JavaScript functionality
├── languages/                 # Translation files (future)
└── README.md                  # This file
```

## Backup Storage

Backups are stored in `/wp-content/wp-backup-migrate/` directory with the following security measures:
- `.htaccess` file prevents direct access
- `index.php` prevents directory listing
- Backup files are named with timestamps for easy identification

## Migration Tips

1. **Test First**: Always test backups on a staging site before using on production
2. **URL Updates**: After migrating to a new domain, you may need to update URLs in the database
3. **File Permissions**: Check file permissions after restoration
4. **Clear Cache**: Clear any caching plugins after migration
5. **SSL Settings**: Update SSL settings if moving between HTTP/HTTPS

## Troubleshooting

### Common Issues

**Backup Creation Fails**
- Check PHP memory limit (increase to 512M or higher)
- Increase PHP execution time (300+ seconds)
- Ensure sufficient disk space
- Check file permissions

**Restore Fails**
- Verify the backup ZIP file is not corrupted
- Check available disk space
- Ensure proper file permissions
- Increase PHP limits if needed

**Large Site Issues**
- For large sites, consider excluding WordPress core files
- Break down backups by selecting fewer options
- Contact your hosting provider about resource limits

### Error Messages

- **"ZipArchive class not found"**: Install PHP ZIP extension
- **"Insufficient permissions"**: Check user capabilities and file permissions
- **"Timeout"**: Increase PHP execution time and memory limits

## Security

- All AJAX requests are protected with nonce verification
- User capability checks ensure only administrators can create/restore backups
- Backup directory is protected from direct web access
- File validation prevents malicious uploads

## Contributing

This plugin is open source. Feel free to contribute improvements, bug fixes, or translations.

## License

GPL v2 or later - https://www.gnu.org/licenses/gpl-2.0.html

## Support

For issues and questions:
1. Check the troubleshooting section above
2. Review WordPress debug logs
3. Contact your hosting provider for server-related issues

## Changelog

### Version 1.0.0
- Initial release
- Complete backup and restore functionality  
- Modern admin interface
- Security measures implemented
- Flexible backup options
- Progress indicators
- Backup management features

---

**Made with ❤️ for the WordPress community**

*No paid restrictions, no premium features locked behind paywalls. Just a simple, effective backup solution.*