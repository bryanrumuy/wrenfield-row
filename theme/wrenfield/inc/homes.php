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
 * Front door colours, one per house, matching tools/draw.mjs (DOORS).
 */
const WRENFIELD_DOOR_COLOURS = array( '#E0452B', '#2F6B3F', '#7FA9CC', '#E9B730', '#141414', '#E0452B', '#7FA9CC', '#2F6B3F' );

/**
 * Door colour for a house number, repeating the palette past No. 8.
 *
 * @param int $number House number.
 */
function wrenfield_door_colour( int $number ): string {
	return WRENFIELD_DOOR_COLOURS[ ( max( 1, $number ) - 1 ) % count( WRENFIELD_DOOR_COLOURS ) ];
}

/**
 * Normalised values for one home, ready for output.
 *
 * @param array<string, mixed> $home Home from wrenfield_get_homes().
 * @return array<string, mixed>
 */
function wrenfield_schedule_home( array $home ): array {
	$number = absint( $home['number'] );
	$area   = absint( $home['area'] );

	return array(
		'number'   => $number,
		'type'     => 'B' === $home['type'] ? 'B' : 'A',
		'beds'     => absint( $home['beds'] ),
		'area'     => $area,
		'sqft'     => number_format( round( $area * 10.7639 ) ),
		'garden'   => absint( $home['garden'] ),
		'price'    => wrenfield_format_price( absint( $home['price'] ) ),
		'status'   => array_key_exists( $home['status'], WRENFIELD_STATUSES ) ? $home['status'] : 'available',
		'door'     => wrenfield_door_colour( $number ),
		'mirrored' => 0 === $number % 2,
	);
}

/**
 * Key plan: the terrace drawn as a row of houses, each with its own door colour.
 * Decorative only; the table below carries the same information.
 *
 * @param array<int, array<string, mixed>> $homes Normalised homes.
 */
function wrenfield_schedule_key( array $homes ): string {
	$houses = '';
	foreach ( $homes as $home ) {
		$houses .= sprintf(
			'<li class="wr-key__house is-%1$s is-type-%2$s%3$s" data-no="%4$d" style="--door:%5$s"><span class="wr-key__no">%4$d</span><span class="wr-key__door"></span><span class="wr-key__window"></span></li>',
			esc_attr( $home['status'] ),
			esc_attr( strtolower( $home['type'] ) ),
			$home['mirrored'] ? ' is-mirrored' : '',
			$home['number'],
			esc_attr( $home['door'] )
		);
	}

	return '<ol class="wr-key" aria-hidden="true">' . $houses . '</ol>';
}

/**
 * One row of the schedule table.
 *
 * @param array<string, mixed> $home Normalised home.
 */
function wrenfield_schedule_row( array $home ): string {
	$sold   = 'sold' === $home['status'];
	$price  = $sold ? '<s>' . esc_html( $home['price'] ) . '</s>' : esc_html( $home['price'] );
	$action = $sold ? '' : sprintf(
		'<a class="wr-schedule__enquire" href="%1$s">Enquire<span class="screen-reader-text"> about No. %2$d</span></a>',
		esc_url( '?home=' . $home['number'] . '#enquire' ),
		$home['number']
	);

	return sprintf(
		'<tr class="wr-schedule__row is-%1$s" data-no="%2$d" style="--door:%3$s">
			<th class="wr-schedule__no" scope="row"><span class="wr-schedule__swatch"></span>%2$d</th>
			<td class="wr-schedule__home" data-label="Home"><a href="#plans">Type %4$s</a><span>%5$d bedrooms</span></td>
			<td class="wr-schedule__area" data-label="Floor area">%6$d m²<span>%7$s sq ft</span></td>
			<td class="wr-schedule__garden" data-label="Garden">%8$d m</td>
			<td class="wr-schedule__price" data-label="Price">%9$s</td>
			<td class="wr-schedule__status" data-label="Status">%10$s</td>
			<td class="wr-schedule__action">%11$s</td>
		</tr>',
		esc_attr( $home['status'] ),
		$home['number'],
		esc_attr( $home['door'] ),
		esc_html( $home['type'] ),
		$home['beds'],
		$home['area'],
		esc_html( $home['sqft'] ),
		$home['garden'],
		$price,
		esc_html( WRENFIELD_STATUSES[ $home['status'] ] ),
		$action
	);
}

/**
 * Pairs each table row with its house in the key plan: hovering or focusing
 * either one highlights both. Pure CSS (:has), one selector per house number.
 *
 * @param array<int, array<string, mixed>> $homes Normalised homes.
 */
function wrenfield_schedule_highlight_css( array $homes ): string {
	$selectors = array_map(
		static fn( $home ) => sprintf(
			'.wr-schedule:has([data-no="%1$d"]:hover,[data-no="%1$d"]:focus-within) [data-no="%1$d"]',
			$home['number']
		),
		$homes
	);

	return '<style>' . implode( ',', $selectors ) . '{background-color:var(--wr-hl-bg)}</style>';
}

/**
 * [wrenfield_schedule]: key plan plus the schedule of homes with live status.
 */
add_shortcode(
	'wrenfield_schedule',
	static function (): string {
		$homes = array_map( 'wrenfield_schedule_home', wrenfield_get_homes() );
		if ( ! $homes ) {
			return '<p class="wr-schedule__empty">The schedule of homes will be published soon.</p>';
		}

		$left = count( array_filter( $homes, static fn( $h ) => 'available' === $h['status'] ) );
		$rows = implode( '', array_map( 'wrenfield_schedule_row', $homes ) );

		ob_start();
		?>
		<div class="wr-schedule">
			<?php echo wrenfield_schedule_highlight_css( $homes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from integers. ?>
			<?php echo wrenfield_schedule_key( $homes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building. ?>
			<div class="wr-schedule__bar">
				<p class="wr-schedule__summary"><strong><?php echo esc_html( (string) $left ); ?></strong> of <?php echo esc_html( (string) count( $homes ) ); ?> homes still available</p>
				<ul class="wr-schedule__legend" aria-hidden="true">
					<li class="is-available">Available</li>
					<li class="is-reserved">Reserved</li>
					<li class="is-sold">Sold</li>
				</ul>
			</div>
			<table class="wr-schedule__table">
				<caption class="screen-reader-text">Schedule of homes with prices and availability</caption>
				<thead>
					<tr>
						<th scope="col">No.</th>
						<th scope="col">Home</th>
						<th scope="col">Floor area</th>
						<th scope="col">Garden</th>
						<th scope="col">Price</th>
						<th scope="col">Status</th>
						<th scope="col"><span class="screen-reader-text">Enquire</span></th>
					</tr>
				</thead>
				<tbody>
					<?php echo $rows; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in wrenfield_schedule_row(). ?>
				</tbody>
			</table>
		</div>
		<?php
		return (string) ob_get_clean();
	}
);
