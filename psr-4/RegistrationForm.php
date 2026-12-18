<?php
/**
 * Registration form
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Timesheets;

use DateTime;
use Pronamic\Orbis\Contacts\ContactsTable;

/**
 * Registration form class
 *
 * Handles the submission of the timesheet registration form on the front end.
 */
final class RegistrationForm {
	/**
	 * Errors, keyed by field name.
	 *
	 * @var array<string, string>
	 */
	private array $errors = [];

	/**
	 * Construct registration form.
	 *
	 * @param TimesheetEntryRepository $entries Timesheet entry repository.
	 */
	public function __construct(
		private readonly TimesheetEntryRepository $entries
	) {
	}

	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'template_redirect', $this->maybe_save_entry( ... ) );
	}

	/**
	 * Get errors.
	 *
	 * @return array<string, string>
	 */
	public function get_errors(): array {
		return $this->errors;
	}

	/**
	 * Print the class attribute of a form field, with an `error` class when the field has an error.
	 *
	 * @param string[] $classes  Classes.
	 * @param string   $field_id Field ID.
	 * @return void
	 */
	public function field_class( array $classes, string $field_id ): void {
		if ( \array_key_exists( $field_id, $this->errors ) ) {
			$classes[] = 'error';
		}

		\printf( 'class="%s"', \esc_attr( \implode( ' ', $classes ) ) );
	}

	/**
	 * Get a timesheet entry from the input.
	 *
	 * @param INPUT_GET|INPUT_POST|INPUT_COOKIE|INPUT_SERVER|INPUT_ENV $type Input type.
	 * @return TimesheetEntry
	 */
	public function get_entry_from_input( int $type = \INPUT_POST ): TimesheetEntry {
		$entry = new TimesheetEntry();

		$entry->id = Input::int( $type, 'orbis_registration_id' );

		if ( \class_exists( ContactsTable::class ) ) {
			$entry->contact_id   = Input::int( $type, 'orbis_registration_contact_id' );
			$entry->contact_name = $this->entries->get_contact_name( $entry->contact_id );
		}

		$entry->project_id   = Input::int( $type, 'orbis_registration_project_id' );
		$entry->project_name = $this->entries->get_project_name( $entry->project_id );

		$entry->subscription_id   = Input::int( $type, 'orbis_registration_subscription_id' );
		$entry->subscription_name = $this->entries->get_subscription_name( $entry->subscription_id );

		$entry->activity_id = Input::int( $type, 'orbis_registration_activity_id' );
		$entry->description = Input::text( $type, 'orbis_registration_description', true );

		$date_string = Input::text( $type, 'orbis_registration_date' );

		if ( ! empty( $date_string ) ) {
			$entry->set_date( new DateTime( $date_string ) );
		}

		if ( \filter_has_var( $type, 'orbis_registration_time' ) ) {
			$entry->time = \orbis_filter_time_input( $type, 'orbis_registration_time' );
		}

		if ( \filter_has_var( $type, 'orbis_registration_hours' ) ) {
			$hours   = (int) Input::int( $type, 'orbis_registration_hours' );
			$minutes = (int) Input::int( $type, 'orbis_registration_minutes' );

			$entry->time = $hours * 3600 + $minutes * 60;
		}

		$entry->user_id = \get_current_user_id();

		return $entry;
	}

	/**
	 * Maybe save a timesheet entry from the registration form.
	 *
	 * @return void
	 */
	private function maybe_save_entry(): void {
		if ( ! \filter_has_var( \INPUT_POST, 'orbis_timesheets_add_registration' ) ) {
			return;
		}

		$nonce = Input::text( \INPUT_POST, 'orbis_timesheets_new_registration_nonce' );

		if ( ! \wp_verify_nonce( (string) $nonce, 'orbis_timesheets_add_new_registration' ) ) {
			return;
		}

		$entry = $this->get_entry_from_input();

		if ( empty( $entry->contact_id ) && empty( $entry->project_id ) && empty( $entry->subscription_id ) ) {
			$this->errors['orbis_registration_contact_id']      = '';
			$this->errors['orbis_registration_project_id']      = '';
			$this->errors['orbis_registration_subscription_id'] = '';
			$this->errors['orbis_registration_on']              = \__( 'You have to specify a contact or project.', 'orbis-timesheets' );
		}

		if ( empty( $entry->project_id ) ) {
			$this->errors['orbis_registration_project_id'] = '';
			$this->errors['orbis_registration_on']         = \__( 'You have to specify an project.', 'orbis-timesheets' );
		}

		$required_word_count = 2;

		if ( \str_word_count( (string) $entry->description ) < $required_word_count ) {
			/* translators: %d: required number of words */
			$this->errors['orbis_registration_description'] = \sprintf( \__( 'You have to specify an description (%d words).', 'orbis-timesheets' ), $required_word_count );
		}

		if ( empty( $entry->activity_id ) ) {
			$this->errors['orbis_registration_activity_id'] = \__( 'You have to specify an activity.', 'orbis-timesheets' );
		}

		if ( [] !== $this->errors ) {
			return;
		}

		$message = empty( $entry->id ) ? 'added' : 'updated';

		$result = $this->entries->save( $entry );

		if ( ! $result ) {
			$this->errors['orbis_registration_error'] = \__( 'Could not add timesheet entry.', 'orbis-timesheets' );

			return;
		}

		$url = \add_query_arg(
			[
				'entry_id' => false,
				'action'   => false,
				'message'  => $message,
				'date'     => $entry->get_date()->format( 'Y-m-d' ),
			]
		);

		\wp_safe_redirect( $url );

		exit;
	}
}
