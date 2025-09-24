// Investor Admin JavaScript - assets/investor-admin.js

jQuery(document).ready(function($) {
    'use strict';

    const InvestorAdmin = {
        init: function() {
            this.bindEvents();
            this.initTooltips();
            this.initStatusColors();
        },

        bindEvents: function() {
            $('.btn-update-status').on('click', this.updateStatus.bind(this));
            $('.status-select').on('change', this.onStatusChange.bind(this));
            $(document).on('click', '.remove-status', this.removeStatusField);
            $('#add-status').on('click', this.addStatusField);
            
            // Auto-save notes on blur
            $('.admin-notes').on('blur', this.autoSaveNotes.bind(this));
            
            // Keyboard shortcuts
            $(document).on('keydown', this.handleKeyboardShortcuts.bind(this));
        },

        updateStatus: function(e) {
            e.preventDefault();
            
            const $button = $(e.target);
            const postId = $button.data('post-id');
            const $statusSelect = $('#investment-status');
            const $notesField = $('#admin-notes');
            const $messageContainer = $('.update-status-message');
            
            const newStatus = $statusSelect.val();
            const notes = $notesField.val().trim();
            
            if (!newStatus) {
                this.showMessage($messageContainer, 'Please select a status.', 'error');
                return;
            }
            
            // Show loading state
            $button.addClass('loading').prop('disabled', true);
            $messageContainer.removeClass('success error').hide();
            
            $.ajax({
                url: investor_admin_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'update_investment_status',
                    nonce: investor_admin_ajax.nonce,
                    post_id: postId,
                    status: newStatus,
                    notes: notes
                },
                success: (response) => {
                    if (response.success) {
                        this.showMessage($messageContainer, 'Status updated successfully!', 'success');
                        this.updateStatusBadge(newStatus);
                        this.updatePostTitle(postId, newStatus);
                        
                        // Update last modified time
                        this.updateLastModified();
                        
                        // Trigger custom event
                        $(document).trigger('investor:status-updated', {
                            postId: postId,
                            status: newStatus,
                            notes: notes
                        });
                        
                    } else {
                        this.showMessage($messageContainer, response.data?.message || 'Failed to update status.', 'error');
                    }
                },
                error: (xhr, status, error) => {
                    console.error('AJAX Error:', error);
                    this.showMessage($messageContainer, 'Network error. Please try again.', 'error');
                },
                complete: () => {
                    $button.removeClass('loading').prop('disabled', false);
                    
                    // Hide message after 5 seconds
                    setTimeout(() => {
                        $messageContainer.fadeOut();
                    }, 5000);
                }
            });
        },

        onStatusChange: function(e) {
            const $select = $(e.target);
            const newStatus = $select.val();
            
            // Update visual indicator
            $select.removeClass().addClass('status-select').addClass('status-' + newStatus);
            
            // Show unsaved changes indicator
            this.showUnsavedChanges();
        },

        autoSaveNotes: function(e) {
            const $notesField = $(e.target);
            const notes = $notesField.val().trim();
            const originalNotes = $notesField.data('original-value') || '';
            
            if (notes !== originalNotes) {
                this.showUnsavedChanges();
            }
        },

        showUnsavedChanges: function() {
            const $button = $('.btn-update-status');
            if (!$button.hasClass('has-changes')) {
                $button.addClass('has-changes');
                $button.find('.btn-text').text('Save Changes');
                
                // Add pulsing effect
                $button.css('animation', 'pulse 2s infinite');
            }
        },

        hideUnsavedChanges: function() {
            const $button = $('.btn-update-status');
            $button.removeClass('has-changes');
            $button.find('.btn-text').text('Update Status & Notes');
            $button.css('animation', 'none');
        },

        showMessage: function($container, message, type) {
            $container.removeClass('success error')
                     .addClass(type)
                     .text(message)
                     .slideDown();
        },

        updateStatusBadge: function(status) {
            // Update any status badges on the page
            $('.subject-badge').each(function() {
                const $badge = $(this);
                if ($badge.hasClass('status-badge')) {
                    $badge.removeClass().addClass('status-badge status-' + status);
                    $badge.text(status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' '));
                }
            });
        },

        updatePostTitle: function(postId, status) {
            // Update the post title in the admin if we're on the edit screen
            const $titleField = $('#title');
            if ($titleField.length) {
                const currentTitle = $titleField.val();
                const statusText = status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ');
                
                // Add status to title if not already present
                if (!currentTitle.includes('[' + statusText + ']')) {
                    $titleField.val(currentTitle + ' [' + statusText + ']');
                }
            }
        },

        updateLastModified: function() {
            const now = new Date();
            const timeString = now.toLocaleString();
            
            let $lastModified = $('.last-modified-time');
            if (!$lastModified.length) {
                $lastModified = $('<div class="last-modified-time"></div>');
                $('.update-actions').append($lastModified);
            }
            
            $lastModified.html('<small>Last updated: ' + timeString + '</small>');
        },

        addStatusField: function() {
            const timestamp = Date.now();
            const newField = `
                <div class="status-field">
                    <input type="text" name="statuses[status_${timestamp}]" value="" placeholder="Status Label" />
                    <button type="button" class="button remove-status">Remove</button>
                </div>
            `;
            $('#status-fields').append(newField);
        },

        removeStatusField: function() {
            $(this).closest('.status-field').fadeOut(300, function() {
                $(this).remove();
            });
        },

        initTooltips: function() {
            // Add tooltips to various elements
            $('.btn-email').attr('data-tooltip', 'Send email to client');
            $('.btn-call').attr('data-tooltip', 'Call client directly');
            $('.status-select').attr('data-tooltip', 'Change investment request status');
        },

        initStatusColors: function() {
            // Apply status-specific colors to select element
            $('.status-select').each(function() {
                const $select = $(this);
                const currentStatus = $select.val();
                if (currentStatus) {
                    $select.addClass('status-' + currentStatus);
                }
            });
        },

        handleKeyboardShortcuts: function(e) {
            // Ctrl+S or Cmd+S to save
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                const $updateButton = $('.btn-update-status');
                if ($updateButton.length && !$updateButton.prop('disabled')) {
                    $updateButton.click();
                }
            }
            
            // Ctrl+E or Cmd+E to focus email field
            if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
                e.preventDefault();
                $('.btn-email').click();
            }
        },

        // Utility methods
        formatDate: function(date) {
            return new Intl.DateTimeFormat('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            }).format(date);
        },

        exportData: function(postId) {
            // Future enhancement: export investment request data
            console.log('Exporting data for post:', postId);
        },

        printRequest: function() {
            // Enhanced print functionality
            window.print();
        }
    };

    // Initialize admin functionality
    InvestorAdmin.init();

    // Dashboard enhancements
    if ($('.investor-dashboard').length) {
        // Animate stat cards on load
        $('.stat-card').each(function(index) {
            $(this).css({
                'opacity': '0',
                'transform': 'translateY(20px)'
            }).delay(index * 100).animate({
                'opacity': '1'
            }, 500, function() {
                $(this).css('transform', 'translateY(0)');
            });
        });

        // Add click handlers for stat cards
        $('.stat-card').on('click', function() {
            const status = $(this).attr('class').match(/status-(\w+)/);
            if (status && status[1]) {
                const filterUrl = 'edit.php?post_type=investment_request&status=' + status[1];
                window.location.href = filterUrl;
            } else if ($(this).hasClass('total')) {
                window.location.href = 'edit.php?post_type=investment_request';
            }
        });
    }

    // Enhanced form validation for settings page
    if ($('#status-fields').length) {
        $(document).on('input', '.status-field input', function() {
            const $input = $(this);
            const value = $input.val().trim();
            
            if (value.length === 0) {
                $input.css('border-color', '#ef4444');
            } else if (value.length < 3) {
                $input.css('border-color', '#f59e0b');
            } else {
                $input.css('border-color', '#10b981');
            }
        });
    }

    // Auto-refresh dashboard stats every 5 minutes
    if ($('.dashboard-stats').length) {
        setInterval(function() {
            location.reload();
        }, 300000); // 5 minutes
    }

    // Add confirmation for destructive actions
    $(document).on('click', '.remove-status', function(e) {
        if (!confirm('Are you sure you want to remove this status option?')) {
            e.preventDefault();
            return false;
        }
    });

    // Store original values for change detection
    $('.admin-notes').each(function() {
        $(this).data('original-value', $(this).val());
    });

    $('.status-select').each(function() {
        $(this).data('original-value', $(this).val());
    });

    // Custom event listeners
    $(document).on('investor:status-updated', function(e, data) {
        console.log('Investment status updated:', data);
        
        // You can add additional functionality here
        // For example, sending notifications, updating other UI elements, etc.
    });
});

// Add CSS for enhanced admin styling
jQuery(document).ready(function($) {
    if (!$('#investor-admin-enhancements').length) {
        $('<style id="investor-admin-enhancements">')
            .text(`
                .btn-update-status.has-changes {
                    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
                }
                
                @keyframes pulse {
                    0%, 100% { transform: scale(1); }
                    50% { transform: scale(1.05); }
                }
                
                .last-modified-time {
                    margin-top: 10px;
                    font-style: italic;
                    color: #6b7280;
                }
                
                .stat-card {
                    cursor: pointer;
                }
                
                .status-select.status-pending {
                    border-left: 4px solid #f59e0b;
                }
                
                .status-select.status-discussing {
                    border-left: 4px solid #3b82f6;
                }
                
                .status-select.status-accepted {
                    border-left: 4px solid #10b981;
                }
                
                .status-select.status-cancelled {
                    border-left: 4px solid #ef4444;
                }
                
                .status-select.status-follow_up {
                    border-left: 4px solid #8b5cf6;
                }
                
                .status-select.status-completed {
                    border-left: 4px solid #059669;
                }
            `)
            .appendTo('head');
    }
});