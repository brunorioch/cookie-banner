<?php
/**
 * Settings: defaults, sanitising and the Settings > Cookie banner screen.
 *
 * @package InspireCookieBanner
 */

defined( 'ABSPATH' ) || exit;

class ICB_Settings {

	const PAGE  = 'inspire-cookie-banner';
	const GROUP = 'icb_settings_group';

	/** Allowed values for the select fields. */
	const POSITIONS = array( 'bottom-right', 'bottom-left', 'bottom-bar', 'centre' );
	const SHAPES    = array( 'square', 'rounded', 'pill' );
	const STYLES    = array( 'outline', 'filled' );
	const GTM_MODES        = array( 'basic', 'advanced' );
	const REOPEN_POSITIONS = array( 'right', 'left' );

	/** HTML allowed in the banner message. */
	const MESSAGE_TAGS = array(
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
		'strong' => array(),
		'em'     => array(),
		'br'     => array(),
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}

	/**
	 * Default settings. Text defaults match the YAI holding page.
	 */
	public static function defaults() {
		return array(
			// Tag Manager.
			'gtm_id'            => '',
			'gtm_mode'          => 'basic',

			// Appearance.
			'position'          => 'bottom-right',
			'button_shape'      => 'square',
			'button_style'      => 'outline',
			'colour_bg'         => '', // Empty: use the theme's page background.
			'colour_fg'         => '', // Empty: use the theme's text colour.
			'show_reopen'       => 1,
			'reopen_position'   => 'right',

			// Cookie categories.
			'enable_marketing'  => 1,

			// Privacy link.
			'privacy_page'      => 0,
			'privacy_url'       => '',

			// Text.
			'title'             => __( 'Cookies', 'inspire-cookie-banner' ),
			'message'           => __( 'Cookies are used on this website. Accept them or change your settings.', 'inspire-cookie-banner' ),
			'privacy_text'      => __( 'Read our privacy policy', 'inspire-cookie-banner' ),
			'accept_label'      => __( 'Accept all', 'inspire-cookie-banner' ),
			'reject_label'      => __( 'Reject all', 'inspire-cookie-banner' ),
			'manage_label'      => __( 'Manage choices', 'inspire-cookie-banner' ),
			'save_label'        => __( 'Save my choices', 'inspire-cookie-banner' ),
			'reopen_label'      => __( 'Cookie settings', 'inspire-cookie-banner' ),
			'essential_label'   => __( 'Essential', 'inspire-cookie-banner' ),
			'essential_desc'    => __( 'Remembers your cookie choice. Always on.', 'inspire-cookie-banner' ),
			'analytics_label'   => __( 'Analytics', 'inspire-cookie-banner' ),
			'analytics_desc'    => __( 'Shows us how many people visit and where they come from.', 'inspire-cookie-banner' ),
			'marketing_label'   => __( 'Marketing', 'inspire-cookie-banner' ),
			'marketing_desc'    => __( 'Measures our advertising and lets us show you relevant ads on other sites.', 'inspire-cookie-banner' ),

			// Advanced.
			'cookie_name'       => '', // Empty: [theme]_consent.
			'consent_version'   => 1,
			'cookie_days'       => 180,
		);
	}

	/**
	 * Saved settings merged over the defaults.
	 */
	public static function get() {
		$saved = get_option( ICB_OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * The active theme's folder name as a cookie-safe slug, e.g. "yai" or "yai_theme".
	 */
	public static function theme_slug() {
		$slug = trim( preg_replace( '/[^a-z0-9]+/', '_', strtolower( get_stylesheet() ) ), '_' );
		return '' !== $slug ? substr( $slug, 0, 30 ) : 'site';
	}

	/**
	 * Cookie name: the saved one, else [theme]_consent.
	 */
	public static function cookie_name( $s ) {
		return ! empty( $s['cookie_name'] ) ? $s['cookie_name'] : self::theme_slug() . '_consent';
	}

	/**
	 * A Tag Manager container can run any script on the site, so changing it needs the same trust
	 * as adding raw HTML. Site admins on multisite, and every user on a site with
	 * DISALLOW_UNFILTERED_HTML, can't. WP-CLI is allowed because it already has server access.
	 */
	public static function can_set_gtm() {
		return current_user_can( 'unfiltered_html' ) || ( defined( 'WP_CLI' ) && WP_CLI );
	}

	/**
	 * The privacy link: the chosen page, else the custom URL, else the site's WordPress privacy page.
	 */
	public static function privacy_url( $s ) {
		if ( ! empty( $s['privacy_page'] ) && 'publish' === get_post_status( (int) $s['privacy_page'] ) ) {
			return get_permalink( (int) $s['privacy_page'] );
		}
		if ( ! empty( $s['privacy_url'] ) ) {
			return $s['privacy_url'];
		}
		return get_privacy_policy_url();
	}

	public static function add_page() {
		add_options_page(
			__( 'Cookie banner', 'inspire-cookie-banner' ),
			__( 'Cookie banner', 'inspire-cookie-banner' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function admin_assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_add_inline_style(
			'wp-color-picker',
			'.icb-help{max-width:680px;margin-top:10px}'
			. '.icb-help summary{cursor:pointer;color:#2271b1;font-weight:600;display:list-item;width:max-content;padding:2px 0}'
			. '.icb-help summary:hover{color:#135e96}'
			. '.icb-help summary:focus-visible{outline:2px solid #2271b1;outline-offset:2px}'
			. '.icb-help__body{margin-top:8px;padding:4px 16px 8px;background:#fff;border:1px solid #c3c4c7;border-left:4px solid #2271b1}'
			. '.icb-help__body h4{margin:14px 0 4px;font-size:13px}'
			. '.icb-help__body p{margin:0 0 8px}'
			. '.icb-help__body ul{list-style:disc;margin:0 0 8px 20px}'
		);
		wp_enqueue_script( 'icb-admin', ICB_URL . 'assets/js/admin.js', array( 'wp-color-picker' ), ICB_VERSION, true );
	}

	public static function register() {
		register_setting(
			self::GROUP,
			ICB_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		$sections = array(
			'icb_gtm'        => __( 'Google Tag Manager', 'inspire-cookie-banner' ),
			'icb_appearance' => __( 'Appearance', 'inspire-cookie-banner' ),
			'icb_categories' => __( 'Cookie categories', 'inspire-cookie-banner' ),
			'icb_privacy'    => __( 'Privacy policy link', 'inspire-cookie-banner' ),
			'icb_text'       => __( 'Banner text', 'inspire-cookie-banner' ),
			'icb_advanced'   => __( 'Advanced', 'inspire-cookie-banner' ),
		);
		foreach ( $sections as $id => $title ) {
			add_settings_section( $id, $title, array( __CLASS__, 'section_intro' ), self::PAGE );
		}

		$fields = array(
			// Tag Manager.
			array( 'gtm_id', __( 'Container ID', 'inspire-cookie-banner' ), 'text', 'icb_gtm', array( 'placeholder' => 'GTM-XXXXXXX', 'desc' => __( 'Leave blank to show the banner without loading Tag Manager. Remove any other GTM snippet from the theme or plugins so it only loads once.', 'inspire-cookie-banner' ) ) ),
			array( 'gtm_mode', __( 'Consent Mode', 'inspire-cookie-banner' ), 'select', 'icb_gtm', array(
				'options' => array(
					'basic'    => __( 'Basic: Tag Manager loads only after a visitor opts in', 'inspire-cookie-banner' ),
					'advanced' => __( 'Advanced: Tag Manager loads straight away, Google tags send cookieless pings until consent', 'inspire-cookie-banner' ),
				),
				'desc'    => __( 'Basic is the safer choice under UK GDPR and PECR. Advanced gives Google modelled data for visitors who decline.', 'inspire-cookie-banner' ),
				'help'    => 'gtm_mode',
			) ),

			// Appearance.
			array( 'position', __( 'Position', 'inspire-cookie-banner' ), 'select', 'icb_appearance', array(
				'options' => array(
					'bottom-right' => __( 'Bottom right box', 'inspire-cookie-banner' ),
					'bottom-left'  => __( 'Bottom left box', 'inspire-cookie-banner' ),
					'bottom-bar'   => __( 'Full-width bar along the bottom', 'inspire-cookie-banner' ),
					'centre'       => __( 'Centred box over a dimmed page', 'inspire-cookie-banner' ),
				),
			) ),
			array( 'button_shape', __( 'Button shape', 'inspire-cookie-banner' ), 'select', 'icb_appearance', array(
				'options' => array(
					'square'  => __( 'Square corners', 'inspire-cookie-banner' ),
					'rounded' => __( 'Rounded corners', 'inspire-cookie-banner' ),
					'pill'    => __( 'Pill', 'inspire-cookie-banner' ),
				),
			) ),
			array( 'button_style', __( 'Button style', 'inspire-cookie-banner' ), 'select', 'icb_appearance', array(
				'options' => array(
					'outline' => __( 'Outline, fills on hover', 'inspire-cookie-banner' ),
					'filled'  => __( 'Filled, outline on hover', 'inspire-cookie-banner' ),
				),
			) ),
			array( 'colour_bg', __( 'Background colour', 'inspire-cookie-banner' ), 'colour', 'icb_appearance', array( 'desc' => __( 'Leave empty to use the theme\'s page background (white if the theme doesn\'t set one).', 'inspire-cookie-banner' ) ) ),
			array( 'colour_fg', __( 'Text, border and button colour', 'inspire-cookie-banner' ), 'colour', 'icb_appearance', array( 'desc' => __( 'Leave empty to use the theme\'s text colour. If you set either colour, check the pair has at least 4.5:1 contrast.', 'inspire-cookie-banner' ) ) ),
			array( 'show_reopen', __( 'Floating settings button', 'inspire-cookie-banner' ), 'checkbox', 'icb_appearance', array( 'label' => __( 'Show a small "Cookie settings" button after a visitor has chosen', 'inspire-cookie-banner' ), 'desc' => __( 'If you turn this off, add the [cookie_settings] shortcode or a link with the data-cc-open attribute to the footer so visitors can change their mind.', 'inspire-cookie-banner' ) ) ),
			array( 'reopen_position', __( 'Settings button position', 'inspire-cookie-banner' ), 'select', 'icb_appearance', array(
				'options' => array(
					'right' => __( 'Bottom right', 'inspire-cookie-banner' ),
					'left'  => __( 'Bottom left', 'inspire-cookie-banner' ),
				),
				'desc'    => __( 'Move it to the other side if it covers a chat widget, back-to-top button or booking button.', 'inspire-cookie-banner' ),
			) ),

			// Categories.
			array( 'enable_marketing', __( 'Marketing cookies', 'inspire-cookie-banner' ), 'checkbox', 'icb_categories', array(
				'label' => __( 'Show a Marketing category on the banner', 'inspire-cookie-banner' ),
				'desc'  => __( 'Turn this off if the site has no advertising or remarketing tags (Google Ads, Meta, TikTok and similar). Visitors then choose only about Analytics, and Google\'s advertising consent stays denied. If you turn it back on later, visitors who chose while it was off are asked again.', 'inspire-cookie-banner' ),
			) ),

			// Privacy.
			array( 'privacy_page', __( 'Privacy page', 'inspire-cookie-banner' ), 'page', 'icb_privacy', array( 'desc' => __( 'If you leave both fields empty, the banner uses the privacy page set in Settings > Privacy.', 'inspire-cookie-banner' ) ) ),
			array( 'privacy_url', __( 'Or a custom URL', 'inspire-cookie-banner' ), 'url', 'icb_privacy', array( 'desc' => __( 'Used only when no page is chosen above.', 'inspire-cookie-banner' ) ) ),
			array( 'privacy_text', __( 'Link text', 'inspire-cookie-banner' ), 'text', 'icb_privacy', array() ),

			// Text.
			array( 'title', __( 'Heading', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'message', __( 'Message', 'inspire-cookie-banner' ), 'textarea', 'icb_text', array( 'desc' => __( 'Links, bold and italics are allowed. The privacy link is added after this text.', 'inspire-cookie-banner' ) ) ),
			array( 'accept_label', __( 'Accept button', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'reject_label', __( 'Reject button', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'manage_label', __( 'Manage link', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'save_label', __( 'Save button', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'reopen_label', __( 'Settings button', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'essential_label', __( 'Essential: name', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'essential_desc', __( 'Essential: description', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'analytics_label', __( 'Analytics: name', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'analytics_desc', __( 'Analytics: description', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'marketing_label', __( 'Marketing: name', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),
			array( 'marketing_desc', __( 'Marketing: description', 'inspire-cookie-banner' ), 'text', 'icb_text', array() ),

			// Advanced.
			array( 'consent_version', __( 'Consent version', 'inspire-cookie-banner' ), 'number', 'icb_advanced', array( 'min' => 1, 'max' => 999, 'desc' => __( 'Increase this to ask every visitor again, for example after adding a new tracking tool.', 'inspire-cookie-banner' ) ) ),
			array( 'cookie_days', __( 'Remember choice for (days)', 'inspire-cookie-banner' ), 'number', 'icb_advanced', array( 'min' => 1, 'max' => 395, 'desc' => __( 'The ICO expects consent to be refreshed periodically. 180 days is a sensible default.', 'inspire-cookie-banner' ) ) ),
			array( 'cookie_name', __( 'Cookie name', 'inspire-cookie-banner' ), 'text', 'icb_advanced', array(
				'placeholder' => self::theme_slug() . '_consent',
				/* translators: %s: cookie name based on the active theme. */
				'desc'        => sprintf( __( 'Leave empty to use the theme name: %s. Lowercase letters, numbers and underscores only. Changing it, or switching theme while this is empty, asks everyone again.', 'inspire-cookie-banner' ), self::theme_slug() . '_consent' ),
			) ),
		);

		foreach ( $fields as $f ) {
			add_settings_field(
				'icb_' . $f[0],
				$f[1],
				array( __CLASS__, 'render_field' ),
				self::PAGE,
				$f[3],
				array_merge(
					$f[4],
					array(
						'key'       => $f[0],
						'type'      => $f[2],
						'label_for' => in_array( $f[2], array( 'checkbox' ), true ) ? null : 'icb_' . $f[0],
					)
				)
			);
		}
	}

	public static function section_intro( $section ) {
		if ( 'icb_gtm' === $section['id'] ) {
			echo '<p>' . esc_html__( 'Consent Mode v2 defaults are set before Tag Manager loads. Choices are sent to the dataLayer as a consent_update event with consent_analytics and consent_marketing values.', 'inspire-cookie-banner' ) . '</p>';
		}
		if ( 'icb_categories' === $section['id'] ) {
			echo '<p>' . esc_html__( 'Essential and Analytics always appear. Essential only stores the visitor\'s cookie choice and can\'t be turned off.', 'inspire-cookie-banner' ) . '</p>';
		}
	}

	/**
	 * Output one field. Every value is escaped here, at the point of output.
	 */
	public static function render_field( $args ) {
		$s     = self::get();
		$key   = $args['key'];
		$id    = 'icb_' . $key;
		$name  = ICB_OPTION . '[' . $key . ']';
		$value = isset( $s[ $key ] ) ? $s[ $key ] : '';

		switch ( $args['type'] ) {
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $args['options'] as $opt => $label ) {
					echo '<option value="' . esc_attr( $opt ) . '"' . selected( $value, $opt, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;

			case 'colour':
				echo '<input type="text" class="icb-colour" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" data-default-color="' . esc_attr( self::defaults()[ $key ] ) . '">';
				break;

			case 'checkbox':
				echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (int) $value, 1, false ) . '> ' . esc_html( $args['label'] ) . '</label>';
				break;

			case 'page':
				wp_dropdown_pages(
					array(
						'id'                => esc_attr( $id ),
						'name'              => esc_attr( $name ),
						'selected'          => (int) $value,
						'show_option_none'  => esc_html__( 'None', 'inspire-cookie-banner' ),
						'option_none_value' => '0',
					)
				);
				break;

			case 'textarea':
				echo '<textarea class="large-text" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;

			case 'number':
				echo '<input type="number" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" min="' . esc_attr( $args['min'] ) . '" max="' . esc_attr( $args['max'] ) . '">';
				break;

			case 'url':
				echo '<input type="url" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_url( $value ) . '" placeholder="https://">';
				break;

			default:
				$ph       = isset( $args['placeholder'] ) ? $args['placeholder'] : '';
				$readonly = ( 'gtm_id' === $key && ! self::can_set_gtm() ) ? ' readonly' : '';
				echo '<input type="text" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $ph ) . '"' . $readonly . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $readonly is a fixed string.
				if ( $readonly ) {
					echo '<p class="description">' . esc_html__( 'Only an administrator who can add scripts to this site can change this.', 'inspire-cookie-banner' ) . '</p>';
				}
		}

		if ( ! empty( $args['desc'] ) ) {
			echo '<p class="description">' . esc_html( $args['desc'] ) . '</p>';
		}

		if ( isset( $args['help'] ) && 'gtm_mode' === $args['help'] ) {
			self::gtm_mode_help();
		}
	}

	/**
	 * Expandable explanation of Basic and Advanced Consent Mode, shown under the Consent Mode field.
	 */
	private static function gtm_mode_help() {
		$sections = array(
			array(
				'heading' => __( 'Basic', 'inspire-cookie-banner' ),
				'paras'   => array(
					__( 'Tag Manager doesn\'t load until a visitor accepts Analytics (or Marketing, if it\'s shown), so nothing is sent to Google before consent. If someone rejects, or never clicks the banner, Google never hears about the visit.', 'inspire-cookie-banner' ),
					__( 'The trade-off: visitors who decline are invisible. They don\'t appear in GA4 and Google Ads can\'t count their conversions, so reports only cover people who accepted, which on UK sites is often well under half.', 'inspire-cookie-banner' ),
				),
			),
			array(
				'heading' => __( 'Advanced', 'inspire-cookie-banner' ),
				'paras'   => array(
					__( 'Tag Manager loads on every page view straight away, but tells Google\'s own tags (GA4, Google Ads) that consent is denied. Those tags set no cookies and send cookieless pings instead: the page, the time and browser details, with no ID that links one visit to the next.', 'inspire-cookie-banner' ),
					__( 'Google uses those pings to estimate the visitors and conversions you would otherwise lose. Modelling only starts once a site has enough traffic, so small sites may see little benefit.', 'inspire-cookie-banner' ),
				),
			),
			array(
				'heading' => __( 'The catch with Advanced', 'inspire-cookie-banner' ),
				'list'    => array(
					__( 'Data reaches Google before anyone has agreed. It\'s cookieless, but it still goes to a third party.', 'inspire-cookie-banner' ),
					__( 'Non-Google tags such as a Meta pixel or TikTok tag don\'t understand Consent Mode. Once Tag Manager is running they fire unless their trigger checks consent, so every one has to be gated by hand.', 'inspire-cookie-banner' ),
					__( 'Mistakes are harder to spot. In Basic a badly set-up tag simply never runs before consent; in Advanced nothing stops it.', 'inspire-cookie-banner' ),
				),
			),
			array(
				'heading' => __( 'Which to choose', 'inspire-cookie-banner' ),
				'paras'   => array(
					__( 'Use Basic for most sites. Choose Advanced only where Google Ads spend makes modelled conversions worth having, and only after checking that every non-Google tag in the container waits for consent.', 'inspire-cookie-banner' ),
					__( 'The Data (Use and Access) Act 2025 lets some analytics cookies run without consent, but the exemption is narrow and doesn\'t clearly cover third-party tools like GA4. Take advice if a client wants to rely on it.', 'inspire-cookie-banner' ),
				),
			),
		);
		?>
		<details class="icb-help">
			<summary><?php esc_html_e( 'How the two modes differ', 'inspire-cookie-banner' ); ?></summary>
			<div class="icb-help__body">
				<?php foreach ( $sections as $section ) : ?>
					<h4><?php echo esc_html( $section['heading'] ); ?></h4>
					<?php if ( ! empty( $section['paras'] ) ) : ?>
						<?php foreach ( $section['paras'] as $para ) : ?>
							<p><?php echo esc_html( $para ); ?></p>
						<?php endforeach; ?>
					<?php endif; ?>
					<?php if ( ! empty( $section['list'] ) ) : ?>
						<ul>
							<?php foreach ( $section['list'] as $item ) : ?>
								<li><?php echo esc_html( $item ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</details>
		<?php
	}

	/**
	 * Clean every value on save. Selects are checked against allow-lists.
	 */
	public static function sanitize( $input ) {
		$d   = self::defaults();
		// options.php has already unslashed the posted values.
		$in  = is_array( $input ) ? $input : array();
		$out = array();

		$current_gtm = self::get()['gtm_id'];
		$gtm         = isset( $in['gtm_id'] ) ? strtoupper( trim( sanitize_text_field( $in['gtm_id'] ) ) ) : $current_gtm;
		if ( '' !== $gtm && ! preg_match( '/^GTM-[A-Z0-9]{4,12}$/', $gtm ) ) {
			add_settings_error( ICB_OPTION, 'icb_gtm', __( 'That doesn\'t look like a Tag Manager container ID (GTM-XXXXXXX), so it wasn\'t saved.', 'inspire-cookie-banner' ) );
			$gtm = $current_gtm;
		}
		if ( $gtm !== $current_gtm && ! self::can_set_gtm() ) {
			add_settings_error( ICB_OPTION, 'icb_gtm_cap', __( 'Only an administrator who can add scripts to this site can change the Tag Manager container, so it wasn\'t changed.', 'inspire-cookie-banner' ) );
			$gtm = $current_gtm;
		}
		$out['gtm_id'] = $gtm;

		$selects = array(
			'gtm_mode'        => self::GTM_MODES,
			'position'        => self::POSITIONS,
			'button_shape'    => self::SHAPES,
			'button_style'    => self::STYLES,
			'reopen_position' => self::REOPEN_POSITIONS,
		);
		foreach ( $selects as $key => $allowed ) {
			$val         = isset( $in[ $key ] ) ? sanitize_key( $in[ $key ] ) : '';
			$out[ $key ] = in_array( $val, $allowed, true ) ? $val : $d[ $key ];
		}

		// Either colour may be empty, meaning follow the theme.
		foreach ( array( 'colour_bg', 'colour_fg' ) as $key ) {
			$val         = isset( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $val ? $val : '';
		}

		$out['show_reopen']      = empty( $in['show_reopen'] ) ? 0 : 1;
		$out['enable_marketing'] = empty( $in['enable_marketing'] ) ? 0 : 1;
		$out['privacy_page'] = isset( $in['privacy_page'] ) ? absint( $in['privacy_page'] ) : 0;
		$out['privacy_url']  = isset( $in['privacy_url'] ) ? esc_url_raw( $in['privacy_url'], array( 'http', 'https' ) ) : '';

		$texts = array(
			'title', 'privacy_text', 'accept_label', 'reject_label', 'manage_label', 'save_label', 'reopen_label',
			'essential_label', 'essential_desc', 'analytics_label', 'analytics_desc', 'marketing_label', 'marketing_desc',
		);
		foreach ( $texts as $key ) {
			$val         = isset( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : '';
			$out[ $key ] = '' !== $val ? $val : $d[ $key ];
		}

		$msg            = isset( $in['message'] ) ? trim( wp_kses( $in['message'], self::MESSAGE_TAGS, array( 'http', 'https', 'mailto' ) ) ) : '';
		$out['message'] = '' !== $msg ? $msg : $d['message'];

		$out['consent_version'] = isset( $in['consent_version'] ) ? min( 999, max( 1, absint( $in['consent_version'] ) ) ) : 1;
		$out['cookie_days']     = isset( $in['cookie_days'] ) ? min( 395, max( 1, absint( $in['cookie_days'] ) ) ) : 180;

		$cookie             = isset( $in['cookie_name'] ) ? preg_replace( '/[^a-z0-9_]/', '', strtolower( $in['cookie_name'] ) ) : '';
		$out['cookie_name'] = substr( $cookie, 0, 40 );

		return $out;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$preview = add_query_arg( 'icb_preview', '1', home_url( '/' ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Cookie banner', 'inspire-cookie-banner' ); ?></h1>
			<p>
				<a class="button" href="<?php echo esc_url( $preview ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview on the home page', 'inspire-cookie-banner' ); ?></a>
				<span class="description"><?php esc_html_e( 'Save first. The preview shows the banner to you even if you have already chosen.', 'inspire-cookie-banner' ); ?></span>
			</p>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::GROUP );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
