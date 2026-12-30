<?php
/**
 * Provide the COLOURS product colour swatch map.
 *
 * @package Colours_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolve WooCommerce colour attribute terms to frontend swatch colours.
 */
final class Colours_Core_Colour_Swatches {

	/**
	 * Neutral swatch used when a colour is not recognized.
	 *
	 * @var string
	 */
	const FALLBACK_HEX = '#D8D4CF';

	/**
	 * Filter for controlled site-specific mapping overrides.
	 *
	 * @var string
	 */
	const MAPPING_FILTER = 'colours_core_colour_swatch_mapping';

	/**
	 * Canonical colour mapping.
	 *
	 * @var array
	 */
	private const MAPPING = array(
		'navy-blue' => array(
			'name'    => 'Navy Blue',
			'hex'     => '#000080',
			'aliases' => array( 'navy' ),
		),
		'black'     => array(
			'name'    => 'Black',
			'hex'     => '#000000',
			'aliases' => array(),
		),
		'beige'     => array(
			'name'    => 'Beige',
			'hex'     => '#F5F5DC',
			'aliases' => array(),
		),
		'brown'     => array(
			'name'    => 'Brown',
			'hex'     => '#A52A2A',
			'aliases' => array(),
		),
		'grey'      => array(
			'name'    => 'Grey',
			'hex'     => '#808080',
			'aliases' => array( 'gray' ),
		),
		'maroon'    => array(
			'name'    => 'Maroon',
			'hex'     => '#800000',
			'aliases' => array(),
		),
		'olive'     => array(
			'name'    => 'Olive',
			'hex'     => '#808000',
			'aliases' => array(),
		),
		'white'     => array(
			'name'    => 'White',
			'hex'     => '#FFFFFF',
			'aliases' => array(),
		),
	);

	/**
	 * Retrieve the canonical mapping with validated site-specific overrides.
	 *
	 * Override entries are keyed by canonical slug and may provide a name,
	 * HEX value, or additional aliases.
	 *
	 * @return array
	 */
	public static function get_mapping() {
		$filtered_mapping = apply_filters( self::MAPPING_FILTER, self::MAPPING );
		$mapping          = array();

		if ( ! is_array( $filtered_mapping ) ) {
			$filtered_mapping = array();
		}

		foreach ( self::MAPPING as $slug => $default ) {
			$override = isset( $filtered_mapping[ $slug ] ) && is_array( $filtered_mapping[ $slug ] )
				? $filtered_mapping[ $slug ]
				: array();
			$name     = isset( $override['name'] ) && is_scalar( $override['name'] )
				? sanitize_text_field( wp_unslash( (string) $override['name'] ) )
				: $default['name'];
			$hex      = isset( $override['hex'] ) && is_string( $override['hex'] )
				? sanitize_hex_color( $override['hex'] )
				: false;
			$aliases  = $default['aliases'];

			if ( isset( $override['aliases'] ) && is_array( $override['aliases'] ) ) {
				foreach ( $override['aliases'] as $alias ) {
					if ( is_scalar( $alias ) ) {
						$aliases[] = sanitize_text_field( wp_unslash( (string) $alias ) );
					}
				}
			}

			$aliases = array_values(
				array_unique(
					array_filter(
						array_map( array( __CLASS__, 'normalize_key' ), $aliases )
					)
				)
			);

			$mapping[ $slug ] = array(
				'name'    => '' !== $name ? $name : $default['name'],
				'hex'     => strtoupper( $hex ? $hex : $default['hex'] ),
				'aliases' => $aliases,
			);
		}

		return $mapping;
	}

	/**
	 * Resolve a colour name and optional WooCommerce term slug.
	 *
	 * The original sanitized colour name is returned for accessible labels.
	 *
	 * @param string $colour_name Original WooCommerce term name.
	 * @param string $colour_slug Optional WooCommerce term slug.
	 * @return array
	 */
	public static function resolve_colour( $colour_name, $colour_slug = '' ) {
		$colour_name = self::sanitize_input( $colour_name );
		$colour_slug = self::sanitize_input( $colour_slug );
		$mapping     = self::get_mapping();
		$slug        = self::normalize_key( $colour_slug );
		$name        = self::normalize_key( $colour_name );
		$resolved    = '';

		if ( isset( $mapping[ $slug ] ) ) {
			$resolved = $slug;
		} elseif ( '' !== $slug ) {
			$resolved = self::find_alias( $slug, $mapping );
		}

		if ( '' === $resolved && '' !== $name ) {
			$resolved = self::find_alias( $name, $mapping );
		}

		if ( '' === $resolved && '' !== $name ) {
			$resolved = self::find_name( $name, $mapping );
		}

		if ( '' === $colour_name && isset( $mapping[ $resolved ] ) ) {
			$colour_name = $mapping[ $resolved ]['name'];
		} elseif ( '' === $colour_name ) {
			$colour_name = $colour_slug;
		}

		return array(
			'original_name' => $colour_name,
			'slug'          => $resolved,
			'hex'           => isset( $mapping[ $resolved ] ) ? $mapping[ $resolved ]['hex'] : self::FALLBACK_HEX,
			'is_known'      => isset( $mapping[ $resolved ] ),
		);
	}

	/**
	 * Normalize a slug or name for exact comparisons.
	 *
	 * @param string $value Value to normalize.
	 * @return string
	 */
	public static function normalize_key( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$value      = strtolower( trim( sanitize_text_field( (string) $value ) ) );
		$normalized = preg_replace( '/[\s_-]+/u', '-', $value );

		return is_string( $normalized ) ? trim( $normalized, '-' ) : '';
	}

	/**
	 * Find an unambiguous exact alias match.
	 *
	 * @param string $alias   Normalized alias.
	 * @param array  $mapping Colour mapping.
	 * @return string
	 */
	private static function find_alias( $alias, $mapping ) {
		if ( isset( $mapping[ $alias ] ) ) {
			return '';
		}

		$match = '';

		foreach ( $mapping as $slug => $colour ) {
			if ( ! in_array( $alias, $colour['aliases'], true ) ) {
				continue;
			}

			if ( '' !== $match && $match !== $slug ) {
				return '';
			}

			$match = $slug;
		}

		return $match;
	}

	/**
	 * Find an unambiguous exact normalized display-name match.
	 *
	 * @param string $name    Normalized colour name.
	 * @param array  $mapping Colour mapping.
	 * @return string
	 */
	private static function find_name( $name, $mapping ) {
		$match = '';

		foreach ( $mapping as $slug => $colour ) {
			if ( $name !== self::normalize_key( $colour['name'] ) ) {
				continue;
			}

			if ( '' !== $match && $match !== $slug ) {
				return '';
			}

			$match = $slug;
		}

		return $match;
	}

	/**
	 * Sanitize a caller-provided scalar value.
	 *
	 * @param mixed $value Input value.
	 * @return string
	 */
	private static function sanitize_input( $value ) {
		return is_scalar( $value )
			? sanitize_text_field( wp_unslash( (string) $value ) )
			: '';
	}
}
