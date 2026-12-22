<?php

/**
 * Get (filtered) list of all download button colors.
 *
 * @return array Array of colors: color key => color name.
 */
function sdm_get_download_button_colors() {
	return apply_filters(
		'sdm_download_button_color_options',
		array(
			'green'    => __( 'Green', 'simple-download-monitor' ),
			'blue'     => __( 'Blue', 'simple-download-monitor' ),
			'purple'   => __( 'Purple', 'simple-download-monitor' ),
			'teal'     => __( 'Teal', 'simple-download-monitor' ),
			'darkblue' => __( 'Dark Blue', 'simple-download-monitor' ),
			'black'    => __( 'Black', 'simple-download-monitor' ),
			'grey'     => __( 'Grey', 'simple-download-monitor' ),
			'pink'     => __( 'Pink', 'simple-download-monitor' ),
			'orange'   => __( 'Orange', 'simple-download-monitor' ),
			'white'    => __( 'White', 'simple-download-monitor' ),
		)
	);
}

function sdm_get_download_count_for_post( $id ) {
	// Get number of downloads by counting db columns matching postID
	global $wpdb;
	$table = $wpdb->prefix . 'sdm_downloads';
	$db_count = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . $table . ' WHERE post_id=%s', $id ) );

	// Check post meta to see if we need to offset the count before displaying to viewers
	$get_offset = get_post_meta( $id, 'sdm_count_offset', true );

	if ( $get_offset && $get_offset != '' ) {

		$db_count = $db_count + (int) $get_offset;
	}
	return $db_count;
}

/**
 * Counts all total downloads including offset count.
 *
 * @return number
 */
function sdm_get_download_count_for_all_posts() {
	global $wpdb;

	// For total count (COUNT(*): all the log rows were loaded to count them).
	$table    = $wpdb->prefix . 'sdm_downloads';
	$db_count = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $table );

	// For offset count
	$post_ids = $wpdb->get_col( 'SELECT ID FROM ' . $wpdb->posts . " WHERE post_type = 'sdm_downloads'" );

	// Check post meta for offset count.
	// Note: the loop used $wpdb->num_rows as its end, which get_post_meta() changes (it runs queries), so it could stop early.
	foreach ( $post_ids as $post_id ) {
		$get_offset = get_post_meta( $post_id, 'sdm_count_offset', true );
		if ( $get_offset && $get_offset != '' ) {
			$db_count = $db_count + (int) $get_offset;
		}
	}
	return $db_count;
}

function sdm_get_password_entry_form( $id, $args = array(), $class = '' ) {
	$action_url = WP_SIMPLE_DL_MONITOR_SITE_HOME_URL . '/?sdm_process_download=1&download_id=' . $id;

	//Get the download button text
	$button_text = isset( $args['button_text'] ) ? $args['button_text'] : '';
	if ( empty( $button_text ) ) {//Use the default text for the button
		$button_text_string = sdm_get_default_download_button_text( $id );
	} else { //Use the custom text
		$button_text_string = $button_text;
	}

	$uuid = uniqid( 'sdm-pass-' );

	$data = '';

	//Enter password label
	$enter_password_label = __( 'Enter Password to Download:', 'simple-download-monitor' );
	$enter_password_label = apply_filters( 'sdm_enter_password_to_download_label', $enter_password_label );
	$data                .= '<span class="sdm_enter_password_label_text">' . $enter_password_label . '</span>';

	//Check if new window is enabled
	$new_window    = get_post_meta( $id, 'sdm_item_new_window', true );
	$window_target = empty( $new_window ) ? '' : ' target="_blank"';
	$window_target = apply_filters('sdm_download_window_target', $window_target);

	//Form code
	$data .= '<form action="' . $action_url . '" method="post" id="' . $uuid . '" class="sdm-download-form"' . $window_target . '>';
	$data .= '<input type="password" name="pass_text" class="sdm_pass_text" value="" /> ';

	$data .= sdm_get_download_with_recaptcha();

	//Check if Terms & Condition enabled
	$data .= sdm_get_checkbox_for_termsncond();

	$data .= '<span class="sdm-download-button">';
	$data .= '<a href="#" name="sdm_dl_pass_submit" class="pass_sumbit sdm_pass_protected_download sdm_download_with_condition ' . esc_attr($class) . '">' . esc_attr($button_text_string) . '</a>';
	$data .= '</span>';
	$data .= '<input type="hidden" name="download_id" value="' . $id . '" />';
	$data .= '</form>';
	return $data;
}

/**
 * Get remote IP address.
 *
 * @link http://stackoverflow.com/questions/1634782/what-is-the-most-accurate-way-to-retrieve-a-users-correct-ip-address-in-php
 *
 * @param bool $ignore_private_and_reserved Ignore IPs that fall into private or reserved IP ranges.
 * @return mixed IP address as a string or null, if remote IP address cannot be determined (or is ignored).
 */
function sdm_get_ip_address( $ignore_private_and_reserved = false ) {
	$flags = $ignore_private_and_reserved ? ( FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) : 0;
	$header_order = array(
		'HTTP_X_REAL_IP', //Nginx/FastCGI
		'HTTP_X_FORWARDED_FOR', //Most proxies
		'HTTP_CLIENT_IP',
		'HTTP_X_FORWARDED', 
		'HTTP_X_CLUSTER_CLIENT_IP', 
		'HTTP_FORWARDED_FOR', 
		'HTTP_FORWARDED', 
		'REMOTE_ADDR' //Fallback (might be proxy IP)
	);
	//Trigger the filter hook to allow other plugins to modify the header order.
	$header_order = apply_filters('sdm_ip_address_header_order', $header_order);

	//Loop through the headers and check for a valid IP address
	foreach ( $header_order as $key ) {
		if ( array_key_exists( $key, $_SERVER ) === true ) {
			//X-Forwarded-For can contain multiple IPs, take the first one.
			foreach ( explode( ',', $_SERVER[ $key ] ) as $ip ) {
				$ip = trim( $ip ); // just to be safe

				if ( filter_var( $ip, FILTER_VALIDATE_IP, $flags ) !== false ) {
					//Filter hook to allow modification of the detected IP address.
					$ip = apply_filters('sdm_get_ip_address', $ip);
					return $ip;
				}
			}
		}
	}
	//No valid IP found. Filter hook.
	$ip = apply_filters('sdm_get_ip_address', '');
	return $ip;
}

/**
 * Get location information (country or other info) for given IP address.
 *
 * @param string $ip
 * @param string $purpose
 * @return mixed
 */
function sdm_ip_info( $ip, $purpose = 'location' ) {

	$continents = array(
		'AF' => 'Africa',
		'AN' => 'Antarctica',
		'AS' => 'Asia',
		'EU' => 'Europe',
		'OC' => 'Australia (Oceania)',
		'NA' => 'North America',
		'SA' => 'South America',
	);

	$data = sdm_get_ip_geo_data( $ip );
	if ( empty( $data ) ) {
		return null;
	}

	switch ( $purpose ) {
		case 'location':
			$continent_code = strtoupper( $data['continent_code'] );
			return array(
				'city'           => $data['city'],
				'state'          => $data['region'],
				'country'        => $data['country'],
				'country_code'   => $data['country_code'],
				'continent'      => isset( $continents[ $continent_code ] ) ? $continents[ $continent_code ] : null,
				'continent_code' => $data['continent_code'],
			);
		case 'address':
			$address = array( $data['country'] );
			if ( strlen( $data['region'] ) >= 1 ) {
				$address[] = $data['region'];
			}
			if ( strlen( $data['city'] ) >= 1 ) {
				$address[] = $data['city'];
			}
			return implode( ', ', array_reverse( $address ) );
		case 'city':
			return $data['city'];
		case 'state':
		case 'region':
			return $data['region'];
		case 'country':
			return $data['country'];
		case 'countrycode':
			return $data['country_code'];
	}

	// Invalid $purpose.
	return null;
}

/**
 * Returns normalized geolocation data for an IP address, using a transient cache.
 *
 * Successful lookups are cached for 7 days and failed lookups for 1 hour.
 *
 * @param string $ip The visitor's IP address.
 *
 * @return array|null Array with city, region, country, country_code and continent_code keys. Null when the lookup fails.
 */
function sdm_get_ip_geo_data( $ip ) {
	if ( empty( $ip ) || ! is_string( $ip ) ) {
		return null;
	}

	$cache_key = 'sdm_ipgeo_' . md5( $ip );
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	if ( 'fail' === $cached ) {
		return null;
	}

	/**
	 * Filters the geolocation data for an IP address before the built-in remote lookup (ipwho.is) is made.
	 * Return an array with city, region, country, country_code (2 letters) and continent_code keys from your own provider
	 * (for example, a local database) to skip the remote lookup, so the visitor's IP address isn't sent to ipwho.is.
	 *
	 * @param array|null $data Null by default.
	 * @param string     $ip   The IP address.
	 */
	$data = apply_filters( 'sdm_ip_info', null, $ip );
	$data = is_array( $data ) ? sdm_normalize_ip_geo_data( $data ) : null;

	if ( null === $data ) {
		// A private or reserved IP address (localhost, a local network) can't be located by the remote service:
		// don't send it, cache it or log a failure for it. (The filter above can still answer for these addresses.)
		if ( false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return null;
		}
		$data = sdm_get_ip_info_by_ipwho_is( $ip );
	}

	if ( null === $data ) {
		set_transient( $cache_key, 'fail', HOUR_IN_SECONDS );
	} else {
		set_transient( $cache_key, $data, 7 * DAY_IN_SECONDS );
	}

	return $data;
}

/**
 * Makes sure the geolocation data has all the expected string keys and a valid 2-letter country code.
 *
 * @param array $data Raw geolocation data.
 *
 * @return array|null
 */
function sdm_normalize_ip_geo_data( $data ) {
	$keys   = array( 'city', 'region', 'country', 'country_code', 'continent_code' );
	$result = array();
	foreach ( $keys as $key ) {
		$result[ $key ] = isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? trim( (string) $data[ $key ] ) : '';
	}

	if ( 2 !== strlen( $result['country_code'] ) ) {
		return null;
	}

	return $result;
}

/**
 * Looks up an IP address using the ipwho.is service.
 *
 * @param string $ip The visitor's IP address.
 *
 * @return array|null Normalized geolocation data or null on failure.
 */
function sdm_get_ip_info_by_ipwho_is( $ip ) {
	$url      = 'https://ipwho.is/' . rawurlencode( $ip );
	$response = wp_remote_get( $url, array( 'timeout' => 3 ) );

	if ( is_wp_error( $response ) ) {
		SDM_Debug::log( 'IP geolocation lookup failed. Provider: ipwho.is. Error: ' . $response->get_error_message(), false );
		return null;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 429 === $code ) {
		SDM_Debug::log( 'IP geolocation lookup failed. Provider: ipwho.is. HTTP code: 429 (rate limit exceeded).', false );
		return null;
	}
	if ( 200 !== $code ) {
		SDM_Debug::log( 'IP geolocation lookup failed. Provider: ipwho.is. HTTP code: ' . $code, false );
		return null;
	}

	$ipdat = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $ipdat ) || empty( $ipdat['success'] ) || empty( $ipdat['country_code'] ) ) {
		$message = ( is_array( $ipdat ) && isset( $ipdat['message'] ) && is_string( $ipdat['message'] ) ) ? $ipdat['message'] : 'invalid or incomplete response';
		SDM_Debug::log( 'IP geolocation lookup failed. Provider: ipwho.is. Message: ' . $message, false );
		return null;
	}

	return sdm_normalize_ip_geo_data(
		array(
			'city'           => isset( $ipdat['city'] ) ? $ipdat['city'] : '',
			'region'         => isset( $ipdat['region'] ) ? $ipdat['region'] : '',
			'country'        => isset( $ipdat['country'] ) ? $ipdat['country'] : '',
			'country_code'   => $ipdat['country_code'],
			'continent_code' => isset( $ipdat['continent_code'] ) ? $ipdat['continent_code'] : '',
		)
	);
}

/*
 * Checks if the string exists in the array key value of the provided array. If it doesn't exist, it returns the first key element from the valid values.
 */

function sdm_sanitize_value_by_array( $to_check, $valid_values ) {
	$keys = array_keys( $valid_values );
	$keys = array_map( 'strtolower', $keys );
	if ( in_array( $to_check, $keys ) ) {
		return $to_check;
	}
	return reset( $keys ); //Return the first element from the valid values
}

function sdm_get_logged_in_user() {
	$visitor_name = false;

	if ( is_user_logged_in() ) {  // Get WP user name (if logged in)
		$current_user = wp_get_current_user();
		$visitor_name = $current_user->user_login;
	}

	//WP eMember plugin integration
	if ( class_exists( 'Emember_Auth' ) ) {
		//WP eMember plugin is installed.
		$emember_auth = Emember_Auth::getInstance();
		$username     = $emember_auth->getUserInfo( 'user_name' );
		if ( ! empty( $username ) ) {//Member is logged in.
			$visitor_name = $username; //Override the visitor name to emember username.
		}
	}

	$visitor_name = apply_filters( 'sdm_get_logged_in_user_name', $visitor_name );

	return $visitor_name;
}

// Checks if current visitor is a bot
function sdm_visitor_is_bot() {
	$bots = array( 'archiver', 'baiduspider', 'bingbot', 'binlar', 'casper', 'checkprivacy', 'clshttp', 'cmsworldmap', 'comodo', 'curl', 'diavol', 'dotbot', 'DuckDuckBot', 'Exabot', 'email', 'extract', 'facebookexternalhit', 'feedfinder', 'flicky', 'googlebot', 'grab', 'harvest', 'httrack', 'ia_archiver', 'jakarta', 'kmccrew', 'libwww', 'loader', 'MJ12bot', 'miner', 'msnbot', 'nikto', 'nutch', 'planetwork', 'purebot', 'pycurl', 'python', 'scan', 'skygrid', 'slurp', 'sucker', 'turnit', 'vikspider', 'wget', 'winhttp', 'yandex', 'yandexbot', 'yahoo', 'youda', 'zmeu', 'zune', 'Sidetrade', 'AhrefsBot', 'Amazonbot' );

	$isBot = false;

	$user_agent = wp_kses_data( $_SERVER['HTTP_USER_AGENT'] );

	foreach ( $bots as $bot ) {
		if ( stripos( $user_agent, $bot ) !== false ) {
			$isBot = true;
		}
	}

	if ( empty( $user_agent ) || $user_agent == ' ' ) {
		$isBot = true;
	}

	//This filter can be used to override what you consider bot via your own custom function. You can read the user-agent value from the server var.
	$isBot = apply_filters( 'sdm_visitor_is_bot', $isBot );

	return $isBot;
}

function sdm_get_download_form_with_recaptcha( $id, $args = array(), $class = '' ) {
	$action_url = WP_SIMPLE_DL_MONITOR_SITE_HOME_URL . '/?sdm_process_download=1&download_id=' . $id;

	//Get the download button text
	$button_text = isset( $args['button_text'] ) ? $args['button_text'] : '';
	if ( empty( $button_text ) ) {//Use the default text for the button
		$button_text_string = sdm_get_default_download_button_text( $id );
	} else { //Use the custom text
		$button_text_string = $button_text;
	}

	$main_advanced_opts = get_option( 'sdm_advanced_options' );

	$new_window    = get_post_meta( $id, 'sdm_item_new_window', true );
	$window_target = empty( $new_window ) ? '' : ' target="_blank"';
	$window_target = apply_filters('sdm_download_window_target', $window_target);

	//Note: $window_target is the whole attribute (' target="_blank"'), so it isn't escaped with esc_attr() (that broke its quotes).
	$data = '<form action="' . $action_url . '" method="post" class="sdm-g-recaptcha-form sdm-download-form"' . $window_target . '>';

	$data .= '<div class="sdm-recaptcha-button">';

    if (sdm_is_recaptcha_v3_enabled()){
	    $data .= sdm_get_recaptcha_v3_html();
    } else {
		$data .= '<div class="g-recaptcha sdm-g-recaptcha"></div>';
    }

	//Check if Terms & Condition enabled
	$data .= sdm_get_checkbox_for_termsncond();

	$data .= '<a href="#" class="' . esc_attr($class) . ' sdm_download_with_condition">' . esc_attr($button_text_string) . '</a>';
	$data .= '</div>';
	$data .= '<input type="hidden" name="download_id" value="' . $id . '" />';
	$data .= '</form>';
	return $data;
}

function sdm_get_download_with_recaptcha() {
	if ( sdm_is_recaptcha_v3_enabled() ) {
        return sdm_get_recaptcha_v3_html();
	} else if (sdm_is_recaptcha_v2_enabled()) {
		return '<div class="g-recaptcha sdm-g-recaptcha"></div>';
    }
	return '';
}

function sdm_get_checkbox_for_termsncond() {
	$main_advanced_opts = get_option( 'sdm_advanced_options' );
	$termscond_enable   = isset( $main_advanced_opts['termscond_enable'] ) ? true : false;
	if ( $termscond_enable ) {
		$data  = '<div class="sdm-termscond-checkbox">';
		$data .= '<input type="checkbox" class="agree_termscond" value="1"/> ' . __( 'I agree to the ', 'simple-download-monitor' ) . '<a href="' . esc_url( isset( $main_advanced_opts['termscond_url'] ) ? $main_advanced_opts['termscond_url'] : '' ) . '" target="_blank">' . __( 'terms and conditions', 'simple-download-monitor' ) . '</a>';
		$data .= '</div>';
		return $data;
	}
	return '';
}

function sdm_get_download_form_with_termsncond( $id, $args = array(), $class = '' ) {
	$action_url = WP_SIMPLE_DL_MONITOR_SITE_HOME_URL . '/?sdm_process_download=1&download_id=' . $id;

	//Get the download button text
	$button_text = isset( $args['button_text'] ) ? $args['button_text'] : '';
	if ( empty( $button_text ) ) {//Use the default text for the button
		$button_text_string = sdm_get_default_download_button_text( $id );
	} else { //Use the custom text
		$button_text_string = $button_text;
	}

	$main_advanced_opts = get_option( 'sdm_advanced_options' );
	$termscond_enable   = isset( $main_advanced_opts['termscond_enable'] ) ? true : false;

	$new_window    = get_post_meta( $id, 'sdm_item_new_window', true );
	$window_target = empty( $new_window ) ? '' : ' target="_blank"';
	$window_target = apply_filters('sdm_download_window_target', $window_target);

	$data  = '<form action="' . $action_url . '" method="post" class="sdm-download-form"' . $window_target . '>';
	$data .= sdm_get_checkbox_for_termsncond();
	$data .= '<div class="sdm-termscond-button">';
	$data .= '<a href="#" class="' . esc_attr($class) . ' sdm_download_with_condition">' . esc_attr($button_text_string) . '</a>';
	$data .= '</div>';
	$data .= '<input type="hidden" name="download_id" value="' . $id . '" />';
	$data .= '</form>';
	return $data;
}

function sdm_get_default_download_button_text( $download_id ) {
	$default_text = __( 'Download Now!', 'simple-download-monitor' );
	$meta_text    = get_post_meta( $download_id, 'sdm_download_button_text', true );

	$button_text = ! empty( $meta_text ) ? $meta_text : $default_text;

	//Allow other plugins to filter the button text
	$button_text = apply_filters( 'sdm_download_button_text_filter', $button_text, $download_id );
	return $button_text;
}

/*
 * Use this function to read the current page's URL
 */
function sdm_get_current_page_url() {
	$page_url = 'http';

	if ( isset( $_SERVER['SCRIPT_URI'] ) && ! empty( $_SERVER['SCRIPT_URI'] ) ) {
		$page_url = $_SERVER['SCRIPT_URI'];
		$page_url = apply_filters( 'sdm_get_current_page_url', $page_url );
		return $page_url;
	}

	if ( isset( $_SERVER['HTTPS'] ) && ( $_SERVER['HTTPS'] == 'on' ) ) {
		$page_url .= 's';
	}
	$page_url .= '://';
	if ( isset( $_SERVER['SERVER_PORT'] ) && ( $_SERVER['SERVER_PORT'] != '80' ) ) {
		$page_url .= ltrim( $_SERVER['SERVER_NAME'], '.*' ) . ':' . $_SERVER['SERVER_PORT'] . $_SERVER['REQUEST_URI'];
	} else {
		$page_url .= ltrim( $_SERVER['SERVER_NAME'], '.*' ) . $_SERVER['REQUEST_URI'];
	}

	$page_url = apply_filters( 'sdm_get_current_page_url', $page_url );
	return $page_url;
}

/*
 * Use this function to redirect to a URL
 */
function sdm_redirect_to_url( $url, $delay = '0', $exit = '1' ) {
	$url = apply_filters( 'sdm_before_redirect_to_url', $url );
	if ( empty( $url ) ) {
		echo '<strong>';
		_e( 'Error! The URL value is empty. Please specify a correct URL value to redirect to!', 'simple-download-monitor' );
		echo '</strong>';
		exit;
	}
	if ( ! headers_sent() ) {
		header( 'Location: ' . $url );
	} else {
		echo '<meta http-equiv="refresh" content="' . esc_attr( $delay ) . ';url=' . esc_url( $url ) . '" />';
	}
	if ( $exit == '1' ) {//exit
		exit;
	}
}

/*
 * Utility function to insert a download record into the logs DB table. Used by addons sometimes.
 */
function sdm_insert_download_to_logs_table( $download_id ) {
	global $wpdb;

	if ( ! $download_id ) {
		SDM_Debug::log( 'Error! insert to logs function called with incorrect download item id.', false );
		return;
	}

	$main_option = get_option( 'sdm_downloads_options' );

	$download_title = get_the_title( $download_id );
	$download_link  = get_post_meta( $download_id, 'sdm_upload', true );

	$ipaddress = '';
	//Check if do not capture IP is enabled.
	if ( ! isset( $main_option['admin_do_not_capture_ip'] ) ) {
			$ipaddress = sdm_get_ip_address();
	}

	$user_agent = '';
	//Check if do not capture User Agent is enabled.
	if ( ! isset( $main_option['admin_do_not_capture_user_agent'] ) ) {
			//Get the user agent data. The get_browser() function doesn't work on many servers. So use the HTTP var.
		if ( isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
				$user_agent = sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] );
		}
	}

	$referrer_url = '';
	//Check if do not capture Referer URL is enabled.
	if ( ! isset( $main_option['admin_do_not_capture_referrer_url'] ) ) {
			//Get the user agent data. The get_browser() function doesn't work on many servers. So use the HTTP var.
		if ( isset( $_SERVER['HTTP_REFERER'] ) ) {
				$referrer_url = sanitize_text_field( $_SERVER['HTTP_REFERER'] );
		}
	}

	$date_time = current_time( 'mysql' );

	$visitor_name = sdm_get_logged_in_user();
	$visitor_name = ( $visitor_name === false ) ? __( 'Not Logged In', 'simple-download-monitor' ) : $visitor_name;

	// Get option for global disabling of download logging
	$no_logs = isset( $main_option['admin_no_logs'] );

	// Get optoin for logging only unique IPs
	$unique_ips = isset( $main_option['admin_log_unique'] );

	// Get post meta for individual disabling of download logging
	$get_meta             = get_post_meta( $download_id, 'sdm_item_no_log', true );
	$item_logging_checked = isset( $get_meta ) && $get_meta === 'on' ? 'on' : 'off';

	$dl_logging_needed = true;

	// Check if download logs have been disabled (globally or per download item)
	if ( $no_logs === true || $item_logging_checked === 'on' ) {
			$dl_logging_needed = false;
	}

	// Check if we are only logging unique ips
	if ( $unique_ips === true ) {
			$check_ip = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'sdm_downloads WHERE post_id = %d AND visitor_ip = %s', $download_id, $ipaddress ) );

			//This IP is already logged for this download item. No need to log it again.
		if ( $check_ip ) {
				$dl_logging_needed = false;
		}
	}

	// Check if "Do Not Count Downloads from Bots" setting is enabled
	if ( isset( $main_option['admin_dont_log_bots'] ) ) {
			//it is. Now let's check if visitor is a bot
		if ( sdm_visitor_is_bot() ) {
				//visitor is a bot. We neither log nor count this download
				$dl_logging_needed = false;
		}
	}

	if ( $dl_logging_needed ) {
			// We need to log this download.
			// The country is looked up only for a download that is logged (see the download request handler).
			$visitor_country = ! empty( $ipaddress ) ? sdm_ip_info( $ipaddress, 'country' ) : '';

			$table = $wpdb->prefix . 'sdm_downloads';
			$data  = array(
				'post_id'         => $download_id,
				'post_title'      => $download_title,
				'file_url'        => $download_link,
				'visitor_ip'      => $ipaddress,
				'date_time'       => $date_time,
				'visitor_country' => $visitor_country,
				'visitor_name'    => $visitor_name,
				'user_agent'      => $user_agent,
				'referrer_url'    => $referrer_url,
			);

			$data         = array_filter( $data ); //Remove any null values.
			$insert_table = $wpdb->insert( $table, $data );

			if ( $insert_table ) {
					//Download request was logged successfully
					SDM_Debug::log( 'Download has been logged in the logs table for download ID: ' . $download_id );
			} else {
					//Failed to log the download request
					SDM_Debug::log( 'Error! Failed to log the download request in the database table.', false );
			}
	}
}

function sdm_sanitize_text( $text ) {
	$text = htmlspecialchars( $text );
	$text = strip_tags( $text );
	$text = sanitize_text_field( $text );
	$text = esc_attr( $text );
	return $text;
}

/*
* Useful for using with wp_kses() function.
*/
function sdm_sanitize_allowed_tags() {
	$my_allowed = wp_kses_allowed_html( 'post' );

	// form fields - input
	$my_allowed['input'] = array(
			'class' => array(),
			'id'    => array(),
			'name'  => array(),
			'value' => array(),
			'type'  => array(),
			'step' => array(),
			'min' => array(),
			'checked' => array(),
			'size' => array(),
			'readonly' => array(),
			'style' => array(),
			'placeholder' => array(),
			'required' => array(),
	);
	// select
	$my_allowed['select'] = array(
			'class'  => array(),
			'id'     => array(),
			'name'   => array(),
			'value'  => array(),
			'type'   => array(),
			'placeholder' => array(),
			'required' => array(),
	);
	// select options
	$my_allowed['option'] = array(
			'selected' => array(),
			'value' => array(),
	);
	// button
	$my_allowed['button'] = array(
			'type' => array(),
			'class' => array(),
			'id' => array(),
			'style' => array(),
	);
	// style
	$my_allowed['style'] = array(
			'types' => array(),
	);

	return $my_allowed;
}

/*
* Useful for using with wp_kses() function.
*/
function sdm_sanitize_allowed_tags_expanded() {
	$my_allowed = sdm_sanitize_allowed_tags();

	//Expanded allowed button tags
	if( isset( $my_allowed['input'] ) && is_array( $my_allowed['input'] ) ){
		$input_extra = array(
			'onclick' => array(),
		);
		$my_allowed['input'] = array_merge( $my_allowed['input'] , $input_extra);
	}

	// iframe
	$my_allowed['iframe'] = array(
			'src'             => array(),
			'height'          => array(),
			'width'           => array(),
			'frameborder'     => array(),
			'allowfullscreen' => array(),
	);

	// allow for some inline jquery
	$my_allowed['script'] = array();

	return $my_allowed;
}

/**
 * Retrieves the download button text for a download item.
 * If download is provided, get the custom download button text if available. Else return default text.
 * 
 * @param int|null $download_id The download id to fetch the custom button text if have any.
 * 
 * @return string Download button text.
 */
function sdm_get_dl_button_text($download_id = null){
	$default_button_text = __( 'Download Now!', 'simple-download-monitor' );
	if (empty($download_id)) {
		return $default_button_text;
	}

	$custom_button_text = sanitize_text_field(get_post_meta($download_id, 'sdm_download_button_text', true));
	
	return !empty($custom_button_text) ? $custom_button_text : $default_button_text;
}

function sdm_get_standard_download_url_from_id( $download_id ) {
	$homepage = rtrim( get_bloginfo( 'url' ), '/' ); // Remove the trailing slash (if there is one)
	$download_url = $homepage . '/?sdm_process_download=1&download_id=' . $download_id;
	return $download_url;
}

/**
 * Get the capability settings for SDM admin sections.
 * Default 'manage_options', which is a admin capability. 
 * 
 * @return string User capability to get access to SDM admin. 
 */
function get_sdm_admin_access_permission(){
	$main_opts = get_option( 'sdm_downloads_options' );
	$admin_dashboard_access_permission = isset($main_opts['admin-dashboard-access-permission']) && !empty($main_opts['admin-dashboard-access-permission']) ? sanitize_text_field($main_opts['admin-dashboard-access-permission']) : 'manage_options';
    $admin_dashboard_access_permission = apply_filters("sdm_dashboard_access_role", $admin_dashboard_access_permission);
	return $admin_dashboard_access_permission;
}

/*
 * Check if the current page is an admin page of the SDM plugin.
 */
function is_sdm_admin_page() {
	if( !is_admin() ){
		//Not an admin page
		return false;
	}

	//Check if this is an admin page of the SDM plugin
	if ( isset( $_GET['post_type'] ) && ( stripos( $_GET['post_type'], 'sdm_downloads' ) !== false ) ) {
		//This is an admin page (admin menu page) of the SDM plugin
		return true;
	}
	return false;
}

function sdm_is_any_recaptcha_enabled(){
	return sdm_is_recaptcha_v2_enabled() || sdm_is_recaptcha_v3_enabled();
}

function sdm_is_recaptcha_v2_enabled(){
	$advanced_settings = get_option( 'sdm_advanced_options' );

	return isset( $advanced_settings[ 'recaptcha_enable' ] ) && $advanced_settings[ 'recaptcha_enable' ] == 'on';
}

function sdm_is_recaptcha_v3_enabled(){
	$advanced_settings = get_option( 'sdm_advanced_options' );

	return isset( $advanced_settings[ 'recaptcha_v3_enable' ] ) && $advanced_settings[ 'recaptcha_v3_enable' ] == 'on';
}

function sdm_get_recaptcha_v3_html(){
	wp_enqueue_script('sdm-recaptcha-v3-scripts-lib');

	// This input field programmatically stores captcha token using js to send the token to the server with form submission.
    return '<input type="hidden" class="sdm-g-recaptcha-v3-response" name="g-recaptcha-response"/>';
}

function sdm_dl_request_intermediate_page($content) {
	wp_enqueue_script( 'sdm-intermediate-page-scripts', WP_SIMPLE_DL_MONITOR_URL . '/js/sdm_intermediate_page.js' , array(), WP_SIMPLE_DL_MONITOR_VERSION);

    // The redirect url when leaving this intermediate page.
    $download_id = isset($_REQUEST['download_id']) ? sanitize_text_field($_REQUEST['download_id']) : '';
	$redirect_url = apply_filters('sdm_redirect_url_from_intermediate_page', '', $download_id);
	?>
	<!DOCTYPE html>
	<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>" />
        <meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
	</head>
	<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>

	<main class="sdm_dl_request_intermediate_page_content">
		<?php echo wp_kses_post($content) ?>

        <?php // The following renders after captcha verification successful and download has started. ?>
        <div id="sdm_after_captcha_verification_content" class="hidden">
            <p><?php _e('CAPTCHA verification successful. Once the download is complete, click the button below to return.', 'simple-download-monitor') ?></p>
            <button id="sdm_intermediate_page_manual_redirection_btn" class="sdm_download white"><?php _e('Go Back', 'simple-download-monitor') ?></button>
        </div>

		<input type="hidden" id="sdm_redirect_form_intermediate_page_url" value="<?php echo esc_url_raw($redirect_url) ?>">
	</main>

	<?php wp_footer(); ?>
	</body>
	</html>
	<?php
	exit;
}

function sdm_load_template( $fancy, $args = array(), $load_once = false ) {
	$fancy = strval( $fancy );
	$template_name = 'sdm-fancy-' . $fancy . '.php';
	$template_files = array(
		'simple-download-monitor/'. $template_name,
	);

	//Filter hook to allow overriding of the template file path
	$template_files = apply_filters( 'sdm_load_template_files', $template_files, $template_name);
	
	$located = locate_template($template_files);

    $plugin_template_path = WP_SIMPLE_DL_MONITOR_TEMPLATE_DIR . '/sdm-fancy-'.$fancy.'.php';

	if ( empty($located) && file_exists( $plugin_template_path ) ) {
		$located = $plugin_template_path;
	}

	$tpl_html = '';

	if ( ! empty( $located ) ) {
		// Template file found in theme. Load it.
		ob_start();

		if ($load_once) {
			include_once $located;
		} else {
			include $located;
		}

		$tpl_html = ob_get_clean();
	}

	return $tpl_html;
}

/**
 * Checks if a download item can be viewed/downloaded by the current visitor.
 *
 * @param WP_Post $post_object The download item post object.
 * @return bool
 */
function sdm_is_download_item_viewable( $post_object ) {

    // Accept a post ID or a post object.
    $post_object = get_post( $post_object );

    if ( empty( $post_object ) ) {
        return false;
    }

    $viewable = true;

    if ( ! sdm_is_downloads_of_unpublished_items_allowed() ) {
        // Published items with a publicly viewable status are allowed.
        $viewable = is_post_publicly_viewable( $post_object );

        // Allow a user who can edit this item (e.g. an admin previewing a draft) to access it.
        if ( ! $viewable && current_user_can( 'edit_post', $post_object->ID ) ) {
            $viewable = true;
        }
    }

	//Filter to override the viewability check of a download item.
    return apply_filters( 'sdm_is_download_item_viewable', $viewable, $post_object );
}

function sdm_is_downloads_of_unpublished_items_allowed() {
    $main_opts = get_option( 'sdm_downloads_options' );
    $allow_downloads_of_unpublished_items = empty( $main_opts['general_allow_downloads_of_unpublished_items'] ) ? false : true;

    return $allow_downloads_of_unpublished_items;
}


function sdm_check_if_download_item_available($post_object) {
    $message = '';
    $success = true;
    $status  = 200; // HTTP status code to use when the download is refused.

    if ( empty($post_object) || $post_object->post_type != 'sdm_downloads' ) {
        $message = __( 'Error! Incorrect download item id.', 'simple-download-monitor' );
        $success  = false;
        $status   = 404;
    } else if ( ! sdm_is_download_item_viewable( $post_object ) ) {
        $message =  __( 'Error! This download item is not available! It may be unpublished, private, or you may not have permission to view it.', 'simple-download-monitor' );
        $success  = false;
        $status   = 403;
    }

    return compact( 'success', 'message', 'status' );
}

function sdm_check_and_die_if_download_unavailable($post_object){
    $result = sdm_check_if_download_item_available($post_object);

    if ( empty($result['success']) ){
        wp_die($result['message'], '', array( 'response' => $result['status'] ));
    }
}

/**
 * Sends the caching headers for a file download, so the file isn't stored by the browser or a shared cache (proxy, CDN).
 *
 * @return void
 */
function sdm_send_no_cache_download_headers() {
	header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0' );
	header( 'Pragma: no-cache' );
	header( 'Expires: 0' );
}

function sdm_download_unavailable_msg_box( $msg ) {
    $output = '<div class="sdm_yellow_box">';
    $output .= '<p class="description">';
    $output .= !empty($msg) ? esc_html($msg) : __('The download item is unavailable!', 'simple-download-monitor');
    $output .= '</p>';
    $output .= '</div>';

    return $output;
}