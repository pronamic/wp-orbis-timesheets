<?php
/**
 * Weekly report
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

use Pronamic\Orbis\Timesheets\Billability;
use Pronamic\Orbis\Timesheets\Input;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;

/**
 * Parse a date from the query string, `Y-m-d` from the date inputs or `d-m-Y` from older links.
 *
 * @param string|null $value Value.
 * @return DateTimeImmutable|null
 */
$parse_date = static function ( $value ) {
	if ( null === $value || '' === $value ) {
		return null;
	}

	foreach ( [ '!Y-m-d', '!d-m-Y' ] as $format ) {
		$date = DateTimeImmutable::createFromFormat( $format, $value, wp_timezone() );

		if ( false !== $date ) {
			return $date;
		}
	}

	return null;
};

// This week, Monday to Sunday.
$week_start = new DateTimeImmutable( 'monday this week', wp_timezone() );
$week_end   = $week_start->modify( '+6 days' );

$start_date = $parse_date( Input::text( INPUT_GET, 'start_date' ) ) ?? $week_start;
$end_date   = $parse_date( Input::text( INPUT_GET, 'end_date' ) ) ?? $week_end;

if ( $end_date < $start_date ) {
	$end_date = $start_date;
}

// Previous and next move by the number of days in the period.
$number_days = $start_date->diff( $end_date )->days + 1;

$is_week = '1' === $start_date->format( 'N' ) && 7 === $number_days;

$user = Input::int( INPUT_GET, 'user' );

$period_url = static function ( DateTimeImmutable $start, DateTimeImmutable $end ) {
	return add_query_arg(
		[
			'start_date' => $start->format( 'Y-m-d' ),
			'end_date'   => $end->format( 'Y-m-d' ),
		]
	);
};

$url_previous  = $period_url( $start_date->modify( '-' . $number_days . ' days' ), $end_date->modify( '-' . $number_days . ' days' ) );
$url_next      = $period_url( $start_date->modify( '+' . $number_days . ' days' ), $end_date->modify( '+' . $number_days . ' days' ) );
$url_week_this = $period_url( $week_start, $week_end );

// Title.
if ( $start_date->format( 'Y-m-d' ) === $end_date->format( 'Y-m-d' ) ) {
	$period_label = wp_date( 'l j F Y', $start_date->getTimestamp() );
} elseif ( $start_date->format( 'Y-m' ) === $end_date->format( 'Y-m' ) ) {
	$period_label = wp_date( 'j', $start_date->getTimestamp() ) . '–' . wp_date( 'j F Y', $end_date->getTimestamp() );
} elseif ( $start_date->format( 'Y' ) === $end_date->format( 'Y' ) ) {
	$period_label = wp_date( 'j F', $start_date->getTimestamp() ) . ' – ' . wp_date( 'j F Y', $end_date->getTimestamp() );
} else {
	$period_label = wp_date( 'j F Y', $start_date->getTimestamp() ) . ' – ' . wp_date( 'j F Y', $end_date->getTimestamp() );
}

if ( $is_week ) {
	$period_label = sprintf(
		/* translators: 1: Week number, 2: Period. */
		__( 'Week %1$s · %2$s', 'orbis-timesheets' ),
		ltrim( $start_date->format( 'W' ), '0' ),
		$period_label
	);
}

// Budgets.
$budgets = $wpdb->get_results(
	$wpdb->prepare(
		<<<SQL
		SELECT
			project.id,
			project.number_seconds - IFNULL( SUM( registration.number_seconds ), 0 ) AS seconds_available,
			project.invoicable
		FROM
			$wpdb->orbis_projects AS project
				LEFT JOIN
			$wpdb->orbis_timesheets AS registration
					ON (
						project.id = registration.project_id
							AND
						registration.date <= %s
					)
		GROUP BY
			project.id
		SQL,
		$start_date->format( 'Y-m-d' )
	),
	OBJECT_K
);

// Registrations.
$where = $wpdb->prepare(
	'hr.date >= %s AND hr.date <= %s',
	$start_date->format( 'Y-m-d' ),
	$end_date->format( 'Y-m-d' )
);

if ( $user ) {
	$where .= $wpdb->prepare( ' AND hr.user_id = %d', $user );
}

$contact_select = 'NULL AS contact_id, NULL AS contact_name, NULL AS contact_post_id';
$contact_join   = '';

if ( class_exists( \Pronamic\Orbis\Contacts\ContactsTable::class ) ) {
	$contacts_table = \Pronamic\Orbis\Contacts\ContactsTable::get_table_name();

	$contact_select = 'contact.id AS contact_id, contact.name AS contact_name, contact.post_id AS contact_post_id';
	$contact_join   = "LEFT JOIN $contacts_table AS contact ON hr.contact_id = contact.id";
}

$result = $wpdb->get_results(
	<<<SQL
	SELECT
		hr.id AS registration_id,
		project.id AS project_id,
		project.name AS project_name,
		project.post_id AS project_post_id,
		$contact_select,
		user.display_name AS user_name,
		hr.date AS date,
		hr.description AS description,
		hr.number_seconds AS number_seconds,
		hr.billability AS billability
	FROM
		$wpdb->orbis_timesheets AS hr
		$contact_join
			LEFT JOIN
		$wpdb->orbis_projects AS project
				ON hr.project_id = project.id
			LEFT JOIN
		$wpdb->users AS user
				ON hr.user_id = user.ID
	WHERE
		$where
	ORDER BY
		hr.date ASC,
		hr.id ASC
	SQL
);

$days = [];

foreach ( $result as $row ) {
	$row->billable_seconds   = 0;
	$row->unbillable_seconds = 0;

	if ( isset( $budgets[ $row->project_id ] ) ) {
		$project = $budgets[ $row->project_id ];

		if ( $project->invoicable ) {
			if ( $row->number_seconds < $project->seconds_available ) {
				$row->billable_seconds = $row->number_seconds;
			} else {
				$seconds_available = max( 0, $project->seconds_available );

				$row->billable_seconds   = $seconds_available;
				$row->unbillable_seconds = $row->number_seconds - $seconds_available;
			}
		} else {
			$row->unbillable_seconds = $row->number_seconds;
		}

		$project->seconds_available -= $row->number_seconds;
	} else {
		$row->unbillable_seconds = $row->number_seconds;
	}

	$days[ $row->date ][] = $row;
}

// Billability.
$billability_report = $wpdb->get_row(
	<<<SQL
	SELECT
		SUM( hr.number_seconds ) AS total_seconds,
		SUM( IF ( 'billable' = hr.billability, hr.number_seconds, 0 ) ) AS billable_seconds,
		SUM( IF ( 'non_billable' = hr.billability, hr.number_seconds, 0 ) ) AS non_billable_seconds,
		SUM( IF ( hr.billability IN ( 'billable', 'non_billable' ), 0, hr.number_seconds ) ) AS other_seconds
	FROM
		$wpdb->orbis_timesheets AS hr
	WHERE
		$where
	SQL
);

$show_user = ! $user;

$number_columns = $show_user ? 6 : 5;

get_header();

?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
	<h2 class="h4 mb-0"><?php echo esc_html( $period_label ); ?></h2>

	<form method="get" action="" class="d-flex flex-wrap align-items-center gap-2">
		<div class="btn-group" role="group" aria-label="<?php esc_attr_e( 'Date navigation', 'orbis-timesheets' ); ?>">
			<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_previous ); ?>" title="<?php esc_attr_e( 'Previous period', 'orbis-timesheets' ); ?>">
				<span aria-hidden="true">←</span>
				<span class="visually-hidden"><?php esc_html_e( 'Previous period', 'orbis-timesheets' ); ?></span>
			</a>
			<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_week_this ); ?>"><?php esc_html_e( 'This week', 'orbis-timesheets' ); ?></a>
			<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_next ); ?>" title="<?php esc_attr_e( 'Next period', 'orbis-timesheets' ); ?>">
				<span aria-hidden="true">→</span>
				<span class="visually-hidden"><?php esc_html_e( 'Next period', 'orbis-timesheets' ); ?></span>
			</a>
		</div>

		<input type="date" name="start_date" class="form-control w-auto" value="<?php echo esc_attr( $start_date->format( 'Y-m-d' ) ); ?>" aria-label="<?php esc_attr_e( 'Start date', 'orbis-timesheets' ); ?>" />

		<input type="date" name="end_date" class="form-control w-auto" value="<?php echo esc_attr( $end_date->format( 'Y-m-d' ) ); ?>" aria-label="<?php esc_attr_e( 'End date', 'orbis-timesheets' ); ?>" />

		<?php

		wp_dropdown_users(
			[
				'name'             => 'user',
				'id'               => 'user',
				'selected'         => $user ?? 0,
				'show_option_none' => __( 'All users', 'orbis-timesheets' ),
				'class'            => 'form-select w-auto',
				'include'          => get_users(
					[
						'fields'     => 'ids',
						'meta_key'   => '_orbis_user',
						'meta_value' => 'true',
					]
				),
			]
		);

		?>

		<button type="submit" class="btn btn-primary"><?php esc_html_e( 'Filter', 'orbis-timesheets' ); ?></button>
	</form>
</div>

<?php

if ( null !== $billability_report && null !== $billability_report->total_seconds ) {
	include __DIR__ . '/partials/billability-summary.php';
}

?>

<div class="card">
	<?php if ( empty( $days ) ) : ?>

		<div class="card-body text-body-secondary">
			<?php esc_html_e( 'No registrations found.', 'orbis-timesheets' ); ?>
		</div>

	<?php else : ?>

		<div class="table-responsive">
			<table class="table table-hover mb-0">
				<thead>
					<tr>
						<?php if ( $show_user ) : ?>
							<th scope="col"><?php esc_html_e( 'User', 'orbis-timesheets' ); ?></th>
						<?php endif; ?>
						<th scope="col"><?php esc_html_e( 'Contact', 'orbis-timesheets' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Project', 'orbis-timesheets' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Description', 'orbis-timesheets' ); ?></th>
						<th scope="col" class="text-end"><?php esc_html_e( 'Time', 'orbis-timesheets' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Billability', 'orbis-timesheets' ); ?></th>
					</tr>
				</thead>

				<?php foreach ( $days as $day => $rows ) : ?>

					<tbody class="table-group-divider">
						<tr class="table-light">
							<th colspan="<?php echo esc_attr( (string) ( $number_columns - 2 ) ); ?>" scope="rowgroup">
								<?php

								$day_date = DateTimeImmutable::createFromFormat( '!Y-m-d', $day, wp_timezone() );

								echo esc_html( false === $day_date ? $day : ucfirst( wp_date( 'l j F Y', $day_date->getTimestamp() ) ) );

								?>
							</th>
							<td class="text-end text-nowrap fw-semibold">
								<?php echo esc_html( orbis_time( array_sum( wp_list_pluck( $rows, 'number_seconds' ) ) ) ); ?>
							</td>
							<td class="small">
								<?php foreach ( Billability::sum_seconds( $rows, 'number_seconds' ) as $billability_total ) : ?>

									<div class="text-nowrap">
										<?php echo wp_kses_post( $billability_total->billability->badge() ); ?>
										<?php echo esc_html( orbis_time( $billability_total->seconds ) ); ?>
									</div>

								<?php endforeach; ?>
							</td>
						</tr>

						<?php foreach ( $rows as $row ) : ?>

							<tr>
								<?php if ( $show_user ) : ?>
									<td class="text-nowrap"><?php echo esc_html( $row->user_name ); ?></td>
								<?php endif; ?>
								<td>
									<?php if ( null !== $row->contact_post_id ) : ?>
										<a href="<?php echo esc_url( get_permalink( $row->contact_post_id ) ); ?>"><?php echo esc_html( $row->contact_name ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $row->contact_name ); ?>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( null !== $row->project_post_id ) : ?>
										<a href="<?php echo esc_url( get_permalink( $row->project_post_id ) ); ?>"><?php echo esc_html( $row->project_name ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $row->project_name ); ?>
									<?php endif; ?>
								</td>
								<td class="text-break small">
									<?php echo wp_kses_post( apply_filters( 'orbis_timesheets_entry_description', $row->description ) ); ?>
								</td>
								<td class="text-end text-nowrap">
									<?php

									$time_title = sprintf(
										/* translators: 1: Billable time, 2: Unbillable time. */
										__( '%1$s billable, %2$s unbillable', 'orbis-timesheets' ),
										orbis_time( $row->billable_seconds ),
										orbis_time( $row->unbillable_seconds )
									);

									?>
									<span data-bs-toggle="tooltip" title="<?php echo esc_attr( $time_title ); ?>"><?php echo esc_html( orbis_time( $row->number_seconds ) ); ?></span>
								</td>
								<td><?php echo wp_kses_post( Billability::from_value( $row->billability )->badge() ); ?></td>
							</tr>

						<?php endforeach; ?>
					</tbody>

				<?php endforeach; ?>

				<tfoot class="table-group-divider">
					<tr class="fw-semibold">
						<th colspan="<?php echo esc_attr( (string) ( $number_columns - 2 ) ); ?>" scope="row"><?php esc_html_e( 'Total', 'orbis-timesheets' ); ?></th>
						<td class="text-end text-nowrap"><?php echo esc_html( orbis_time( array_sum( wp_list_pluck( $result, 'number_seconds' ) ) ) ); ?></td>
						<td></td>
					</tr>
				</tfoot>
			</table>
		</div>

	<?php endif; ?>
</div>

<?php

require __DIR__ . '/time-tracking-annual-overview-script.php';

get_footer();
