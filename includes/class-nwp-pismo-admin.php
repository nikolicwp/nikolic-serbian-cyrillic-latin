<?php
/**
 * Admin: the screens of the plugin (Settings, Dictionary, Tools, User guide), its notices, the user
 * profile option and the block editor tools.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class NWP_Pismo_Admin {

	const PAGE = 'nwp-pismo';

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
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'menu_icon_css' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( NWP_PISMO_FILE ), array( $this, 'action_links' ) );
		add_action( 'show_user_profile', array( $this, 'profile_field' ) );
		add_action( 'edit_user_profile', array( $this, 'profile_field' ) );
		add_action( 'personal_options_update', array( $this, 'save_profile_field' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_profile_field' ) );
		add_action( 'update_option_' . NWP_Pismo_Settings::OPTION, array( $this, 'settings_updated' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
		add_action( 'admin_post_nwp_pismo_wc_bases', array( __CLASS__, 'handle_wc_bases' ) );
		add_action( 'admin_post_nwp_pismo_dismiss_setup', array( __CLASS__, 'handle_dismiss_setup' ) );
		add_action( 'admin_post_nwp_pismo_dict_add', array( 'NWP_Pismo_Admin_Dictionary', 'handle_add' ) );
		add_action( 'admin_post_nwp_pismo_dict_export', array( 'NWP_Pismo_Admin_Dictionary', 'handle_export' ) );
		add_action( 'admin_post_nwp_pismo_dict_import', array( 'NWP_Pismo_Admin_Dictionary', 'handle_import' ) );
		add_filter( 'set_screen_option_nwp_pismo_words_per_page', array( __CLASS__, 'per_page' ), 10, 3 );
		add_filter( 'set_screen_option_nwp_pismo_scan_per_page', array( __CLASS__, 'per_page' ), 10, 3 );
		add_action( 'admin_notices', array( __CLASS__, 'wc_bases_notice' ) );
		add_action( 'admin_notices', array( __CLASS__, 'setup_notice' ) );
		add_action( 'admin_notices', array( __CLASS__, 'attention_notices' ) );
		new NWP_Pismo_Health();
	}

	/**
	 * Switcher styles.
	 *
	 * @return array
	 */
	public static function switcher_styles() {
		return array(
			'links'    => __( 'Links (Ћирилица | Latinica)', 'nikolic-serbian-cyrillic-latin' ),
			'pill'     => __( 'Pill buttons', 'nikolic-serbian-cyrillic-latin' ),
			'toggle'   => __( 'Single link to the other script', 'nikolic-serbian-cyrillic-latin' ),
			'dropdown' => __( 'Dropdown', 'nikolic-serbian-cyrillic-latin' ),
		);
	}

	/**
	 * Menu.
	 */
	public function menu() {
		$name = __( 'Cyrillic and Latin', 'nikolic-serbian-cyrillic-latin' );
		add_menu_page( $name, $name, 'manage_options', self::PAGE, '__return_null', 'none', 81 );
		// Each screen is a page of its own, with its own title; the first one is the menu item itself.
		foreach ( self::screens() as $key => $label ) {
			$hook                = add_submenu_page(
				self::PAGE,
				$label . ' ‹ ' . $name,
				$label,
				'manage_options',
				self::PAGES[ $key ],
				function () use ( $key ) {
					$this->page( $key );
				}
			);
			self::$hooks[ $key ] = $hook;
			add_action(
				'load-' . $hook,
				static function () use ( $key ) {
					self::load_screen( $key );
				}
			);
		}
	}

	/** Address (page=) of each screen of the plugin. */
	const PAGES = array(
		'settings'   => 'nwp-pismo',
		'dictionary' => 'nwp-pismo-dictionary',
		'tools'      => 'nwp-pismo-tools',
		'help'       => 'nwp-pismo-help',
	);

	/**
	 * Screen hooks WordPress gave the pages: key => hook suffix.
	 *
	 * @var array
	 */
	protected static $hooks = array();

	/**
	 * The hook suffix (screen id) WordPress gave a screen of the plugin, or ''.
	 *
	 * @param string $key Screen: settings, dictionary, tools or help.
	 * @return string
	 */
	public static function hook( $key ) {
		return isset( self::$hooks[ $key ] ) ? self::$hooks[ $key ] : '';
	}

	/**
	 * The screen of the plugin with this id (hook suffix), or ''.
	 *
	 * @param string $id Screen id or hook suffix.
	 * @return string
	 */
	public static function screen_key( $id ) {
		$key = array_search( (string) $id, self::$hooks, true );
		return false === $key ? '' : $key;
	}

	/**
	 * The screens of the plugin: key => label.
	 *
	 * @return array
	 */
	public static function screens() {
		return array(
			'settings'   => __( 'Settings', 'nikolic-serbian-cyrillic-latin' ),
			'dictionary' => __( 'Dictionary', 'nikolic-serbian-cyrillic-latin' ),
			'tools'      => __( 'Tools', 'nikolic-serbian-cyrillic-latin' ),
			'help'       => __( 'User guide', 'nikolic-serbian-cyrillic-latin' ),
		);
	}

	/** The mark of the plugin: a badge with „ЋL“ (20×20, one colour, letters as outlines). */
	const ICON_PATH = 'M4.5 1.5H15.5A3.5 3.5 0 0 1 19 5V15A3.5 3.5 0 0 1 15.5 18.5H4.5A3.5 3.5 0 0 1 1 15V5A3.5 3.5 0 0 1 4.5 1.5ZM8.44 9.01Q9.52 9.01 10.09 9.68Q10.66 10.34 10.66 11.62V14.2H8.5V13.58V12.65Q8.5 11.82 8.46 11.52Q8.43 11.21 8.34 11.06Q8.22 10.86 8.02 10.75Q7.81 10.65 7.56 10.65H5.51V14.2H3.35V7.45H1.54V5.82H8.29V7.45H5.51V9.01ZM12.24 5.82H14.4V12.57H18.2V14.2H12.24Z';

	/**
	 * The mark as an SVG image (the shape of the mask in menu_icon_css()).
	 *
	 * @param string $fill Colour of the shape (the fallback without masks is grey).
	 * @return string data: URI of the SVG.
	 */
	public static function menu_icon( $fill = '#a7aaad' ) {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="' . $fill . '" fill-rule="evenodd" d="' . self::ICON_PATH . '"/></svg>';
		return 'data:image/svg+xml,' . rawurlencode( $svg );
	}

	/**
	 * The menu item has no picture ('none'): a picture would take the colours of the admin scheme
	 * only after the page loaded (black first). This style in the head of every admin page draws
	 * the icon as a mask in the colour of the menu text, like the icons of WordPress itself.
	 */
	public static function menu_icon_css() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// By the address too: a plugin that rearranges the menu may change the id of the item.
		$sel  = static function ( $suffix ) {
			return '#adminmenu #toplevel_page_' . self::PAGE . ' div.wp-menu-image' . $suffix . ',#adminmenu a.menu-top[href$="page=' . self::PAGE . '"] div.wp-menu-image' . $suffix;
		};
		$mask = self::menu_icon( '#000' );
		$css  = $sel( ':before' ) . '{content:"";display:block;box-sizing:border-box;width:20px;height:20px;padding:0;margin:7px auto 0;background-color:currentColor;-webkit-mask:url("' . $mask . '") center/20px 20px no-repeat;mask:url("' . $mask . '") center/20px 20px no-repeat}';
		$css .= '@supports not ((mask-image:url("")) or (-webkit-mask-image:url(""))){' . $sel( ':before' ) . '{background:url("' . self::menu_icon() . '") center/20px 20px no-repeat}}';
		$css .= '@media (forced-colors:active){' . $sel( ':before' ) . '{forced-color-adjust:none;background-color:LinkText}}';
		wp_add_inline_style( 'common', $css ); // The style of every admin screen, which the menu needs anyway.
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'nikolic-serbian-cyrillic-latin' ) . '</a>' );
		return $links;
	}

	/**
	 * Register setting.
	 */
	public function register_settings() {
		register_setting(
			'nwp_pismo',
			NWP_Pismo_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Every write of the settings option. The Settings form marks its values ("form"): there an
	 * empty checkbox means off. Any other write (the plugin itself, an import, WP-CLI, other code)
	 * may hold only some values, and what is missing is the default.
	 *
	 * @param mixed $in Value written.
	 * @return array
	 */
	public function sanitize_settings( $in ) {
		if ( is_array( $in ) && ! empty( $in['form'] ) ) {
			// The first save of a new installation is the owner's go: from now on the plugin works.
			delete_option( NWP_Pismo::PENDING );
			return NWP_Pismo_Settings::from_form( $in );
		}
		return NWP_Pismo_Settings::from_code( $in );
	}

	/**
	 * After settings change: flush caches of popular page-cache plugins.
	 *
	 * @param mixed $old Old value.
	 * @param mixed $new_value New value.
	 */
	public function settings_updated( $old, $new_value ) {
		$this->p->reset();
		self::purge_page_caches();
		// Switching the Latin address bases on or off changes the rewrite rules; with the option off
		// NWP_Pismo_Bases no longer runs, so the rules are dropped here and rebuilt on the next request.
		// Only changed values are stored: a missing key is the default (on).
		$d   = NWP_Pismo_Settings::defaults();
		$was = ! empty( array_merge( $d, is_array( $old ) ? $old : array() )['latin_bases'] );
		$is  = ! empty( array_merge( $d, is_array( $new_value ) ? $new_value : array() )['latin_bases'] );
		if ( $was !== $is ) {
			delete_option( 'rewrite_rules' );
		}
	}

	/**
	 * Purge full-page caches of common plugins.
	 */
	public static function purge_page_caches() {
		self::refresh_cache_configs();
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache(); // WP Super Cache.
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain(); // WP Rocket.
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all(); // W3 Total Cache.
		}
		if ( function_exists( 'WP_Optimize' ) && is_object( WP_Optimize() ) && method_exists( WP_Optimize(), 'get_page_cache' ) ) {
			$wpo = WP_Optimize()->get_page_cache();
			if ( is_object( $wpo ) && method_exists( $wpo, 'purge' ) ) {
				$wpo->purge(); // WP-Optimize 3.x / 4.x.
			}
		} elseif ( class_exists( 'WPO_Page_Cache' ) && method_exists( 'WPO_Page_Cache', 'delete_cache' ) ) {
			WPO_Page_Cache::delete_cache(); // Older WP-Optimize.
		}
		if ( has_action( 'litespeed_purge_all' ) ) {
			do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache API.
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache(); // SiteGround.
		}
		if ( function_exists( 'wpfc_clear_all_cache' ) ) {
			wpfc_clear_all_cache( true ); // WP Fastest Cache.
		}
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- public APIs of other plugins.
		if ( has_action( 'cache_enabler_clear_complete_cache' ) ) {
			do_action( 'cache_enabler_clear_complete_cache' ); // Cache Enabler.
		}
		if ( has_action( 'breeze_clear_all_cache' ) ) {
			do_action( 'breeze_clear_all_cache' ); // Breeze.
		}
		if ( has_action( 'wphb_clear_page_cache' ) ) {
			do_action( 'wphb_clear_page_cache' ); // Hummingbird.
		}
		if ( has_action( 'rt_nginx_helper_purge_all' ) ) {
			do_action( 'rt_nginx_helper_purge_all' ); // Nginx Helper.
		}
		// phpcs:enable
		do_action( 'nwp_pismo_purge_cache' );
	}

	/**
	 * Cache plugins that keep their own config file: rewrite it, so the list of cookies
	 * the cache varies on (cookie mode) follows the current settings of the plugin.
	 */
	public static function refresh_cache_configs() {
		if ( class_exists( 'WPO_Cache_Config' ) && method_exists( 'WPO_Cache_Config', 'instance' ) ) {
			$cfg = WPO_Cache_Config::instance();
			if ( is_object( $cfg ) && method_exists( $cfg, 'get' ) && method_exists( $cfg, 'update' ) ) {
				$current = $cfg->get();
				$wanted  = NWP_Pismo_Frontend::cache_cookies( isset( $current['wpo_cache_cookies'] ) ? (array) $current['wpo_cache_cookies'] : array() );
				$have    = isset( $current['wpo_cache_cookies'] ) ? (array) $current['wpo_cache_cookies'] : array();
				sort( $wanted );
				sort( $have );
				if ( $wanted !== $have && ! empty( $current['enable_page_caching'] ) ) {
					$cfg->update( $current, true ); // WP-Optimize recomputes the cookie list from the filter.
				}
			}
		}
		if ( function_exists( 'rocket_generate_config_file' ) ) {
			rocket_generate_config_file(); // WP Rocket.
		}
	}

	/**
	 * Assets for our screens.
	 *
	 * @param string $hook Hook suffix.
	 */
	public function assets( $hook ) {
		$tab = self::screen_key( $hook );
		if ( '' === $tab ) {
			return;
		}
		wp_enqueue_style( 'nwp-pismo-admin', NWP_Pismo::asset( 'css/admin.css' ), array(), NWP_PISMO_VERSION );
		// Only the tools that need a script have one: the scan of Check words, and the tools of Tools.
		$own = function ( $handle ) {
			wp_enqueue_script( 'nwp-pismo-' . $handle, NWP_Pismo::asset( 'js/' . $handle . '.js' ), array( 'wp-api-fetch', 'wp-i18n' ), NWP_PISMO_VERSION, true );
			wp_set_script_translations( 'nwp-pismo-' . $handle, 'nikolic-serbian-cyrillic-latin' );
		};
		if ( 'dictionary' === $tab && isset( $_GET['sec'] ) && 'scan' === $_GET['sec'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$own( 'dictionary' );
		} elseif ( 'tools' === $tab ) {
			$own( 'tools' );
			$own( 'fonts' );
		}
	}

	/**
	 * Before a screen of the plugin is drawn: the "Help" tab of WordPress, and Screen Options and the
	 * list actions of the Dictionary.
	 *
	 * @param string $tab Screen.
	 */
	public static function load_screen( $tab ) {
		$texts  = array(
			'settings'   => __( 'Choose the script of the site, the switcher for visitors, page addresses and what is transliterated, then click "Save Changes". Nothing on the site changes before the first save.', 'nikolic-serbian-cyrillic-latin' ),
			'dictionary' => __( 'My dictionary holds your decisions about words: exceptions, words that stay in Latin, protected names and checked words. Check words on your site lists the words of your content that are not in the Serbian dictionary, so you can decide about each one.', 'nikolic-serbian-cyrillic-latin' ),
			'tools'      => __( 'Change Cyrillic page addresses to Latin, transliterate stored content, test the transliteration, check the fonts of your theme, move settings to another site and clear the page cache.', 'nikolic-serbian-cyrillic-latin' ),
			'help'       => __( 'The complete user guide of the plugin, chapter by chapter.', 'nikolic-serbian-cyrillic-latin' ),
		);
		$screen = get_current_screen();
		$screen->add_help_tab(
			array(
				'id'      => 'nwp-pismo-overview',
				'title'   => __( 'Overview', 'nikolic-serbian-cyrillic-latin' ),
				'content' => '<p>' . esc_html( $texts[ $tab ] ) . '</p>',
			)
		);
		$screen->set_help_sidebar(
			'<p><strong>' . esc_html__( 'For more information:', 'nikolic-serbian-cyrillic-latin' ) . '</strong></p>' .
			'<p><a href="' . esc_url( self::screen_url( 'help' ) ) . '">' . esc_html__( 'User guide', 'nikolic-serbian-cyrillic-latin' ) . '</a></p>' .
			'<p><a href="https://wordpress.org/support/plugin/nikolic-serbian-cyrillic-latin/" target="_blank" rel="noopener">' . esc_html__( 'Support forum', 'nikolic-serbian-cyrillic-latin' ) . '</a></p>'
		);
		if ( 'settings' === $tab ) {
			NWP_Pismo_Admin_Settings::help_tabs();
		}
		if ( 'dictionary' === $tab ) {
			NWP_Pismo_Admin_Dictionary::load();
		}
	}

	/**
	 * Screen Options: the number of rows of a Dictionary list is saved.
	 *
	 * @param mixed  $keep   Value WordPress would keep.
	 * @param string $option Option.
	 * @param mixed  $value  Value sent.
	 * @return int|mixed
	 */
	public static function per_page( $keep, $option, $value ) {
		return in_array( $option, array( 'nwp_pismo_words_per_page', 'nwp_pismo_scan_per_page' ), true ) ? max( 1, min( 999, (int) $value ) ) : $keep;
	}

	/**
	 * Block editor tools (post editor only).
	 */
	public function editor_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base ) {
			return;
		}
		$deps = array( 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-hooks', 'wp-compose', 'wp-block-editor', 'wp-blocks', 'wp-api-fetch', 'wp-i18n', 'wp-notices' );
		if ( wp_script_is( 'wp-editor', 'registered' ) ) {
			$deps[] = 'wp-editor';
		}
		if ( wp_script_is( 'wp-edit-post', 'registered' ) ) {
			$deps[] = 'wp-edit-post';
		}
		wp_enqueue_script( 'nwp-pismo-editor', NWP_Pismo::asset( 'js/editor.js' ), $deps, NWP_PISMO_VERSION, true );
		wp_set_script_translations( 'nwp-pismo-editor', 'nikolic-serbian-cyrillic-latin' );
	}

	/* ------------------------------------------------------------------
	 * Profile
	 * ------------------------------------------------------------------ */

	/**
	 * Profile field: admin script.
	 *
	 * @param WP_User $user User.
	 */
	public function profile_field( $user ) {
		$val = get_user_meta( $user->ID, 'nwp_pismo_admin_script', true );
		?>
		<h2><?php esc_html_e( 'Dashboard script', 'nikolic-serbian-cyrillic-latin' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="nwp_pismo_admin_script"><?php esc_html_e( 'Show the Serbian dashboard in', 'nikolic-serbian-cyrillic-latin' ); ?></label></th>
				<td>
					<select name="nwp_pismo_admin_script" id="nwp_pismo_admin_script">
						<option value="" <?php selected( $val, '' ); ?>><?php esc_html_e( 'Site default', 'nikolic-serbian-cyrillic-latin' ); ?></option>
						<option value="cir" <?php selected( $val, 'cir' ); ?>>Ћирилица</option>
						<option value="lat" <?php selected( $val, 'lat' ); ?>>Latinica</option>
					</select>
					<p class="description"><?php esc_html_e( 'Applies when your language is Serbian (sr_RS), whose translation is written in Cyrillic.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
					<?php wp_nonce_field( 'nwp_pismo_profile', 'nwp_pismo_profile_nonce' ); ?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save profile field.
	 *
	 * @param int $user_id User ID.
	 */
	public function save_profile_field( $user_id ) {
		if ( ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['nwp_pismo_profile_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nwp_pismo_profile_nonce'] ), 'nwp_pismo_profile' ) ) {
			return;
		}
		$v = isset( $_POST['nwp_pismo_admin_script'] ) ? sanitize_key( $_POST['nwp_pismo_admin_script'] ) : '';
		if ( in_array( $v, array( 'lat', 'cir' ), true ) ) {
			update_user_meta( $user_id, 'nwp_pismo_admin_script', $v );
		} else {
			delete_user_meta( $user_id, 'nwp_pismo_admin_script' );
		}
	}


	/* ------------------------------------------------------------------
	 * Page
	 * ------------------------------------------------------------------ */

	/**
	 * A screen of the plugin: its title, the button to the other version of the site, its content.
	 *
	 * @param string $tab Screen.
	 */
	public function page( $tab ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$view = self::other_version_link();
		?>
		<div class="wrap nwp-pismo-wrap">
			<h1 class="wp-heading-inline"><?php echo esc_html( self::screens()[ $tab ] ); ?></h1>
			<?php if ( $view ) : ?>
				<a href="<?php echo esc_url( $view[0] ); ?>" class="page-title-action" target="_blank" rel="noopener"><?php echo esc_html( $view[1] ); ?></a>
			<?php endif; ?>
			<hr class="wp-header-end">
			<?php
			// Each screen has its own class, read only while it is open.
			$nwp_pismo_view = 'NWP_Pismo_Admin_' . ucfirst( $tab );
			( new $nwp_pismo_view( $this->p ) )->render();
			?>
		</div>
		<?php
	}

	/**
	 * The home page in the other script, for the button next to the title (none while the plugin
	 * waits for its first save or when the whole site is in one script).
	 *
	 * @return array|null [ URL, label ]
	 */
	protected static function other_version_link() {
		if ( NWP_Pismo::setup_pending() || NWP_Pismo_Settings::single_script() ) {
			return null;
		}
		$p     = NWP_Pismo::instance();
		$other = NWP_Pismo::other( NWP_Pismo_Settings::get( 'default_script' ) );
		$url   = ( $p->frontend && method_exists( $p->frontend, 'url_for' ) ) ? $p->frontend->url_for( $other, home_url( '/' ) ) : home_url( '/' );
		return array( $url, 'lat' === $other ? __( 'View the site in Latin', 'nikolic-serbian-cyrillic-latin' ) : __( 'View the site in Cyrillic', 'nikolic-serbian-cyrillic-latin' ) );
	}

	/** User meta: the reminder to save the settings was closed on the Plugins screen. */
	const SETUP_DISMISSED = 'nwp_pismo_setup_dismissed';

	/**
	 * A new installation: nothing changes on the site until the settings are saved once. The reminder
	 * is shown on the plugin's own screens and on the Plugins screen (there it can be closed).
	 */
	public static function setup_notice() {
		if ( ! NWP_Pismo::setup_pending() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen  = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$own     = $screen && '' !== self::screen_key( $screen->id );
		$plugins = $screen && 'plugins' === $screen->id && ! get_user_meta( get_current_user_id(), self::SETUP_DISMISSED, true );
		if ( ! $own && ! $plugins ) {
			return;
		}
		$close = $plugins ? sprintf(
			' <a href="%s">%s</a>',
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nwp_pismo_dismiss_setup' ), 'nwp_pismo_dismiss_setup' ) ),
			esc_html__( 'Hide this notice', 'nikolic-serbian-cyrillic-latin' )
		) : '';
		printf(
			'<div class="notice notice-warning"><p><strong>%s</strong> %s</p><p><a class="button button-primary" href="%s">%s</a>%s</p></div>',
			esc_html__( 'Nikolic Serbian Cyrillic and Latin does not work on the site yet.', 'nikolic-serbian-cyrillic-latin' ),
			esc_html__( 'Review its settings and save them: nothing on your site changes before that.', 'nikolic-serbian-cyrillic-latin' ),
			esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ),
			esc_html__( 'Open settings', 'nikolic-serbian-cyrillic-latin' ),
			$close // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts.
		);
	}

	/**
	 * "Hide this notice" on the Plugins screen: remembered for this user.
	 */
	public static function handle_dismiss_setup() {
		check_admin_referer( 'nwp_pismo_dismiss_setup' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'nikolic-serbian-cyrillic-latin' ), 403 );
		}
		update_user_meta( get_current_user_id(), self::SETUP_DISMISSED, 1 );
		wp_safe_redirect( admin_url( 'plugins.php' ) );
		exit;
	}

	/**
	 * On the plugin's screens: what needs the owner's attention, each with a link to the right place.
	 */
	public static function attention_notices() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || '' === self::screen_key( $screen->id ) || ! current_user_can( 'manage_options' ) || NWP_Pismo::setup_pending() ) {
			return;
		}
		foreach ( self::attention() as $w ) {
			printf(
				'<div class="notice notice-%s"><p>%s <a href="%s">%s</a></p></div>',
				esc_attr( $w[3] ),
				wp_kses(
					$w[0],
					array(
						'a'    => array( 'href' => array() ),
						'code' => array(),
					)
				),
				esc_url( $w[2] ),
				esc_html( $w[1] )
			);
		}
	}

	/**
	 * What needs attention: [ text (may hold <a> and <code>), link label, link URL, error|warning ].
	 *
	 * @return array[]
	 */
	public static function attention() {
		$plugins = admin_url( 'plugins.php' );
		$warn    = array();
		foreach ( NWP_Pismo_Health::conflicting_plugins() as $name ) {
			/* translators: %s: plugin name */
			$warn[] = array( sprintf( __( '%s is active as well. Two transliteration plugins cause double conversion. Deactivate it.', 'nikolic-serbian-cyrillic-latin' ), esc_html( $name ) ), __( 'Plugins', 'nikolic-serbian-cyrillic-latin' ), $plugins, 'error' );
		}
		if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'srlatin/srlatin.php' ) ) {
			$warn[] = array( esc_html__( '"Srpski prevod na latinici" (srlatin) is active. This plugin already does this. Deactivate it.', 'nikolic-serbian-cyrillic-latin' ), __( 'Plugins', 'nikolic-serbian-cyrillic-latin' ), $plugins, 'error' );
		}
		if ( ! NWP_Pismo_Transliterator::dictionary_has( 'trening' ) ) {
			$warn[] = array( esc_html__( 'The Serbian dictionary is missing. Reinstall the plugin.', 'nikolic-serbian-cyrillic-latin' ), __( 'Plugins', 'nikolic-serbian-cyrillic-latin' ), $plugins, 'error' );
		}
		$bad = 'cookie' === NWP_Pismo_Settings::get( 'mode' ) ? NWP_Pismo_Health::active_caches( true ) : array();
		if ( $bad ) {
			/* translators: %s: cache plugin names */
			$warn[] = array( esc_html( sprintf( __( '%s serves one cached copy of the page to everyone, so in cookie mode visitors get the other script. Switch to "Separate URLs" under Settings → Script.', 'nikolic-serbian-cyrillic-latin' ), implode( ', ', $bad ) ) ), __( 'Settings', 'nikolic-serbian-cyrillic-latin' ), self::screen_url( 'settings' ) . '#nwp-pismo-seo', 'error' );
		}
		$wc_pending = NWP_Pismo_Bases::wc_pending();
		if ( $wc_pending ) {
			/* translators: %s: example address such as /производ/ */
			$warn[] = array( sprintf( esc_html__( 'The shop addresses are Cyrillic (%s…): choose in Tools → Page addresses whether to switch them to Latin.', 'nikolic-serbian-cyrillic-latin' ), '<code>/' . esc_html( reset( $wc_pending ) ) . '/</code>' ), __( 'Page addresses', 'nikolic-serbian-cyrillic-latin' ), self::screen_url( 'tools' ) . '#nwp-pismo-addresses', 'warning' );
		}
		// Pairs of images or files without a chosen script: they do nothing yet.
		if ( NWP_Pismo_Settings::get( 'media_versions' ) && class_exists( 'NWP_Pismo_Media' ) ) {
			$loose = NWP_Pismo_Media::unscripted();
			if ( $loose ) {
				$links = array();
				foreach ( array_slice( $loose, 0, 5 ) as $mid ) {
					$links[] = '<a href="' . esc_url( admin_url( 'upload.php?item=' . $mid ) ) . '">' . esc_html( wp_basename( (string) get_attached_file( $mid ) ) ) . '</a>';
				}
				$warn[] = array(
					sprintf(
						/* translators: 1: number of pairs, 2: links to the items */
						esc_html( _n( '%1$d pair of images or files has no script chosen and does nothing until you choose "Cyrillic version" or "Latin version" in the Media Library: %2$s', '%1$d pairs of images or files have no script chosen and do nothing until you choose "Cyrillic version" or "Latin version" in the Media Library: %2$s', count( $loose ), 'nikolic-serbian-cyrillic-latin' ) ),
						count( $loose ),
						implode( ', ', $links ) . ( count( $loose ) > 5 ? ' …' : '' )
					),
					__( 'Media Library', 'nikolic-serbian-cyrillic-latin' ),
					admin_url( 'upload.php' ),
					'warning',
				);
			}
		}
		// Fonts without Cyrillic or č ć š ž đ (last font check).
		foreach ( NWP_Pismo_Fonts::warnings() as $w ) {
			$warn[] = array( esc_html( $w ), __( 'Check fonts', 'nikolic-serbian-cyrillic-latin' ), self::screen_url( 'tools' ) . '#nwp-pismo-fonts', 'warning' );
		}
		$scan  = get_option( NWP_Pismo_Dictionary::OPTION_SCAN, array() );
		$lorem = ! empty( $scan['lorem'] ) ? count( (array) $scan['lorem'] ) : 0;
		if ( $lorem ) {
			/* translators: %d: number of pages */
			$warn[] = array( esc_html( sprintf( _n( '%d page still contains placeholder text (Lorem ipsum).', '%d pages still contain placeholder text (Lorem ipsum).', $lorem, 'nikolic-serbian-cyrillic-latin' ), $lorem ) ), __( 'Check words', 'nikolic-serbian-cyrillic-latin' ), self::screen_url( 'dictionary', array( 'sec' => 'scan' ) ), 'warning' );
		}
		return $warn;
	}

	/**
	 * A checkbox setting, as WordPress writes one: the label, then its explanation under it.
	 *
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param string $desc  Description.
	 */
	protected function checkbox( $key, $label, $desc = '' ) {
		$name = NWP_Pismo_Settings::OPTION . '[' . $key . ']';
		$id   = 'nwp-pismo-' . str_replace( '_', '-', $key );
		?>
		<label for="<?php echo esc_attr( $id ); ?>"><input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( 1, (int) NWP_Pismo_Settings::raw( $key ) ); ?>> <?php echo esc_html( $label ); ?></label><br>
		<?php if ( $desc ) : ?>
			<p class="description"><?php echo esc_html( $desc ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Address of a screen of the plugin.
	 *
	 * @param string $tab  Screen: settings, dictionary, tools or help.
	 * @param array  $args Extra args.
	 * @return string
	 */
	public static function screen_url( $tab, $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::PAGES[ $tab ] ) );
	}

	/**
	 * The rules for page addresses, the same wording everywhere (Tools, Settings).
	 */
	public static function address_rules() {
		?>
		<ul class="ul-disc">
			<li><?php esc_html_e( 'New pages, posts, products and categories automatically get Latin addresses: Услуге → /usluge/.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			<li><?php esc_html_e( 'Existing Cyrillic addresses are never changed automatically, only when you choose it in Tools → Page addresses.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			<li><?php esc_html_e( 'A changed address keeps working: the old address redirects (301) to the new one, so links, bookmarks and Google rankings are kept. It can be undone.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			<li><?php esc_html_e( 'If you change the address of a page by hand, the old address redirects to the new one as well.', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			<li><?php esc_html_e( 'The Latin version of the site uses the same addresses with /lat/ in front: /lat/usluge/ (the Cyrillic version /cir/ when Latin is the default).', 'nikolic-serbian-cyrillic-latin' ); ?></li>
			<li><strong><?php esc_html_e( 'Email addresses, links in texts, phone numbers and codes are never changed.', 'nikolic-serbian-cyrillic-latin' ); ?></strong></li>
		</ul>
		<?php
	}

	/**
	 * Numbers of Cyrillic addresses left and of old addresses that redirect.
	 *
	 * @return array{cyrillic:int,examples:string[],redirects:int}
	 */
	public static function address_counts() {
		global $wpdb;
		$slugs = self::cyrillic_slugs();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- small counts for the admin screen.
		$redirects = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s", NWP_Pismo_Slugs::OLD_SLUG ) )
			+ (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT term_id) FROM {$wpdb->termmeta} WHERE meta_key = %s", NWP_Pismo_Slugs::OLD_SLUG ) );
		// phpcs:enable
		return array(
			'cyrillic'  => (int) $slugs['count'],
			'examples'  => $slugs['examples'],
			'redirects' => $redirects,
		);
	}

	/**
	 * Existing Cyrillic addresses (posts and terms): count and up to three examples.
	 *
	 * @return array{count:int,examples:string[]}
	 */
	public static function cyrillic_slugs() {
		global $wpdb;
		if ( ! NWP_Pismo_Multilingual::content_is_serbian() ) {
			return array(
				'count'    => 0,
				'examples' => array(),
			);
		}
		$types = array_keys( NWP_Pismo_Content::post_types() );
		if ( ! $types ) {
			$types = array( 'post', 'page' );
		}
		// Cyrillic letters are stored percent-encoded: %d0.. / %d1..
		$like1 = '%' . $wpdb->esc_like( '%d0' ) . '%';
		$like2 = '%' . $wpdb->esc_like( '%d1' ) . '%';
		$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- counts for the address tools; $in holds only placeholders.
		$where = $wpdb->prepare(
			"post_status IN ('publish','draft','pending','private','future') AND post_type IN ($in) AND ( LOWER(post_name) LIKE %s OR LOWER(post_name) LIKE %s )",
			array_merge( $types, array( $like1, $like2 ) )
		);
		$posts = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE $where" );
		$ids   = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE $where AND post_status = 'publish' ORDER BY ID ASC LIMIT 3" );
		$terms = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->terms} WHERE LOWER(slug) LIKE %s OR LOWER(slug) LIKE %s",
				$like1,
				$like2
			)
		);
		// phpcs:enable

		$examples = array();
		foreach ( $ids as $id ) {
			$examples[] = urldecode( (string) get_permalink( (int) $id ) );
		}
		return array(
			'count'    => $posts + $terms,
			'examples' => $examples,
		);
	}

	/**
	 * Tools → Shop addresses: the owner's choice.
	 */
	public static function handle_wc_bases() {
		check_admin_referer( 'nwp_pismo_wc_bases' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'nikolic-serbian-cyrillic-latin' ) );
		}
		$to = isset( $_POST['to'] ) && 'cyrillic' === $_POST['to'] ? 'cyrillic' : 'latin';
		NWP_Pismo_Bases::wc_switch( $to );
		self::purge_page_caches();
		wp_safe_redirect( self::screen_url( 'tools', array( 'nwp_pismo_wc' => $to ) ) . '#nwp-pismo-addresses' );
		exit;
	}

	/**
	 * Plugins and Permalinks screens: the shop still has Cyrillic addresses – a decision is waiting.
	 */
	public static function wc_bases_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'options-permalink' ), true ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$pending = NWP_Pismo_Bases::wc_pending();
		if ( ! NWP_Pismo_Settings::get( 'latin_bases' ) || ! function_exists( 'WC' ) || ! $pending ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
			esc_html__( 'Cyrillic and Latin:', 'nikolic-serbian-cyrillic-latin' ),
			/* translators: %s: example address such as /производ/ */
			sprintf( esc_html__( 'your shop uses Cyrillic addresses (%s…). They stay as they are until you choose whether to switch them to Latin.', 'nikolic-serbian-cyrillic-latin' ), '<code>/' . esc_html( reset( $pending ) ) . '/</code>' ),
			esc_url( self::screen_url( 'tools' ) . '#nwp-pismo-addresses' ),
			esc_html__( 'Decide', 'nikolic-serbian-cyrillic-latin' )
		);
	}

	/**
	 * Current state of page addresses.
	 */
	public static function address_status() {
		$c = self::address_counts();
		if ( $c['cyrillic'] ) {
			echo '<div class="notice notice-warning inline"><p><strong>';
			/* translators: %d: number of addresses */
			echo esc_html( sprintf( _n( '%d address is still in Cyrillic.', '%d addresses are still in Cyrillic.', $c['cyrillic'], 'nikolic-serbian-cyrillic-latin' ), $c['cyrillic'] ) );
			echo '</strong>';
			foreach ( $c['examples'] as $ex ) {
				echo ' <code>' . esc_html( $ex ) . '</code>';
			}
			echo '</p></div>';
		} else {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'All page addresses are in Latin.', 'nikolic-serbian-cyrillic-latin' ) . '</p></div>';
		}
		if ( $c['redirects'] ) {
			/* translators: %d: number of addresses */
			echo '<p class="description">' . esc_html( sprintf( _n( '%d old address redirects (301) to its new Latin address.', '%d old addresses redirect (301) to their new Latin addresses.', $c['redirects'], 'nikolic-serbian-cyrillic-latin' ), $c['redirects'] ) ) . '</p>';
		}
	}

	/**
	 * Suggested text for the privacy policy.
	 */
	public static function privacy_policy() {
		$text = '<p>' . implode( ' ', array( esc_html__( 'This site can be read in Cyrillic and Latin script. The chosen script is remembered in the cookie "nwp_pismo" (value "lat" or "cir", valid for one year).', 'nikolic-serbian-cyrillic-latin' ), esc_html__( 'It contains no personal data and is not shared with anyone. For shop orders, the script used at checkout is saved with the order so that emails are sent in the same script.', 'nikolic-serbian-cyrillic-latin' ) ) ) . '</p>';
		wp_add_privacy_policy_content( 'Nikolic Serbian Cyrillic and Latin', wp_kses_post( $text ) );
	}

	/**
	 * Links under the plugin description on the Plugins screen.
	 *
	 * @param array  $links Links.
	 * @param string $file  Plugin file.
	 * @return array
	 */
	public function row_meta( $links, $file ) {
		if ( plugin_basename( NWP_PISMO_FILE ) === $file ) {
			$links[] = '<a href="' . esc_url( self::screen_url( 'help' ) ) . '">' . esc_html__( 'User guide', 'nikolic-serbian-cyrillic-latin' ) . '</a>';
			$links[] = '<a href="' . esc_url( self::screen_url( 'tools' ) ) . '">' . esc_html__( 'Tools', 'nikolic-serbian-cyrillic-latin' ) . '</a>';
		}
		return $links;
	}
}
