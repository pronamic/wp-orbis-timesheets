<?php
/**
 * Timesheet entry
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2024 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Timesheets;

use DateTime;

/**
 * Timesheet entry class
 */
final class TimesheetEntry {
	/**
	 * Identifier.
	 *
	 * @var int|string|null
	 */
	public $id;

	/**
	 * Contact ID.
	 *
	 * @var int|string|null
	 */
	public $contact_id;

	/**
	 * Contact name.
	 *
	 * @var string|null
	 */
	public $contact_name;

	/**
	 * Project ID.
	 *
	 * @var int|string|null
	 */
	public $project_id;

	/**
	 * Project name.
	 *
	 * @var string|null
	 */
	public $project_name;

	/**
	 * Subscription ID.
	 *
	 * @var int|string|null
	 */
	public $subscription_id;

	/**
	 * Subscription name.
	 *
	 * @var string|null
	 */
	public $subscription_name;

	/**
	 * Activity ID.
	 *
	 * @var int|string|null
	 */
	public $activity_id;

	/**
	 * Description.
	 *
	 * @var string|null
	 */
	public $description;

	/**
	 * Date.
	 *
	 * @var DateTime
	 */
	public $date;

	/**
	 * Time in seconds.
	 *
	 * @var int|string|null
	 */
	public $time;

	/**
	 * User ID.
	 *
	 * @var int|null
	 */
	public $user_id;

	public function __construct() {
		$this->date = new DateTime();
	}

	public function get_date(): DateTime {
		return $this->date;
	}

	public function set_date( DateTime $date ): void {
		$this->date = $date;
	}
}
