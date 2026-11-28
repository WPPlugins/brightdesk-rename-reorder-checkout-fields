<?php
/**
 * Locale and order integration for WooCommerce's core fields.
 *
 * @package BrightDeskCheckoutFieldEditor
 */

namespace BrightDesk\CheckoutFieldEditor;

use Automattic\WooCommerce\Blocks\Assets\AssetDataRegistry;
use Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields;
use Automattic\WooCommerce\Blocks\Package;

defined( 'ABSPATH' ) || exit;

/**
 * Apply one field configuration to the classic checkout and the Checkout block.
 */
final class Core_Fields {
	/**
	 * Reader for the currently saved settings.
	 *
	 * @var callable
	 */
	private $read_settings;

	/**
	 * Construct the integration.
	 *
	 * @param callable $read_settings Reads the current core field settings.
	 */
	public function __construct( callable $read_settings ) {
		$this->read_settings = $read_settings;
	}

	/**
	 * Register the WooCommerce integrations.
	 */
	public function register(): void {
		add_filter( 'woocommerce_default_address_fields', array( $this, 'apply_address_rules' ), 90 );
		add_filter( 'woocommerce_get_country_locale_default', array( $this, 'apply_address_rules' ), 90 );
		add_filter( 'woocommerce_get_country_locale', array( $this, 'country_locales' ), 90 );
		add_filter( 'woocommerce_checkout_fields', array( $this, 'classic_fields' ), 90 );
		add_filter( 'woocommerce_admin_billing_fields', array( $this, 'order_labels' ), 90 );
		add_filter( 'woocommerce_admin_shipping_fields', array( $this, 'order_labels' ), 90 );
		add_action( 'woocommerce_blocks_checkout_enqueue_data', array( $this, 'block_email_label' ), 9 );

		foreach ( array( 'company', 'address_2', 'phone' ) as $key ) {
			$status = function ( $previous ) use ( $key ) {
				$setting     = call_user_func( $this->read_settings )[ $key ] ?? array();
				$visibility  = $setting['visibility'] ?? 'default';
				$requirement = $setting['requirement'] ?? 'default';

				if ( 'hidden' === $visibility ) {
					return 'hidden';
				}
				if ( 'visible' === $visibility || in_array( $previous, array( 'optional', 'required' ), true ) ) {
					if ( 'default' !== $requirement ) {
						return $requirement;
					}
					return 'required' === $previous ? 'required' : 'optional';
				}
				return $previous;
			};
			add_filter( "option_woocommerce_checkout_{$key}_field", $status, 90 );
			add_filter( "default_option_woocommerce_checkout_{$key}_field", $status, 90 );
		}
	}

	/**
	 * Translate field settings to WooCommerce's locale metadata.
	 *
	 * @param array $fields Locale fields, which may contain only country overrides.
	 * @return array
	 */
	public function apply_address_rules( array $fields ): array {
		foreach ( call_user_func( $this->read_settings ) as $key => $setting ) {
			if ( 'email' === $key ) {
				continue;
			}

			$rules = array();
			if ( '' !== $setting['label'] ) {
				$rules['label'] = $setting['label'];
			}
			if ( null !== $setting['priority'] ) {
				$rules['priority'] = $setting['priority'];
				$rules['index']    = $setting['priority'];
			}
			$option_hidden = in_array( $key, array( 'company', 'address_2', 'phone' ), true ) &&
				'hidden' === get_option( "woocommerce_checkout_{$key}_field" );
			if ( 'country' !== $key && ( 'hidden' === $setting['visibility'] || $option_hidden ) ) {
				$rules['hidden'] = true;
			}
			if ( 'country' !== $key && 'default' !== $setting['requirement'] ) {
				$rules['required'] = 'required' === $setting['requirement'];
			}
			if ( ! $rules ) {
				continue;
			}

			$field = array_replace( $fields[ $key ] ?? array(), $rules );
			// Fields WooCommerce hides for a country stay optional there.
			if ( ! empty( $field['hidden'] ) ) {
				$field['required'] = false;
			}
			$fields[ $key ] = $field;
		}

		return $fields;
	}

	/**
	 * Keep country overrides synchronized with the default locale.
	 *
	 * @param array $locale Per-country field definitions.
	 * @return array
	 */
	public function country_locales( array $locale ): array {
		foreach ( $locale as $country => $fields ) {
			$locale[ $country ] = $this->apply_address_rules( $fields );
		}
		return $locale;
	}

	/**
	 * Apply the same rules to shortcode checkout and its separate billing email.
	 *
	 * @param array $groups Checkout field groups.
	 * @return array
	 */
	public function classic_fields( array $groups ): array {
		$settings = call_user_func( $this->read_settings );
		$rules    = $this->apply_address_rules( array() );
		foreach ( array( 'billing', 'shipping' ) as $group ) {
			foreach ( $rules as $key => $field ) {
				$name = $group . '_' . $key;
				if ( ! isset( $groups[ $group ][ $name ] ) ) {
					continue;
				}
				if ( ! empty( $field['hidden'] ) ) {
					unset( $groups[ $group ][ $name ] );
					continue;
				}
				if ( ! empty( $groups[ $group ][ $name ]['hidden'] ) ) {
					$field['required'] = false;
				}
				$groups[ $group ][ $name ] = array_replace( $groups[ $group ][ $name ], $field );
			}
		}

		$email = $settings['email'] ?? array();
		if ( isset( $groups['billing']['billing_email'] ) ) {
			if ( ! empty( $email['label'] ) ) {
				$groups['billing']['billing_email']['label'] = $email['label'];
			}
			if ( isset( $email['priority'] ) ) {
				$groups['billing']['billing_email']['priority'] = $email['priority'];
			}
		}

		return $groups;
	}

	/**
	 * Use the configured labels when editing an existing order.
	 *
	 * @param array $fields WooCommerce order address fields.
	 * @return array
	 */
	public function order_labels( array $fields ): array {
		foreach ( call_user_func( $this->read_settings ) as $key => $setting ) {
			if ( isset( $fields[ $key ] ) && '' !== $setting['label'] ) {
				$fields[ $key ]['label'] = $setting['label'];
			}
		}

		return $fields;
	}

	/**
	 * Set the contact email label before WooCommerce enqueues the block field data.
	 */
	public function block_email_label(): void {
		$email = call_user_func( $this->read_settings )['email']['label'] ?? '';
		if ( '' === $email || ! method_exists( CheckoutFields::class, 'get_core_fields' ) ) {
			return;
		}

		$container = Package::container();
		$registry  = $container->get( AssetDataRegistry::class );
		if ( $registry->exists( 'defaultFields' ) ) {
			return;
		}

		$service                  = $container->get( CheckoutFields::class );
		$fields                   = $service->get_core_fields();
		$fields['email']['label'] = $email;
		$registry->add( 'defaultFields', array_merge( $fields, $service->get_additional_fields() ) );
	}
}
