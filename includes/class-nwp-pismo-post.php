<?php
/**
 * Per-post options: "do not transliterate this page" and hand-written title, excerpt and meta
 * description for each script (SEO-critical pages where the automatic text is not good enough).
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta box and front-end overrides.
 */
class NWP_Pismo_Post {

	const SKIP   = '_nwp_pismo_skip';
	const FIELDS = array( 'title', 'excerpt', 'desc' );

	/**
	 * Plugin.
	 *
	 * @var NWP_Pismo
	 */
	protected $p;

	/**
	 * Replacements for this request: original text => text the visitor sees.
	 *
	 * @var array
	 */
	protected $map = array();

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;
		add_action( 'add_meta_boxes', array( $this, 'meta_box' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
		if ( NWP_Pismo::is_frontend_request() ) {
			add_action( 'wp', array( $this, 'prepare' ) );
		}
	}

	/**
	 * Post types with the box: every public one (products included).
	 *
	 * @return string[]
	 */
	public static function post_types() {
		$types = get_post_types( array( 'public' => true ), 'names' );
		unset( $types['attachment'] );
		/**
		 * Filters the post types that get the "Cyrillic and Latin" box.
		 *
		 * @param string[] $types Post types.
		 */
		return array_values( apply_filters( 'nwp_pismo_post_box_types', $types ) );
	}

	/**
	 * Meta key of a field for a script.
	 *
	 * @param string $field  title|excerpt|desc.
	 * @param string $script lat|cir.
	 * @return string
	 */
	public static function key( $field, $script ) {
		return '_nwp_pismo_' . $field . '_' . $script;
	}

	/**
	 * Register the box.
	 */
	public function meta_box() {
		foreach ( self::post_types() as $type ) {
			add_meta_box( 'nwp-pismo-post', __( 'Cyrillic and Latin', 'nikolic-serbian-cyrillic-latin' ), array( $this, 'render_box' ), $type, 'side', 'default' );
		}
	}

	/**
	 * The box.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render_box( $post ) {
		wp_nonce_field( 'nwp_pismo_post_' . $post->ID, 'nwp_pismo_post_nonce' );
		$skip     = (bool) get_post_meta( $post->ID, self::SKIP, true );
		$labels   = array(
			'title'   => __( 'Title', 'nikolic-serbian-cyrillic-latin' ),
			'excerpt' => __( 'Excerpt', 'nikolic-serbian-cyrillic-latin' ),
			'desc'    => __( 'Meta description', 'nikolic-serbian-cyrillic-latin' ),
		);
		$versions = array(
			'cir' => __( 'Cyrillic version', 'nikolic-serbian-cyrillic-latin' ),
			'lat' => __( 'Latin version', 'nikolic-serbian-cyrillic-latin' ),
		);
		?>
		<p><label><input type="checkbox" name="nwp_pismo_skip" value="1" <?php checked( $skip ); ?>> <?php esc_html_e( 'Do not transliterate this page', 'nikolic-serbian-cyrillic-latin' ); ?></label></p>
		<p class="description"><?php esc_html_e( 'The page is shown as written on both versions of the site (e.g. a page in another language, a legal text, a page with lots of code).', 'nikolic-serbian-cyrillic-latin' ); ?></p>
		<hr>
		<p class="description"><?php esc_html_e( 'Your own text instead of the automatic transliteration, for the version of the site in that script. Leave empty to keep the automatic text.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
		<?php foreach ( $versions as $script => $heading ) : ?>
			<p><strong><?php echo esc_html( $heading ); ?></strong></p>
			<?php foreach ( self::FIELDS as $field ) : ?>
				<?php $id = 'nwp-pismo-' . $field . '-' . $script; ?>
				<p>
					<label for="<?php echo esc_attr( $id ); ?>" class="screen-reader-text"><?php echo esc_html( $labels[ $field ] . ' (' . $heading . ')' ); ?></label>
					<?php if ( 'title' === $field ) : ?>
						<input type="text" id="<?php echo esc_attr( $id ); ?>" name="nwp_pismo_over[<?php echo esc_attr( $field ); ?>][<?php echo esc_attr( $script ); ?>]" value="<?php echo esc_attr( get_post_meta( $post->ID, self::key( $field, $script ), true ) ); ?>" class="widefat nwp-pismo-skip notranslate" placeholder="<?php echo esc_attr( $labels[ $field ] ); ?>" translate="no">
					<?php else : ?>
						<textarea id="<?php echo esc_attr( $id ); ?>" name="nwp_pismo_over[<?php echo esc_attr( $field ); ?>][<?php echo esc_attr( $script ); ?>]" rows="2" class="widefat nwp-pismo-skip notranslate" placeholder="<?php echo esc_attr( $labels[ $field ] ); ?>" translate="no"><?php echo esc_textarea( get_post_meta( $post->ID, self::key( $field, $script ), true ) ); ?></textarea>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>
		<?php endforeach; ?>
		<p class="description"><?php esc_html_e( 'On that page the title replaces the automatic one (page title, heading, Open Graph); the excerpt only when the post has a hand-written excerpt; the meta description with Yoast SEO, Rank Math, SEOPress or AIOSEO.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
		<?php
	}

	/**
	 * Save.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['nwp_pismo_post_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nwp_pismo_post_nonce'] ) ), 'nwp_pismo_post_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! empty( $_POST['nwp_pismo_skip'] ) ) {
			update_post_meta( $post_id, self::SKIP, 1 );
		} else {
			delete_post_meta( $post_id, self::SKIP );
		}
		$over = isset( $_POST['nwp_pismo_over'] ) && is_array( $_POST['nwp_pismo_over'] ) ? map_deep( wp_unslash( $_POST['nwp_pismo_over'] ), 'sanitize_textarea_field' ) : array();
		foreach ( self::FIELDS as $field ) {
			foreach ( array( 'cir', 'lat' ) as $script ) {
				$v = isset( $over[ $field ][ $script ] ) && is_scalar( $over[ $field ][ $script ] ) ? (string) $over[ $field ][ $script ] : '';
				$v = 'title' === $field ? sanitize_text_field( $v ) : sanitize_textarea_field( $v );
				if ( '' === trim( $v ) ) {
					delete_post_meta( $post_id, self::key( $field, $script ) );
				} else {
					update_post_meta( $post_id, self::key( $field, $script ), trim( $v ) );
				}
			}
		}
	}

	/* ------------------------------------------------------------------
	 * Front end
	 * ------------------------------------------------------------------ */

	/**
	 * Singular page: skip, or collect the replacements for the current script.
	 */
	public function prepare() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		if ( get_post_meta( $post->ID, self::SKIP, true ) ) {
			add_filter( 'nwp_pismo_should_convert', '__return_false', 20 );
			return;
		}
		$script = $this->p->script;
		$title  = (string) get_post_meta( $post->ID, self::key( 'title', $script ), true );
		if ( '' !== $title && '' !== $post->post_title ) {
			$this->add( $post->post_title, $title );
		}
		$excerpt = (string) get_post_meta( $post->ID, self::key( 'excerpt', $script ), true );
		if ( '' !== $excerpt && '' !== trim( $post->post_excerpt ) ) {
			$this->add( trim( $post->post_excerpt ), $excerpt );
		}
		$desc = (string) get_post_meta( $post->ID, self::key( 'desc', $script ), true );
		if ( '' !== $desc ) {
			$capture = function ( $value ) use ( $desc ) {
				if ( is_string( $value ) && '' !== trim( $value ) ) {
					$this->add( trim( $value ), $desc );
				}
				return $value;
			};
			foreach ( array( 'wpseo_metadesc', 'wpseo_opengraph_desc', 'wpseo_twitter_description', 'rank_math/frontend/description', 'rank_math/opengraph/facebook/og_description', 'seopress_titles_desc', 'aioseo_description' ) as $hook ) {
				add_filter( $hook, $capture, 999 );
			}
		}
		if ( $this->map ) {
			$this->p->overrides = $this->map;
		}
	}

	/**
	 * Remember a replacement. The page is HTML source, and the text may stand in a text node or in an
	 * attribute (meta description, Open Graph, image alt), so the text to show is always stored escaped
	 * for HTML. The original is looked for as stored and as it appears escaped.
	 *
	 * @param string $original Text as stored.
	 * @param string $custom   Text to show.
	 */
	protected function add( $original, $custom ) {
		$safe                   = esc_html( $custom );
		$this->map[ $original ] = $safe;
		$escaped                = esc_html( $original );
		if ( $escaped !== $original ) {
			$this->map[ $escaped ] = $safe;
		}
		$this->p->overrides = $this->map;
	}
}
