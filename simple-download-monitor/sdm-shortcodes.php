<?php

add_filter( 'widget_text', 'do_shortcode' ); //Enable shortcode filtering in standard text widget

/*
 * * Register and handle Shortcode
 */

function sdm_register_shortcodes() {

	//Note: shortcode name should use underscores (not dashes). Some of the shortcodes have dashes for backwards compatibility.

	add_shortcode( 'sdm_download', 'sdm_create_download_shortcode' );  // For download shortcode (underscores)
	add_shortcode( 'sdm-download', 'sdm_create_download_shortcode' );  // For download shortcode (for backwards compatibility)
	add_shortcode( 'sdm_download_counter', 'sdm_create_counter_shortcode' );  // For counter shortcode (underscores)
	add_shortcode( 'sdm-download-counter', 'sdm_create_counter_shortcode' );  // For counter shortcode (for backwards compatibility)
	add_shortcode( 'sdm_latest_downloads', 'sdm_show_latest_downloads' ); // For showing X number of latest downloads
	add_shortcode( 'sdm-latest-downloads', 'sdm_show_latest_downloads' );  // For showing X number of latest downloads(for backwards compatibility)
	add_shortcode( 'sdm_popular_downloads', 'sdm_show_popular_downloads' ); // For showing X number of popular downloads

	add_shortcode( 'sdm_download_link', 'sdm_create_simple_download_link' );

	add_shortcode( 'sdm_show_all_dl', 'sdm_handle_show_all_dl_shortcode' ); // For show all downloads shortcode

	add_shortcode( 'sdm_show_dl_from_category', 'sdm_handle_category_shortcode' ); //For category shortcode
	add_shortcode( 'sdm_download_categories', 'sdm_download_categories_shortcode' ); // Ajax file tree browser

	add_shortcode( 'sdm_download_categories_list', 'sdm_download_categories_list_shortcode' );
	add_shortcode( 'sdm_search_form', 'sdm_search_form_shortcode' );

	add_shortcode( 'sdm_show_download_info', 'sdm_show_download_info_shortcode' );
}

/**
 * Process (sanitize) download button shortcode attributes:
 * - convert "id" to absolute integer
 * - set "color" to color from settings or default color, if empty
 *
 * @param array $atts
 * @return array
 */
function sanitize_sdm_create_download_shortcode_atts( $atts ) {

	// Sanitize download item ID
	$atts['id'] = absint( $atts['id'] );

	// See if user color option is selected
	$main_opts = get_option( 'sdm_downloads_options' );

	if ( empty( $atts['color'] ) ) {
		// No color provided by shortcode, read color from plugin settings.
		$atts['color'] = isset( $main_opts['download_button_color'] ) ? strtolower( $main_opts['download_button_color'] ) // default values needs to be lowercased
		: 'green';
	}

	// Remove spaces from color key to make a proper CSS class name.
	$atts['color'] = str_replace( ' ', '', $atts['color'] );

	if (isset($atts['button_text'])) {
		$atts['button_text'] = sanitize_text_field($atts['button_text']);
	}

	return $atts;
}

// Create Download Shortcode
function sdm_create_download_shortcode( $atts ) {
	// WordPress passes an empty string (older versions) or an empty array when the shortcode has no attributes.
	$atts = is_array( $atts ) ? $atts : array();

	$shortcode_atts = sanitize_sdm_create_download_shortcode_atts(
		shortcode_atts(
			array(
				'id'           => '',
				'fancy'        => '0',
				'button_text'  => sdm_get_default_download_button_text( isset( $atts['id'] ) ? $atts['id'] : '' ),
				'new_window'   => '',
				'color'        => '',
				'css_class'    => '',
				'show_size'    => '',
				'show_version' => '',
				'more_details_url' => "",
				'more_details_anchor' => __('More Details', 'simple-download-monitor'),
			),
			$atts
		)
	);

	// Make shortcode attributes available in function local scope.
	extract( $shortcode_atts );

	if ( empty( $id ) ) {
		return '<p style="color: red;">' . __( 'Error! Please enter an ID value with this shortcode.', 'simple-download-monitor' ) . '</p>';
	}

	$id        = intval( $id );

	$get_cpt_object  = get_post( $id );

	// Check if the download is available for current visitor.
	$availability_check = sdm_check_if_download_item_available($get_cpt_object);
	if ( empty($availability_check['success']) ){
		$error_msg = isset($availability_check['message']) ? $availability_check['message'] : '';
		return sdm_download_unavailable_msg_box($error_msg);
	}

	$color     = sdm_sanitize_text( $color );
	$css_class = sdm_sanitize_text( $css_class );

	// Check to see if the download link cpt is password protected
	$cpt_is_password = ! empty( $get_cpt_object->post_password ) ? 'yes' : 'no';  // yes = download is password protected;
	// Get CPT title
	$item_title = get_the_title( $id );

	//*** Generate the download now button code ***
	if ( empty( $new_window ) ) {
		$new_window = get_post_meta( $id, 'sdm_item_new_window', true );
	}
	$window_target = empty( $new_window ) ? '_self' : '_blank';
	$window_target = apply_filters('sdm_download_window_target', $window_target);

	$download_url = sdm_get_standard_download_url_from_id($id);
	$download_button_code = '<a href="' . $download_url . '" class="sdm_download ' . esc_attr($color) . '" title="' . esc_html($item_title) . '" target="' . $window_target . '">' . esc_attr($button_text) . '</a>';

	$main_advanced_opts = get_option( 'sdm_advanced_options' );

	//Check if Terms & Condition enabled
	$termscond_enable = isset( $main_advanced_opts['termscond_enable'] ) ? true : false;
	if ( $termscond_enable ) {
		$download_button_code = sdm_get_download_form_with_termsncond( $id, $shortcode_atts, 'sdm_download ' . $color );
	}

	//Check if reCAPTCHA enabled
	$recaptcha_enable = isset( $main_advanced_opts['recaptcha_enable'] ) ? true : false;
	if ( $recaptcha_enable && $cpt_is_password == 'no' ) {
		$download_button_code = sdm_get_download_form_with_recaptcha( $id, $shortcode_atts, 'sdm_download ' . $color );
	}

	if ( $cpt_is_password !== 'no' ) {//This is a password protected download so replace the download now button with password requirement
		$download_button_code = sdm_get_password_entry_form( $id, $shortcode_atts, 'sdm_download ' . $color );
	}
	//End of download now button code generation

	$output = '';

//	$output .= sdm_load_template($fancy, $shortcode_atts);
//	$output .= '<div class="sdm_clear_float"></div>';

	// TODO: Old code, to be removed later.
	if (empty($output)) {
		switch ( $fancy ) {
		    case '1':
		        include_once 'includes/templates-related/fancy1/sdm-fancy-1.php';
		        $output .= sdm_generate_fancy1_display_output( $shortcode_atts );
		        $output .= '<div class="sdm_clear_float"></div>';
		        break;
		    case '2':
		        include_once 'includes/templates-related/fancy2/sdm-fancy-2.php';
		        wp_enqueue_style( 'sdm_addons_listing', WP_SIMPLE_DL_MONITOR_URL . '/includes/templates-related/fancy2/sdm-fancy-2-styles.css', array(), WP_SIMPLE_DL_MONITOR_VERSION );
		        $output .= sdm_generate_fancy2_display_output( $shortcode_atts );
		        $output .= '<div class="sdm_clear_float"></div>';
		        break;
		    case '3':
		        include_once 'includes/templates-related/fancy3/sdm-fancy-3.php';
		        $output .= sdm_generate_fancy3_display_output( $shortcode_atts );
		        $output .= '<div class="sdm_clear_float"></div>';
		        break;
		    default: // Default output is the standard download now button (fancy 0)
		        include_once 'includes/templates-related/fancy0/sdm-fancy-0.php';
		        $output .= sdm_generate_fancy0_display_output( $shortcode_atts );
		}
	}

	return apply_filters( 'sdm_download_shortcode_output', $output, $atts );
}

function sdm_create_simple_download_link( $atts ) {
	$atts = shortcode_atts(
		array(
			'id' => '',
		),
		$atts
	);

	$id = isset($atts['id']) ? sanitize_text_field($atts['id']) : '';

	if ( empty( $id ) || !is_numeric($id) ) {
		return '<p style="color: red;">' . __( 'Error! Please enter an ID value with this shortcode.', 'simple-download-monitor' ) . '</p>';
	}

	return WP_SIMPLE_DL_MONITOR_SITE_HOME_URL . '/?sdm_process_download=1&download_id=' . esc_js($id);
}

// Create Counter Shortcode
function sdm_create_counter_shortcode( $atts ) {

	extract(
		shortcode_atts(
			array(
				'id' => '',
			),
			$atts
		)
	);

	if ( empty( $id ) ) {
		return '<p style="color: red;">' . __( 'Error! Please enter an ID value with this shortcode.', 'simple-download-monitor' ) . '</p>';
	}

	// Checks if to show count for all total download or any specific download.
	if ( preg_match( '/^all$/i', $id ) ) {
		$db_count = sdm_get_download_count_for_all_posts();
	} else {
		// Show the count only for a download item the visitor can access (not a draft, private item or another post type).
		// Note: get_post( 0 ) would return the current page's post, so a non-numeric ID is checked as no item.
		$post_id      = absint( $id );
		$availability = sdm_check_if_download_item_available( $post_id ? get_post( $post_id ) : null );
		if ( empty( $availability['success'] ) ) {
			return '';
		}
		$db_count = sdm_get_download_count_for_post( $post_id );
	}

	// Set string for singular/plural results
	$string = ( $db_count == '1' ) ? __( 'Download', 'simple-download-monitor' ) : __( 'Downloads', 'simple-download-monitor' );

	$output = '<div class="sdm_download_count"><span class="sdm_count_number">' . $db_count . '</span><span class="sdm_count_string"> ' . $string . '</span></div>';
	// Return result
	return apply_filters( 'sdm_download_count_output', $output, $atts );
}

// Create Category Shortcode
function sdm_handle_category_shortcode( $args ) {
	// WordPress passes an empty string (older versions) or an empty array when the shortcode has no attributes.
	$args = is_array( $args ) ? $args : array();

	extract(
		shortcode_atts(
			array(
				'category_slug' => '',
				'category_id'   => '',
				'fancy'         => '0',
				'button_text'   => '',
				'new_window'    => '',
				'orderby'       => 'post_date',
				'order'         => 'DESC',
				'pagination'    => '',
			),
			$args
		)
	);

	// Define vars
	$field = '';
	$terms = '';

	// If category slug and category id are empty.. return error
	if ( empty( $category_slug ) && empty( $category_id ) && empty( $args['show_all'] ) ) {
		return '<p style="color: red;">' . __( 'Error! You must enter a category slug OR a category id with this shortcode. Refer to the documentation for usage instructions.', 'simple-download-monitor' ) . '</p>';
	}

	// If both category slug AND category id are defined... return error
	if ( ! empty( $category_slug ) && ! empty( $category_id ) ) {
		return '<p style="color: red;">' . __( 'Error! Please enter a category slug OR id; not both.', 'simple-download-monitor' ) . '</p>';
	}

	// Else setup query arguments for category_slug
	if ( ! empty( $category_slug ) && empty( $category_id ) ) {

		$field = 'slug';

		$terms = array_filter(
			explode( ',', $category_slug ),
			function( $value ) {
				return ! empty( $value ) ? trim( $value ) : false;
			}
		);
	}
	// Else setup query arguments for category_id
	elseif ( ! empty( $category_id ) && empty( $category_slug ) ) {

		$field = 'term_id';
		//$terms = $category_id;
		$terms = array_filter(
			explode( ',', $category_id ),
			function( $value ) {
				return ! empty( $value ) ? trim( $value ) : false;
			}
		);
	}

	if ( isset( $args['show_all'] ) ) {
		$tax_query = array();
	} else {
		$tax_query = array(
			array(
				'taxonomy' => 'sdm_categories',
				'field'    => $field,
				'terms'    => $terms,
			),
		);
	}

	// For pagination
	$paged = ( get_query_var( 'paged' ) ) ? absint( get_query_var( 'paged' ) ) : 1;
	if ( isset( $args['pagination'] ) ) {
		if ( ! is_numeric( $args['pagination'] ) ) {
			return '<p style="color: red;">' . __( 'Error! You must enter a numeric number for the "pagination" parameter of the shortcode. Refer to the usage documentation.', 'simple-download-monitor' ) . '</p>';
		}
		$posts_per_page = $args['pagination'];
	} else {
		$posts_per_page = 9999;
	}

	// Query cpt's based on arguments above
	$get_posts_args = array(
		'post_type'      => 'sdm_downloads',
		'show_posts'     => -1,
		'posts_per_page' => $posts_per_page,
		'tax_query'      => $tax_query,
		'orderby'        => $orderby,
		'order'          => $order,
		'paged'          => $paged,
	);

	if ( ! sdm_is_downloads_of_unpublished_items_allowed() ) {
		$get_posts_args['post_status'] = 'publish';
	}

	$query = new WP_Query();

	$get_posts = $query->query( $get_posts_args );

	// If no cpt's are found
	if ( ! $get_posts ) {
		return '<p style="color: red;">' . __( 'There are no download items matching this category criteria.', 'simple-download-monitor' ) . '</p>';
	}
	// Else iterate cpt's
	else {

		$output = '';

		// See if user color option is selected
		$main_opts = get_option( 'sdm_downloads_options' );
		$color_opt = isset( $main_opts['download_button_color'] ) ? $main_opts['download_button_color'] : null;
		$def_color = isset( $color_opt ) ? str_replace( ' ', '', strtolower( $color_opt ) ) : 'green';

		if ( $fancy == '0' ) {
			include_once 'includes/templates-related/fancy0/sdm-fancy-0.php';
			$output .= sdm_generate_fancy0_category_display_output( $get_posts, $args );

			// TODO: Old code, to be removed later.
			/*
			// Iterate Download CPTs
			foreach ( $get_posts as $item ) {

				// Set download location
				$id = $item->ID;  // get each cpt ID
				$download_url = sdm_get_standard_download_url_from_id($id);

				// Get each cpt title
				$item_title = get_the_title( $id );
				$item_button_text = $button_text;

				if ( empty( $new_window ) ) {
					$new_window = get_post_meta( $id, 'sdm_item_new_window', true );
				}

				$window_target = empty( $new_window ) ? '_self' : '_blank';

				// Get the download button text.
				// Prioritize category shortcode param over custom button text from edit page.
				// Show default button text if both are empty.

				if (empty($item_button_text)) {
					$item_button_text = sdm_get_dl_button_text($id);
				}

				// Setup download button code
				$download_button_code = '<a href="' . $download_url . '" class="sdm_download ' . $def_color . '" title="' . esc_html($item_title) . '" target="' . $window_target . '">' . esc_attr($item_button_text) . '</a>';

				$main_advanced_opts = get_option( 'sdm_advanced_options' );

				//Check if Terms & Condition enabled
				$termscond_enable = isset( $main_advanced_opts['termscond_enable'] ) ? true : false;
				if ( $termscond_enable ) {
					$download_button_code = sdm_get_download_form_with_termsncond( $id, $args, 'sdm_download ' . $def_color );
				}

				//Check if reCAPTCHA enabled
				$recaptcha_enable = isset( $main_advanced_opts['recaptcha_enable'] ) ? true : false;
				if ( $recaptcha_enable ) {
					$download_button_code = sdm_get_download_form_with_recaptcha( $id, $args, 'sdm_download ' . $def_color );
				}

				// Generate download buttons
				$output .= '<div class="sdm_download_link">' . $download_button_code . '</div><br />';
			}  // End foreach 
			*/
		}
		// Fancy 1 and onwards handles the loop inside the template function
		elseif ( $fancy == '1' ) {
			include_once 'includes/templates-related/fancy1/sdm-fancy-1.php';
			$output .= sdm_generate_fancy1_category_display_output( $get_posts, $args );
		} elseif ( $fancy == '2' ) {
			include_once 'includes/templates-related/fancy2/sdm-fancy-2.php';
			$output .= sdm_generate_fancy2_category_display_output( $get_posts, $args );
		} elseif ( $fancy == '3' ) {
			include_once 'includes/templates-related/fancy3/sdm-fancy-3.php';
			$output .= sdm_generate_fancy3_category_display_output( $get_posts, $args );
		}

		// Pagination related
		if ( isset( $args['pagination'] ) ) {
			$posts_per_page      = $args['pagination'];
			$count_sdm_posts     = $query->found_posts;
			$published_sdm_posts = $count_sdm_posts;
			$total_pages         = ceil( $published_sdm_posts / $posts_per_page );

			$big        = 999999999; // Need an unlikely integer
			$pagination = paginate_links(
				array(
					'base'      => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
					'format'    => '',
					'add_args'  => '',
					'current'   => max( 1, get_query_var( 'paged' ) ),
					'total'     => $total_pages,
					'prev_text' => '&laquo;',
					'next_text' => '&raquo;',
				)
			);
			$output    .= '<div class="sdm_pagination">' . $pagination . '</div>';
		}

		// Return results
		return apply_filters( 'sdm_category_download_items_shortcode_output', $output, $args, $get_posts );
	}  // End else iterate cpt's
}

// Create category tree shortcode
function sdm_download_categories_shortcode() {
	return '<div class="sdm_object_tree">' . sdm_download_categories_tree_walker( 'sdm_categories' ) . '</div>';
}

/**
 * Return the HTML category tree of the `sdm_download_categories` shortcode for the terms under $parent.
 *
 * Note: this used to be a function declared inside the shortcode handler, which made a second use of the shortcode
 * on the same page a PHP fatal error ("Cannot redeclare").
 *
 * @param string $taxonomy
 * @param int $parent
 * @return string
 */
function sdm_download_categories_tree_walker( $taxonomy, $parent = 0 ) {

	// Get terms (check if has parent)
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'parent'     => $parent,
			'hide_empty' => false,
		)
	);

	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return '';
	}

	// Displaying as a list
	$out = '<ul>';
	// Cycle though the terms
	foreach ( $terms as $term ) {
		// The function calls itself to display child elements, if any
		$out .= '<li class="sdm_cat" id="' . esc_attr( $term->slug ) . '"><span id="' . esc_attr( $term->term_id ) . '" class="sdm_cat_title" style="cursor:pointer;">' . esc_html( $term->name ) . '</span>';
		$out .= '<p class="sdm_placeholder" style="margin-bottom:0;"></p>' . sdm_download_categories_tree_walker( $taxonomy, $term->term_id );
		$out .= '</li>';
	}
	$out .= '</ul>';
	return $out;
}

/**
 * Return HTML list with SDM categories rendered according to $atts.
 *
 * @param array $atts
 * @param int $parent
 * @return string
 */
function sdm_download_categories_list_walker( $atts, $parent = 0 ) {

	$count        = (bool) $atts['count'];
	$hierarchical = (bool) $atts['hierarchical'];
	$show_empty   = (bool) $atts['empty'];
	$list_tag     = $atts['numbered'] ? 'ol' : 'ul';

	// Get terms (check if has parent)
	$terms = get_terms(
		array(
			'taxonomy'   => 'sdm_categories',
			'parent'     => $parent,
			'hide_empty' => ! $show_empty,
		)
	);

	// Return empty string, if no terms found.
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return '';
	}

	// Produce list of download categories under $parent.
	$out = '<' . $list_tag . '>';

	foreach ( $terms as $term ) {
		$term_link = get_term_link( $term );
		$out .= '<li>'
		. '<a href="' . ( is_wp_error( $term_link ) ? '' : esc_url( $term_link ) ) . '">' . esc_html( $term->name ) . '</a>' // link
		. ( $count ? ( ' <span>(' . $term->count . ')</span>' ) : '' ) // count
		. ( $hierarchical ? sdm_download_categories_list_walker( $atts, $term->term_id ) : '' ) // subcategories
		. '</li>';
	}

	$out .= '</' . $list_tag . '>';

	return $out;
}

/**
 * Return output of `sdm_download_categories_list` shortcode.
 *
 * @param array $attributes
 * @return string
 */
function sdm_download_categories_list_shortcode( $attributes ) {

	$atts = shortcode_atts(
		array(
			'class'        => 'sdm-download-categories', // wrapper class
			'empty'        => '0', // show empty categories
			'numbered'     => '0', // use <ol> instead of <ul> to wrap the list
			'count'        => '0', // display count of items in every category
			'hierarchical' => '1', // display subcategories as well
		),
		$attributes
	);

	return '<div class="' . esc_attr( $atts['class'] ) . '">'
	. sdm_download_categories_list_walker( $atts )
	. '</div>';
}

function sdm_show_download_info_shortcode( $args ) {
	extract(
		shortcode_atts(
			array(
				'id'            => '',
				'download_info' => '',
			),
			$args
		)
	);

	if ( empty( $id ) || empty( $download_info ) ) {
		return '<div class="sdm_shortcode_error">Error! you must enter a value for "id" and "download_info" parameters.</div>';
	}

	//Available values: title, description, download_url, thumbnail, file_size, file_version, download_count

	$id             = absint( $id );
	$get_cpt_object = get_post( $id );

	// Check if the download is available for current visitor.
	$availability_check = sdm_check_if_download_item_available($get_cpt_object);
	if ( empty($availability_check['success']) ){
		$error_msg = isset($availability_check['message']) ? $availability_check['message'] : '';
		return sdm_download_unavailable_msg_box($error_msg);
	}

	if ( $download_info == 'title' ) {//download title
		$item_title = get_the_title( $id );
		return esc_attr($item_title);
	}

	if ( $download_info == 'description' ) {//download description
		$item_description = sdm_get_item_description_output( $id );
		return wp_kses_post($item_description);
	}

	if ( $download_info == 'download_url' ) {//download URL
		if ( sdm_download_url_requires_handler_checks( $get_cpt_object ) ) {
			// Return the standard download URL so the download request handler's checks (password, login, captcha, terms) apply.
			return esc_url( sdm_get_standard_download_url_from_id( $id ) );
		}
		$download_link = get_post_meta( $id, 'sdm_upload', true );
		return esc_url($download_link);
	}

	if ( $download_info == 'thumbnail' ) {//download thumb
		$download_thumbnail = get_post_meta( $id, 'sdm_upload_thumbnail', true );
		$download_thumbnail = '<img class="sdm_download_thumbnail_image" src="' . esc_url($download_thumbnail) . '" />';
		return wp_kses($download_thumbnail, array(
				'img' => array(
					'src'    => true,
					'class'  => true,
				),
			));
	}

	if ( $download_info == 'thumbnail_url' ) {//download thumbnail raw URL
		$download_thumbnail = get_post_meta( $id, 'sdm_upload_thumbnail', true );
		return esc_url($download_thumbnail);
	}

	if ( $download_info == 'file_size' ) {//download file size
		$file_size = get_post_meta( $id, 'sdm_item_file_size', true );
		return esc_attr($file_size);
	}

	if ( $download_info == 'file_version' ) {//download file version
		$file_version = get_post_meta( $id, 'sdm_item_version', true );
		return esc_attr($file_version);
	}

	if ( $download_info == 'download_count' ) {//download count
		$dl_count = sdm_get_download_count_for_post( $id );
		return esc_attr($dl_count);
	}

	return '<div class="sdm_shortcode_error">Error! The value of "download_info" field does not match any availalbe parameters.</div>';
}

/**
 * Check if the raw file URL of a download item must not be exposed to the current visitor.
 *
 * @param WP_Post $post_object The download item.
 *
 * @return bool True if the download must go through the download request handler.
 */
function sdm_download_url_requires_handler_checks( $post_object ) {
	// Password protected item.
	if ( ! empty( $post_object->post_password ) ) {
		return true;
	}

	// Only logged-in users can download, and this item doesn't allow anonymous downloads.
	$main_opts = get_option( 'sdm_downloads_options' );
	if ( ! empty( $main_opts['only_logged_in_can_download'] ) && sdm_get_logged_in_user() === false ) {
		$anonymous_can_download = get_post_meta( $post_object->ID, 'sdm_item_anonymous_can_download', true );
		if ( ! $anonymous_can_download ) {
			return true;
		}
	}

	// reCAPTCHA or Terms & Conditions must be completed before downloading.
	$main_advanced_opts = get_option( 'sdm_advanced_options' );
	if ( sdm_is_any_recaptcha_enabled() || isset( $main_advanced_opts['termscond_enable'] ) ) {
		return true;
	}

	return false;
}

function sdm_handle_show_all_dl_shortcode( $args ) {
	// WordPress passes an empty string (older versions) or an empty array when the shortcode has no attributes.
	// Adding "show_all" to the empty string was a PHP fatal error on PHP 8 (WordPress 6.0 to 6.4).
	$args = is_array( $args ) ? $args : array();

	if ( isset( $args['category_id'] ) ) {
		unset( $args['category_id'] );
	}
	if ( isset( $args['category_slug'] ) ) {
		unset( $args['category_slug'] );
	}
	$args['show_all'] = 1;
	return sdm_handle_category_shortcode( $args );
}
