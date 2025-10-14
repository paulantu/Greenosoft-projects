<?php
/**
 * Priority Product Query for WooCommerce with ACF
 * 
 * This code prioritizes products that have the "priority_first" checkbox enabled
 * to appear first in shop/category/archive pages, then shows other products.
 */

add_filter('posts_clauses', 'custom_priority_products_query', 10, 2);

function custom_priority_products_query($clauses, $query) {
    // Only run on frontend and main query
    if (is_admin() || !$query->is_main_query()) {
        return $clauses;
    }
    
    // Only run on shop and product taxonomy pages (categories, tags, attributes)
    if (!(is_shop() || is_product_taxonomy())) {
        return $clauses;
    }
    
    global $wpdb;
    
    // Meta key for ACF checkbox field
    $meta_key = 'priority_first';
    
    // Check if JOIN already contains our meta table to avoid duplicates
    $join_needed = strpos($clauses['join'], "AS pm_priority") === false;
    
    if ($join_needed) {
        // LEFT JOIN postmeta for priority field
        // Using LEFT JOIN ensures products without the meta field are still included
        $clauses['join'] .= $wpdb->prepare(
            " LEFT JOIN {$wpdb->postmeta} AS pm_priority 
              ON pm_priority.post_id = {$wpdb->posts}.ID 
              AND pm_priority.meta_key = %s",
            $meta_key
        );
    }
    
    
    // Order priority products first
    // COALESCE handles NULL values, treating them as empty string
    $priority_order = "
        CASE 
            WHEN pm_priority.meta_value = '1' THEN 0
            WHEN pm_priority.meta_value IS NOT NULL AND pm_priority.meta_value != '' THEN 0
            ELSE 1 
        END ASC
    ";
    
    // Preserve existing ORDER BY clauses (like WooCommerce sorting)
    // Priority order is prepended, so priority products come first,
    // then WooCommerce sorting applies within each group
    if (!empty($clauses['orderby'])) {
        $clauses['orderby'] = $priority_order . ', ' . $clauses['orderby'];
    } else {
        // Fallback: if no order by exists, order by date
        $clauses['orderby'] = $priority_order . ', ' . $wpdb->posts . '.post_date DESC';
    }
    
    return $clauses;
}





/**
 * Admin Column to Show Priority Status (Optional Enhancement)
 */
add_filter('manage_edit-product_columns', 'add_priority_column');
function add_priority_column($columns) {
    // Add column after title
    $new_columns = array();
    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key === 'name') {
            $new_columns['priority_first'] = __('Priority', 'woocommerce');
        }
    }
    return $new_columns;
}

add_action('manage_product_posts_custom_column', 'show_priority_column_content', 10, 2);
function show_priority_column_content($column, $post_id) {
    if ($column === 'priority_first') {
        $priority = get_field('priority_first', $post_id);
        if ($priority == '1' || $priority === true) {
            echo '<span style="color: green; font-weight: bold;">★ Priority</span>';
        } else {
            echo '<span style="color: #ccc;">—</span>';
        }
    }
}

// Make the column sortable
add_filter('manage_edit-product_sortable_columns', 'make_priority_column_sortable');
function make_priority_column_sortable($columns) {
    $columns['priority_first'] = 'priority_first';
    return $columns;
}
