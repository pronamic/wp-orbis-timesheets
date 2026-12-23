<?php
/**
 * Abilities controller
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Timesheets;

use DateTime;
use DateTimeImmutable;
use Pronamic\Orbis\Contacts\ContactsTable;
use WP_Error;
use WP_User;

/**
 * Abilities controller class
 *
 * @link https://developer.wordpress.org/news/2025/11/introducing-the-wordpress-abilities-api/
 */
final class AbilitiesController {
	/**
	 * Construct abilities controller.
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
		\add_action( 'wp_abilities_api_categories_init', $this->register_ability_categories( ... ) );
		\add_action( 'wp_abilities_api_init', $this->register_abilities( ... ) );

		\add_filter( 'orbis_mcp_server_tools', $this->mcp_server_tools( ... ) );
	}

	/**
	 * Add abilities to the Orbis MCP server tools.
	 *
	 * @link https://github.com/pronamic/orbis-mcp-server
	 * @param string[] $tools Ability names.
	 * @return string[]
	 */
	private function mcp_server_tools( array $tools ): array {
		$tools[] = 'orbis-timesheets/activities';
		$tools[] = 'orbis-timesheets/search';
		$tools[] = 'orbis-timesheets/create';

		return $tools;
	}

	/**
	 * Register ability categories.
	 *
	 * @return void
	 */
	private function register_ability_categories(): void {
		\wp_register_ability_category(
			'orbis-timesheets',
			[
				'label'       => \__( 'Orbis Timesheets', 'orbis-timesheets' ),
				'description' => \__( 'Abilities for working with Orbis time registrations.', 'orbis-timesheets' ),
			]
		);
	}

	/**
	 * Register abilities.
	 *
	 * @return void
	 */
	private function register_abilities(): void {
		$nullable_string = [
			'type' => [ 'string', 'null' ],
		];

		$nullable_integer = [
			'type' => [ 'integer', 'null' ],
		];

		$date_description = \__( 'Date in Y-m-d format or a relative date in English, such as "today", "yesterday", "monday this week", "sunday this week", "monday last week" or "first day of this month". Relative dates are resolved in the timezone of the site.', 'orbis-timesheets' );

		$activity_schema = [
			'type'       => 'object',
			'properties' => [
				'id'          => [ 'type' => 'integer' ],
				'name'        => [ 'type' => 'string' ],
				'description' => [ 'type' => 'string' ],
			],
		];

		$entry_schema = [
			'type'       => 'object',
			'properties' => [
				'id'          => [ 'type' => 'integer' ],
				'date'        => [ 'type' => 'string' ],
				'seconds'     => [ 'type' => 'integer' ],
				'time'        => [
					'type'        => 'string',
					'description' => \__( 'Registered time as hours and minutes, for example "1:30".', 'orbis-timesheets' ),
				],
				'description' => [ 'type' => 'string' ],
				'user'        => [
					'type'       => [ 'object', 'null' ],
					'properties' => [
						'id'   => [ 'type' => 'integer' ],
						'name' => [ 'type' => 'string' ],
					],
				],
				'project'     => [
					'type'       => [ 'object', 'null' ],
					'properties' => [
						'id'      => [ 'type' => 'integer' ],
						'post_id' => $nullable_integer,
						'name'    => [ 'type' => 'string' ],
						'url'     => $nullable_string,
					],
				],
				'customer'    => [
					'type'       => [ 'object', 'null' ],
					'properties' => [
						'id'      => [ 'type' => 'integer' ],
						'post_id' => $nullable_integer,
						'name'    => [ 'type' => 'string' ],
					],
				],
				'activity'    => [
					'type'       => [ 'object', 'null' ],
					'properties' => [
						'id'   => [ 'type' => 'integer' ],
						'name' => [ 'type' => 'string' ],
					],
				],
				'created'     => $nullable_string,
			],
		];

		\wp_register_ability(
			'orbis-timesheets/activities',
			[
				'label'               => \__( 'List activities', 'orbis-timesheets' ),
				'description'         => \__( 'Returns the activities that time can be registered on, such as development, support or meetings. Every time registration needs an activity: pick the activity that fits the work, or ask the user when that is unclear.', 'orbis-timesheets' ),
				'category'            => 'orbis-timesheets',
				'input_schema'        => [
					'type'                 => 'object',
					'default'              => [],
					'properties'           => [],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'activities' => [
							'type'  => 'array',
							'items' => $activity_schema,
						],
					],
				],
				'execute_callback'    => $this->list_activities( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-timesheets/search',
			[
				'label'               => \__( 'Search time registrations', 'orbis-timesheets' ),
				'description'         => \__( 'Searches Orbis time registrations and returns them with their date, time, description, user, project, customer and activity, plus the total time of all matching registrations. Use it to summarize the work on a project, for example for the customer, or the work of a user in a period. Examples: what a user did this week is user with date_after "monday this week"; what a user did this month is user with date_after "first day of this month"; the work on a project is project_id, found with orbis-projects/search. Combine it with orbis-tasks/search for the tasks a user completed. The output contains the current date of the site.', 'orbis-timesheets' ),
				'category'            => 'orbis-timesheets',
				'input_schema'        => [
					'type'                 => 'object',
					'default'              => [],
					'properties'           => [
						'search'           => [
							'type'        => 'string',
							'description' => \__( 'Search term, matched against the description of the time registration.', 'orbis-timesheets' ),
						],
						'user'             => [
							'type'        => 'string',
							'description' => \__( 'Limit the results to time registrations of this user: "me" for the current user, or a user ID, login, email address or display name.', 'orbis-timesheets' ),
						],
						'project_id'       => [
							'type'        => 'integer',
							'description' => \__( 'Limit the results to time registrations on this Orbis project ID, the id in the orbis-projects/search output.', 'orbis-timesheets' ),
							'minimum'     => 1,
						],
						'customer_post_id' => [
							'type'        => 'integer',
							'description' => \__( 'Limit the results to time registrations for this customer: the post ID of the organization or person, for example the post_id in the orbis-organizations/search output.', 'orbis-timesheets' ),
							'minimum'     => 1,
						],
						'activity_id'      => [
							'type'        => 'integer',
							'description' => \__( 'Limit the results to time registrations with this activity ID, from orbis-timesheets/activities.', 'orbis-timesheets' ),
							'minimum'     => 1,
						],
						'date_after'       => [
							'type'        => 'string',
							'description' => \__( 'Only return time registrations on or after this date.', 'orbis-timesheets' ) . ' ' . $date_description,
						],
						'date_before'      => [
							'type'        => 'string',
							'description' => \__( 'Only return time registrations on or before this date.', 'orbis-timesheets' ) . ' ' . $date_description,
						],
						'order'            => [
							'type'        => 'string',
							'description' => \__( 'Sort order by date.', 'orbis-timesheets' ),
							'enum'        => [ 'asc', 'desc' ],
							'default'     => 'desc',
						],
						'per_page'         => [
							'type'        => 'integer',
							'description' => \__( 'Maximum number of time registrations to return.', 'orbis-timesheets' ),
							'minimum'     => 1,
							'maximum'     => 500,
							'default'     => 100,
						],
						'page'             => [
							'type'        => 'integer',
							'description' => \__( 'Page of results to return.', 'orbis-timesheets' ),
							'minimum'     => 1,
							'default'     => 1,
						],
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'today'         => [ 'type' => 'string' ],
						'total'         => [ 'type' => 'integer' ],
						'total_seconds' => [
							'type'        => 'integer',
							'description' => \__( 'Total time of all matching time registrations in seconds, on all pages.', 'orbis-timesheets' ),
						],
						'total_time'    => [
							'type'        => 'string',
							'description' => \__( 'Total time of all matching time registrations as hours and minutes, on all pages.', 'orbis-timesheets' ),
						],
						'page'          => [ 'type' => 'integer' ],
						'per_page'      => [ 'type' => 'integer' ],
						'entries'       => [
							'type'  => 'array',
							'items' => $entry_schema,
						],
					],
				],
				'execute_callback'    => $this->search_entries( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-timesheets/create',
			[
				'label'               => \__( 'Register time', 'orbis-timesheets' ),
				'description'         => \__( 'Registers time on an Orbis project for the current user, for example the time spent in this conversation. Use orbis-projects/search to find the project ID and orbis-timesheets/activities for the activity ID. Write the description so the customer can understand the work, in at least two words. Only register time when the user asked for it, with the time the user gave.', 'orbis-timesheets' ),
				'category'            => 'orbis-timesheets',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'project_id', 'activity_id', 'time', 'description' ],
					'properties'           => [
						'project_id'  => [
							'type'        => 'integer',
							'description' => \__( 'Orbis project ID, the id in the orbis-projects/search output.', 'orbis-timesheets' ),
							'minimum'     => 1,
						],
						'activity_id' => [
							'type'        => 'integer',
							'description' => \__( 'Activity ID, from orbis-timesheets/activities.', 'orbis-timesheets' ),
							'minimum'     => 1,
						],
						'time'        => [
							'type'        => 'string',
							'description' => \__( 'Time in hours, for example "1", "1.5" or "1:30" for 1 hour and 30 minutes. Use "0:00" to register an entry without time, such as a break.', 'orbis-timesheets' ),
							'minLength'   => 1,
						],
						'description' => [
							'type'        => 'string',
							'description' => \__( 'Description of the work, at least two words.', 'orbis-timesheets' ),
							'minLength'   => 1,
						],
						'date'        => [
							'type'        => 'string',
							'description' => \__( 'Date of the work, defaults to today.', 'orbis-timesheets' ) . ' ' . $date_description,
						],
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'entry' => $entry_schema,
					],
				],
				'execute_callback'    => $this->create_entry( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => false,
					],
				],
			]
		);
	}

	/**
	 * List activities.
	 *
	 * @return array<string, mixed>
	 */
	private function list_activities(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, name, description FROM %i ORDER BY name ASC;',
				$wpdb->orbis_activities
			)
		);

		$activities = [];

		foreach ( \is_array( $rows ) ? $rows : [] as $row ) {
			$activities[] = [
				'id'          => (int) $row->id,
				'name'        => (string) $row->name,
				'description' => (string) $row->description,
			];
		}

		return [
			'activities' => $activities,
		];
	}

	/**
	 * Search time registrations.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function search_entries( mixed $input = [] ): array|WP_Error {
		global $wpdb;

		$input = \is_array( $input ) ? $input : [];

		$conditions = [];

		$search = \is_string( $input['search'] ?? null ) ? \trim( $input['search'] ) : '';

		if ( '' !== $search ) {
			$conditions[] = (string) $wpdb->prepare( 'entry.description LIKE %s', '%' . $wpdb->esc_like( $search ) . '%' );
		}

		$user_value = \is_scalar( $input['user'] ?? null ) ? \trim( (string) $input['user'] ) : '';

		if ( '' !== $user_value ) {
			$user = $this->get_user( $user_value );

			if ( $user instanceof WP_Error ) {
				return $user;
			}

			$conditions[] = (string) $wpdb->prepare( 'entry.user_id = %d', $user->ID );
		}

		if ( \is_int( $input['project_id'] ?? null ) ) {
			$conditions[] = (string) $wpdb->prepare( 'entry.project_id = %d', $input['project_id'] );
		}

		if ( \is_int( $input['customer_post_id'] ?? null ) ) {
			$conditions[] = \class_exists( ContactsTable::class ) ? (string) $wpdb->prepare( 'customer.post_id = %d', $input['customer_post_id'] ) : '0 = 1';
		}

		if ( \is_int( $input['activity_id'] ?? null ) ) {
			$conditions[] = (string) $wpdb->prepare( 'entry.activity_id = %d', $input['activity_id'] );
		}

		$date_conditions = [
			'date_after'  => 'entry.date >= %s',
			'date_before' => 'entry.date <= %s',
		];

		foreach ( $date_conditions as $key => $condition ) {
			$date = $this->parse_date( $input[ $key ] ?? null, $key );

			if ( $date instanceof WP_Error ) {
				return $date;
			}

			if ( null !== $date ) {
				$conditions[] = (string) $wpdb->prepare( $condition, $date->format( 'Y-m-d' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The condition is a fixed string.
			}
		}

		$order = 'asc' === ( $input['order'] ?? null ) ? 'ASC' : 'DESC';

		$per_page = \is_int( $input['per_page'] ?? null ) ? \max( 1, \min( 500, $input['per_page'] ) ) : 100;
		$page     = \is_int( $input['page'] ?? null ) ? \max( 1, $input['page'] ) : 1;

		$result = $this->query_entries( $conditions, "entry.date $order, entry.id $order", $per_page, ( $page - 1 ) * $per_page );

		return [
			'today'         => \wp_date( 'Y-m-d' ),
			'total'         => $result['total'],
			'total_seconds' => $result['total_seconds'],
			'total_time'    => $this->format_time( $result['total_seconds'] ),
			'page'          => $page,
			'per_page'      => $per_page,
			'entries'       => $result['entries'],
		];
	}

	/**
	 * Create time registration.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function create_entry( mixed $input = [] ): array|WP_Error {
		global $wpdb;

		$input = \is_array( $input ) ? $input : [];

		$project_id = \is_int( $input['project_id'] ?? null ) ? $input['project_id'] : 0;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$project_exists = null !== $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE id = %d;', $wpdb->orbis_projects, $project_id ) );

		if ( ! $project_exists ) {
			return new WP_Error(
				'orbis_timesheets_project_not_found',
				/* translators: %d: Orbis project ID */
				\sprintf( \__( 'Orbis project %d not found.', 'orbis-timesheets' ), $project_id ),
				[ 'status' => 404 ]
			);
		}

		$activity_id = \is_int( $input['activity_id'] ?? null ) ? $input['activity_id'] : 0;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$activity_exists = null !== $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE id = %d;', $wpdb->orbis_activities, $activity_id ) );

		if ( ! $activity_exists ) {
			return new WP_Error(
				'orbis_timesheets_activity_not_found',
				/* translators: %d: activity ID */
				\sprintf( \__( 'Activity %d not found. Use orbis-timesheets/activities for the available activities.', 'orbis-timesheets' ), $activity_id ),
				[ 'status' => 400 ]
			);
		}

		$time = \is_scalar( $input['time'] ?? null ) ? $this->parse_time( (string) $input['time'] ) : null;

		if ( null === $time ) {
			return new WP_Error(
				'orbis_timesheets_invalid_time',
				\__( 'Invalid time: pass the time in hours, for example "1", "1.5" or "1:30".', 'orbis-timesheets' ),
				[ 'status' => 400 ]
			);
		}

		$description = \is_string( $input['description'] ?? null ) ? \trim( \sanitize_textarea_field( $input['description'] ) ) : '';

		if ( \str_word_count( $description ) < 2 ) {
			return new WP_Error(
				'orbis_timesheets_invalid_description',
				\__( 'The description must contain at least two words.', 'orbis-timesheets' ),
				[ 'status' => 400 ]
			);
		}

		$date = $this->parse_date( $input['date'] ?? null, 'date' );

		if ( $date instanceof WP_Error ) {
			return $date;
		}

		$date ??= new DateTimeImmutable( 'today', \wp_timezone() );

		$entry = new TimesheetEntry();

		$entry->user_id     = \get_current_user_id();
		$entry->project_id  = $project_id;
		$entry->activity_id = $activity_id;
		$entry->description = $description;
		$entry->time        = $time;

		$entry->set_date( DateTime::createFromImmutable( $date ) );

		$result = $this->entries->save( $entry );

		if ( false === $result ) {
			return new WP_Error(
				'orbis_timesheets_create_failed',
				/* translators: %s: database error */
				\sprintf( \__( 'The time registration could not be saved: %s', 'orbis-timesheets' ), $wpdb->last_error ),
				[ 'status' => 500 ]
			);
		}

		$result = $this->query_entries( [ (string) $wpdb->prepare( 'entry.id = %d', (int) $entry->id ) ], 'entry.id ASC', 1, 0 );

		return [
			'entry' => $result['entries'][0] ?? null,
		];
	}

	/**
	 * Query time registrations.
	 *
	 * @param string[] $conditions Prepared SQL conditions.
	 * @param string   $order_sql  SQL order by clause.
	 * @param int      $limit      Limit.
	 * @param int      $offset     Offset.
	 * @return array{total: int, total_seconds: int, entries: array<array<string, mixed>>}
	 */
	private function query_entries( array $conditions, string $order_sql, int $limit, int $offset ): array {
		global $wpdb;

		$fields = [
			'entry.id',
			'entry.created',
			'entry.user_id',
			'entry.project_id',
			'entry.activity_id',
			'entry.description',
			'entry.date',
			'entry.number_seconds',
			'user.display_name AS user_name',
			'project.post_id AS project_post_id',
			'project.name AS project_name',
			'activity.name AS activity_name',
		];

		// phpcs:disable WordPressVIPMinimum.Variables.RestrictedVariables.user_meta__wpdb__users -- The display name of the user is joined, this is not a VIP site.
		$join = <<<SQL
			$wpdb->orbis_timesheets AS entry
				LEFT JOIN
			$wpdb->users AS user
					ON user.ID = entry.user_id
				LEFT JOIN
			$wpdb->orbis_projects AS project
					ON project.id = entry.project_id
				LEFT JOIN
			$wpdb->orbis_activities AS activity
					ON activity.id = entry.activity_id
			SQL;
		// phpcs:enable WordPressVIPMinimum.Variables.RestrictedVariables.user_meta__wpdb__users

		if ( \class_exists( ContactsTable::class ) ) {
			$contacts_table = ContactsTable::get_table_name();

			$fields[] = 'customer.id AS customer_id';
			$fields[] = 'customer.post_id AS customer_post_id';
			$fields[] = 'customer.name AS customer_name';

			$join .= <<<SQL

				LEFT JOIN
				$contacts_table AS customer
						ON customer.id = entry.contact_id
				SQL;
		}

		$fields = \implode( ', ', $fields );
		$where  = [] === $conditions ? '1 = 1' : \implode( ' AND ', $conditions );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The conditions and order are prepared above, the limit and offset are integers.
		$totals = $wpdb->get_row( "SELECT COUNT( entry.id ) AS total, SUM( entry.number_seconds ) AS total_seconds FROM $join WHERE $where;" );

		$rows = $wpdb->get_results( "SELECT $fields FROM $join WHERE $where ORDER BY $order_sql LIMIT $limit OFFSET $offset;" );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return [
			'total'         => \is_object( $totals ) ? (int) $totals->total : 0,
			'total_seconds' => \is_object( $totals ) ? (int) $totals->total_seconds : 0,
			'entries'       => \array_map( $this->format_entry( ... ), \is_array( $rows ) ? $rows : [] ),
		];
	}

	/**
	 * Format time registration row for ability output.
	 *
	 * @param object $row Database row.
	 * @return array<string, mixed>
	 */
	private function format_entry( object $row ): array {
		$user = null;

		if ( null !== $row->user_id && null !== $row->user_name ) {
			$user = [
				'id'   => (int) $row->user_id,
				'name' => (string) $row->user_name,
			];
		}

		$project = null;

		if ( null !== $row->project_id && null !== $row->project_name ) {
			$project_post_id = null === $row->project_post_id ? null : (int) $row->project_post_id;

			$project = [
				'id'      => (int) $row->project_id,
				'post_id' => $project_post_id,
				'name'    => (string) $row->project_name,
				'url'     => null === $project_post_id ? null : (string) \get_permalink( $project_post_id ),
			];
		}

		$customer = null;

		if ( isset( $row->customer_id, $row->customer_name ) ) {
			$customer = [
				'id'      => (int) $row->customer_id,
				'post_id' => null === $row->customer_post_id ? null : (int) $row->customer_post_id,
				'name'    => (string) $row->customer_name,
			];
		}

		$activity = null;

		if ( null !== $row->activity_id && null !== $row->activity_name ) {
			$activity = [
				'id'   => (int) $row->activity_id,
				'name' => (string) $row->activity_name,
			];
		}

		$seconds = (int) $row->number_seconds;

		return [
			'id'          => (int) $row->id,
			'date'        => (string) $row->date,
			'seconds'     => $seconds,
			'time'        => $this->format_time( $seconds ),
			'description' => (string) $row->description,
			'user'        => $user,
			'project'     => $project,
			'customer'    => $customer,
			'activity'    => $activity,
			'created'     => null === $row->created ? null : (string) $row->created,
		];
	}


	/**
	 * Get user by "me", ID, login, email address or display name.
	 *
	 * @param string $value Value.
	 * @return WP_User|WP_Error
	 */
	private function get_user( string $value ): WP_User|WP_Error {
		$user = false;

		if ( 'me' === \strtolower( $value ) ) {
			$user = \wp_get_current_user();
		} elseif ( \ctype_digit( $value ) ) {
			$user = \get_user_by( 'id', (int) $value );
		} else {
			$user = \get_user_by( 'login', $value );

			if ( false === $user && \is_email( $value ) ) {
				$user = \get_user_by( 'email', $value );
			}

			if ( false === $user ) {
				$users = \get_users(
					[
						'search'         => '*' . $value . '*',
						'search_columns' => [ 'display_name' ],
						'number'         => 2,
					]
				);

				if ( 1 === \count( $users ) ) {
					$user = \reset( $users );
				}
			}
		}

		if ( ! $user instanceof WP_User || 0 === $user->ID ) {
			return new WP_Error(
				'orbis_timesheets_user_not_found',
				/* translators: %s: user search value */
				\sprintf( \__( 'No unique user found for "%s". Use a user ID, login or email address.', 'orbis-timesheets' ), $value ),
				[ 'status' => 404 ]
			);
		}

		return $user;
	}

	/**
	 * Parse a date or relative date in the site timezone.
	 *
	 * @param mixed  $value Value.
	 * @param string $name  Input name.
	 * @return DateTimeImmutable|WP_Error|null
	 */
	private function parse_date( mixed $value, string $name ): DateTimeImmutable|WP_Error|null {
		if ( ! \is_string( $value ) || '' === \trim( $value ) ) {
			return null;
		}

		try {
			$date = new DateTimeImmutable( $value, \wp_timezone() );
		} catch ( \Exception ) {
			return new WP_Error(
				'orbis_timesheets_invalid_date',
				/* translators: 1: input name, 2: input value */
				\sprintf( \__( 'Invalid date for %1$s: "%2$s".', 'orbis-timesheets' ), $name, $value ),
				[ 'status' => 400 ]
			);
		}

		return $date->setTime( 0, 0 );
	}

	/**
	 * Parse time in hours, for example "1", "1.5", "1,5" or "1:30", to seconds.
	 *
	 * @param string $value Value.
	 * @return int|null Seconds, null when the time is invalid or negative.
	 */
	private function parse_time( string $value ): ?int {
		$value = \str_replace( ',', '.', \trim( $value ) );

		$parts = \explode( ':', $value, 2 );

		$hours   = \filter_var( $parts[0], \FILTER_VALIDATE_FLOAT );
		$minutes = \array_key_exists( 1, $parts ) ? \filter_var( $parts[1], \FILTER_VALIDATE_FLOAT ) : 0.0;

		if ( false === $hours || false === $minutes || $hours < 0 || $minutes < 0 ) {
			return null;
		}

		return (int) \round( $hours * 3600 + $minutes * 60 );
	}

	/**
	 * Format seconds as hours and minutes, for example "1:30".
	 *
	 * @param int $seconds Seconds.
	 * @return string
	 */
	private function format_time( int $seconds ): string {
		$minutes = \intdiv( $seconds, 60 );

		return \sprintf( '%d:%02d', \intdiv( $minutes, 60 ), $minutes % 60 );
	}
}
