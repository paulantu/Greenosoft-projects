<?php

function custom_wc_category_grid_shortcode() {
    // Get all product categories
    $args = array(
        'taxonomy'   => 'product_cat',
        'orderby'    => 'name',
        'hide_empty' => false,
    );
    $product_categories = get_terms($args);

    ob_start();
    ?>
    <div class="wc-category-grid">
        <?php foreach ($product_categories as $category) :
            $thumbnail_id = get_term_meta($category->term_id, 'thumbnail_id', true);
            $image_url = wp_get_attachment_url($thumbnail_id);
            $link = get_term_link($category);
        ?>
            <a href="<?php echo esc_url($link); ?>" class="wc-category-box">
				<div class="wc-category-image">
                <?php if ($image_url): ?>
                    <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($category->name); ?>">
                <?php else: ?>
                    <img src="<?php echo wc_placeholder_img_src(); ?>" alt="Placeholder">
                <?php endif; ?>
				</div>
				<div class="wc-category-content">
                	<div class="wc-category-name"><?php echo esc_html($category->name); ?></div>
                	<div class="wc-category-count"><?php echo esc_html($category->count); ?> Products</div>
				</div>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('wc_category_grid', 'custom_wc_category_grid_shortcode');