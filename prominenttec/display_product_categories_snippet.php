<?php


function wc_product_categories_links_shortcode() {
    if (!is_product()) return '';

    global $product;
    $categories = get_the_terms($product->get_id(), 'product_cat');

    if (empty($categories) || is_wp_error($categories)) return '';

    $category_links = array();

    foreach ($categories as $category) {
        $link = get_term_link($category);
        if (!is_wp_error($link)) {
            $category_links[] = '<a href="' . esc_url($link) . '">' . esc_html($category->name) . '</a>';
        }
    }
	// Build output
    $label = ( count( $category_links ) > 1 ) ? 'Categories' : 'Category';
    $output = $label . ': ' . implode( ', ', $category_links );
	
    return $output;
}
add_shortcode('product_categories_links', 'wc_product_categories_links_shortcode');


?>