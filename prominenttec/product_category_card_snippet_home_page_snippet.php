<?php

// [category_card_grid] — product category cards with safe image meta lookup
if ( ! function_exists( 'custom_woocommerce_category_grid' ) ) {
    function custom_woocommerce_category_grid( $atts ) {
        $terms = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ) );

        if ( is_wp_error( $terms ) || empty( $terms ) ) {
            return '';
        }

        $output = '<div class="custom-category-grid">';

        foreach ( $terms as $term ) {
            // --- IMAGE (SCF if available, else native term meta) ---
            $image_url = '';

            // Try Smart Custom Fields only if present
            if ( class_exists( 'SCF' ) && method_exists( 'SCF', 'get_term_meta' ) ) {
                $scf_value = SCF::get_term_meta( $term->term_id, 'category_image' );
                if ( is_array( $scf_value ) ) {
                    $scf_value = reset( $scf_value );
                }
                if ( is_numeric( $scf_value ) ) {
                    $image_url = wp_get_attachment_image_url( (int) $scf_value, 'medium' );
                } elseif ( is_string( $scf_value ) ) {
                    $image_url = $scf_value; // assume URL
                }
            }

            // Fallback: native term meta
            if ( ! $image_url ) {
                $meta = get_term_meta( $term->term_id, 'category_image', true );
                if ( $meta ) {
                    if ( is_numeric( $meta ) ) {
                        $image_url = wp_get_attachment_image_url( (int) $meta, 'medium' );
                    } elseif ( is_string( $meta ) ) {
                        $image_url = $meta; // assume URL
                    }
                }
            }

            $image_tag = $image_url
                ? '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $term->name ) . '">'
                : '';

            // --- LINK ---
            $term_link = get_term_link( $term );
            if ( is_wp_error( $term_link ) ) {
                continue;
            }

            // --- CARD ---
            $output .= '
                <div class="category-card">
                    <a href="' . esc_url( $term_link ) . '">
                        <div class="card-image">' . $image_tag . '</div>
                        <div class="card-content">
                            <h3>' . esc_html( $term->name ) . '</h3>
                            <p>' . intval( $term->count ) . ' ' . _n( 'product', 'products', (int) $term->count, 'textdomain' ) . '</p>
                        </div>
                    </a>
                </div>
            ';
        }

        $output .= '</div>';
        return $output;
    }
}
add_shortcode( 'category_card_grid', 'custom_woocommerce_category_grid' );
