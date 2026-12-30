<?php
/**
 * Plugin Name:       Ezz Contact Buttons
 * Plugin URI:        https://github.com/abdelrahmaezz/ezz-contact-buttons
 * Description:       Floating WhatsApp and call buttons on every page, with separate Arabic and English messages.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Abdelrahman Ezz
 * Author URI:        https://abdelrahman-ezz.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ezz-contact-buttons
 * Domain Path:       /languages
 *
 * @package EzzContactButtons
 */

defined( 'ABSPATH' ) || exit;

define( 'EZZCB_VERSION', '1.0.0' );
define( 'EZZCB_OPTION', 'ezzcb_settings' );

add_action( 'init', 'ezzcb_load_textdomain' );
add_action( 'wp_enqueue_scripts', 'ezzcb_enqueue' );
add_action( 'wp_footer', 'ezzcb_render' );
add_action( 'admin_menu', 'ezzcb_admin_menu' );
add_action( 'admin_init', 'ezzcb_register_settings' );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'ezzcb_action_links' );

/** Loads the translations. */
function ezzcb_load_textdomain() {
	load_plugin_textdomain( 'ezz-contact-buttons', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

/**
 * Returns the saved settings merged with the defaults.
 *
 * @return array
 */
function ezzcb_settings() {
	$defaults = array(
		'whatsapp'   => '',
		'phone'      => '',
		'message_ar' => '',
		'message_en' => '',
		'position'   => 'end',
		'devices'    => 'all',
		'exclude'    => '',
	);
	return wp_parse_args( (array) get_option( EZZCB_OPTION, array() ), $defaults );
}

/**
 * Turns a typed phone number into digits, with a leading plus if there was one.
 * Arabic-Indic and Persian digits are converted to 0-9.
 *
 * @param string $number Raw number.
 * @return string
 */
function ezzcb_clean_number( $number ) {
	$number = strtr(
		(string) $number,
		array_combine(
			array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ),
			array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' )
		)
	);
	$plus   = 0 === strpos( trim( $number ), '+' ) ? '+' : '';
	$digits = preg_replace( '/[^0-9]/', '', $number );
	return '' === $digits ? '' : $plus . $digits;
}

/**
 * Whether the buttons should appear on the current page.
 *
 * @return bool
 */
function ezzcb_is_visible() {
	$settings = ezzcb_settings();
	$visible  = '' !== $settings['whatsapp'] || '' !== $settings['phone'];
	$excluded = wp_parse_id_list( $settings['exclude'] );

	if ( $visible && $excluded && is_singular() && in_array( get_queried_object_id(), $excluded, true ) ) {
		$visible = false;
	}

	/**
	 * Filters whether the buttons appear on the current page.
	 *
	 * @param bool $visible Whether to show the buttons.
	 */
	return (bool) apply_filters( 'ezzcb_is_visible', $visible );
}

/** Loads the stylesheet only where the buttons appear. */
function ezzcb_enqueue() {
	if ( ezzcb_is_visible() ) {
		wp_enqueue_style( 'ezz-contact-buttons', plugins_url( 'assets/style.css', __FILE__ ), array(), EZZCB_VERSION );
	}
}

/** Prints the buttons in the footer. */
function ezzcb_render() {
	if ( ! ezzcb_is_visible() ) {
		return;
	}

	$settings = ezzcb_settings();
	$is_ar    = 0 === strpos( determine_locale(), 'ar' );
	$message  = $is_ar ? $settings['message_ar'] : $settings['message_en'];
	$classes  = 'ezzcb ezzcb--' . $settings['position'] . ' ezzcb--' . $settings['devices'];

	echo '<div class="' . esc_attr( $classes ) . '" role="group" aria-label="' . esc_attr__( 'Contact us', 'ezz-contact-buttons' ) . '">';

	if ( '' !== $settings['phone'] ) {
		printf(
			'<a class="ezzcb__button ezzcb__button--call" href="%1$s"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.6 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.6 3.6a1 1 0 0 1-.25 1z"/></svg><span class="ezzcb__label">%2$s</span></a>',
			esc_url( 'tel:' . $settings['phone'], array( 'tel' ) ),
			esc_html__( 'Call', 'ezz-contact-buttons' )
		);
	}

	if ( '' !== $settings['whatsapp'] ) {
		$url = 'https://wa.me/' . $settings['whatsapp'];
		if ( '' !== $message ) {
			$url .= '?text=' . rawurlencode( $message );
		}
		printf(
			'<a class="ezzcb__button ezzcb__button--chat" href="%1$s" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2h-9l-5 4v-4H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm3 5v2h10V8zm0 4v2h7v-2z"/></svg><span class="ezzcb__label">%2$s</span></a>',
			esc_url( $url ),
			esc_html__( 'WhatsApp', 'ezz-contact-buttons' )
		);
	}

	echo '</div>';
}

/** Adds the settings page. */
function ezzcb_admin_menu() {
	add_options_page(
		__( 'Contact Buttons', 'ezz-contact-buttons' ),
		__( 'Contact Buttons', 'ezz-contact-buttons' ),
		'manage_options',
		'ezz-contact-buttons',
		'ezzcb_settings_page'
	);
}

/**
 * Adds a Settings link on the Plugins screen.
 *
 * @param array $links Existing links.
 * @return array
 */
function ezzcb_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=ezz-contact-buttons' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'ezz-contact-buttons' ) . '</a>' );
	return $links;
}

/** Registers the option. */
function ezzcb_register_settings() {
	register_setting(
		'ezzcb',
		EZZCB_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'ezzcb_sanitize',
		)
	);
}

/**
 * Cleans the submitted settings.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function ezzcb_sanitize( $input ) {
	$input = wp_parse_args( (array) $input, array_fill_keys( array( 'whatsapp', 'phone', 'message_ar', 'message_en', 'position', 'devices', 'exclude' ), '' ) );

	// wa.me needs the international number without a plus or leading zeros.
	$whatsapp = preg_replace( '/^00/', '', ltrim( ezzcb_clean_number( $input['whatsapp'] ), '+' ) );
	if ( '' !== $whatsapp && ( '0' === $whatsapp[0] || strlen( $whatsapp ) < 8 || strlen( $whatsapp ) > 15 ) ) {
		add_settings_error(
			EZZCB_OPTION,
			'ezzcb_whatsapp',
			__( 'The WhatsApp number was not saved. Write it with the country code, for example 201001234567.', 'ezz-contact-buttons' )
		);
		$whatsapp = ezzcb_settings()['whatsapp'];
	}

	return array(
		'whatsapp'   => $whatsapp,
		'phone'      => ezzcb_clean_number( $input['phone'] ),
		'message_ar' => sanitize_textarea_field( $input['message_ar'] ),
		'message_en' => sanitize_textarea_field( $input['message_en'] ),
		'position'   => 'start' === $input['position'] ? 'start' : 'end',
		'devices'    => 'mobile' === $input['devices'] ? 'mobile' : 'all',
		'exclude'    => implode( ', ', array_filter( wp_parse_id_list( $input['exclude'] ) ) ),
	);
}

/** Prints the settings page. */
function ezzcb_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = ezzcb_settings();
	$name     = EZZCB_OPTION;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Contact Buttons', 'ezz-contact-buttons' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'ezzcb' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ezzcb-whatsapp"><?php esc_html_e( 'WhatsApp number', 'ezz-contact-buttons' ); ?></label></th>
					<td>
						<input type="text" dir="ltr" class="regular-text" id="ezzcb-whatsapp" name="<?php echo esc_attr( $name ); ?>[whatsapp]" value="<?php echo esc_attr( $settings['whatsapp'] ); ?>">
						<p class="description"><?php esc_html_e( 'With the country code, for example 201001234567. Leave it empty to hide the button.', 'ezz-contact-buttons' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ezzcb-phone"><?php esc_html_e( 'Phone number', 'ezz-contact-buttons' ); ?></label></th>
					<td>
						<input type="text" dir="ltr" class="regular-text" id="ezzcb-phone" name="<?php echo esc_attr( $name ); ?>[phone]" value="<?php echo esc_attr( $settings['phone'] ); ?>">
						<p class="description"><?php esc_html_e( 'Short numbers such as 19000 work too. Leave it empty to hide the button.', 'ezz-contact-buttons' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ezzcb-message-ar"><?php esc_html_e( 'Message on Arabic pages', 'ezz-contact-buttons' ); ?></label></th>
					<td><textarea dir="rtl" class="large-text" rows="2" id="ezzcb-message-ar" name="<?php echo esc_attr( $name ); ?>[message_ar]"><?php echo esc_textarea( $settings['message_ar'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="ezzcb-message-en"><?php esc_html_e( 'Message on other pages', 'ezz-contact-buttons' ); ?></label></th>
					<td><textarea dir="ltr" class="large-text" rows="2" id="ezzcb-message-en" name="<?php echo esc_attr( $name ); ?>[message_en]"><?php echo esc_textarea( $settings['message_en'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="ezzcb-position"><?php esc_html_e( 'Position', 'ezz-contact-buttons' ); ?></label></th>
					<td>
						<select id="ezzcb-position" name="<?php echo esc_attr( $name ); ?>[position]">
							<option value="end" <?php selected( $settings['position'], 'end' ); ?>><?php esc_html_e( 'End of the line (right in English, left in Arabic)', 'ezz-contact-buttons' ); ?></option>
							<option value="start" <?php selected( $settings['position'], 'start' ); ?>><?php esc_html_e( 'Start of the line (left in English, right in Arabic)', 'ezz-contact-buttons' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ezzcb-devices"><?php esc_html_e( 'Show on', 'ezz-contact-buttons' ); ?></label></th>
					<td>
						<select id="ezzcb-devices" name="<?php echo esc_attr( $name ); ?>[devices]">
							<option value="all" <?php selected( $settings['devices'], 'all' ); ?>><?php esc_html_e( 'All screens', 'ezz-contact-buttons' ); ?></option>
							<option value="mobile" <?php selected( $settings['devices'], 'mobile' ); ?>><?php esc_html_e( 'Small screens only', 'ezz-contact-buttons' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ezzcb-exclude"><?php esc_html_e( 'Hide on pages', 'ezz-contact-buttons' ); ?></label></th>
					<td>
						<input type="text" dir="ltr" class="regular-text" id="ezzcb-exclude" name="<?php echo esc_attr( $name ); ?>[exclude]" value="<?php echo esc_attr( $settings['exclude'] ); ?>">
						<p class="description"><?php esc_html_e( 'Page or post IDs, separated by commas.', 'ezz-contact-buttons' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
