<?php
/**
 * E-mails to visitors in the script they used on the site: confirmations of
 * Contact Form 7, WPForms, Fluent Forms, Forminator, Gravity Forms, Ninja Forms, Elementor
 * forms, and WordPress e-mails (registration, password reset). Works with any
 * plugin that sends mail through wp_mail(). E-mails to the site's administrators
 * are never changed.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mail.
 */
class NWP_Pismo_Mail {

	/**
	 * Plugin.
	 *
	 * @var NWP_Pismo
	 */
	protected $p;

	/**
	 * Script of the e-mail being sent to a visitor (null: not converted).
	 *
	 * @var string|null
	 */
	protected $sending = null;

	/**
	 * FluentSMTP connection whose sender name was converted for one e-mail: [ driver, settings ].
	 *
	 * @var array|null
	 */
	protected $fluent_restore = null;

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;
		add_filter( 'wp_mail', array( $this, 'filter_mail' ), 20 );
		// Sender name (e.g. the shop name) in the visitor's script too. SMTP plugins (WP Mail SMTP,
		// FluentSMTP, Post SMTP …) set it late, so it is converted at the last moment.
		add_filter( 'wp_mail_from_name', array( $this, 'from_name' ), PHP_INT_MAX );
		add_action( 'phpmailer_init', array( $this, 'phpmailer_from_name' ), PHP_INT_MAX );
		add_action( 'wp_mail_succeeded', array( $this, 'done' ) );
		add_action( 'wp_mail_failed', array( $this, 'done' ) );
	}

	/**
	 * Sender name of an e-mail to a visitor.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public function from_name( $name ) {
		return ( $this->sending && is_string( $name ) && '' !== $name ) ? $this->p->text( wp_specialchars_decode( $name, ENT_QUOTES ), $this->sending ) : $name;
	}

	/**
	 * Sender name set directly on the mailer (forced sender name of SMTP plugins).
	 *
	 * @param object $phpmailer PHPMailer.
	 */
	public function phpmailer_from_name( $phpmailer ) {
		if ( ! $this->sending || ! is_object( $phpmailer ) ) {
			return;
		}
		if ( isset( $phpmailer->FromName ) && is_string( $phpmailer->FromName ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$phpmailer->FromName = $this->from_name( $phpmailer->FromName ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
		// FluentSMTP with "Force Sender Name" sets the name from its connection after this point:
		// convert it there for this e-mail only (restored in done()).
		if ( function_exists( 'fluentMailGetProvider' ) && isset( $phpmailer->From ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- a property of PHPMailer.
			try {
				$driver = fluentMailGetProvider( $phpmailer->From ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- a property of PHPMailer.
				if ( is_object( $driver ) && method_exists( $driver, 'getSetting' ) && method_exists( $driver, 'setSettings' ) ) {
					$settings = $driver->getSetting();
					if ( is_array( $settings ) && isset( $settings['sender_name'] ) && 'yes' === ( isset( $settings['force_from_name'] ) ? $settings['force_from_name'] : '' ) ) {
						$this->fluent_restore    = array( $driver, $settings );
						$settings['sender_name'] = $this->from_name( (string) $settings['sender_name'] );
						$driver->setSettings( $settings );
					}
				}
			} catch ( \Throwable $e ) {
				NWP_Pismo::failed( $e );
				$this->fluent_restore = null;
			}
		}
	}

	/**
	 * The e-mail has been handed over: the next one starts unconverted.
	 */
	public function done() {
		$this->sending = null;
		if ( $this->fluent_restore ) {
			list( $driver, $settings ) = $this->fluent_restore;
			$this->fluent_restore      = null;
			$driver->setSettings( $settings );
		}
	}

	/**
	 * Convert text of an e-mail. Addresses (links, e-mail) are never changed: a link to
	 * /услуге/ must keep working.
	 *
	 * @param string $text   Text.
	 * @param string $script Script.
	 * @return string
	 */
	protected function convert_text( $text, $script ) {
		if ( '' === $text ) {
			return $text;
		}
		if ( false !== strpos( $text, '<' ) && preg_match( '~<(?:p|br|div|table|a|span|strong|b|h[1-6]|ul|li|html|body)\b~i', $text ) ) {
			return $this->p->html( $script )->convert( $text );
		}
		$keep = array();
		$tmp  = preg_replace_callback(
			'~(?:https?://|www\.)[^\s<>"]+|[^\s<>"@]+@[^\s<>"@]+\.[^\s<>"@]+~iu',
			static function ( $m ) use ( &$keep ) {
				$k          = "\x00" . count( $keep ) . "\x01";
				$keep[ $k ] = $m[0];
				return $k;
			},
			$text
		);
		$tmp  = is_string( $tmp ) ? $tmp : $text;
		$out  = ( 'lat' === $script ) ? NWP_Pismo_Transliterator::to_latin( $tmp ) : $this->p->text( $tmp, 'cir' );
		return $keep ? strtr( $out, $keep ) : $out;
	}

	/**
	 * Addresses of the site's administrators and shop managers (lowercase).
	 *
	 * @return string[]
	 */
	public static function admin_recipients() {
		static $list = null;
		if ( null !== $list ) {
			return $list;
		}
		$list = array( strtolower( (string) get_option( 'admin_email' ) ) );
		// By role, and by what the user may do: roles made with Members, User Role Editor and
		// similar plugins ("Site manager", "Content editor" …) count as the site's staff too.
		$queries = array(
			array( 'role__in' => array( 'administrator', 'shop_manager', 'editor' ) ),
			array( 'capability__in' => array( 'manage_options', 'edit_others_posts', 'manage_woocommerce', 'list_users' ) ),
		);
		foreach ( $queries as $q ) {
			$users = get_users(
				$q + array(
					'fields' => array( 'user_email' ),
					'number' => 500,
				)
			);
			foreach ( $users as $u ) {
				$list[] = strtolower( $u->user_email );
			}
		}
		if ( get_option( 'woocommerce_email_from_address' ) ) {
			$list[] = strtolower( (string) get_option( 'woocommerce_email_from_address' ) );
		}
		/**
		 * Filters addresses whose e-mails the plugin never changes (site administrators).
		 *
		 * @param string[] $list Lowercase e-mail addresses.
		 */
		$list = array_values( array_unique( array_filter( (array) apply_filters( 'nwp_pismo_admin_recipients', $list ) ) ) );
		return $list;
	}

	/**
	 * Script of the visitor who triggered this request, or null when unknown / not applicable.
	 *
	 * @return string|null
	 */
	protected function visitor_script() {
		// E-mails sent from the dashboard (e.g. an administrator resets a password) are not the visitor's.
		$from_dashboard = is_admin() && ! wp_doing_ajax();
		$ref            = NWP_Pismo::referer();
		if ( $from_dashboard || ( $ref && false !== strpos( $ref, '/wp-admin/' ) ) || wp_doing_cron() ) {
			return null;
		}
		// The visitor was on a page in another language (/en/ …).
		if ( $ref && '' !== NWP_Pismo_Multilingual::foreign_code_in_path( (string) wp_parse_url( $ref, PHP_URL_PATH ) ) ) {
			return null;
		}
		if ( $this->p->ignored || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return null;
		}
		$cookie = NWP_Pismo::background_script();
		return $cookie ? $cookie : $this->p->script;
	}

	/**
	 * Convert an e-mail to the visitor's script.
	 *
	 * @param array $atts to, subject, message, headers, attachments.
	 * @return array
	 */
	public function filter_mail( $atts ) {
		$this->done();
		if ( ! NWP_Pismo_Settings::get( 'form_emails' ) || ! is_array( $atts ) || null !== $this->p->translations_override || $this->p->sending_wc_email ) {
			$this->p->sending_wc_email = false;
			return $atts; // Off, or a WooCommerce e-mail: it follows the script saved with the order.
		}
		// A message about an order to that order's customer (payment plugins): the order's script.
		$script = NWP_Pismo_Woo::context_script( isset( $atts['to'] ) ? $atts['to'] : '' );
		$script = $script ? $script : $this->visitor_script();
		if ( ! $script ) {
			return $atts;
		}

		// Never touch e-mails that go to the site's administrators.
		$to = isset( $atts['to'] ) ? $atts['to'] : '';
		$to = is_array( $to ) ? $to : explode( ',', (string) $to );
		if ( ! $to ) {
			return $atts;
		}
		$admins = self::admin_recipients();
		foreach ( $to as $addr ) {
			if ( preg_match( '/<([^>]+)>/', $addr, $m ) ) {
				$addr = $m[1];
			}
			if ( in_array( strtolower( trim( $addr ) ), $admins, true ) ) {
				return $atts;
			}
		}

		/**
		 * Filters whether an e-mail to a visitor is transliterated.
		 *
		 * @param bool   $convert Convert.
		 * @param array  $atts    wp_mail() arguments.
		 * @param string $script  Target script.
		 */
		if ( ! apply_filters( 'nwp_pismo_convert_mail', true, $atts, $script ) ) {
			return $atts;
		}

		$subject         = isset( $atts['subject'] ) ? (string) $atts['subject'] : '';
		$message         = isset( $atts['message'] ) ? (string) $atts['message'] : '';
		$atts['subject'] = $this->convert_text( $subject, $script );
		$atts['message'] = $this->convert_text( $message, $script );
		$this->sending   = $script;
		return $atts;
	}
}
