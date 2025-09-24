<?php
/**
 * Plugin Name: Quote Request for WooCommerce
 * Plugin URI: #
 * Description: Custom quote request system for WooCommerce products
 * Version: 1.0.0
 * Author: Antu Paul
 * Author URI: https://apaul.dev
 * Requires at least: 5.2
 * Requires PHP:      7.2
 * License: GPL v2 or later
 * Text Domain: quote-request
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('QUOTE_REQUEST_VERSION', '1.0.0');
define('QUOTE_REQUEST_PLUGIN_URL', plugin_dir_url(__FILE__));
define('QUOTE_REQUEST_PLUGIN_PATH', plugin_dir_path(__FILE__));

class QuoteRequestPlugin {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        
        // AJAX handlers
        add_action('wp_ajax_add_to_quote', array($this, 'add_to_quote'));
        add_action('wp_ajax_nopriv_add_to_quote', array($this, 'add_to_quote'));
        add_action('wp_ajax_remove_from_quote', array($this, 'remove_from_quote'));
        add_action('wp_ajax_nopriv_remove_from_quote', array($this, 'remove_from_quote'));
        add_action('wp_ajax_submit_quote_request', array($this, 'submit_quote_request'));
        add_action('wp_ajax_nopriv_submit_quote_request', array($this, 'submit_quote_request'));
        
        // Shortcodes
        add_shortcode('quote_list', array($this, 'quote_list_shortcode'));
        add_shortcode('quote_button', array($this, 'quote_button_shortcode'));
        
        // Debug shortcodes
        add_shortcode('quote_test', array($this, 'quote_test_shortcode'));
        add_shortcode('quote_simple', array($this, 'quote_simple_shortcode'));
        
        // Admin functionality
        add_action('init', array($this, 'create_quote_post_type'));
        add_action('add_meta_boxes', array($this, 'add_quote_meta_boxes'));
        add_action('save_post', array($this, 'save_quote_meta'));
        add_filter('manage_quote_posts_columns', array($this, 'quote_columns'));
        add_action('manage_quote_posts_custom_column', array($this, 'quote_column_content'), 10, 2);
        
        // Elementor integration
        add_action('elementor/widgets/register', array($this, 'register_elementor_widgets'));
        add_action('elementor/elements/categories_registered', array($this, 'add_elementor_widget_categories'));
    }
    
    public function init() {
        load_plugin_textdomain('quote-request', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_enqueue_script('quote-request-js', QUOTE_REQUEST_PLUGIN_URL . 'assets/quote-request.js', array('jquery'), QUOTE_REQUEST_VERSION, true);
        wp_enqueue_style('quote-request-css', QUOTE_REQUEST_PLUGIN_URL . 'assets/quote-request.css', array(), QUOTE_REQUEST_VERSION);
        
        // Localize script
        wp_localize_script('quote-request-js', 'quote_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('quote_nonce'),
            'messages' => array(
                'success' => __('Product added to quote list successfully!', 'quote-request'),
                'already_added' => __('Product is already in your quote list.', 'quote-request'),
                'error' => __('Failed to add product to quote list.', 'quote-request'),
                'removed' => __('Product removed from quote list.', 'quote-request'),
                'quote_sent' => __('Quote request sent successfully!', 'quote-request'),
                'quote_error' => __('Failed to send quote request.', 'quote-request')
            )
        ));
    }
    
    public function admin_enqueue_scripts($hook) {
        if ('post.php' === $hook || 'post-new.php' === $hook) {
            global $post;
            if ($post && $post->post_type === 'quote') {
                wp_enqueue_style('quote-admin-css', QUOTE_REQUEST_PLUGIN_URL . 'assets/quote-admin.css', array(), QUOTE_REQUEST_VERSION);
            }
        }
    }
    
    public function quote_button_shortcode($atts) {
        // Simple test first
        if (!function_exists('wc_get_product')) {
            return '<p style="color: red;">WooCommerce not found</p>';
        }
        
        // Parse attributes
        $atts = shortcode_atts(array(
            'product_id' => '',
            'text' => 'Request Quote',
            'class' => 'quote-btn',
            'size' => 'normal',
            'show_for_all' => 'no'
        ), $atts);
        
        // Get product ID
        $product_id = $atts['product_id'];
        
        if (empty($product_id)) {
            global $product, $post;
            
            if ($product && is_object($product) && method_exists($product, 'get_id')) {
                $product_id = $product->get_id();
            } elseif ($post && isset($post->post_type) && $post->post_type === 'product') {
                $product_id = $post->ID;
            }
        }
        
        // If no product ID found, return error for admins
        if (empty($product_id)) {
            if (current_user_can('manage_options')) {
                return '<div style="background: #ffeb3b; padding: 10px; border: 1px solid #ccc;">No product ID found. Current post type: ' . get_post_type() . '</div>';
            }
            return '';
        }
        
        // Try to get product
        $product = wc_get_product($product_id);
        if (!$product) {
            if (current_user_can('manage_options')) {
                return '<div style="background: #f44336; color: white; padding: 10px;">Product not found: ID ' . $product_id . '</div>';
            }
            return '';
        }
        
        // Check purchasable only if show_for_all is not yes
        if ($atts['show_for_all'] !== 'yes') {
            if (!method_exists($product, 'is_purchasable') || !$product->is_purchasable()) {
                if (current_user_can('manage_options')) {
                    return '<div style="background: #ff9800; padding: 10px;">Product not purchasable. Use show_for_all="yes" to override.</div>';
                }
                return '';
            }
        }
        
        // Generate size class
        $size_class = '';
        if ($atts['size'] === 'small') {
            $size_class = ' quote-btn-small';
        } elseif ($atts['size'] === 'large') {
            $size_class = ' quote-btn-large';
        }
        
        // Return button HTML
        $html = '<div class="quote-button-wrapper">';
        $html .= '<button type="button" class="' . esc_attr($atts['class'] . $size_class) . '" data-product-id="' . esc_attr($product_id) . '">';
        $html .= esc_html($atts['text']);
        $html .= '</button>';
        $html .= '</div>';
        
        return $html;
    }
    
    public function quote_test_shortcode($atts) {
        return '<div style="background: green; color: white; padding: 10px;">Quote plugin is active and shortcodes are working!</div>';
    }
    
    public function quote_simple_shortcode($atts) {
        $atts = shortcode_atts(array(
            'product_id' => '',
        ), $atts);
        
        $product_id = $atts['product_id'];
        if (empty($product_id)) {
            global $post;
            if ($post && $post->post_type === 'product') {
                $product_id = $post->ID;
            }
        }
        
        if (empty($product_id)) {
            return '<div style="background: red; color: white; padding: 5px;">No product ID found</div>';
        }
        
        return '<button class="quote-btn" data-product-id="' . $product_id . '">Simple Quote Button</button>';
    }
    
    public function add_to_quote() {
        check_ajax_referer('quote_nonce', 'nonce');
        
        $product_id = intval($_POST['product_id']);
        
        if (!$product_id) {
            wp_die();
        }
        
        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(array('message' => __('Product not found.', 'quote-request')));
        }
        
        wp_send_json_success(array(
            'message' => __('Product added to quote list successfully!', 'quote-request'),
            'product_id' => $product_id
        ));
    }
    
    public function remove_from_quote() {
        check_ajax_referer('quote_nonce', 'nonce');
        
        $product_id = intval($_POST['product_id']);
        
        wp_send_json_success(array(
            'message' => __('Product removed from quote list.', 'quote-request'),
            'product_id' => $product_id
        ));
    }
    
    public function submit_quote_request() {
        check_ajax_referer('quote_nonce', 'nonce');
        
        $name = sanitize_text_field($_POST['name']);
        $email = sanitize_email($_POST['email']);
        $message = sanitize_textarea_field($_POST['message']);
        $products = json_decode(stripslashes($_POST['products']), true);
        
        if (empty($name) || empty($email) || !is_email($email)) {
            wp_send_json_error(array('message' => __('Please fill in all required fields.', 'quote-request')));
        }
        
        // Create quote post
        $quote_id = wp_insert_post(array(
            'post_type' => 'quote',
            'post_title' => sprintf(__('Quote Request from %s', 'quote-request'), $name),
            'post_status' => 'publish',
            'meta_input' => array(
                '_quote_customer_name' => $name,
                '_quote_customer_email' => $email,
                '_quote_customer_message' => $message,
                '_quote_products' => $products,
                '_quote_status' => 'pending'
            )
        ));
        
        if ($quote_id) {
            // Send emails
            $this->send_quote_emails($quote_id, $name, $email, $message, $products);
            
            wp_send_json_success(array('message' => __('Quote request sent successfully!', 'quote-request')));
        } else {
            wp_send_json_error(array('message' => __('Failed to send quote request.', 'quote-request')));
        }
    }
    


	private function send_quote_emails($quote_id, $name, $email, $message, $products) {
    // Basic sanitizing of user input
    $name    = trim(wp_strip_all_tags($name));
    $email   = sanitize_email($email);
    $message = wp_kses_post($message);

    $admin_email = get_option('admin_email');
    if (empty($admin_email) || !is_email($admin_email)) {
        error_log('[Quote] Admin email missing/invalid.');
        return;
    }

    // Site & From/Reply-To headers
    $site_name  = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    $domain     = parse_url(home_url(), PHP_URL_HOST);
    $from_email = 'no-reply@' . $domain;

    $headers_admin = [
        'From: ' . $site_name . ' <' . $from_email . '>',
        'Reply-To: ' . $name . ' <' . $email . '>',
        'Content-Type: text/plain; charset=UTF-8',
    ];

    $headers_customer = [
        'From: ' . $site_name . ' <' . $from_email . '>',
        'Reply-To: ' . $site_name . ' <' . $admin_email . '>',
        'Content-Type: text/plain; charset=UTF-8',
    ];

    // Build product list (plain text)
    $product_list = '';
    if (!empty($products) && is_array($products)) {
        foreach ($products as $product_data) {
            $pid = isset($product_data['id']) ? absint($product_data['id']) : 0;
            if (!$pid) { continue; }
            $product = wc_get_product($pid);
            if ($product) {
                $product_list .= sprintf(
                    "- %s (%s)\r\n",
                    $product->get_name(),
                    $product->get_permalink()
                );
            }
        }
    }
    if ($product_list === '') {
        $product_list = "- (none)\r\n";
    }

    // ADMIN email
    $admin_subject = sprintf('[%s] New Quote Request from %s', $site_name, $name);
    $admin_message = sprintf(
        "New quote request received:\r\n\r\nName: %s\r\nEmail: %s\r\nMessage:\r\n%s\r\n\r\nProducts:\r\n%s\r\nQuote ID: %d\r\n",
        $name,
        $email,
        wp_strip_all_tags($message),
        $product_list,
        (int) $quote_id
    );
    $ok_admin = wp_mail($admin_email, $admin_subject, $admin_message, $headers_admin);
    if (!$ok_admin) {
        error_log('[Quote] Failed sending admin email to ' . $admin_email);
    }

    // CUSTOMER email
    if (is_email($email)) {
        $customer_subject = sprintf('[%s] Quote Request Confirmation', $site_name);
        $customer_message = sprintf(
            "Dear %s,\r\n\r\nThank you for your quote request. We have received your request and will get back to you soon.\r\n\r\nYour requested products:\r\n%s\r\nYour message:\r\n%s\r\n\r\nBest regards,\r\n%s\r\n",
            $name,
            $product_list,
            wp_strip_all_tags($message),
            $site_name
        );

        $ok_customer = wp_mail($email, $customer_subject, $customer_message, $headers_customer);
        if (!$ok_customer) {
            error_log('[Quote] Failed sending customer email to ' . $email);
        }
    }
}

	
	
	
	
	
	
	
	
	
	
	
    
    public function quote_list_shortcode($atts) {

// If you want to add a customize title for this section
// 
//         $atts = shortcode_atts(array(
//             'title' => __('Your Quote List', 'quote-request')
//         ), $atts);


        
        ob_start();
        ?>
        <div id="quote-list-container">
<!--             <h3><?php echo esc_html($atts['title']) ?></h3> -->
            <div id="quote-items">
                <p class="no-quotes"><?php _e('No products in your quote list yet.', 'quote-request'); ?></p>
            </div>
            <div id="quote-actions" style="display: none;">
                <button type="button" class="button" id="submit-quote-btn"><?php _e('Submit Quote Request', 'quote-request'); ?></button>
            </div>
        </div>
        
        <!-- Quote Request Modal -->
        <div id="quote-modal" class="quote-modal" style="display: none;">
            <div class="quote-modal-content">
                <span class="quote-close">&times;</span>
                <h3><?php _e('Submit Quote Request', 'quote-request'); ?></h3>
                <form id="quote-form">
                    <div class="quote-form-group">
                        <label for="quote-name"><?php _e('Name *', 'quote-request'); ?></label>
                        <input type="text" id="quote-name" name="name" required>
                    </div>
                    <div class="quote-form-group">
                        <label for="quote-email"><?php _e('Email *', 'quote-request'); ?></label>
                        <input type="email" id="quote-email" name="email" required>
                    </div>
                    <div class="quote-form-group">
                        <label for="quote-message"><?php _e('Message', 'quote-request'); ?></label>
                        <textarea id="quote-message" name="message" rows="4"></textarea>
                    </div>
                    <div class="quote-form-actions">
                        <button type="button" class="button" id="cancel-quote"><?php _e('Cancel', 'quote-request'); ?></button>
                        <button type="submit" class="button button-primary"><?php _e('Send Quote Request', 'quote-request'); ?></button>
                    </div>
                </form>
            </div>
        </div>
        
        <div id="quote-alerts"></div>
        <?php
        return ob_get_clean();
    }
    
    public function create_quote_post_type() {
        register_post_type('quote', array(
            'labels' => array(
                'name' => __('Quote Requests', 'quote-request'),
                'singular_name' => __('Quote Request', 'quote-request'),
                'add_new' => __('Add New', 'quote-request'),
                'add_new_item' => __('Add New Quote Request', 'quote-request'),
                'edit_item' => __('Edit Quote Request', 'quote-request'),
                'new_item' => __('New Quote Request', 'quote-request'),
                'view_item' => __('View Quote Request', 'quote-request'),
                'search_items' => __('Search Quote Requests', 'quote-request'),
                'not_found' => __('No quote requests found', 'quote-request'),
                'not_found_in_trash' => __('No quote requests found in trash', 'quote-request')
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_position' => 25,
            'menu_icon' => 'dashicons-format-quote',
            'capability_type' => 'post',
            'capabilities' => array(
                'create_posts' => false,
            ),
            'map_meta_cap' => true,
            'supports' => array('title'),
            'show_in_nav_menus' => false,
            'publicly_queryable' => false
        ));
    }
    
    public function add_quote_meta_boxes() {
        add_meta_box(
            'quote-details',
            __('Quote Request Details', 'quote-request'),
            array($this, 'quote_details_meta_box'),
            'quote',
            'normal',
            'high'
        );
    }
    
    public function quote_details_meta_box($post) {
        wp_nonce_field('quote_meta_box', 'quote_meta_box_nonce');
        
        $name = get_post_meta($post->ID, '_quote_customer_name', true);
        $email = get_post_meta($post->ID, '_quote_customer_email', true);
        $message = get_post_meta($post->ID, '_quote_customer_message', true);
        $products = get_post_meta($post->ID, '_quote_products', true);
        $status = get_post_meta($post->ID, '_quote_status', true);
        
        ?>
        <div class="quote-meta-box">
            <table class="form-table">
                <tr>
                    <th><label for="quote_customer_name"><?php _e('Customer Name', 'quote-request'); ?></label></th>
                    <td><input type="text" id="quote_customer_name" name="quote_customer_name" value="<?php echo esc_attr($name); ?>" readonly /></td>
                </tr>
                <tr>
                    <th><label for="quote_customer_email"><?php _e('Customer Email', 'quote-request'); ?></label></th>
                    <td><input type="email" id="quote_customer_email" name="quote_customer_email" value="<?php echo esc_attr($email); ?>" readonly /></td>
                </tr>
                <tr>
                    <th><label for="quote_status"><?php _e('Status', 'quote-request'); ?></label></th>
                    <td>
                        <select id="quote_status" name="quote_status">
                            <option value="pending" <?php selected($status, 'pending'); ?>><?php _e('Pending', 'quote-request'); ?></option>
                            <option value="processing" <?php selected($status, 'processing'); ?>><?php _e('Processing', 'quote-request'); ?></option>
                            <option value="completed" <?php selected($status, 'completed'); ?>><?php _e('Completed', 'quote-request'); ?></option>
                            <option value="cancelled" <?php selected($status, 'cancelled'); ?>><?php _e('Cancelled', 'quote-request'); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="quote_customer_message"><?php _e('Customer Message', 'quote-request'); ?></label></th>
                    <td><textarea id="quote_customer_message" name="quote_customer_message" rows="4" readonly><?php echo esc_textarea($message); ?></textarea></td>
                </tr>
                <tr>
                    <th><?php _e('Requested Products', 'quote-request'); ?></th>
                    <td>
                        <?php if (!empty($products) && is_array($products)): ?>
                            <div class="quote-products">
                                <?php foreach ($products as $product_data): 
                                    $product = wc_get_product($product_data['id']);
                                    if ($product):
                                ?>
                                    <div class="quote-product-item">
                                        <div class="product-info">
                                            <strong><?php echo esc_html($product->get_name()); ?></strong>
                                            <p class="product-url">
                                                <a href="<?php echo esc_url($product->get_permalink()); ?>" target="_blank">
                                                    <?php echo esc_url($product->get_permalink()); ?>
                                                </a>
                                            </p>
                                        </div>
                                    </div>
                                <?php endif; endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p><?php _e('No products found.', 'quote-request'); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }
    
    public function save_quote_meta($post_id) {
        if (!isset($_POST['quote_meta_box_nonce']) || !wp_verify_nonce($_POST['quote_meta_box_nonce'], 'quote_meta_box')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        if (isset($_POST['quote_status'])) {
            update_post_meta($post_id, '_quote_status', sanitize_text_field($_POST['quote_status']));
        }
    }
    
    public function quote_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['customer'] = __('Customer', 'quote-request');
        $new_columns['status'] = __('Status', 'quote-request');
        $new_columns['products'] = __('Products', 'quote-request');
        $new_columns['date'] = $columns['date'];
        return $new_columns;
    }
    
    public function quote_column_content($column, $post_id) {
        switch ($column) {
            case 'customer':
                $name = get_post_meta($post_id, '_quote_customer_name', true);
                $email = get_post_meta($post_id, '_quote_customer_email', true);
                echo esc_html($name) . '<br><small>' . esc_html($email) . '</small>';
                break;
            
            case 'status':
                $status = get_post_meta($post_id, '_quote_status', true);
                $status_labels = array(
                    'pending' => __('Pending', 'quote-request'),
                    'processing' => __('Processing', 'quote-request'),
                    'completed' => __('Completed', 'quote-request'),
                    'cancelled' => __('Cancelled', 'quote-request')
                );
                $status_class = 'quote-status-' . $status;
                echo '<span class="' . esc_attr($status_class) . '">' . esc_html($status_labels[$status] ?? $status) . '</span>';
                break;
            
            case 'products':
                $products = get_post_meta($post_id, '_quote_products', true);
                if (!empty($products) && is_array($products)) {
                    echo count($products) . ' ' . _n('product', 'products', count($products), 'quote-request');
                } else {
                    echo '0 ' . __('products', 'quote-request');
                }
                break;
        }
    }
    
    public function register_elementor_widgets($widgets_manager) {
        require_once(QUOTE_REQUEST_PLUGIN_PATH . 'includes/elementor-widget.php');
        $widgets_manager->register(new \Elementor_Quote_Button_Widget());
    }
    
    public function add_elementor_widget_categories($elements_manager) {
        $elements_manager->add_category(
            'quote-request',
            [
                'title' => esc_html__('Quote Request', 'quote-request'),
                'icon' => 'fa fa-quote-left',
            ]
        );
    }
}

// Initialize the plugin
new QuoteRequestPlugin();