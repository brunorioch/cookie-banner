<?php
/**
 * Front end: consent script in the head, banner markup in the footer, colour variables and the shortcode.
 *
 * The banner reads and writes its cookie in the browser, so it works with full-page caching
 * (Nginx FastCGI cache included): every visitor gets the same cached HTML.
 *
 * @package InspireCookieBanner
 */

defined( 'ABSPATH' ) || exit;

class ICB_Frontend {

	public static function init() {
		add_action( 'send_headers', array( __CLASS__, 'preview_no_cache' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 1 );
		// Print the consent script as early in <head> as possible, before anything else uses the dataLayer.
		add_action( 'wp_head', array( __CLASS__, 'print_head_script' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'render_banner' ), 5 );
		add_shortcode( 'cookie_settings', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Show the banner to an admin who opened the preview link from the settings page.
	 * Read-only, so a capability check is enough.
	 */
	private static function is_preview() {
		return isset( $_GET['icb_preview'] ) && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview flag, gated by capability.
	}

	/**
	 * Stop a page cache storing the preview, so visitors never get the banner forced open.
	 */
	public static function preview_no_cache() {
		if ( self::is_preview() ) {
			nocache_headers();
		}
	}

	public static function register_assets() {
		$s = ICB_Settings::get();

		wp_register_script( 'icb-consent', ICB_URL . 'assets/js/consent.js', array(), ICB_VERSION, false );
		wp_add_inline_script(
			'icb-consent',
			'window.ICB_CONFIG = ' . wp_json_encode(
				array(
					'gtmId'      => $s['gtm_id'],
					'gtmMode'    => $s['gtm_mode'],
					'cookieName' => ICB_Settings::cookie_name( $s ),
					'version'    => (int) $s['consent_version'],
					'maxAgeDays' => (int) $s['cookie_days'],
					'modal'      => 'centre' === $s['position'],
					'showReopen' => (bool) $s['show_reopen'],
					'marketing'  => ! empty( $s['enable_marketing'] ),
					'themeBg'    => '' === $s['colour_bg'],
					'themeFg'    => '' === $s['colour_fg'],
					'preview'    => self::is_preview(),
				)
			) . ';',
			'before'
		);

		wp_enqueue_style( 'icb-consent', ICB_URL . 'assets/css/consent.css', array(), ICB_VERSION );
		// A colour left empty is copied from the theme by consent.js instead.
		$vars = '';
		foreach ( array( 'bg' => 'colour_bg', 'fg' => 'colour_fg' ) as $var => $key ) {
			$hex = sanitize_hex_color( $s[ $key ] );
			if ( $hex ) {
				$vars .= '--icb-' . $var . ':' . $hex . ';';
			}
		}
		if ( $vars ) {
			wp_add_inline_style( 'icb-consent', ':root{' . $vars . '}' );
		}
	}

	public static function print_head_script() {
		wp_print_scripts( 'icb-consent' );
	}

	public static function render_banner() {
		$s       = ICB_Settings::get();
		$privacy = ICB_Settings::privacy_url( $s );
		$classes = array(
			'icb',
			'icb--' . $s['position'],
			'icb--btn-' . $s['button_shape'],
			'icb--btn-' . $s['button_style'],
		);
		$cats    = array(
			'analytics' => array( $s['analytics_label'], $s['analytics_desc'] ),
		);
		if ( ! empty( $s['enable_marketing'] ) ) {
			$cats['marketing'] = array( $s['marketing_label'], $s['marketing_desc'] );
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" id="icb-root" hidden>
			<?php if ( 'centre' === $s['position'] ) : ?>
				<div class="icb__backdrop" aria-hidden="true"></div>
			<?php endif; ?>
			<section class="icb__panel" id="icb" role="dialog" aria-modal="<?php echo 'centre' === $s['position'] ? 'true' : 'false'; ?>" aria-labelledby="icb-title" aria-describedby="icb-text">
				<h2 class="icb__title" id="icb-title" tabindex="-1"><?php echo esc_html( $s['title'] ); ?></h2>
				<p class="icb__text" id="icb-text">
					<?php echo wp_kses( $s['message'], ICB_Settings::MESSAGE_TAGS ); ?>
					<?php if ( $privacy ) : ?>
						<a href="<?php echo esc_url( $privacy ); ?>"><?php echo esc_html( $s['privacy_text'] ); ?></a>.
					<?php endif; ?>
				</p>
				<fieldset class="icb__prefs" id="icb-prefs" hidden>
					<legend class="icb-vh"><?php esc_html_e( 'Choose which cookies to allow', 'inspire-cookie-banner' ); ?></legend>
					<div class="icb__row">
						<label for="icb-essential"><?php echo esc_html( $s['essential_label'] ); ?></label>
						<input type="checkbox" id="icb-essential" checked disabled aria-describedby="icb-essential-desc">
						<p id="icb-essential-desc"><?php echo esc_html( $s['essential_desc'] ); ?></p>
					</div>
					<?php foreach ( $cats as $key => $cat ) : ?>
						<div class="icb__row">
							<label for="icb-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $cat[0] ); ?></label>
							<input type="checkbox" id="icb-<?php echo esc_attr( $key ); ?>" aria-describedby="icb-<?php echo esc_attr( $key ); ?>-desc">
							<p id="icb-<?php echo esc_attr( $key ); ?>-desc"><?php echo esc_html( $cat[1] ); ?></p>
						</div>
					<?php endforeach; ?>
				</fieldset>
				<div class="icb__actions">
					<button type="button" class="icb__btn" data-icb="reject"><?php echo esc_html( $s['reject_label'] ); ?></button>
					<button type="button" class="icb__btn" data-icb="accept"><?php echo esc_html( $s['accept_label'] ); ?></button>
					<button type="button" class="icb__btn icb__btn--full" data-icb="save" hidden><?php echo esc_html( $s['save_label'] ); ?></button>
				</div>
				<button type="button" class="icb__link" data-icb="manage" aria-expanded="false" aria-controls="icb-prefs"><?php echo esc_html( $s['manage_label'] ); ?></button>
			</section>
		</div>
		<button type="button" class="icb-reopen icb-reopen--<?php echo esc_attr( 'left' === $s['reopen_position'] ? 'left' : 'right' ); ?> icb--btn-<?php echo esc_attr( $s['button_shape'] ); ?>" id="icb-reopen" hidden><?php echo esc_html( $s['reopen_label'] ); ?></button>
		<?php
	}

	/**
	 * [cookie_settings] or [cookie_settings text="Manage cookies"] for footers.
	 */
	public static function shortcode( $atts ) {
		$s    = ICB_Settings::get();
		$atts = shortcode_atts( array( 'text' => $s['reopen_label'] ), $atts, 'cookie_settings' );
		return '<button type="button" class="icb-settings-link" data-cc-open>' . esc_html( $atts['text'] ) . '</button>';
	}
}
