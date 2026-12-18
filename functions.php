<?php
/**
 * Template tags
 *
 * These global functions are used by Orbis Projects and Orbis themes.
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

declare(strict_types=1);

use Pronamic\Orbis\Projects\Project;

if ( ! \function_exists( 'orbis_project_get_the_logged_time' ) ) {
	/**
	 * Get the logged time of the current project.
	 *
	 * @param string $format Format.
	 * @return string|false
	 */
	function orbis_project_get_the_logged_time( $format = 'HH:MM' ) {
		$orbis_project = new Project( \get_post() );

		return \orbis_time( $orbis_project->get_registered_seconds(), $format );
	}
}

if ( ! \function_exists( 'orbis_project_the_logged_time' ) ) {
	/**
	 * Display the logged time of the current project.
	 *
	 * @param string $format Format.
	 * @return void
	 */
	function orbis_project_the_logged_time( $format = 'HH:MM' ) {
		echo \esc_html( (string) \orbis_project_get_the_logged_time( $format ) );
	}
}

if ( ! \function_exists( 'orbis_project_in_time' ) ) {
	/**
	 * Check whether the logged time of the current project is within the available time.
	 *
	 * @return bool
	 */
	function orbis_project_in_time() {
		$post = \get_post();

		$orbis_project  = new Project( $post );
		$logged_seconds = $orbis_project->get_registered_seconds();

		if ( isset( $post->project_number_seconds ) ) {
			return $logged_seconds <= $post->project_number_seconds;
		}

		return true;
	}
}
