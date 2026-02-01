import Swiper from 'swiper';
import { Navigation, Pagination, Autoplay } from 'swiper/modules';
import apiFetch from '@wordpress/api-fetch';

document.addEventListener( 'DOMContentLoaded', () => {
    // --- Swiper Init ---
    const swiperContainers = document.querySelectorAll( '.social-feed-container.layout-slider .swiper' );

    swiperContainers.forEach( ( container ) => {
        if ( container.swiper ) return;

        const gap = parseInt( container.dataset.gap ) || 20;
        const columns = parseInt( container.dataset.columns ) || 3;

        new Swiper( container, {
            modules: [ Navigation, Pagination, Autoplay ],
            spaceBetween: gap,
            slidesPerView: 1, 
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            breakpoints: {
                640: { slidesPerView: Math.min(2, columns) },
                768: { slidesPerView: Math.min(3, columns) },
                1024: { slidesPerView: columns },
            },
        } );
    } );

    // --- Lightbox Init ---
    const initLightbox = () => {
        const videoLinks = document.querySelectorAll( '.social-feed-lightbox-trigger' );
        
        // Ensure Modal Exists
        let modal = document.getElementById('social-feed-modal');
        if (!modal && videoLinks.length > 0) {
            modal = document.createElement('div');
            modal.id = 'social-feed-modal';
            modal.className = 'social-feed-modal';
            modal.innerHTML = `
                <div class="social-feed-modal-content">
                    <span class="social-feed-modal-close">&times;</span>
                    <div class="social-feed-video-container">
                        <iframe id="social-feed-iframe" width="100%" height="450" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);

            // Close events
            const closeBtn = modal.querySelector('.social-feed-modal-close');
            closeBtn.onclick = () => {
                modal.style.display = "none";
                modal.querySelector('iframe').src = '';
            };
            window.onclick = (event) => {
                if (event.target == modal) {
                    modal.style.display = "none";
                    modal.querySelector('iframe').src = '';
                }
            };
        }

        if (modal) {
             videoLinks.forEach(link => {
                // Prevent duplicate listeners
                if (link.dataset.lightboxInitialized) return;

                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    const videoId = link.getAttribute('data-video-id');
                    if ( videoId ) {
                        const iframe = modal.querySelector('#social-feed-iframe');
                        iframe.src = `https://www.youtube.com/embed/${videoId}?autoplay=1`;
                        modal.style.display = "flex";
                    }
                });
                link.dataset.lightboxInitialized = "true";
            });
        }
    };

    initLightbox();

    // --- Load More / AJAX ---
    const loadMoreBtns = document.querySelectorAll('.social-feed-load-more-btn');
    const socialFeedContainers = document.querySelectorAll('.social-feed-container');

    socialFeedContainers.forEach(container => {
        const searchInput = container.querySelector( '.social-feed-search-input' );
        const innerContainer = container.querySelector( '.social-feed-inner' );
        let searchTimeout = null;

        if ( searchInput ) {
            searchInput.addEventListener( 'input', ( e ) => {
                const searchTerm = e.target.value;
                
                // Clear existing timeout
                if ( searchTimeout ) clearTimeout( searchTimeout );

                // Debounce 500ms
                searchTimeout = setTimeout( () => {
                    innerContainer.style.opacity = '0.5';
                    
                    const attributes = JSON.parse( container.dataset.attributes );
                    const apiKey = container.dataset.apiKey;
                    const channelId = container.dataset.channelId;
                    const fbPageId = container.dataset.fbPageId;
                    const fbAccessToken = container.dataset.fbToken;

                    apiFetch( {
                        path: '/social-feed/v1/render-cards',
                        method: 'POST',
                        data: {
                            attributes: attributes,
                            apiKey: apiKey,
                            channelId: channelId,
                            fbPageId: fbPageId,
                            fbAccessToken: fbAccessToken,
                            search: searchTerm,
                            pageToken: '' // Reset page token for search
                        },
                    } ).then( ( response ) => {
                        if ( response.html ) {
                            innerContainer.innerHTML = response.html;
                            // Initialize Swiper if needed (re-init logic required if slider, but search mostly for grid/list)
                        } else if (response.html === '') {
                            innerContainer.innerHTML = '<p>No results found.</p>';
                        }
                        innerContainer.style.opacity = '1';

                        // Update Load More visibility (hide if search is active or no next page)
                        // For simplicity, hiding load more during search for V1
                        if ( container.querySelector('.social-feed-load-more-container') ) {
                           container.querySelector('.social-feed-load-more-container').style.display = searchTerm ? 'none' : 'block';
                        }

                    } ).catch( ( err ) => {
                        console.error( err );
                        innerContainer.style.opacity = '1';
                    } );
                }, 500 );
            });
        }
    });


    loadMoreBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const container = this.closest('.social-feed-container');
            const inner = container.querySelector('.social-feed-inner');
            
            const apiKey = container.dataset.apiKey;
            const channelId = container.dataset.channelId;
            const fbPageId = container.dataset.fbPageId;
            const fbAccessToken = container.dataset.fbToken;

            const attributes = JSON.parse(container.dataset.attributes);
            let nextToken = container.dataset.nextToken;
            const loader = container.querySelector('.social-feed-loader');

            if (!nextToken) return;

            this.style.display = 'none';
            if (loader) loader.style.display = 'inline-block';

            apiFetch({
                path: '/social-feed/v1/render-cards',
                method: 'POST',
                data: {
                    apiKey,
                    channelId,
                    fbPageId,
                    fbAccessToken,
                    attributes,
                    pageToken: nextToken
                }
            }).then( ( response ) => {
                if (response.html) {
                    inner.insertAdjacentHTML('beforeend', response.html);
                    
                    // Re-init lightbox for new items
                    initLightbox();
                }

                if (response.nextPageToken) {
                    container.dataset.nextToken = response.nextPageToken;
                    this.style.display = 'inline-block';
                } else {
                    // No more pages
                    this.remove();
                }

                 if (loader) loader.style.display = 'none';

            }).catch( ( err ) => {
                console.error(err);
                if (loader) loader.style.display = 'none';
                this.style.display = 'inline-block'; // Allow retry
            });
        });
    });

} );
