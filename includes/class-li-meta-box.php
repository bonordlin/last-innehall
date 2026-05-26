<?php
/**
 * Custom Meta Box for assigning a single lock to posts.
 *
 * @package Låst_Innehåll
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Class LI_Meta_Box
 */
class LI_Meta_Box {

	/**
	 * Singleton instance.
	 *
	 * @var LI_Meta_Box|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return LI_Meta_Box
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
		add_action( 'add_meta_boxes', array( $this, 'add_lock_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_lock_meta_box' ) );
	}

	/**
	 * Register the metabox for supported post types and hide default metaboxes.
	 */
	public function add_lock_meta_box() {
		$options    = get_option( 'li_settings', array() );
		$post_types = isset( $options['post_types'] ) && is_array( $options['post_types'] ) ? $options['post_types'] : array( 'post', 'page' );

		foreach ( $post_types as $post_type ) {
			// Remove the default taxonomy metaboxes.
			remove_meta_box( 'tagsdiv-content_lock', $post_type, 'side' );
			remove_meta_box( 'content_lockdiv', $post_type, 'side' );

			add_meta_box(
				'li_lock_settings',
				__( 'Låsinställningar', 'last-innehall' ),
				array( $this, 'render_meta_box' ),
				$post_type,
				'side',
				'default',
				array( '__back_compat_meta_box' => true )
			);
		}
	}

	/**
	 * Render Metabox HTML.
	 *
	 * @param WP_Post $post The post object.
	 */
	public function render_meta_box( $post ) {
		// Nonce field for verification.
		wp_nonce_field( 'li_save_meta_box_data', 'li_meta_box_nonce' );

		// Get current assigned lock.
		$current_lock_id = get_post_meta( $post->ID, '_li_single_lock_id', true );

		// Get all terms of content_lock.
		$locks = get_terms(
			array(
				'taxonomy'   => 'content_lock',
				'hide_empty' => false,
			)
		);
		?>
		<p>
			<label for="li_single_lock_id"><strong><?php esc_html_e( 'Välj lås för detta innehåll:', 'last-innehall' ); ?></strong></label>
		</p>
		<p>
			<select name="li_single_lock_id" id="li_single_lock_id" class="postbox-container" style="width:100%;">
				<option value=""><?php esc_html_e( '-- Inget lås (Öppet) --', 'last-innehall' ); ?></option>
				<?php if ( ! is_wp_error( $locks ) && ! empty( $locks ) ) : ?>
					<?php foreach ( $locks as $lock ) : ?>
						<option value="<?php echo esc_attr( $lock->term_id ); ?>" <?php selected( $current_lock_id, $lock->term_id ); ?>>
							<?php echo esc_html( $lock->name ); ?>
						</option>
					<?php endforeach; ?>
				<?php endif; ?>
			</select>
		</p>
		<p class="description">
			<?php esc_html_e( 'Innehållet kommer endast att vara tillgängligt för inloggade användare som har tilldelats detta lås.', 'last-innehall' ); ?>
		</p>
		<?php
	}

	/**
	 * Save Metabox settings.
	 *
	 * @param int $post_id The ID of the post.
	 */
	public function save_lock_meta_box( $post_id ) {
		// Nonce check.
		if ( ! isset( $_POST['li_meta_box_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['li_meta_box_nonce'] ), 'li_save_meta_box_data' ) ) {
			return;
		}

		// Auto-save check.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check post type support.
		$post_type       = get_post_type( $post_id );
		$options         = get_option( 'li_settings', array() );
		$supported_types = isset( $options['post_types'] ) && is_array( $options['post_types'] ) ? $options['post_types'] : array( 'post', 'page' );
		if ( ! in_array( $post_type, $supported_types, true ) ) {
			return;
		}

		// Check user permissions.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['li_single_lock_id'] ) && '' !== $_POST['li_single_lock_id'] ) {
			$lock_id = absint( $_POST['li_single_lock_id'] );
			update_post_meta( $post_id, '_li_single_lock_id', $lock_id );

			// Keep custom taxonomy in sync.
			wp_set_object_terms( $post_id, array( $lock_id ), 'content_lock' );
		} else {
			delete_post_meta( $post_id, '_li_single_lock_id' );

			// Clear terms.
			wp_set_object_terms( $post_id, array(), 'content_lock' );
		}
	}
}
