<?php

if (!defined('ABSPATH')) exit;

if (!function_exists('sb_get_term_ancestors_chain')) {
  function sb_get_term_ancestors_chain($term, $taxonomy) {
    $chain = [];
    if (!$term || is_wp_error($term)) return $chain;
    $ancestors = array_reverse(get_ancestors($term->term_id, $taxonomy));
    foreach ($ancestors as $ancestor_id) {
      $ancestor = get_term($ancestor_id, $taxonomy);
      if (!is_wp_error($ancestor) && $ancestor && !empty($ancestor->name)) {
        $chain[] = [
          'label' => $ancestor->name,
          'url'   => get_term_link($ancestor, $taxonomy),
        ];
      }
    }
    return $chain;
  }
}

if (!function_exists('sb_get_page_ancestors_chain')) {
  function sb_get_page_ancestors_chain($post_id) {
    $chain = [];
    $ancestors = array_reverse(get_post_ancestors($post_id));
    foreach ($ancestors as $ancestor_id) {
      $chain[] = [
        'label' => get_the_title($ancestor_id),
        'url'   => get_permalink($ancestor_id),
      ];
    }
    return $chain;
  }
}

if (!function_exists('sb_primary_post_category')) {
  function sb_primary_post_category($post_id) {
    // Yoast primary category support (if present)
    if (class_exists('WPSEO_Primary_Term')) {
      $wpseo_primary_term = new WPSEO_Primary_Term('category', $post_id);
      $primary_term_id = $wpseo_primary_term->get_primary_term();
      if ($primary_term_id && !is_wp_error($primary_term_id)) {
        $term = get_term($primary_term_id, 'category');
        if ($term && !is_wp_error($term)) return $term;
      }
    }
    // Fallback: first category
    $cats = get_the_category($post_id);
    return !empty($cats) ? $cats[0] : null;
  }
}

if (!function_exists('sb_build_breadcrumb_trail')) {
  function sb_build_breadcrumb_trail($atts = []) {
    $a = shortcode_atts([
      'sep'          => '/',
      'home_label'   => 'Home',
      'show_home'    => '1',
      'bold_current' => '1',
    ], $atts, 'smart_breadcrumb');

    $trail = [];
    $sep   = ' ' . esc_html($a['sep']) . ' ';

    // Home
    if ($a['show_home'] === '1' && !is_front_page()) {
      $trail[] = [
        'label' => $a['home_label'],
        'url'   => home_url('/'),
      ];
    }

    // Front page only (no trail)
    if (is_front_page()) {
      return '';
    }

    // Blog home (posts page)
    if (is_home()) {
      $trail[] = ['label' => get_the_title(get_option('page_for_posts')) ?: __('Blog', 'smart-breadcrumbs'), 'url' => ''];
      return $trail;
    }

    // WooCommerce shop page reference (even if inactive it’s harmless)
    $shop_id = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;

    // Singular
    if (is_singular()) {
      global $post;
      $post_type = get_post_type($post);

      if ($post_type === 'post') {
        // Blog home
        $posts_page_id = (int) get_option('page_for_posts');
        if ($posts_page_id) {
          $trail[] = ['label' => get_the_title($posts_page_id), 'url' => get_permalink($posts_page_id)];
        }

        // Category chain
        $primary = sb_primary_post_category($post->ID);
        if ($primary) {
          $trail = array_merge($trail, sb_get_term_ancestors_chain($primary, 'category'));
          $trail[] = ['label' => $primary->name, 'url' => get_term_link($primary)];
        }

        // Current post
        $trail[] = ['label' => get_the_title($post->ID), 'url' => ''];

      } elseif ($post_type === 'product') {
        // WooCommerce shop page
        if ($shop_id && $shop_id > 0) {
          $trail[] = ['label' => get_the_title($shop_id), 'url' => get_permalink($shop_id)];
        }

        // Product category chain (take first assigned cat)
        $terms = get_the_terms($post->ID, 'product_cat');
        if ($terms && !is_wp_error($terms)) {
          // Prefer the "deepest" term to get full chain
          usort($terms, function($a,$b){ return count(get_ancestors($a->term_id, 'product_cat')) <=> count(get_ancestors($b->term_id, 'product_cat')); });
          $term = end($terms);
          $trail = array_merge($trail, sb_get_term_ancestors_chain($term, 'product_cat'));
          $trail[] = ['label' => $term->name, 'url' => get_term_link($term)];
        }

        // Current product
        $trail[] = ['label' => get_the_title($post->ID), 'url' => ''];

      } elseif ($post_type === 'page') {
        // Page ancestors
        $trail = array_merge($trail, sb_get_page_ancestors_chain($post->ID));
        $trail[] = ['label' => get_the_title($post->ID), 'url' => ''];

      } else {
        // Custom post type archive link if exists
        $obj = get_post_type_object($post_type);
        if ($obj && !empty($obj->has_archive)) {
          $trail[] = [
            'label' => $obj->labels->name,
            'url'   => get_post_type_archive_link($post_type),
          ];
        }
        // Taxonomy terms (pick first public)
        $taxes = get_object_taxonomies($post_type, 'objects');
        foreach ($taxes as $tax) {
          if (!$tax->public) continue;
          $terms = get_the_terms($post->ID, $tax->name);
          if ($terms && !is_wp_error($terms)) {
            // Pick one term (deepest) to build chain
            usort($terms, function($a,$b){ return count(get_ancestors($a->term_id, $a->taxonomy)) <=> count(get_ancestors($b->term_id, $b->taxonomy)); });
            $term = end($terms);
            $trail = array_merge($trail, sb_get_term_ancestors_chain($term, $tax->name));
            $trail[] = ['label' => $term->name, 'url' => get_term_link($term)];
            break;
          }
        }
        // Current post
        $trail[] = ['label' => get_the_title($post->ID), 'url' => ''];
      }

      return $trail;
    }

    // Archives
    if (is_post_type_archive()) {
      $obj = get_post_type_object(get_query_var('post_type'));
      if ($obj) $trail[] = ['label' => $obj->labels->name, 'url' => ''];
      return $trail;
    }

    if (is_tax() || is_category() || is_tag()) {
      $term = get_queried_object();
      if ($term && !is_wp_error($term)) {
        // Woo: add shop before product tax archives
        if (function_exists('is_product_category') && (is_product_category() || is_product_tag())) {
          if ($shop_id && $shop_id > 0) {
            $trail[] = ['label' => get_the_title($shop_id), 'url' => get_permalink($shop_id)];
          }
        }
        $trail = array_merge($trail, sb_get_term_ancestors_chain($term, $term->taxonomy));
        $trail[] = ['label' => $term->name, 'url' => ''];
      }
      return $trail;
    }

    if (is_author()) {
      $trail[] = ['label' => sprintf(__('Author: %s', 'smart-breadcrumbs'), get_the_author()), 'url' => ''];
      return $trail;
    }

    if (is_date()) {
      if (is_year())   $trail[] = ['label' => get_the_date(_x('Y', 'yearly archives date format')), 'url' => ''];
      if (is_month())  $trail[] = ['label' => get_the_date(_x('F Y', 'monthly archives date format')), 'url' => ''];
      if (is_day())    $trail[] = ['label' => get_the_date(_x('F j, Y', 'daily archives date format')), 'url' => ''];
      return $trail;
    }

    if (is_search()) {
      $trail[] = ['label' => sprintf(__('Search: %s', 'smart-breadcrumbs'), get_search_query()), 'url' => ''];
      return $trail;
    }

    if (is_404()) {
      $trail[] = ['label' => __('404 Not Found', 'smart-breadcrumbs'), 'url' => ''];
      return $trail;
    }

    return $trail;
  }
}

if (!function_exists('sb_render_breadcrumb')) {
  function sb_render_breadcrumb($atts = []) {
    $trail = sb_build_breadcrumb_trail($atts);
    if (empty($trail)) return '';

    $a = shortcode_atts([
      'sep'          => '/',
      'bold_current' => '1',
      'aria_label'   => 'Breadcrumb',
    ], $atts, 'smart_breadcrumb');

    $sep = ' ' . esc_html($a['sep']) . ' ';

    $html  = '<nav class="sb-breadcrumb" aria-label="'.esc_attr($a['aria_label']).'">';
    $html .= '<ol itemscope itemtype="https://schema.org/BreadcrumbList">';

    $i = 1;
    $count = count($trail);
    foreach ($trail as $crumb) {
      $is_last = ($i === $count);
      $html .= '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
      if (!empty($crumb['url']) && !$is_last) {
        $html .= '<a itemprop="item" href="'.esc_url($crumb['url']).'"><span itemprop="name">'.esc_html($crumb['label']).'</span></a>';
      } else {
        $current_class = ($a['bold_current'] === '1') ? ' class="sb-current"' : '';
        $html .= '<span'.$current_class.' itemprop="name">'.esc_html($crumb['label']).'</span>';
      }
      $html .= '<meta itemprop="position" content="'.$i.'" />';
      $html .= '</li>';
      if (!$is_last) $html .= '<span class="sb-sep">'.$sep.'</span>';
      $i++;
    }

    $html .= '</ol></nav>';

    return $html;
  }
}

add_shortcode('smart_breadcrumb', 'sb_render_breadcrumb');

// Minimal CSS (enqueue inline so it works everywhere, including Elementor preview)
add_action('wp_enqueue_scripts', function () {
  $css = "
  .sb-breadcrumb { font-size:14px; color:#7a7a7a; }
  .sb-breadcrumb ol { list-style:none; margin:0; padding:0; display:flex; align-items:center; flex-wrap:wrap; }
  .sb-breadcrumb li { display:inline-flex; align-items:center; }
  .sb-breadcrumb .sb-sep { margin: 0 6px; color:#bfbfbf; }
  .sb-breadcrumb a { text-decoration:none !important; font-size: 14px !important; font-family: 'Urbanist' !important; font-weight:700; color:#1e293b; }
  .sb-breadcrumb a:hover { color:#000000; }
  .sb-breadcrumb .sb-current { font-weight:700; color:#111; }
  ";
  wp_register_style('smart-breadcrumbs', false);
  wp_enqueue_style('smart-breadcrumbs');
  wp_add_inline_style('smart-breadcrumbs', $css);
}, 20);
