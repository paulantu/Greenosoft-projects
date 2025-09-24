<?php

function list_all_categories_with_archive_style() {
    $categories = get_categories(array(
        'hide_empty' => false, // change to true to hide empty categories
    ));

    if (empty($categories)) {
        return '<p>No categories found.</p>';
    }

    $output = '<div class="category-archive-grid">';

    foreach ($categories as $category) {
        $category_link = esc_url(get_category_link($category->term_id));
        $category_name = esc_html($category->name);
        $category_count = intval($category->count);

        $output .= '<div class="category-card">';
        $output .= '<a href="' . $category_link . '">';
        $output .= '<div class="category-card-inner">';
        $output .= '<h3 class="category-title">' . $category_name . '</h3>';
        $output .= '<span class="category-count">(' . $category_count . ')</span>';
        $output .= '</div>';
        $output .= '</a>';
        $output .= '</div>';
    }

    $output .= '</div>';
    return $output;
}
add_shortcode('all_category_archive_style', 'list_all_categories_with_archive_style');