<?php

/**
 * Plugin Name: Saqf Directory Taxonomy API
 */

defined('ABSPATH') || exit;

/**
 * CORS Headers Setup
 */
add_action('rest_api_init', function () {
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
    add_filter('rest_pre_serve_request', 'saqf_taxonomy_cors_headers');
});

function saqf_taxonomy_cors_headers($value)
{
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: x-api-key, Authorization, Content-Type, X-Requested-With');

    return $value;
}

/**
 * Register TAXONOMY endpoint with OPTIONS support
 */
add_action('rest_api_init', function () {
    register_rest_route('directory/v3', '/taxonomy', [
        'methods'  => ['GET', 'OPTIONS'],
        'callback' => function ($request) {
            // Handle OPTIONS request
            if ($request->get_method() === 'OPTIONS') {
                return new WP_REST_Response(null, 200);
            }
            // Handle GET request
            return saqf_get_taxonomy_terms($request);
        },
        'permission_callback' => '__return_true'
    ]);
});

function saqf_get_taxonomy_terms($request = null)
{
    $terms = get_terms([
        'taxonomy'   => 'directory_dir_cat',
        'hide_empty' => false
    ]);

    if (is_wp_error($terms)) {
        return new WP_REST_Response(['error' => 'Invalid taxonomy'], 400);
    }

    $response = [];

    foreach ($terms as $term) {
        $meta = [];

        foreach (get_term_meta($term->term_id) as $k => $v) {
            $meta[$k] = maybe_unserialize($v[0]);
        }

        $response[] = [
            'term_id' => $term->term_id,
            'term_slug' => $term->slug,
            'term_title' => $term->name,
            'term_parent' => $term->parent,
            'entity_term_content_count' => $term->count,
            'meta' => $meta,
            'link' => get_term_link($term)
        ];
    }

    return $response;
}
