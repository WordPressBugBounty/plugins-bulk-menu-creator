<?php
/*
	Plugin Name:	Bulk menu creator
	Plugin URI:		https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/bulk-menu-creator-pro/
	Description:	Create multiple menu items at once
	Version:		9.7
	Author:			KubiQ
	Author URI:		https://kubiq.sk
	Text Domain:	bulk-menu-creator
	Domain Path:	/languages
	License:		GPLv2 or later
*/

defined('ABSPATH') || exit;

class bulk_menu{ // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- existing name
	const VERSION = '9.7';

	private $is_first_visit = false;

	public function __construct(){
		add_action( 'plugins_loaded', array( $this, 'plugins_loaded' ) );
		add_action( 'admin_init', array( $this, 'admin_init' ) );
		add_action( 'load-nav-menus.php', array( $this, 'load_nav_menus' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'filter_plugin_actions' ), 10, 2 );

		add_action( 'wp_ajax_bulk_menu_notice_dismissed', array( $this, 'bulk_menu_notice_dismissed' ) );
		add_action( 'admin_notices', function(){
			if( current_user_can('edit_theme_options') && ! get_option( 'bulk_menu_notice_dismissed', false ) ){
				if( function_exists('get_current_screen') && isset( get_current_screen()->id ) && in_array( get_current_screen()->id, array( 'plugins', 'plugin-install', 'nav-menus' ) ) ){ ?>
					<div class="bulk_menu-notice notice notice-success is-dismissible">
						<p><?php
							/* translators: 1 - link start, 2 - link end */
							printf( esc_html__( 'Thank you for using Bulk menu creator plugin! Please, %1$scheck out our PRO version%2$s, it might interest you and make you more efficient.', 'bulk-menu-creator' ), '<a href="https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/bulk-menu-creator-pro/?self-promo" target="_blank">', '</a>' ); ?>
						</p>
					</div>
					<script>
					jQuery(document).ready(function($){
						$(document).on('click', '.bulk_menu-notice .notice-dismiss', function(){
							$.post( ajaxurl, { action: 'bulk_menu_notice_dismissed', _wpnonce: '<?php echo esc_js( wp_create_nonce('bulk_menu_notice_dismissed') ) ?>' });
						});
					});
					</script><?php
				}
			}
		});
	}

	function bulk_menu_notice_dismissed(){
		if( check_ajax_referer('bulk_menu_notice_dismissed') && current_user_can('edit_theme_options') ){
			update_option( 'bulk_menu_notice_dismissed', 1 );
		}
		wp_die();
	}

	function filter_plugin_actions( $links, $file ){
		array_unshift( $links, '<a href="https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/bulk-menu-creator-pro/" target="_blank" style="font-weight:bold;color:#f00">' . esc_html__( 'PRO version', 'bulk-menu-creator' ) . '</a>' );
		return $links;
	}

	function activate(){
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- runs only once on activation
		$hiddens = $wpdb->get_results("SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = 'metaboxhidden_nav-menus' AND meta_value LIKE '%bulk_menu_creator%'");
		foreach( $hiddens as $hidden ){
			$this->unhide_meta_box( $hidden->user_id, maybe_unserialize( $hidden->meta_value ) );
		}
	}

	function unhide_meta_box( $user_id, $hidden_menus ){
		if( is_array( $hidden_menus ) && in_array( 'bulk_menu_creator', $hidden_menus, true ) ){
			update_user_meta( $user_id, 'metaboxhidden_nav-menus', array_values( array_diff( $hidden_menus, array( 'bulk_menu_creator' ) ) ) );
		}
	}

	// WordPress hides all not default boxes when user opens Menus for the first time
	function load_nav_menus(){
		$this->is_first_visit = get_user_option('metaboxhidden_nav-menus') === false;
	}

	function plugins_loaded(){
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- translations are included in the plugin
		load_plugin_textdomain( 'bulk-menu-creator', false, basename( dirname( __FILE__ ) ) . '/languages/' );
	}

	public function admin_init(){
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		add_meta_box( 'bulk_menu_creator', __( 'Bulk menu', 'bulk-menu-creator' ), array( $this, 'bulk_menu_box' ), 'nav-menus', 'side', 'high' );
	}

	public function bulk_menu_box(){
		global $nav_menu_selected_id; ?>
		<div id="bulk_menu_fields" class="posttypediv">
			<label>
				<?php esc_html_e( 'Menu items labels', 'bulk-menu-creator' ) ?><br>
				<textarea wrap="off" id="bulk-menu-labels" class="numbered"></textarea>
			</label>
			<label>
				<?php esc_html_e( 'Menu items URLs', 'bulk-menu-creator' ) ?><br>
				<textarea wrap="off" id="bulk-menu-urls" class="numbered"></textarea>
			</label>
			<button type="button" class="button-secondary" id="process_bulk_menu_fields"<?php wp_nav_menu_disabled_check( $nav_menu_selected_id ) ?>><?php esc_html_e( 'Generate menu items', 'bulk-menu-creator' ) ?></button>
			<span class="spinner"></span>
			<p id="bulk-menu-error" class="hidden" role="alert"><?php esc_html_e( 'Some menu items were not created. Please, try it again.', 'bulk-menu-creator' ) ?></p>
		</div><?php
	}

	public function admin_enqueue_scripts(){
		if( get_current_screen()->base != 'nav-menus' ) return;

		if( $this->is_first_visit ){
			$this->unhide_meta_box( get_current_user_id(), get_user_option('metaboxhidden_nav-menus') );
		}

		wp_enqueue_style( 'bulk_menu', plugins_url( '/assets/admin.css', __FILE__ ), array(), self::VERSION );
		wp_enqueue_script( 'bulk_menu_js', plugins_url( '/js/nav-menu.js', __FILE__ ), array( 'jquery', 'nav-menu' ), self::VERSION, true );
		wp_enqueue_script( 'bulk_menu_quick_copy', plugins_url( '/js/quick-copy.js', __FILE__ ), array( 'jquery', 'nav-menu', 'bulk_menu_js' ), self::VERSION, true );
		wp_enqueue_script( 'bulk_menu_quick_delete', plugins_url( '/js/quick-delete.js', __FILE__ ), array( 'jquery', 'nav-menu', 'bulk_menu_js' ), self::VERSION, true );

		wp_localize_script( 'bulk_menu_js', 'emi_data', array(
			'bulk_copy_button' => __( 'Copy', 'bulk-menu-creator' ),
			'bulk_delete' => __( 'Do you also want to delete all subitems?', 'bulk-menu-creator' ),
			'bulk_delete_button' => __( 'Delete', 'bulk-menu-creator' ),
		));
	}
}

$bulk_menu_var = new bulk_menu(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- existing name
register_activation_hook( __FILE__, array( $bulk_menu_var, 'activate' ) );
register_uninstall_hook( __FILE__, 'bulk_menu_uninstall' );

function bulk_menu_uninstall(){ // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- same prefix as the class
	delete_option('bulk_menu_notice_dismissed');
}
