<?php
/**
 * Admin Settings Page and User Profile Field Management.
 *
 * @package Låst_Innehåll
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Class LI_Admin
 */
class LI_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var LI_Admin|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return LI_Admin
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
		// Settings API Hooks.
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );

		// User Profile Integration.
		add_action( 'show_user_profile', array( $this, 'render_user_profile_locks' ) );
		add_action( 'edit_user_profile', array( $this, 'render_user_profile_locks' ) );
		add_action( 'personal_options_update', array( $this, 'save_user_profile_locks' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user_profile_locks' ) );
	}

	/**
	 * Add Settings Menu Page.
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'Låst innehåll Settings', 'last-innehall' ),
			__( 'Låst innehåll', 'last-innehall' ),
			'manage_options',
			'last-innehall',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		register_setting(
			'li_settings_group',
			'li_settings',
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(
					'post_types'   => array( 'post', 'page' ),
					'block_action' => 'replace',
					'redirect_url' => '',
					'lock_message' => '<h3>' . esc_html__( 'Detta innehåll är låst.', 'last-innehall' ) . '</h3><p>' . esc_html__( 'Du behöver logga in och ha rätt behörighet för att se denna sida.', 'last-innehall' ) . '</p>',
				),
			)
		);

		add_settings_section(
			'li_general_section',
			__( 'Allmänna inställningar', 'last-innehall' ),
			'__return_false',
			'last-innehall'
		);

		add_settings_field(
			'post_types',
			__( 'Posttyper att låsa', 'last-innehall' ),
			array( $this, 'render_post_types_field' ),
			'last-innehall',
			'li_general_section'
		);

		add_settings_field(
			'block_action',
			__( 'Åtgärd vid blockering', 'last-innehall' ),
			array( $this, 'render_block_action_field' ),
			'last-innehall',
			'li_general_section'
		);

		add_settings_field(
			'redirect_url',
			__( 'Omdirigerings-URL', 'last-innehall' ),
			array( $this, 'render_redirect_url_field' ),
			'last-innehall',
			'li_general_section'
		);

		add_settings_field(
			'lock_message',
			__( 'Blockeringsmeddelande', 'last-innehall' ),
			array( $this, 'render_lock_message_field' ),
			'last-innehall',
			'li_general_section'
		);
	}

	/**
	 * Sanitize options.
	 *
	 * @param array $input Input settings.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$output = array();

		// Sanitize Post Types.
		if ( isset( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			$output['post_types'] = array_map( 'sanitize_text_field', $input['post_types'] );
		} else {
			$output['post_types'] = array();
		}

		// Sanitize Block Action.
		$output['block_action'] = isset( $input['block_action'] ) && in_array( $input['block_action'], array( 'replace', 'redirect' ), true ) ? $input['block_action'] : 'replace';

		// Sanitize Redirect URL.
		$output['redirect_url'] = isset( $input['redirect_url'] ) ? esc_url_raw( $input['redirect_url'] ) : '';

		// Sanitize Lock Message.
		$output['lock_message'] = isset( $input['lock_message'] ) ? wp_kses_post( $input['lock_message'] ) : '';

		return $output;
	}

	/**
	 * Render settings page HTML.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'li_settings_group' );
				do_settings_sections( 'last-innehall' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render Post Types checkboxes.
	 */
	public function render_post_types_field() {
		$options  = get_option( 'li_settings', array() );
		$selected = isset( $options['post_types'] ) && is_array( $options['post_types'] ) ? $options['post_types'] : array();

		$post_types = get_post_types( array( 'public' => true ), 'objects' );

		foreach ( $post_types as $post_type ) {
			if ( 'attachment' === $post_type->name ) {
				continue;
			}
			$checked = in_array( $post_type->name, $selected, true ) ? 'checked' : '';
			echo '<label style="display:block; margin-bottom:5px;">';
			echo '<input type="checkbox" name="li_settings[post_types][]" value="' . esc_attr( $post_type->name ) . '" ' . $checked . ' /> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo esc_html( $post_type->label );
			echo '</label>';
		}
	}

	/**
	 * Render Block Action select.
	 */
	public function render_block_action_field() {
		$options = get_option( 'li_settings', array() );
		$action  = isset( $options['block_action'] ) ? $options['block_action'] : 'replace';
		?>
		<select name="li_settings[block_action]" id="li_block_action">
			<option value="replace" <?php selected( $action, 'replace' ); ?>><?php esc_html_e( 'Ersätt innehåll med blockeringsmeddelande', 'last-innehall' ); ?></option>
			<option value="redirect" <?php selected( $action, 'redirect' ); ?>><?php esc_html_e( 'Omdirigera till anpassad URL', 'last-innehall' ); ?></option>
		</select>
		<?php
	}

	/**
	 * Render Redirect URL field.
	 */
	public function render_redirect_url_field() {
		$options = get_option( 'li_settings', array() );
		$url     = isset( $options['redirect_url'] ) ? $options['redirect_url'] : '';
		?>
		<input type="text" name="li_settings[redirect_url]" class="regular-text" value="<?php echo esc_url( $url ); ?>" />
		<p class="description"><?php esc_html_e( 'Ange URL dit oinloggade/obehöriga ska skickas (t.ex. medlemskapssida eller inloggning). Krävs endast om Omdirigering har valts ovan.', 'last-innehall' ); ?></p>
		<?php
	}

	/**
	 * Render Lock Message Visual Editor.
	 */
	public function render_lock_message_field() {
		$options = get_option( 'li_settings', array() );
		$message = isset( $options['lock_message'] ) ? $options['lock_message'] : '';

		wp_editor(
			$message,
			'li_lock_message',
			array(
				'textarea_name' => 'li_settings[lock_message]',
				'textarea_rows' => 10,
				'media_buttons' => true,
			)
		);
	}

	/**
	 * Render User Profile Settings block.
	 *
	 * @param WP_User $user The WP_User object.
	 */
	public function render_user_profile_locks( $user ) {
		$locks = get_terms(
			array(
				'taxonomy'   => 'content_lock',
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $locks ) || empty( $locks ) ) {
			return;
		}

		$user_locks = get_user_meta( $user->ID, '_wp_user_content_locks', true );
		if ( ! is_array( $user_locks ) ) {
			$user_locks = array();
		}

		wp_nonce_field( 'li_user_profile_action', 'li_user_profile_nonce' );
		?>
		<h3><?php esc_html_e( 'Behörigheter för Låst innehåll', 'last-innehall' ); ?></h3>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Tilldelade lås', 'last-innehall' ); ?></th>
				<td>
					<?php foreach ( $locks as $lock ) : ?>
						<label style="display:block; margin-bottom:5px;">
							<input type="checkbox" name="li_user_locks[]" value="<?php echo esc_attr( $lock->term_id ); ?>" <?php checked( in_array( $lock->term_id, $user_locks, true ) ); ?> />
							<strong><?php echo esc_html( $lock->name ); ?></strong>
							<?php if ( $lock->description ) : ?>
								- <span><?php echo esc_html( $lock->description ); ?></span>
							<?php endif; ?>
						</label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'Markera de lås som denna användare har behörighet att öppna.', 'last-innehall' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save User Profile Settings.
	 *
	 * @param int $user_id The ID of the user.
	 */
	public function save_user_profile_locks( $user_id ) {
		// Nonce check.
		if ( ! isset( $_POST['li_user_profile_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['li_user_profile_nonce'] ), 'li_user_profile_action' ) ) {
			return;
		}

		// Capability check.
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		if ( isset( $_POST['li_user_locks'] ) && is_array( $_POST['li_user_locks'] ) ) {
			$locks = array_map( 'absint', $_POST['li_user_locks'] );
			update_user_meta( $user_id, '_wp_user_content_locks', $locks );
		} else {
			delete_user_meta( $user_id, '_wp_user_content_locks' );
		}
	}
}
