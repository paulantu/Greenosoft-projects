<?php
/**
 * Elementor Quote Button Widget
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Elementor_Quote_Button_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'quote_button';
    }

    public function get_title() {
        return esc_html__('Quote Request Button', 'quote-request');
    }

    public function get_icon() {
        return 'eicon-button';
    }

    public function get_categories() {
        return ['woocommerce-elements'];
    }

    public function get_keywords() {
        return ['quote', 'request', 'button', 'woocommerce'];
    }

    protected function register_controls() {

        // Content Section
        $this->start_controls_section(
            'content_section',
            [
                'label' => esc_html__('Content', 'quote-request'),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'button_text',
            [
                'label' => esc_html__('Button Text', 'quote-request'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => esc_html__('Request Quote', 'quote-request'),
                'placeholder' => esc_html__('Type your button text here', 'quote-request'),
            ]
        );

        $this->add_control(
            'product_id',
            [
                'label' => esc_html__('Product ID', 'quote-request'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => esc_html__('Leave empty for current product', 'quote-request'),
                'description' => esc_html__('Leave empty to automatically use the current product ID', 'quote-request'),
            ]
        );

        $this->add_control(
            'show_for_all',
            [
                'label' => esc_html__('Show for All Products', 'quote-request'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'quote-request'),
                'label_off' => esc_html__('No', 'quote-request'),
                'return_value' => 'yes',
                'default' => 'no',
                'description' => esc_html__('Show button even for non-purchasable products', 'quote-request'),
            ]
        );

        $this->add_responsive_control(
            'align',
            [
                'label' => esc_html__('Alignment', 'quote-request'),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [
                        'title' => esc_html__('Left', 'quote-request'),
                        'icon' => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => esc_html__('Center', 'quote-request'),
                        'icon' => 'eicon-text-align-center',
                    ],
                    'right' => [
                        'title' => esc_html__('Right', 'quote-request'),
                        'icon' => 'eicon-text-align-right',
                    ],
                    'justify' => [
                        'title' => esc_html__('Justified', 'quote-request'),
                        'icon' => 'eicon-text-align-justify',
                    ],
                ],
                'prefix_class' => 'elementor%s-align-',
                'default' => '',
            ]
        );

        $this->add_control(
            'size',
            [
                'label' => esc_html__('Size', 'quote-request'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'sm',
                'options' => [
                    'xs' => esc_html__('Extra Small', 'quote-request'),
                    'sm' => esc_html__('Small', 'quote-request'),
                    'md' => esc_html__('Medium', 'quote-request'),
                    'lg' => esc_html__('Large', 'quote-request'),
                    'xl' => esc_html__('Extra Large', 'quote-request'),
                ],
                'style_transfer' => true,
            ]
        );

        $this->add_control(
            'selected_icon',
            [
                'label' => esc_html__('Icon', 'quote-request'),
                'type' => \Elementor\Controls_Manager::ICONS,
                'fa4compatibility' => 'icon',
                'skin' => 'inline',
                'label_block' => false,
            ]
        );

        $this->add_control(
            'icon_align',
            [
                'label' => esc_html__('Icon Position', 'quote-request'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'left',
                'options' => [
                    'left' => esc_html__('Before', 'quote-request'),
                    'right' => esc_html__('After', 'quote-request'),
                ],
                'condition' => [
                    'selected_icon[value]!' => '',
                ],
            ]
        );

        $this->add_control(
            'icon_indent',
            [
                'label' => esc_html__('Icon Spacing', 'quote-request'),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'max' => 50,
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementor-quote-button .elementor-align-icon-right' => 'margin-left: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .elementor-quote-button .elementor-align-icon-left' => 'margin-right: {{SIZE}}{{UNIT}};',
                ],
                'condition' => [
                    'selected_icon[value]!' => '',
                ],
            ]
        );

        $this->end_controls_section();

        // Style Section
        $this->start_controls_section(
            'section_style',
            [
                'label' => esc_html__('Button', 'quote-request'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'typography',
                'selector' => '{{WRAPPER}} .elementor-quote-button',
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Text_Shadow::get_type(),
            [
                'name' => 'text_shadow',
                'selector' => '{{WRAPPER}} .elementor-quote-button',
            ]
        );

        $this->start_controls_tabs('tabs_button_style');

        $this->start_controls_tab(
            'tab_button_normal',
            [
                'label' => esc_html__('Normal', 'quote-request'),
            ]
        );

        $this->add_control(
            'button_text_color',
            [
                'label' => esc_html__('Text Color', 'quote-request'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '',
                'selectors' => [
                    '{{WRAPPER}} .elementor-quote-button' => 'fill: {{VALUE}}; color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Background::get_type(),
            [
                'name' => 'background',
                'label' => esc_html__('Background', 'quote-request'),
                'types' => ['classic', 'gradient'],
                'exclude' => ['image'],
                'selector' => '{{WRAPPER}} .elementor-quote-button',
                'fields_options' => [
                    'background' => [
                        'default' => 'classic',
                    ],
                    'color' => [
                        'default' => '#0073aa',
                    ],
                ],
            ]
        );

        $this->end_controls_tab();

        $this->start_controls_tab(
            'tab_button_hover',
            [
                'label' => esc_html__('Hover', 'quote-request'),
            ]
        );

        $this->add_control(
            'hover_color',
            [
                'label' => esc_html__('Text Color', 'quote-request'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementor-quote-button:hover, {{WRAPPER}} .elementor-quote-button:focus' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .elementor-quote-button:hover svg, {{WRAPPER}} .elementor-quote-button:focus svg' => 'fill: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Background::get_type(),
            [
                'name' => 'button_background_hover',
                'label' => esc_html__('Background', 'quote-request'),
                'types' => ['classic', 'gradient'],
                'exclude' => ['image'],
                'selector' => '{{WRAPPER}} .elementor-quote-button:hover, {{WRAPPER}} .elementor-quote-button:focus',
            ]
        );

        $this->add_control(
            'button_hover_border_color',
            [
                'label' => esc_html__('Border Color', 'quote-request'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'condition' => [
                    'border_border!' => '',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementor-quote-button:hover, {{WRAPPER}} .elementor-quote-button:focus' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'hover_animation',
            [
                'label' => esc_html__('Hover Animation', 'quote-request'),
                'type' => \Elementor\Controls_Manager::HOVER_ANIMATION,
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'border',
                'selector' => '{{WRAPPER}} .elementor-quote-button',
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'border_radius',
            [
                'label' => esc_html__('Border Radius', 'quote-request'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%', 'em'],
                'selectors' => [
                    '{{WRAPPER}} .elementor-quote-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'button_box_shadow',
                'selector' => '{{WRAPPER}} .elementor-quote-button',
            ]
        );

        $this->add_responsive_control(
            'text_padding',
            [
                'label' => esc_html__('Padding', 'quote-request'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors' => [
                    '{{WRAPPER}} .elementor-quote-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
                'separator' => 'before',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        // Check if WooCommerce is active
        if (!function_exists('wc_get_product')) {
            if (current_user_can('manage_options')) {
                echo '<div style="background: #f44336; color: white; padding: 10px; text-align: center;">WooCommerce is required</div>';
            }
            return;
        }

        // Get product ID
        $product_id = $settings['product_id'];
        if (empty($product_id)) {
            global $product, $post;
            if ($product && is_object($product) && method_exists($product, 'get_id')) {
                $product_id = $product->get_id();
            } elseif ($post && isset($post->post_type) && $post->post_type === 'product') {
                $product_id = $post->ID;
            }
        }

        // Validate product
        if (empty($product_id)) {
            if (current_user_can('manage_options')) {
                echo '<div style="background: #ff9800; color: white; padding: 10px; text-align: center;">No product found. Use on product page or set Product ID.</div>';
            }
            return;
        }

        $product = wc_get_product($product_id);
        if (!$product) {
            if (current_user_can('manage_options')) {
                echo '<div style="background: #f44336; color: white; padding: 10px; text-align: center;">Product not found: ID ' . $product_id . '</div>';
            }
            return;
        }

        // Check purchasable
        if ($settings['show_for_all'] !== 'yes' && !$product->is_purchasable()) {
            if (current_user_can('manage_options')) {
                echo '<div style="background: #ff9800; color: white; padding: 10px; text-align: center;">Product not purchasable. Enable "Show for All Products".</div>';
            }
            return;
        }

        // Prepare classes
        $this->add_render_attribute('wrapper', 'class', 'elementor-button-wrapper');

        $this->add_render_attribute('button', [
            'class' => [
                'elementor-quote-button',
                'elementor-button',
                'elementor-size-' . $settings['size'],
                'quote-btn'
            ],
            'data-product-id' => $product_id,
            'type' => 'button'
        ]);

        if (!empty($settings['hover_animation'])) {
            $this->add_render_attribute('button', 'class', 'elementor-animation-' . $settings['hover_animation']);
        }

        ?>
        <div <?php $this->print_render_attribute_string('wrapper'); ?>>
            <button <?php $this->print_render_attribute_string('button'); ?>>
                <?php $this->render_text($settings); ?>
            </button>
        </div>
        <?php
    }

    protected function render_text($settings) {
        $migrated = isset($settings['__fa4_migrated']['selected_icon']);
        $is_new = empty($settings['icon']) && \Elementor\Icons_Manager::is_migration_allowed();

        if (!$is_new && empty($settings['icon_align'])) {
            $settings['icon_align'] = $this->get_settings('icon_align');
        }

        $this->add_render_attribute([
            'content-wrapper' => [
                'class' => 'elementor-button-content-wrapper',
            ],
            'icon-align' => [
                'class' => [
                    'elementor-button-icon',
                    'elementor-align-icon-' . $settings['icon_align'],
                ],
            ],
            'text' => [
                'class' => 'elementor-button-text',
            ],
        ]);

        ?>
        <span <?php $this->print_render_attribute_string('content-wrapper'); ?>>
            <?php if (!empty($settings['icon']) || !empty($settings['selected_icon']['value'])) : ?>
            <span <?php $this->print_render_attribute_string('icon-align'); ?>>
                <?php if ($is_new || $migrated) :
                    \Elementor\Icons_Manager::render_icon($settings['selected_icon'], ['aria-hidden' => 'true']);
                else : ?>
                    <i class="<?php echo esc_attr($settings['icon']); ?>" aria-hidden="true"></i>
                <?php endif; ?>
            </span>
            <?php endif; ?>
            <span <?php $this->print_render_attribute_string('text'); ?>><?php $this->print_unescaped_setting('button_text'); ?></span>
        </span>
        <?php
    }

    protected function content_template() {
        ?>
        <#
        view.addRenderAttribute( 'text', 'class', 'elementor-button-text' );
        view.addRenderAttribute( 'wrapper', 'class', 'elementor-button-wrapper' );
        view.addRenderAttribute( 'button', 'class', 'elementor-quote-button elementor-button elementor-size-' + settings.size + ' quote-btn' );
        view.addRenderAttribute( 'button', 'type', 'button' );

        if ( settings.hover_animation ) {
            view.addRenderAttribute( 'button', 'class', 'elementor-animation-' + settings.hover_animation );
        }

        var iconHTML = elementor.helpers.renderIcon( view, settings.selected_icon, { 'aria-hidden': true }, 'i' , 'object' ),
            migrated = elementor.helpers.isIconMigrated( settings, 'selected_icon' );
        #>
        <div {{{ view.getRenderAttributeString( 'wrapper' ) }}}>
            <button {{{ view.getRenderAttributeString( 'button' ) }}}>
                <span class="elementor-button-content-wrapper">
                    <# if ( settings.icon || settings.selected_icon ) { #>
                    <span class="elementor-button-icon elementor-align-icon-{{ settings.icon_align }}">
                        <# if ( iconHTML && iconHTML.rendered && ( ! settings.icon || migrated ) ) { #>
                        {{{ iconHTML.value }}}
                        <# } else { #>
                        <i class="{{ settings.icon }}" aria-hidden="true"></i>
                        <# } #>
                    </span>
                    <# } #>
                    <span {{{ view.getRenderAttributeString( 'text' ) }}}>{{{ settings.button_text }}}</span>
                </span>
            </button>
        </div>
        <?php
    }
}