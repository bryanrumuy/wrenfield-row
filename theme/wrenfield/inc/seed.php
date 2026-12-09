<?php
/**
 * Demo content: on activation, add the eight homes if none exist yet,
 * so the schedule and the form work straight away.
 *
 * @package wrenfield
 */

defined( 'ABSPATH' ) || exit;

/**
 * The eight homes. Fictional data for the portfolio demo.
 */
function wrenfield_seed_homes(): array {
	return array(
		array( 'number' => 1, 'type' => 'A', 'beds' => 3, 'area' => 112, 'garden' => 14, 'price' => 585000, 'status' => 'sold' ),
		array( 'number' => 2, 'type' => 'B', 'beds' => 2, 'area' => 86, 'garden' => 11, 'price' => 465000, 'status' => 'reserved' ),
		array( 'number' => 3, 'type' => 'B', 'beds' => 2, 'area' => 86, 'garden' => 11, 'price' => 469500, 'status' => 'available' ),
		array( 'number' => 4, 'type' => 'A', 'beds' => 3, 'area' => 112, 'garden' => 14, 'price' => 589000, 'status' => 'available' ),
		array( 'number' => 5, 'type' => 'A', 'beds' => 3, 'area' => 112, 'garden' => 14, 'price' => 592500, 'status' => 'reserved' ),
		array( 'number' => 6, 'type' => 'B', 'beds' => 2, 'area' => 86, 'garden' => 11, 'price' => 472000, 'status' => 'available' ),
		array( 'number' => 7, 'type' => 'B', 'beds' => 2, 'area' => 88, 'garden' => 12, 'price' => 479000, 'status' => 'available' ),
		array( 'number' => 8, 'type' => 'A', 'beds' => 3, 'area' => 118, 'garden' => 16, 'price' => 615000, 'status' => 'available' ),
	);
}

/**
 * Insert the homes and set the site name. Safe to run more than once.
 */
function wrenfield_seed(): void {
	if ( 'Wrenfield Row' !== get_option( 'blogname' ) ) {
		update_option( 'blogname', 'Wrenfield Row' );
		update_option( 'blogdescription', 'Eight terraced houses in Bishopston, Bristol' );
	}

	$existing = get_posts(
		array(
			'post_type'      => 'wr_home',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $existing ) {
		return;
	}

	foreach ( wrenfield_seed_homes() as $home ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => 'wr_home',
				'post_status' => 'publish',
				'post_title'  => sprintf( 'No. %d Wrenfield Row', $home['number'] ),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			error_log( 'Wrenfield seed failed: ' . $post_id->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			continue;
		}
		foreach ( $home as $key => $value ) {
			update_post_meta( $post_id, '_' . $key, (string) $value );
		}
	}
}

add_action(
	'after_switch_theme',
	static function () {
		// Post types are registered on init, which has already run here.
		wrenfield_seed();
	}
);
