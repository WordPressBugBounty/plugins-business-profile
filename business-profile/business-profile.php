<?php
/**
 * Plugin Name: Five Star Business Profile and Schema
 * Plugin URI:  https://www.fivestarplugins.com/plugins/business-profile/
 * Description: Add structured data to any page or post type. Create an SEO friendly contact card with your business info and associated schema. Supports Google Maps, opening hours and more.
 * Version:     2.6.0
 * Author:      Five Star Plugins
 * Author URI:  https://www.fivestarplugins.com
 * License: GPLv3
 * License URI:http://www.gnu.org/licenses/gpl-3.0.html
 *
 * Text Domain: business-profile
 * Domain Path: /languages/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'bpfwpInit', false ) ) :

	class bpfwpInit {

		// pointers to classes used by the plugin, where needed
		public $blocks;
		public $cpts;
		public $patterns;
		public $permissions;
		public $schemas;
		public $settings;

		/**
		 * Settings for displaying the contact card currently being handled.
		 *
		 * @since  0.0.1
		 * @access public
		 * @var    array
		 */
		public $display_settings = array();


		/**
		 * Initialize the plugin and register hooks.
		 *
		 * @since  0.0.1
		 * @access public
		 * @return void
		 */
		public function __construct() {

			self::constants();
			self::includes();
			self::instantiate();
			self::wp_hooks();
			if ( $this->settings->get_setting( 'multiple-locations' ) ) {
				register_activation_hook( __FILE__, array( $this->cpts, 'flush_rewrite_rules' ) );
			}

			// Add the admin menu
			add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
			add_action( 'admin_menu', array( $this, 'remove_empty_menu' ), PHP_INT_MAX );

			// Add a link to the Google Rich Results Test Page for front-end pages
			add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_link' ), 100 );
		}

		public function add_menu_page() {
			add_menu_page(
				__( 'Business Profile', 'business-profile' ),
				__( 'Business Profile', 'business-profile' ),
				'manage_options',
				'bpfwp-business-profile',
				'',
				'dashicons-businessperson',
				51
			);
		}

		/** Keep independently authorized extension entries, but remove an empty parent. */
		public function remove_empty_menu() {
			if ( current_user_can( 'manage_options' ) ) {
				return;
			}
			global $submenu;
			foreach ( $submenu['bpfwp-business-profile'] ?? array() as $entry ) {
				if ( isset( $entry[1] ) && current_user_can( $entry[1] ) ) {
					return;
				}
			}
			remove_menu_page( 'bpfwp-business-profile' );
		}

		/**
		 * Add a link to the Google Rich Results Test Page to front-end pages
		 *
		 * @since 2.1.0
		 * @return void
		 */
		public function add_admin_bar_link( $admin_bar ) {

			if ( is_admin() ) { return; }

			$admin_bar->add_node(
				array(
					'id'	=> 'business_profile_test_link',
					'title'	=> 'Test Schema',
					'href'	=> 'https://search.google.com/test/rich-results?url=' . get_the_permalink(),
					'meta'	=> array(
						'target'	=> 'blank',
						'title'		=> 'View Google Schema Test Results'
					)
				)
			);
		}

		/**
		 * Define plugin constants.
		 *
		 * @since  1.1.0
		 * @access protected
		 * @return void
		 */
		protected function constants() {
			define( 'BPFWP_PLUGIN_DIR', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
			define( 'BPFWP_PLUGIN_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
			define( 'BPFWP_PLUGIN_FNAME', plugin_basename( __FILE__ ) );
			define( 'BPFWP_VERSION', '2.6.0' );
		}

		/**
		 * Include all plugin files.
		 *
		 * @since  1.1.0
		 * @access protected
		 * @return void
		 */
		protected function includes() {

			require_once BPFWP_PLUGIN_DIR . '/includes/class-feature-implementation.php';

			require_once BPFWP_PLUGIN_DIR . '/includes/class-about-us.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-black-friday-2026-notice.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-blocks.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-dashboard.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-patterns.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-compatibility.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-admin-custom-fields.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-custom-post-types.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-deactivation-survey.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-helper.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-installation-walkthrough.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-integrations.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-permissions.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-premium-capabilities.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-premium-helper-compatibility.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-review-ask.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-schemas-manager.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/schemas/class-schema.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-location-publication.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-business-data.php';
			add_action( 'wp_footer', array( 'bpfwpBusinessData', 'output_entities' ), 100 );
			require_once BPFWP_PLUGIN_DIR . '/includes/class-business-hours.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-settings-mutation.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-location-hours-mutation.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-schema-rule-ownership.php';
			bpfwpSchemaRuleOwnership::init();
			require_once BPFWP_PLUGIN_DIR . '/includes/class-publication-checks.php';
			bpfwpPublicationChecks::init();
			require_once BPFWP_PLUGIN_DIR . '/includes/class-admin-selector.php';
			bpfwpAdminSelector::init();
			require_once BPFWP_PLUGIN_DIR . '/includes/class-settings.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/class-template-loader.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/template-functions.php';
			require_once BPFWP_PLUGIN_DIR . '/includes/helper-functions.php';
		}

		/**
		 * Spin up instances of our plugin classes.
		 *
		 * @since  1.1.0
		 * @access protected
		 * @return void
		 */
		protected function instantiate() {

			new bpfwpCompatibility();
			new bpfwpDeactivationSurvey();
			new bpfwpDashboard();
			new bpfwpReviewAsk();
			new bpfwpBlackFriday2026Notice();
			new bpfwpInstallationWalkthrough();

			$this->permissions = new bpfwpPermissions();
			$this->schemas     = new bpfwpSchemasManager();
			bpfwpSettingsMutation::init();
			$this->settings = new bpfwpSettings();
			add_filter( 'bpfwp_schema_source_registry', array( 'bpfwpBusinessData', 'register_sources' ) );
			$this->cpts = new bpfwpCustomPostTypes();
			new bpfwpLocationPublication();

			$this->blocks = new bpfwpBlocks();
			if ( function_exists( 'register_block_pattern' ) ) {
				$this->patterns = new bpfwpPatterns();
			}

			$this->blocks->run();
			$this->cpts->run( $this->settings->get_setting( 'multiple-locations' ) );

			new bpfwpAboutUs();
		}

		/**
		 * Hook into WordPress.
		 *
		 * @since  1.1.0
		 * @access protected
		 * @return void
		 */
		protected function wp_hooks() {
			register_activation_hook( __FILE__, 	array( $this, 'run_walkthrough' ) );

			add_action( 'plugins_loaded',        array( $this, 'plugin_loaded_action_hook' ) );
			add_action( 'load_textdomain',        array( $this, 'load_textdomain' ) );
			add_action( 'admin_notices',		 array( $this, 'display_header_area'), 99 );
			add_action( 'admin_notices',         array( $this, 'maybe_display_helper_notice' ) );
			add_action( 'admin_notices', array( 'bpfwpFeatureImplementation', 'notice' ) );
			add_action( 'admin_notices', 		 array( $this, 'maybe_display_new_plugin_notice' ) );
			add_action( 'wp_enqueue_scripts',    array( $this, 'register_assets' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
			add_action( 'widgets_init',          array( $this, 'register_widgets' ) );
			add_filter( 'the_content', 			 array( $this, 'append_to_content' ) );
			add_filter( 'plugin_action_links',   array( $this, 'plugin_action_links' ), 10, 2 );

			add_action( 'wp_ajax_bpfwp_hide_helper_notice', array( $this, 'hide_helper_notice' ) );
			add_action( 'wp_ajax_bpfwp_hide_new_plugin_notice', array( $this, 'hide_new_plugin_notice' ) );
		}

		/**
		 * Allow third-party plugins to interact with the plugin, if necessary
		 * 
		 * @since 2.2.0
		 * @access public
		 * @return void
		 */
		public function plugin_loaded_action_hook() {
	
			do_action( 'bpfwp_initialized' );
		}

		/**
		 * Load the plugin textdomain for localistion.
		 *
		 * @since  0.0.1
		 * @access public
		 * @return void
		 */
		public function load_textdomain() {
			load_plugin_textdomain(
				'business-profile',
				false,
				plugin_basename( dirname( __FILE__ ) ) . '/languages'
			);
		}

		/**
		 * Set a transient so that the walk-through gets run
		 * @since 2.3.4
		 */
		public function run_walkthrough() {
	
			set_transient( 'bpfwp-getting-started', true, 30 );
		}

		/**
		 * Register the front-end CSS styles
		 *
		 * @since  0.0.1
		 * @access public
		 * @return void
		 */
		function register_assets() {
			wp_register_style(
				'bpfwp-default',
				BPFWP_PLUGIN_URL . '/assets/css/contact-card.css',
				null,
				BPFWP_VERSION
			);
			wp_register_script(
				'bpfwp-map',
				BPFWP_PLUGIN_URL . '/assets/js/map.js',
				array( 'jquery' ),
				BPFWP_VERSION,
				true
			);
		}

		/**
		 * Register the widgets
		 *
		 * @since  0.0.1
		 * @access public
		 * @return void
		 */
		public function register_widgets() {
			require_once BPFWP_PLUGIN_DIR . '/includes/class-contact-card-widget.php';
			register_widget( 'bpfwpContactCardWidget' );
		}


	public function display_header_area() {
		global $bpfwp_controller, $post;

		$screen = get_current_screen();
		$screenID = $screen->id;
		$screenPostType = $screen->post_type;
		$settings = get_option( 'bpfwp-settings', array() );

		if ( strpos( $screenID, 'bpfwp' ) === false && $screenPostType != 'location' && $screenPostType != 'schema' ) {return;}

		if ( ! $bpfwp_controller->permissions->check_permission( 'premium' ) || get_option("BPFWP_Trial_Happening") == "Yes" ) {
			?>
			<div class="bpfwp-dashboard-new-upgrade-banner">
				<div class="bpfwp-dashboard-banner-icon"></div>
				<div class="bpfwp-dashboard-banner-buttons">
					<a class="bpfwp-dashboard-new-upgrade-button" href="https://www.fivestarplugins.com/license-payment/?Selected=BPFWP&Quantity=1&utm_source=bpfwp_admin&utm_content=banner" target="_blank">UPGRADE NOW</a>
				</div>
				<div class="bpfwp-dashboard-banner-text">
					<div class="bpfwp-dashboard-banner-title">
						GET FULL ACCESS WITH OUR PREMIUM VERSION
					</div>
					<div class="bpfwp-dashboard-banner-brief">
						Automatic schema integration into posts and with other plugins, multiple locations and more!
					</div>
				</div>
			</div>
			<?php
		}
		
		?>
		<div class="bpfwp-admin-header-menu">
			<h2 class="nav-tab-wrapper">
			<a id="bpfwp-dash-mobile-menu-open" href="#" class="menu-tab nav-tab"><?php _e("MENU", 'business-profile'); ?><span id="bpfwp-dash-mobile-menu-down-caret">&nbsp;&nbsp;&#9660;</span><span id="bpfwp-dash-mobile-menu-up-caret">&nbsp;&nbsp;&#9650;</span></a>
			<a id="dashboard-menu" href='admin.php?page=bpfwp-dashboard' class="menu-tab nav-tab <?php if ($screenID == 'business-profile_page_bpfwp-dashboard') {echo 'nav-tab-active';}?>"><?php _e("Dashboard", 'business-profile'); ?></a>
			<?php if ( ! empty( $settings['multiple-locations'] ) ) { ?>
				<a id="locations-menu" href='edit.php?post_type=location' class="menu-tab nav-tab <?php if ($screenID == 'edit-location') {echo 'nav-tab-active';}?>"><?php _e("Locations", 'business-profile'); ?></a>
			<?php } ?>
			<a id="schemas-menu" href='edit.php?post_type=schema' class="menu-tab nav-tab <?php if ($screenID == 'edit-schema') {echo 'nav-tab-active';}?>"><?php _e("Schemas", 'business-profile'); ?></a>
			<a id="options-menu" href='admin.php?page=bpfwp-settings' class="menu-tab nav-tab <?php if ($screenID == 'business-profile_page_bpfwp-settings') {echo 'nav-tab-active';}?>"><?php _e("Settings", 'business-profile'); ?></a>
			<?php if ( ! empty( $settings['custom-fields'] ) ){ ?>
				<a id="custom-fields-menu" href='admin.php?page=bpfwp-custom-fields' class="menu-tab nav-tab <?php if ($screenID == 'business-profile_page_bpfwp-custom-fields') {echo 'nav-tab-active';}?>"><?php _e("Custom Fields", 'business-profile'); ?></a>
			<?php } ?>
			</h2>
		</div>
		<?php
	}

		/**
		 * Enqueue the admin CSS for locations
		 *
		 * @since  1.1
		 * @access public
		 * @global WP_Post $post The current WordPress post object.
		 * @param  string $hook_suffix The current admin screen slug.
		 * @return void
		 */
		public function enqueue_admin_assets( $hook_suffix ) {

			global $post;
			$screen = get_current_screen();
			$screenPostType = $screen->post_type;

			wp_enqueue_script( 'bpfwp-helper-notice', BPFWP_PLUGIN_URL . '/assets/js/helper-install-notice.js', array( 'jquery' ), BPFWP_VERSION, true );
			wp_localize_script(
				'bpfwp-helper-notice',
				'bpfwp_helper_notice',
				array( 'nonce' => wp_create_nonce( 'bpfwp-helper-notice' ) )
			);

			wp_enqueue_style( 'bpfwp-helper-notice', BPFWP_PLUGIN_URL . '/assets/css/helper-install-notice.css', array(), BPFWP_VERSION );

			if (
				'post-new.php' === $hook_suffix 
				|| 'post.php' === $hook_suffix 
				|| $screenPostType == 'location' 
				|| $screenPostType == 'schema'
				|| strpos( $screen->id, 'bpfwp' ) !== false
			) {
				wp_enqueue_style( 'bpfwp-admin-location', BPFWP_PLUGIN_URL . '/assets/css/admin.css', array(), BPFWP_VERSION );
				wp_enqueue_script( 'bpfwp-admin-js', BPFWP_PLUGIN_URL . '/assets/js/admin.js', array( 'jquery' ), BPFWP_VERSION, true );

				$args = array(
					'nonce' => wp_create_nonce( 'bpfwp-admin-js' ),
				);
		
				wp_localize_script( 'bpfwp-admin-js', 'bpfwp_php_admin_data', $args );
		
			}
		}

		/**
		 * Add links to the plugin listing on the installed plugins page
		 *
		 * @since  0.0.1
		 * @access public
		 * @param  array  $links The current plugin action links.
		 * @param  string $plugin The current plugin slug.
		 * @return array $links Modified action links.
		 */
		public function plugin_action_links( $links, $plugin ) {
			global $bpfwp_controller;
			
			if ( BPFWP_PLUGIN_FNAME === $plugin ) {

				if ( ! $bpfwp_controller->permissions->check_permission( 'premium' ) ) {

					array_unshift( $links, '<a class="bpfwp-plugin-page-upgrade-link" href="https://www.fivestarplugins.com/license-payment/?Selected=BPFWP&Quantity=1&utm_source=wp_admin_plugins_page" title="' . __( 'Try Premium', 'business-profile' ) . '" target="_blank">' . __( 'Try Premium', 'business-profile' ) . '</a>' );
				}

				$links['help'] = sprintf( '<a href="https://doc.fivestarplugins.com/plugins/business-profile/" title="%s">%s</a>',
					__( 'View the help documentation for Business Profile', 'business-profile' ),
					__( 'Help', 'business-profile' )
				);
			}

			return $links;
		}

		/**
		 * Retrieve the get_theme_supports() value for a feature
		 *
		 * @since  1.1
		 * @access public
		 * @param  string $feature A theme support feature to get.
		 * @return bool Whether or not a feature is supported.
		 */
		public function get_theme_support( $feature ) {

			$theme_support = get_theme_support( 'business-profile' );

			if ( true === $theme_support ) {
				return true;
			} elseif ( false === $theme_support ) {
				return false;
			} else {
				$theme_support = (array) $theme_support;
				$theme_support = array_shift( $theme_support );
				return isset( $theme_support[ $feature ] ) && true === $theme_support[ $feature ];
			}
		}

		/**
		 * Append contact card to a post's $content variable
		 * @since 2.0.8
		 */
		function append_to_content( $content ) {
			global $post;

			if ( ! is_main_query() || ! in_the_loop() || post_password_required() ) {
				return $content;
			}

			if ( $post->ID == $this->settings->get_setting( 'contact-page' ) && ! $this->settings->get_setting( 'disable-contact-page-card' ) && ! has_shortcode( $post->post_content, 'contact-card' ) && ! has_block( 'business-profile/contact-card', $post ) ) {
				return $content . bpwfwp_print_contact_card();
			}

			return $content;
		}

		public function maybe_display_helper_notice() {
			global $bpfwp_controller;
	
			if ( empty( $bpfwp_controller->permissions->check_permission( 'premium' ) ) ) { return; }
	
			if ( is_plugin_active( 'fsp-premium-helper/fsp-premium-helper.php' ) ) { return; }
	
			if ( get_transient( 'fsp-helper-notice-dismissed' ) ) { return; }
	
			?>
	
			<div class='notice notice-error is-dismissible bpfwp-helper-install-notice'>
				
				<div class='bpfwp-helper-install-notice-img'>
					<img src='<?php echo BPFWP_PLUGIN_URL . '/lib/simple-admin-pages/img/options-asset-exclamation.png' ; ?>' />
				</div>
	
				<div class='bpfwp-helper-install-notice-txt'>
					<?php _e( 'You\'re using the Five-Star Business Profile premium version, but the premium helper plugin is not active.', 'business-profile' ); ?>
					<br />
					<?php echo sprintf( __( 'Please re-activate the helper plugin, or <a target=\'_blank\' href=\'%s\'>download and install it</a> if the plugin is no longer installed to ensure continued access to the premium features of the plugin.', 'business-profile' ), 'https://www.fivestarplugins.com/2021/12/23/requiring-premium-helper-plugin/' ); ?>
				</div>
	
				<div class='bpfwp-clear'></div>
	
			</div>
	
			<?php 
		}
	
		public function hide_helper_notice() {
	
			// Authenticate request
			if ( ! check_ajax_referer( 'bpfwp-helper-notice', 'nonce' ) or ! current_user_can( 'manage_options' ) ) {
				
				wp_send_json_error(
					array(
						'error' => 'loggedout',
						'msg' => sprintf( __( 'You have been logged out. Please %slogin again%s.', 'business-profile' ), '<a href="' . wp_login_url( admin_url( 'admin.php?page=bpfwp-dashboard' ) ) . '">', '</a>' ),
					)
				);
			}
	
			set_transient( 'fsp-helper-notice-dismissed', true, 3600*24*7 );
	
			die();
		}

		public function maybe_display_new_plugin_notice() {

			if ( ! current_user_can( 'activate_plugins' ) ) { return; }
	
			$screen = get_current_screen();
			
	        if ( ! isset( $screen->id ) ) { return; }
	
	        $allowed_screens = array( 
	        	'plugins', 
	        	'update-core', 
	        	'dashboard', 
	        	'options-general', 
	        	'options-writing', 
	        	'options-reading', 
	        	'options-discussion', 
	        	'options-media',
	        	'options-permalink',
	        	'options-privacy'
	        );
	
	        if ( strpos( $screen->id, 'profile_page_' ) === false and 
	        	 ! in_array( $screen->id, $allowed_screens ) ) { 
	        	return; 
	    	}
	
			if ( get_transient( 'ait-aiaa-plugin-notice-dismissed' ) ) { return; }
	
			// May 22nd, 2026
			if ( time() > 1779508748 ) { return; }
	
			$hook_lines = array(
				__( 'Tired of digging through settings? Let <strong>AI Admin Assistance</strong> guide you!', 'business-profile' ),
				__( 'Stop wasting time searching for answers—use <strong>AI Admin Assistance</strong> to bring AI-powered help directly into your dashboard!', 'business-profile' ),
				__( 'Overwhelmed in the WordPress admin? <strong>AI Admin Assistance</strong> has you covered with AI-powered help directly in your dashboard!', 'business-profile' ),
			);
	
			$selection = array_rand( $hook_lines );
	
			?>
	
			<div class='notice notice-error is-dismissible ait-aiaa-new-plugin-notice'>
				
				<div class='bpfwp-new-plugin-notice-img'>
					<img src='<?php echo BPFWP_PLUGIN_URL . '/assets/img/ait-aiaa-plugin-icon.png' ; ?>' />
				</div>
	
				<div class='bpfwp-new-plugin-notice-txt'>
					<p><?php echo $hook_lines[ $selection ]; ?></p>
	                <p><?php echo sprintf( __( 'As a thank you to our customers, for a limited time you can get a <strong>free pro license</strong>! Try the <a target=\'_blank\' href=\'%s\'>free version</a> today or use code <code>early_adopter_pro</code> to <a target=\'_blank\' href=\'%s\'>get your pro version license</a>!', 'business-profile' ), admin_url( 'plugin-install.php?tab=plugin-information&plugin=ait-ai-admin-assistance' ), 'https://www.wpaiplugins.dev/wordpress-ai-admin-assistance/?utm_source=' . dirname( BPFWP_PLUGIN_FNAME ) . '_aiaa_notice&utm_content=' . $selection ); ?></p>
				</div>
	
				<div class='bpfwp-clear'></div>
	
			</div>
	
			<?php 
		}
	
		public function hide_new_plugin_notice() {
			global $bpfwp_controller;
	
			// Authenticate request
			if (
				! check_ajax_referer( 'bpfwp-helper-notice', 'nonce' )
				||
				! current_user_can( 'manage_options' )
			) {
				wp_send_json_error(
					array(
						'error' => 'loggedout',
						'msg' => sprintf( __( 'You have been logged out. Please %slogin again%s.', 'business-profile' ), '<a href="' . wp_login_url( admin_url( 'admin.php?page=bpfwp-dashboard' ) ) . '">', '</a>' ),
					)
				);
	
			}
	
			set_transient( 'ait-aiaa-plugin-notice-dismissed', true, 3600*24*7 );
	
			die();
		}

		/**
		 * Return a single instance of the main plugin class.
		 *
		 * Developers and tests may still create multiple instances by spinning
		 * them up directly, but for most uses, this method is preferred.
		 *
		 * @since 1.1.0
		 * @access public
		 * @static
		 * @return object bpfwpInit A single instance of the main plugin class.
		 */
		public static function instance() {
			static $instance;
			if ( null === $instance ) {
				$instance = new self;
			}
			return $instance;
		}
	}
endif;

global $bpfwp_controller;
$bpfwp_controller = bpfwpInit::instance();
