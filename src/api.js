import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs, cleanForSlug } from '@wordpress/url';

/**
 * Fetch YouTube Data
 */
export const fetchYoutubeData = ( apiKey, channelId, postCount ) => {
    return apiFetch( {
        path: addQueryArgs( '/social-feed/v1/youtube', {
            api_key: apiKey,
            channel_id: channelId,
            count: postCount,
        } ),
    } );
};

/**
 * Fetch Facebook Data
 */
export const fetchFacebookData = ( pageId, accessToken, postCount ) => {
    return apiFetch( {
        path: addQueryArgs( '/social-feed/v1/facebook', {
            page_id: pageId,
            access_token: accessToken,
            count: postCount,
        } ),
    } );
};
