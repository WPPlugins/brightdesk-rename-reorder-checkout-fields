<?php
/**
 * Checkout field settings.
 *
 * @package BrightDeskCheckoutFieldEditor
 */

namespace BrightDesk\CheckoutFieldEditor;

defined( 'ABSPATH' ) || exit;

const OPTION = 'brightdesk_checkout_fields_lite';

/**
 * Get the core fields and their default positions.
 *
 * @return array
 */
function definitions(): array {
	return array(
		'first_name' => array( __( 'First name', 'brightdesk-rename-reorder-checkout-fields' ), 10 ),
		'last_name'  => array( __( 'Last name', 'brightdesk-rename-reorder-checkout-fields' ), 20 ),
		'company'    => array( __( 'Company', 'brightdesk-rename-reorder-checkout-fields' ), 30 ),
		'country'    => array( __( 'Country / Region', 'brightdesk-rename-reorder-checkout-fields' ), 40 ),
		'address_1'  => array( __( 'Street address', 'brightdesk-rename-reorder-checkout-fields' ), 50 ),
		'address_2'  => array( __( 'Address line 2', 'brightdesk-rename-reorder-checkout-fields' ), 60 ),
		'city'       => array( __( 'City', 'brightdesk-rename-reorder-checkout-fields' ), 70 ),
		'state'      => array( __( 'State / Region', 'brightdesk-rename-reorder-checkout-fields' ), 80 ),
		'postcode'   => array( __( 'Postcode / ZIP', 'brightdesk-rename-reorder-checkout-fields' ), 90 ),
		'phone'      => array( __( 'Phone', 'brightdesk-rename-reorder-checkout-fields' ), 100 ),
		'email'      => array( __( 'Email address', 'brightdesk-rename-reorder-checkout-fields' ), 110 ),
	);
}

/**
 * Return the values that leave WooCommerce in control of a field.
 *
 * @return array
 */
function field_defaults(): array {
	return array(
		'label'       => '',
		'visibility'  => 'default',
		'requirement' => 'default',
		'priority'    => null,
	);
}

/**
 * Get saved field changes.
 *
 * @return array
 */
function read_field_settings(): array {
	$settings = get_option( OPTION, array() );
	return is_array( $settings ) ? $settings : array();
}

/**
 * Validate and normalize a settings file or form.
 *
 * @param mixed $input Field settings.
 * @return array|null Null when the input is invalid.
 */
function clean_settings( $input ): ?array {
	if ( ! is_array( $input ) ) {
		return null;
	}

	$fields   = definitions();
	$defaults = field_defaults();
	$result   = array();

	foreach ( $input as $key => $field ) {
		if ( ! isset( $fields[ $key ] ) || ! is_array( $field ) ||
			! isset( $field['label'], $field['visibility'], $field['requirement'] ) ||
			! is_string( $field['label'] ) ||
			! in_array( $field['visibility'], array( 'default', 'visible', 'hidden' ), true ) ||
			! in_array( $field['requirement'], array( 'default', 'required', 'optional' ), true ) ) {
			return null;
		}

		$priority = $field['priority'] ?? null;
		if ( '' === $priority ) {
			$priority = null;
		}
		if ( is_string( $priority ) && preg_match( '/\A[0-9]{1,3}\z/', $priority ) ) {
			$priority = (int) $priority;
		}
		if ( null !== $priority && ( ! is_int( $priority ) || $priority < 1 || $priority > 999 ) ) {
			return null;
		}

		$essential = in_array( $key, array( 'country', 'email' ), true );
		$label     = sanitize_text_field( $field['label'] );
		if ( strlen( $label ) > 300 ) {
			return null;
		}

		$clean = array(
			'label'       => $label,
			'visibility'  => $essential ? 'default' : $field['visibility'],
			'requirement' => $essential ? 'default' : $field['requirement'],
			'priority'    => $priority,
		);

		if ( $defaults !== $clean ) {
			$result[ $key ] = $clean;
		}
	}

	return $result;
}
