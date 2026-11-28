<?php
/**
 * The WooCommerce settings page and its form handlers.
 *
 * @package BrightDeskCheckoutFieldEditor
 */

namespace BrightDesk\CheckoutFieldEditor;

defined( 'ABSPATH' ) || exit;

const PAGE = 'brightdesk-rename-reorder-checkout-fields';

/**
 * Add the settings page to WooCommerce.
 */
function add_menu(): void {
	add_submenu_page(
		'woocommerce',
		__( 'Rename & Reorder Checkout Fields', 'brightdesk-rename-reorder-checkout-fields' ),
		__( 'Rename & Reorder Checkout Fields', 'brightdesk-rename-reorder-checkout-fields' ),
		'manage_woocommerce',
		PAGE,
		__NAMESPACE__ . '\\render_admin'
	);
}
add_action( 'admin_menu', __NAMESPACE__ . '\\add_menu', 60 );

/**
 * Get the URL of a settings tab.
 *
 * @param string $tab Tab name.
 * @return string
 */
function page_url( string $tab = 'fields' ): string {
	return add_query_arg(
		array(
			'page' => PAGE,
			'view' => $tab,
		),
		admin_url( 'admin.php' )
	);
}

/**
 * Show the WooCommerce editor.
 */
function render_admin(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only tab and status values.
	$transfer = isset( $_GET['view'] ) && 'transfer' === $_GET['view'];
	$result   = isset( $_GET['result'] ) && is_string( $_GET['result'] ) ? sanitize_key( wp_unslash( $_GET['result'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	$messages = array(
		'saved'    => __( 'Checkout fields saved.', 'brightdesk-rename-reorder-checkout-fields' ),
		'imported' => __( 'Checkout fields imported.', 'brightdesk-rename-reorder-checkout-fields' ),
		'invalid'  => __( 'Check your field settings or JSON and try again.', 'brightdesk-rename-reorder-checkout-fields' ),
		'failed'   => __( 'Settings could not be saved. Try again.', 'brightdesk-rename-reorder-checkout-fields' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'BrightDesk Rename & Reorder Checkout Fields', 'brightdesk-rename-reorder-checkout-fields' ); ?></h1>
		<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Checkout editor settings', 'brightdesk-rename-reorder-checkout-fields' ); ?>">
			<a href="<?php echo esc_url( page_url() ); ?>" class="nav-tab<?php echo $transfer ? '' : ' nav-tab-active'; ?>" <?php echo $transfer ? '' : 'aria-current="page"'; ?>><?php esc_html_e( 'Checkout fields', 'brightdesk-rename-reorder-checkout-fields' ); ?></a>
			<a href="<?php echo esc_url( page_url( 'transfer' ) ); ?>" class="nav-tab<?php echo $transfer ? ' nav-tab-active' : ''; ?>" <?php echo $transfer ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Import and export', 'brightdesk-rename-reorder-checkout-fields' ); ?></a>
		</nav>
		<?php if ( isset( $messages[ $result ] ) ) : ?>
			<p role="status"><strong><?php echo esc_html( $messages[ $result ] ); ?></strong></p>
		<?php endif; ?>

		<?php
		if ( $transfer ) {
			render_transfer();
		} else {
			render_fields();
		}
		?>
		<p>
			<?php
			printf(
				/* translators: %s: Linked product name. */
				esc_html__( 'Need custom checkout fields? %s adds text, select and checkbox fields.', 'brightdesk-rename-reorder-checkout-fields' ),
				'<a href="https://brightdeskapps.com/woocommerce/checkout-field-editor-blocks">' . esc_html__( 'BrightDesk Checkout Field Editor Pro', 'brightdesk-rename-reorder-checkout-fields' ) . '</a>'
			);
			?>
		</p>
	</div>
	<?php
}

/**
 * Show field controls in a native WordPress settings table.
 */
function render_fields(): void {
	$settings = read_field_settings();
	?>
	<p><?php esc_html_e( 'Address settings apply to billing and shipping. Lower positions appear first within a checkout section.', 'brightdesk-rename-reorder-checkout-fields' ); ?></p>
	<p><?php esc_html_e( 'WooCommerce requires Country / Region and Email address. The Checkout block keeps email in its contact section.', 'brightdesk-rename-reorder-checkout-fields' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'brightdesk_checkout_fields_save' ); ?>
		<input type="hidden" name="action" value="brightdesk_checkout_fields_save">
		<div class="table-responsive">
			<table class="widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Field', 'brightdesk-rename-reorder-checkout-fields' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Label', 'brightdesk-rename-reorder-checkout-fields' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Visibility', 'brightdesk-rename-reorder-checkout-fields' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Requirement', 'brightdesk-rename-reorder-checkout-fields' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Position', 'brightdesk-rename-reorder-checkout-fields' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( definitions() as $key => list( $label, $position ) ) : ?>
						<?php render_field( $key, $label, $position, $settings[ $key ] ?? field_defaults() ); ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php submit_button( __( 'Save checkout fields', 'brightdesk-rename-reorder-checkout-fields' ) ); ?>
	</form>
	<?php
}

/**
 * Show editable settings for one field.
 *
 * @param string $key Core field ID.
 * @param string $label Default label.
 * @param int    $position Default position.
 * @param array  $field Saved settings for the field.
 */
function render_field( string $key, string $label, int $position, array $field ): void {
	$prefix    = "brightdesk-checkout-{$key}";
	$name      = "brightdesk_fields[{$key}]";
	$essential = in_array( $key, array( 'country', 'email' ), true );
	$default   = __( 'Store default', 'brightdesk-rename-reorder-checkout-fields' );
	?>
	<tr>
		<th scope="row" id="<?php echo esc_attr( $prefix ); ?>"><?php echo esc_html( $label ); ?></th>
		<td>
			<input type="text" name="<?php echo esc_attr( $name ); ?>[label]"
				aria-labelledby="<?php echo esc_attr( $prefix ); ?> <?php echo esc_attr( $prefix ); ?>-label"
				value="<?php echo esc_attr( $field['label'] ); ?>" placeholder="<?php echo esc_attr( $label ); ?>">
			<span class="screen-reader-text" id="<?php echo esc_attr( $prefix ); ?>-label"><?php esc_html_e( 'Label', 'brightdesk-rename-reorder-checkout-fields' ); ?></span>
		</td>
		<?php if ( $essential ) : ?>
			<td>
				<?php esc_html_e( 'Show', 'brightdesk-rename-reorder-checkout-fields' ); ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[visibility]" value="default">
			</td>
			<td>
				<?php esc_html_e( 'Required', 'brightdesk-rename-reorder-checkout-fields' ); ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[requirement]" value="default">
			</td>
		<?php else : ?>
			<td>
				<?php
				render_select(
					$name . '[visibility]',
					$prefix,
					__( 'Visibility', 'brightdesk-rename-reorder-checkout-fields' ),
					$field['visibility'],
					array(
						'default' => $default,
						'visible' => __( 'Show', 'brightdesk-rename-reorder-checkout-fields' ),
						'hidden'  => __( 'Hide', 'brightdesk-rename-reorder-checkout-fields' ),
					)
				);
				?>
			</td>
			<td>
				<?php
				render_select(
					$name . '[requirement]',
					$prefix,
					__( 'Requirement', 'brightdesk-rename-reorder-checkout-fields' ),
					$field['requirement'],
					array(
						'default'  => $default,
						'required' => __( 'Required', 'brightdesk-rename-reorder-checkout-fields' ),
						'optional' => __( 'Optional', 'brightdesk-rename-reorder-checkout-fields' ),
					)
				);
				?>
			</td>
		<?php endif; ?>
		<td>
			<input class="small-text" type="number" min="1" max="999" name="<?php echo esc_attr( $name ); ?>[priority]"
				aria-labelledby="<?php echo esc_attr( $prefix ); ?> <?php echo esc_attr( $prefix ); ?>-position"
				value="<?php echo esc_attr( (string) $field['priority'] ); ?>" placeholder="<?php echo esc_attr( (string) $position ); ?>">
			<span class="screen-reader-text" id="<?php echo esc_attr( $prefix ); ?>-position"><?php esc_html_e( 'Position', 'brightdesk-rename-reorder-checkout-fields' ); ?></span>
		</td>
	</tr>
	<?php
}

/**
 * Render an accessible selector with an explicit name.
 *
 * @param string $name Form field name.
 * @param string $row ID of the row heading.
 * @param string $label Control label.
 * @param string $value Current value.
 * @param array  $choices Available values and labels.
 */
function render_select( string $name, string $row, string $label, string $value, array $choices ): void {
	$id = sanitize_key( $name );
	?>
	<select name="<?php echo esc_attr( $name ); ?>" aria-labelledby="<?php echo esc_attr( $row . ' ' . $id ); ?>">
		<?php foreach ( $choices as $key => $text ) : ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, $key ); ?>><?php echo esc_html( $text ); ?></option>
		<?php endforeach; ?>
	</select>
	<span class="screen-reader-text" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></span>
	<?php
}

/**
 * Show the JSON transfer controls.
 */
function render_transfer(): void {
	$download = wp_nonce_url(
		add_query_arg( 'action', 'brightdesk_checkout_fields_export', admin_url( 'admin-post.php' ) ),
		'brightdesk_checkout_fields_export'
	);
	?>
	<h2><?php esc_html_e( 'Export settings', 'brightdesk-rename-reorder-checkout-fields' ); ?></h2>
	<p><a class="button" href="<?php echo esc_url( $download ); ?>"><?php esc_html_e( 'Download JSON', 'brightdesk-rename-reorder-checkout-fields' ); ?></a></p>
	<h2><?php esc_html_e( 'Import settings', 'brightdesk-rename-reorder-checkout-fields' ); ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'brightdesk_checkout_fields_save' ); ?>
		<input type="hidden" name="action" value="brightdesk_checkout_fields_save">
		<p><label for="brightdesk-checkout-json"><?php esc_html_e( 'Paste the contents of a checkout settings JSON file. Importing replaces your saved field settings.', 'brightdesk-rename-reorder-checkout-fields' ); ?></label></p>
		<textarea class="large-text code" id="brightdesk-checkout-json" name="brightdesk_json" rows="12" required></textarea>
		<?php submit_button( __( 'Import and replace settings', 'brightdesk-rename-reorder-checkout-fields' ) ); ?>
	</form>
	<?php
}

/**
 * Check authorization and process the save or import form.
 */
function save_settings(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'You cannot manage checkout settings.', 'brightdesk-rename-reorder-checkout-fields' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'brightdesk_checkout_fields_save' );

	$import = isset( $_POST['brightdesk_json'] );
	if ( isset( $_POST['brightdesk_json'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Preserve JSON syntax; decode and validate the complete structure below.
		$json    = is_string( $_POST['brightdesk_json'] ) ? wp_unslash( $_POST['brightdesk_json'] ) : '';
		$decoded = json_decode( $json, true, 8 );
		$input   = 1 === ( $decoded['version'] ?? null ) ? ( $decoded['core'] ?? null ) : null;
	} else {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The field schema checks and sanitizes every accepted value.
		$input = isset( $_POST['brightdesk_fields'] ) && is_array( $_POST['brightdesk_fields'] ) ? wp_unslash( $_POST['brightdesk_fields'] ) : null;
	}
	$settings = clean_settings( $input );
	$result   = 'invalid';
	if ( null !== $settings ) {
		$stored = update_option( OPTION, $settings, false ) || read_field_settings() === $settings;
		$result = $stored ? ( $import ? 'imported' : 'saved' ) : 'failed';
	}

	wp_safe_redirect( add_query_arg( 'result', $result, page_url( $import ? 'transfer' : 'fields' ) ) );
	exit;
}
add_action( 'admin_post_brightdesk_checkout_fields_save', __NAMESPACE__ . '\\save_settings' );

/**
 * Download a JSON copy of the saved field configuration.
 */
function export_settings(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'You cannot manage checkout settings.', 'brightdesk-rename-reorder-checkout-fields' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'brightdesk_checkout_fields_export' );

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="brightdesk-checkout-fields.json"' );
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode produces a JSON attachment, not HTML.
	echo wp_json_encode(
		array(
			'version' => 1,
			'core'    => (object) read_field_settings(),
		),
		JSON_PRETTY_PRINT
	);
	exit;
}
add_action( 'admin_post_brightdesk_checkout_fields_export', __NAMESPACE__ . '\\export_settings' );
