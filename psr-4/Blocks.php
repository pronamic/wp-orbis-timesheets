<?php
/**
 * Blocks
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Timesheets;

use DateTimeImmutable;

/**
 * Blocks class
 *
 * Registers the `orbis-timesheets/daily-hours-by-user` block, a table with a row per selected user
 * and a column per day. The styles are inline, because the block is meant for email.
 */
final class Blocks {
	/**
	 * Construct blocks object.
	 */
	public function __construct() {
		\add_action( 'init', $this->init( ... ) );
	}

	/**
	 * Initialize.
	 *
	 * @return void
	 */
	private function init(): void {
		$block_type = \register_block_type(
			__DIR__ . '/../blocks/daily-hours-by-user',
			[
				'render_callback' => $this->render_daily_hours_by_user( ... ),
			]
		);

		if ( false === $block_type ) {
			return;
		}

		foreach ( $block_type->editor_script_handles as $handle ) {
			\wp_set_script_translations( $handle, 'orbis-timesheets', \dirname( __DIR__ ) . '/languages' );
		}
	}

	/**
	 * Render the daily hours by user block.
	 *
	 * @param array<string, mixed> $attributes Attributes.
	 * @return string HTML, an empty string without users.
	 */
	private function render_daily_hours_by_user( array $attributes ): string {
		$user_ids = \array_filter( \wp_parse_id_list( $attributes['userIds'] ?? [] ) );

		if ( [] === $user_ids ) {
			return '';
		}

		$users = \get_users(
			[
				'include' => $user_ids,
				'orderby' => 'display_name',
				'fields'  => [ 'ID', 'display_name' ],
			]
		);

		if ( [] === $users ) {
			return '';
		}

		$dates   = $this->get_dates();
		$seconds = $this->get_seconds( $user_ids, $dates );

		$head = \sprintf( '<th scope="col" align="left" style="%s">%s</th>', $this->get_cell_style( true ), \esc_html__( 'User', 'orbis-timesheets' ) );

		foreach ( $dates as $date ) {
			$head .= \sprintf(
				'<th scope="col" align="left" style="%s">%s</th>',
				$this->get_cell_style( true ),
				\esc_html( (string) \wp_date( 'D j M', $date->getTimestamp() ) )
			);
		}

		$rows = '';

		foreach ( $users as $user ) {
			$cells = \sprintf( '<td valign="top" style="%s">%s</td>', $this->get_cell_style( false ), \esc_html( $user->display_name ) );

			foreach ( $dates as $date ) {
				$cells .= \sprintf(
					'<td valign="top" style="%s">%s</td>',
					$this->get_cell_style( false ),
					\esc_html( (string) \orbis_time( $seconds[ (int) $user->ID ][ $date->format( 'Y-m-d' ) ] ?? null ) )
				);
			}

			$rows .= '<tr>' . $cells . '</tr>';
		}

		// The wrapper makes the table scrollable on small screens.
		return \sprintf(
			'<div style="margin: 0 0 12px; overflow-x: auto;"><table border="0" cellpadding="0" cellspacing="0" width="100%%" style="width: 100%%; margin: 0; border: 0; border-collapse: collapse; font-size: 14px; line-height: 1.5;"><thead><tr>%s</tr></thead><tbody>%s</tbody></table></div>',
			$head,
			$rows
		);
	}

	/**
	 * Get the dates from the previous Monday until today, on Mondays this includes the previous week.
	 *
	 * @return array<DateTimeImmutable>
	 */
	private function get_dates(): array {
		$today = \current_datetime()->setTime( 0, 0 );
		$dates = [];

		for ( $date = $today->modify( 'last monday' ); $date <= $today; $date = $date->modify( '+1 day' ) ) {
			$dates[] = $date;
		}

		return $dates;
	}

	/**
	 * Get the registered seconds per user and date.
	 *
	 * @param array<int>               $user_ids User IDs.
	 * @param array<DateTimeImmutable> $dates    Dates.
	 * @return array<int, array<string, int>>
	 */
	private function get_seconds( array $user_ids, array $dates ): array {
		global $wpdb;

		$placeholders = \implode( ', ', \array_fill( 0, \count( $user_ids ), '%d' ) );

		$query = <<<SQL
			SELECT
				user_id,
				date,
				SUM( number_seconds ) AS number_seconds
			FROM
				$wpdb->orbis_timesheets
			WHERE
				date BETWEEN %s AND %s
					AND
				user_id IN ( $placeholders )
			GROUP BY
				user_id,
				date
			;
			SQL;

		$results = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- Mailings need current data.
			$wpdb->prepare(
				$query, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Only the table name and placeholders are interpolated.
				\reset( $dates )->format( 'Y-m-d' ),
				\end( $dates )->format( 'Y-m-d' ),
				...$user_ids
			)
		);

		$seconds = [];

		foreach ( $results as $result ) {
			$seconds[ (int) $result->user_id ][ $result->date ] = (int) $result->number_seconds;
		}

		return $seconds;
	}

	/**
	 * Get the style of a table cell.
	 *
	 * @param bool $is_header Whether the cell is a header cell.
	 * @return string
	 */
	private function get_cell_style( bool $is_header ): string {
		return $is_header
			? 'padding: 6px 12px 6px 0; border: 0; border-bottom: 1px solid #d8dee4; color: #656d76; font-size: 12px; font-weight: 500; text-align: left; white-space: nowrap;'
			: 'padding: 8px 12px 8px 0; border: 0; border-bottom: 1px solid #eaeef2; text-align: left; white-space: nowrap;';
	}
}
