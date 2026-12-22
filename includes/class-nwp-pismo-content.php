<?php
/**
 * Stored content tools: convert posts (with backup & restore), the text of blocks and ACF fields,
 * the REST routes of the admin tools and the block editor, bulk tools and list-table actions.
 * Page addresses are in NWP_Pismo_Slugs, REST answers in the visitor's script in NWP_Pismo_Rest_Output.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content tools.
 */
class NWP_Pismo_Content {

	const BACKUP_META = '_nwp_pismo_backup';

	/**
	 * Plugin.
	 *
	 * @var NWP_Pismo
	 */
	protected $p;

	/**
	 * Word checks (dashboard scan, editor panel, "my dictionary" buttons).
	 *
	 * @var NWP_Pismo_Scan
	 */
	public $scan;

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo $plugin Plugin.
	 */
	public function __construct( NWP_Pismo $plugin ) {
		$this->p = $plugin; // The hooks are added by NWP_Pismo::content_hooks(), which reads this class on first use.
	}

	/* ------------------------------------------------------------------
	 * Posts
	 * ------------------------------------------------------------------ */

	/**
	 * Post types that can be converted.
	 *
	 * @return WP_Post_Type[]
	 */
	public static function post_types() {
		$types = get_post_types( array( 'show_ui' => true ), 'objects' );
		unset( $types['attachment'], $types['wp_block'], $types['wp_template'], $types['wp_template_part'], $types['wp_navigation'], $types['wp_global_styles'] );
		// Internal types of other plugins: settings stored as JSON / serialized data in post_content
		// (Meta Box post types and taxonomies, ACF field groups and fields, Elementor templates, forms).
		$internal = array( 'mb-post-type', 'mb-taxonomy', 'mb-relationship', 'mb-settings-page', 'meta-box', 'acf-field-group', 'acf-field', 'acf-post-type', 'acf-taxonomy', 'acf-ui-options-page', 'elementor_library', 'e-landing-page', 'e-floating-buttons', 'gspbstylebook', 'wpcf7_contact_form', 'wpforms', 'fluentform', 'forminator_forms', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'scheduled-action' );
		foreach ( $types as $k => $t ) {
			if ( ( ! post_type_supports( $k, 'title' ) && ! post_type_supports( $k, 'editor' ) )
				|| in_array( $k, $internal, true )
				|| ( empty( $t->public ) && empty( $t->publicly_queryable ) ) ) {
				unset( $types[ $k ] );
			}
		}
		/**
		 * Filters post types offered by the bulk tools.
		 *
		 * @param WP_Post_Type[] $types Types.
		 */
		return apply_filters( 'nwp_pismo_post_types', $types );
	}

	/**
	 * Convert a post's title, content and excerpt. Saves a backup first.
	 *
	 * @param int      $post_id Post ID.
	 * @param string   $script  Target script.
	 * @param string[] $fields  title|content|excerpt.
	 * @param bool     $dry_run Only report.
	 * @return bool|WP_Error True if changed, false if unchanged.
	 */
	public function convert_post( $post_id, $script, $fields = array( 'title', 'content', 'excerpt' ), $dry_run = false ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'nwp_pismo_no_post', __( 'Post not found.', 'nikolic-serbian-cyrillic-latin' ) );
		}
		if ( ! $dry_run && self::locked( $post->ID ) ) {
			// Someone is editing it right now: their next save would bring the old text back.
			return new WP_Error( 'nwp_pismo_locked', __( 'Someone is editing this post right now.', 'nikolic-serbian-cyrillic-latin' ) );
		}
		$html = $this->p->html( $script );
		$new  = array();
		if ( in_array( 'title', $fields, true ) ) {
			$new['post_title'] = $this->p->text( $post->post_title, $script );
		}
		if ( in_array( 'content', $fields, true ) ) {
			$new['post_content'] = $this->convert_block_attributes( $html->convert( $post->post_content ), $script, $html );
		}
		if ( in_array( 'excerpt', $fields, true ) ) {
			$new['post_excerpt'] = $html->convert( $post->post_excerpt );
		}
		// ACF text fields (text, textarea, WYSIWYG, also inside groups): [ field key => [ old, new ] ].
		$acf     = in_array( 'acf', $fields, true ) ? $this->acf_text_fields( $post_id, $script, $html ) : array();
		$changed = (bool) $acf;
		foreach ( $new as $k => $v ) {
			if ( $v !== $post->$k ) {
				$changed = true;
				break;
			}
		}
		if ( ! $changed || $dry_run ) {
			return $changed;
		}

		// The first backup is the original: a second pass (Cyrillic → Latin → back) must not
		// replace it with the intermediate text. It goes when the post is restored.
		if ( '' === (string) get_post_meta( $post_id, self::BACKUP_META, true ) ) {
			update_post_meta(
				$post_id,
				self::BACKUP_META,
				wp_slash(
					wp_json_encode(
						array(
							'time'         => time(),
							'script'       => $script,
							'post_title'   => $post->post_title,
							'post_content' => $post->post_content,
							'post_excerpt' => $post->post_excerpt,
							'acf'          => $acf ? array_map(
								static function ( $pair ) {
									return $pair[0]; },
								$acf
							) : null,
						),
						JSON_UNESCAPED_UNICODE
					)
				)
			);
		}
		foreach ( $acf as $selector => $pair ) {
			update_field( $selector, $pair[1], $post_id );
		}
		if ( ! $new ) {
			return true;
		}

		$new['ID'] = $post_id;
		return self::update_post_exact( $new );
	}

	/**
	 * wp_update_post() that never lets kses strip markup: the text only changes script, so
	 * nothing may be lost. Trusted runs (unfiltered_html, the bulk tools of an administrator,
	 * WP-CLI) write without kses; for anyone else the write is refused when kses would alter it
	 * (multisite admins without unfiltered_html, DISALLOW_UNFILTERED_HTML, authors).
	 *
	 * @param array $data Post data (unslashed).
	 * @return true|WP_Error
	 */
	public static function update_post_exact( array $data ) {
		$kses    = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		$trusted = ! $kses || current_user_can( 'unfiltered_html' ) || current_user_can( 'manage_options' ) || ( defined( 'WP_CLI' ) && WP_CLI );
		if ( ! $trusted ) {
			foreach ( array( 'post_content', 'post_excerpt', 'post_title' ) as $f ) {
				if ( isset( $data[ $f ] ) && wp_kses_post( $data[ $f ] ) !== $data[ $f ] ) {
					return new WP_Error( 'nwp_pismo_kses', __( 'Not changed: your account may not save all the markup this content contains (iframes, SVG, forms), so part of it would be lost. Ask an administrator to run the tool.', 'nikolic-serbian-cyrillic-latin' ) );
				}
			}
		}
		if ( $trusted && $kses ) {
			kses_remove_filters();
		}
		$res = wp_update_post( wp_slash( $data ), true );
		if ( $trusted && $kses ) {
			kses_init_filters();
		}
		return is_wp_error( $res ) ? $res : true;
	}

	/**
	 * Attribute keys that hold visible text (block settings saved in the block comment).
	 * Matches the end of the key, so headingContent, buttonText, textbefore, tabTitles… count too.
	 */
	const BLOCK_TEXT_KEY = '~^(?:label|caption)[A-Z_]|(?:^|[a-z_])(?:content|citation|caption|text|title|label|placeholder|alt|summary|heading|description|desc|subtitle|excerpt|tooltip|prefix|postfix|suffix|before|after|message)s?$~i';

	/** Attribute keys that are never text (addresses, anchors, styles, technical values). */
	const BLOCK_SKIP_KEY = '~(?:url|href|link|src|srcset|anchor|slug|class|classname|css|id|uid|icon|svg|tag|align|color|family|font|size|type|style|unit|position|animation|effect|format|key|path|target|rel|lang|locale|date|time|query|meta|metadata|lock)s?$~i';

	/**
	 * Convert the text saved in block settings (the JSON in block comments).
	 *
	 * Page builders made of blocks (GreenShift, Stackable, Kadence, Spectra…) keep part
	 * of the text in the block settings and build the HTML from it. If only the HTML were
	 * converted, the editor would report the block as changed and dynamic blocks would
	 * still show the old script. Addresses, anchors and technical values stay unchanged.
	 *
	 * @param string       $content Post content (HTML already converted).
	 * @param string       $script  'lat' or 'cir'.
	 * @param NWP_Pismo_HTML $html    HTML converter for values that contain markup.
	 * @return string
	 */
	public function convert_block_attributes( $content, $script, $html = null ) {
		if ( ! is_string( $content ) || false === strpos( $content, '<!-- wp:' ) ) {
			return $content;
		}
		$html = $html ? $html : $this->p->html( $script );
		$re   = '~<!--\s+(?P<closer>/)?wp:(?P<name>[a-z][a-z0-9_-]*(?:/[a-z][a-z0-9_-]*)?)\s+(?P<attrs>\{(?:(?:[^}]+|}+(?=})|(?!}\s+/?-->).)*+)?}\s+)(?P<void>/)?-->~s';
		$out  = preg_replace_callback(
			$re,
			function ( $m ) use ( $script, $html ) {
				if ( ! empty( $m['closer'] ) ) {
					return $m[0];
				}
				$raw   = trim( $m['attrs'] );
				$attrs = json_decode( $raw, true );
				if ( ! is_array( $attrs ) || ! $attrs ) {
					return $m[0];
				}
				if ( isset( $attrs['className'] ) && is_string( $attrs['className'] ) && preg_match( '/(^|\s)nwp-pismo-skip(\s|$)/', $attrs['className'] ) ) {
					return $m[0];
				}
				/**
				 * Filters whether the settings of a block are converted.
				 *
				 * @param bool   $convert Convert.
				 * @param string $name    Block name.
				 * @param array  $attrs   Block settings.
				 */
				if ( ! apply_filters( 'nwp_pismo_convert_block_attributes', true, $m['name'], $attrs ) ) {
					return $m[0];
				}
				$new = self::convert_block_json( $raw, $script, $html );
				if ( null === $new ) {
					return $m[0];
				}
				return '<!-- wp:' . $m['name'] . ' ' . $new . ' ' . ( empty( $m['void'] ) ? '' : '/' ) . '-->';
			},
			$content
		);
		return is_string( $out ) ? $out : $content;
	}

	/**
	 * Convert the text values of a block's settings and write them back the way the editor does.
	 * Everything else stays exactly as it was: empty objects stay {}, numbers keep their form
	 * (50.0, 1e3, very large ids) because they are put back as they were written.
	 *
	 * @param string       $raw    Block settings (JSON).
	 * @param string       $script 'lat' or 'cir'.
	 * @param NWP_Pismo_HTML $html   HTML converter.
	 * @return string|null New JSON, or null when nothing changed.
	 */
	protected function convert_block_json( $raw, $script, $html ) {
		$nums = array();
		// Numbers (outside strings) are replaced by placeholders and put back after encoding.
		$safe = preg_replace_callback(
			'~"(?:[^"\\\\]|\\\\.)*"|-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?~',
			static function ( $n ) use ( &$nums ) {
				if ( '"' === $n[0][0] ) {
					return $n[0];
				}
				$nums[] = $n[0];
				return '"\\ue000' . ( count( $nums ) - 1 ) . '\\ue001"';
			},
			$raw
		);
		$data = null === $safe ? null : json_decode( $safe );
		if ( ! is_object( $data ) ) {
			return null;
		}
		$flags  = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
		$before = wp_json_encode( $data, $flags );
		$data   = $this->convert_attr_value( $data, '', $script, $html, false );
		$after  = wp_json_encode( $data, $flags );
		if ( false === $after || $after === $before ) {
			return null;
		}
		// The same escaping as serialize_block_attributes().
		$out = strtr(
			$after,
			array(
				'\\\\' => '\\u005c',
				'--'   => '\\u002d\\u002d',
				'<'    => '\\u003c',
				'>'    => '\\u003e',
				'&'    => '\\u0026',
				'\\"'  => '\\u0022',
			)
		);
		$out = preg_replace_callback(
			'~"\x{E000}(\d+)\x{E001}"~u',
			static function ( $n ) use ( $nums ) {
				return isset( $nums[ (int) $n[1] ] ) ? $nums[ (int) $n[1] ] : $n[0];
			},
			$out
		);
		return is_string( $out ) ? $out : null;
	}

	/**
	 * Convert one block setting (recursively for lists and groups).
	 *
	 * @param mixed        $v       Value.
	 * @param string       $key     Key of the value (for list items: the list's key).
	 * @param string       $script  'lat' or 'cir'.
	 * @param NWP_Pismo_HTML $html    HTML converter.
	 * @param bool         $is_text The value belongs to a text setting.
	 * @return mixed
	 */
	protected function convert_attr_value( $v, $key, $script, $html, $is_text ) {
		if ( is_object( $v ) ) {
			foreach ( get_object_vars( $v ) as $k => $item ) {
				$k = (string) $k;
				if ( 'metadata' === $k || 'className' === $k || 'anchor' === $k ) {
					continue;
				}
				$skip  = (bool) preg_match( self::BLOCK_SKIP_KEY, $k );
				$text  = ! $skip && preg_match( self::BLOCK_TEXT_KEY, $k );
				$v->$k = $skip ? $item : $this->convert_attr_value( $item, $k, $script, $html, $text || ( $is_text && ! $skip ) );
			}
			return $v;
		}
		if ( is_array( $v ) ) {
			$list = array_keys( $v ) === range( 0, count( $v ) - 1 );
			foreach ( $v as $k => $item ) {
				if ( $list ) {
					$v[ $k ] = $this->convert_attr_value( $item, $key, $script, $html, $is_text );
					continue;
				}
				$k = (string) $k;
				if ( 'metadata' === $k || 'className' === $k || 'anchor' === $k ) {
					continue;
				}
				$skip    = (bool) preg_match( self::BLOCK_SKIP_KEY, $k );
				$text    = ! $skip && preg_match( self::BLOCK_TEXT_KEY, $k );
				$v[ $k ] = $skip ? $item : $this->convert_attr_value( $item, $k, $script, $html, $text || ( $is_text && ! $skip ) );
			}
			return $v;
		}
		if ( ! is_string( $v ) || '' === trim( $v ) || preg_match( '/^\x{E000}\d+\x{E001}$/u', $v ) ) {
			return $v; // Not text, or a number kept aside by convert_block_json().
		}
		// Latin → Cyrillic only for text settings; Cyrillic → Latin also for other settings that contain Cyrillic.
		if ( 'cir' === $script ? ! $is_text : ! preg_match( '/[\x{0400}-\x{04FF}]/u', $v ) ) {
			return $v;
		}
		$t = trim( $v );
		// Addresses, e-mail, anchors, JSON and CSS are never changed.
		if ( preg_match( '~^(?:[a-z][a-z0-9+.-]*:|//|/|#|\.|www\.|\{|\[)~i', $t ) || ( false !== strpos( $t, '@' ) && ! preg_match( '/\s/', $t ) ) || preg_match( '/^[\w-]+\s*:\s*[^:]+;/', $t ) ) {
			return $v;
		}
		return ( false !== strpos( $v, '<' ) ) ? $html->convert( $v ) : $this->p->text( $v, $script );
	}

	/**
	 * Restore the last backup of a post.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public function restore_post( $post_id ) {
		$raw = get_post_meta( $post_id, self::BACKUP_META, true );
		$bak = $raw ? json_decode( $raw, true ) : null;
		if ( ! is_array( $bak ) ) {
			return false;
		}
		$res = self::update_post_exact(
			array(
				'ID'           => $post_id,
				'post_title'   => $bak['post_title'],
				'post_content' => $bak['post_content'],
				'post_excerpt' => $bak['post_excerpt'],
			)
		);
		if ( is_wp_error( $res ) ) {
			return false;
		}
		if ( ! empty( $bak['acf'] ) && is_array( $bak['acf'] ) && function_exists( 'update_field' ) ) {
			foreach ( $bak['acf'] as $selector => $old ) {
				update_field( $selector, $old, $post_id );
			}
		}
		delete_post_meta( $post_id, self::BACKUP_META );
		return true;
	}

	/**
	 * Visible text of a post's ACF fields (text, textarea, WYSIWYG, select / radio / checkbox labels,
	 * and the same inside groups) – for "Check words".
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function acf_visible_text( $post_id ) {
		$objects = get_field_objects( $post_id, false );
		if ( ! is_array( $objects ) ) {
			return '';
		}
		$parts = array();
		$walk  = static function ( $field, $value ) use ( &$walk, &$parts ) {
			$type = isset( $field['type'] ) ? $field['type'] : '';
			if ( in_array( $type, array( 'text', 'textarea', 'wysiwyg' ), true ) && is_string( $value ) && '' !== $value ) {
				$parts[] = 'wysiwyg' === $type ? NWP_Pismo_Scan::visible_text( $value ) : $value;
			} elseif ( in_array( $type, array( 'select', 'radio', 'checkbox', 'button_group' ), true ) && ! empty( $field['choices'] ) && is_array( $field['choices'] ) ) {
				foreach ( (array) $value as $v ) {
					if ( is_scalar( $v ) && isset( $field['choices'][ $v ] ) ) {
						$parts[] = (string) $field['choices'][ $v ];
					}
				}
			} elseif ( 'group' === $type && ! empty( $field['sub_fields'] ) && is_array( $value ) ) {
				foreach ( $field['sub_fields'] as $sub ) {
					$v = isset( $value[ $sub['name'] ] ) ? $value[ $sub['name'] ] : ( isset( $value[ $sub['key'] ] ) ? $value[ $sub['key'] ] : null );
					if ( null !== $v ) {
						$walk( $sub, $v );
					}
				}
			} elseif ( in_array( $type, array( 'repeater', 'flexible_content' ), true ) && is_array( $value ) && ! empty( $field['sub_fields'] ) ) {
				foreach ( $value as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					foreach ( $field['sub_fields'] as $sub ) {
						$v = isset( $row[ $sub['name'] ] ) ? $row[ $sub['name'] ] : ( isset( $row[ $sub['key'] ] ) ? $row[ $sub['key'] ] : null );
						if ( null !== $v ) {
							$walk( $sub, $v );
						}
					}
				}
			}
		};
		foreach ( $objects as $field ) {
			if ( isset( $field['value'] ) ) {
				$walk( $field, $field['value'] );
			}
		}
		return implode( ' · ', $parts );
	}

	/**
	 * ACF text fields of a post whose value changes in the target script.
	 *
	 * Supported: text, textarea, wysiwyg, and the same types inside a group (one level).
	 * Repeaters and flexible content (ACF PRO) are left as they are.
	 *
	 * @param int          $post_id Post ID.
	 * @param string       $script  Target script.
	 * @param NWP_Pismo_HTML $html    HTML converter.
	 * @return array Field key (or group_key_sub_key selector) => [ old, new ].
	 */
	protected function acf_text_fields( $post_id, $script, $html ) {
		if ( ! function_exists( 'get_field_objects' ) ) {
			return array();
		}
		$objects = get_field_objects( $post_id, false );
		if ( ! is_array( $objects ) ) {
			return array();
		}
		$out   = array();
		$types = array(
			'text'     => 1,
			'textarea' => 1,
			'wysiwyg'  => 1,
		);
		foreach ( $objects as $field ) {
			if ( empty( $field['type'] ) || empty( $field['key'] ) ) {
				continue;
			}
			if ( isset( $types[ $field['type'] ] ) && is_string( $field['value'] ) && '' !== $field['value'] ) {
				$new = 'wysiwyg' === $field['type'] ? $html->convert( $field['value'] ) : $this->p->text( $field['value'], $script );
				if ( $new !== $field['value'] ) {
					$out[ $field['key'] ] = array( $field['value'], $new );
				}
			} elseif ( 'group' === $field['type'] && ! empty( $field['sub_fields'] ) && is_array( $field['value'] ) ) {
				$group   = $field['value'];
				$changed = false;
				foreach ( $field['sub_fields'] as $sub ) {
					if ( empty( $sub['type'] ) || ! isset( $types[ $sub['type'] ] ) || empty( $sub['name'] ) ) {
						continue;
					}
					$v = isset( $group[ $sub['name'] ] ) ? $group[ $sub['name'] ] : ( isset( $group[ $sub['key'] ] ) ? $group[ $sub['key'] ] : null );
					if ( ! is_string( $v ) || '' === $v ) {
						continue;
					}
					$new = 'wysiwyg' === $sub['type'] ? $html->convert( $v ) : $this->p->text( $v, $script );
					if ( $new !== $v ) {
						$group[ $sub['name'] ] = $new;
						$changed               = true;
					}
				}
				if ( $changed ) {
					$out[ $field['key'] ] = array( $field['value'], $group );
				}
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------
	 * REST API
	 * ------------------------------------------------------------------ */

	/**
	 * Routes.
	 */
	public function rest_routes() {
		$this->scan = new NWP_Pismo_Scan( $this->p ); // The tools of the dictionary: only on a REST request.
		NWP_Pismo::rest_route(
			'/convert',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'callback'            => array( $this, 'rest_convert' ),
				'args'                => array(
					'items' => array(
						'type'     => 'array',
						'required' => true,
					),
					'to'    => array(
						'type'     => 'string',
						'enum'     => array( 'lat', 'cir' ),
						'required' => true,
					),
					'html'  => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'dj'    => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);
		// Public: Latin → Cyrillic for text that scripts add to the page later (small, rate-limited).
		NWP_Pismo::rest_route(
			'/live',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( $this, 'rest_live' ),
				'args'                => array(
					'items' => array(
						'type'     => 'array',
						'required' => true,
						'items'    => array( 'type' => 'string' ),
					),
				),
			)
		);
		NWP_Pismo::rest_route(
			'/scan',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => array( $this->scan, 'rest_scan' ),
			)
		);
		// Block editor panel: questionable words in the post being edited.
		NWP_Pismo::rest_route(
			'/check',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'callback'            => array( $this->scan, 'rest_check' ),
				'args'                => array(
					'post'    => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'title'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'excerpt' => array(
						'type'    => 'string',
						'default' => '',
					),
					'content' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
		NWP_Pismo::rest_route(
			'/word',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => array( $this->scan, 'rest_word' ),
			)
		);
		NWP_Pismo::rest_route(
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
					'callback'            => static function () {
						return array(
							'plugin'     => 'nikolic-serbian-cyrillic-latin',
							'version'    => NWP_PISMO_VERSION,
							'settings'   => NWP_Pismo_Settings::all(),
							'dictionary' => NWP_Pismo_Settings::lists(),
						);
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
					'callback'            => array( $this, 'rest_import' ),
				),
			)
		);
		NWP_Pismo::rest_route(
			'/bulk',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => array( $this, 'rest_bulk' ),
			)
		);
	}

	/**
	 * Convert strings (tester, block editor).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public function rest_convert( $req ) {
		$to    = $req['to'];
		$items = array_slice( (array) $req['items'], 0, 500 );
		$p     = $this->p;
		if ( $req['dj'] && 'cir' === $to && ! NWP_Pismo_Settings::get( 'dj_mode' ) ) {
			$tr = new NWP_Pismo_Transliterator(
				array(
					'dj_mode'    => true,
					'exceptions' => NWP_Pismo_Transliterator::parse_exceptions( NWP_Pismo_Settings::lists()['exceptions'] ),
					'ignore'     => NWP_Pismo_Transliterator::parse_list( NWP_Pismo_Settings::lists()['ignore_words'] ),
				)
			);
		} else {
			$tr = $p->transliterator();
		}
		$html = new NWP_Pismo_HTML( $tr, $to, NWP_Pismo_Transliterator::parse_list( NWP_Pismo_Settings::get( 'skip_classes' ) ), true );
		$out  = array();
		$done = 0;
		foreach ( $items as $item ) {
			$item  = is_scalar( $item ) ? (string) $item : '';
			$done += strlen( $item );
			// The editor converts one post at a time; a contributor cannot keep PHP busy with megabytes.
			$out[] = ( strlen( $item ) > 500000 || $done > 2000000 ) ? $item : ( $req['html'] ? $html->convert( $item ) : $tr->convert( $item, $to ) );
		}
		return array( 'items' => $out );
	}

	/**
	 * Transliterate short texts for the visitor's browser (dynamic content).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public function rest_live( $req ) {
		if ( ! NWP_Pismo_Settings::get( 'dynamic' ) || NWP_Pismo::setup_pending() ) {
			return new WP_Error( 'nwp_pismo_off', 'Disabled.', array( 'status' => 403 ) );
		}
		$items = array_slice( (array) $req['items'], 0, 50 );
		// Counted only in a fast store (object cache, APCu): this route is called by ordinary page
		// views, and counting them in the options table would write to the database on every one.
		// Without it the limits of each request below still hold (50 texts, 2,000 characters each,
		// 25,000 in all).
		if ( NWP_Pismo_Rate::fast() ) {
			// 120 requests per minute per visitor.
			if ( ! NWP_Pismo_Rate::allow( 'live', 120 ) ) {
				return new WP_Error( 'nwp_pismo_rate', 'Too many requests.', array( 'status' => 429 ) );
			}
			$total = 0;
			foreach ( $items as $item ) {
				$total += is_string( $item ) ? strlen( $item ) : 0;
			}
			// A budget of characters per minute stops a flood of long texts from keeping the server busy.
			if ( ! NWP_Pismo_Rate::charge( 'live', $total, 200000 ) ) {
				return new WP_Error( 'nwp_pismo_rate', 'Too many requests.', array( 'status' => 429 ) );
			}
		}
		$tr   = $this->p->transliterator();
		$out  = array();
		$done = 0;
		foreach ( $items as $item ) {
			$item  = is_string( $item ) ? $item : '';
			$done += strlen( $item );
			$out[] = ( strlen( $item ) > 2000 || $done > 25000 ) ? $item : $tr->convert( $item, 'cir' );
		}
		return array( 'items' => $out );
	}

	/**
	 * Bulk operations in batches.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public function rest_bulk( $req ) {
		if ( ! NWP_Pismo_Multilingual::content_is_serbian() ) {
			return self::not_serbian_error();
		}
		return NWP_Pismo_Multilingual::run_in_serbian(
			function () use ( $req ) {
				return $this->rest_bulk_serbian( $req );
			}
		);
	}

	/**
	 * Error returned when the stored content is not Serbian (e.g. English site translated by TranslatePress).
	 *
	 * @return WP_Error
	 */
	public static function not_serbian_error() {
		/* translators: %s: plugin name such as TranslatePress */
		return new WP_Error( 'nwp_pismo_not_serbian', sprintf( __( 'The original content of this site is not in Serbian (%s translates it). Content tools work only on content written in Serbian.', 'nikolic-serbian-cyrillic-latin' ), NWP_Pismo_Multilingual::plugin_name() ), array( 'status' => 400 ) );
	}

	/**
	 * Bulk operations on Serbian content.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	protected function rest_bulk_serbian( $req ) {
		$op     = sanitize_key( $req['op'] );
		$to     = 'lat' === $req['to'] ? 'lat' : 'cir';
		$offset = max( 0, (int) $req['offset'] );
		$dry    = ! empty( $req['dry'] );
		$batch  = 20;
		$valid  = array_keys( self::post_types() );
		$types  = array_values( array_intersect( array_map( 'sanitize_key', (array) $req['types'] ), $valid ) );
		$fields = array_values( array_intersect( (array) $req['fields'], array( 'title', 'content', 'excerpt', 'acf' ) ) );

		if ( 'slugs_restore' === $op || 'terms_restore' === $op ) {
			return NWP_Pismo_Slugs::restore_slugs( 'terms_restore' === $op, $dry );
		}

		if ( 'terms' === $op ) {
			$taxes = get_taxonomies( array( 'public' => true ) );
			$all   = get_terms(
				NWP_Pismo_Multilingual::query_args(
					array(
						'taxonomy'   => array_values( $taxes ),
						'hide_empty' => false,
						'fields'     => 'all',
					)
				)
			);
			$all   = is_wp_error( $all ) ? array() : $all;
			$slice = array_slice( $all, $offset, $batch );
			$chg   = 0;
			foreach ( $slice as $term ) {
				if ( NWP_Pismo_Slugs::convert_term_slug( $term->term_id, $term->taxonomy, $dry ) ) {
					++$chg;
				}
			}
			return $this->bulk_response( count( $all ), $offset, count( $slice ), $chg );
		}

		if ( ! $types ) {
			return new WP_Error( 'nwp_pismo_no_types', __( 'Select at least one content type.', 'nikolic-serbian-cyrillic-latin' ), array( 'status' => 400 ) );
		}

		$args = array(
			'post_type'              => $types,
			'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page'         => $batch,
			'offset'                 => $offset,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'fields'                 => 'ids',
			'no_found_rows'          => false,
			'update_post_term_cache' => false,
		);
		if ( 'restore' === $op ) {
			$args['meta_key'] = self::BACKUP_META; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only posts with a backup copy (admin tool).
			$args['offset']   = 0; // Restored posts lose their backup, so always read the first page.
		}
		$q      = new WP_Query( NWP_Pismo_Multilingual::query_args( $args ) );
		$total  = (int) $q->found_posts;
		$chg    = 0;
		$locked = array();
		foreach ( $q->posts as $id ) {
			if ( 'content' === $op ) {
				$r = $this->convert_post( $id, $to, $fields ? $fields : array( 'title', 'content', 'excerpt' ), $dry );
				if ( true === $r ) {
					++$chg;
				} elseif ( is_wp_error( $r ) && 'nwp_pismo_locked' === $r->get_error_code() ) {
					$locked[] = wp_strip_all_tags( get_the_title( $id ) );
				}
			} elseif ( 'slugs' === $op ) {
				if ( NWP_Pismo_Slugs::convert_post_slug( $id, $dry ) ) {
					++$chg;
				}
			} elseif ( 'restore' === $op && ! $dry ) {
				if ( $this->restore_post( $id ) ) {
					++$chg;
				}
			}
		}
		if ( 'restore' === $op ) {
			// Restored posts lose their backup, so each call reads the first page again.
			return array(
				'total'   => $total,
				'done'    => $chg,
				'changed' => $chg,
				'next'    => ( ! $dry && $chg > 0 && $total > $chg ) ? 0 : null,
			);
		}
		return $this->bulk_response( $total, $offset, count( $q->posts ), $chg, $locked );
	}

	/**
	 * Import settings exported from another site.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public function rest_import( $req ) {
		$data = $req->get_json_params();
		if ( ! is_array( $data ) || empty( $data['settings'] ) || ! is_array( $data['settings'] ) || ( isset( $data['plugin'] ) && 'nikolic-serbian-cyrillic-latin' !== $data['plugin'] ) ) {
			return new WP_Error( 'nwp_pismo_bad_import', __( 'This is not a settings file of this plugin.', 'nikolic-serbian-cyrillic-latin' ), array( 'status' => 400 ) );
		}
		// The lists of My dictionary travel next to the settings ("dictionary"); a file that has them
		// among the settings is read as well.
		$file = isset( $data['dictionary'] ) && is_array( $data['dictionary'] ) ? $data['dictionary'] : $data['settings'];
		$file = array_intersect_key( $file, array_flip( NWP_Pismo_Settings::DICTIONARY_KEYS ) );
		if ( empty( $data['merge'] ) ) {
			NWP_Pismo_Settings::write( NWP_Pismo_Settings::sanitize( array_merge( NWP_Pismo_Settings::defaults(), $data['settings'] ) ) );
			NWP_Pismo_Settings::write_dictionary( $file );
			// All settings from a file: the owner's go, like the first save of the Settings form.
			delete_option( NWP_Pismo::PENDING );
		} else {
			// Keep this site's settings, only add the words of the file to My dictionary.
			$have  = NWP_Pismo_Settings::lists();
			$exc   = NWP_Pismo_Transliterator::parse_exceptions( $have['exceptions'] . "\n" . ( isset( $file['exceptions'] ) ? (string) $file['exceptions'] : '' ) );
			$lines = array();
			foreach ( $exc as $k => $v ) {
				$lines[] = $k . ' = ' . $v;
			}
			$join = static function ( $key, $parse ) use ( $have, $file ) {
				$all = call_user_func( array( 'NWP_Pismo_Transliterator', $parse ), $have[ $key ] . "\n" . ( isset( $file[ $key ] ) ? (string) $file[ $key ] : '' ) );
				return implode( "\n", array_values( array_unique( $all ) ) );
			};
			NWP_Pismo_Settings::write_dictionary(
				array(
					'exceptions'      => implode( "\n", $lines ),
					'ignore_words'    => $join( 'ignore_words', 'parse_list' ),
					'protected_names' => $join( 'protected_names', 'parse_lines' ),
				)
			);
		}
		$this->p->reset();
		NWP_Pismo_Admin::purge_page_caches();
		return array( 'ok' => true );
	}

	/**
	 * Build bulk response.
	 *
	 * @param int $total   Total.
	 * @param int $offset  Offset.
	 * @param int $count   Processed in this batch.
	 * @param int $changed Changed in this batch.
	 * @return array
	 */
	protected function bulk_response( $total, $offset, $count, $changed, $locked = array() ) {
		$done = $offset + $count;
		return array(
			'total'   => $total,
			'done'    => $done,
			'changed' => $changed,
			'locked'  => $locked,
			'next'    => ( $count > 0 && $done < $total ) ? $done : null,
		);
	}

	/**
	 * Is the post being edited by another user right now?
	 *
	 * @param int $post_id Post.
	 * @return bool
	 */
	public static function locked( $post_id ) {
		if ( ! function_exists( 'wp_check_post_lock' ) ) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
		}
		return (bool) wp_check_post_lock( $post_id );
	}

	/* ------------------------------------------------------------------
	 * List tables
	 * ------------------------------------------------------------------ */

	/**
	 * Row & bulk actions for every supported post type.
	 */
	public function list_table_hooks() {
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 20, 2 );
		add_filter( 'page_row_actions', array( $this, 'row_actions' ), 20, 2 );
		foreach ( array_keys( self::post_types() ) as $type ) {
			add_filter( 'bulk_actions-edit-' . $type, array( $this, 'bulk_actions' ) );
			add_filter( 'handle_bulk_actions-edit-' . $type, array( $this, 'handle_bulk_actions' ), 10, 3 );
		}
	}

	/**
	 * Row actions.
	 *
	 * @param array   $actions Actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public function row_actions( $actions, $post ) {
		if ( ! current_user_can( 'edit_post', $post->ID ) || ! isset( self::post_types()[ $post->post_type ] ) ) {
			return $actions;
		}
		$base = admin_url( 'admin-post.php?action=nwp_pismo_convert_post&post=' . $post->ID );
		$acts = array(
			'lat' => __( '→ Latin', 'nikolic-serbian-cyrillic-latin' ),
			'cir' => __( '→ Cyrillic', 'nikolic-serbian-cyrillic-latin' ),
		);
		if ( get_post_meta( $post->ID, self::BACKUP_META, true ) ) {
			$acts['restore'] = __( 'Undo transliteration', 'nikolic-serbian-cyrillic-latin' );
		}
		foreach ( $acts as $to => $label ) {
			$url                           = wp_nonce_url( add_query_arg( 'to', $to, $base ), 'nwp_pismo_convert_' . $post->ID );
			$actions[ 'nwp_pismo_' . $to ] = '<a href="' . esc_url( $url ) . '" class="nwp-pismo-skip">' . esc_html( $label ) . '</a>';
		}
		return $actions;
	}

	/**
	 * Row action handler.
	 */
	public function handle_row_action() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$to = isset( $_GET['to'] ) ? sanitize_key( wp_unslash( $_GET['to'] ) ) : '';
		check_admin_referer( 'nwp_pismo_convert_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to edit this post.', 'nikolic-serbian-cyrillic-latin' ) );
		}
		if ( 'restore' === $to ) {
			$ok = $this->restore_post( $id ) ? 1 : 0;
		} else {
			$r  = $this->convert_post( $id, 'lat' === $to ? 'lat' : 'cir' );
			$ok = ( true === $r ) ? 1 : 0;
		}
		$back = wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=' . get_post_type( $id ) );
		wp_safe_redirect( add_query_arg( 'nwp_pismo_done', $ok, remove_query_arg( 'nwp_pismo_done', $back ) ) );
		exit;
	}

	/**
	 * Bulk actions.
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public function bulk_actions( $actions ) {
		$actions['nwp_pismo_to_lat']  = __( 'Transliterate to Latin', 'nikolic-serbian-cyrillic-latin' );
		$actions['nwp_pismo_to_cir']  = __( 'Transliterate to Cyrillic', 'nikolic-serbian-cyrillic-latin' );
		$actions['nwp_pismo_restore'] = __( 'Undo transliteration', 'nikolic-serbian-cyrillic-latin' );
		return $actions;
	}

	/**
	 * Bulk action handler.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param int[]  $ids      Post IDs.
	 * @return string
	 */
	public function handle_bulk_actions( $redirect, $action, $ids ) {
		if ( 0 !== strpos( $action, 'nwp_pismo_' ) ) {
			return $redirect;
		}
		$n = 0;
		foreach ( $ids as $id ) {
			if ( ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			if ( 'nwp_pismo_restore' === $action ) {
				$n += $this->restore_post( $id ) ? 1 : 0;
			} else {
				$n += ( true === $this->convert_post( $id, 'nwp_pismo_to_lat' === $action ? 'lat' : 'cir' ) ) ? 1 : 0;
			}
		}
		return add_query_arg( 'nwp_pismo_done', $n, $redirect );
	}

	/**
	 * Notice after row / bulk action.
	 */
	public function list_notice() {
		if ( ! isset( $_GET['nwp_pismo_done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$n = absint( $_GET['nwp_pismo_done'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $n ) {
			/* translators: %d: number of posts */
			$msg = sprintf( _n( 'Cyrillic and Latin: %d post updated. The previous version is saved and can be restored.', 'Cyrillic and Latin: %d posts updated. Previous versions are saved and can be restored.', $n, 'nikolic-serbian-cyrillic-latin' ), $n );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		} else {
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Cyrillic and Latin: nothing to change.', 'nikolic-serbian-cyrillic-latin' ) . '</p></div>';
		}
	}
}
