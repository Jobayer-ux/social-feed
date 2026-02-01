import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	RangeControl,
	SelectControl,
	ToggleControl,
	ColorPalette,
    BaseControl
} from '@wordpress/components';

export default function Inspector( { attributes, setAttributes } ) {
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
        fbAccessToken,
        showSearch
	} = attributes;

	return (
		<InspectorControls>
			<PanelBody title={ __( 'Source Settings', 'social-feed' ) } initialOpen={ true }>
                <SelectControl
					label={ __( 'Feed Source', 'social-feed' ) }
					value={ feedSource }
					options={ [
						{ label: 'YouTube', value: 'youtube' },
						{ label: 'Facebook Page', value: 'facebook' },
						{ label: 'Social Wall (Mixed)', value: 'mixed' },
					] }
					onChange={ ( val ) => setAttributes( { feedSource: val } ) }
				/>

                { (feedSource === 'youtube' || feedSource === 'mixed') && (
                    <>
                        <TextControl
                            label={ __( 'YouTube API Key', 'social-feed' ) }
                            value={ apiKey }
                            onChange={ ( val ) => setAttributes( { apiKey: val } ) }
                            help={ __( 'Enter your YouTube Data API v3 Key.', 'social-feed' ) }
                        />
                        <TextControl
                            label={ __( 'Channel ID', 'social-feed' ) }
                            value={ channelId }
                            onChange={ ( val ) => setAttributes( { channelId: val } ) }
                        />
                    </>
                )}

                { (feedSource === 'facebook' || feedSource === 'mixed') && (
                    <>
                        <TextControl
                            label={ __( 'Facebook Page ID', 'social-feed' ) }
                            value={ fbPageId }
                            onChange={ ( val ) => setAttributes( { fbPageId: val } ) }
                            help={ __( 'Numeric ID of your Facebook Page.', 'social-feed' ) }
                        />
                        <TextControl
                            label={ __( 'Access Token', 'social-feed' ) }
                            value={ fbAccessToken }
                            onChange={ ( val ) => setAttributes( { fbAccessToken: val } ) }
                            help={ __( 'Page Access Token from Facebook App (or "demo").', 'social-feed' ) }
                        />
                    </>
                )}

				<RangeControl
					label={ __( 'Number of Posts', 'social-feed' ) }
					value={ postCount }
					onChange={ ( val ) => setAttributes( { postCount: val } ) }
					min={ 1 }
					max={ 50 }
				/>

                <SelectControl
					label={ __( 'Layout', 'social-feed' ) }
					value={ layout }
					options={ [
						{ label: 'Grid', value: 'grid' },
						{ label: 'List', value: 'list' },
						{ label: 'Slider', value: 'slider' },
						{ label: 'Masonry', value: 'masonry' },
					] }
					onChange={ ( val ) => setAttributes( { layout: val } ) }
				/>
			</PanelBody>

			<PanelBody title={ __( 'Layout Settings', 'social-feed' ) } initialOpen={ false }>
                <SelectControl
					label={ __( 'Card Style', 'social-feed' ) }
					value={ cardStyle }
					options={ [
						{ label: 'Classic', value: 'classic' },
						{ label: 'Overlay (Modern)', value: 'overlay' },
						{ label: 'Minimal', value: 'minimal' },
					] }
					onChange={ ( val ) => setAttributes( { cardStyle: val } ) }
				/>
				<SelectControl
					label={ __( 'Layout Type', 'social-feed' ) }
					value={ layout }
					options={ [
						{ label: 'Grid', value: 'grid' },
						{ label: 'List', value: 'list' },
						{ label: 'Slider', value: 'slider' },
						{ label: 'Masonry', value: 'masonry' },
					] }
					onChange={ ( val ) => setAttributes( { layout: val } ) }
				/>
				{ layout === 'grid' && (
					<RangeControl
						label={ __( 'Columns (Grid only)', 'social-feed' ) }
						value={ columns }
						onChange={ ( val ) => setAttributes( { columns: val } ) }
						min={ 1 }
						max={ 4 }
                        help={ __( 'Number of columns for Grid layout. Also used for Masonry columns.', 'social-feed' ) }
					/>
				) }
                <ToggleControl
                    label={ __( 'Show Search Bar', 'social-feed' ) }
                    checked={ showSearch }
                    onChange={ ( val ) => setAttributes( { showSearch: val } ) }
                    help={ __( 'Allow users to search for videos/posts.', 'social-feed' ) }
                />
				<RangeControl
					label={ __( 'Gap (px)', 'social-feed' ) }
					value={ gap }
					onChange={ ( val ) => setAttributes( { gap: val } ) }
					min={ 0 }
					max={ 100 }
				/>
                <RangeControl
					label={ __( 'Image Height (px)', 'social-feed' ) }
					value={ imageHeight }
					onChange={ ( val ) => setAttributes( { imageHeight: val } ) }
					min={ 100 }
					max={ 600 }
				/>
			</PanelBody>

			<PanelBody title={ __( 'Display Options', 'social-feed' ) } initialOpen={ false }>
				<ToggleControl
					label={ __( 'Show Date', 'social-feed' ) }
					checked={ showDate }
					onChange={ ( val ) => setAttributes( { showDate: val } ) }
				/>
				<ToggleControl
					label={ __( 'Show Description', 'social-feed' ) }
					checked={ showDescription }
					onChange={ ( val ) => setAttributes( { showDescription: val } ) }
				/>
				<ToggleControl
					label={ __( 'Show Button', 'social-feed' ) }
					checked={ showButton }
					onChange={ ( val ) => setAttributes( { showButton: val } ) }
				/>
                <BaseControl label={ __( 'Accent Color', 'social-feed' ) }>
                    <ColorPalette
                        value={ accentColor }
                        onChange={ ( val ) => setAttributes( { accentColor: val } ) }
                    />
                </BaseControl>
			</PanelBody>
		</InspectorControls>
	);
}
