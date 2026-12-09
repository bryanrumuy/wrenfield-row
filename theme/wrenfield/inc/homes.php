<?php
/**
 * Homes: a custom post type for each house, with its details and sales status,
 * plus the [wrenfield_schedule] shortcode that lists them on the site.
 *
 * @package wrenfield
 */

defined( 'ABSPATH' ) || exit;

const WRENFIELD_STATUSES = array(
	'available' => 'Available',
	'reserved'  => 'Reserved',
	'sold'      => 'Sold',
);

/**
 * Field definitions shared by the meta box, saving and output.
 * Keys are stored as post meta with a leading underscore.
 */
function wrenfield_home_fields(): array {
	return array(
		'number'  => array( 'label' => 'House number', 'type' => 'number' ),
		'type'    => array( 'label' => 'House type (A or B)', 'type' => 'text' ),
		'beds'    => array( 'label' => 'Bedrooms', 'type' => 'number' ),
		'area'    => array( 'label' => 'Floor area (m²)', 'type' => 'number' ),
		'garden'  => array( 'label' => 'Garden length (m)', 'type' => 'number' ),
		'price'   => array( 'label' => 'Price (£)', 'type' => 'number' ),
		'status'  => array( 'label' => 'Status', 'type' => 'status' ),
	);
}

add_action(
	'init',
	static function () {
		register_post_type(
			'wr_home',
			array(
				'labels'       => array(
					'name'          => 'Homes',
					'singular_name' => 'Home',
					'add_new_item'  => 'Add home',
					'edit_item'     => 'Edit home',
					'all_items'     => 'All homes',
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => false,
				'menu_icon'    => 'dashicons-admin-home',
				'menu_position' => 20,
				'supports'     => array( 'title' ),
			)
		);
	}
);

add_action(
	'add_meta_boxes_wr_home',
	static function () {
		add_meta_box( 'wrenfield-home-details', 'Details and status', 'wrenfield_render_home_box', 'wr_home', 'normal', 'high' );
	}
);

/**
 * Meta box with the house details.
 *
 * @param WP_Post $post Current home.
 */
function wrenfield_render_home_box( WP_Post $post ): void {
	wp_nonce_field( 'wrenfield_save_home', 'wrenfield_home_nonce' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( wrenfield_home_fields() as $key => $field ) {
		$value = get_post_meta( $post->ID, '_' . $key, true );
		$id    = 'wrenfield_' . $key;
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
		if ( 'status' === $field['type'] ) {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '">';
			foreach ( WRENFIELD_STATUSES as $slug => $label ) {
				echo '<option value="' . esc_attr( $slug ) . '"' . selected( $value, $slug, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input class="regular-text" type="' . esc_attr( $field['type'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '" value="' . esc_attr( $value ) . '">';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

add_action(
	'save_post_wr_home',
	static function ( int $post_id ) {
		$nonce = isset( $_POST['wrenfield_home_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['wrenfield_home_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wrenfield_save_home' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( wrenfield_home_fields() as $key => $field ) {
			$name = 'wrenfield_' . $key;
			if ( ! isset( $_POST[ $name ] ) ) {
				continue;
			}
			$raw = sanitize_text_field( wp_unslash( $_POST[ $name ] ) );
			if ( 'status' === $field['type'] ) {
				$raw = array_key_exists( $raw, WRENFIELD_STATUSES ) ? $raw : 'available';
			} elseif ( 'number' === $field['type'] ) {
				$raw = (string) absint( $raw );
			} else {
				$raw = strtoupper( substr( $raw, 0, 1 ) );
			}
			update_post_meta( $post_id, '_' . $key, $raw );
		}
	}
);

/* Show number, price and status as columns in the admin list. */
add_filter(
	'manage_wr_home_posts_columns',
	static function ( array $columns ): array {
		return array(
			'cb'             => $columns['cb'],
			'title'          => 'Home',
			'wrenfield_type' => 'Type',
			'wrenfield_price' => 'Price',
			'wrenfield_status' => 'Status',
		);
	}
);

add_action(
	'manage_wr_home_posts_custom_column',
	static function ( string $column, int $post_id ) {
		if ( 'wrenfield_type' === $column ) {
			echo esc_html( 'Type ' . get_post_meta( $post_id, '_type', true ) );
		} elseif ( 'wrenfield_price' === $column ) {
			echo esc_html( wrenfield_format_price( (int) get_post_meta( $post_id, '_price', true ) ) );
		} elseif ( 'wrenfield_status' === $column ) {
			$status = get_post_meta( $post_id, '_status', true );
			echo esc_html( WRENFIELD_STATUSES[ $status ] ?? 'Available' );
		}
	},
	10,
	2
);

/**
 * Format a price in pounds, e.g. 465000 -> £465,000.
 *
 * @param int $amount Price in pounds.
 */
function wrenfield_format_price( int $amount ): string {
	return '£' . number_format( $amount );
}

/**
 * All homes ordered by house number.
 *
 * @return array<int, array<string, mixed>>
 */
function wrenfield_get_homes(): array {
	$posts = get_posts(
		array(
			'post_type'      => 'wr_home',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'meta_key'       => '_number',
			'orderby'        => 'meta_value_num',
			'order'          => 'ASC',
		)
	);

	return array_map(
		static function ( WP_Post $post ): array {
			$home = array( 'title' => $post->post_title );
			foreach ( array_keys( wrenfield_home_fields() ) as $key ) {
				$home[ $key ] = get_post_meta( $post->ID, '_' . $key, true );
			}
			return $home;
		},
		$posts
	);
}

/**
 * [wrenfield_schedule] — the schedule of homes with live status.
 */
add_shortcode(
	'wrenfield_schedule',
	static function (): string {
		$homes = wrenfield_get_homes();
		if ( ! $homes ) {
			return '<p class="wr-schedule__empty">The schedule of homes will be published soon.</p>';
		}

		$left = count( array_filter( $homes, static fn( $h ) => 'available' === $h['status'] ) );

		ob_start();
		?>
		<div class="wr-schedule">
			<p class="wr-schedule__summary"><?php echo esc_html( sprintf( '%d of %d homes still available', $left, count( $homes ) ) ); ?></p>
			<table class="wr-schedule__table">
				<thead>
					<tr>
						<th scope="col">No.</th>
						<th scope="col">Type</th>
						<th scope="col">Bedrooms</th>
						<th scope="col">Floor area</th>
						<th scope="col">Garden</th>
						<th scope="col">Price</th>
						<th scope="col">Status</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $homes as $home ) : ?>
					<?php
					$status = array_key_exists( $home['status'], WRENFIELD_STATUSES ) ? $home['status'] : 'available';
					$area   = (int) $home['area'];
					?>
					<tr class="wr-schedule__row is-<?php echo esc_attr( $status ); ?>">
						<td class="wr-schedule__no" data-label="No."><?php echo esc_html( $home['number'] ); ?></td>
						<td data-label="Type"><?php echo esc_html( 'Type ' . $home['type'] ); ?></td>
						<td data-label="Bedrooms"><?php echo esc_html( $home['beds'] ); ?></td>
						<td data-label="Floor area"><?php echo esc_html( sprintf( '%d m² · %s sq ft', $area, number_format( round( $area * 10.7639 ) ) ) ); ?></td>
						<td data-label="Garden"><?php echo esc_html( $home['garden'] . ' m' ); ?></td>
						<td class="wr-schedule__price" data-label="Price">
							<?php echo 'sold' === $status ? '<span class="wr-schedule__struck">' . esc_html( wrenfield_format_price( (int) $home['price'] ) ) . '</span>' : esc_html( wrenfield_format_price( (int) $home['price'] ) ); ?>
						</td>
						<td class="wr-schedule__status" data-label="Status"><?php echo esc_html( WRENFIELD_STATUSES[ $status ] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		return (string) ob_get_clean();
	}
);
