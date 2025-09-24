<?php
/**
 * Enqueue child theme styles
 */
function astra_child_enqueue_styles() {
    // Load parent style
    wp_enqueue_style( 'astra-parent-style', get_template_directory_uri() . '/style.css' );
	
    // Load child style
    wp_enqueue_style( 'astra-child-style', get_stylesheet_directory_uri() . '/style.css', array('astra-parent-style') );
}
add_action( 'wp_enqueue_scripts', 'astra_child_enqueue_styles' );


/**
 * Load Font Awesome 7 from cdnjs (frontend)
 */
add_action('wp_enqueue_scripts', function () {
    // OPTIONAL: remove other FA styles so we don't load multiple versions
    foreach (['font-awesome','fontawesome','font-awesome-5','fontawesome-free'] as $h) {
        if (wp_style_is($h, 'enqueued') || wp_style_is($h, 'registered')) {
            wp_dequeue_style($h);
            wp_deregister_style($h);
        }
    }

    // Enqueue FA7 (cdnjs hosts 7.0.1 at this path)
    wp_enqueue_style(
        'fa7-cdn',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css',
        [],
        '7.0.1'
    );
}, 20);








// Display product attributs in shop page in the product cart
// Related file /elementor-product-attributes-tag.php

if (!defined('ABSPATH')) {
    exit;
}

class WC_Product_Attributes_Display {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
    }
    
    public function init() {
        // Register shortcode
        add_shortcode('wc_product_card_attributes', array($this, 'product_attributes_shortcode'));
        
        // Add Elementor dynamic tag support (if Elementor Pro is active)
        if (did_action('elementor/loaded')) {
            add_action('elementor/dynamic_tags/register_tags', array($this, 'register_elementor_dynamic_tags'));
        }
    }
    
    /**
     * Main function to get and format product attributes
     */
    public function get_product_attributes($product_id = null, $args = array()) {
        // Default arguments
        $defaults = array(
            'show_labels' => true,
            'separator' => ': ',
            'before' => '<div class="product-attributes">',
            'after' => '</div>',
            'item_before' => '<span class="attribute-item">',
            'item_after' => '</span>',
            'label_class' => 'attribute-label',
            'value_class' => 'attribute-value',
            'include' => array(), // Specific attributes to include
            'exclude' => array(), // Attributes to exclude
            'limit' => 0, // Limit number of attributes (0 = no limit)
            'show_variation_attributes' => true,
            'show_global_attributes' => true,
            'format' => 'list' // 'list', 'inline', 'table'
        );
        
        $args = wp_parse_args($args, $defaults);
        
        // Get product ID
        if (!$product_id) {
            global $product;
            if (!$product || !is_a($product, 'WC_Product')) {
                return '';
            }
            $product_id = $product->get_id();
        } else {
            $product = wc_get_product($product_id);
            if (!$product) {
                return '';
            }
        }
        
        $attributes = $product->get_attributes();
        
        if (empty($attributes)) {
            return '';
        }
        
        $output = '';
        $attribute_count = 0;
        
        foreach ($attributes as $attribute_name => $attribute) {
            // Check limit
            if ($args['limit'] > 0 && $attribute_count >= $args['limit']) {
                break;
            }
            
            // Skip if in exclude list
            if (!empty($args['exclude']) && in_array($attribute_name, $args['exclude'])) {
                continue;
            }
            
            // Skip if include list is set and attribute not in it
            if (!empty($args['include']) && !in_array($attribute_name, $args['include'])) {
                continue;
            }
            
            // Check attribute type filters
            if ($attribute->is_taxonomy()) {
                if (!$args['show_global_attributes']) {
                    continue;
                }
            } else {
                if (!$args['show_variation_attributes']) {
                    continue;
                }
            }
            
            $attribute_label = $attribute->get_name();
            $attribute_value = '';
            
            if ($attribute->is_taxonomy()) {
                $taxonomy = $attribute->get_taxonomy_object();
                $attribute_label = $taxonomy->attribute_label ? $taxonomy->attribute_label : $attribute_label;
                
                $terms = wp_get_post_terms($product_id, $attribute->get_name(), array('fields' => 'names'));
                if (!is_wp_error($terms)) {
                    $attribute_value = implode(', ', $terms);
                }
            } else {
                $attribute_value = implode(', ', $attribute->get_options());
            }
            
            if (empty($attribute_value)) {
                continue;
            }
            
            // Format the attribute based on format type
            $formatted_attribute = $this->format_attribute($attribute_label, $attribute_value, $args);
            $output .= $args['item_before'] . $formatted_attribute . $args['item_after'];
            
            $attribute_count++;
        }
        
        if (empty($output)) {
            return '';
        }
        
        return $args['before'] . $output . $args['after'];
    }
    
    /**
     * Format individual attribute based on format type
     */
    private function format_attribute($label, $value, $args) {
        $label_html = $args['show_labels'] ? '<span class="' . esc_attr($args['label_class']) . '">' . esc_html($label) . '</span>' : '';
        $value_html = '<span class="' . esc_attr($args['value_class']) . '">' . esc_html($value) . '</span>';
        $separator = $args['show_labels'] ? $args['separator'] : '';
        
        switch ($args['format']) {
            case 'table':
                return '<tr><td>' . $label_html . '</td><td>' . $value_html . '</td></tr>';
            
            case 'inline':
                return $label_html . $separator . $value_html . ' ';
            
            case 'list':
            default:
                return '<div class="attribute-row">' . $label_html . $separator . $value_html . '</div>';
        }
    }
    
    /**
     * Shortcode function
     */
    public function product_attributes_shortcode($atts, $content = null) {
        $atts = shortcode_atts(array(
            'product_id' => null,
            'show_labels' => 'true',
            'separator' => ': ',
            'before' => '<div class="product-attributes">',
            'after' => '</div>',
            'item_before' => '',
            'item_after' => '',
            'label_class' => 'attribute-label',
            'value_class' => 'attribute-value',
            'include' => '',
            'exclude' => '',
            'limit' => 0,
            'show_variation_attributes' => 'true',
            'show_global_attributes' => 'true',
            'format' => 'list'
        ), $atts, 'wc_product_attributes');
        
        // Convert string values to appropriate types
        $atts['show_labels'] = filter_var($atts['show_labels'], FILTER_VALIDATE_BOOLEAN);
        $atts['show_variation_attributes'] = filter_var($atts['show_variation_attributes'], FILTER_VALIDATE_BOOLEAN);
        $atts['show_global_attributes'] = filter_var($atts['show_global_attributes'], FILTER_VALIDATE_BOOLEAN);
        $atts['limit'] = intval($atts['limit']);
        
        // Convert comma-separated strings to arrays
        if (!empty($atts['include'])) {
            $atts['include'] = array_map('trim', explode(',', $atts['include']));
        } else {
            $atts['include'] = array();
        }
        
        if (!empty($atts['exclude'])) {
            $atts['exclude'] = array_map('trim', explode(',', $atts['exclude']));
        } else {
            $atts['exclude'] = array();
        }
        
        // Handle table format wrapper
        if ($atts['format'] === 'table') {
            $atts['before'] = '<table class="product-attributes-table"><tbody>';
            $atts['after'] = '</tbody></table>';
            $atts['item_before'] = '';
            $atts['item_after'] = '';
        }
        
        return $this->get_product_attributes($atts['product_id'], $atts);
    }
    
    /**
     * Register Elementor Dynamic Tags (requires Elementor Pro)
     */
    public function register_elementor_dynamic_tags($dynamic_tags_manager) {
        require_once(__DIR__ . '/elementor-product-attributes-tag.php');
        $dynamic_tags_manager->register_tag('WC_Product_Attributes_Tag');
    }
}

// Initialize the class
new WC_Product_Attributes_Display();

/**
 * Helper function for direct use in templates
 */
function wc_display_product_attributes_for_loop_card($args = array()) {
    $display = new WC_Product_Attributes_Display();
    echo $display->get_product_attributes(null, $args);
}

/**
 * CSS Styles - Add this to your theme's style.css or customize as needed
 */
function wc_product_attributes_styles() {
    ?>
    <style>
    .product-attributes {
        font-size: 13px;
    	font-family: 'Urbanist';
    }
    
    .product-attributes .attribute-row {
        margin-bottom: 5px;
        display: flex;
	justify-content: space-between;
		align-items: center;
        flex-wrap: wrap;
		border-bottom: 1px dashed #C7C8C3;
    }
    
    .product-attributes .attribute-label {
        font-weight: bold;
        color: #333;
        margin-right: 5px;
    }
    
    .product-attributes .attribute-value {
        color: #666;
    }
    
    .product-attributes-table {
        width: 100%;
        border-collapse: collapse;
        margin: 10px 0;
    }
    
    .product-attributes-table td {
        padding: 5px 10px;
        border-bottom: 1px solid #eee;
    }
    
    .product-attributes-table td:first-child {
        font-weight: bold;
        width: 30%;
    }
    
    /* Responsive styles */
    @media (max-width: 768px) {
        .product-attributes-table {
            font-size: 13px;
        }
        
        .product-attributes-table td {
            padding: 3px 5px;
        }
    }
    </style>
    <?php
}
add_action('wp_head', 'wc_product_attributes_styles');


// End point of product attributes show in product card

