<?php
/**
 * Plugin Name:       Låst innehåll
 * Plugin URI:        https://github.com/bosse/last-innehall
 * Description:       Lås inlägg och Custom Post Types bakom flera typer av lås. Stöder SEO-bypass för betrodda sökrobotar.
 * Version:           1.0.0
 * Author:            Antigravity
 * Text Domain:       last-innehall
 * Domain Path:       /languages
 * Requires PHP:      7.4
 * Requires at least: 5.6
 *
 * @package Låst_Innehåll
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define Constants.
define( 'LI_VERSION', '1.0.0' );
define( 'LI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LI_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class.
 */
class LI_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var LI_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return LI_Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->includes();
		$this->init();
	}

	/**
	 * Include required files.
	 */
	private function includes() {
		require_once LI_PLUGIN_DIR . 'includes/class-li-taxonomy.php';
		require_once LI_PLUGIN_DIR . 'includes/class-li-admin.php';
		require_once LI_PLUGIN_DIR . 'includes/class-li-meta-box.php';
		require_once LI_PLUGIN_DIR . 'includes/class-li-restriction.php';
	}

	/**
	 * Initialize plugin classes.
	 */
	private function init() {
		// Initialize individual components.
		if ( class_exists( 'LI_Taxonomy' ) ) {
			LI_Taxonomy::get_instance();
		}
		if ( class_exists( 'LI_Admin' ) ) {
			LI_Admin::get_instance();
		}
		if ( class_exists( 'LI_Meta_Box' ) ) {
			LI_Meta_Box::get_instance();
		}
		if ( class_exists( 'LI_Restriction' ) ) {
			LI_Restriction::get_instance();
		}
	}
}

// Run the plugin.
LI_Plugin::get_instance();
