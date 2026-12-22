<?php
/**
 * REST answers in the visitor's script: any public GET route with ?nwp_pismo=lat|cir or the header
 * "Accept-Language: sr-Latn|sr-Cyrl" (headless sites, apps), the WooCommerce Store API (cart and
 * checkout blocks), live search of themes and the answers of contact forms.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST output.
 */
final class NWP_Pismo_Rest_Output {

	/**
	 * Plugin.
	 *
	 * @var NWP_Pismo
	 */
	protected $p;

	/**
	 * Keys of REST responses that hold page addresses (prefixed with /lat/ when needed).
	 *
	 * @var string[]
	 */
	protected $link_keys = array( 'link' );

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;
	}

	/** Response fields with human-readable text. */
	const REST_TEXT_KEYS = array( 'rendered', 'name', 'title', 'description', 'short_description', 'excerpt', 'caption', 'alt_text', 'message', 'label', 'attribute', 'shipping_class', 'display', 'raw_label' );

	/**
	 * Transliterate REST responses:
	 * - WooCommerce Store API (Cart and Checkout blocks, mini cart) follows the visitor's script;
	 * - any public GET route with ?nwp_pismo=lat or ?nwp_pismo=cir (headless sites, apps).
	 * Never for context=edit, the dashboard or page builders – the editor must get the stored text.
	 *
	 * @param array           $result  Response data.
	 * @param WP_REST_Server  $server  Server.
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function rest_response_script( $result, $server, $request ) {
		if ( ! is_array( $result ) || ! $result || 'edit' === $request['context'] || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return $result;
		}
		$route    = (string) $request->get_route();
		$explicit = $request->get_param( NWP_Pismo::QUERY_ARG );
		// Headless / app clients: "Accept-Language: sr-Latn" or "sr-Cyrl" chooses the script like ?nwp_pismo= does.
		if ( ! in_array( $explicit, array( 'lat', 'cir' ), true ) && preg_match( '/\bsr[-_](Latn|Cyrl)\b/i', NWP_Pismo::server_text( 'HTTP_ACCEPT_LANGUAGE' ), $al ) ) {
			$explicit = 'latn' === strtolower( $al[1] ) ? 'lat' : 'cir';
		}
		$ref = NWP_Pismo::referer();
		if ( $ref && ( false !== strpos( $ref, '/wp-admin/' ) || NWP_Pismo_Multilingual::in_editor( $ref ) ) ) {
			return $result;
		}
		$script = null;
		if ( in_array( $explicit, array( 'lat', 'cir' ), true ) ) {
			if ( 'GET' !== $request->get_method() || 0 === strpos( $route, '/' . NWP_Pismo::REST_NS ) ) {
				return $result;
			}
			$script = $explicit;
		} elseif ( ( 0 === strpos( $route, '/wc/store/' ) || self::is_form_route( $route ) || $this->is_live_search( $route, $request ) ) && NWP_Pismo_Settings::get( 'ajax' ) && $this->p->needs_conversion() ) {
			if ( $ref && '' !== NWP_Pismo_Multilingual::foreign_code_in_path( (string) wp_parse_url( $ref, PHP_URL_PATH ) ) ) {
				return $result;
			}
			$script = $this->p->script;
		}
		/**
		 * Filters the script a REST response is transliterated to (null = unchanged).
		 *
		 * @param string|null     $script  'lat', 'cir' or null.
		 * @param WP_REST_Request $request Request.
		 */
		$script = apply_filters( 'nwp_pismo_rest_script', $script, $request );
		if ( ! in_array( $script, array( 'lat', 'cir' ), true ) ) {
			return $result;
		}
		try {
			$html = $this->p->html( $script );
			$tr   = $this->p->transliterator();
			// Store API checkout (blocks): the page after payment opens in the visitor's script.
			if ( ! $explicit && isset( $result['payment_result']['redirect_url'] ) && is_string( $result['payment_result']['redirect_url'] ) && $this->p->frontend && 'prefix' === NWP_Pismo_Settings::get( 'mode' ) && NWP_Pismo_Settings::get( 'default_script' ) !== $script ) {
				$result['payment_result']['redirect_url'] = $this->p->frontend->add_prefix( $result['payment_result']['redirect_url'], $script );
			}
			// Links point to the requested script (the default script has no prefix).
			// Store API (cart and checkout blocks, product blocks): product links stay in the visitor's script.
			$store           = 0 === strpos( $route, '/wc/store/' );
			$fe              = ( ( $explicit || $store || $this->is_live_search( $route, $request ) ) && 'prefix' === NWP_Pismo_Settings::get( 'mode' ) && NWP_Pismo_Settings::get( 'default_script' ) !== $script && $this->p->frontend ) ? $this->p->frontend : null;
			$this->link_keys = $this->is_live_search( $route, $request ) ? array( 'link', 'url' ) : ( $store ? array( 'link', 'permalink' ) : array( 'link' ) );
			$result          = $this->rest_walk( $result, '', $script, $html, $tr, $fe );
			// ACF fields exposed in the REST API ("acf" object): only text fields, by their field definitions.
			if ( function_exists( 'get_field_objects' ) ) {
				if ( isset( $result['acf'], $result['id'] ) ) {
					$result['acf'] = $this->acf_rest_values( (int) $result['id'], $result['acf'], $script, $html );
				} elseif ( isset( $result[0] ) && is_array( $result[0] ) && isset( $result[0]['acf'] ) ) {
					foreach ( $result as $i => $item ) {
						if ( is_array( $item ) && isset( $item['acf'], $item['id'] ) ) {
							$result[ $i ]['acf'] = $this->acf_rest_values( (int) $item['id'], $item['acf'], $script, $html );
						}
					}
				}
			}
			return $result;
		} catch ( \Throwable $e ) {
			NWP_Pismo::failed( $e );
			return $result;
		}
	}

	/**
	 * Live search of themes (Blocksy and others use the core search route while the visitor
	 * types): titles in the visitor's script and results that open in the same script.
	 *
	 * @param string          $route   REST route.
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	protected function is_live_search( $route, $request ) {
		$yes = ( '/wp/v2/search' === $route && 'GET' === $request->get_method() );
		/**
		 * Filters whether a REST request is a live search on the site.
		 *
		 * @param bool            $yes     Live search.
		 * @param string          $route   Route.
		 * @param WP_REST_Request $request Request.
		 */
		return (bool) apply_filters( 'nwp_pismo_rest_live_search', $yes, $route, $request );
	}

	/**
	 * Public form routes whose answers (thank-you and error messages) the visitor reads:
	 * Contact Form 7 sends its forms through the REST API.
	 *
	 * @param string $route REST route.
	 * @return bool
	 */
	protected static function is_form_route( $route ) {
		/**
		 * Filters the REST routes of forms whose answers follow the visitor's script.
		 *
		 * @param string[] $patterns Regular expressions.
		 */
		$patterns = (array) apply_filters( 'nwp_pismo_rest_form_routes', array( '~^/contact-form-7/v1/contact-forms/\d+/(feedback|refill)~' ) );
		foreach ( $patterns as $re ) {
			if ( is_string( $re ) && preg_match( $re, $route ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Walk response data.
	 *
	 * @param mixed                  $v      Value.
	 * @param string                 $key    Key of the value.
	 * @param string                 $script Script.
	 * @param NWP_Pismo_HTML           $html   HTML converter.
	 * @param NWP_Pismo_Transliterator $tr     Transliterator.
	 * @param object|null            $fe     Frontend (link prefixes) or null.
	 * @return mixed
	 */
	protected function rest_walk( $v, $key, $script, $html, $tr, $fe ) {
		if ( is_array( $v ) ) {
			$has_attribute = isset( $v['attribute'] ) || isset( $v['attr'] );
			foreach ( $v as $k => $item ) {
				if ( '_links' === $k ) {
					continue;
				}
				if ( 'value' === $k && $has_attribute && is_string( $item ) ) {
					$v[ $k ] = $tr->convert( $item, $script ); // Variation attribute value (Crvena, XL).
					continue;
				}
				$v[ $k ] = $this->rest_walk( $item, is_string( $k ) ? $k : $key, $script, $html, $tr, $fe );
			}
			return $v;
		}
		if ( ! is_string( $v ) || '' === $v ) {
			return $v;
		}
		if ( $fe && in_array( $key, $this->link_keys, true ) ) {
			return $fe->add_prefix( $v, $script );
		}
		if ( ! in_array( $key, self::REST_TEXT_KEYS, true ) || preg_match( '~^https?://~i', $v ) ) {
			return $v;
		}
		return ( false !== strpos( $v, '<' ) ) ? $html->convert( $v ) : $tr->convert( $v, $script );
	}

	/**
	 * ACF values of a REST response in the requested script: text, textarea and WYSIWYG fields
	 * (also inside groups); everything else (choices, links, numbers, IDs) stays as stored.
	 *
	 * @param int          $post_id Post ID.
	 * @param mixed        $acf     The "acf" object of the response.
	 * @param string       $script  Script.
	 * @param NWP_Pismo_HTML $html    HTML converter.
	 * @return mixed
	 */
	protected function acf_rest_values( $post_id, $acf, $script, $html ) {
		if ( ! is_array( $acf ) || ! $acf ) {
			return $acf;
		}
		$objects = get_field_objects( $post_id, false );
		if ( ! is_array( $objects ) ) {
			return $acf;
		}
		$types = array(
			'text'     => 1,
			'textarea' => 1,
			'wysiwyg'  => 1,
		);
		foreach ( $objects as $name => $field ) {
			if ( ! isset( $acf[ $name ] ) || empty( $field['type'] ) ) {
				continue;
			}
			if ( isset( $types[ $field['type'] ] ) && is_string( $acf[ $name ] ) ) {
				$acf[ $name ] = 'wysiwyg' === $field['type'] ? $html->convert( $acf[ $name ] ) : $this->p->text( $acf[ $name ], $script );
			} elseif ( 'group' === $field['type'] && is_array( $acf[ $name ] ) && ! empty( $field['sub_fields'] ) ) {
				foreach ( $field['sub_fields'] as $sub ) {
					if ( ! empty( $sub['type'] ) && isset( $types[ $sub['type'] ], $sub['name'], $acf[ $name ][ $sub['name'] ] ) && is_string( $acf[ $name ][ $sub['name'] ] ) ) {
						$acf[ $name ][ $sub['name'] ] = 'wysiwyg' === $sub['type'] ? $html->convert( $acf[ $name ][ $sub['name'] ] ) : $this->p->text( $acf[ $name ][ $sub['name'] ], $script );
					}
				}
			}
		}
		return $acf;
	}
}
