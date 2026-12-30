<?php
/**
 * The category filter and the CSV export of the Stats page.
 */
class Test_Stats_Category_Export extends WP_UnitTestCase {

	const START = '2026-03-01';
	const END   = '2026-03-31';

	public function tear_down() {
		$_POST    = array();
		$_REQUEST = array();
		set_current_screen( 'front' );
		parent::tear_down();
	}

	// ---------------------------------------------------------------------------------------------
	// The IDs filter
	// ---------------------------------------------------------------------------------------------

	public function test_no_category_and_no_ids_is_no_filter() {
		$this->assertSame( array(), sdm_get_stats_filter_ids( 0, array() ) );
	}

	public function test_only_ids_are_used_as_entered() {
		$this->assertSame( array( 11, 12 ), sdm_get_stats_filter_ids( 0, array( 11, 12 ) ) );
	}

	public function test_a_category_has_its_items_and_the_items_of_its_child_categories() {
		$parent = $this->create_category( 'Parent' );
		$child  = $this->create_category( 'Child', $parent );
		$other  = $this->create_category( 'Other' );

		$in_parent = $this->create_item( 'In parent', $parent );
		$in_child  = $this->create_item( 'In child', $child );
		$this->create_item( 'In other', $other );
		$this->create_item( 'No category' );

		$this->assertEqualsCanonicalizing( array( $in_parent, $in_child ), sdm_get_stats_filter_ids( $parent ) );
		$this->assertSame( array( $in_child ), sdm_get_stats_filter_ids( $child ) );
	}

	public function test_unpublished_items_are_included_but_not_trashed_ones() {
		$category = $this->create_category( 'Manuals' );
		$expected = array();
		foreach ( array( 'publish', 'draft', 'private', 'pending' ) as $status ) {
			$expected[] = $this->create_item( $status, $category, $status );
		}
		$this->create_item( 'trash', $category, 'trash' );

		$this->assertEqualsCanonicalizing( $expected, sdm_get_stats_filter_ids( $category ) );
	}

	public function test_a_category_and_ids_use_only_the_items_in_both() {
		$category = $this->create_category( 'Manuals' );
		$first    = $this->create_item( 'First', $category );
		$this->create_item( 'Second', $category );
		$outside = $this->create_item( 'Outside' );

		$this->assertSame( array( $first ), sdm_get_stats_filter_ids( $category, array( $first, $outside ) ) );
	}

	/**
	 * The stats functions read an empty array as "no filter", so an empty category must not give them one.
	 */
	public function test_nothing_matching_shows_no_results_instead_of_all_items() {
		$empty    = $this->create_category( 'Empty' );
		$category = $this->create_category( 'Manuals' );
		$this->create_item( 'Manual', $category );
		$outside = $this->create_item( 'Outside' );
		$this->add_log_entries( $outside, 3 );

		$filters = array(
			'empty category' => sdm_get_stats_filter_ids( $empty ),
			'no overlap'     => sdm_get_stats_filter_ids( $category, array( $outside ) ),
		);

		foreach ( $filters as $case => $ids ) {
			$this->assertNotEmpty( $ids, "The filter is empty: $case." );
			$this->assertSame( array(), sdm_get_downloads_by_date( self::START, self::END, $ids, false ), $case );
			$this->assertSame( array(), sdm_get_downloads_by_country( self::START, self::END, $ids, false ), $case );
			$this->assertSame( array(), sdm_get_all_downloads_by_browser( self::START, self::END, $ids ), $case );
			$this->assertSame( array(), sdm_get_all_downloads_by_os( self::START, self::END, $ids ), $case );
			$this->assertSame( array(), sdm_get_top_users_by_download_count( self::START, self::END, $ids ), $case );
			$this->assertSame( array(), sdm_get_top_downloads_by_count( self::START, self::END, $ids ), $case );
			$this->assertSame( array(), sdm_get_download_totals_by_item( self::START, self::END, $ids ), $case );
			$this->assertCount( 1, sdm_get_stats_csv_rows( self::START, self::END, $ids ), "The CSV has more than the column names: $case." );
		}
	}

	// ---------------------------------------------------------------------------------------------
	// The submitted form
	// ---------------------------------------------------------------------------------------------

	public function test_the_form_values_are_read() {
		$category = $this->create_category( 'Manuals' );
		$item     = $this->create_item( 'Manual', $category );
		$_POST    = array(
			'sdm_stats_start_date' => self::START,
			'sdm_stats_end_date'   => self::END,
			'sdm_stats_category'   => (string) $category,
			'sdm_stats_dl_ids'     => $item . ', abc, 999999',
		);

		$filters = sdm_get_stats_filters_from_request();

		$this->assertSame( self::START, $filters['start_date'] );
		$this->assertSame( self::END, $filters['end_date'] );
		$this->assertSame( $category, $filters['category_id'] );
		$this->assertSame( array( $item, 999999 ), array_values( $filters['entered_ids'] ) );
		$this->assertSame( array( $item ), $filters['ids'] );
	}

	public function test_the_form_defaults() {
		$filters = sdm_get_stats_filters_from_request();

		$this->assertTrue( sdm_validate_date_field( array( $filters['start_date'], $filters['end_date'] ) ) );
		$this->assertSame( 0, $filters['category_id'] );
		$this->assertSame( array(), $filters['entered_ids'] );
		$this->assertSame( array(), $filters['ids'] );
	}

	public function test_an_invalid_category_is_all_categories() {
		$tag = self::factory()->term->create( array( 'taxonomy' => 'sdm_tags' ) );

		foreach ( array( '999999', 'abc', '', (string) $tag, array( '1' ) ) as $value ) {
			$_POST   = array( 'sdm_stats_category' => $value );
			$filters = sdm_get_stats_filters_from_request();
			$this->assertSame( 0, $filters['category_id'], 'Accepted: ' . wp_json_encode( $value ) );
			$this->assertSame( array(), $filters['ids'] );
		}
	}

	// ---------------------------------------------------------------------------------------------
	// The totals of each item (the Top Downloads tab of a category, and the CSV)
	// ---------------------------------------------------------------------------------------------

	public function test_all_the_items_of_a_category_are_listed_and_exported() {
		$category = $this->create_category( 'Manuals' );
		for ( $i = 1; $i <= 20; $i++ ) {
			$this->add_log_entries( $this->create_item( "Manual $i", $category ), 1 );
		}
		$ids = sdm_get_stats_filter_ids( $category );

		$this->assertCount( 20, sdm_get_download_totals_by_item( self::START, self::END, $ids ) );
		$this->assertCount( 21, sdm_get_stats_csv_rows( self::START, self::END, $ids ) ); // With the column names.
	}

	public function test_items_are_sorted_and_an_item_without_downloads_in_the_range_has_zero() {
		$category = $this->create_category( 'Manuals' );
		$zero     = $this->create_item( 'Never', $category );
		$bravo    = $this->create_item( 'Bravo', $category );
		$alpha    = $this->create_item( 'alpha', $category );
		$top      = $this->create_item( 'Top', $category );
		$this->add_log_entries( $zero, 5, array( 'date_time' => '2025-01-01 10:00:00' ) ); // Before the range.
		$this->add_log_entries( $bravo, 1 );
		$this->add_log_entries( $alpha, 1 );
		$this->add_log_entries( $top, 3 );

		$rows = sdm_get_download_totals_by_item( self::START, self::END, sdm_get_stats_filter_ids( $category ) );

		$this->assertSame( array( $top, $alpha, $bravo, $zero ), wp_list_pluck( $rows, 'post_id' ) );
		$this->assertSame( array( 3, 1, 1, 0 ), wp_list_pluck( $rows, 'cnt' ) );
	}

	public function test_without_a_filter_only_items_with_downloads_in_the_range_are_exported() {
		$with = $this->create_item( 'With downloads' );
		$this->create_item( 'Without downloads' );
		$this->add_log_entries( $with, 2 );

		$rows = sdm_get_stats_csv_rows( self::START, self::END );

		$this->assertSame( array( 'Download ID', 'Download Title', 'Categories', 'Total Downloads' ), $rows[0] );
		$this->assertSame( array( array( $with, 'With downloads', '', 2 ) ), array_slice( $rows, 1 ) );
	}

	public function test_items_with_the_same_title_are_separate_rows() {
		$first  = $this->create_item( 'Manual' );
		$second = $this->create_item( 'Manual' );
		$this->add_log_entries( $first, 2, array( 'post_title' => 'Manual' ) );
		$this->add_log_entries( $second, 1, array( 'post_title' => 'Manual' ) );

		$rows = sdm_get_stats_csv_rows( self::START, self::END );

		$this->assertSame( array( $first, $second ), array_column( array_slice( $rows, 1 ), 0 ) );
		$this->assertSame( array( 2, 1 ), array_column( array_slice( $rows, 1 ), 3 ) );
	}

	public function test_the_current_title_is_used_and_the_last_logged_title_for_a_deleted_item() {
		$renamed = $this->create_item( 'New name' );
		$deleted = $this->create_item( 'Deleted' );
		$this->add_log_entries( $renamed, 3, array( 'post_title' => 'Old name' ) );
		$this->add_log_entries( $deleted, 1, array( 'post_title' => 'First title' ) );
		$this->add_log_entries( $deleted, 1, array( 'post_title' => 'Last title' ) );
		wp_delete_post( $deleted, true );

		$rows = sdm_get_stats_csv_rows( self::START, self::END, array( $renamed, $deleted, 999999 ) );

		// The ID 999999 has no item and no log entries.
		$this->assertSame(
			array(
				array( $renamed, 'New name', '', 3 ),
				array( $deleted, 'Last title', '', 2 ),
			),
			array_slice( $rows, 1 )
		);
	}

	public function test_the_categories_are_exported_as_plain_text() {
		$books = $this->create_category( 'Books & Music' );
		$other = $this->create_category( 'Other' );
		$item  = $this->create_item( 'Manual', $books );
		wp_set_object_terms( $item, array( $books, $other ), 'sdm_categories' );

		$rows = sdm_get_stats_csv_rows( self::START, self::END, array( $item ) );

		$this->assertSame( 'Books & Music, Other', $rows[1][2] );
	}

	public function test_a_title_or_category_cant_be_a_spreadsheet_formula() {
		$category = $this->create_category( '@Category' );
		$item     = $this->create_item( '=1+1', $category );

		$rows = sdm_get_stats_csv_rows( self::START, self::END, array( $item ) );

		$this->assertSame( "'=1+1", $rows[1][1] );
		$this->assertSame( "'@Category", $rows[1][2] );
	}

	// ---------------------------------------------------------------------------------------------
	// The export request
	// ---------------------------------------------------------------------------------------------

	public function test_an_export_without_a_valid_nonce_is_refused() {
		$this->prepare_export_request( 'administrator', array( 'sdm_export_stats_nonce' => 'wrong' ) );

		$this->expectException( WPDieException::class );
		sdm_admin_init_time_tasks();
	}

	/**
	 * The request has a valid nonce and an invalid date: if the permission wasn't checked, the date notice would be added
	 * (a valid date would end the test run with exit).
	 */
	public function test_an_export_without_permission_is_refused() {
		$this->prepare_export_request( 'subscriber', array( 'sdm_stats_end_date' => 'not-a-date' ) );
		remove_all_actions( 'admin_notices' );

		sdm_admin_init_time_tasks();

		$this->assertFalse( has_action( 'admin_notices' ) );
	}

	public function test_an_export_with_an_invalid_date_shows_a_notice() {
		$this->prepare_export_request( 'administrator', array( 'sdm_stats_end_date' => 'not-a-date' ) );
		remove_all_actions( 'admin_notices' );

		sdm_admin_init_time_tasks();

		ob_start();
		do_action( 'admin_notices' );
		$this->assertStringContainsString( 'Please select a valid date range.', ob_get_clean() );
	}

	// ---------------------------------------------------------------------------------------------
	// Helpers
	// ---------------------------------------------------------------------------------------------

	private function prepare_export_request( $role, $post ) {
		set_current_screen( 'sdm_downloads_page_sdm-stats' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
		$_POST    = array_merge(
			array(
				'sdm_export_stats'       => 'Export to CSV',
				'sdm_export_stats_nonce' => wp_create_nonce( 'sdm_export_stats' ),
				'sdm_stats_start_date'   => self::START,
				'sdm_stats_end_date'     => self::END,
			),
			$post
		);
		$_REQUEST = $_POST;
	}

	private function create_category( $name, $parent = 0 ) {
		return self::factory()->term->create(
			array(
				'taxonomy' => 'sdm_categories',
				'name'     => $name,
				'parent'   => $parent,
			)
		);
	}

	private function create_item( $title, $category = 0, $status = 'publish' ) {
		$id = self::factory()->post->create(
			array(
				'post_type'   => 'sdm_downloads',
				'post_title'  => $title,
				'post_status' => $status,
			)
		);
		if ( $category ) {
			wp_set_object_terms( $id, array( $category ), 'sdm_categories' );
		}
		return $id;
	}

	/**
	 * Adds rows to the download logs table (in March 2026 unless the test gives another date).
	 */
	private function add_log_entries( $post_id, $count, $data = array() ) {
		global $wpdb;
		$data = array_merge(
			array(
				'post_id'         => $post_id,
				'post_title'      => 'Logged title',
				'file_url'        => 'https://example.org/wp-content/uploads/test-file.zip',
				'visitor_ip'      => '192.0.2.1',
				'date_time'       => '2026-03-15 10:00:00',
				'visitor_country' => 'US',
				'visitor_name'    => 'visitor',
				'user_agent'      => 'Test agent',
				'referrer_url'    => 'https://example.org/',
			),
			$data
		);
		for ( $i = 0; $i < $count; $i++ ) {
			$wpdb->insert( $wpdb->prefix . 'sdm_downloads', $data );
		}
	}
}
