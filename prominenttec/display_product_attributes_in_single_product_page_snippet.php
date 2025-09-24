<?php

function display_product_attributes_shortcode() {
    global $product;

    if ( ! is_a( $product, 'WC_Product' ) ) {
        return '';
    }

    $attributes = $product->get_attributes();

    if ( empty( $attributes ) ) {
        return '<p>No attributes found for this product.</p>';
    }

    $output = '<ul class="product-attributes">';

    foreach ( $attributes as $attribute ) {
        if ( $attribute->is_taxonomy() ) {
            $terms = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );
            $output .= '<li><strong>' . wc_attribute_label( $attribute->get_name() ) . ':</strong> ' . implode( ', ', $terms ) . '</li>';
        } else {
            $output .= '<li><strong>' . wc_attribute_label( $attribute->get_name() ) . ':</strong> ' . esc_html( $attribute->get_options()[0] ) . '</li>';
        }
    }

    $output .= '</ul>';

    return $output;
}
add_shortcode( 'product_attributes', 'display_product_attributes_shortcode' );