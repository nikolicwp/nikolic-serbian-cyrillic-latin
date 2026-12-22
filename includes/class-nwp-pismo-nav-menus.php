<?php
/**
 * Appearance → Menus: a "Cyrillic and Latin" box with ready-made script switcher items
 * (and the same items in the Customizer). The items are links with the address
 * #pismo, #pismo-cir or #pismo-lat, which the site turns into the switcher.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menu items for the script switcher.
 */
class NWP_Pismo_Nav_Menus {

	/** Box ID on the Menus screen. */
	const BOX = 'nwp-pismo-nav-menu';

	/** User meta: the box has been shown to this user once (after that, Screen Options decide). */
	const SHOWN = 'nwp_pismo_menu_box_shown';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'load-nav-menus.php', array( $this, 'register_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'show_box_once' ) );
		add_filter( 'wp_setup_nav_menu_item', array( $this, 'type_label' ) );
		add_filter( 'customize_nav_menu_available_item_types', array( $this, 'customizer_types' ) );
		add_filter( 'customize_nav_menu_available_items', array( $this, 'customizer_items' ), 10, 4 );
	}

	/**
	 * The items: address => title.
	 *
	 * @return array
	 */
	public static function items() {
		return array(
			'#pismo'     => array(
				'title' => __( 'Script switcher', 'nikolic-serbian-cyrillic-latin' ),
				'label' => __( 'Switcher: link to the other script', 'nikolic-serbian-cyrillic-latin' ),
			),
			'#pismo-cir' => array(
				'title' => NWP_Pismo_Settings::get( 'label_cir' ),
				/* translators: %s: label of the Cyrillic link, e.g. Ћирилица */
				'label' => sprintf( __( 'Always Cyrillic: %s', 'nikolic-serbian-cyrillic-latin' ), NWP_Pismo_Settings::get( 'label_cir' ) ),
			),
			'#pismo-lat' => array(
				'title' => NWP_Pismo_Settings::get( 'label_lat' ),
				/* translators: %s: label of the Latin link, e.g. Latinica */
				'label' => sprintf( __( 'Always Latin: %s', 'nikolic-serbian-cyrillic-latin' ), NWP_Pismo_Settings::get( 'label_lat' ) ),
			),
		);
	}

	/**
	 * Is this a switcher item address?
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_switch_url( $url ) {
		return is_string( $url ) && (bool) preg_match( '~^#(pismo|nwp-pismo-prekidac)(?:-(lat|cir))?$~', trim( $url ) );
	}

	/**
	 * Register the box on Appearance → Menus.
	 */
	public function register_box() {
		add_meta_box( self::BOX, __( 'Script switcher', 'nikolic-serbian-cyrillic-latin' ), array( $this, 'box' ), 'nav-menus', 'side', 'default' );
	}

	/**
	 * Shown by default: WordPress hides new boxes on the Menus screen for users who never
	 * changed Screen Options. Unhide ours once; afterwards the checkbox in Screen Options decides.
	 *
	 * @param string $hook The admin screen.
	 */
	public function show_box_once( $hook = '' ) {
		if ( 'nav-menus.php' !== $hook ) {
			return;
		}
		$user = get_current_user_id();
		if ( ! $user || get_user_meta( $user, self::SHOWN, true ) ) {
			return;
		}
		$hidden = get_user_option( 'metaboxhidden_nav-menus', $user );
		if ( is_array( $hidden ) && in_array( self::BOX, $hidden, true ) ) {
			update_user_meta( $user, 'metaboxhidden_nav-menus', array_values( array_diff( $hidden, array( self::BOX ) ) ) );
			// This page is already being built: show the box right away as well.
			wp_add_inline_script( 'nav-menu', 'document.addEventListener("DOMContentLoaded",function(){var b=document.getElementById(' . wp_json_encode( self::BOX, JSON_HEX_TAG | JSON_HEX_AMP ) . '),c=document.getElementById(' . wp_json_encode( self::BOX . '-hide', JSON_HEX_TAG | JSON_HEX_AMP ) . ');if(b){b.classList.remove("hide-if-js");b.style.display="";}if(c){c.checked=true;}});' );
		}
		update_user_meta( $user, self::SHOWN, 1 );
	}

	/**
	 * Box content (same markup as the other boxes, so WordPress adds the items itself).
	 */
	public function box() {
		global $_nav_menu_placeholder, $nav_menu_selected_id;
		$_nav_menu_placeholder = 0 > $_nav_menu_placeholder ? $_nav_menu_placeholder : -1; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		?>
		<div id="nwp-pismo-menu-items" class="posttypediv">
			<p class="description"><?php esc_html_e( 'Adds the script switcher to this menu. On the site the item links to the same page in the other script.', 'nikolic-serbian-cyrillic-latin' ); ?></p>
			<div id="tabs-panel-nwp_pismo" class="tabs-panel tabs-panel-active">
				<ul class="categorychecklist form-no-clear">
					<?php
					foreach ( self::items() as $url => $item ) :
						$i = --$_nav_menu_placeholder; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
						?>
						<li>
							<label class="menu-item-title">
								<input type="checkbox" class="menu-item-checkbox" name="menu-item[<?php echo (int) $i; ?>][menu-item-object-id]" value="<?php echo (int) $i; ?>" /> <span class="nwp-pismo-skip"><?php echo esc_html( $item['label'] ); ?></span>
							</label>
							<input type="hidden" class="menu-item-type" name="menu-item[<?php echo (int) $i; ?>][menu-item-type]" value="custom" />
							<input type="hidden" class="menu-item-title" name="menu-item[<?php echo (int) $i; ?>][menu-item-title]" value="<?php echo esc_attr( $item['title'] ); ?>" />
							<input type="hidden" class="menu-item-url" name="menu-item[<?php echo (int) $i; ?>][menu-item-url]" value="<?php echo esc_attr( $url ); ?>" />
							<input type="hidden" class="menu-item-classes" name="menu-item[<?php echo (int) $i; ?>][menu-item-classes]" value="" />
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<p class="button-controls wp-clearfix" data-items-type="nwp-pismo-menu-items">
				<span class="list-controls hide-if-no-js">
					<input type="checkbox" id="nwp-pismo-menu-items-select-all" class="select-all" />
					<label for="nwp-pismo-menu-items-select-all"><?php esc_html_e( 'Select All', 'nikolic-serbian-cyrillic-latin' ); ?></label>
				</span>
				<span class="add-to-menu">
					<input type="submit" <?php wp_nav_menu_disabled_check( $nav_menu_selected_id ); ?> class="button submit-add-to-menu right" value="<?php esc_attr_e( 'Add to Menu', 'nikolic-serbian-cyrillic-latin' ); ?>" name="add-nwp-pismo-menu-item" id="submit-nwp-pismo-menu-items" />
					<span class="spinner"></span>
				</span>
			</p>
		</div>
		<?php
	}

	/**
	 * In the menu editor the item says "Cyrillic and Latin" instead of "Custom Link".
	 *
	 * @param object $item Menu item.
	 * @return object
	 */
	public function type_label( $item ) {
		if ( is_object( $item ) && isset( $item->type, $item->url ) && 'custom' === $item->type && self::is_switch_url( $item->url ) ) {
			$item->type_label = __( 'Cyrillic and Latin', 'nikolic-serbian-cyrillic-latin' );
		}
		return $item;
	}

	/**
	 * Customizer → Menus → Add items: a "Cyrillic and Latin" section.
	 *
	 * @param array $types Item types.
	 * @return array
	 */
	public function customizer_types( $types ) {
		$types[] = array(
			'title'      => __( 'Script switcher', 'nikolic-serbian-cyrillic-latin' ),
			'type_label' => __( 'Cyrillic and Latin', 'nikolic-serbian-cyrillic-latin' ),
			'type'       => 'nwp_pismo',
			'object'     => 'nwp_pismo',
		);
		return $types;
	}

	/**
	 * Items of the Customizer section (added as custom links).
	 *
	 * @param array  $items  Items.
	 * @param string $type   Type.
	 * @param string $object_name Object.
	 * @param int    $page   Page.
	 * @return array
	 */
	public function customizer_items( $items, $type, $object_name, $page ) {
		if ( 'nwp_pismo' !== $type || 0 < (int) $page ) {
			return $items;
		}
		$n = 0;
		foreach ( self::items() as $url => $item ) {
			$items[] = array(
				'id'         => 'nwp-pismo-' . ( ++$n ),
				'title'      => $item['title'],
				'type'       => 'custom',
				'type_label' => __( 'Cyrillic and Latin', 'nikolic-serbian-cyrillic-latin' ),
				'object'     => 'custom',
				'url'        => $url,
			);
		}
		return $items;
	}
}
