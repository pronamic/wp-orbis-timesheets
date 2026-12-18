<?php
/**
 * Annual overview script
 *
 * Initializes the Bootstrap tooltips, the theme loads the Bootstrap bundle in the footer.
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<script>
	document.addEventListener( 'DOMContentLoaded', function () {
		if ( ! window.bootstrap || ! window.bootstrap.Tooltip ) {
			return;
		}

		document.querySelectorAll( '[data-bs-toggle="tooltip"]' ).forEach( function ( element ) {
			window.bootstrap.Tooltip.getOrCreateInstance( element );
		} );
	} );
</script>
