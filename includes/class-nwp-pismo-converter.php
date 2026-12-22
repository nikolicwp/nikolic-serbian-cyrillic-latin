<?php
/**
 * Converter for visitors: [nwp_pismo_konvertor] shortcode and "Cyrillic ↔ Latin converter" block.
 * Cyrillic → Latin runs in the browser; Latin → Cyrillic uses the plugin's dictionary on the server.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Converter.
 */
class NWP_Pismo_Converter {

	/** Longest text converted at once (characters). */
	const MAX_CHARS = 20000;

	/** Longest text in the slower "dj" mode. */
	const MAX_CHARS_DJ = 8000;

	/** Requests per minute per visitor. */
	const RATE = 60;

	/** Option set the first time the converter is shown on the site: only then its REST route answers. */
	const SHOWN = 'nwp_pismo_converter';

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
		add_shortcode( 'nwp_pismo_konvertor', array( $this, 'render' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'rest_api_init', array( $this, 'rest_routes' ) );
	}

	/**
	 * Block (server-side rendered), described in blocks/konvertor/block.json. Its style is
	 * registered here, so the editor (also in its frame) shows the converter as on the site.
	 */
	public function register_block() {
		wp_register_style( 'nwp-pismo-konvertor', NWP_Pismo::asset( 'css/converter.css' ), array(), NWP_PISMO_VERSION );
		register_block_type( NWP_PISMO_DIR . 'blocks/konvertor', array( 'render_callback' => array( $this, 'render_block' ) ) );
	}

	/**
	 * Block render.
	 *
	 * @param array $attrs Attributes.
	 * @return string
	 */
	public function render_block( $attrs ) {
		$wrapper = get_block_wrapper_attributes();
		return $this->render(
			array(
				'smer' => isset( $attrs['direction'] ) ? $attrs['direction'] : 'auto',
				'boja' => isset( $attrs['accent'] ) ? $attrs['accent'] : '',
			),
			$wrapper
		);
	}

	/**
	 * Shortcode [nwp_pismo_konvertor smer="auto|cir|lat"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function render( $atts = array(), $wrapper = '' ) {
		$atts   = shortcode_atts(
			array(
				'smer'   => 'auto',
				'boja'   => '',
				'primer' => '1',
			),
			(array) $atts,
			'nwp_pismo_konvertor'
		);
		$dir    = in_array( $atts['smer'], array( 'auto', 'cir', 'lat' ), true ) ? $atts['smer'] : 'auto';
		$accent = sanitize_hex_color( (string) $atts['boja'] );
		if ( ! $accent && preg_match( '/^var\(--[a-z0-9-]+\)$/i', (string) $atts['boja'] ) ) {
			$accent = (string) $atts['boja']; // Theme palette color from the block editor.
		}

		// Wrapper: block supports (colors, font size, spacing, border) + our class.
		$class = 'nwp-pismo-konvertor';
		$style = $accent ? '--nwp-pismo-k-color:' . $accent . ';' : '';
		if ( $wrapper && preg_match( '/\bclass="([^"]*)"/', $wrapper, $cm ) ) {
			$class .= ' ' . $cm[1];
		}
		if ( $wrapper && preg_match( '/\bstyle="([^"]*)"/', $wrapper, $sm ) ) {
			$style .= $sm[1];
		}

		if ( ! NWP_Pismo::flag( self::SHOWN ) ) {
			update_option( self::SHOWN, 1, true );
		}
		wp_enqueue_style( 'nwp-pismo-konvertor' );
		wp_enqueue_script( 'nwp-pismo-konvertor', NWP_Pismo::asset( 'js/converter.js' ), array(), NWP_PISMO_VERSION, true );
		wp_add_inline_script(
			'nwp-pismo-konvertor',
			'window.nwpPismoKonvertor = ' . wp_json_encode(
				array(
					'url'     => esc_url_raw( rest_url( NWP_Pismo::REST_NS . '/tool' ) ),
					'max'     => self::MAX_CHARS,
					'maxDj'   => self::MAX_CHARS_DJ,
					'i18n'    => array(
						'toCir'    => __( 'Latin → Cyrillic', 'nikolic-serbian-cyrillic-latin' ),
						'toLat'    => __( 'Cyrillic → Latin', 'nikolic-serbian-cyrillic-latin' ),
						'copied'   => __( 'Copied.', 'nikolic-serbian-cyrillic-latin' ),
						'tooLong'  => __( 'The text is too long. Maximum number of characters:', 'nikolic-serbian-cyrillic-latin' ),
						'error'    => __( 'Conversion failed. Please try again.', 'nikolic-serbian-cyrillic-latin' ),
						'busy'     => __( 'Too many requests. Please wait a minute.', 'nikolic-serbian-cyrillic-latin' ),
						'chars'    => __( 'characters', 'nikolic-serbian-cyrillic-latin' ),
						'words'    => __( 'words', 'nikolic-serbian-cyrillic-latin' ),
						'detected' => __( 'Detected:', 'nikolic-serbian-cyrillic-latin' ),
						'kept'     => __( 'Stayed in Latin:', 'nikolic-serbian-cyrillic-latin' ),
						'reasons'  => array(
							'app'       => __( 'brand or app', 'nikolic-serbian-cyrillic-latin' ),
							'ignore'    => __( 'brand or app', 'nikolic-serbian-cyrillic-latin' ),
							'english'   => __( 'English word', 'nikolic-serbian-cyrillic-latin' ),
							'foreign'   => __( 'foreign letters or code', 'nikolic-serbian-cyrillic-latin' ),
							'camel'     => __( 'brand name', 'nikolic-serbian-cyrillic-latin' ),
							'roman'     => __( 'Roman numeral', 'nikolic-serbian-cyrillic-latin' ),
							'lorem'     => __( 'placeholder text', 'nikolic-serbian-cyrillic-latin' ),
							'exception' => __( 'exception', 'nikolic-serbian-cyrillic-latin' ),
							'protected' => __( 'link, email or code', 'nikolic-serbian-cyrillic-latin' ),
							'phrase'    => __( 'name or English phrase', 'nikolic-serbian-cyrillic-latin' ),
						),
					),
					'samples' => self::samples(),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);

		$id = 'nwp-pismo-k-' . wp_unique_id();
		// The theme's button classes.
		$btn      = ' wp-element-button button';
		$ex_plain = self::examples(
			array(
				'zivot' => 'живот',
				'sta'   => 'шта',
			)
		);
		$ex_dict  = self::examples(
			array(
				'nadživeti' => 'надживети',
				'injekcija' => 'инјекција',
			)
		);
		ob_start();
		?>
		<div class="<?php echo esc_attr( $class ); ?>"<?php echo $style ? ' style="' . esc_attr( $style ) . '"' : ''; ?> data-direction="<?php echo esc_attr( $dir ); ?>" id="<?php echo esc_attr( $id ); ?>">
			<div class="nwp-pismo-k-body">
			<div class="nwp-pismo-k-bar" role="group" aria-label="<?php esc_attr_e( 'Direction', 'nikolic-serbian-cyrillic-latin' ); ?>">
				<button type="button" class="nwp-pismo-k-dir" data-dir="auto" aria-pressed="<?php echo 'auto' === $dir ? 'true' : 'false'; ?>"><?php esc_html_e( 'Automatic', 'nikolic-serbian-cyrillic-latin' ); ?></button>
				<button type="button" class="nwp-pismo-k-dir" data-dir="cir" aria-pressed="<?php echo 'cir' === $dir ? 'true' : 'false'; ?>"><?php esc_html_e( 'Latin → Cyrillic', 'nikolic-serbian-cyrillic-latin' ); ?></button>
				<button type="button" class="nwp-pismo-k-dir" data-dir="lat" aria-pressed="<?php echo 'lat' === $dir ? 'true' : 'false'; ?>"><?php esc_html_e( 'Cyrillic → Latin', 'nikolic-serbian-cyrillic-latin' ); ?></button>
			</div>
			<?php if ( '0' !== (string) $atts['primer'] && 'ne' !== $atts['primer'] ) : ?>
				<button type="button" class="nwp-pismo-k-sample nwp-pismo-k-link"><?php esc_html_e( 'Try an example', 'nikolic-serbian-cyrillic-latin' ); ?></button>
			<?php endif; ?>
			<div class="nwp-pismo-k-panes">
				<div class="nwp-pismo-k-pane">
					<label for="<?php echo esc_attr( $id ); ?>-in"><?php esc_html_e( 'Your text', 'nikolic-serbian-cyrillic-latin' ); ?></label>
					<textarea id="<?php echo esc_attr( $id ); ?>-in" class="nwp-pismo-k-in" rows="10" maxlength="<?php echo (int) self::MAX_CHARS; ?>" spellcheck="false" data-nwp-pismo-skip placeholder="<?php esc_attr_e( 'Type or paste text in Latin or Cyrillic…', 'nikolic-serbian-cyrillic-latin' ); ?>"></textarea>
					<div class="nwp-pismo-k-meta"><span class="nwp-pismo-k-count">0</span><span class="nwp-pismo-k-detected"></span></div>
				</div>
				<div class="nwp-pismo-k-pane nwp-pismo-k-pane-out">
					<label for="<?php echo esc_attr( $id ); ?>-out"><?php esc_html_e( 'Result', 'nikolic-serbian-cyrillic-latin' ); ?></label>
					<textarea id="<?php echo esc_attr( $id ); ?>-out" class="nwp-pismo-k-out" rows="10" readonly data-nwp-pismo-skip></textarea>
					<div class="nwp-pismo-k-actions">
						<button type="button" class="nwp-pismo-k-copy <?php echo esc_attr( $btn ); ?>"><?php esc_html_e( 'Copy', 'nikolic-serbian-cyrillic-latin' ); ?></button>
						<button type="button" class="nwp-pismo-k-swap nwp-pismo-k-secondary <?php echo esc_attr( $btn ); ?>"><?php esc_html_e( 'Swap', 'nikolic-serbian-cyrillic-latin' ); ?></button>
						<button type="button" class="nwp-pismo-k-download nwp-pismo-k-secondary <?php echo esc_attr( $btn ); ?>"><?php esc_html_e( 'Download .txt', 'nikolic-serbian-cyrillic-latin' ); ?></button>
						<button type="button" class="nwp-pismo-k-clear nwp-pismo-k-secondary <?php echo esc_attr( $btn ); ?>"><?php esc_html_e( 'Clear', 'nikolic-serbian-cyrillic-latin' ); ?></button>
					</div>
				</div>
			</div>
			<div class="nwp-pismo-k-kept" hidden><span class="nwp-pismo-k-kept-label"></span> <span class="nwp-pismo-k-kept-list"></span></div>
			<label class="nwp-pismo-k-opt"><input type="checkbox" class="nwp-pismo-k-dj"> <span><?php esc_html_e( 'Latin text is written without diacritics', 'nikolic-serbian-cyrillic-latin' ); ?> (<?php echo $ex_plain; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in examples(). ?>)</span></label>
			<p class="nwp-pismo-k-status" role="status" aria-live="polite"></p>
			<p class="nwp-pismo-k-note"><?php esc_html_e( 'Uses a Serbian dictionary:', 'nikolic-serbian-cyrillic-latin' ); ?> <?php echo $ex_dict; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in examples(). ?>. <?php esc_html_e( 'English words, brands, links and email addresses stay in Latin.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Sample texts for "Try an example": tricky cases the dictionary solves.
	 *
	 * @return string[]
	 */
	protected static function samples() {
		return array(
			"Kupio sam Nike patike i novi Toyota Corolla auto u Nišu, a brat vozi Škoda Octavia. Pratite naš Instagram profil i pišite nam na Viber!\nInjekcija je data u Konjicu; Tanjug je javio da je nadživeo sve. Gledali smo seriju Game of Thrones na Netflix platformi i slušali bend Rolling Stones.\nReal Madrid i Barcelona igraju El Clasico, a Nikola Jokić igra za Denver Nuggets. Kontakt: info@primer.rs, www.primer.rs, +381 11 123 456.",
			"Dobrodošli u našu prodavnicu! Besplatna dostava za porudžbine preko 5.000 RSD. Radno vreme: pon–pet 9–17h, subotom do 14h.\nNovi iPhone 16 Pro i Samsung Galaxy S24 su u prodaji. Plaćanje karticama Visa i Mastercard ili preko PayPal servisa. Pišite nam na WhatsApp.",
			"Zivim u Cacku, a radim u Nisu i Subotici. Djordje Petrovic iz Kragujevca i Snezana Djuric iz Zrenjanina su se vencali u Vrnjackoj Banji.\nCestitam, zelim vam srecu! Sta kazes, idemo li na Zlatibor ili na Fruska goru? Ulica Kneza Milosa, Bulevar oslobodjenja.",
		);
	}

	/**
	 * Examples "latin → ћирилица" that are never transliterated by the page itself.
	 *
	 * @param array $pairs Latin => Cyrillic.
	 * @return string HTML.
	 */
	protected static function examples( $pairs ) {
		$out = array();
		foreach ( $pairs as $lat => $cyr ) {
			$out[] = '<span class="nwp-pismo-skip" lang="sr-Latn">' . esc_html( $lat ) . '</span> → <span class="nwp-pismo-skip" lang="sr-Cyrl">' . esc_html( $cyr ) . '</span>';
		}
		return implode( ', ', $out );
	}

	/**
	 * REST route (public, rate-limited).
	 */
	public function rest_routes() {
		// A site that never shows the converter has no public conversion address.
		if ( ! NWP_Pismo::flag( self::SHOWN ) ) {
			return;
		}
		NWP_Pismo::rest_route(
			'/tool',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( $this, 'rest_tool' ),
				'args'                => array(
					'text' => array(
						'type'     => 'string',
						'required' => true,
					),
					'to'   => array(
						'type'    => 'string',
						'enum'    => array( 'cir', 'lat' ),
						'default' => 'cir',
					),
					'dj'   => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);
	}

	/**
	 * Convert a visitor's text.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public function rest_tool( $req ) {
		if ( ! NWP_Pismo_Rate::allow( 'tool', self::RATE ) ) {
			return new WP_Error( 'nwp_pismo_rate', 'Too many requests.', array( 'status' => 429 ) );
		}

		$text = (string) $req['text'];
		$len  = mb_strlen( $text );
		if ( $len > self::MAX_CHARS || ( $req['dj'] && $len > self::MAX_CHARS_DJ ) ) {
			return new WP_Error( 'nwp_pismo_too_long', 'Text is too long.', array( 'status' => 413 ) );
		}
		// Characters per minute: the "dj" mode costs several times more, so it is charged as such.
		if ( ! NWP_Pismo_Rate::charge( 'tool', $req['dj'] ? 4 * $len : $len, 4 * self::MAX_CHARS ) ) {
			return new WP_Error( 'nwp_pismo_rate', 'Too many requests.', array( 'status' => 429 ) );
		}
		if ( 'lat' === $req['to'] ) {
			return array( 'text' => NWP_Pismo_Transliterator::to_latin( $text ) );
		}
		$tr = $this->p->transliterator();
		if ( $req['dj'] ) {
			$tr = new NWP_Pismo_Transliterator(
				array(
					'dj_mode'    => true,
					'exceptions' => NWP_Pismo_Transliterator::parse_exceptions( NWP_Pismo_Settings::lists()['exceptions'] ),
					'ignore'     => NWP_Pismo_Transliterator::parse_list( NWP_Pismo_Settings::lists()['ignore_words'] ),
				)
			);
		}
		$out  = $tr->to_cyrillic( $text );
		$kept = array();
		// Runs of Latin words in the result (a brand, an English phrase, a link): shown to the visitor with the reason.
		if ( preg_match_all( '/[A-Za-zČĆŽŠĐčćžšđ@][\w\'’.:\/@+\-]*(?: +[A-Za-zČĆŽŠĐčćžšđ][\w\'’.\-]*)*/u', $out, $m ) ) {
			foreach ( array_unique( $m[0] ) as $w ) {
				if ( count( $kept ) >= 40 ) {
					break;
				}
				$w = trim( $w, ".,;:\'’ " );
				if ( '' === $w || isset( $kept[ $w ] ) || ! preg_match( '/\p{L}/u', $w ) ) {
					continue;
				}
				if ( preg_match( '~^(https?://|www\.)|@|^\+?\d~i', $w ) ) {
					$kept[ $w ] = 'protected';
					continue;
				}
				if ( false !== strpos( $w, ' ' ) ) {
					$kept[ $w ] = 'phrase';
					continue;
				}
				list( , $why ) = $tr->explain( $w );
				$kept[ $w ]    = $why;
			}
		}
		return array(
			'text' => $out,
			'kept' => $kept,
		);
	}
}
