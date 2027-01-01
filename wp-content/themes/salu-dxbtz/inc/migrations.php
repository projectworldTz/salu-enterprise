<?php
/**
 * Database setup and upgrades for the data this theme stores itself: the customer
 * reviews table, the product post type and categories, and the Customer Reviews page.
 *
 * Steps run once, in order, on the first page load after an update. The step number
 * is kept in the salu_db_version option. To change the database later, raise
 * SALU_DB_VERSION and add a salu_db_migrate_to_N() function that only does the new step.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SALU_DB_VERSION = 5;

/**
 * Runs any migration steps that have not run yet.
 */
function salu_maybe_migrate() {
	if ( (int) get_option( 'salu_db_version', 0 ) >= SALU_DB_VERSION ) {
		return;
	}
	// The product step reads the photos that the setup step imports, so wait for setup.
	if ( defined( 'SALU_SETUP_VERSION' ) && (int) get_option( 'salu_setup_version', 0 ) < SALU_SETUP_VERSION ) {
		return;
	}
	if ( get_transient( 'salu_db_migrating' ) ) {
		return;
	}
	set_transient( 'salu_db_migrating', 1, 120 );

	if ( (int) get_option( 'salu_db_version', 0 ) < 1 ) {
		salu_db_migrate_to_1();
	}
	if ( (int) get_option( 'salu_db_version', 0 ) < 2 ) {
		salu_db_migrate_to_2();
	}
	if ( (int) get_option( 'salu_db_version', 0 ) < 3 ) {
		salu_db_migrate_to_3();
	}
	if ( (int) get_option( 'salu_db_version', 0 ) < 4 ) {
		salu_db_migrate_to_4();
		}
		if ( (int) get_option( 'salu_db_version', 0 ) < 5 ) {
			salu_db_migrate_to_5();
	}

	update_option( 'salu_db_version', SALU_DB_VERSION, false );
	delete_transient( 'salu_db_migrating' );
}
add_action( 'init', 'salu_maybe_migrate', 40 );

/**
 * Step 1: customer reviews table, product categories, product photos moved out of the
 * photo manager, and the Customer Reviews page.
 */
function salu_db_migrate_to_1() {
	salu_feedback_create_table();
	salu_product_seed_categories();
	salu_product_import_legacy_photos();
	salu_customer_views_create_page();
	flush_rewrite_rules( false );
}

/**
 * Step 2: product star ratings and reviews (salu_product_reviews table).
 */
function salu_db_migrate_to_2() {
	salu_reviews_create_table();
}

/**
 * Step 3: adds the /sitemap.xml address, so the rewrite rules are rebuilt once.
 */
function salu_db_migrate_to_3() {
	flush_rewrite_rules( false );
}

/**
 * Step 4: the reviews page was called "Customer Views". Renames it to "Customer Reviews"
 * when it still has the old title. Its address (customer-views) does not change.
 */
function salu_db_migrate_to_4() {
	$page = get_page_by_path( 'customer-views', OBJECT, 'page' );
	if ( $page && 'Customer Views' === $page->post_title ) {
		wp_update_post(
			array(
				'ID'         => $page->ID,
				'post_title' => 'Customer Reviews',
			)
		);
	}
}

/**
 * Version 5: language prefixes (/en/, /sw/, /fr/) are new rewrite rules, so they are flushed once.
 */
function salu_db_migrate_to_5() {
	flush_rewrite_rules( false );
}
