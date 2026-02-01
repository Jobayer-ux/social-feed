<?php
/**
 * Admin Dashboard Page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Menu and Settings
 */
function social_feed_admin_init() {
    register_setting( 'social_feed_options', 'social_feed_global_yt_key' );
    register_setting( 'social_feed_options', 'social_feed_global_fb_token' );
    register_setting( 'social_feed_options', 'social_feed_global_fb_page' );
}
add_action( 'admin_init', 'social_feed_admin_init' );

function social_feed_add_admin_menu() {
    add_menu_page(
        __( 'Social Feed', 'social-feed' ),
        __( 'Social Feed', 'social-feed' ),
        'manage_options',
        'social-feed',
        'social_feed_render_dashboard',
        'dashicons-share',
        25
    );
}
add_action( 'admin_menu', 'social_feed_add_admin_menu' );

/**
 * Render Dashboard UI
 */
function social_feed_render_dashboard() {
    // Save settings if posted and valid
    if ( isset( $_GET['settings-updated'] ) ) {
        add_settings_error( 'social_feed_messages', 'social_feed_message', __( 'Settings Saved', 'social-feed' ), 'updated' );
    }
    settings_errors( 'social_feed_messages' );
    ?>
    <div class="wrap social-feed-dashboard">
        <style>
            .social-feed-dashboard { 
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
                max-width: 900px;
                margin: 20px auto;
            }
            .sf-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 30px;
                padding: 20px 0;
                border-bottom: 2px solid #ddd;
            }
            .sf-header h1 { margin: 0; font-size: 32px; font-weight: 700; color: #333; }
            .sf-card {
                background: #fff;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.05);
                padding: 30px;
                margin-bottom: 25px;
            }
            .sf-card h2 { margin-top: 0; border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 20px; font-size: 20px; }
            .sf-form-row { margin-bottom: 20px; }
            .sf-form-row label { display: block; font-weight: 600; margin-bottom: 8px; color: #444; }
            .sf-form-row input[type="text"] { width: 100%; max-width: 500px; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-shadow: inset 0 1px 2px rgba(0,0,0,0.02); }
            .sf-form-row .description { color: #888; font-size: 13px; margin-top: 5px; display: block; }
            .sf-button-primary {
                background: #007cba;
                border-color: #007cba;
                color: #fff;
                font-size: 14px;
                padding: 10px 24px;
                border-radius: 4px;
                border: none;
                cursor: pointer;
                text-decoration: none;
                display: inline-block;
                transition: background 0.2s;
            }
            .sf-button-primary:hover { background: #006ba1; color: #fff; }
            
            .sf-badge {
                background: #e7f5ff;
                color: #007cba;
                padding: 4px 8px;
                border-radius: 4px;
                font-size: 12px;
                font-weight: 600;
                text-transform: uppercase;
                margin-left: 10px;
            }
            .sf-info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
            .sf-info-box { background: #f9f9f9; padding: 15px; border-radius: 6px; border: 1px solid #eee; }
            .sf-info-box h3 { margin-top: 0; font-size: 16px; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
            
            /* Toggle Switch */
            .sf-toggle { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; }
        </style>

        <div class="sf-header">
            <div>
                <h1>Social Feed <span class="sf-badge">Pro Features Enabled</span></h1>
                <p>Manage your API keys and global settings.</p>
            </div>
            <a href="https://developers.facebook.com/tools/explorer" target="_blank" class="sf-button-primary" style="background: #eee; color: #333;">Get Facebook Token</a>
        </div>

        <div class="sf-card">
            <h2>Global API Credentials</h2>
            <p style="margin-bottom: 25px; color: #666;">These are the active global credentials used across the site.</p>

            <div class="sf-form-row">
                <label>YouTube API Key</label>
                <div style="background: #f0f0f1; padding: 10px; border-radius: 4px; font-family: monospace; border: 1px solid #ccc;">
                    AIzaSyCkrAxoFxp8F7wR6W3YtBIs8_vC82Yqi8k
                </div>
                <span class="description">Used for authenticating YouTube Data API v3 requests.</span>
            </div>

            <div class="sf-form-row">
                <label>Facebook Page ID</label>
                <div style="background: #f0f0f1; padding: 10px; border-radius: 4px; font-family: monospace; border: 1px solid #ccc;">
                    123
                </div>
            </div>

            <div class="sf-form-row">
                <label>Facebook Access Token</label>
                <div style="background: #f0f0f1; padding: 10px; border-radius: 4px; font-family: monospace; border: 1px solid #ccc;">
                    demo
                </div>
                <span class="description">Required for fetching Facebook posts.</span>
            </div>
        </div>

        <div class="sf-info-grid">
            <div class="sf-card" style="margin-bottom: 0;">
                <div class="sf-info-box">
                    <h3><span class="dashicons dashicons-trash" style="color: #d63638;"></span> Clear Cache</h3>
                    <p>Issues with feed updates? Clear the API cache.</p>
                    <form method="post">
                        <input type="hidden" name="sf_clear_cache" value="1">
                        <button type="submit" class="button">Clear All Caches</button>
                    </form>
                    <?php
                    if ( isset( $_POST['sf_clear_cache'] ) && check_admin_referer( 'sf_clear_cache_action' ) ) {
                        // Logic to clear transients with 'sf_' prefix would go here
                        // For database query safety, we might implement a specific option flag or loop
                        global $wpdb;
                        $wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_sf_%' OR option_name LIKE '_transient_timeout_sf_%'" );
                        echo '<p style="color: green; margin-top: 5px;">Cache cleared!</p>';
                    }
                    ?>
                </div>
            </div>

            <div class="sf-card" style="margin-bottom: 0;">
                <div class="sf-info-box">
                    <h3><span class="dashicons dashicons-book"></span> Quick Guide</h3>
                    <ul style="list-style: disc; margin-left: 20px; color: #555;">
                        <li>Use <strong>Gutenberg Editor</strong> to add "Social Feed" block.</li>
                        <li>Select <strong>Mixed Source</strong> for Social Wall.</li>
                        <li>Type <strong>demo</strong> in token for instant preview.</li>
                    </ul>
                </div>
            </div>
        </div>

    </div>
    <?php
}
