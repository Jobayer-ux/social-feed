import { __ } from '@wordpress/i18n';
import { useBlockProps } from '@wordpress/block-editor';
import { useState, useEffect } from '@wordpress/element';
import { Spinner, Button, Placeholder } from '@wordpress/components';
import { fetchYoutubeData, fetchFacebookData } from './api';
import Inspector from './inspector';

// Swiper React
import { Swiper, SwiperSlide } from 'swiper/react';
import { Navigation, Pagination } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

import './editor.scss';

export default function Edit( { attributes, setAttributes } ) {
	const {
		apiKey,
		channelId,
		postCount,
        cardStyle,
		layout,
		columns,
		gap,
		showDate,
		showDescription,
		showButton,
		accentColor,
        imageHeight,
        feedSource,
        fbPageId,
        fbAccessToken
	} = attributes;

	const [ posts, setPosts ] = useState( [] );
	const [ isLoading, setIsLoading ] = useState( false );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
        setPosts( [] );
        setError( '' );
        setIsLoading( false );

        if ( feedSource === 'youtube' ) {
            if ( ! apiKey || ! channelId ) return;
            setIsLoading( true );
            fetchYoutubeData( apiKey, channelId, postCount )
                .then( ( data ) => {
                    setPosts( data.items || [] );
                    setIsLoading( false );
                } )
                .catch( ( err ) => {
                    setError( err.message );
                    setIsLoading( false );
                } );
        } else if ( feedSource === 'facebook' ) {
            if ( ! fbPageId || ! fbAccessToken ) return;
            setIsLoading( true );
            fetchFacebookData( fbPageId, fbAccessToken, postCount )
                .then( ( data ) => {
                    setPosts( data.items || [] );
                    setIsLoading( false );
                } )
                .catch( ( err ) => {
                    setError( err.message );
                    setIsLoading( false );
                } );
        } else if ( feedSource === 'mixed' ) {
            // Mixed: Fetch Both
            const promises = [];
            if ( apiKey && channelId ) promises.push( fetchYoutubeData( apiKey, channelId, postCount ) );
            if ( fbPageId && fbAccessToken ) promises.push( fetchFacebookData( fbPageId, fbAccessToken, postCount ) );
            
            if ( promises.length === 0 ) return;

            setIsLoading( true );
            Promise.all( promises ).then( ( results ) => {
                let merged = [];
                results.forEach( res => {
                    if ( res.items ) merged = merged.concat( res.items );
                });
                // Sort by Date
                merged.sort( ( a, b ) => new Date( b.snippet.publishedAt ) - new Date( a.snippet.publishedAt ) );
                setPosts( merged );
                setIsLoading( false );
            }).catch( err => {
                setError( err.message );
                setIsLoading( false );
            });
        }
	}, [ apiKey, channelId, postCount, feedSource, fbPageId, fbAccessToken ] );

	const blockProps = useBlockProps( {
		className: `social-feed-container layout-${ layout }`
	} );
    
    // Dynamic Styles
    const containerStyle = {
        gap: layout === 'grid' || layout === 'list' ? `${gap}px` : undefined,
        ...(layout === 'grid' ? { gridTemplateColumns: `repeat(${columns}, 1fr)` } : {}),
        ...(layout === 'masonry' ? { columnCount: columns, columnGap: `${gap}px`, display: 'block' } : {}),
        '--feed-accent-color': accentColor
    };

    const renderCard = ( post ) => (
        <article className={`social-card style-${cardStyle}`}>
            <div className="social-card__image-wrapper" style={{ height: layout === 'list' ? 'auto' : `${imageHeight}px` }}>
                { post.snippet?.thumbnails?.medium?.url ? (
                    <img
                        src={ post.snippet.thumbnails.medium.url }
                        alt={ post.snippet.title }
                        className="social-card__image"
                    />
                ) : (
                    <div className="social-card__no-image" style={{ height: '100%', background: '#eee' }}></div>
                ) }
            </div>
            <div className="social-card__content">
                <h3 className="social-card__title">
                    { post.snippet.title }
                </h3>
                { showDate && (
                    <time className="social-card__date">
                        { new Date( post.snippet.publishedAt ).toLocaleDateString() }
                    </time>
                ) }
                { showDescription && (
                    <p className="social-card__desc">
                        { post.snippet.description }
                    </p>
                ) }
                { showButton && (
                    <a href="#" className="social-card__btn" onClick={ ( e ) => e.preventDefault() }>
                        { __( 'Watch Now', 'social-feed' ) }
                    </a>
                ) }
            </div>
        </article>
    );

	return (
		<>
			<Inspector attributes={ attributes } setAttributes={ setAttributes } />
			<div { ...blockProps }>
				{ (feedSource === 'youtube' && (!apiKey || !channelId)) || 
                  (feedSource === 'facebook' && (!fbPageId || !fbAccessToken)) ||
                  (feedSource === 'mixed' && (!apiKey && !fbPageId)) ? (
					<Placeholder
						icon="share"
						label={ __( 'Social Feed', 'social-feed' ) }
						instructions={ __( 'Enter credentials for YouTube and/or Facebook.', 'social-feed' ) }
					/>
				) : isLoading ? (
					<div className="social-feed-loading">
						<Spinner />
					</div>
				) : error ? (
					<div className="social-feed-error">
						{ __( 'Error:', 'social-feed' ) } { error }
					</div>
				) : posts.length === 0 ? (
                    <div className="social-feed-empty">
                        { __( 'No posts found.', 'social-feed' ) }
                    </div>
                ) : (
                    layout === 'slider' ? (
                        <div className="social-feed-slider-wrapper" style={{ '--feed-accent-color': accentColor }}>
                             <Swiper
                                modules={[Navigation, Pagination]}
                                spaceBetween={gap}
                                slidesPerView={1}
                                navigation
                                pagination={{ clickable: true }}
                                breakpoints={{
                                    640: { slidesPerView: Math.min(2, columns) },
                                    1024: { slidesPerView: columns },
                                }}
                             >
                                { posts.map( ( post ) => (
                                    <SwiperSlide key={ post.id }>
                                        { renderCard( post ) }
                                    </SwiperSlide>
                                ))}
                             </Swiper>
                        </div>
                    ) : (
                        <div className="social-feed-inner" style={ containerStyle }>
                            { posts.map( ( post ) => (
                                <div key={ post.id.videoId || post.id.fbId } className="social-feed-item" style={ layout === 'masonry' ? { breakInside: 'avoid', marginBottom: `${gap}px` } : {} }>
                                    { renderCard( post ) }
                                </div>
                            ) ) }
                        </div>
                    )
				) }
			</div>
		</>
	);
}
