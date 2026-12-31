<?php
/**
 * The plugin's settings: one option, its sanitising and the Settings screen (SPEC §8 F10, §9 component 13).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Owns `perfdup_settings`. Registered on admin_menu and admin_init only, so front-end requests run none of it.
 */
final class Settings {

	const OPTION     = 'perfdup_settings';
	const PAGE       = 'perfdup-settings';
	const MAX_SUFFIX = 40;

	/**
	 * The raw option the cached result was built from.
	 *
	 * @var mixed
	 */
	private static $raw = null;

	/**
	 * The merged settings for the cached raw option.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $merged = null;

	/**
	 * Hook the screen and the setting. Called from Plugin::boot.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'add_page' ) );
		add_action( 'admin_init', array( self::class, 'register_setting' ) );
	}

	/**
	 * The defaults. Built on demand because the suffix is translated.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'status'     => 'draft',
			'suffix'     => __( '(Copy)', 'performant-duplicate-page' ),
			'post_types' => self::editable_types(),
			'admin_bar'  => true,
		);
	}

	/**
	 * Stored settings merged over the defaults. A missing post_types key means all editable types, now and later.
	 *
	 * @return array<string, mixed>
	 */
	public static function get(): array {
		$raw = self::stored();
		if ( null !== self::$merged && $raw === self::$raw ) {
			return self::$merged;
		}

		$stored       = is_array( $raw ) ? $raw : array();
		self::$raw    = $raw;
		self::$merged = array_merge( self::defaults(), $stored );

		return self::$merged;
	}

	/**
	 * The status of a new copy: draft, or pending when the owner chose it.
	 *
	 * @return string
	 */
	public static function status(): string {
		return 'pending' === self::get()['status'] ? 'pending' : 'draft';
	}

	/**
	 * Has the owner saved the settings yet? Read from the option itself, not the defaults merged over it.
	 *
	 * @return bool
	 */
	public static function is_saved(): bool {
		return false !== self::stored();
	}

	/**
	 * The stored option, or false when the owner never saved. Read from the autoloaded set WordPress has already
	 * loaded, because get_option() runs a query for an option that does not exist when there is no object cache
	 * (SPEC §10: no extra query). The option is autoloaded when saved.
	 *
	 * @return mixed
	 */
	private static function stored() {
		$all = wp_load_alloptions();

		return isset( $all[ self::OPTION ] ) ? maybe_unserialize( $all[ self::OPTION ] ) : false;
	}

	/**
	 * The title suffix, without the joining space. May be empty.
	 *
	 * @return string
	 */
	public static function suffix(): string {
		return (string) self::get()['suffix'];
	}

	/**
	 * Is the duplicate link offered for this post type?
	 *
	 * @param string $type Post type slug.
	 * @return bool
	 */
	public static function allows_type( string $type ): bool {
		self::get();
		// Types registered after the first read still count when the owner never chose, so the default is not cached.
		$chosen = is_array( self::$raw ) && isset( self::$raw['post_types'] ) ? (array) self::$raw['post_types'] : self::editable_types();

		return in_array( $type, $chosen, true ) && in_array( $type, self::editable_types(), true );
	}

	/**
	 * Show "Copy to a new draft" in the admin bar?
	 *
	 * @return bool
	 */
	public static function admin_bar(): bool {
		return (bool) self::get()['admin_bar'];
	}

	/**
	 * Slugs of the types Permissions accepts: public, with a screen, not attachments.
	 *
	 * @return string[]
	 */
	public static function editable_types(): array {
		$types = get_post_types(
			array(
				'public'  => true,
				'show_ui' => true,
			)
		);
		unset( $types['attachment'] );

		return array_values( $types );
	}

	/**
	 * Register the option with the Settings API, so options.php checks the nonce and capability.
	 */
	public static function register_setting(): void {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Clean submitted settings. Anything unknown or unsafe falls back to the safe value (SPEC §6.2).
	 *
	 * @param mixed $input Submitted value.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$out   = array(
			'status'    => ( isset( $input['status'] ) && 'pending' === $input['status'] ) ? 'pending' : 'draft',
			'suffix'    => mb_substr( sanitize_text_field( is_string( $input['suffix'] ?? '' ) ? ( $input['suffix'] ?? '' ) : '' ), 0, self::MAX_SUFFIX ),
			'admin_bar' => ! empty( $input['admin_bar'] ),
		);

		if ( isset( $input['post_types'] ) ) {
			$editable = self::editable_types();
			$chosen   = array_values( array_intersect( $editable, array_map( 'strval', (array) $input['post_types'] ) ) );
			// Everything ticked is stored as "no list", so a type registered later is included too.
			if ( count( $chosen ) < count( $editable ) ) {
				$out['post_types'] = $chosen;
			}
		}

		return $out;
	}

	/**
	 * Add Settings → Duplicate Page.
	 */
	public static function add_page(): void {
		add_options_page(
			__( 'Duplicate Page', 'performant-duplicate-page' ),
			__( 'Duplicate Page', 'performant-duplicate-page' ),
			'manage_options',
			self::PAGE,
			array( self::class, 'render' )
		);
	}

	/**
	 * Print the screen: a native form-table, no script or style.
	 */
	public static function render(): void {
		$settings = self::get();
		$name     = self::OPTION;
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Status of the copy', 'performant-duplicate-page' ); ?></th>
						<td><fieldset>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[status]" value="draft" <?php checked( 'draft', $settings['status'] ); ?>> <?php esc_html_e( 'Draft', 'performant-duplicate-page' ); ?></label><br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[status]" value="pending" <?php checked( 'pending', $settings['status'] ); ?>> <?php esc_html_e( 'Pending review', 'performant-duplicate-page' ); ?></label>
						</fieldset></td>
					</tr>
					<tr>
						<th scope="row"><label for="perfdup-suffix"><?php esc_html_e( 'Title suffix', 'performant-duplicate-page' ); ?></label></th>
						<td>
							<input type="text" id="perfdup-suffix" class="regular-text" maxlength="<?php echo (int) self::MAX_SUFFIX; ?>" name="<?php echo esc_attr( $name ); ?>[suffix]" value="<?php echo esc_attr( $settings['suffix'] ); ?>">
							<p class="description"><?php esc_html_e( 'Leave empty to keep the original title.', 'performant-duplicate-page' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Post types', 'performant-duplicate-page' ); ?></th>
						<td><fieldset>
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>[post_types][]" value="">
							<?php foreach ( self::editable_types() as $type ) : ?>
								<?php $object = get_post_type_object( $type ); ?>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[post_types][]" value="<?php echo esc_attr( $type ); ?>" <?php checked( self::allows_type( $type ) ); ?>> <?php echo esc_html( $object ? $object->labels->name : $type ); ?></label><br>
							<?php endforeach; ?>
						</fieldset></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Admin bar', 'performant-duplicate-page' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[admin_bar]" value="1" <?php checked( $settings['admin_bar'] ); ?>> <?php esc_html_e( 'Show "Copy to a new draft" in the admin bar', 'performant-duplicate-page' ); ?></label></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
