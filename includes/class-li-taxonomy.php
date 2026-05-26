<?php
/**
 * Taxonomy registration and term meta management.
 *
 * @package Låst_Innehåll
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Class LI_Taxonomy
 */
class LI_Taxonomy {

	/**
	 * Singleton instance.
	 *
	 * @var LI_Taxonomy|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return LI_Taxonomy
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
		add_action( 'init', array( $this, 'register_lock_taxonomy' ) );
		add_action( 'content_lock_add_form_fields', array( $this, 'add_allow_search_engines_field' ) );
		add_action( 'content_lock_edit_form_fields', array( $this, 'edit_allow_search_engines_field' ) );
		add_action( 'create_content_lock', array( $this, 'save_allow_search_engines_meta' ) );
		add_action( 'edited_content_lock', array( $this, 'save_allow_search_engines_meta' ) );
	}

	/**
	 * Register the content_lock custom taxonomy.
	 */
	public function register_lock_taxonomy() {
		$options    = get_option( 'li_settings', array() );
		$post_types = isset( $options['post_types'] ) && is_array( $options['post_types'] ) ? $options['post_types'] : array( 'post', 'page' );

		$labels = array(
			'name'                       => _x( 'Locks', 'taxonomy general name', 'last-innehall' ),
			'singular_name'              => _x( 'Lock', 'taxonomy singular name', 'last-innehall' ),
			'search_items'               => __( 'Search Locks', 'last-innehall' ),
			'popular_items'              => __( 'Popular Locks', 'last-innehall' ),
			'all_items'                  => __( 'All Locks', 'last-innehall' ),
			'edit_item'                  => __( 'Edit Lock', 'last-innehall' ),
			'update_item'                => __( 'Update Lock', 'last-innehall' ),
			'add_new_item'               => __( 'Add New Lock', 'last-innehall' ),
			'new_item_name'              => __( 'New Lock Name', 'last-innehall' ),
			'separate_items_with_commas' => __( 'Separate locks with commas', 'last-innehall' ),
			'add_or_remove_items'        => __( 'Add or remove locks', 'last-innehall' ),
			'choose_from_most_used'      => __( 'Choose from the most used locks', 'last-innehall' ),
			'not_found'                  => __( 'No locks found.', 'last-innehall' ),
			'menu_name'                  => __( 'Locks', 'last-innehall' ),
		);

		$args = array(
			'hierarchical'      => false,
			'labels'            => $labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => 'content-lock' ),
			'show_in_rest'      => true,
			'meta_box_cb'       => false, // Hide default metabox in classic editor.
		);

		register_taxonomy( 'content_lock', $post_types, $args );
	}

	/**
	 * Add term meta field for new locks.
	 */
	public function add_allow_search_engines_field() {
		wp_nonce_field( 'li_taxonomy_meta_action', 'li_taxonomy_meta_nonce' );
		?>
		<div class="form-field">
			<label for="li_allow_search_engines">
				<input type="checkbox" name="li_allow_search_engines" id="li_allow_search_engines" value="1" />
				<?php esc_html_e( 'Allow Search Engines', 'last-innehall' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'If checked, verified search engine crawlers (Google, Bing, etc.) will bypass restrictions for content locked with this lock.', 'last-innehall' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Edit term meta field for existing locks.
	 *
	 * @param WP_Term $term The taxonomy term object.
	 */
	public function edit_allow_search_engines_field( $term ) {
		$allow = get_term_meta( $term->term_id, '_li_allow_search_engines', true );
		wp_nonce_field( 'li_taxonomy_meta_action', 'li_taxonomy_meta_nonce' );
		?>
		<tr class="form-field">
			<th scope="row" valign="top">
				<label for="li_allow_search_engines"><?php esc_html_e( 'Allow Search Engines', 'last-innehall' ); ?></label>
			</th>
			<td>
				<label>
					<input type="checkbox" name="li_allow_search_engines" id="li_allow_search_engines" value="1" <?php checked( $allow, '1' ); ?> />
					<?php esc_html_e( 'Allow verified search engine crawlers to bypass this lock.', 'last-innehall' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'If checked, verified search engine crawlers (Google, Bing, etc.) will bypass restrictions for content locked with this lock.', 'last-innehall' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save term meta field.
	 *
	 * @param int $term_id The ID of the term.
	 */
	public function save_allow_search_engines_meta( $term_id ) {
		// Nonce check.
		if ( ! isset( $_POST['li_taxonomy_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['li_taxonomy_meta_nonce'] ), 'li_taxonomy_meta_action' ) ) {
			return;
		}

		// Capability check.
		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		if ( isset( $_POST['li_allow_search_engines'] ) ) {
			update_term_meta( $term_id, '_li_allow_search_engines', '1' );
		} else {
			delete_term_meta( $term_id, '_li_allow_search_engines' );
		}
	}
}
