<?php
/**
 * Plugin Name: Investor Request Manager
 * Description: A modern, responsive investment request form with advanced admin management
 * Version: 1.0.0
 * Author: Antu Paul
 * Author URI: https://apaul.dev
 * Text Domain: investor-request
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('INVESTOR_PLUGIN_URL', plugin_dir_url(__FILE__));
define('INVESTOR_PLUGIN_PATH', plugin_dir_path(__FILE__));

class InvestorRequestPlugin {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_ajax_submit_investment_request', array($this, 'handle_ajax_submission'));
        add_action('wp_ajax_nopriv_submit_investment_request', array($this, 'handle_ajax_submission'));
        add_action('wp_ajax_update_investment_status', array($this, 'update_investment_status'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        register_activation_hook(__FILE__, array($this, 'activate'));
    }
    
    public function init() {
        $this->register_post_type();
        add_shortcode('investor_form', array($this, 'render_form_shortcode'));
    }
    
    public function activate() {
        $this->register_post_type();
        flush_rewrite_rules();
        
        // Create default statuses
        $default_statuses = array(
            'pending' => 'Pending',
            'discussing' => 'Discussing',
            'accepted' => 'Accepted',
            'cancelled' => 'Cancelled',
            'follow_up' => 'Follow Up Required',
            'completed' => 'Completed'
        );
        
        if (!get_option('investor_request_statuses')) {
            update_option('investor_request_statuses', $default_statuses);
        }
    }
    
    public function register_post_type() {
        register_post_type('investment_request', array(
            'labels' => array(
                'name' => 'Investment Requests',
                'singular_name' => 'Investment Request',
                'menu_name' => 'Investment Requests',
                'add_new' => 'Add New Request',
                'add_new_item' => 'Add New Investment Request',
                'edit_item' => 'Edit Investment Request',
                'new_item' => 'New Investment Request',
                'view_item' => 'View Investment Request',
                'search_items' => 'Search Requests',
                'not_found' => 'No requests found',
                'not_found_in_trash' => 'No requests found in trash'
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false,
            'capability_type' => 'post',
            'supports' => array('title'),
            'menu_icon' => 'dashicons-money-alt'
        ));
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_enqueue_script('investor-form-js', INVESTOR_PLUGIN_URL . 'assets/investor-form.js', array('jquery'), '1.0.0', true);
        wp_enqueue_style('investor-form-css', INVESTOR_PLUGIN_URL . 'assets/investor-form.css', array(), '1.0.0');
        
        wp_localize_script('investor-form-js', 'investor_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('investor_nonce'),
            'messages' => array(
                'success' => 'Thank you! Your investment request has been submitted successfully.',
                'error' => 'Sorry, there was an error submitting your request. Please try again.',
                'validation_error' => 'Please fill in all required fields correctly.'
            )
        ));
    }
    
    public function admin_enqueue_scripts($hook) {
        global $post_type;
        if ($post_type == 'investment_request' || $hook == 'toplevel_page_investment-requests') {
            wp_enqueue_style('investor-admin-css', INVESTOR_PLUGIN_URL . 'assets/investor-admin.css', array(), '1.0.0');
            wp_enqueue_script('investor-admin-js', INVESTOR_PLUGIN_URL . 'assets/investor-admin.js', array('jquery'), '1.0.0', true);
            
            wp_localize_script('investor-admin-js', 'investor_admin_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('investor_admin_nonce')
            ));
        }
    }
    
    public function render_form_shortcode($atts) {
        $atts = shortcode_atts(array(
            'title' => 'Investment Request Form',
            'submit_text' => 'Submit Request'
        ), $atts);
        
        ob_start();
        ?>
        <div class="investor-form-container">
            <div class="investor-form-wrapper">
                <h3 class="investor-form-title"><?php echo esc_html($atts['title']); ?></h3>
                <form id="investor-form" class="investor-form" novalidate>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="investor-name">Full Name *</label>
                            <input type="text" id="investor-name" name="name" required>
                            <span class="error-message"></span>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="investor-email">Email Address *</label>
                            <input type="email" id="investor-email" name="email" required>
                            <span class="error-message"></span>
                        </div>
                        <div class="form-group">
                            <label for="investor-phone">Phone Number *</label>
                            <input type="tel" id="investor-phone" name="phone" required>
                            <span class="error-message"></span>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="investor-subject">Subject *</label>
                            <select id="investor-subject" name="subject" required>
                                <option value="">Select Investment Type</option>
                                <option value="startup-funding">Startup Funding</option>
                                <option value="real-estate">Real Estate Investment</option>
                                <option value="stock-portfolio">Stock Portfolio Management</option>
                                <option value="cryptocurrency">Cryptocurrency Investment</option>
                                <option value="mutual-funds">Mutual Funds</option>
                                <option value="other">Other Investment Opportunity</option>
                            </select>
                            <span class="error-message"></span>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="investor-message">Investment Details *</label>
                            <textarea id="investor-message" name="message" rows="5" placeholder="Please describe your investment requirements, budget range, timeline, and any specific preferences..." required></textarea>
                            <span class="error-message"></span>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group consent-group">
                            <label class="checkbox-label">
                                <input type="checkbox" id="investor-consent" name="consent" required>
                                <span class="checkmark"></span>
                                I agree to the <a href="/privacy-policy" target="_blank">Privacy Policy</a> and consent to being contacted regarding my investment inquiry *
                            </label>
                            <span class="error-message"></span>
                        </div>
                    </div>
                    
                    <div class="form-row submit-row">
                        <button type="submit" class="investor-submit-btn">
                            <span class="btn-text"><?php echo esc_html($atts['submit_text']); ?></span>
                            <span class="btn-loader"></span>
                        </button>
                    </div>
                    
                    <div class="form-messages">
                        <div class="success-message" style="display: none;"></div>
                        <div class="error-message-general" style="display: none;"></div>
                    </div>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function handle_ajax_submission() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'investor_nonce')) {
            wp_die('Security check failed');
        }
        
        // Sanitize and validate data
        $name = sanitize_text_field($_POST['name']);
        $email = sanitize_email($_POST['email']);
        $phone = sanitize_text_field($_POST['phone']);
        $subject = sanitize_text_field($_POST['subject']);
        $message = sanitize_textarea_field($_POST['message']);
        $consent = isset($_POST['consent']) ? true : false;
        
        // Validation
        $errors = array();
        
        if (empty($name)) $errors[] = 'Name is required';
        if (empty($email) || !is_email($email)) $errors[] = 'Valid email is required';
        if (empty($phone)) $errors[] = 'Phone number is required';
        if (empty($subject)) $errors[] = 'Subject is required';
        if (empty($message)) $errors[] = 'Message is required';
        if (!$consent) $errors[] = 'You must agree to the privacy policy';
        
        if (!empty($errors)) {
            wp_send_json_error(array('message' => implode(', ', $errors)));
        }
        
        // Create post
        $post_id = wp_insert_post(array(
            'post_type' => 'investment_request',
            'post_title' => $name . ' - ' . $subject,
            'post_status' => 'publish',
            'meta_input' => array(
                '_investor_name' => $name,
                '_investor_email' => $email,
                '_investor_phone' => $phone,
                '_investor_subject' => $subject,
                '_investor_message' => $message,
                '_investor_status' => 'pending',
                '_investor_submitted_date' => current_time('mysql'),
                '_investor_ip_address' => $this->get_client_ip()
            )
        ));
        
        if ($post_id) {
            // Send notification email (optional)
            $this->send_notification_email($post_id);
            wp_send_json_success(array('message' => 'Investment request submitted successfully!'));
        } else {
            wp_send_json_error(array('message' => 'Failed to submit request. Please try again.'));
        }
    }
    
    public function update_investment_status() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'investor_admin_nonce')) {
            wp_die('Security check failed');
        }
        
        if (!current_user_can('edit_posts')) {
            wp_die('Insufficient permissions');
        }
        
        $post_id = intval($_POST['post_id']);
        $status = sanitize_text_field($_POST['status']);
        $notes = sanitize_textarea_field($_POST['notes']);
        
        update_post_meta($post_id, '_investor_status', $status);
        if (!empty($notes)) {
            update_post_meta($post_id, '_investor_admin_notes', $notes);
        }
        
        wp_send_json_success();
    }
    
    public function add_meta_boxes() {
        add_meta_box(
            'investor-request-details',
            'Investment Request Details',
            array($this, 'render_meta_box'),
            'investment_request',
            'normal',
            'high'
        );
    }
    
    public function render_meta_box($post) {
        $name = get_post_meta($post->ID, '_investor_name', true);
        $email = get_post_meta($post->ID, '_investor_email', true);
        $phone = get_post_meta($post->ID, '_investor_phone', true);
        $subject = get_post_meta($post->ID, '_investor_subject', true);
        $message = get_post_meta($post->ID, '_investor_message', true);
        $status = get_post_meta($post->ID, '_investor_status', true);
        $submitted_date = get_post_meta($post->ID, '_investor_submitted_date', true);
        $admin_notes = get_post_meta($post->ID, '_investor_admin_notes', true);
        
        $statuses = get_option('investor_request_statuses');
        ?>
        <div class="investor-meta-box">
            <div class="meta-row">
                <div class="meta-col-2">
                    <div class="meta-field">
                        <label>Full Name</label>
                        <div class="meta-value"><?php echo esc_html($name); ?></div>
                    </div>
                </div>
                <div class="meta-col-2">
                    <div class="meta-field">
                        <label>Submission Date</label>
                        <div class="meta-value"><?php echo date('F j, Y \a\t g:i A', strtotime($submitted_date)); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="meta-row">
                <div class="meta-col-2">
                    <div class="meta-field">
                        <label>Email Address</label>
                        <div class="meta-value">
                            <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
                        </div>
                    </div>
                </div>
                <div class="meta-col-2">
                    <div class="meta-field">
                        <label>Phone Number</label>
                        <div class="meta-value">
                            <a href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($phone); ?></a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="meta-row">
                <div class="meta-col-1">
                    <div class="meta-field">
                        <label>Investment Type</label>
                        <div class="meta-value subject-badge"><?php echo esc_html(ucwords(str_replace('-', ' ', $subject))); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="meta-row">
                <div class="meta-col-1">
                    <div class="meta-field">
                        <label>Investment Details</label>
                        <div class="meta-value message-content"><?php echo nl2br(esc_html($message)); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="meta-row status-management">
                <div class="meta-col-2">
                    <div class="meta-field">
                        <label for="investment-status">Status</label>
                        <select id="investment-status" class="status-select">
                            <?php foreach ($statuses as $key => $label): ?>
                                <option value="<?php echo esc_attr($key); ?>" <?php selected($status, $key); ?>>
                                    <?php echo esc_html($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="meta-col-2">
                    <div class="meta-field">
                        <label>Quick Actions</label>
                        <div class="quick-actions">
                            <button type="button" class="btn-action btn-email" onclick="window.location.href='mailto:<?php echo esc_attr($email); ?>'">
                                <span class="dashicons dashicons-email"></span> Email Client
                            </button>
                            <button type="button" class="btn-action btn-call" onclick="window.location.href='tel:<?php echo esc_attr($phone); ?>'">
                                <span class="dashicons dashicons-phone"></span> Call Client
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="meta-row">
                <div class="meta-col-1">
                    <div class="meta-field">
                        <label for="admin-notes">Admin Notes</label>
                        <textarea id="admin-notes" class="admin-notes" rows="4" placeholder="Add internal notes about this investment request..."><?php echo esc_textarea($admin_notes); ?></textarea>
                    </div>
                </div>
            </div>
            
            <div class="meta-row">
                <div class="meta-col-1">
                    <div class="update-actions">
                        <button type="button" class="btn-update-status button-primary" data-post-id="<?php echo $post->ID; ?>">
                            Update Status & Notes
                        </button>
                        <span class="update-status-message"></span>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Investment Requests',
            'Investment Requests',
            'edit_posts',
            'investment-requests',
            array($this, 'admin_dashboard'),
            'dashicons-money-alt',
            25
        );
        
        add_submenu_page(
            'investment-requests',
            'All Requests',
            'All Requests',
            'edit_posts',
            'edit.php?post_type=investment_request'
        );
        
        add_submenu_page(
            'investment-requests',
            'Settings',
            'Settings',
            'manage_options',
            'investor-settings',
            array($this, 'settings_page')
        );
    }
    
    public function admin_dashboard() {
        $statuses = get_option('investor_request_statuses');
        $total_requests = wp_count_posts('investment_request')->publish;
        
        $status_counts = array();
        foreach ($statuses as $key => $label) {
            $count = get_posts(array(
                'post_type' => 'investment_request',
                'meta_key' => '_investor_status',
                'meta_value' => $key,
                'posts_per_page' => -1,
                'fields' => 'ids'
            ));
            $status_counts[$key] = count($count);
        }
        ?>
        <div class="wrap investor-dashboard">
            <h1>Investment Requests Dashboard</h1>
            
            <div class="dashboard-stats">
                <div class="stat-card total">
                    <div class="stat-number"><?php echo $total_requests; ?></div>
                    <div class="stat-label">Total Requests</div>
                </div>
                
                <?php foreach ($statuses as $key => $label): ?>
                    <div class="stat-card <?php echo esc_attr($key); ?>">
                        <div class="stat-number"><?php echo $status_counts[$key]; ?></div>
                        <div class="stat-label"><?php echo esc_html($label); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="dashboard-actions">
                <a href="edit.php?post_type=investment_request" class="button button-primary">View All Requests</a>
                <a href="admin.php?page=investor-settings" class="button">Settings</a>
            </div>
        </div>
        <?php
    }
    
    public function settings_page() {
        if (isset($_POST['save_settings'])) {
            $statuses = array();
            if (isset($_POST['statuses'])) {
                foreach ($_POST['statuses'] as $key => $label) {
                    if (!empty($label)) {
                        $statuses[sanitize_key($key)] = sanitize_text_field($label);
                    }
                }
            }
            update_option('investor_request_statuses', $statuses);
            echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
        }
        
        $statuses = get_option('investor_request_statuses');
        ?>
        <div class="wrap">
            <h1>Investor Settings</h1>
            
            <form method="post">
                <table class="form-table">
                    <tr>
                        <th scope="row">Status Options</th>
                        <td>
                            <div id="status-fields">
                                <?php foreach ($statuses as $key => $label): ?>
                                    <div class="status-field">
                                        <input type="text" name="statuses[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($label); ?>" placeholder="Status Label" />
                                        <button type="button" class="button remove-status">Remove</button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" id="add-status" class="button">Add Status</button>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button('Save Settings', 'primary', 'save_settings'); ?>
            </form>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#add-status').click(function() {
                var key = 'status_' + Date.now();
                $('#status-fields').append(
                    '<div class="status-field">' +
                    '<input type="text" name="statuses[' + key + ']" value="" placeholder="Status Label" />' +
                    '<button type="button" class="button remove-status">Remove</button>' +
                    '</div>'
                );
            });
            
            $(document).on('click', '.remove-status', function() {
                $(this).parent().remove();
            });
        });
        </script>
        <?php
    }
    
    private function send_notification_email($post_id) {
        $admin_email = get_option('admin_email');
        $name = get_post_meta($post_id, '_investor_name', true);
        $email = get_post_meta($post_id, '_investor_email', true);
        $subject = get_post_meta($post_id, '_investor_subject', true);
        
        $message = "New investment request received:\n\n";
        $message .= "Name: {$name}\n";
        $message .= "Email: {$email}\n";
        $message .= "Investment Type: {$subject}\n";
        $message .= "View Details: " . admin_url("post.php?post={$post_id}&action=edit");
        
        wp_mail($admin_email, 'New Investment Request', $message);
    }
    
    private function get_client_ip() {
        $ip = '';
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return $ip;
    }
}

// Initialize the plugin
new InvestorRequestPlugin();