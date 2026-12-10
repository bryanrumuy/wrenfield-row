<?php
/**
 * Enquiries: the [wrenfield_enquiry] form, its handler, and a private
 * post type so every enquiry is kept in the dashboard.
 *
 * @package wrenfield
 */

defined( 'ABSPATH' ) || exit;

const WRENFIELD_ENQUIRY_LIMIT  = 3;   // Enquiries allowed per visitor...
const WRENFIELD_ENQUIRY_WINDOW = 600; // ...within this many seconds.

add_action(
	'init',
	static function () {
		register_post_type(
			'wr_enquiry',
			array(
				'labels'        => array(
					'name'          => 'Enquiries',
					'singular_name' => 'Enquiry',
					'all_items'     => 'All enquiries',
				),
				'public'        => false,
				'show_ui'       => true,
				'show_in_rest'  => false,
				'menu_icon'     => 'dashicons-email-alt',
				'menu_position' => 21,
				'supports'      => array( 'title', 'editor' ),
				'capabilities'  => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'  => true,
			)
		);
	}
);

/**
 * Error messages shown above the form, keyed by the code in the redirect.
 */
function wrenfield_enquiry_errors(): array {
	return array(
		'name'    => 'Please add your name.',
		'email'   => 'Please check your email address.',
		'consent' => 'Please tick the box so we can reply to you.',
		'limit'   => 'You have sent a few enquiries already. Please call us instead.',
		'failed'  => 'Something went wrong. Please try again or call us.',
	);
}

/**
 * [wrenfield_enquiry] — enquiry form.
 */
add_shortcode(
	'wrenfield_enquiry',
	static function (): string {
		// Read-only display flag from our own redirect; nothing is processed here.
		$state  = isset( $_GET['enquiry'] ) ? sanitize_key( wp_unslash( $_GET['enquiry'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$errors = wrenfield_enquiry_errors();

		if ( 'sent' === $state ) {
			return '<div class="wr-form__done" role="status"><p class="wr-form__done-title">Thank you.</p><p>We have your enquiry and will reply within one working day. Viewings run on Saturdays, by appointment.</p></div>';
		}

		$homes = array_filter( wrenfield_get_homes(), static fn( $h ) => 'sold' !== $h['status'] );
		// Pre-select the house when the visitor came from its "Enquire" link in the schedule.
		$chosen = isset( $_GET['home'] ) ? absint( wp_unslash( $_GET['home'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		ob_start();
		?>
		<form class="wr-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php if ( isset( $errors[ $state ] ) ) : ?>
				<p class="wr-form__error" role="alert"><?php echo esc_html( $errors[ $state ] ); ?></p>
			<?php endif; ?>
			<input type="hidden" name="action" value="wrenfield_enquiry">
			<?php wp_nonce_field( 'wrenfield_enquiry', 'wrenfield_enquiry_nonce' ); ?>
			<p class="wr-form__trap" aria-hidden="true">
				<label>Leave this empty <input type="text" name="wr_website" tabindex="-1" autocomplete="off"></label>
			</p>
			<p class="wr-form__field">
				<label for="wr-name">Name</label>
				<input id="wr-name" name="wr_name" type="text" autocomplete="name" required>
			</p>
			<p class="wr-form__field">
				<label for="wr-email">Email</label>
				<input id="wr-email" name="wr_email" type="email" autocomplete="email" required>
			</p>
			<p class="wr-form__field">
				<label for="wr-phone">Phone <span>(optional)</span></label>
				<input id="wr-phone" name="wr_phone" type="tel" autocomplete="tel">
			</p>
			<p class="wr-form__field">
				<label for="wr-home">Which home?</label>
				<select id="wr-home" name="wr_home">
					<option value="">Not sure yet</option>
					<?php foreach ( $homes as $home ) : ?>
						<option value="<?php echo esc_attr( $home['number'] ); ?>"<?php selected( $chosen, absint( $home['number'] ) ); ?>><?php echo esc_html( sprintf( 'No. %s, %s bedrooms, %s', $home['number'], $home['beds'], wrenfield_format_price( (int) $home['price'] ) ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="wr-form__field wr-form__field--wide">
				<label for="wr-message">Anything we should know? <span>(optional)</span></label>
				<textarea id="wr-message" name="wr_message" rows="4"></textarea>
			</p>
			<p class="wr-form__consent">
				<input id="wr-consent" name="wr_consent" type="checkbox" value="1" required>
				<label for="wr-consent">I agree that Wrenfield Row may store these details to reply to my enquiry. We never share them.</label>
			</p>
			<p><button class="wp-element-button" type="submit">Send enquiry</button></p>
		</form>
		<?php
		return (string) ob_get_clean();
	}
);

/**
 * Send the visitor back to the form with a state flag.
 *
 * @param string $state Code from wrenfield_enquiry_errors(), or "sent".
 */
function wrenfield_enquiry_redirect( string $state ): void {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( 'enquiry', $back );
	wp_safe_redirect( add_query_arg( 'enquiry', $state, $back ) . '#enquire' );
	exit;
}

/**
 * Handle a submitted enquiry.
 */
function wrenfield_handle_enquiry(): void {
	$nonce = isset( $_POST['wrenfield_enquiry_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['wrenfield_enquiry_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'wrenfield_enquiry' ) ) {
		wrenfield_enquiry_redirect( 'failed' );
	}

	// Bots fill the hidden field; pretend it worked and store nothing.
	if ( ! empty( $_POST['wr_website'] ) ) {
		wrenfield_enquiry_redirect( 'sent' );
	}

	$ip_key = 'wr_enq_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown' );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= WRENFIELD_ENQUIRY_LIMIT ) {
		wrenfield_enquiry_redirect( 'limit' );
	}

	$name    = isset( $_POST['wr_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wr_name'] ) ) : '';
	$email   = isset( $_POST['wr_email'] ) ? sanitize_email( wp_unslash( $_POST['wr_email'] ) ) : '';
	$phone   = isset( $_POST['wr_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['wr_phone'] ) ) : '';
	$home    = isset( $_POST['wr_home'] ) ? absint( $_POST['wr_home'] ) : 0;
	$message = isset( $_POST['wr_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wr_message'] ) ) : '';
	$consent = ! empty( $_POST['wr_consent'] );

	if ( '' === $name ) {
		wrenfield_enquiry_redirect( 'name' );
	}
	if ( ! is_email( $email ) ) {
		wrenfield_enquiry_redirect( 'email' );
	}
	if ( ! $consent ) {
		wrenfield_enquiry_redirect( 'consent' );
	}

	$subject = $home ? sprintf( '%s, about No. %d', $name, $home ) : sprintf( '%s, general enquiry', $name );
	$body    = sprintf( "Email: %s\nPhone: %s\nHome: %s\n\n%s", $email, $phone ? $phone : '-', $home ? 'No. ' . $home : 'Not sure yet', $message ? $message : '(no message)' );

	$post_id = wp_insert_post(
		array(
			'post_type'    => 'wr_enquiry',
			'post_status'  => 'private',
			'post_title'   => $subject,
			'post_content' => $body,
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		error_log( 'Wrenfield enquiry could not be saved: ' . $post_id->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		wrenfield_enquiry_redirect( 'failed' );
	}

	set_transient( $ip_key, $count + 1, WRENFIELD_ENQUIRY_WINDOW );

	// The site owner also gets an email. Saving above is the source of truth.
	if ( ! wp_mail( get_option( 'admin_email' ), 'New enquiry: ' . $subject, $body, array( 'Reply-To: ' . $name . ' <' . $email . '>' ) ) ) {
		error_log( 'Wrenfield enquiry email was not sent for post ' . $post_id ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}

	wrenfield_enquiry_redirect( 'sent' );
}
add_action( 'admin_post_nopriv_wrenfield_enquiry', 'wrenfield_handle_enquiry' );
add_action( 'admin_post_wrenfield_enquiry', 'wrenfield_handle_enquiry' );
