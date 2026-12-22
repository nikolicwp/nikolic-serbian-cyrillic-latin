<?php
/**
 * HTML-aware transliteration: converts only visible text and selected
 * attributes, skips <script>, <style>, <code>, <pre>, <textarea>, SVG,
 * comments and any element marked with class "nwp-pismo-skip" / "notranslate",
 * translate="no" or a non-Serbian lang attribute.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTML processor.
 */
class NWP_Pismo_HTML {

	/** Tag tokenizer: comments, CDATA, doctype, tags (quote aware). */
	const TOKEN_REGEX = '~(<!--.*?-->|<!\[CDATA\[.*?\]\]>|<![a-zA-Z][^>]*>|</?[a-zA-Z][a-zA-Z0-9:-]*(?:[^>"\']|"[^"]*"|\'[^\']*\')*>)~s';

	/** Elements whose content is raw text (not HTML). */
	const RAW_TAGS = array( 'script', 'style', 'textarea', 'xmp', 'template' );

	/** Elements never transliterated. */
	const SKIP_TAGS = array( 'code', 'pre', 'kbd', 'samp', 'var', 'svg', 'math' );

	/** Elements inside a line of text: when one of them is skipped and never closed, skipping ends with its block. */
	const INLINE_TAGS = array( 'a', 'abbr', 'b', 'bdi', 'bdo', 'cite', 'code', 'data', 'dfn', 'em', 'font', 'i', 'kbd', 'label', 'mark', 'q', 's', 'samp', 'small', 'span', 'strong', 'sub', 'sup', 'time', 'u', 'var' );

	/** Blocks whose end also ends an unclosed element of INLINE_TAGS inside them (as in browsers). */
	const BLOCK_TAGS = array( 'p', 'li', 'td', 'th', 'dt', 'dd', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'blockquote', 'figcaption', 'caption', 'section', 'article', 'aside', 'header', 'footer', 'nav', 'main', 'ul', 'ol', 'table', 'tr', 'form', 'fieldset', 'details', 'summary', 'figure', 'address' );

	/** Void elements. */
	const VOID_TAGS = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr' );

	/** Attributes that contain human-readable text. */
	const TEXT_ATTRS = array( 'alt', 'title', 'placeholder', 'aria-label', 'aria-description', 'aria-roledescription', 'aria-valuetext', 'label', 'data-title', 'data-caption', 'data-tooltip', 'data-original-title', 'data-label', 'data-placeholder', 'data-prefix', 'data-postfix', 'data-suffix', 'data-dynamicbefore', 'data-dynamicafter', 'data-alt-text', 'data-submit-text', 'data-loading-text', 'data-processing-text', 'data-success_message', 'data-error_message', 'data-product_name' );

	/** <meta> names / properties whose content is transliterated. */
	const META_NAMES = array( 'description', 'keywords', 'author', 'og:title', 'og:description', 'og:site_name', 'og:image:alt', 'article:section', 'article:tag', 'twitter:title', 'twitter:description', 'twitter:image:alt', 'twitter:label1', 'twitter:data1', 'twitter:label2', 'twitter:data2', 'application-name', 'apple-mobile-web-app-title', 'name', 'headline', 'alternativeheadline' );

	/**
	 * Transliterator.
	 *
	 * @var NWP_Pismo_Transliterator
	 */
	protected $tr;

	/**
	 * Target script.
	 *
	 * @var string
	 */
	protected $script;

	/**
	 * Extra CSS classes that mark "do not transliterate".
	 *
	 * @var string[]
	 */
	protected $skip_classes;

	/**
	 * Convert attributes too.
	 *
	 * @var bool
	 */
	protected $attrs;

	/**
	 * Also transliterate structured data (JSON-LD) texts.
	 *
	 * @var bool
	 */
	public $schema = false;

	/**
	 * Constructor.
	 *
	 * @param NWP_Pismo_Transliterator $tr           Transliterator.
	 * @param string             $script       'lat' or 'cir'.
	 * @param string[]           $skip_classes Additional skip classes.
	 * @param bool               $attrs        Convert text attributes.
	 */
	/**
	 * Texts replaced by hand-written ones for this page: original => custom (see NWP_Pismo_Post).
	 *
	 * @var array
	 */
	public $overrides = array();

	public function __construct( NWP_Pismo_Transliterator $tr, $script, $skip_classes = array(), $attrs = true ) {
		$this->tr           = $tr;
		$this->script       = $script;
		$this->skip_classes = array_values( array_unique( array_merge( array( 'nwp-pismo-skip', 'notranslate', 'no-translit' ), (array) $skip_classes ) ) );
		$this->attrs        = (bool) $attrs;
	}

	/**
	 * Convert a text fragment.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	protected function text( $text ) {
		if ( '' === trim( $text ) ) {
			return $text;
		}
		// Letters written as numeric entities (WordPress antispambot(), used by themes for e-mail
		// addresses, encodes a random half of the characters on every request): decoded first, so an
		// address is recognised as a whole and never half-converted; then hidden from bots again.
		$obfuscated = false;
		if ( false !== strpos( $text, '&#' ) ) {
			$plain = self::decode_ascii_entities( $text );
			if ( $plain !== $text ) {
				$text       = $plain;
				$obfuscated = true;
			}
		}
		if ( $obfuscated ) {
			$out = $this->text_plain( $text );
			if ( function_exists( 'antispambot' ) ) {
				$out = preg_replace_callback(
					'/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/',
					static function ( $m ) {
						return antispambot( $m[0] );
					},
					$out
				);
			}
			return $out;
		}
		return $this->text_plain( $text );
	}

	/**
	 * Letters, digits and the characters of an address written as numeric entities (&#111; &#x6F;),
	 * back to plain characters. Markup characters (< > & " ') stay encoded.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function decode_ascii_entities( $text ) {
		return (string) preg_replace_callback(
			'/&#(?:([0-9]{2,3})|[xX]([0-9a-fA-F]{2}));/',
			static function ( $m ) {
				$code = ( isset( $m[1] ) && '' !== $m[1] ) ? (int) $m[1] : hexdec( $m[2] );
				$ch   = $code < 128 ? chr( $code ) : '';
				return ( '' !== $ch && preg_match( '/[A-Za-z0-9@._+\-]/', $ch ) ) ? $ch : $m[0];
			},
			$text
		);
	}

	/**
	 * Convert a text fragment (entities already handled).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	protected function text_plain( $text ) {
		if ( $this->overrides ) {
			// Hand-written title / excerpt / description of the page: swapped for a token before the
			// conversion and put back as written afterwards.
			$keep = array();
			foreach ( $this->overrides as $original => $custom ) {
				if ( '' !== $original && false !== strpos( $text, $original ) ) {
					$token          = "\x02" . count( $keep ) . "\x03";
					$keep[ $token ] = $custom;
					$text           = str_replace( $original, $token, $text );
				}
			}
			if ( $keep ) {
				return strtr( $this->tr->convert( $text, $this->script ), $keep );
			}
		}
		return $this->tr->convert( $text, $this->script );
	}

	/**
	 * Convert an HTML document or fragment.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public function convert( $html ) {
		if ( '' === $html || null === $html ) {
			return (string) $html;
		}
		// Structured data (JSON-LD): its texts may be \u-escaped, so this runs before the fast exit.
		if ( $this->schema && false !== stripos( $html, 'ld+json' ) && class_exists( 'NWP_Pismo_SEO' ) ) {
			$html = NWP_Pismo_SEO::json_ld(
				$html,
				function ( $s ) {
					return ( false !== strpos( $s, '<' ) ) ? $this->convert( $s ) : $this->text( $s );
				},
				null,
				$this->script
			);
		}
		// Fast exit: nothing to convert. Cyrillic letters written as HTML entities (WooCommerce:
		// RSD = &#1088;&#1089;&#1076;) count too; like Serbian Latin letters written as entities the
		// other way, they are read where a text is converted, so scripts, fields and code keep them.
		if ( 'lat' === $this->script ? ! NWP_Pismo_Transliterator::has_cyrillic( $html ) && ! NWP_Pismo_Transliterator::has_cyrillic_entities( $html ) : ! NWP_Pismo_Transliterator::has_latin( $html ) ) {
			return $html;
		}
		if ( false === strpos( $html, '<' ) ) {
			return $this->text( $html );
		}

		// Raw text elements (script, style, textarea …) are set aside first: their content may contain
		// "<" and quotes (JavaScript such as i<n) that would otherwise look like the start of a tag and
		// hide the rest of the <head> – <title>, meta description, Open Graph – from conversion.
		$raw = array();
		$tmp = preg_replace_callback(
			'~<(script|style|textarea|xmp|template)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>.*?</\1\s*>~is',
			static function ( $m ) use ( &$raw ) {
				$key = "\x00" . count( $raw ) . "\x01";
				// <textarea>: only what the visitor types stays aside; the opening tag (placeholder,
				// title, aria-label) is converted like any other tag.
				if ( 'textarea' === strtolower( $m[1] ) && preg_match( '~^(<textarea\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>)(.*)(</textarea\s*>)$~is', $m[0], $tm ) ) {
					$raw[ $key ] = $tm[2];
					return $tm[1] . $key . $tm[3];
				}
				$raw[ $key ] = $m[0];
				return $key;
			},
			$html
		);
		if ( null !== $tmp ) {
			$html = $tmp;
		}

		$tokens = preg_split( self::TOKEN_REGEX, $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
		if ( false === $tokens ) {
			return $raw ? strtr( $html, $raw ) : $html; // PCRE failure (backtrack limit); never break the page.
		}

		// E-mail addresses split by inline tags (office<span>@</span>example.com) or written backwards
		// and turned around with CSS (moc.elpmaxe@eciffo) are set aside as a whole.
		$kept   = array();
		$tokens = $this->protect_split_emails( $tokens, $kept );

		$raw_tag    = '';  // Inside <script>/<style>...: name of the tag.
		$skip_tag   = '';  // Inside a skipped element: its tag name.
		$skip_depth = 0;
		$skip_block = -1;  // Skipped element in a line of text: blocks opened inside it (-1: not such an element).
		$out        = '';

		foreach ( $tokens as $tok ) {
			$is_tag  = ( '<' === $tok[0] && preg_match( '~^<(/?)([a-zA-Z][a-zA-Z0-9:-]*)~', $tok, $tm ) );
			$is_misc = ( ! $is_tag && '<' === $tok[0] && preg_match( '~^<!~', $tok ) );

			// Raw text elements: skip until the matching end tag.
			if ( '' !== $raw_tag ) {
				if ( $is_tag && '/' === $tm[1] && strtolower( $tm[2] ) === $raw_tag ) {
					$raw_tag = '';
				}
				$out .= $tok;
				continue;
			}

			if ( $is_misc ) {
				$out .= $tok;
				continue;
			}

			if ( ! $is_tag ) {
				$out .= ( '' === $skip_tag ) ? $this->text( $tok ) : $tok;
				continue;
			}

			$closing    = ( '/' === $tm[1] );
			$name       = strtolower( $tm[2] );
			$self_close = ( '/>' === substr( $tok, -2 ) );

			if ( '' !== $skip_tag ) {
				if ( $name === $skip_tag && ! self::is_void( $name ) && ! $self_close ) {
					$skip_depth += $closing ? -1 : 1;
					if ( $skip_depth <= 0 ) {
						$skip_tag   = '';
						$skip_depth = 0;
						$skip_block = -1;
					}
				} elseif ( $skip_block >= 0 && in_array( $name, self::BLOCK_TAGS, true ) && ! $self_close ) {
					// The end of the block around an unclosed skipped element (<p>… <span class="nwp-pismo-skip">… </p>)
					// ends the skipping too, so a forgotten </span> never leaves the rest of the page as it was.
					if ( ! $closing ) {
						++$skip_block;
					} elseif ( 0 === $skip_block ) {
						$skip_tag   = '';
						$skip_depth = 0;
						$skip_block = -1;
					} else {
						--$skip_block;
					}
				}
				if ( ! $closing && in_array( $name, self::RAW_TAGS, true ) ) {
					$raw_tag = $name;
				}
				$out .= $tok;
				continue;
			}

			if ( $closing ) {
				$out .= $tok;
				continue;
			}

			if ( in_array( $name, self::RAW_TAGS, true ) ) {
				$raw_tag = $self_close ? '' : $name;
				$out    .= ( 'textarea' === $name && $this->attrs && ! $this->has_skip_marker( $tok ) ) ? $this->convert_attributes( $tok, $name ) : $tok;
				continue;
			}

			$skip_this = in_array( $name, self::SKIP_TAGS, true ) || ( 'html' !== $name && 'body' !== $name && $this->has_skip_marker( $tok ) );
			if ( $skip_this ) {
				if ( ! self::is_void( $name ) && ! $self_close ) {
					$skip_tag   = $name;
					$skip_depth = 1;
					$skip_block = in_array( $name, self::INLINE_TAGS, true ) ? 0 : -1;
				}
				$out .= $tok;
				continue;
			}

			$out .= $this->attrs ? $this->convert_attributes( $tok, $name ) : $tok;
		}

		if ( $kept ) {
			$out = strtr( $out, $kept );
		}
		return $raw ? strtr( $out, $raw ) : $out;
	}

	/** Inline tags an e-mail address may be split by (anti-spam markup). */
	const EMAIL_INLINE_TAGS = 'span|b|i|em|strong|small|u|s|bdi|bdo|wbr|font|code|mark|sub|sup|a|abbr|kbd|samp|var|ins|del';

	/** An e-mail address, and one written backwards (shown the right way round with CSS). */
	const EMAIL_FWD = '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9\-]+(?:\.[A-Za-z0-9\-]+)+/';
	const EMAIL_REV = '/[A-Za-z]{2,}(?:\.[A-Za-z0-9\-]+)+@[A-Za-z0-9._%+\-]+/';

	/**
	 * Finds e-mail addresses in runs of text separated only by inline tags and replaces the parts in
	 * the text tokens with placeholders (restored after the conversion). Letters written as numeric
	 * entities are read as letters; an address that was written with entities is hidden from bots
	 * again (antispambot) when it is put back.
	 *
	 * @param string[] $tokens Tokens.
	 * @param array    $kept   Placeholder => original text (filled).
	 * @return string[]
	 */
	protected function protect_split_emails( array $tokens, array &$kept ) {
		$run   = array();
		$flush = function () use ( &$run, &$tokens, &$kept ) {
			if ( ! $run ) {
				return;
			}
			$flat = '';
			$map  = array(); // [ token index, start in flat, decoded text, had entities ].
			foreach ( $run as $i ) {
				$dec   = false !== strpos( $tokens[ $i ], '&#' ) ? self::decode_ascii_entities( $tokens[ $i ] ) : $tokens[ $i ];
				$map[] = array( $i, strlen( $flat ), $dec, $dec !== $tokens[ $i ] );
				$flat .= $dec;
			}
			$run = array();
			if ( false === strpos( $flat, '@' ) ) {
				return;
			}
			$ranges = array();
			foreach ( array( self::EMAIL_FWD, self::EMAIL_REV ) as $re ) {
				if ( preg_match_all( $re, $flat, $mm, PREG_OFFSET_CAPTURE ) ) {
					foreach ( $mm[0] as $hit ) {
						$ranges[] = array( $hit[1], $hit[1] + strlen( $hit[0] ) );
					}
				}
			}
			if ( ! $ranges ) {
				return;
			}
			usort(
				$ranges,
				static function ( $a, $b ) {
					return $a[0] - $b[0];
				}
			);
			$merged = array();
			foreach ( $ranges as $r ) {
				$last = count( $merged ) - 1;
				if ( $last >= 0 && $r[0] <= $merged[ $last ][1] ) {
					$merged[ $last ][1] = max( $merged[ $last ][1], $r[1] );
				} else {
					$merged[] = $r;
				}
			}
			foreach ( $map as $m ) {
				list( $i, $start, $dec, $had ) = $m;
				$end                           = $start + strlen( $dec );
				$cuts                          = array();
				foreach ( $merged as $r ) {
					$a = max( $start, $r[0] );
					$b = min( $end, $r[1] );
					if ( $a < $b ) {
						$cuts[] = array( $a - $start, $b - $start );
					}
				}
				if ( ! $cuts ) {
					continue;
				}
				$new = '';
				$pos = 0;
				foreach ( $cuts as $c ) {
					$part         = substr( $dec, $c[0], $c[1] - $c[0] );
					$key          = "\x02" . ( 9000 + count( $kept ) ) . "\x03";
					$kept[ $key ] = ( $had && function_exists( 'antispambot' ) ) ? antispambot( $part ) : $part;
					$new         .= substr( $dec, $pos, $c[0] - $pos ) . $key;
					$pos          = $c[1];
				}
				$tokens[ $i ] = $new . substr( $dec, $pos );
			}
		};
		foreach ( $tokens as $i => $tok ) {
			if ( '' === $tok ) {
				continue;
			}
			if ( '<' !== $tok[0] ) {
				$run[] = $i;
				continue;
			}
			if ( preg_match( '~^</?(?:' . self::EMAIL_INLINE_TAGS . ')\b~i', $tok ) || 0 === strpos( $tok, '<!--' ) ) {
				continue; // Inline tag: the run goes on.
			}
			$flush();
		}
		$flush();
		return $tokens;
	}

	/**
	 * Does a <meta> name/property hold human-readable text?
	 * Besides the known list: any Open Graph / X (Twitter) / article / product text field,
	 * e.g. twitter:text:title (Jetpack) or og:image:alt.
	 *
	 * @param string $name Lowercase name.
	 * @return bool
	 */
	protected static function is_text_meta( $name ) {
		if ( in_array( $name, self::META_NAMES, true ) ) {
			return true;
		}
		return (bool) preg_match( '~^(og|twitter|article|product|book|profile|video|music|place|business):[a-z0-9_:.-]*(title|description|alt|site_name|section|tag|label\d*|headline)$~', $name );
	}

	/**
	 * Is void element?
	 *
	 * @param string $name Tag name.
	 * @return bool
	 */
	protected static function is_void( $name ) {
		return in_array( $name, self::VOID_TAGS, true );
	}

	/**
	 * Does the tag carry a "do not transliterate" marker?
	 *
	 * @param string $tag Tag HTML.
	 * @return bool
	 */
	protected function has_skip_marker( $tag ) {
		if ( preg_match( '~\stranslate\s*=\s*["\']?no\b~i', $tag ) || preg_match( '~\sdata-(nwp-pismo-skip|no-translation|no-dynamic-translation)\b~i', $tag ) ) {
			return true;
		}
		if ( preg_match( '~\slang\s*=\s*["\']?([a-zA-Z-]+)~i', $tag, $lm ) ) {
			$lang = strtolower( $lm[1] );
			if ( 0 !== strpos( $lang, 'sr' ) && 0 !== strpos( $lang, 'bs' ) && 0 !== strpos( $lang, 'me' ) && 0 !== strpos( $lang, 'cnr' ) ) {
				return true;
			}
		}
		if ( preg_match( '~\sclass\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $tag, $cm ) ) {
			$classes = preg_split( '/\s+/', trim( $cm[1] . ( isset( $cm[2] ) ? $cm[2] : '' ) . ( isset( $cm[3] ) ? $cm[3] : '' ) ) );
			if ( array_intersect( $classes, $this->skip_classes ) || in_array( 'nwp-pismo-skip-' . $this->script, $classes, true ) ) {
				return true; // nwp-pismo-skip-cir: never converted to Cyrillic (comments in "Cyrillic → Latin only" mode).
			}
			// Language switchers of multilingual plugins: language names are never transliterated.
			if ( preg_match( '/(^|\s)(wpml-ls|lang-item|trp-language|trp-ls|trp-floater|weglot|wg-|pll-|glink|gt_|gtranslate|language-switcher|lang-switcher|qtranxs)/i', implode( ' ', $classes ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Convert human-readable attributes inside an opening tag.
	 *
	 * @param string $tag  Tag HTML.
	 * @param string $name Tag name.
	 * @return string
	 */
	protected function convert_attributes( $tag, $name ) {
		if ( false === strpos( $tag, '=' ) ) {
			return $tag;
		}
		$attrs = self::TEXT_ATTRS;
		if ( 'meta' === $name ) {
			if ( ! preg_match( '~\s(?:name|property|itemprop)\s*=\s*["\']?([^"\'\s>]+)~i', $tag, $mm ) || ! self::is_text_meta( strtolower( $mm[1] ) ) ) {
				return $tag;
			}
			$attrs = array( 'content' );
		} elseif ( 'input' === $name ) {
			if ( preg_match( '~\stype\s*=\s*["\']?(submit|button|reset)\b~i', $tag ) ) {
				$attrs[] = 'value';
			}
		} elseif ( 'button' === $name || 'option' === $name ) {
			// Button value / option value are data, not text.
			$attrs = self::TEXT_ATTRS;
		} elseif ( 'img' === $name || 'a' === $name || 'abbr' === $name || 'area' === $name ) {
			$attrs = self::TEXT_ATTRS;
		}

		// data-prefix / data-postfix / data-suffix are human text only on counters (GreenShift and similar:
		// data-start / data-end or a "counter" class). Themes use them as CSS hooks (Blocksy data-prefix="blog",
		// Font Awesome data-prefix="fas") – converting those breaks the layout.
		if ( false !== stripos( $tag, 'data-prefix' ) || false !== stripos( $tag, 'data-postfix' ) || false !== stripos( $tag, 'data-suffix' ) ) {
			if ( ! preg_match( '~\sdata-(?:start|end|duration)\s*=|counter~i', $tag ) ) {
				$attrs = array_values( array_diff( $attrs, array( 'data-prefix', 'data-postfix', 'data-suffix' ) ) );
			}
		}
		$regex = '~(\s(?:' . implode( '|', array_map( 'preg_quote', $attrs ) ) . ')\s*=\s*)("([^"]*)"|\'([^\']*)\')~i';
		return preg_replace_callback(
			$regex,
			function ( $m ) {
				$q   = $m[2][0];
				$val = ( '"' === $q ) ? $m[3] : $m[4];
				return $m[1] . $q . $this->text( $val ) . $q;
			},
			$tag
		);
	}
}
