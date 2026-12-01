<?php
/**
 * The visitor country lookup for the download logs (sdm_ip_info(), sdm_get_ip_geo_data(), sdm_get_ip_info_by_ipwho_is()).
 *
 * The lookup used ipwhois.app, which rate-limits its free use (HTTP 429): the failure was ignored and a blank country was saved.
 * It uses https://ipwho.is now, with a cache (7 days, 1 hour for a failure), debug log messages for failures, and the
 * "sdm_ip_info" filter for a custom provider. A private or reserved IP address is not looked up.
 *
 * The requests to ipwho.is are answered by the test (pre_http_request): nothing is sent.
 */
class Test_IP_Geolocation extends WP_UnitTestCase {

	/** The URLs the plugin requested. */
	private $requests = array();

	/** The answer to the next requests: an array (HTTP code and body) or a WP_Error. */
	private $answer = null;

	public function set_up() {
		parent::set_up();
		$this->requests = array();
		$this->answer   = $this->success_answer();
		add_filter( 'pre_http_request', array( $this, 'answer_request' ), 10, 3 );
		update_option( 'sdm_downloads_options', array( 'enable_debug' => 'on' ) );
	}

	/** $_SERVER before the test (the logging tests set the visitor's IP address). */
	private $server_backup = array();

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'answer_request' ), 10 );
		remove_all_filters( 'sdm_ip_info' );
		SDM_Debug::delete_log_file();
		if ( $this->server_backup ) {
			$_SERVER = $this->server_backup;
		}
		parent::tear_down();
	}

	// ---------------------------------------------------------------------------------------------
	// sdm_insert_download_to_logs_table() (used by add-ons, for example Squeeze Form): the country is looked up
	// only for a download that is logged. (The download request handler is tested by the endpoint tests.)
	// ---------------------------------------------------------------------------------------------

	public function test_a_logged_download_is_saved_with_the_country() {
		$id = $this->visit_from( '8.8.8.8' );

		sdm_insert_download_to_logs_table( $id );

		$this->assertSame( array( 'Canada' ), $this->logged_countries( $id ) );
		$this->assertCount( 1, $this->requests );
	}

	/**
	 * @dataProvider data_downloads_that_are_not_logged
	 */
	public function test_the_country_is_not_looked_up_for_a_download_that_is_not_logged( $settings, $item_meta, $user_agent ) {
		update_option( 'sdm_downloads_options', array_merge( array( 'enable_debug' => 'on' ), $settings ) );
		$id = $this->visit_from( '8.8.8.8', $item_meta );
		if ( null !== $user_agent ) {
			$_SERVER['HTTP_USER_AGENT'] = $user_agent;
		}

		sdm_insert_download_to_logs_table( $id );

		$this->assertSame( array(), $this->logged_countries( $id ), 'The download was logged.' );
		$this->assertSame( array(), $this->requests, 'The IP address was sent to the lookup service.' );
	}

	public static function data_downloads_that_are_not_logged() {
		return array(
			'download logs turned off' => array( array( 'admin_no_logs' => 'on' ), array(), null ),
			'item logging turned off'  => array( array(), array( 'sdm_item_no_log' => 'on' ), null ),
			'bot'                      => array( array( 'admin_dont_log_bots' => 'on' ), array(), 'Mozilla/5.0 (compatible; Googlebot/2.1)' ),
		);
	}

	/**
	 * "Log unique IP": the second download from the same IP address isn't logged. (Its query is a prepared query now.)
	 */
	public function test_only_the_first_download_from_an_ip_address_is_logged_with_log_unique_ip() {
		update_option( 'sdm_downloads_options', array( 'enable_debug' => 'on', 'admin_log_unique' => 'on' ) );
		$id = $this->visit_from( '8.8.8.8' );

		sdm_insert_download_to_logs_table( $id );
		sdm_insert_download_to_logs_table( $id );

		$this->assertSame( array( 'Canada' ), $this->logged_countries( $id ) );
	}

	public function test_no_ip_address_and_no_lookup_with_do_not_capture_ip() {
		update_option( 'sdm_downloads_options', array( 'enable_debug' => 'on', 'admin_do_not_capture_ip' => 'on' ) );
		$id = $this->visit_from( '8.8.8.8' );

		sdm_insert_download_to_logs_table( $id );

		// The download is logged without a country. The plugin leaves the empty value out of the row (array_filter()),
		// so the database saves NULL or an empty string, depending on the column definition and the SQL mode.
		$countries = $this->logged_countries( $id );
		$this->assertCount( 1, $countries, 'The download was not logged.' );
		$this->assertEmpty( $countries[0] );
		$this->assertSame( array(), $this->requests );
	}

	public function test_the_country_is_looked_up_with_ipwho_is_over_https() {
		$this->assertSame( 'Canada', sdm_ip_info( '8.8.8.8', 'country' ) );

		$this->assertSame( array( 'https://ipwho.is/8.8.8.8' ), $this->requests );
	}

	/**
	 * The values for each $purpose are the same as before (the callers didn't change).
	 */
	public function test_the_values_for_each_purpose() {
		$this->assertSame(
			array(
				'city'           => 'Toronto',
				'state'          => 'Ontario',
				'country'        => 'Canada',
				'country_code'   => 'CA',
				'continent'      => 'North America',
				'continent_code' => 'NA',
			),
			sdm_ip_info( '8.8.8.8' )
		);
		$this->assertSame( 'Toronto, Ontario, Canada', sdm_ip_info( '8.8.8.8', 'address' ) );
		$this->assertSame( 'Toronto', sdm_ip_info( '8.8.8.8', 'city' ) );
		$this->assertSame( 'Ontario', sdm_ip_info( '8.8.8.8', 'state' ) );
		$this->assertSame( 'Ontario', sdm_ip_info( '8.8.8.8', 'region' ) );
		$this->assertSame( 'Canada', sdm_ip_info( '8.8.8.8', 'country' ) );
		$this->assertSame( 'CA', sdm_ip_info( '8.8.8.8', 'countrycode' ) );
		$this->assertNull( sdm_ip_info( '8.8.8.8', 'unknown purpose' ) );
	}

	public function test_the_address_leaves_out_an_empty_region_and_city() {
		$this->answer = $this->success_answer( array( 'region' => '', 'city' => '' ) );

		$this->assertSame( 'Canada', sdm_ip_info( '8.8.8.8', 'address' ) );
	}

	public function test_a_successful_lookup_is_cached() {
		sdm_ip_info( '8.8.8.8', 'country' );
		$this->answer = $this->success_answer( array( 'country' => 'Germany', 'country_code' => 'DE' ) );

		$this->assertSame( 'Canada', sdm_ip_info( '8.8.8.8', 'country' ), 'The cached country was not used.' );
		$this->assertCount( 1, $this->requests, 'The second lookup of the same IP address sent a request.' );

		// Another IP address is looked up.
		$this->assertSame( 'Germany', sdm_ip_info( '1.1.1.1', 'country' ) );
		$this->assertCount( 2, $this->requests );
	}

	/**
	 * @dataProvider data_failed_lookups
	 */
	public function test_a_failed_lookup_returns_no_country_is_cached_and_is_logged( $answer, $expected_log ) {
		$this->answer = $answer;

		$this->assertNull( sdm_ip_info( '8.8.8.8', 'country' ) );
		$this->assertNull( sdm_ip_info( '8.8.8.8', 'location' ) );

		$this->assertCount( 1, $this->requests, 'A failed lookup is not cached (the service is called on every download).' );
		$log = file_get_contents( SDM_Debug::get_log_file_path() );
		$this->assertStringContainsString( 'IP geolocation lookup failed. Provider: ipwho.is.', $log );
		$this->assertStringContainsString( $expected_log, $log );
		$this->assertStringNotContainsString( '8.8.8.8', $log, 'The visitor IP address is in the debug log.' );
	}

	public static function data_failed_lookups() {
		return array(
			'rate limit (HTTP 429)'      => array( array( 429, '{"success":false,"message":"Too many requests"}' ), 'HTTP code: 429 (rate limit exceeded)' ),
			'server error (HTTP 500)'    => array( array( 500, '' ), 'HTTP code: 500' ),
			'success false'              => array( array( 200, '{"success":false,"message":"Invalid IP address"}' ), 'Message: Invalid IP address' ),
			'no country code'            => array( array( 200, '{"success":true,"country":"Canada"}' ), 'invalid or incomplete response' ),
			'not JSON'                   => array( array( 200, '<html>Error</html>' ), 'invalid or incomplete response' ),
			'request failed (WP_Error)'  => array( new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' ), 'Error: cURL error 28: Operation timed out' ),
		);
	}

	public function test_a_failed_lookup_is_tried_again_after_the_failure_cache_expires() {
		$this->answer = array( 429, '' );
		sdm_ip_info( '8.8.8.8', 'country' );

		// The failure is cached for 1 hour.
		delete_transient( 'sdm_ipgeo_' . md5( '8.8.8.8' ) );
		$this->answer = $this->success_answer();

		$this->assertSame( 'Canada', sdm_ip_info( '8.8.8.8', 'country' ) );
		$this->assertCount( 2, $this->requests );
	}

	public function test_the_cache_times() {
		sdm_ip_info( '8.8.8.8', 'country' );
		$this->answer = array( 429, '' );
		sdm_ip_info( '1.1.1.1', 'country' );

		$this->assert_transient_expires_in( 'sdm_ipgeo_' . md5( '8.8.8.8' ), 7 * DAY_IN_SECONDS );
		$this->assert_transient_expires_in( 'sdm_ipgeo_' . md5( '1.1.1.1' ), HOUR_IN_SECONDS );
	}

	public function test_the_lookup_has_a_short_timeout() {
		$timeouts = array();
		add_filter(
			'pre_http_request',
			function ( $pre, $args ) use ( &$timeouts ) {
				$timeouts[] = $args['timeout'];
				return $pre;
			},
			5,
			2
		);

		sdm_ip_info( '8.8.8.8', 'country' );

		$this->assertSame( array( 3 ), $timeouts );
	}

	/**
	 * @dataProvider data_private_and_reserved_ips
	 */
	public function test_a_private_or_reserved_ip_address_is_not_looked_up( $ip ) {
		$this->assertNull( sdm_ip_info( $ip, 'country' ) );

		$this->assertSame( array(), $this->requests, 'The IP address was sent to the lookup service.' );
		$this->assertFalse( get_transient( 'sdm_ipgeo_' . md5( $ip ) ), 'A failure was cached.' );
		$this->assertFileDoesNotExist( SDM_Debug::get_log_file_path(), 'A failure was written to the debug log.' );
	}

	public static function data_private_and_reserved_ips() {
		return array(
			'localhost'         => array( '127.0.0.1' ),
			'local network'     => array( '192.168.1.20' ),
			'private 10.x'      => array( '10.0.0.5' ),
			'not an IP address' => array( 'not-an-ip' ),
		);
	}

	public function test_an_empty_ip_address_is_not_looked_up() {
		$this->assertNull( sdm_ip_info( '', 'country' ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_an_ipv6_address_is_looked_up() {
		$this->assertSame( 'Canada', sdm_ip_info( '2001:4860:4860::8888', 'country' ) );
		$this->assertSame( array( 'https://ipwho.is/' . rawurlencode( '2001:4860:4860::8888' ) ), $this->requests );
	}

	/**
	 * A site can answer from its own provider (for example a local database): the IP address isn't sent to ipwho.is.
	 */
	public function test_the_sdm_ip_info_filter_replaces_the_remote_lookup() {
		add_filter(
			'sdm_ip_info',
			function ( $data, $ip ) {
				return array(
					'country'        => 'Japan',
					'country_code'   => 'JP',
					'city'           => 'Tokyo',
					'region'         => 'Tokyo',
					'continent_code' => 'AS',
					'ip_seen'        => $ip,
				);
			},
			10,
			2
		);

		$this->assertSame( 'Japan', sdm_ip_info( '8.8.8.8', 'country' ) );
		$this->assertSame( 'Asia', sdm_ip_info( '8.8.8.8', 'location' )['continent'] );
		$this->assertSame( array(), $this->requests, 'ipwho.is was called.' );
	}

	public function test_the_filter_can_answer_for_a_private_ip_address() {
		add_filter(
			'sdm_ip_info',
			function () {
				return array( 'country' => 'Intranet', 'country_code' => 'XX' );
			}
		);

		$this->assertSame( 'Intranet', sdm_ip_info( '192.168.1.20', 'country' ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_invalid_filter_data_falls_back_to_the_remote_lookup() {
		add_filter(
			'sdm_ip_info',
			function () {
				return array( 'country' => 'No code' );
			}
		);

		$this->assertSame( 'Canada', sdm_ip_info( '8.8.8.8', 'country' ) );
		$this->assertCount( 1, $this->requests );
	}

	public function test_missing_values_in_the_answer_are_empty_strings() {
		$this->answer = array( 200, wp_json_encode( array( 'success' => true, 'country_code' => 'CA' ) ) );

		$location = sdm_ip_info( '8.8.8.8', 'location' );

		$this->assertSame( 'CA', $location['country_code'] );
		$this->assertSame( '', $location['country'] );
		$this->assertSame( '', $location['city'] );
		$this->assertNull( $location['continent'] );
	}

	// ---------------------------------------------------------------------------------------------
	// Helpers
	// ---------------------------------------------------------------------------------------------

	/**
	 * Creates a download item and makes the request come from this IP address (with a browser User-Agent).
	 */
	private function visit_from( $ip, $item_meta = array() ) {
		$this->server_backup = $_SERVER;
		foreach ( array( 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED' ) as $header ) {
			unset( $_SERVER[ $header ] );
		}
		$_SERVER['REMOTE_ADDR']     = $ip;
		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0';

		$id = self::factory()->post->create( array( 'post_type' => 'sdm_downloads' ) );
		update_post_meta( $id, 'sdm_upload', 'https://example.org/wp-content/uploads/file.zip' );
		foreach ( $item_meta as $key => $value ) {
			update_post_meta( $id, $key, $value );
		}
		return $id;
	}

	/** The countries of the item's log entries. */
	private function logged_countries( $post_id ) {
		global $wpdb;
		return $wpdb->get_col( $wpdb->prepare( 'SELECT visitor_country FROM ' . $wpdb->prefix . 'sdm_downloads WHERE post_id = %d ORDER BY id', $post_id ) );
	}

	public function answer_request( $pre, $args, $url ) {
		$this->requests[] = $url;
		if ( is_wp_error( $this->answer ) ) {
			return $this->answer;
		}
		return array(
			'headers'  => array( 'content-type' => 'application/json' ),
			'body'     => $this->answer[1],
			'response' => array(
				'code'    => $this->answer[0],
				'message' => '',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/** An ipwho.is answer (Toronto, Canada unless other values are given). */
	private function success_answer( $values = array() ) {
		return array(
			200,
			wp_json_encode(
				array_merge(
					array(
						'ip'             => '8.8.8.8',
						'success'        => true,
						'continent'      => 'North America',
						'continent_code' => 'NA',
						'country'        => 'Canada',
						'country_code'   => 'CA',
						'region'         => 'Ontario',
						'city'           => 'Toronto',
					),
					$values
				)
			),
		);
	}

	private function assert_transient_expires_in( $name, $seconds ) {
		$timeout = (int) get_option( '_transient_timeout_' . $name );
		$this->assertGreaterThan( 0, $timeout, "The transient $name has no expiry." );
		$this->assertEqualsWithDelta( time() + $seconds, $timeout, 60 );
	}
}
