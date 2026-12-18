<?php
/**
 * Input
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Timesheets;

/**
 * Input class
 */
final class Input {
	/**
	 * Get an integer input variable.
	 *
	 * Returns `null` when the variable is not set or does not hold a valid integer,
	 * this keeps the `empty()` checks throughout this plugin working as expected.
	 *
	 * @param INPUT_GET|INPUT_POST|INPUT_COOKIE|INPUT_SERVER|INPUT_ENV $type Input type.
	 * @param string                                                   $name Name of the input variable.
	 * @return int|null
	 */
	public static function int( int $type, string $name ): ?int {
		$value = \filter_input( $type, $name, \FILTER_VALIDATE_INT );

		return \is_int( $value ) ? $value : null;
	}

	/**
	 * Get a sanitized text input variable.
	 *
	 * @param INPUT_GET|INPUT_POST|INPUT_COOKIE|INPUT_SERVER|INPUT_ENV $type     Input type.
	 * @param string                                                   $name     Name of the input variable.
	 * @param bool                                                     $textarea Whether to keep new lines in the value.
	 * @return string|null
	 */
	public static function text( int $type, string $name, bool $textarea = false ): ?string {
		$value = \filter_input( $type, $name, \FILTER_UNSAFE_RAW ); // phpcs:ignore WordPressVIPMinimum.Security.PHPFilterFunctions.RestrictedFilter -- Value is sanitized below.

		if ( ! \is_string( $value ) ) {
			return null;
		}

		return $textarea ? \sanitize_textarea_field( $value ) : \sanitize_text_field( $value );
	}
}
