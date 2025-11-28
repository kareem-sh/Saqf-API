<?php

/**
 * Plugin Name: Saqf Directory Posts API
 * Version: 1.6.0
 */

defined('ABSPATH') || exit;

define('DIRECTORY_API_KEY', '9a491295fdc9133941d9da1976ccfd234d9d10548bf1339f857441fc1b71e643');

/**
 * CORS Headers Setup
 */
add_action('rest_api_init', function () {
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
    add_filter('rest_pre_serve_request', 'saqf_posts_cors_headers');
});

function saqf_posts_cors_headers($value)
{
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: x-api-key, Authorization, Content-Type, X-Requested-With');
    return $value;
}

/**
 * Register POSTS endpoint with OPTIONS support
 */
add_action('rest_api_init', function () {
    register_rest_route('directory/v3', '/posts', [
        'methods'  => ['GET', 'OPTIONS'],
        'callback' => function ($request) {
            // Handle OPTIONS request
            if ($request->get_method() === 'OPTIONS') {
                return new WP_REST_Response(null, 200);
            }
            // Handle GET request
            return saqf_get_directory_posts($request);
        },
        'permission_callback' => function ($request) {
            if ($request->get_method() === 'OPTIONS') {
                return true;
            }
            return validate_api_key_posts($request);
        }
    ]);
});

function validate_api_key_posts($request)
{
    // DEVELOPMENT MODE - No API key required
    return true;

    // PRODUCTION MODE - Uncomment below to enable API key validation

    // $provided_key = $request->get_header('x-api-key');
    // if (empty($provided_key)) {
    //     return new WP_Error('missing_api_key', 'API key is required', ['status' => 401]);
    // }

    // if (hash_equals(DIRECTORY_API_KEY, (string)$provided_key)) {
    //     return true;
    // } else {
    //     return new WP_Error('invalid_api_key', 'Invalid API key', ['status' => 403]);
    // }
}


/**
 * MAIN HANDLER: /posts endpoint
 */
function saqf_get_directory_posts(WP_REST_Request $request)
{
    $per_page = min(50, max(1, intval($request->get_param('per_page') ?? 50)));
    $page     = max(1, intval($request->get_param('page') ?? 1));

    $title    = sanitize_text_field($request->get_param('title'));
    $cat_name = sanitize_text_field($request->get_param('directory_dir_cat'));
    $slug     = sanitize_text_field($request->get_param('term_slug'));
    $address  = sanitize_text_field($request->get_param('display_address'));

    $args = [
        'post_type'      => 'directory_dir_ltg',
        'post_status'    => 'publish',
        'posts_per_page' => $per_page,
        'paged'          => $page,
        's'              => $title,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => false
    ];

    /**
     * TAXONOMY FILTERS - BOTH APPLIED WITH AND RELATION
     */
    $tax_queries = [];

    if (!empty($cat_name)) {
        $tax_queries[] = [
            'taxonomy' => 'directory_dir_cat',
            'field'    => 'name',
            'terms'    => $cat_name
        ];
    }

    if (!empty($slug)) {
        $tax_queries[] = [
            'taxonomy' => 'directory_dir_cat',
            'field'    => 'slug',
            'terms'    => $slug
        ];
    }

    if (count($tax_queries) > 0) {
        if (count($tax_queries) > 1) {
            $args['tax_query'] = [
                'relation' => 'AND',
                $tax_queries[0],
                $tax_queries[1]
            ];
        } else {
            $args['tax_query'] = $tax_queries;
        }
    }

    $query = new WP_Query($args);

    $posts = [];

    foreach ($query->posts as $post) {

        $meta = saqf_format_meta(get_post_meta($post->ID));
        $taxonomy = saqf_get_taxonomy_details($post->ID);
        $attachments = saqf_get_attachments($post->ID);

        /**
         * ADDRESS FILTERING
         */
        if (!empty($address)) {
            $stored = strtolower(trim($meta['_drts_location_address']['display_address'] ?? ''));

            if (strpos($stored, strtolower($address)) === false) {
                continue; // Skip post
            }
        }

        $posts[] = [
            'id'              => (int) $post->ID,
            'title'           => html_entity_decode(get_the_title($post)),
            'content'         => apply_filters('the_content', $post->post_content),
            'excerpt'         => apply_filters('the_excerpt', $post->post_excerpt),
            'date'            => $post->post_date,
            'author'          => get_the_author_meta('display_name', $post->post_author),
            'status'          => $post->post_status,
            'type'            => $post->post_type,
            'slug'            => $post->post_name,
            'featured_image'  => get_the_post_thumbnail_url($post->ID, 'full'),
            'meta'            => $meta,
            'taxonomy_details' => $taxonomy,
            'attachments'     => $attachments,
            'link'            => get_permalink($post)
        ];
    }

    return [
        'total' => (int) $query->found_posts,
        'pages' => (int) $query->max_num_pages,
        'posts' => array_values($posts)
    ];
}




/**
 * META CLEANER WITH FIELD KEY STORAGE
 */
function saqf_format_meta($meta)
{
    $clean = [];
    $location_field_key = null;

    foreach ($meta as $key => $value) {
        $clean[$key] = maybe_unserialize($value[0]);
    }

    foreach ($clean as $key => $val) {

        if ($key === '__drts_location_address' && is_string($val)) {
            $location_field_key = $val;
        }
    }

    foreach ($clean as $key => $val) {
        if (
            strpos($key, '_edit_') === 0 ||
            strpos($key, '_acf_') === 0 ||
            strpos($key, 'field_') === 0 ||
            strpos($key, '__') === 0
        ) {
            unset($clean[$key]);
        }
    }

    // Structure Google Map Field
    if (!empty($clean['_drts_location_address'])) {

        $loc = $clean['_drts_location_address'];

        if (is_array($loc)) {
            $clean['_drts_location_address'] = [
                'display_address' => $loc['address'] ?? '',
                'latitude'        => isset($loc['lat']) ? (string)$loc['lat'] : '',
                'longitude'       => isset($loc['lng']) ? (string)$loc['lng'] : ''
            ];
        } elseif (is_string($loc)) {
            $clean['_drts_location_address'] = [
                'display_address' => $loc,
                'latitude'        => '',
                'longitude'       => ''
            ];
        }
    }

    if (!isset($clean['_drts_location_address'])) {
        $clean['_drts_location_address'] = [
            'display_address' => '',
            'latitude'        => '',
            'longitude'       => ''
        ];
    }

    if ($location_field_key) {
        $clean['_custom_field_key'] = $location_field_key;
    }

    return $clean;
}





/**
 * TAXONOMY FORMATTER
 */
function saqf_get_taxonomy_details($post_id)
{
    $terms = get_the_terms($post_id, 'directory_dir_cat');
    $output = [];

    if (!empty($terms) && !is_wp_error($terms)) {
        foreach ($terms as $term) {
            $output[] = saqf_format_term($term);
        }
    }

    return $output;
}


function saqf_format_term($term)
{
    $meta = [];

    foreach (get_term_meta($term->term_id) as $k => $v) {
        $meta[$k] = maybe_unserialize($v[0]);
    }

    return [
        'term_id' => (int) $term->term_id,
        'term_slug' => $term->slug,
        'term_title' => $term->name,
        'term_parent' => (int) $term->parent,
        'entity_term_content_count' => (int) $term->count,
        'meta' => $meta,
        'link' => get_term_link($term)
    ];
}



/**
 * ATTACHMENTS
 */
function saqf_get_attachments($post_id)
{
    $attachments = [];

    $media = get_children([
        'post_parent' => $post_id,
        'post_type'   => 'attachment'
    ]);

    foreach ($media as $item) {
        $attachments[] = wp_get_attachment_url($item->ID);
    }

    return $attachments;
}
