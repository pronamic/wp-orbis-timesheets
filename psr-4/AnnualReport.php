<?php
/**
 * Annual report
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Timesheets;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;

/**
 * Annual report class
 */
final class AnnualReport {
	/**
	 * Get the threshold level of a registered total compared to the scheduled threshold.
	 *
	 * @param int|string|null $total     Registered number of seconds.
	 * @param int|string|null $threshold Scheduled number of seconds.
	 * @return int
	 */
	public static function get_threshold_level( $total, $threshold ): int {
		if ( null === $threshold && 0 === $total ) {
			return 0;
		}

		if ( 0 === $threshold && 0 === $total ) {
			return 0;
		}

		if ( $total >= $threshold ) {
			return 6;
		}

		if ( $total >= $threshold * 0.75 ) {
			return 5;
		}

		if ( $total >= $threshold * 0.5 ) {
			return 4;
		}

		return 0;
	}

	/**
	 * Get the annual report.
	 *
	 * @param array<string, mixed> $args Arguments, `date` and `user` are supported.
	 * @return object
	 */
	public static function get( array $args ): object {
		global $wpdb;

		$date = new DateTimeImmutable();

		if ( \array_key_exists( 'date', $args ) && $args['date'] instanceof DateTimeImmutable ) {
			$date = $args['date'];
		}

		$year = (int) $date->format( 'Y' );

		$start_date = $date->setISODate( $year, 1, 1 );
		$end_date   = $date->modify( 'Last day of December this year' )->modify( '+1 day' )->modify( 'next monday' );

		$weeks = new DatePeriod( $start_date, new DateInterval( 'P1W' ), $end_date );

		$week_days = [
			0 => (object) [
				'label'       => '',
				'day_of_week' => 0,
			],
			1 => (object) [
				'label'       => 'ma',
				'day_of_week' => 1,
			],
			2 => (object) [
				'label'       => '',
				'day_of_week' => 2,
			],
			3 => (object) [
				'label'       => 'wo',
				'day_of_week' => 3,
			],
			4 => (object) [
				'label'       => '',
				'day_of_week' => 4,
			],
			5 => (object) [
				'label'       => 'vr',
				'day_of_week' => 5,
			],
			6 => (object) [
				'label'       => '',
				'day_of_week' => 6,
			],
		];

		/**
		 * Schedule.
		 */
		$query = <<<'SQL'
			SELECT
				CONCAT_WS( '-', schedule.user_id, schedule.date ) AS schedule_key,
				schedule.*
			FROM
				wp_orbis_timesheets_schedule AS schedule
			WHERE
				schedule.date >= %s
					AND
				schedule.date <= %s
			;
			SQL;

		$schedule = $wpdb->get_results(
			$wpdb->prepare(
				$query,
				$start_date->format( 'Y-m-d' ),
				$end_date->format( 'Y-m-d' )
			),
			\OBJECT_K
		);

		/**
		 * Users.
		 */
		$users = [
			'erik',
			'leooosterloo',
			'kj',
			'remco',
			'reuel',
		];

		if ( $year <= 2021 ) {
			$users[] = 'jelke';
		}

		if ( $year <= 2022 ) {
			$users[] = 'odilio';
		}

		if ( \array_key_exists( 'user', $args ) && \in_array( $args['user'], $users, true ) ) {
			$users = [ $args['user'] ];
		}

		$where = $wpdb->prepare(
			\sprintf(
				'user.user_login IN ( %s )',
				\implode( ',', \array_fill( 0, \count( $users ), '%s' ) )
			),
			$users
		);

		$query = <<<SQL
			SELECT
				*
			FROM
				wp_users AS user
			WHERE
				$where
			;
			SQL;

		$user_data = $wpdb->get_results( $query );

		/**
		 * Timesheet.
		 */
		$query = <<<SQL
			SELECT
				orbis_timesheet.user_id AS user_id,
				orbis_timesheet.date AS date,
				SUM( orbis_timesheet.number_seconds ) AS number_seconds
			FROM
				$wpdb->orbis_timesheets AS orbis_timesheet
			WHERE
				orbis_timesheet.date BETWEEN %s and %s
			GROUP BY
				orbis_timesheet.user_id, orbis_timesheet.date
			;
			SQL;

		$query = $wpdb->prepare(
			$query,
			$start_date->format( 'Y-m-d' ),
			$end_date->format( 'Y-m-d' )
		);

		$timesheet_data = $wpdb->get_results( $query );

		/**
		 * Summaries.
		 */
		$users = [];

		foreach ( $user_data as $user ) {
			$users[ $user->ID ] = (object) [
				'id'           => $user->ID,
				'username'     => $user->user_login,
				'display_name' => $user->display_name,
				'weeks'        => [],
			];
		}

		$timesheets = [];

		foreach ( $timesheet_data as $item ) {
			$timesheets[ $item->user_id ][ $item->date ] = $item->number_seconds;
		}

		foreach ( $users as $user ) {
			$timesheet = $timesheets[ $user->id ] ?? [];

			foreach ( $weeks as $week ) {
				$days = [];

				foreach ( $week_days as $week_day ) {
					$date = $week->setISODate( (int) $week->format( 'o' ), (int) $week->format( 'W' ), $week_day->day_of_week );

					$total = $timesheet[ $date->format( 'Y-m-d' ) ] ?? 0;

					$threshold = 0;
					$classes   = [];

					$schedule_key = \sprintf(
						'%s-%s',
						$user->id,
						$date->format( 'Y-m-d' )
					);

					if ( \array_key_exists( $schedule_key, $schedule ) ) {
						$item = $schedule[ $schedule_key ];

						$threshold = (int) $item->number_seconds;

						$classes[] = $item->class;
					}

					$days[ $week_day->day_of_week ] = (object) [
						'date'      => $date,
						'total'     => $total,
						'threshold' => $threshold,
						'classes'   => $classes,
					];
				}

				$object = (object) [
					'date'      => $week,
					'total'     => 0,
					'threshold' => 0,
					'days'      => $days,
				];

				foreach ( $object->days as $day ) {
					$object->total     += $day->total;
					$object->threshold += $day->threshold;
				}

				$user->weeks[ $week->format( 'oW' ) ] = $object;
			}
		}

		return (object) [
			'start_date' => $start_date,
			'end_date'   => $end_date,
			'query'      => $query,
			'weeks'      => $weeks,
			'week_days'  => $week_days,
			'users'      => $users,
		];
	}
}
