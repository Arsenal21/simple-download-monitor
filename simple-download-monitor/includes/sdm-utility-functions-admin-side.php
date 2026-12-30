<?php

function sdm_export_download_logs_to_csv( $start_date, $end_date ) {
	$csv_file_name = sprintf( 'sdm-download-logs-%s_%s.csv', $start_date, $end_date );
	header( 'Content-Type: text/csv' );
	header( 'Content-Disposition: attachment; filename="' . $csv_file_name . '"' );
	header( 'Pragma: no-cache' );
	header( 'Expires: 0' );

	$fp = fopen( 'php://output', 'w' );
	// The UTF-8 byte order mark: without it, Excel can show accented and other non-English characters incorrectly.
	fwrite( $fp, "\xEF\xBB\xBF" );

	foreach ( sdm_get_download_logs_csv_rows( $start_date, $end_date ) as $row ) {
		fputcsv( $fp, $row );
	}

	exit();
}

/**
 * The rows of the download logs CSV file (the Export tab of the Logs page): the column names, then the log entries
 * of the date range, newest first.
 *
 * @param string $start_date The first day (yyyy-mm-dd).
 * @param string $end_date The last day (yyyy-mm-dd).
 *
 * @return array
 */
function sdm_get_download_logs_csv_rows( $start_date, $end_date ) {
	//appending time to start and end date
	$start_date_time = $start_date . ' 00:00:00';
	$end_date_time   = $end_date . ' 23:59:59';

	global $wpdb;
	$table_name      = $wpdb->prefix . 'sdm_downloads';
	$resultset_query = $wpdb->prepare( "SELECT * FROM $table_name WHERE date_time BETWEEN %s AND %s ORDER BY id DESC", $start_date_time, $end_date_time );
	$resultset       = $wpdb->get_results( $resultset_query, OBJECT );

	//The rows have the User Agent too (its column name was missing).
	$rows = array(
		array( 'Log ID', 'Download ID', 'Download Title', 'File URL', 'Date', 'IP Address', 'Country', 'Name', 'User Agent' ),
	);

	foreach ( $resultset as $result ) {
		$fields = array( $result->id, $result->post_id, $result->post_title, $result->file_url, $result->date_time, $result->visitor_ip, $result->visitor_country, $result->visitor_name, $result->user_agent );
		$rows[] = array_map( 'sdm_csv_safe_cell', $fields );
	}

	return $rows;
}

/**
 * Makes a CSV cell safe to open in a spreadsheet: a value that starts with =, +, -, @, a tab or a carriage return
 * is read as a formula by Excel and similar apps, so a ' is added in front of it.
 * Some values come from the visitor (the User-Agent of the download request).
 *
 * @param mixed $value
 *
 * @return mixed
 */
function sdm_csv_safe_cell( $value ) {
	if ( is_string( $value ) && '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
		return "'" . $value;
	}
	return $value;
}

function sdm_get_downloads_by_date( $start_date = '', $end_date = '', $ids = array(), $returnStr = true ) {
	global $wpdb;

	$post_ids_condition = '';
	if (!empty($ids)) {
		$post_ids_condition = ' AND post_id IN (' . implode( ',', $ids ) . ') ';
	}

	$query = "SELECT COUNT(id) as cnt, DATE_FORMAT(`date_time`,'%%Y-%%m-%%d') as day
            FROM " . $wpdb->prefix . "sdm_downloads
            WHERE DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')>=%s
            AND DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')<=%s
            ". $post_ids_condition ."
            GROUP BY day ORDER BY date_time";

	$q = $wpdb->prepare( $query, $start_date, $end_date );

	$res = $wpdb->get_results( $q, ARRAY_A );
	if ( $returnStr ) {
		$downloads_by_date_str = '';
		foreach ( $res as $item ) {
			$downloads_by_date_str .= '["' . $item['day'] . '", ' . $item['cnt'] . '],';
		}
		return $downloads_by_date_str;
	} else {
		return $res;
	}
}

function sdm_get_downloads_by_country( $start_date = '', $end_date = '', $ids = array(), $returnStr = true ) {

	global $wpdb;

	$post_ids_condition = '';
	if (!empty($ids)) {
		$post_ids_condition = ' AND post_id IN (' . implode( ',', $ids ) . ') ';
	}

	$query = "SELECT COUNT(id) as cnt, visitor_country as country
            FROM " . $wpdb->prefix . "sdm_downloads
            WHERE DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')>=%s
            AND DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')<=%s
            ". $post_ids_condition ."
            GROUP BY visitor_country";

	$q   = $wpdb->prepare( $query, $start_date, $end_date );

	$res = $wpdb->get_results( $q, ARRAY_A );

	if ( $returnStr ) {
		$downloads_by_country_str = "['Country', 'Downloads'],";
		foreach ( $res as $item ) {
			$downloads_by_country_str .= '["' . $item['country'] . '", ' . $item['cnt'] . '],';
		}
		return $downloads_by_country_str;
	} else {
		return $res;
	}
}

/**
 * Retrieves all user agent fields form downloads
 *
 * @param string $start_date
 * @param string $end_date
 *
 * @return array
 */
function sdm_get_all_download_user_agent( $start_date = '', $end_date = '', $ids = array() ) {
	global $wpdb;

	$post_ids_condition = '';
	if (!empty($ids)) {
		$post_ids_condition = ' AND post_id IN (' . implode( ',', $ids ) . ')';
	}

	$query = "SELECT user_agent
            FROM " . $wpdb->prefix . "sdm_downloads
            WHERE DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')>=%s
            AND DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')<=%s
            ". $post_ids_condition;

	$q = $wpdb->prepare( $query, $start_date, $end_date );

	return $wpdb->get_results( $q, ARRAY_A );
}

/**
 * Processes all user agent to browser
 *
 * @param string $start_date
 * @param string $end_date
 *
 * @return array
 */

function sdm_get_all_downloads_by_browser( $start_date = '', $end_date = '', $ids = array() ) {
	$user_agents = sdm_get_all_download_user_agent( $start_date, $end_date, $ids );

	$browsers = array();
	foreach ( $user_agents as $agent ) {
		$browserArray = array(
			'Microsoft Edge'    => 'Edg',
			'Opera'             => '(OPR)|(OPX)',
			'Vivaldi'           => 'Vivaldi',
			'Firefox'           => 'Firefox',
			'Samsung Browser'   => 'SamsungBrowser',
			'Chrome'            => 'Chrome',
			'Internet Explorer' => 'MSIE',
			'Safari'            => 'Safari',
		);
		$browser      = 'Other';
		foreach ( $browserArray as $k => $v ) {
			if ( preg_match( "/$v/", $agent['user_agent'] ) ) {
				$browser = $k;
				break;
			}
		}
		if ( isset( $browsers[ $browser ] ) ) {
			$browsers[ $browser ] += 1;
		} else {
			$browsers[ $browser ] = 1;
		}
	}
	return moveArrayElementToEnd( $browsers, 'Other' );
}

/**
 * Processes all user agent to operating system
 *
 * @param string $start_date
 * @param string $end_date
 *
 * @return array
 */

function sdm_get_all_downloads_by_os( $start_date = '', $end_date = '', $ids = array() ) {
	$user_agents = sdm_get_all_download_user_agent( $start_date, $end_date, $ids );

	$operating_systems = array();
	foreach ( $user_agents as $agent ) {
		$osArray = array(
			'Windows 10 Phone' => '(Windows Phone)|(Microsoft; Lumia)',
			'Android'          => '(Linux; Android)|Android',
			'ChromeOS'         => '(X11; CrOS)',
			'SymbianOS'        => 'SymbianOS',
			'Windows 98'       => '(Win98)|(Windows 98)',
			'Windows 2000'     => '(Windows 2000)|(Windows NT 5.0)',
			'Windows ME'       => 'Windows ME',
			'Windows XP'       => '(Windows XP)|(Windows NT 5.1)',
			'Windows Vista'    => 'Windows NT 6.0',
			'Windows 8'        => 'Windows NT 6.2',
			'Windows 8.1'      => 'Windows NT 6.3',
			'Windows 7'        => '(Windows NT 6.1)|(Windows NT 7.0)',
			'Windows 10'       => 'Windows NT 10.0',
			'Linux'            => '(X11)|(Linux)',
			'iOS'              => '(Apple-iPhone)|(iPhone)|(iPhone OS)',
			'macOS'            => '(Mac_PowerPC)|(Macintosh)|(Mac OS)',
		);
		$os      = 'Other';
		foreach ( $osArray as $k => $v ) {
			if ( preg_match( "/$v/", $agent['user_agent'] ) ) {
				$os = $k;
				break;
			}
		}
		if ( isset( $operating_systems[ $os ] ) ) {
			$operating_systems[ $os ] += 1;
		} else {
			$operating_systems[ $os ] = 1;
		}
	}
	return moveArrayElementToEnd( $operating_systems, 'Other' );
}

/**
 * Retrieves top user by total download count.
 *
 * @param string $start_date
 * @param string $end_date
 * @param int    $limit Total number of records to retrieve
 *
 * @return array
 */
function sdm_get_top_users_by_download_count( $start_date = '', $end_date = '', $ids = array(), $limit = 25 ) {
	global $wpdb;

	$post_ids_condition = '';
	if (!empty($ids)) {
		$post_ids_condition = ' AND post_id IN (' . implode( ',', $ids ) . ') ';
	}

	$q   = $wpdb->prepare(
		'SELECT COUNT(id) as cnt, visitor_name
            FROM ' . $wpdb->prefix . "sdm_downloads
            WHERE DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')>=%s
            AND DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')<=%s
            ". $post_ids_condition ."
            GROUP BY visitor_name 
			ORDER BY cnt DESC 
			LIMIT $limit",
		$start_date,
		$end_date
	);
	$res = $wpdb->get_results( $q, ARRAY_A );

	return $res;
}

/**
 * Retrieves top downloads by download count
 *
 * @param string $start_date
 * @param string $end_date
 * @param int    $limit Total number of records to retrieve
 *
 * @return array
 */
function sdm_get_top_downloads_by_count( $start_date = '', $end_date = '', $ids = array(), $limit = 25 ) {
	global $wpdb;

	$post_ids_condition = '';
	if (!empty($ids)) {
		$post_ids_condition = ' AND post_id IN (' . implode( ',', $ids ) . ') ';
	}

	$query = 'SELECT COUNT(id) as cnt, post_title
            FROM ' . $wpdb->prefix . "sdm_downloads
            WHERE DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')>=%s
            AND DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')<=%s
            ". $post_ids_condition ."
            GROUP BY post_title 
            ORDER BY cnt DESC LIMIT $limit";

	$q   = $wpdb->prepare($query, $start_date, $end_date );
	$res = $wpdb->get_results( $q, ARRAY_A );

	return $res;
}

/**
 * Reads the submitted filter form of the Stats page (used by the page and by its CSV export).
 *
 * @return array {
 *     @type string $start_date  The first day (yyyy-mm-dd), 30 days ago by default. Not validated.
 *     @type string $end_date    The last day (yyyy-mm-dd), today by default. Not validated.
 *     @type int    $category_id The sdm_categories term ID, 0 for all categories.
 *     @type int[]  $entered_ids The entered download IDs.
 *     @type int[]  $ids         The IDs filter for the stats functions, see sdm_get_stats_filter_ids().
 * }
 */
function sdm_get_stats_filters_from_request() {
	// Default start date is 30 days back.
	$start_date = isset( $_POST['sdm_stats_start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['sdm_stats_start_date'] ) ) : date( 'Y-m-d', time() - 60 * 60 * 24 * 30 );
	$end_date   = isset( $_POST['sdm_stats_end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['sdm_stats_end_date'] ) ) : date( 'Y-m-d', time() );

	$entered_ids = isset( $_POST['sdm_stats_dl_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['sdm_stats_dl_ids'] ) ) : '';
	$entered_ids = array_filter( array_map( 'intval', explode( ',', $entered_ids ) ) );

	// An invalid category is the same as "All Categories".
	$category_id = isset( $_POST['sdm_stats_category'] ) ? absint( sanitize_text_field( wp_unslash( $_POST['sdm_stats_category'] ) ) ) : 0;
	if ( $category_id && ! get_term( $category_id, 'sdm_categories' ) instanceof WP_Term ) {
		$category_id = 0;
	}

	return array(
		'start_date'  => $start_date,
		'end_date'    => $end_date,
		'category_id' => $category_id,
		'entered_ids' => $entered_ids,
		'ids'         => sdm_get_stats_filter_ids( $category_id, $entered_ids ),
	);
}

/**
 * The IDs filter for the stats functions: the download items of a category (and its child categories), the entered IDs,
 * or the IDs that are in both.
 *
 * The stats functions read an empty array as "no filter". So when a category is selected and nothing matches, this returns
 * array( -1 ), an ID that no download item has, and the stats are empty instead of being the stats of all the items.
 *
 * @param int   $category_id The sdm_categories term ID, 0 for all categories.
 * @param int[] $entered_ids The entered download IDs, an empty array for all items.
 *
 * @return int[] An empty array only when there is no filter.
 */
function sdm_get_stats_filter_ids( $category_id, $entered_ids = array() ) {
	if ( empty( $category_id ) ) {
		return $entered_ids;
	}

	$ids = get_posts(
		array(
			'post_type'      => 'sdm_downloads',
			'post_status'    => array_values( array_diff( get_post_stati(), array( 'trash', 'auto-draft' ) ) ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'tax_query'      => array(
				array(
					'taxonomy'         => 'sdm_categories',
					'field'            => 'term_id',
					'terms'            => array( (int) $category_id ),
					'include_children' => true,
				),
			),
		)
	);
	$ids = array_map( 'intval', $ids );

	if ( ! empty( $entered_ids ) ) {
		$ids = array_values( array_intersect( $ids, $entered_ids ) );
	}

	return empty( $ids ) ? array( -1 ) : $ids;
}

/**
 * The total downloads of each download item in a date range, counted per item ID (items with the same title stay separate).
 * Sorted by total downloads (highest first), then by title.
 *
 * @param string $start_date
 * @param string $end_date
 * @param int[]  $ids The items to include, also those without downloads in the date range (an ID without a download item
 *                    and without log entries is skipped). Empty for every item that has downloads in the date range.
 *
 * @return array Rows with the keys post_id, post_title, cnt and deleted (the item doesn't exist any more).
 */
function sdm_get_download_totals_by_item( $start_date, $end_date, $ids = array() ) {
	global $wpdb;
	$table_name = $wpdb->prefix . 'sdm_downloads';
	$ids        = array_unique( array_map( 'intval', $ids ) );

	$post_ids_condition = '';
	if ( ! empty( $ids ) ) {
		$post_ids_condition = ' AND post_id IN (' . implode( ',', $ids ) . ')';
	}

	$counts = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT post_id, COUNT(id) as cnt
			FROM $table_name
			WHERE DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')>=%s
			AND DATE_FORMAT(`date_time`,'%%Y-%%m-%%d')<=%s
			$post_ids_condition
			GROUP BY post_id",
			$start_date,
			$end_date
		),
		ARRAY_A
	);
	$counts = array_map( 'intval', wp_list_pluck( $counts, 'cnt', 'post_id' ) );

	if ( empty( $ids ) ) {
		$ids = array_keys( $counts );
	}
	if ( empty( $ids ) ) {
		return array();
	}

	// Load the items and their categories with a few queries instead of some for each item.
	_prime_post_caches( $ids, true, false );

	$titles      = array();
	$deleted_ids = array();
	foreach ( $ids as $id ) {
		$post = $id > 0 ? get_post( $id ) : null;
		if ( $post && 'sdm_downloads' === $post->post_type ) {
			$titles[ $id ] = $post->post_title;
		} else {
			$deleted_ids[] = $id;
		}
	}

	// The title of a deleted item is the one in its last log entry.
	$logged_titles = array();
	if ( ! empty( $deleted_ids ) ) {
		$logged_titles = $wpdb->get_results(
			"SELECT post_id, post_title FROM $table_name WHERE id IN (
				SELECT MAX(id) FROM $table_name WHERE post_id IN (" . implode( ',', $deleted_ids ) . ') GROUP BY post_id
			)',
			ARRAY_A
		);
		$logged_titles = wp_list_pluck( $logged_titles, 'post_title', 'post_id' );
	}

	$rows = array();
	foreach ( $ids as $id ) {
		$deleted = ! isset( $titles[ $id ] );
		if ( $deleted && ! isset( $logged_titles[ $id ] ) ) {
			continue;
		}
		$rows[] = array(
			'post_id'    => $id,
			'post_title' => $deleted ? $logged_titles[ $id ] : $titles[ $id ],
			'cnt'        => isset( $counts[ $id ] ) ? $counts[ $id ] : 0,
			'deleted'    => $deleted,
		);
	}

	usort(
		$rows,
		function ( $a, $b ) {
			if ( $a['cnt'] !== $b['cnt'] ) {
				return $b['cnt'] - $a['cnt'];
			}
			$by_title = strcasecmp( $a['post_title'], $b['post_title'] );
			return 0 !== $by_title ? $by_title : $a['post_id'] - $b['post_id'];
		}
	);

	return $rows;
}

/**
 * The rows of the Stats page CSV file: the column names, then the total downloads of each item.
 *
 * @param string $start_date The first day (yyyy-mm-dd).
 * @param string $end_date The last day (yyyy-mm-dd).
 * @param int[]  $ids See sdm_get_download_totals_by_item().
 *
 * @return array
 */
function sdm_get_stats_csv_rows( $start_date, $end_date, $ids = array() ) {
	$rows = array(
		array(
			__( 'Download ID', 'simple-download-monitor' ),
			__( 'Download Title', 'simple-download-monitor' ),
			__( 'Categories', 'simple-download-monitor' ),
			__( 'Total Downloads', 'simple-download-monitor' ),
		),
	);

	foreach ( sdm_get_download_totals_by_item( $start_date, $end_date, $ids ) as $item ) {
		$terms      = $item['deleted'] ? array() : get_the_terms( $item['post_id'], 'sdm_categories' );
		$categories = is_array( $terms ) ? implode( ', ', wp_list_pluck( $terms, 'name' ) ) : '';

		// WordPress can save a "&" in titles and category names as "&amp;". A CSV file is plain text.
		$fields = array(
			$item['post_id'],
			html_entity_decode( $item['post_title'], ENT_QUOTES, 'UTF-8' ),
			html_entity_decode( $categories, ENT_QUOTES, 'UTF-8' ),
			$item['cnt'],
		);
		$rows[] = array_map( 'sdm_csv_safe_cell', $fields );
	}

	return $rows;
}

/**
 * Sends the Stats page CSV file and exits.
 *
 * @param string $start_date The first day (yyyy-mm-dd).
 * @param string $end_date The last day (yyyy-mm-dd).
 * @param int[]  $ids See sdm_get_download_totals_by_item().
 */
function sdm_export_stats_to_csv( $start_date, $end_date, $ids = array() ) {
	$rows          = sdm_get_stats_csv_rows( $start_date, $end_date, $ids );
	$csv_file_name = sanitize_file_name( sprintf( 'sdm-download-stats-%s_%s.csv', $start_date, $end_date ) );

	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $csv_file_name . '"' );
	header( 'Pragma: no-cache' );
	header( 'Expires: 0' );

	$fp = fopen( 'php://output', 'w' );
	// The UTF-8 byte order mark: without it, Excel can show accented and other non-English characters incorrectly.
	fwrite( $fp, "\xEF\xBB\xBF" );
	foreach ( $rows as $row ) {
		// The escape character is given because PHP 8.4 shows a deprecation notice without it.
		fputcsv( $fp, $row, ',', '"', '' );
	}

	exit();
}

/**
 * Checks if valid date or not
 *
 * @param mixed $data
 *
 * @return boolean
 */
function sdm_validate_date_field( $data ) {
	if ( is_array( $data ) ) {
		//Every date must be valid (only the first one was checked).
		if ( empty( $data ) ) {
			return false;
		}
		foreach ( $data as $date ) {
			if ( ! sdm_validate_date_field( (string) $date ) ) {
				return false;
			}
		}
		return true;
	}
	$date_elements = explode( '-', (string) $data );

	$year  = isset( $date_elements[0] ) ? $date_elements[0] : null;
	$month = isset( $date_elements[1] ) ? $date_elements[1] : null;
	$day   = isset( $date_elements[2] ) ? $date_elements[2] : null;

	return checkdate( (int) $month, (int) $day, (int) $year );
}

/**
 * move an array element by its key to the end.
 *
 * @param array      $array The array being reordered.
 * @param string|int $key They key of the element you want to move.
 *
 * @return array
 */
function moveArrayElementToEnd( array &$array, $key ) {
	if ( ( $k = array_search( $key, array_keys( $array ) ) ) === false ) {
		return $array;
	}

	$p1    = array_splice( $array, $k, 1 );
	$p2    = array_splice( $array, 0, count( $array ) );
	$array = array_merge( $p2, $p1, $array );

	return $array;
}
