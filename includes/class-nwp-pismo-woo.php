<?php
/**
 * WooCommerce: remember the script a customer used when ordering and send
 * customer e-mails for that order in the same script (also when they are
 * sent later from the dashboard). HPOS compatible.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce integration.
 */
class NWP_Pismo_Woo {

	const ORDER_META = '_nwp_pismo_script';

	/**
	 * Plugin.
	 *
	 * @var NWP_Pismo
	 */
	protected $p;

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;
		add_action( 'before_woocommerce_init', array( __CLASS__, 'declare_compatibility' ) );
		add_filter( 'woocommerce_currency_symbol', array( $this, 'currency_symbol' ), 20, 2 );
		// The mini cart kept by WooCommerce in the browser (sessionStorage) is stored per script, so a
		// cart saved on a Cyrillic page is never shown on a Latin page (and the other way round).
		add_filter( 'woocommerce_cart_fragment_name', array( $this, 'fragment_name' ), 20 );
		add_action( 'woocommerce_checkout_order_created', array( $this, 'save_order_script' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'save_order_script' ) );
		add_filter( 'woocommerce_mail_callback_params', array( $this, 'email_in_customer_script' ), 20, 2 );
		add_action( 'woocommerce_email_sent', array( $this, 'email_sent' ) );
		add_action( 'woocommerce_email_header', array( $this, 'email_start' ), 1, 2 );
		add_action( 'woocommerce_email_footer', array( $this, 'email_end' ), 999 );
		add_filter( 'woocommerce_email_classes', array( $this, 'subject_filters' ), 999 );
		// PDF Invoices & Packing Slips for WooCommerce: documents in the customer's script.
		add_action( 'wpo_wcpdf_before_html', array( $this, 'pdf_start' ), 1, 2 );
		add_action( 'wpo_wcpdf_after_html', array( $this, 'pdf_end' ), 999 );
		add_filter( 'wpo_wcpdf_get_html', array( $this, 'pdf_html' ), 999, 2 );
		// Payment plugins (e.g. bank card payments) send their own messages about an order:
		// remember which order this request is about, so those messages follow its script.
		foreach ( array( 'woocommerce_before_thankyou', 'woocommerce_view_order', 'woocommerce_pre_payment_complete', 'woocommerce_payment_complete', 'woocommerce_order_status_changed', 'woocommerce_order_refunded' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'remember_order' ), 0 );
		}
		// Addresses of the shop pages that WooCommerce puts into its scripts (Cart and Checkout blocks,
		// mini cart, "Proceed to checkout", "Return to shop" …) keep the script of the page: /lat/checkout/.
		add_filter( 'woocommerce_get_cart_url', array( $this, 'page_url' ) );
		add_filter( 'woocommerce_get_checkout_url', array( $this, 'page_url' ) );
		add_filter( 'woocommerce_return_to_shop_redirect', array( $this, 'page_url' ) );
		foreach ( array( 'cart', 'checkout', 'shop', 'myaccount', 'terms', 'privacy_policy', 'refund_returns' ) as $page ) {
			add_filter( 'woocommerce_get_' . $page . '_page_permalink', array( $this, 'page_url' ) );
		}
		// The Cart and Checkout blocks read the shop pages with get_permalink() (storePages).
		add_filter( 'page_link', array( $this, 'shop_page_link' ), 20, 2 );
		// Texts the blocks get from the page's settings script (payment method titles and descriptions,
		// labels …) are encoded JSON the page conversion cannot see.
		add_filter( 'nwp_pismo_page_html', array( $this, 'settings_script' ), 10, 2 );
	}

	/** Keys of wcSettings whose values are texts shown to the visitor. */
	const SETTINGS_TEXT_KEYS = array( 'title', 'description', 'label', 'name', 'method_title', 'method_description', 'message', 'placeholder', 'text', 'content', 'heading', 'buttonText', 'note' );

	/**
	 * wcSettings (JSON.parse( decodeURIComponent( '…' ) )) in the visitor's script.
	 *
	 * @param string $html   Page HTML.
	 * @param string $script Script.
	 * @return string
	 */
	public function settings_script( $html, $script ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'decodeURIComponent(' ) || false === strpos( $html, 'wcSettings' ) ) {
			return $html;
		}
		if ( ! $this->p->needs_conversion() && ! $this->p->prefixed ) {
			return $html;
		}
		$convert = $this->p->needs_conversion();
		$prefix  = ( $this->p->prefixed && 'prefix' === NWP_Pismo_Settings::get( 'mode' ) && $this->p->frontend ) ? $this->p->frontend : null;
		try {
			$tr   = $this->p->transliterator();
			$htmc = $this->p->html( $script );
			return (string) preg_replace_callback(
				'~(wcSettings\s*=\s*(?:wcSettings\s*\|\|\s*)?JSON\.parse\(\s*decodeURIComponent\(\s*)([\'"])([^\'"]*)\2~',
				function ( $m ) use ( $convert, $prefix, $script, $tr, $htmc ) {
					$data = json_decode( rawurldecode( $m[3] ), true );
					if ( ! is_array( $data ) ) {
						return $m[0];
					}
					$data = $this->settings_walk( $data, '', $convert, $prefix, $script, $tr, $htmc );
					$json = wp_json_encode( $data );
					return false === $json ? $m[0] : $m[1] . $m[2] . rawurlencode( $json ) . $m[2];
				},
				$html
			);
		} catch ( \Throwable $e ) {
			NWP_Pismo::failed( $e );
			return $html;
		}
	}

	/**
	 * @param mixed                  $v       Value.
	 * @param string                 $key     Key.
	 * @param bool                   $convert Transliterate texts.
	 * @param object|null            $prefix  Frontend (adds the script prefix to addresses) or null.
	 * @param string                 $script  Script.
	 * @param NWP_Pismo_Transliterator $tr      Transliterator.
	 * @param NWP_Pismo_HTML           $htmc    HTML converter.
	 * @return mixed
	 */
	protected function settings_walk( $v, $key, $convert, $prefix, $script, $tr, $htmc ) {
		if ( is_array( $v ) ) {
			foreach ( $v as $k => $item ) {
				$v[ $k ] = $this->settings_walk( $item, is_string( $k ) ? $k : $key, $convert, $prefix, $script, $tr, $htmc );
			}
			return $v;
		}
		if ( ! is_string( $v ) || '' === $v ) {
			return $v;
		}
		if ( $prefix && ( 'permalink' === $key || 'url' === substr( $key, -3 ) || 'Url' === substr( $key, -3 ) ) && preg_match( '~^https?://~i', $v ) ) {
			return $prefix->add_prefix( $v, $script );
		}
		if ( ! $convert || ! in_array( $key, self::SETTINGS_TEXT_KEYS, true ) || preg_match( '~^https?://~i', $v ) ) {
			return $v;
		}
		return ( false !== strpos( $v, '<' ) ) ? $htmc->convert( $v ) : $tr->convert( $v, $script );
	}

	/**
	 * IDs of the shop pages (cart, checkout, shop, account, terms, privacy).
	 *
	 * @return array
	 */
	protected function shop_page_ids() {
		static $ids = null;
		if ( null === $ids ) {
			$ids = array();
			if ( function_exists( 'wc_get_page_id' ) ) {
				foreach ( array( 'cart', 'checkout', 'shop', 'myaccount', 'terms', 'refund_returns' ) as $page ) {
					$id = (int) wc_get_page_id( $page );
					if ( $id > 0 ) {
						$ids[ $id ] = true;
					}
				}
			}
			if ( function_exists( 'wc_privacy_policy_page_id' ) ) {
				$id = (int) wc_privacy_policy_page_id();
				if ( $id > 0 ) {
					$ids[ $id ] = true;
				}
			}
		}
		return $ids;
	}

	/**
	 * Shop pages keep the script of the page in get_permalink() too.
	 *
	 * @param string $link    Link.
	 * @param int    $post_id Page ID.
	 * @return string
	 */
	public function shop_page_link( $link, $post_id ) {
		$ids = $this->shop_page_ids();
		return isset( $ids[ (int) $post_id ] ) ? $this->page_url( $link ) : $link;
	}

	/**
	 * A shop page address in the script of the current page (prefix mode).
	 *
	 * @param mixed $url URL.
	 * @return mixed
	 */
	public function page_url( $url ) {
		if ( ! is_string( $url ) || '' === $url || $this->p->ignored || is_admin() || 'prefix' !== NWP_Pismo_Settings::get( 'mode' ) ) {
			return $url;
		}
		if ( NWP_Pismo_Settings::get( 'default_script' ) === $this->p->script || ! $this->p->frontend || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return $url;
		}
		return $this->p->frontend->add_prefix( $url, $this->p->script, true );
	}

	/**
	 * Order this request is about (thank-you page, bank return, status change).
	 *
	 * @var WC_Order|null
	 */
	protected static $context_order = null;

	/**
	 * Remember the order of this request.
	 *
	 * @param int|WC_Order $order Order or ID.
	 */
	public static function remember_order( $order ) {
		if ( ! is_object( $order ) && function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( absint( $order ) );
		}
		if ( is_object( $order ) && method_exists( $order, 'get_billing_email' ) ) {
			self::$context_order = $order;
		}
	}

	/**
	 * Script of the order this request is about, for a message to that order's customer (or null).
	 *
	 * @param string|string[] $to Recipients.
	 * @return string|null
	 */
	public static function context_script( $to ) {
		if ( ! self::$context_order || ! NWP_Pismo_Settings::get( 'wc_emails' ) ) {
			return null;
		}
		$billing = strtolower( trim( (string) self::$context_order->get_billing_email() ) );
		$script  = self::$context_order->get_meta( self::ORDER_META );
		if ( '' === $billing || ! NWP_Pismo::valid( $script ) ) {
			return null;
		}
		$to = is_array( $to ) ? $to : explode( ',', (string) $to );
		foreach ( $to as $addr ) {
			if ( preg_match( '/<([^>]+)>/', (string) $addr, $m ) ) {
				$addr = $m[1];
			}
			if ( strtolower( trim( (string) $addr ) ) !== $billing ) {
				return null;
			}
		}
		return $to ? $script : null;
	}

	/**
	 * Name under which WooCommerce keeps the mini cart in the browser: one per script.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public function fragment_name( $name ) {
		if ( ! is_string( $name ) || '' === $name || $this->p->ignored || ! NWP_Pismo::valid( $this->p->script ) ) {
			return $name;
		}
		return $name . '_' . $this->p->script;
	}

	/**
	 * Serbian dinar in Latin: WooCommerce's symbol is Cyrillic "рсд" (as HTML entities), so on the
	 * Latin version – pages, cart and checkout blocks, e-mails and PDFs in Latin – it is shown as "RSD".
	 *
	 * @param string $symbol   Symbol.
	 * @param string $currency Currency code.
	 * @return string
	 */
	public function currency_symbol( $symbol, $currency ) {
		if ( 'RSD' !== $currency || ! $this->p->wants_latin_translations() ) {
			return $symbol;
		}
		$plain = NWP_Pismo_Transliterator::decode_cyrillic_entities( (string) $symbol );
		if ( ! NWP_Pismo_Transliterator::has_cyrillic( $plain ) ) {
			return $symbol; // Changed by the site owner or another plugin to something Latin – keep it.
		}
		/**
		 * Filters the dinar symbol on the Latin version of the site.
		 *
		 * @param string $latin  Latin symbol (default "RSD").
		 * @param string $symbol Original (Cyrillic) symbol.
		 */
		return (string) apply_filters( 'nwp_pismo_rsd_latin_symbol', 'RSD', $symbol );
	}

	/**
	 * Script saved on the order of a customer e-mail (or null).
	 *
	 * @param mixed $email WC_Email.
	 * @return string|null
	 */
	protected static function email_script( $email ) {
		if ( NWP_Pismo_Settings::single_script() ) {
			return NWP_Pismo_Settings::single_script(); // One script for everybody, also for orders placed before.
		}
		if ( ! NWP_Pismo_Settings::get( 'wc_emails' ) || ! is_object( $email ) ) {
			return null;
		}
		if ( method_exists( $email, 'is_customer_email' ) && ! $email->is_customer_email() ) {
			return null;
		}
		$order = isset( $email->object ) ? $email->object : null;
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return null;
		}
		$script = $order->get_meta( self::ORDER_META );
		return NWP_Pismo::valid( $script ) ? $script : null;
	}

	/**
	 * E-mail body starts: WooCommerce texts in the customer's script (customer data untouched).
	 *
	 * @param string   $heading Heading.
	 * @param WC_Email $email   E-mail.
	 */
	public function email_start( $heading = '', $email = null ) {
		$script = self::email_script( $email );
		if ( $script ) {
			$this->p->translations_override = $script;
		} elseif ( NWP_Pismo_Settings::get( 'wc_emails' ) && is_object( $email ) && method_exists( $email, 'is_customer_email' ) && ! $email->is_customer_email() ) {
			// An e-mail to the shop owner ("New order") is always in the site's own script, even
			// when the order was placed on the Latin version (the request's translations are Latin then).
			$this->p->translations_override = NWP_Pismo_Settings::get( 'default_script' );
		}
	}

	/**
	 * E-mail body ends.
	 */
	public function email_end() {
		$this->p->translations_override = null;
	}

	/**
	 * Subject and heading filters for every WooCommerce e-mail.
	 *
	 * @param array $emails E-mail objects.
	 * @return array
	 */
	public function subject_filters( $emails ) {
		foreach ( (array) $emails as $email ) {
			if ( is_object( $email ) && ! empty( $email->id ) ) {
				add_filter( 'woocommerce_email_subject_' . $email->id, array( $this, 'convert_line' ), 999, 3 );
				add_filter( 'woocommerce_email_heading_' . $email->id, array( $this, 'convert_line' ), 999, 3 );
			}
		}
		return $emails;
	}

	/**
	 * Convert a subject / heading to the customer's script.
	 *
	 * @param string   $text   Text.
	 * @param mixed    $source Order.
	 * @param WC_Email $email  E-mail.
	 * @return string
	 */
	public function convert_line( $text, $source = null, $email = null ) {
		$script = self::email_script( $email );
		if ( ! $script || ! is_string( $text ) ) {
			return $text;
		}
		return 'lat' === $script ? NWP_Pismo_Transliterator::to_latin( $text ) : $this->p->text( $text, 'cir' );
	}

	/**
	 * WooCommerce e-mail sent.
	 */
	public function email_sent() {
		$this->p->sending_wc_email = false;
	}

	/**
	 * Script saved on the order of a PDF document (invoice, packing slip) or null.
	 *
	 * @param mixed $document WPO_WCPDF document.
	 * @return string|null
	 */
	protected static function document_script( $document ) {
		if ( ! NWP_Pismo_Settings::get( 'wc_emails' ) || ! is_object( $document ) ) {
			return null;
		}
		$order = isset( $document->order ) ? $document->order : ( method_exists( $document, 'get_order' ) ? $document->get_order() : null );
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return null;
		}
		// Refunds keep the script of the parent order.
		if ( method_exists( $order, 'get_parent_id' ) && ! $order->get_meta( self::ORDER_META ) && $order->get_parent_id() && function_exists( 'wc_get_order' ) ) {
			$parent = wc_get_order( $order->get_parent_id() );
			$order  = $parent ? $parent : $order;
		}
		$script = $order->get_meta( self::ORDER_META );
		return NWP_Pismo::valid( $script ) ? $script : null;
	}

	/**
	 * PDF starts: WooCommerce and plugin texts in the customer's script.
	 *
	 * @param string $type     Document type.
	 * @param mixed  $document Document.
	 */
	public function pdf_start( $type = '', $document = null ) {
		$script = self::document_script( $document );
		if ( $script ) {
			// Texts are taken as translated (Cyrillic) for every document; a Latin document is
			// converted as a whole at the end (pdf_html). The PDF plugin keeps translated texts
			// (e.g. the payment method) for the rest of the request, so a Latin text must never
			// get into that memory – otherwise the next, Cyrillic invoice in a bulk download
			// would show it in Latin.
			$this->p->translations_override = 'cir';
		}
	}

	/**
	 * PDF ends.
	 */
	public function pdf_end() {
		$this->p->translations_override = null;
	}

	/**
	 * Final PDF HTML for Latin customers (Cyrillic → Latin is lossless).
	 *
	 * @param string $html     HTML.
	 * @param mixed  $document Document.
	 * @return string
	 */
	public function pdf_html( $html, $document = null ) {
		if ( ! is_string( $html ) || 'lat' !== self::document_script( $document ) ) {
			return $html;
		}
		// Dinar: "RSD" on Latin documents (like on the Latin version of the site), not "rsd".
		$order = isset( $document->order ) ? $document->order : null;
		if ( is_object( $order ) && method_exists( $order, 'get_currency' ) && 'RSD' === $order->get_currency() && function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$this->p->translations_override = 'cir';
			$sym                            = NWP_Pismo_Transliterator::decode_cyrillic_entities( (string) get_woocommerce_currency_symbol( 'RSD' ) );
			$this->p->translations_override = null;
			if ( NWP_Pismo_Transliterator::has_cyrillic( $sym ) ) {
				$html = str_replace( $sym, (string) apply_filters( 'nwp_pismo_rsd_latin_symbol', 'RSD', $sym ), NWP_Pismo_Transliterator::decode_cyrillic_entities( $html ) );
			}
		}
		return $this->p->html( 'lat' )->convert( $html );
	}

	/**
	 * Declare compatibility with High-Performance Order Storage and Cart/Checkout blocks.
	 */
	public static function declare_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', NWP_PISMO_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', NWP_PISMO_FILE, true );
		}
	}

	/**
	 * Store the script the customer was using at checkout.
	 *
	 * @param WC_Order $order Order.
	 */
	public function save_order_script( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'update_meta_data' ) ) {
			return;
		}
		$script = NWP_Pismo::background_script();
		$script = $script ? $script : $this->p->script;
		$order->update_meta_data( self::ORDER_META, $script );
		$order->save_meta_data();
	}

	/**
	 * Final safety net so the whole e-mail is in the customer's script: for Latin customers
	 * Cyrillic → Latin is lossless, so the whole message is converted; for Cyrillic customers on a
	 * mixed shop the body goes through the same converter as the pages (product names, site name
	 * and notes written in Latin become Cyrillic; codes, keys, links and credentials stay as they are).
	 *
	 * @param array    $params [ to, subject, message, headers, attachments ].
	 * @param WC_Email $email  E-mail.
	 * @return array
	 */
	public function email_in_customer_script( $params, $email ) {
		// A message a plugin sends through WooCommerce without an order of its own (WC()->mailer()->send()):
		// the general "e-mails to visitors" filter handles it, with the script of the order it is about.
		if ( is_object( $email ) && 'WC_Email' === get_class( $email ) && empty( $email->object ) ) {
			return $params;
		}
		// This e-mail is WooCommerce's: the general "e-mails to visitors" filter leaves it alone.
		$this->p->sending_wc_email = true;
		$script                    = self::email_script( $email );
		if ( ! is_array( $params ) || count( $params ) < 3 || ! $script ) {
			return $params;
		}
		if ( 'lat' === $script ) {
			$params[1] = NWP_Pismo_Transliterator::to_latin( (string) $params[1] );
			$params[2] = NWP_Pismo_Transliterator::to_latin( (string) $params[2] );
			return $params;
		}
		$message = (string) $params[2];
		if ( ! NWP_Pismo_Transliterator::has_latin( wp_strip_all_tags( $message ) ) ) {
			return $params;
		}
		$params[1] = $this->p->text( (string) $params[1], 'cir' );
		$params[2] = ( false !== strpos( $message, '<' ) && preg_match( '~<(?:p|br|div|table|a|span|strong|b|h[1-6]|ul|li|html|body)\b~i', $message ) )
			? $this->p->html( 'cir' )->convert( $message )
			: $this->p->text( $message, 'cir' );
		return $params;
	}
}
