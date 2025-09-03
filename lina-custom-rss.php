<?php
/**
 * Plugin Name: LINA: Custom RSS Feed Page
 * Plugin URI:  https://yourwebsite.com/
 * Description: Creates a custom page that generates an RSS feed with featured images and excerpts.
 * Version:     1.0.0
 * Author:      Your Name
 * Author URI:  https://yourwebsite.com/
 * License:     GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: custom-rss-feed-page
 * Domain Path: /languages
 */

// Exit if accessed directly to prevent unauthorized access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Add a new menu item under the 'Settings' menu for the plugin.
 */
function custom_rss_feed_page_add_admin_menu() {
    add_options_page(
        'Custom RSS Feed Settings', // Page title
        'LINA: Custom RSS Feed',    // Menu title (updated for clarity)
        'manage_options',           // Capability required to access the page
        'custom-rss-feed-page',     // Menu slug
        'custom_rss_feed_page_settings_page_content' // Callback function to render the page content
    );
}
add_action( 'admin_menu', 'custom_rss_feed_page_add_admin_menu' );

/**
 * Register plugin settings.
 * This function uses the WordPress Settings API to register our new settings.
 */
function custom_rss_feed_page_register_settings() {
    register_setting(
        'custom_rss_feed_page_group', // Option group
        'custom_rss_feed_image_size', // Option name (the key for get_option/update_option)
        array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field', // Sanitize the input
            'default'           => 'large',               // Default value
        )
    );

    register_setting(
        'custom_rss_feed_page_group', // Option group
        'custom_rss_feed_categories', // Option name for categories
        array(
            'type'              => 'array',
            'sanitize_callback' => 'custom_rss_feed_sanitize_array', // Custom sanitize callback for array
            'default'           => array(),               // Default empty array
        )
    );

    register_setting(
        'custom_rss_feed_page_group', // Option group
        'custom_rss_feed_tags',       // Option name for tags
        array(
            'type'              => 'array',
            'sanitize_callback' => 'custom_rss_feed_sanitize_array', // Custom sanitize callback for array
            'default'           => array(),               // Default empty array
        )
    );

    register_setting(
        'custom_rss_feed_page_group', // Option group
        'custom_rss_feed_page_id',    // New option name for the selected RSS page
        array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint', // Ensure it's a positive integer
            'default'           => 0,        // Default to no page selected
        )
    );

    add_settings_section(
        'custom_rss_feed_general_section', // ID of the section
        'Feed Settings',                   // Title of the section
        'custom_rss_feed_general_section_callback', // Callback to render section description
        'custom-rss-feed-page'             // Page slug to which this section belongs
    );

    add_settings_field(
        'custom_rss_feed_page_id_field',    // ID of the field
        'Select RSS Feed Page',             // Title of the field
        'custom_rss_feed_page_id_callback', // Callback to render the page selection dropdown
        'custom-rss-feed-page',             // Page slug
        'custom_rss_feed_general_section'   // Section ID to which this field belongs
    );

    add_settings_field(
        'custom_rss_feed_image_size_field', // ID of the field
        'Featured Image Size',              // Title of the field
        'custom_rss_feed_image_size_callback', // Callback to render the field HTML
        'custom-rss-feed-page',             // Page slug
        'custom_rss_feed_general_section'   // Section ID to which this field belongs
    );

    add_settings_field(
        'custom_rss_feed_categories_field', // ID of the field
        'Include Categories',               // Title of the field
        'custom_rss_feed_categories_callback', // Callback to render the field HTML
        'custom-rss-feed-page',             // Page slug
        'custom_rss_feed_general_section'   // Section ID to which this field belongs
    );

    add_settings_field(
        'custom_rss_feed_tags_field',       // ID of the field
        'Include Tags',                     // Title of the field
        'custom_rss_feed_tags_callback',    // Callback to render the field HTML
        'custom-rss-feed-page',             // Page slug
        'custom_rss_feed_general_section'   // Section ID to which this field belongs
    );
}
add_action( 'admin_init', 'custom_rss_feed_page_register_settings' );

/**
 * Custom sanitize callback for array options.
 * Ensures that each element in the array is an integer.
 *
 * @param array $input The raw input array.
 * @return array The sanitized array.
 */
function custom_rss_feed_sanitize_array( $input ) {
    if ( ! is_array( $input ) ) {
        return array();
    }
    return array_map( 'intval', $input );
}

/**
 * Callback function to render the description for the general settings section.
 */
function custom_rss_feed_general_section_callback() {
    echo '<p>Configure settings for your custom RSS feed.</p>';
}

/**
 * Callback function to render the Featured Image Size dropdown.
 */
function custom_rss_feed_image_size_callback() {
    // Get the current saved value for the image size, default to 'large'
    $selected_size = get_option( 'custom_rss_feed_image_size', 'large' );

    // Get all registered image sizes, including custom ones
    $image_sizes = get_intermediate_image_sizes();
    $full_image_sizes = array();

    // Add 'full' and 'original' which are not always in intermediate sizes
    $full_image_sizes['full'] = 'Full Size (Original)';
    $full_image_sizes['original'] = 'Original Size (Unscaled)'; // Alias for full

    // Populate with friendly names for standard sizes
    foreach ( $image_sizes as $size ) {
        // Get dimensions if available for better user understanding
        $width = get_option( "{$size}_size_w" );
        $height = get_option( "{$size}_size_h" );
        $crop = get_option( "{$size}_crop" ) ? ' (cropped)' : '';

        if ( $width && $height ) {
            $full_image_sizes[ $size ] = ucwords( str_replace( '-', ' ', $size ) ) . " ({$width}x{$height}{$crop})";
        } else {
            $full_image_sizes[ $size ] = ucwords( str_replace( '-', ' ', $size ) );
        }
    }

    // Sort the sizes alphabetically for better UX
    asort($full_image_sizes);

    ?>
    <select name="custom_rss_feed_image_size" id="custom_rss_feed_image_size">
        <?php foreach ( $full_image_sizes as $size_key => $size_name ) : ?>
            <option value="<?php echo esc_attr( $size_key ); ?>" <?php selected( $selected_size, $size_key ); ?>>
                <?php echo esc_html( $size_name ); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <p class="description">Select the image size to be used for featured images in your custom RSS feed.</p>
    <?php
}

/**
 * Callback function to render the Categories multi-select dropdown.
 */
function custom_rss_feed_categories_callback() {
    $selected_categories = get_option( 'custom_rss_feed_categories', array() );
    $categories = get_categories( array( 'hide_empty' => 0 ) ); // Get all categories, including empty ones

    if ( ! empty( $categories ) ) {
        echo '<select name="custom_rss_feed_categories[]" id="custom_rss_feed_categories" multiple="multiple" style="min-width: 250px; height: 150px;">';
        foreach ( $categories as $category ) {
            $selected = in_array( $category->term_id, $selected_categories ) ? 'selected="selected"' : '';
            echo '<option value="' . esc_attr( $category->term_id ) . '" ' . $selected . '>' . esc_html( $category->name ) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">Select categories to include posts from. Hold CTRL/CMD to select multiple.</p>';
    } else {
        echo '<p>No categories found.</p>';
    }
}

/**
 * Callback function to render the Tags multi-select dropdown.
 */
function custom_rss_feed_tags_callback() {
    $selected_tags = get_option( 'custom_rss_feed_tags', array() );
    $tags = get_tags( array( 'hide_empty' => 0 ) ); // Get all tags, including empty ones

    if ( ! empty( $tags ) ) {
        echo '<select name="custom_rss_feed_tags[]" id="custom_rss_feed_tags" multiple="multiple" style="min-width: 250px; height: 150px;">';
        foreach ( $tags as $tag ) {
            $selected = in_array( $tag->term_id, $selected_tags ) ? 'selected="selected"' : '';
            echo '<option value="' . esc_attr( $tag->term_id ) . '" ' . $selected . '>' . esc_html( $tag->name ) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">Select tags to include posts with. Hold CTRL/CMD to select multiple.</p>';
    } else {
        echo '<p>No tags found.</p>';
    }
}

/**
 * Callback function to render the Page selection dropdown.
 */
function custom_rss_feed_page_id_callback() {
    $selected_page_id = get_option( 'custom_rss_feed_page_id', 0 );
    $pages = get_pages( array( 'post_status' => 'publish' ) ); // Get all published pages

    echo '<select name="custom_rss_feed_page_id" id="custom_rss_feed_page_id">';
    echo '<option value="0">' . esc_html__( '— Select a Page —', 'custom-rss-feed-page' ) . '</option>';
    foreach ( $pages as $page ) {
        $selected = selected( $selected_page_id, $page->ID, false );
        echo '<option value="' . esc_attr( $page->ID ) . '" ' . $selected . '>' . esc_html( $page->post_title ) . '</option>';
    }
    echo '</select>';
    echo '<p class="description">Select the WordPress page that will serve as your custom RSS feed. Ideally, this page would be blank, as any content of this page will be replaced by the RSS feed XML.</p>';
}

/**
 * Render the content of the plugin's settings page.
 * This function provides instructions on how to use the custom RSS feed template
 * and includes the settings form.
 */
function custom_rss_feed_page_settings_page_content() {
    // Get the currently selected image size
    $selected_image_size = get_option( 'custom_rss_feed_image_size', 'large' );
    $selected_rss_page_id = get_option( 'custom_rss_feed_page_id', 0 );

	// Retrieve selected categories and tags from plugin settings
	$selected_categories = get_option( 'custom_rss_feed_categories', array() );
	$selected_tags       = get_option( 'custom_rss_feed_tags', array() );

	$query_data = [
		'cat_id' => $selected_categories,
		'tag_id' => $selected_tags
	];
	$query_string = http_build_query($query_data);
	
    $rss_page_url = '';
    if ( $selected_rss_page_id ) {
        $rss_page_url = get_permalink( $selected_rss_page_id ) . '?' . $query_string;
    }

    // Query for the most recent image from the media library
    $args = array(
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'posts_per_page' => 1,
        'post_status'    => 'inherit',
        'orderby'        => 'date',
        'order'          => 'DESC',
    );
    $latest_image_query = new WP_Query( $args );
    $latest_image_url = '';
    $latest_image_alt = '';

    if ( $latest_image_query->have_posts() ) {
        $latest_image_query->the_post();
        $image_id = get_the_ID();
        $image_array = wp_get_attachment_image_src( $image_id, $selected_image_size );
        if ( $image_array ) {
            $latest_image_url = $image_array[0];
            $latest_image_alt = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
            if ( empty( $latest_image_alt ) ) {
                $latest_image_alt = get_the_title( $image_id );
            }
        }
        wp_reset_postdata(); // Reset post data after custom query
    }
    ?>
    <div class="wrap">
        <h1>LINA: Custom RSS Feed Page Settings</h1>
        <p>This plugin allows you to create a custom RSS feed with featured images and excerpts on a dedicated WordPress page.</p>

        <form method="post" action="options.php">
            <?php
            // Output security fields for the registered setting group
            settings_fields( 'custom_rss_feed_page_group' );
            // Output settings sections and fields
            do_settings_sections( 'custom-rss-feed-page' );
            // Output save settings button
            submit_button();
            ?>
        </form>

        <?php if ( $latest_image_url ) : ?>
            <h2>Image Size Preview:</h2>
            <p>This is a preview of the most recent image from your Media Library, displayed at the currently selected size:</p>
            <img src="<?php echo esc_url( $latest_image_url ); ?>" alt="<?php echo esc_attr( $latest_image_alt ); ?>" style="max-width: 100%; height: auto; border: 1px solid #ddd; padding: 5px; background: #f9f9f9;" />
            <p class="description">Upload a new image to your Media Library to see a different preview here.</p>
        <?php else : ?>
            <p>No images found in your Media Library to display a preview. Please upload an image to see the preview.</p>
        <?php endif; ?>

        <h2>How to Use:</h2>
        <ol>
            <li><strong>Activate the Plugin:</strong> Ensure the "LINA: Custom RSS Feed Page" plugin is activated in your WordPress admin under `Plugins` > `Installed Plugins`.</li>
            <li><strong>Select Your RSS Feed Page:</strong> Go to `Settings` > `LINA: Custom RSS Feed` and select an existing page from the "Select RSS Feed Page" dropdown. This page will be dedicated to your custom RSS feed. If you don't have a suitable page, create a new empty page first (e.g., "My Custom Feed").</li>
            <li><strong>Save Settings:</strong> Click "Save Changes" on the plugin settings page.</li>
            <li><strong>Access Your Feed:</strong> Your custom RSS feed is now available at the URL of the page shown below.</li>
        </ol>

    <div style="display: flex; align-items: center; gap: 10px;">
		<input type="text" id="generatedUrl" value="<?php echo esc_attr($rss_page_url); ?>" style="flex-grow: 1; min-width: 300px;" readonly>
        <button id="copyUrlButton" class="button button-primary">Copy URL</button>
		</div>
    

        <p>You can share this page URL with users or feed readers to provide them with your custom RSS feed.</p>
        <!-- <p><strong>Note:</strong> The feed will display the 10 most recent posts by default. You can modify the query arguments directly in the <code>custom_rss_feed_generate_content</code> function within the main plugin file (<code>lina-custom-rss.php</code>) to change post types, categories, number of posts, etc.</p> -->
    </div>

	<script>
		document.addEventListener('DOMContentLoaded', function() {
    const copyButton = document.getElementById('copyUrlButton');
    const urlInput = document.getElementById('generatedUrl');

    if (copyButton && urlInput) {
        copyButton.addEventListener('click', function() {
            // Select the text field
            urlInput.select();
            urlInput.setSelectionRange(0, 99999); // For mobile devices

            // Copy the text inside the text field
            navigator.clipboard.writeText(urlInput.value).then(() => {
                alert('URL copied to clipboard! Use this when setting up your Mercato campaign.');
            }).catch(err => {
                console.error('Failed to copy text: ', err);
            });
        });
    }
});
</script>
    <?php
}

/**
 * The core function to generate and output the RSS feed XML.
 * This function is called when the specifically selected RSS page is accessed.
 */
function custom_rss_feed_generate_content() {
    global $wp_query;

    // Get the ID of the page selected by the user in plugin settings.
    $selected_rss_page_id = get_option( 'custom_rss_feed_page_id', 0 );

    // Check if we are on a page, if it's the main query, and if it's the selected RSS page.
    if ( is_page() && $wp_query->is_main_query() && get_the_ID() == $selected_rss_page_id ) {

        // Set the content type header to XML for RSS readers
        header( 'Content-Type: ' . feed_content_type( 'rss2' ) . '; charset=' . get_option( 'blog_charset' ), true );

        // Prevent caching issues
        header( 'Cache-Control: no-cache, must-revalidate' );
        header( 'Expires: ' . gmdate( 'D, d M Y H:i:s', time() ) . ' GMT' );

        // Start the RSS feed XML output
        echo '<?xml version="1.0" encoding="' . get_option( 'blog_charset' ) . '"?' . '>';
        ?>
        <rss version="2.0"
            xmlns:content="http://purl.org/rss/1.0/modules/content/"
            xmlns:wfw="http://wellformedweb.org/CommentAPI/"
            xmlns:dc="http://purl.org/dc/elements/1.1/"
            xmlns:atom="http://www.w3.org/2005/Atom"
            xmlns:sy="http://purl.org/rss/1.0/modules/syndication/"
            xmlns:slash="http://purl.org/rss/1.0/modules/slash/"
            xmlns:media="http://search.yahoo.com/mrss/"
            <?php
            /**
             * Fires at the end of the RSS root to add custom namespaces.
             *
             * This is where we add the 'media' namespace.
             */
            do_action( 'rss2_ns' );
            ?>
        >

        <channel>
            <title><?php bloginfo( 'name' ); wp_title( '', true ); ?></title>
            <atom:link href="<?php self_link(); ?>" rel="self" type="application/rss+xml" />
            <link><?php bloginfo( 'url' ); ?></link>
            <description><?php bloginfo( 'description' ); ?></description>
            <lastBuildDate><?php echo mysql2date( 'D, d M Y H:i:s +0000', get_lastpostmodified( 'GMT' ), false ); ?></lastBuildDate>
            <language><?php bloginfo( 'language_attributes' ); ?></language>
            <sy:updatePeriod><?php echo apply_filters( 'rss_update_period', 'hourly' ); ?></sy:updatePeriod>
            <sy:updateFrequency><?php echo apply_filters( 'rss_update_frequency', '1' ); ?></sy:updateFrequency>

            <?php
            /**
             * Fires at the end of the RSS channel to add custom elements.
             */
            do_action( 'rss2_head' );

            // Retrieve the selected image size from plugin settings, default to 'large'
            $selected_image_size = get_option( 'custom_rss_feed_image_size', 'large' );

            // Retrieve selected categories and tags from plugin settings
            $selected_categories = get_option( 'custom_rss_feed_categories', array() );
            $selected_tags       = get_option( 'custom_rss_feed_tags', array() );

			if ( isset( $_GET['cat_id'] ) ) {
				$selected_categories = $_GET['cat_id'];
			}

			if ( isset( $_GET['tag_id'] ) ) {
				$selected_tags = $_GET['tag_id'];
			}

            // Query posts for the feed
            $args = array(
                'post_type'      => 'post', // Or any custom post type you want to include
                'posts_per_page' => 10, // Number of posts to show in the feed
                'post_status'    => 'publish',
                'orderby'        => 'date',
                'order'          => 'DESC',
            );

            // Apply category filter if categories are selected
            if ( ! empty( $selected_categories ) ) {
                $args['category__in'] = array_map( 'intval', $selected_categories );
            }

            // Apply tag filter if tags are selected
            if ( ! empty( $selected_tags ) ) {
                $args['tag__in'] = array_map( 'intval', $selected_tags );
            }

            $custom_feed_query = new WP_Query( $args );

            if ( $custom_feed_query->have_posts() ) :
                while ( $custom_feed_query->have_posts() ) : $custom_feed_query->the_post();
            ?>
            <item>
                <title><?php the_title_rss(); ?></title>
                <link><?php the_permalink_rss(); ?></link>
                <comments><?php comments_link_feed(); ?></comments>
                <pubDate><?php echo mysql2date( 'D, d M Y H:i:s +0000', get_post_time( 'Y-m-d H:i:s', true ), false ); ?></pubDate>
                <dc:creator><![CDATA[<?php the_author(); ?>]]></dc:creator>
                <?php the_category_rss( 'rss' ); ?>

                <guid isPermaLink="false"><?php the_guid(); ?></guid>

                <?php
                // --- Featured Image Logic ---
                if ( has_post_thumbnail() ) {
                    $thumbnail_id = get_post_thumbnail_id();
                    // Use the selected image size here
                    $thumbnail_url = wp_get_attachment_image_src( $thumbnail_id, $selected_image_size );

                    if ( $thumbnail_url ) {
                        echo '<media:content xmlns:media="http://search.yahoo.com/mrss/" url="' . esc_url( $thumbnail_url[0] ) . '" medium="image" width="' . esc_attr( $thumbnail_url[1] ) . '" height="' . esc_attr( $thumbnail_url[2] ) . '"/>';
                        echo '<image>' . esc_url( $thumbnail_url[0] ) . '</image>'; // Simpler image tag
                    }
                }
                // --- End Featured Image Logic ---
                ?>

                <description><![CDATA[<?php
                    // --- Excerpt Logic ---
                    global $post;
                    if ( ! empty( $post->post_excerpt ) ) {
                        echo apply_filters( 'the_excerpt_rss', $post->post_excerpt );
                    } else {
                        echo apply_filters( 'the_excerpt_rss', wp_trim_words( $post->post_content, 55, '...' ) );
                    }
                    // --- End Excerpt Logic ---
                ?>]]></description>
                <content:encoded><![CDATA[<?php
                    // You can choose to include full content or just the excerpt here as well.
                    // For a "summary" feed, you might keep this the same as description or omit it.
                    // If you want full content, use the_content_feed('rss2') here.
                    global $post;
                    if ( ! empty( $post->post_excerpt ) ) {
                        echo apply_filters( 'the_excerpt_rss', $post->post_excerpt );
                    } else {
                        echo apply_filters( 'the_excerpt_rss', wp_trim_words( $post->post_content, 55, '...' ) );
                    }
                ?>]]></content:encoded>

                <?php rss_enclosure(); ?>
                <?php
                /**
                 * Fires at the end of each RSS2 item to add custom elements.
                 */
                do_action( 'rss2_item' );
                ?>
            </item>
            <?php
                endwhile;
            endif;
            wp_reset_postdata(); // Reset post data after custom query
            ?>
        </channel>
        </rss>
        <?php
        exit(); // Crucial: Stop further WordPress processing after the feed is generated.
    }
}
// Hook our content generation function to 'template_redirect'.
// This ensures it runs after WordPress has decided which template to use,
// but before the actual template file is loaded.
add_action( 'template_redirect', 'custom_rss_feed_generate_content' );
