<?php
/**
 * Timesheet entry repository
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
 * Timesheet entry repository class
 */
final class TimesheetEntryRepository {
	/**
	 * Get a timesheet entry.
	 *
	 * @param int $entry_id Timesheet entry ID.
	 * @return TimesheetEntry|null
	 */
	public function get( int $entry_id ): ?TimesheetEntry {
		global $wpdb;

		$select = ',
			NULL AS contact_name
		';
		$from   = '';

		if ( \class_exists( ContactsTable::class ) ) {
			$contacts_table = ContactsTable::get_table_name();

			$select = ',
				contact.name AS contact_name
			';

			$from = <<<SQL
				LEFT JOIN
					$contacts_table AS contact
						ON timesheet.contact_id = contact.id
				SQL;
		}

		if ( ! \property_exists( $wpdb, 'orbis_subscriptions' ) || ! \property_exists( $wpdb, 'orbis_products' ) ) {
			$select .= ',
				NULL AS subscription_name
			';
		} else {
			$select .= ",
				CONCAT( subscription_product.name, ' - ', subscription.name ) AS subscription_name
			";

			$from .= <<<SQL

				LEFT JOIN
					$wpdb->orbis_subscriptions AS subscription
						ON timesheet.subscription_id = subscription.id
				LEFT JOIN
					$wpdb->orbis_products AS subscription_product
						ON subscription.product_id = subscription_product.id
				SQL;
		}

		$query = <<<SQL
			SELECT
				timesheet.id,
				timesheet.contact_id,
				timesheet.project_id,
				timesheet.subscription_id,
				timesheet.activity_id,
				timesheet.description,
				timesheet.date,
				timesheet.number_seconds,
				project.name AS project_name
				$select
			FROM
				$wpdb->orbis_timesheets AS timesheet
					LEFT JOIN
				$wpdb->orbis_projects AS project
						ON timesheet.project_id = project.id
				$from
			WHERE
				timesheet.id = %d
			;
			SQL;

		$row = $wpdb->get_row( $wpdb->prepare( $query, $entry_id ) );

		if ( null === $row ) {
			return null;
		}

		$entry = new TimesheetEntry();

		$entry->id = $row->id;

		$entry->contact_id   = $row->contact_id;
		$entry->contact_name = $row->contact_name;

		$entry->project_id   = $row->project_id;
		$entry->project_name = $row->project_name;

		$entry->subscription_id   = $row->subscription_id;
		$entry->subscription_name = $row->subscription_name;

		$entry->activity_id = $row->activity_id;
		$entry->description = $row->description;

		$entry->set_date( new DateTime( $row->date ) );

		$entry->time = $row->number_seconds;

		return $entry;
	}

	/**
	 * Save a timesheet entry, insert it when it has no ID yet, otherwise update it.
	 *
	 * @param TimesheetEntry $entry Timesheet entry.
	 * @return int|false Number of affected rows, or false on error.
	 */
	public function save( TimesheetEntry $entry ): int|false {
		global $wpdb;

		// The subscription customer takes precedence over the project customer.
		if ( ! empty( $entry->project_id ) ) {
			$entry->contact_id = $wpdb->get_var( $wpdb->prepare( "SELECT customer_id FROM $wpdb->orbis_projects WHERE id = %d;", $entry->project_id ) );
		}

		if ( ! empty( $entry->subscription_id ) ) {
			$customer_id = $wpdb->get_var( $wpdb->prepare( "SELECT customer_id FROM $wpdb->orbis_subscriptions WHERE id = %d;", $entry->subscription_id ) );

			if ( ! empty( $customer_id ) ) {
				$entry->contact_id = $customer_id;
			}
		}

		$data   = [];
		$format = [];

		$data['created']   = \gmdate( 'Y-m-d H:i:s' );
		$format['created'] = '%s';

		$data['user_id']   = $entry->user_id;
		$format['user_id'] = '%d';

		$data['contact_id']   = empty( $entry->contact_id ) ? null : $entry->contact_id;
		$format['contact_id'] = '%d';

		if ( ! empty( $entry->project_id ) ) {
			$data['project_id']   = $entry->project_id;
			$format['project_id'] = '%d';
		}

		if ( ! empty( $entry->subscription_id ) ) {
			$data['subscription_id']   = $entry->subscription_id;
			$format['subscription_id'] = '%d';
		}

		$data['activity_id']   = $entry->activity_id;
		$format['activity_id'] = '%d';

		$data['description']   = $entry->description;
		$format['description'] = '%s';

		$data['date']   = $entry->get_date()->format( 'Y-m-d' );
		$format['date'] = '%s';

		$data['number_seconds']   = $entry->time;
		$format['number_seconds'] = '%d';

		if ( empty( $entry->id ) ) {
			$result = $wpdb->insert( $wpdb->orbis_timesheets, $data, $format );

			if ( false !== $result ) {
				$entry->id = $wpdb->insert_id;
			}
		} else {
			$result = $wpdb->update(
				$wpdb->orbis_timesheets,
				$data,
				[ 'id' => $entry->id ],
				$format,
				[ 'id' => '%d' ]
			);
		}

		if ( ! empty( $entry->project_id ) ) {
			$this->update_project_registered_time( (int) $entry->project_id );
		}

		if ( false !== $result ) {
			/**
			 * Timesheet entry saved.
			 *
			 * @param int            $entry_id Timesheet entry ID.
			 * @param TimesheetEntry $entry    Timesheet entry.
			 */
			\do_action( 'orbis_timesheets_entry_saved', (int) $entry->id, $entry );
		}

		return $result;
	}

	/**
	 * Update the registered time meta of a project post.
	 *
	 * @param int $project_id Orbis project ID.
	 * @return void
	 */
	private function update_project_registered_time( int $project_id ): void {
		global $wpdb;

		$post_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->orbis_projects WHERE id = %d;", $project_id ) );

		if ( null === $post_id ) {
			return;
		}

		$registered_time = $wpdb->get_var( $wpdb->prepare( "SELECT SUM( number_seconds ) FROM $wpdb->orbis_timesheets WHERE project_id = %d;", $project_id ) );

		\update_post_meta( (int) $post_id, '_orbis_project_registered_time', $registered_time );
	}

	/**
	 * Get contact name.
	 *
	 * @param int|null $contact_id Orbis contact ID.
	 * @return string|null
	 */
	public function get_contact_name( ?int $contact_id ): ?string {
		global $wpdb;

		if ( ! \class_exists( ContactsTable::class ) ) {
			return null;
		}

		$contacts_table = ContactsTable::get_table_name();

		$query = <<<SQL
			SELECT
				CONCAT( contact.id, '. ', contact.name )
			FROM
				$contacts_table AS contact
			WHERE
				contact.id = %d
			;
			SQL;

		return $wpdb->get_var( $wpdb->prepare( $query, $contact_id ) );
	}

	/**
	 * Get project name, including the customer name and the logged and available time.
	 *
	 * @param int|null $project_id Orbis project ID.
	 * @return string|null
	 */
	public function get_project_name( ?int $project_id ): ?string {
		global $wpdb;

		$extra_select = '';
		$extra_join   = '';

		if ( \class_exists( ContactsTable::class ) ) {
			$contacts_table = ContactsTable::get_table_name();

			$extra_select = ', customer.name AS customer_name';

			$extra_join = <<<SQL
				LEFT JOIN
					$contacts_table AS customer
						ON project.customer_id = customer.id
				SQL;
		}

		$query = <<<SQL
			SELECT
				project.id AS project_id,
				project.name AS project_name,
				project.number_seconds AS project_time,
				SUM( entry.number_seconds ) AS project_logged_time
				$extra_select
			FROM
				$wpdb->orbis_projects AS project
					LEFT JOIN
				$wpdb->orbis_timesheets AS entry
						ON entry.project_id = project.id
				$extra_join
			WHERE
				project.id = %d
			;
			SQL;

		$result = $wpdb->get_row( $wpdb->prepare( $query, $project_id ) );

		if ( null === $result || null === $result->project_id ) {
			return null === $project_id ? null : (string) $project_id;
		}

		$customer_name = isset( $result->customer_name ) ? '- ' . $result->customer_name : '';

		return \sprintf(
			'%s. %s %s ( %s / %s )',
			$result->project_id,
			$customer_name,
			$result->project_name,
			\orbis_time( $result->project_logged_time ),
			\orbis_time( $result->project_time )
		);
	}

	/**
	 * Get subscription name.
	 *
	 * @param int|null $subscription_id Orbis subscription ID.
	 * @return string|null
	 */
	public function get_subscription_name( ?int $subscription_id ): ?string {
		global $wpdb;

		if ( ! \function_exists( 'orbis_subscriptions_bootstrap' ) ) {
			return null;
		}

		$query = <<<SQL
			SELECT
				CONCAT( subscription.id, '. ', product.name, ' - ', subscription.name ) AS name
			FROM
				$wpdb->orbis_subscriptions AS subscription
					LEFT JOIN
				$wpdb->orbis_products AS product
						ON subscription.product_id = product.id
			WHERE
				subscription.id = %d
			;
			SQL;

		return $wpdb->get_var( $wpdb->prepare( $query, $subscription_id ) );
	}
}
