<?php
/**
 * Elementor Product Attributes Dynamic Tag
 * Save this as 'elementor-product-attributes-tag.php' in your theme or plugin directory
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class WC_Product_Attributes_Tag extends \Elementor\Core\DynamicTags\Tag {

    public function get_name() {
        return 'wc-product-attributes';
    }

    public function get_title() {
        return __('Product Attributes', 'textdomain');
    }

    public function get_group() {
        return 'woocommerce';
    }

    public function get_categories() {
        return [
            \Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY,
            \Elementor\Modules\DynamicTags\Module::URL_CATEGORY,
        ];
    }

    protected function register_controls() {
        
        $this->add_control(
            'show_labels',
            [
                'label' => __('Show Labels', 'textdomain'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'format',
            [
                'label' => __('Display Format', 'textdomain'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'list' => __('List (Vertical)', 'textdomain'),
                    'inline' => __('Inline (Horizontal)', 'textdomain'),
                    'table' => __('Table', 'textdomain'),
                ],
                'default' => 'list',
            ]
        );

        $this->add_control(
            'separator',
            [
                'label' => __('Label Separator', 'textdomain'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => ': ',
                'condition' => [
                    'show_labels' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'limit',
            [
                'label' => __('Limit Attributes', 'textdomain'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 20,
                'step' => 1,
                'default' => 0,
                'description' => __('0 = Show all attributes', 'textdomain'),
            ]
        );

        $this->add_control(
            'include_attributes',
            [
                'label' => __('Include Specific Attributes', 'textdomain'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => __('pa_color, pa_size, custom_attribute', 'textdomain'),
                'description' => __('Comma-separated list of attribute names to include only these attributes', 'textdomain'),
            ]
        );

        $this->add_control(
            'exclude_attributes',
            [
                'label' => __('Exclude Attributes', 'textdomain'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => __('pa_weight, custom_attr', 'textdomain'),
                'description' => __('Comma-separated list of attribute names to exclude', 'textdomain'),
            ]
        );

        $this->add_control(
            'show_global_attributes',
            [
                'label' => __('Show Global Attributes', 'textdomain'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'description' => __('Show product attributes created in WooCommerce > Attributes', 'textdomain'),
            ]
        );

        $this->add_control(
            'show_variation_attributes',
            [
                'label' => __('Show Custom Attributes', 'textdomain'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'description' => __('Show custom attributes added directly to products', 'textdomain'),
            ]
        );

        // Style Controls
        $this->add_control(
            'label_class',
            [
                'label' => __('Label CSS Class', 'textdomain'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => 'attribute-label',
                'condition' => [
                    'show_labels' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'value_class',
            [
                'label' => __('Value CSS Class', 'textdomain'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => 'attribute-value',
            ]
        );
    }

    public function render() {
        $settings = $this->get_settings_for_display();
        
        // Prepare arguments
        $args = array(
            'show_labels' => ($settings['show_labels'] === 'yes'),
            'format' => $settings['format'],
            'separator' => $settings['separator'],
            'limit' => intval($settings['limit']),
            'show_global_attributes' => ($settings['show_global_attributes'] === 'yes'),
            'show_variation_attributes' => ($settings['show_variation_attributes'] === 'yes'),
            'label_class' => $settings['label_class'],
            'value_class' => $settings['value_class'],
            'include' => array(),
            'exclude' => array(),
        );

        // Handle include attributes
        if (!empty($settings['include_attributes'])) {
            $args['include'] = array_map('trim', explode(',', $settings['include_attributes']));
        }

        // Handle exclude attributes
        if (!empty($settings['exclude_attributes'])) {
            $args['exclude'] = array_map('trim', explode(',', $settings['exclude_attributes']));
        }

        // Handle table format wrapper
        if ($args['format'] === 'table') {
            $args['before'] = '<table class="product-attributes-table elementor-attributes-table"><tbody>';
            $args['after'] = '</tbody></table>';
            $args['item_before'] = '';
            $args['item_after'] = '';
        }

        // Get and display attributes
        $display = new WC_Product_Attributes_Display();
        echo $display->get_product_attributes(null, $args);
    }
}