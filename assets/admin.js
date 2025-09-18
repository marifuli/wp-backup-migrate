/**
 * WP Backup & Migrate Admin JavaScript
 */
(function($) {
    'use strict';

    let isProcessing = false;

    $(document).ready(function() {
        initBackupForm();
        initRestoreForm();
        initFileUpload();
        initDeleteBackup();
        initConfirmRestore();
    });

    /**
     * Initialize backup form
     */
    function initBackupForm() {
        $('#wp-backup-migrate-form').on('submit', function(e) {
            e.preventDefault();
            
            if (isProcessing) {
                return false;
            }

            createBackup();
        });
    }

    /**
     * Initialize restore form
     */
    function initRestoreForm() {
        $('#wp-restore-backup-form').on('submit', function(e) {
            e.preventDefault();
            
            if (isProcessing) {
                return false;
            }

            if (!$('#confirm-restore').is(':checked')) {
                showMessage('Please confirm that you understand the restore process will replace your current website.', 'error');
                return false;
            }

            restoreBackup();
        });
    }

    /**
     * Initialize file upload handling
     */
    function initFileUpload() {
        $('#backup-file').on('change', function() {
            const file = this.files[0];
            const $fileInfo = $('.file-info');
            
            if (file) {
                if (!file.name.toLowerCase().endsWith('.zip')) {
                    showMessage('Please select a ZIP file.', 'error');
                    this.value = '';
                    $fileInfo.hide();
                    return;
                }

                const fileSize = formatFileSize(file.size);
                $fileInfo.html(`<strong>Selected:</strong> ${file.name} (${fileSize})`).show();
            } else {
                $fileInfo.hide();
            }
        });
    }

    /**
     * Initialize delete backup functionality
     */
    function initDeleteBackup() {
        $('.delete-backup').on('click', function(e) {
            e.preventDefault();
            
            const backupName = $(this).data('backup');
            const $row = $(this).closest('tr');
            
            if (confirm('Are you sure you want to delete this backup? This action cannot be undone.')) {
                deleteBackup(backupName, $row);
            }
        });
    }

    /**
     * Initialize restore confirmation
     */
    function initConfirmRestore() {
        $('#confirm-restore').on('change', function() {
            const $restoreBtn = $('#restore-backup-btn');
            const hasFile = $('#backup-file')[0].files.length > 0;
            
            if ($(this).is(':checked') && hasFile) {
                $restoreBtn.prop('disabled', false).removeClass('button-secondary').addClass('button-primary');
            } else {
                $restoreBtn.prop('disabled', true).removeClass('button-primary').addClass('button-secondary');
            }
        });

        $('#backup-file').on('change', function() {
            const $restoreBtn = $('#restore-backup-btn');
            const isConfirmed = $('#confirm-restore').is(':checked');
            const hasFile = this.files.length > 0;
            
            if (isConfirmed && hasFile) {
                $restoreBtn.prop('disabled', false).removeClass('button-secondary').addClass('button-primary');
            } else {
                $restoreBtn.prop('disabled', true).removeClass('button-primary').addClass('button-secondary');
            }
        });
    }

    /**
     * Create backup
     */
    function createBackup() {
        isProcessing = true;
        const $form = $('#wp-backup-migrate-form');
        const $button = $('#create-backup-btn');
        const $progress = $('#backup-progress');
        const $progressFill = $progress.find('.progress-fill');
        const $progressText = $progress.find('.progress-text');

        // Show loading state
        $form.addClass('loading');
        $button.prop('disabled', true);
        $progress.show();
        $progressText.text(wpBackupMigrate.strings.creating_backup);

        // Animate progress bar
        animateProgressBar($progressFill);

        // Prepare form data
        const formData = new FormData();
        formData.append('action', 'wp_backup_migrate_create_backup');
        formData.append('nonce', wpBackupMigrate.nonce);
        
        // Add backup options
        $form.find('input[type="checkbox"]:checked').each(function() {
            formData.append($(this).attr('name'), '1');
        });

        // Make AJAX request
        $.ajax({
            url: wpBackupMigrate.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            timeout: 300000, // 5 minutes
            success: function(response) {
                if (response.success) {
                    $progressText.text(wpBackupMigrate.strings.backup_created);
                    showMessage(`Backup created successfully! File: ${response.data.file} (${response.data.size})`, 'success');
                    
                    // Reload page after short delay to show new backup
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showMessage(response.data.message || wpBackupMigrate.strings.backup_failed, 'error');
                }
            },
            error: function(xhr, status, error) {
                let message = wpBackupMigrate.strings.backup_failed;
                
                if (status === 'timeout') {
                    message += ' The backup process timed out. Please try again with fewer options selected.';
                } else if (xhr.responseText) {
                    try {
                        const errorResponse = JSON.parse(xhr.responseText);
                        message += ' ' + (errorResponse.data?.message || error);
                    } catch (e) {
                        message += ' ' + error;
                    }
                }
                
                showMessage(message, 'error');
            },
            complete: function() {
                // Reset form state
                isProcessing = false;
                $form.removeClass('loading');
                $button.prop('disabled', false);
                $progress.hide();
                $progressFill.css('width', '0%');
            }
        });
    }

    /**
     * Restore backup
     */
    function restoreBackup() {
        isProcessing = true;
        const $form = $('#wp-restore-backup-form');
        const $button = $('#restore-backup-btn');
        const $progress = $('#restore-progress');
        const $progressFill = $progress.find('.progress-fill');
        const $progressText = $progress.find('.progress-text');
        const fileInput = $('#backup-file')[0];

        if (!fileInput.files[0]) {
            showMessage('Please select a backup file.', 'error');
            isProcessing = false;
            return;
        }

        // Show loading state
        $form.addClass('loading');
        $button.prop('disabled', true);
        $progress.show();
        $progressText.text(wpBackupMigrate.strings.restoring_backup);

        // Animate progress bar
        animateProgressBar($progressFill);

        // Prepare form data
        const formData = new FormData();
        formData.append('action', 'wp_backup_migrate_restore_backup');
        formData.append('nonce', wpBackupMigrate.nonce);
        formData.append('backup_file', fileInput.files[0]);

        // Make AJAX request
        $.ajax({
            url: wpBackupMigrate.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            timeout: 600000, // 10 minutes
            success: function(response) {
                if (response.success) {
                    $progressText.text(wpBackupMigrate.strings.backup_restored);
                    showMessage('Backup restored successfully! Your site will reload shortly.', 'success');
                    
                    // Reload page after delay
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    showMessage(response.data.message || wpBackupMigrate.strings.restore_failed, 'error');
                }
            },
            error: function(xhr, status, error) {
                let message = wpBackupMigrate.strings.restore_failed;
                
                if (status === 'timeout') {
                    message += ' The restore process timed out. Please try again or contact your hosting provider.';
                } else if (xhr.responseText) {
                    try {
                        const errorResponse = JSON.parse(xhr.responseText);
                        message += ' ' + (errorResponse.data?.message || error);
                    } catch (e) {
                        message += ' ' + error;
                    }
                }
                
                showMessage(message, 'error');
            },
            complete: function() {
                // Reset form state
                isProcessing = false;
                $form.removeClass('loading');
                $button.prop('disabled', true).removeClass('button-primary').addClass('button-secondary');
                $progress.hide();
                $progressFill.css('width', '0%');
                $('#confirm-restore').prop('checked', false);
            }
        });
    }

    /**
     * Delete backup
     */
    function deleteBackup(backupName, $row) {
        $.ajax({
            url: wpBackupMigrate.ajaxurl,
            type: 'POST',
            data: {
                action: 'wp_backup_migrate_delete_backup',
                nonce: wpBackupMigrate.nonce,
                backup_name: backupName
            },
            success: function(response) {
                if (response.success) {
                    $row.fadeOut(300, function() {
                        $(this).remove();
                        
                        // Check if table is now empty
                        if ($('.backups-list tbody tr').length === 0) {
                            $('.backups-list').replaceWith('<div class="no-backups"><p>No backups found. Create your first backup above!</p></div>');
                        }
                    });
                    showMessage('Backup deleted successfully.', 'success');
                } else {
                    showMessage(response.data?.message || 'Failed to delete backup.', 'error');
                }
            },
            error: function() {
                showMessage('Failed to delete backup. Please try again.', 'error');
            }
        });
    }

    /**
     * Animate progress bar
     */
    function animateProgressBar($progressFill) {
        let width = 0;
        const interval = setInterval(function() {
            width += Math.random() * 15;
            if (width > 90) {
                width = 90;
                clearInterval(interval);
            }
            $progressFill.css('width', width + '%');
        }, 500);
        
        return interval;
    }

    /**
     * Show message to user
     */
    function showMessage(message, type = 'info') {
        const messageId = 'message-' + Date.now();
        const $message = $(`
            <div id="${messageId}" class="wp-backup-message ${type}">
                <p>${message}</p>
                <button type="button" class="close-message" onclick="$(this).closest('.wp-backup-message').fadeOut(300)">&times;</button>
            </div>
        `);

        $('#wp-backup-migrate-messages').append($message);

        // Auto-remove after 8 seconds
        setTimeout(function() {
            $message.fadeOut(300, function() {
                $(this).remove();
            });
        }, 8000);

        // Scroll to top to ensure message is visible
        $('html, body').animate({
            scrollTop: 0
        }, 300);
    }

    /**
     * Format file size
     */
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    /**
     * Handle page unload during processing
     */
    $(window).on('beforeunload', function(e) {
        if (isProcessing) {
            const message = 'A backup or restore operation is in progress. Are you sure you want to leave?';
            e.returnValue = message;
            return message;
        }
    });

    /**
     * Add keyboard shortcuts
     */
    $(document).on('keydown', function(e) {
        // Ctrl/Cmd + B for backup
        if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
            e.preventDefault();
            if (!isProcessing) {
                $('#create-backup-btn').click();
            }
        }
        
        // Escape to close messages
        if (e.key === 'Escape') {
            $('.wp-backup-message').fadeOut(300);
        }
    });

    /**
     * Handle drag and drop for backup files
     */
    $('.upload-area').on({
        'dragover dragenter': function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('drag-over');
        },
        'dragleave': function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('drag-over');
        },
        'drop': function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('drag-over');
            
            const files = e.originalEvent.dataTransfer.files;
            if (files.length > 0) {
                const file = files[0];
                if (file.name.toLowerCase().endsWith('.zip')) {
                    $('#backup-file')[0].files = files;
                    $('#backup-file').trigger('change');
                } else {
                    showMessage('Please drop a ZIP file.', 'error');
                }
            }
        }
    });

})(jQuery);