<?php
/**
 * Orbis Timesheets
 *
 * @package   Pronamic\Orbis\Timesheets
 * @author    Pronamic
 * @copyright 2024 Pronamic
 * @license   GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       Orbis Timesheets
 * Plugin URI:        https://wp.pronamic.directory/plugins/orbis-timesheets/
 * Description:       Time Management, Timesheet, Time Tracking solution for WordPress. Orbis Timesheets enables you to track your work time.
 * Version:           1.4.0
 * Requires at least: 5.2
 * Requires PHP:      8.2
 * Author:            Pronamic
 * Author URI:        https://www.pronamic.eu/
 * Text Domain:       orbis-timesheets
 * Domain Path:       /languages/
 * License:           GPL v2 or later
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Update URI:        https://wp.pronamic.directory/plugins/orbis-timesheets/
 * GitHub URI:        https://github.com/pronamic/wp-orbis-timesheets
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Timesheets;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

( static function (): void {
	$autoload_path = __DIR__ . '/vendor/autoload_packages.php';

	if ( \file_exists( $autoload_path ) ) {
		require_once $autoload_path;
	}

	/**
	 * Action Scheduler.
	 *
	 * @link https://actionscheduler.org/
	 */
	require_once __DIR__ . '/packages/woocommerce/action-scheduler/action-scheduler.php';

	require_once __DIR__ . '/functions.php';

	Plugin::instance();
} )();
