<?php
/**
 * Images and files per script: an image or a file (PDF, document …) in the
 * Media Library can be marked as the Cyrillic or the Latin version and paired
 * with its counterpart (a banner with text, a product image with a label, a
 * price list in PDF …). On the other version of the site the counterpart is
 * shown instead – as the featured image, in the WooCommerce gallery, in the
 * content, as the sharing image, as a CSS background, as a link or an embedded
 * file – wherever the original appears.
 *
 * A pair works only when the script of each item is chosen by hand; the only
 * thing filled in automatically is the obvious one (one item Cyrillic → its
 * partner Latin). Items without a mark are shown in both scripts; pages in
 * other languages (WPML, Polylang, TranslatePress …) are never touched.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

class NWP_Pismo_Media {

	const META_SCRIPT  = '_nwp_pismo_script';
	const META_PAIR    = '_nwp_pismo_pair';
	const META_MISSING = '_nwp_pismo_missing';
	const OPTION       = 'nwp_pismo_media_map';

	/** @var NWP_Pismo */
	protected $p;

	/** Marked images and files: id => [ script, pair, missing ] (loaded once). */
	protected static $map = null;

	/** Swaps for the current script: original id => counterpart id (0 = hide). */
	protected $swap = null;

	/** URL replacements for the page HTML. */
	protected $urls = null;

	/**
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin;
		if ( ! NWP_Pismo_Settings::get( 'media_versions' ) ) {
			return;
		}
		// Media Library fields.
		add_filter( 'attachment_fields_to_edit', array( $this, 'fields' ), 20, 2 );
		add_filter( 'attachment_fields_to_save', array( $this, 'save' ), 20, 2 );
		add_action( 'delete_attachment', array( $this, 'deleted' ) );
		add_action( 'wp_enqueue_media', array( $this, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'edit_screen' ) );

		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		// Frontend (and the Store API / AJAX answers that follow the visitor's script).
		add_filter( 'post_thumbnail_id', array( $this, 'thumbnail_id' ), 20, 2 );
		add_filter( 'woocommerce_product_get_image_id', array( $this, 'image_id' ), 20 );
		add_filter( 'woocommerce_product_variation_get_image_id', array( $this, 'image_id' ), 20 );
		add_filter( 'woocommerce_product_get_gallery_image_ids', array( $this, 'gallery_ids' ), 20 );
		add_filter( 'nwp_pismo_page_html', array( $this, 'page_html' ), 5, 2 );
	}

	/* ------------------------------------------------------------------
	 * Data
	 * ------------------------------------------------------------------ */

	/**
	 * Marked images.
	 *
	 * @return array id => [ script, pair, missing ].
	 */
	public static function map() {
		if ( null === self::$map ) {
			$saved     = get_option( self::OPTION, null );
			self::$map = is_array( $saved ) ? $saved : self::rebuild();
		}
		return self::$map;
	}

	/**
	 * Rebuilds the map from attachment meta.
	 *
	 * @return array
	 */
	public static function rebuild() {
		global $wpdb;
		// Attachments only: WooCommerce orders carry the same _nwp_pismo_script key (the script of the order).
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id, m.meta_key, m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'attachment' WHERE m.meta_key IN (%s, %s, %s)", self::META_SCRIPT, self::META_PAIR, self::META_MISSING ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$map  = array();
		foreach ( (array) $rows as $r ) {
			$id = (int) $r->post_id;
			if ( ! isset( $map[ $id ] ) ) {
				$map[ $id ] = array( '', 0, 'show' );
			}
			if ( self::META_SCRIPT === $r->meta_key ) {
				$map[ $id ][0] = in_array( $r->meta_value, array( 'cir', 'lat' ), true ) ? $r->meta_value : '';
			} elseif ( self::META_PAIR === $r->meta_key ) {
				$map[ $id ][1] = (int) $r->meta_value;
			} else {
				$map[ $id ][2] = ( 'hide' === $r->meta_value ) ? 'hide' : 'show';
			}
		}
		// One item of a pair has a script, the other none: the other is the opposite one
		// (there is no other possibility). Nothing is guessed – a pair where neither item
		// has a script does nothing and is listed on the dashboard until it is chosen.
		foreach ( $map as $id => $m ) {
			if ( '' !== $m[0] || ! $m[1] ) {
				continue;
			}
			$partner = isset( $map[ $m[1] ] ) ? $map[ $m[1] ][0] : (string) get_post_meta( $m[1], self::META_SCRIPT, true );
			if ( 'cir' === $partner || 'lat' === $partner ) {
				$map[ $id ][0] = 'lat' === $partner ? 'cir' : 'lat';
				update_post_meta( $id, self::META_SCRIPT, $map[ $id ][0] ); // The fields show it from now on.
			}
		}
		foreach ( $map as $id => $m ) {
			if ( '' === $m[0] && ! $m[1] ) {
				unset( $map[ $id ] ); // Nothing to do for this image.
			}
		}
		update_option( self::OPTION, $map, true );
		self::$map = $map;
		return $map;
	}

	/**
	 * Paired items without a chosen script (the pair does nothing yet).
	 *
	 * @return int[] Attachment ids (one per pair).
	 */
	public static function unscripted() {
		$out = array();
		foreach ( self::map() as $id => $m ) {
			if ( '' === $m[0] && $m[1] && ! in_array( (int) $m[1], $out, true ) && 'attachment' === get_post_type( $id ) ) {
				$out[] = (int) $id;
			}
		}
		return $out;
	}

	/**
	 * Kind of an attachment for pairing: 'image' for every image, otherwise its file
	 * type (application/pdf …) – a pair is always of the same kind.
	 *
	 * @param int|WP_Post $post Attachment.
	 * @return string
	 */
	public static function kind( $post ) {
		$post = get_post( $post );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return '';
		}
		return wp_attachment_is_image( $post ) ? 'image' : (string) get_post_mime_type( $post );
	}

	/**
	 * Counterpart of an image for the current script: the id of the image to show,
	 * 0 to hide it, or null when the image is shown as it is.
	 *
	 * @param int $id Attachment id.
	 * @return int|null
	 */
	public function swap_id( $id ) {
		$id = (int) $id;
		if ( $this->p->ignored || ! NWP_Pismo_Multilingual::is_serbian() ) {
			return null;
		}
		// The table is built on the first call – also from url_map() (id 0), so the
		// addresses are swapped on pages where no featured image was asked for by id
		// (post lists of page builders, images written into the content).
		if ( null === $this->swap ) {
			$this->swap = array();
			$script     = $this->p->script;
			foreach ( self::map() as $aid => $m ) {
				if ( '' === $m[0] || $m[0] === $script ) {
					continue; // For both scripts, or for this one.
				}
				if ( $m[1] > 0 && 'attachment' === get_post_type( $m[1] ) ) {
					$this->swap[ $aid ] = (int) $m[1];
				} elseif ( 'hide' === $m[2] ) {
					$this->swap[ $aid ] = 0;
				}
			}
		}
		return ( $id > 0 && isset( $this->swap[ $id ] ) ) ? $this->swap[ $id ] : null;
	}

	/* ------------------------------------------------------------------
	 * Frontend
	 * ------------------------------------------------------------------ */

	/**
	 * Featured image.
	 *
	 * @param int|false $id   Thumbnail id.
	 * @param mixed     $post Post.
	 * @return int|false
	 */
	public function thumbnail_id( $id, $post = null ) {
		$to = $this->swap_id( $id );
		if ( null === $to ) {
			return $id;
		}
		return $to > 0 ? $to : false;
	}

	/**
	 * WooCommerce product / variation image.
	 *
	 * @param mixed $id Image id.
	 * @return mixed
	 */
	public function image_id( $id ) {
		$to = $this->swap_id( $id );
		if ( null === $to ) {
			return $id;
		}
		return $to > 0 ? $to : '';
	}

	/**
	 * WooCommerce product gallery.
	 *
	 * @param mixed $ids Image ids.
	 * @return mixed
	 */
	public function gallery_ids( $ids ) {
		if ( ! is_array( $ids ) ) {
			return $ids;
		}
		$out = array();
		foreach ( $ids as $id ) {
			$to = $this->swap_id( $id );
			if ( null === $to ) {
				$out[] = $id;
			} elseif ( $to > 0 ) {
				$out[] = $to;
			}
		}
		return $out;
	}

	/**
	 * Every other place the image appears (content, blocks, page builders, CSS
	 * backgrounds, sharing image, galleries, sliders): its addresses are replaced
	 * by the counterpart's, size by size.
	 *
	 * @param string $html   Page HTML.
	 * @param string $script Script.
	 * @return string
	 */
	public function page_html( $html, $script ) {
		if ( ! is_string( $html ) || '' === $html ) {
			return $html;
		}
		$urls = $this->url_map();
		if ( ! $urls ) {
			return $html;
		}
		if ( $urls['hide'] ) {
			$alt = implode(
				'|',
				array_map(
					static function ( $u ) {
						return preg_quote( $u, '~' );
					},
					$urls['hide']
				)
			);
			// <img> (and a link around it) whose address is a hidden image.
			$html = (string) preg_replace( '~(?:<a\b[^>]*>\s*)?<img\b[^>]*\bsrc\s*=\s*["\'][^"\'\s]*?(?:' . $alt . ')(?:-\d+x\d+)?\.[a-z]{3,4}(?:\?[^"\']*)?["\'][^>]*>(?:\s*</a>)?~i', '', $html );
		}
		return $urls['map'] ? strtr( $html, $urls['map'] ) : $html;
	}

	/**
	 * URL replacements for the current script.
	 *
	 * @return array|null { map: old url => new url, hide: url stems }
	 */
	protected function url_map() {
		if ( null !== $this->urls ) {
			return $this->urls;
		}
		$this->urls = array(
			'map'  => array(),
			'hide' => array(),
		);
		$this->swap_id( 0 ); // Build the swap table.
		if ( ! $this->swap ) {
			return $this->urls;
		}
		foreach ( $this->swap as $from => $to ) {
			$from_urls = self::size_urls( $from );
			if ( ! $from_urls ) {
				continue;
			}
			if ( 0 === $to ) {
				$this->urls['hide'][] = preg_replace( '~\.[a-z]{3,4}$~i', '', self::url_path( $from_urls['full'] ) );
				continue;
			}
			$to_urls = self::size_urls( $to );
			if ( ! $to_urls ) {
				continue;
			}
			foreach ( $from_urls as $size => $url ) {
				$new = isset( $to_urls[ $size ] ) ? $to_urls[ $size ] : $to_urls['full'];
				// The path only (/wp-content/uploads/…): the same file behind another host –
				// www or not, a CDN, Jetpack's image CDN (i0.wp.com/site/…) – is swapped too.
				$url                       = self::url_path( $url );
				$new                       = self::url_path( $new );
				$this->urls['map'][ $url ] = $new;
				$this->urls['map'][ str_replace( '/', '\/', $url ) ] = str_replace( '/', '\/', $new ); // JSON.
				$this->urls['map'][ rawurlencode( $url ) ]           = rawurlencode( $new ); // Encoded (wcSettings).
			}
		}
		// Longest first, so "…-300x300.jpg" is replaced before "…jpg".
		uksort(
			$this->urls['map'],
			static function ( $a, $b ) {
				$by_length = strlen( $b ) - strlen( $a );
				return $by_length ? $by_length : strcmp( $a, $b );
			}
		);
		return $this->urls;
	}

	/**
	 * Path of an upload URL (without scheme and host).
	 *
	 * @param string $url URL.
	 * @return string
	 */
	protected static function url_path( $url ) {
		$path = wp_parse_url( $url, PHP_URL_PATH );
		return ( is_string( $path ) && strlen( $path ) > 8 ) ? $path : $url;
	}

	/**
	 * Addresses of an image in every size: size name => url ('full' included). For a
	 * file 'full' is the file itself, plus its preview images when WordPress made them (PDF).
	 *
	 * @param int $id Attachment id.
	 * @return array
	 */
	protected static function size_urls( $id ) {
		$full = wp_get_attachment_url( $id );
		if ( ! $full ) {
			return array();
		}
		$out  = array( 'full' => $full );
		$meta = wp_get_attachment_metadata( $id );
		if ( is_array( $meta ) && ! empty( $meta['sizes'] ) ) {
			$dir = trailingslashit( dirname( $full ) );
			foreach ( $meta['sizes'] as $size => $s ) {
				if ( ! empty( $s['file'] ) ) {
					// A PDF's preview has a size called 'full' too: the file itself stays 'full'.
					$out[ 'full' === $size ? 'preview-full' : $size ] = $dir . $s['file'];
				}
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------
	 * Media Library
	 * ------------------------------------------------------------------ */

	/**
	 * The attachment edit screen has no media modal of its own: load it for the picker.
	 *
	 * @param string $hook Screen.
	 */
	public function edit_screen( $hook ) {
		if ( 'post.php' !== $hook ) {
			return;
		}
		$post = get_post();
		if ( $post && 'attachment' === $post->post_type && ! did_action( 'wp_enqueue_media' ) ) {
			wp_enqueue_media( array( 'post' => $post ) );
		}
	}

	/**
	 * Picker script in the media modal.
	 */
	public function assets() {
		wp_enqueue_script( 'nwp-pismo-media', NWP_Pismo::asset( 'js/media.js' ), array( 'media-views', 'wp-i18n' ), NWP_PISMO_VERSION, true );
		wp_set_script_translations( 'nwp-pismo-media', 'nikolic-serbian-cyrillic-latin' );
	}

	/**
	 * Fields on the attachment screen and in the media modal.
	 *
	 * @param array   $fields Fields.
	 * @param WP_Post $post   Attachment.
	 * @return array
	 */
	public function fields( $fields, $post ) {
		$kind = self::kind( $post );
		if ( '' === $kind ) {
			return $fields;
		}
		$image   = 'image' === $kind;
		$script  = (string) get_post_meta( $post->ID, self::META_SCRIPT, true );
		$pair    = (int) get_post_meta( $post->ID, self::META_PAIR, true );
		$missing = (string) get_post_meta( $post->ID, self::META_MISSING, true );
		$name    = 'attachments[' . $post->ID . ']';
		$warn    = $pair && '' === $script;

		$html                       = '<select name="' . esc_attr( $name ) . '[nwp_pismo_script]" class="nwp-pismo-media-script"' . ( $warn ? ' aria-invalid="true"' : '' ) . '>';
		$html                      .= '<option value=""' . selected( $script, '', false ) . '>' . esc_html__( 'Both scripts (as it is)', 'nikolic-serbian-cyrillic-latin' ) . '</option>';
		$html                      .= '<option value="cir"' . selected( $script, 'cir', false ) . '>' . esc_html__( 'Cyrillic version', 'nikolic-serbian-cyrillic-latin' ) . '</option>';
		$html                      .= '<option value="lat"' . selected( $script, 'lat', false ) . '>' . esc_html__( 'Latin version', 'nikolic-serbian-cyrillic-latin' ) . '</option>';
		$html                      .= '</select>';
		$html                      .= '<div class="notice notice-error inline nwp-pismo-media-warn"' . ( $warn ? '' : ' hidden' ) . '><p>' . esc_html__( 'The pair does not work until you choose the script of this item: "Cyrillic version" or "Latin version".', 'nikolic-serbian-cyrillic-latin' ) . '</p></div>';
		$fields['nwp_pismo_script'] = array(
			'label' => __( 'Script', 'nikolic-serbian-cyrillic-latin' ),
			'input' => 'html',
			'html'  => $html,
			'helps' => $image
				? __( 'Mark the version only for images that differ by script (a banner with text, a product image with a label). Images without a mark are shown everywhere.', 'nikolic-serbian-cyrillic-latin' )
				: __( 'Mark the version only for files that differ by script (a price list or a catalogue in PDF). Links to the file and the embedded file are swapped on the other version of the site; files without a mark are the same everywhere.', 'nikolic-serbian-cyrillic-latin' ),
		);

		$thumb = '';
		if ( $pair ) {
			$thumb = wp_get_attachment_image( $pair, array( 60, 60 ), true, array( 'class' => 'nwp-pismo-media-pair-thumb' ) );
			if ( ! $image ) {
				$thumb .= ' <span class="nwp-pismo-media-pair-name">' . esc_html( wp_basename( (string) get_attached_file( $pair ) ) ) . '</span>';
			}
		}
		$html                     = '<div class="nwp-pismo-media-pair" data-id="' . esc_attr( $post->ID ) . '" data-kind="' . esc_attr( $kind ) . '">';
		$html                    .= '<input type="hidden" name="' . esc_attr( $name ) . '[nwp_pismo_pair]" value="' . esc_attr( $pair ? $pair : '' ) . '" class="nwp-pismo-media-pair-id">';
		$html                    .= '<span class="nwp-pismo-media-pair-preview">' . $thumb . '</span> ';
		$html                    .= '<button type="button" class="button nwp-pismo-media-pick">' . ( $image ? esc_html__( 'Choose image', 'nikolic-serbian-cyrillic-latin' ) : esc_html__( 'Choose file', 'nikolic-serbian-cyrillic-latin' ) ) . '</button> ';
		$html                    .= '<button type="button" class="button-link nwp-pismo-media-unpair"' . ( $pair ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'nikolic-serbian-cyrillic-latin' ) . '</button>';
		$html                    .= '</div>';
		$fields['nwp_pismo_pair'] = array(
			'label' => __( 'Version for the other script', 'nikolic-serbian-cyrillic-latin' ),
			'input' => 'html',
			'html'  => $html,
			'helps' => $image
				? __( 'Shown instead of this image on the other version of the site. The pairing is saved on both images.', 'nikolic-serbian-cyrillic-latin' )
				: __( 'Linked and shown instead of this file on the other version of the site: a file of the same type. The pairing is saved on both files.', 'nikolic-serbian-cyrillic-latin' ),
		);
		if ( ! $image ) {
			return $fields; // A link cannot be hidden without breaking the sentence around it.
		}

		$html                        = '<select name="' . esc_attr( $name ) . '[nwp_pismo_missing]">';
		$html                       .= '<option value="show"' . ( 'hide' !== $missing ? ' selected="selected"' : '' ) . '>' . esc_html__( 'Show this image', 'nikolic-serbian-cyrillic-latin' ) . '</option>';
		$html                       .= '<option value="hide"' . selected( $missing, 'hide', false ) . '>' . esc_html__( 'Hide this image', 'nikolic-serbian-cyrillic-latin' ) . '</option>';
		$html                       .= '</select>';
		$fields['nwp_pismo_missing'] = array(
			'label' => __( 'On the other version without a pair', 'nikolic-serbian-cyrillic-latin' ),
			'input' => 'html',
			'html'  => $html,
		);
		return $fields;
	}

	/**
	 * Saves the fields; the pairing is written on both images.
	 *
	 * @param array $post       Attachment data.
	 * @param array $attachment Submitted fields.
	 * @return array
	 */
	public function save( $post, $attachment ) {
		if ( ! isset( $attachment['nwp_pismo_script'] ) && ! isset( $attachment['nwp_pismo_pair'] ) && ! isset( $attachment['nwp_pismo_missing'] ) ) {
			return $post;
		}
		$id = (int) $post['ID'];
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return $post;
		}
		$script = isset( $attachment['nwp_pismo_script'] ) && in_array( $attachment['nwp_pismo_script'], array( 'cir', 'lat' ), true ) ? $attachment['nwp_pismo_script'] : '';
		$pair   = isset( $attachment['nwp_pismo_pair'] ) ? absint( $attachment['nwp_pismo_pair'] ) : (int) get_post_meta( $id, self::META_PAIR, true );
		$kind   = self::kind( $id );
		$miss   = 'image' === $kind && isset( $attachment['nwp_pismo_missing'] ) && 'hide' === $attachment['nwp_pismo_missing'] ? 'hide' : 'show';
		// The partner is written to as well: only an image the user may edit (an author must
		// not pair their picture with somebody else's banner and replace it on the other script).
		if ( $pair && (int) get_post_meta( $id, self::META_PAIR, true ) !== $pair && ! current_user_can( 'edit_post', $pair ) ) {
			$pair = 0;
		}
		if ( $pair === $id || ( $pair && self::kind( $pair ) !== $kind ) ) {
			$pair = 0; // Not an attachment, or another kind (an image with a PDF).
		}
		$old_pair = (int) get_post_meta( $id, self::META_PAIR, true );
		if ( '' === $script && $pair ) {
			// The partner already has a script: this one is the other (no other possibility).
			// Otherwise nothing is guessed – the fields show a warning until it is chosen.
			$partner = (string) get_post_meta( $pair, self::META_SCRIPT, true );
			if ( in_array( $partner, array( 'cir', 'lat' ), true ) ) {
				$script = 'lat' === $partner ? 'cir' : 'lat';
			}
		}

		self::write( $id, $script, $pair, $miss );
		if ( $old_pair && $old_pair !== $pair ) {
			delete_post_meta( $old_pair, self::META_PAIR ); // The previous partner is single again.
		}
		if ( $pair ) {
			$pair_old = (int) get_post_meta( $pair, self::META_PAIR, true );
			if ( $pair_old && $pair_old !== $id ) {
				delete_post_meta( $pair_old, self::META_PAIR ); // The partner's previous partner is single again.
			}
			$other = '' === $script ? '' : ( 'lat' === $script ? 'cir' : 'lat' );
			self::write( $pair, $other, $id, (string) get_post_meta( $pair, self::META_MISSING, true ) );
		}
		self::rebuild();
		self::changed();
		return $post;
	}

	/**
	 * Pages already in a page cache still carry the old images: empty the caches.
	 */
	protected static function changed() {
		if ( class_exists( 'NWP_Pismo_Admin' ) && method_exists( 'NWP_Pismo_Admin', 'purge_page_caches' ) ) {
			NWP_Pismo_Admin::purge_page_caches();
		} else {
			do_action( 'nwp_pismo_purge_cache' );
		}
	}

	/**
	 * @param int    $id     Attachment id.
	 * @param string $script Script.
	 * @param int    $pair   Pair id.
	 * @param string $miss   show|hide.
	 */
	protected static function write( $id, $script, $pair, $miss ) {
		if ( '' === $script ) {
			delete_post_meta( $id, self::META_SCRIPT );
		} else {
			update_post_meta( $id, self::META_SCRIPT, $script );
		}
		if ( $pair ) {
			update_post_meta( $id, self::META_PAIR, $pair );
		} else {
			delete_post_meta( $id, self::META_PAIR );
		}
		if ( 'hide' === $miss ) {
			update_post_meta( $id, self::META_MISSING, 'hide' );
		} else {
			delete_post_meta( $id, self::META_MISSING );
		}
	}

	/**
	 * A deleted image leaves its partner single.
	 *
	 * @param int $id Attachment id.
	 */
	public function deleted( $id ) {
		$pair = (int) get_post_meta( $id, self::META_PAIR, true );
		if ( $pair ) {
			delete_post_meta( $pair, self::META_PAIR );
		}
		if ( isset( self::map()[ (int) $id ] ) ) {
			self::rebuild();
			self::changed();
		}
	}
}
