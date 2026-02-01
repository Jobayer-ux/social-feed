<?php
/**
 * Plugin Name: Social Feed
 * Description: A dynamic, professional Gutenberg block to display social media feeds (YouTube, etc.).
 * Version: 1.0.0
 * Author:jobayer
 * Text Domain: social-feed
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define Constants
define( 'SOCIAL_FEED_PATH', plugin_dir_path( __FILE__ ) );
define( 'SOCIAL_FEED_URL', plugin_dir_url( __FILE__ ) );
define( 'SOCIAL_FEED_VERSION', '1.0.0' );

// Include Admin Dashboard
if ( is_admin() ) {
    require_once SOCIAL_FEED_PATH . 'admin/dashboard.php';
}

/**
 * Register the block and assets.
 */
function social_feed_block_init() {
	register_block_type( __DIR__ . '/build', array(
		'render_callback' => 'social_feed_render_callback',
	) );
}
add_action( 'init', 'social_feed_block_init' );

// ... (Previous logic) ...

/**
 * Shared Helper: Fetch YouTube Data
 */
function social_feed_get_youtube_items( $api_key, $channel_id, $count, $page_token = '', $search_term = '' ) {
    if ( empty( $api_key ) || empty( $channel_id ) ) {
        return array();
    }

    $transient_key = 'sf_yt_v2_' . md5( $channel_id . $count . $page_token . $search_term );
    $cached_data = get_transient( $transient_key );

    if ( false !== $cached_data ) {
        return $cached_data;
    }

    $api_params = array(
        'part'      => 'snippet',
        'channelId' => $channel_id,
        'maxResults'=> $count,
        'key'       => $api_key,
        'type'      => 'video',
        'order'     => !empty($search_term) ? 'relevance' : 'date',
    );

    if ( ! empty( $page_token ) ) {
        $api_params['pageToken'] = $page_token;
    }

    if ( ! empty( $search_term ) ) {
        $api_params['q'] = $search_term;
    }

    $api_url = add_query_arg( $api_params, 'https://www.googleapis.com/youtube/v3/search' );

    $response = wp_remote_get( $api_url );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( isset( $data['error'] ) ) {
        return new WP_Error( 'youtube_api_error', $data['error']['message'] ?? 'Unknown API Error' );
    }

    $items = isset( $data['items'] ) ? $data['items'] : array();
    $next_page = isset( $data['nextPageToken'] ) ? $data['nextPageToken'] : '';

    $result = array( 
        'items' => $items,
        'nextPageToken' => $next_page
    );

    if ( ! empty( $items ) ) {
        set_transient( $transient_key, $result, 30 * MINUTE_IN_SECONDS );
        return $result;
    }

    return array( 'items' => array(), 'nextPageToken' => '' );
}

/**
 * Shared Helper: Fetch Facebook Data
 */
function social_feed_get_facebook_items( $page_id, $access_token, $count, $search_term = '' ) {
    if ( empty( $page_id ) || empty( $access_token ) ) {
        return array();
    }

    // DEMO DATA MODE
    if ( $access_token === 'demo' ) {
        $items = array();
        for( $i = 0; $i < $count; $i++ ) {
            $title = 'Demo Facebook Post ' . ($i + 1);
            $desc = 'This is a demo description for the Facebook feed to test the layout and styles without an API token.';
            
            // Basic filtering for demo
            if ( !empty($search_term) && stripos($title, $search_term) === false && stripos($desc, $search_term) === false ) {
                continue; 
            }

            $items[] = array(
                'id' => array( 'videoId' => '', 'fbId' => 'demo_' . $i ),
                'snippet' => array(
                    'title'       => $title,
                    'description' => $desc,
                    'publishedAt' => date('c', strtotime("-" . $i . " days")),
                    'thumbnails'  => array(
                        'medium' => array( 'url' => 'https://picsum.photos/400/300?random=' . $i )
                    ),
                    'resourceId'  => array( 'videoId' => '' ),
                ),
                'permalink' => '#',
                'type' => 'facebook'
            );
        }
        return array( 'items' => $items, 'nextPageToken' => '' );
    }

    $transient_key = 'sf_fb_' . md5( $page_id . $count . $search_term );
    $cached_data = get_transient( $transient_key );

    if ( false !== $cached_data ) {
        return $cached_data;
    }

    // Graph API: /posts?fields=id,message,full_picture,permalink_url,created_time
    // Note: Graph API public search is deprecated. We must fetch posts and filter manually or fetch more and filter.
    // For V1, filtering the returned batch.
    $api_url = add_query_arg( array(
        'fields'       => 'id,message,full_picture,permalink_url,created_time',
        'limit'        => $count * 2, // Fetch double to increase chance of matches after filtering
        'access_token' => $access_token,
    ), "https://graph.facebook.com/v18.0/{$page_id}/posts" );

    $response = wp_remote_get( $api_url );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( isset( $data['error'] ) ) {
        return new WP_Error( 'facebook_api_error', $data['error']['message'] ?? 'Unknown FB API Error' );
    }

    $raw_items = isset( $data['data'] ) ? $data['data'] : array();
    $items = array();

    // Normalize Data to match YouTube structure approx
    foreach ( $raw_items as $item ) {
        $message = isset($item['message']) ? $item['message'] : '';
        
        // Manual Filtering
        if ( !empty($search_term) && stripos($message, $search_term) === false ) {
            continue;
        }

        $items[] = array(
            'id' => array( 'videoId' => '', 'fbId' => $item['id'] ), // fbId for uniqueness
            'snippet' => array(
                'title' => !empty($message) ? wp_trim_words($message, 10) : 'Facebook Post',
                'description' => $message,
                'publishedAt' => $item['created_time'],
                'thumbnails' => array(
                    'medium' => array( 'url' => isset($item['full_picture']) ? $item['full_picture'] : '' )
                ),
                'resourceId'  => array( 'videoId' => '' ), // Dummy
            ),
            'permalink' => isset($item['permalink_url']) ? $item['permalink_url'] : '#',
            'type' => 'facebook'
        );
        
        if ( count($items) >= $count ) break;
    }

    $result = array( 
        'items' => $items,
        'nextPageToken' => '' // Pagination not implemented for FB yet in this iteration
    );

    if ( ! empty( $items ) ) {
        set_transient( $transient_key, $result, 30 * MINUTE_IN_SECONDS );
        return $result;
    }

    return array( 'items' => array(), 'nextPageToken' => '' );
}

/**
 * Render Item HTML
 */
function social_feed_render_card( $post, $attributes ) {
    $type = $post['type'] ?? 'youtube';
    $snippet = $post['snippet'];
    
    if ( $type === 'facebook' ) {
        $video_id = $post['id']['fbId'];
        $video_url = $post['permalink'];
        $thumbnail = $snippet['thumbnails']['medium']['url'] ?? '';
        $title = $snippet['title'];
        $date = date_i18n( get_option( 'date_format' ), strtotime( $snippet['publishedAt'] ) );
        $desc = $snippet['description'];
        $lightbox_class = ''; // No lightbox for FB currently, just link
    } else {
        // YouTube
        $video_id = $post['id']['videoId'];
        $video_url = 'https://www.youtube.com/watch?v=' . $video_id;
        $thumbnail = $snippet['thumbnails']['medium']['url'] ?? '';
        $title = $snippet['title'];
        $date = date_i18n( get_option( 'date_format' ), strtotime( $snippet['publishedAt'] ) );
        $desc = $snippet['description'];
        $lightbox_class = 'social-feed-lightbox-trigger';
    }

    $imageHeight = $attributes['imageHeight'] ?? 200;
    $layout = $attributes['layout'] ?? 'grid';
    $cardStyle = $attributes['cardStyle'] ?? 'classic';
    $showDate = $attributes['showDate'] ?? true;
    $showDescription = $attributes['showDescription'] ?? true;
    $showButton = $attributes['showButton'] ?? true;

    $img_style = ($layout === 'list') ? '' : "height: {$imageHeight}px;";

    ob_start();
    ?>
    <article class="social-card style-<?php echo esc_attr( $cardStyle ); ?>">
        <div class="social-card__image-wrapper" style="<?php echo esc_attr( $img_style ); ?>">
            <?php if ( $thumbnail ) : ?>
                <a href="<?php echo esc_url( $video_url ); ?>" class="<?php echo esc_attr($lightbox_class); ?>" data-video-id="<?php echo esc_attr( $video_id ); ?>" target="_blank" rel="noopener noreferrer">
                    <img src="<?php echo esc_url( $thumbnail ); ?>" alt="<?php echo esc_attr( $title ); ?>" class="social-card__image">
                </a>
            <?php else : ?>
                <div class="social-card__no-image" style="height: 100%; background: #eee;"></div>
            <?php endif; ?>
        </div>
        <div class="social-card__content">
            <h3 class="social-card__title">
                <a href="<?php echo esc_url( $video_url ); ?>" class="<?php echo esc_attr($lightbox_class); ?>" data-video-id="<?php echo esc_attr( $video_id ); ?>" target="_blank" rel="noopener noreferrer">
                    <?php echo esc_html( $title ); ?>
                </a>
            </h3>
            <?php if ( $showDate ) : ?>
                <time class="social-card__date"><?php echo esc_html( $date ); ?></time>
            <?php endif; ?>
            
            <?php if ( $showDescription ) : ?>
                <p class="social-card__desc"><?php echo esc_html( wp_trim_words( $desc, 20 ) ); ?></p>
            <?php endif; ?>
            
            <?php if ( $showButton ) : ?>
                <a href="<?php echo esc_url( $video_url ); ?>" class="social-card__btn <?php echo esc_attr($lightbox_class); ?>" data-video-id="<?php echo esc_attr( $video_id ); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'Watch Now', 'social-feed' ); ?>
                </a>
            <?php endif; ?>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

/**
 * Server-Side Rendering Callback
 */
function social_feed_render_callback( $attributes, $content, $block ) {
    // Global Defaults
    $global_yt_key = 'AIzaSyCkrAxoFxp8F7wR6W3YtBIs8_vC82Yqi8k';
    $global_fb_page = '123';
    $global_fb_token = 'demo';

    $api_key    = isset($attributes['apiKey']) && !empty($attributes['apiKey']) ? $attributes['apiKey'] : $global_yt_key;
    $channel_id = isset($attributes['channelId']) ? $attributes['channelId'] : ''; 
    
    $fb_page_id = isset($attributes['fbPageId']) && !empty($attributes['fbPageId']) ? $attributes['fbPageId'] : $global_fb_page;
    $fb_access_token = isset($attributes['fbAccessToken']) && !empty($attributes['fbAccessToken']) ? $attributes['fbAccessToken'] : $global_fb_token;
    
    $feed_source = isset($attributes['feedSource']) ? $attributes['feedSource'] : 'youtube';
    
    $post_count = isset($attributes['postCount']) ? $attributes['postCount'] : 6;
    
    // Defaults
    $layout          = $attributes['layout'] ?? 'grid';
    $columns         = $attributes['columns'] ?? 3;
    $gap             = $attributes['gap'] ?? 20;
    $accentColor     = $attributes['accentColor'] ?? '#ff0000';

    $data = array('items' => array(), 'nextPageToken' => '');

    if ( $feed_source === 'youtube' && !empty($api_key) && !empty($channel_id) ) {
        $data = social_feed_get_youtube_items( $api_key, $channel_id, $post_count );
    } elseif ( $feed_source === 'facebook' && !empty($fb_page_id) && !empty($fb_access_token) ) {
        $data = social_feed_get_facebook_items( $fb_page_id, $fb_access_token, $post_count );
    } elseif ( $feed_source === 'mixed' ) {
        $yt_items = array();
        $fb_items = array();

        if ( !empty($api_key) && !empty($channel_id) ) {
            $yt_data = social_feed_get_youtube_items( $api_key, $channel_id, $post_count );
            if ( !is_wp_error($yt_data) ) $yt_items = $yt_data['items'];
        }

        if ( !empty($fb_page_id) && !empty($fb_access_token) ) {
            $fb_data = social_feed_get_facebook_items( $fb_page_id, $fb_access_token, $post_count );
            if ( !is_wp_error($fb_data) ) $fb_items = $fb_data['items'];
        }

        $merged_items = array_merge( $yt_items, $fb_items );

        // Sort by Date Descending
        usort( $merged_items, function($a, $b) {
            return strtotime($b['snippet']['publishedAt']) - strtotime($a['snippet']['publishedAt']);
        });

        // Slice to post count (optional, or keep all)
        // $merged_items = array_slice( $merged_items, 0, $post_count );

        $data = array( 'items' => $merged_items, 'nextPageToken' => '' );
    } else {
        return ''; // Missing credentials
    }

    if ( is_wp_error( $data ) || empty( $data['items'] ) ) {
        return '';
    }

    $wrapper_attributes = get_block_wrapper_attributes( array(
        'class' => 'social-feed-container layout-' . $layout,
        'data-api-key' => $api_key,
        'data-channel-id' => $channel_id,
        'data-fb-page-id' => $fb_page_id,
        'data-fb-token' => $fb_access_token,
        'data-source' => $feed_source,
        'data-next-token' => $data['nextPageToken'] ?? '',
        'data-attributes' => htmlspecialchars( json_encode( $attributes ), ENT_QUOTES, 'UTF-8' ),
    ) );

    $showSearch = $attributes['showSearch'] ?? false;
    
    // Inline styles
    $style = "gap: {$gap}px; --feed-accent-color: {$accentColor};";
    if ( $layout === 'grid' ) {
        $style .= " grid-template-columns: repeat({$columns}, 1fr);";
    } elseif ( $layout === 'masonry' ) {
         // Masonry uses columns
         $style .= " column-count: {$columns}; column-gap: {$gap}px;";
    }

    ob_start();
    
    if ( $showSearch ) {
        ?>
        <div class="social-feed-search-wrapper" style="margin-bottom: 20px;">
            <input type="text" class="social-feed-search-input" placeholder="<?php esc_attr_e('Search videos or posts...', 'social-feed'); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
        </div>
        <?php
    }

    if ( $layout === 'slider' ) {
        // Swiper Markup (No Load More for slider currently, complexity wise)
        ?>
        <div <?php echo $wrapper_attributes; ?>>
            <div class="swiper" data-gap="<?php echo intval($gap); ?>" data-columns="<?php echo intval($columns); ?>" style="--feed-accent-color: <?php echo esc_attr($accentColor); ?>">
                <div class="swiper-wrapper">
                    <?php foreach ( $data['items'] as $post ) : ?>
                        <div class="swiper-slide">
                            <?php echo social_feed_render_card( $post, $attributes ); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="swiper-pagination"></div>
                <div class="swiper-button-prev"></div>
                <div class="swiper-button-next"></div>
            </div>
        </div>
        <?php
    } else {
        // Grid / List Markup
        ?>
        <div <?php echo $wrapper_attributes; ?>>
            <div class="social-feed-inner" style="<?php echo esc_attr( $style ); ?>">
                <?php foreach ( $data['items'] as $post ) : ?>
                    <div class="social-feed-item">
                        <?php echo social_feed_render_card( $post, $attributes ); ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ( ! empty( $data['nextPageToken'] ) ) : ?>
                <div class="social-feed-load-more-container" style="text-align: center; margin-top: 20px;">
                    <button class="social-feed-load-more-btn" style="background: <?php echo esc_attr( $accentColor ); ?>; color: #fff; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
                        <?php esc_html_e( 'Load More', 'social-feed' ); ?>
                    </button>
                    <span class="social-feed-loader" style="display: none;">Loading...</span>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    return ob_get_clean();
}

/**
 * Register Custom REST API Routes
 */
function social_feed_register_rest_routes() {
	register_rest_route( 'social-feed/v1', '/youtube', array(
		'methods'             => 'GET',
		'callback'            => 'social_feed_rest_get_youtube_data',
		'permission_callback' => '__return_true', 
	) );

    register_rest_route( 'social-feed/v1', '/facebook', array(
		'methods'             => 'GET',
		'callback'            => 'social_feed_rest_get_facebook_data',
		'permission_callback' => '__return_true', 
	) );
    
    register_rest_route( 'social-feed/v1', '/render-cards', array(
		'methods'             => 'POST', // Use POST to send complex attributes
		'callback'            => 'social_feed_rest_render_cards',
		'permission_callback' => '__return_true', 
	) );
}
add_action( 'rest_api_init', 'social_feed_register_rest_routes' );

function social_feed_rest_get_youtube_data( $request ) {
    // ... (existing code)
	$api_key    = $request->get_param( 'api_key' );
	$channel_id = $request->get_param( 'channel_id' );
	$count      = $request->get_param( 'count' ) ? intval( $request->get_param( 'count' ) ) : 6;

	if ( empty( $api_key ) || empty( $channel_id ) ) {
		return new WP_Error( 'missing_params', 'API Key and Channel ID are required', array( 'status' => 400 ) );
	}
    $data = social_feed_get_youtube_items( $api_key, $channel_id, $count );
    if ( is_wp_error( $data ) ) {
        return $data; 
    }
	return rest_ensure_response( $data );
}

function social_feed_rest_get_facebook_data( $request ) {
	$page_id      = $request->get_param( 'page_id' );
	$access_token = $request->get_param( 'access_token' );
	$count        = $request->get_param( 'count' ) ? intval( $request->get_param( 'count' ) ) : 6;

	if ( empty( $page_id ) || empty( $access_token ) ) {
		return new WP_Error( 'missing_params', 'Page ID and Access Token are required', array( 'status' => 400 ) );
	}
    $data = social_feed_get_facebook_items( $page_id, $access_token, $count );
    if ( is_wp_error( $data ) ) {
        return $data; 
    }
	return rest_ensure_response( $data );
}

/**
 * Render Cards AJAX Endpoint
 */
function social_feed_rest_render_cards( $request ) {
    $params = $request->get_json_params();
    $attributes = $params['attributes'] ?? array();
    
    // Global Defaults
    $global_yt_key = 'AIzaSyCkrAxoFxp8F7wR6W3YtBIs8_vC82Yqi8k';
    $global_fb_page = '123';
    $global_fb_token = 'demo';

    $api_key = $params['apiKey'] ?? '';
    if ( empty($api_key) ) $api_key = $global_yt_key;

    $channel_id = $params['channelId'] ?? '';
    
    $fb_page_id = $params['fbPageId'] ?? '';
    if ( empty($fb_page_id) ) $fb_page_id = $global_fb_page;

    $fb_access_token = $params['fbAccessToken'] ?? '';
    if ( empty($fb_access_token) ) $fb_access_token = $global_fb_token;

    $source = $attributes['feedSource'] ?? 'youtube';
    $page_token = $params['pageToken'] ?? '';
    $count = $attributes['postCount'] ?? 6;
    $search_term = $params['search'] ?? '';

    $data = array('items' => array(), 'nextPageToken' => '');

    if ( $source === 'youtube' ) {
         if ( empty( $api_key ) || empty( $channel_id ) ) {
            return new WP_Error( 'missing_params', 'Missing YouTube params', array( 'status' => 400 ) );
        }
        $data = social_feed_get_youtube_items( $api_key, $channel_id, $count, $page_token, $search_term );
    } elseif ( $source === 'facebook' ) {
        if ( empty( $fb_page_id ) || empty( $fb_access_token ) ) {
            return new WP_Error( 'missing_params', 'Missing Facebook params', array( 'status' => 400 ) );
        }
         $data = social_feed_get_facebook_items( $fb_page_id, $fb_access_token, $count, $search_term );
    } elseif ( $source === 'mixed' ) {
        $yt_items = array();
        $fb_items = array();

        if ( !empty($api_key) && !empty($channel_id) ) {
            $yt_data = social_feed_get_youtube_items( $api_key, $channel_id, $count, '', $search_term );
            if ( !is_wp_error($yt_data) ) $yt_items = $yt_data['items'];
        }

        if ( !empty($fb_page_id) && !empty($fb_access_token) ) {
            $fb_data = social_feed_get_facebook_items( $fb_page_id, $fb_access_token, $count, $search_term );
            if ( !is_wp_error($fb_data) ) $fb_items = $fb_data['items'];
        }

        $merged_items = array_merge( $yt_items, $fb_items );
        usort( $merged_items, function($a, $b) {
            return strtotime($b['snippet']['publishedAt']) - strtotime($a['snippet']['publishedAt']);
        });
        
        $data = array( 'items' => $merged_items, 'nextPageToken' => '' );
    }

    if ( is_wp_error( $data ) ) {
        return $data;
    }

    $html = '';
    if ( empty($data['items']) ) {
        $html = '<div class="social-feed-no-results">' . esc_html__('No results found.', 'social-feed') . '</div>';
    } else {
        foreach ( $data['items'] as $post ) {
            $html .= '<div class="social-feed-item" style="break-inside: avoid; margin-bottom: 20px;">';
            $html .= social_feed_render_card( $post, $attributes );
            $html .= '</div>';
        }
    }

    return rest_ensure_response( array(
        'html' => $html,
        'nextPageToken' => $data['nextPageToken'],
    ) );
}
