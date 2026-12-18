<?php
/**
 * Weekly overview
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

use Pronamic\Orbis\Timesheets\Input;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;

$users = get_users(
	[
		'meta_key'   => '_orbis_user',
		'meta_value' => 'true',
	]
);

// This week, Monday to Sunday.
$today      = new DateTimeImmutable( 'today', wp_timezone() );
$week_start = $today->modify( 'monday this week' );

$value = Input::text( INPUT_GET, 'date' );

if ( null !== $value && '' !== $value ) {
	foreach ( [ '!Y-m-d', '!d-m-Y' ] as $format ) {
		$date = DateTimeImmutable::createFromFormat( $format, $value, wp_timezone() );

		if ( false !== $date ) {
			$week_start = $date->modify( 'monday this week' );

			break;
		}
	}
}

$week_end = $week_start->modify( '+6 days' );

$days = [];

for ( $i = 0; $i < 7; $i++ ) {
	$day = $week_start->modify( '+' . $i . ' days' );

	$days[ $day->format( 'Y-m-d' ) ] = $day;
}

$url_previous  = add_query_arg( 'date', $week_start->modify( '-1 week' )->format( 'Y-m-d' ) );
$url_next      = add_query_arg( 'date', $week_start->modify( '+1 week' )->format( 'Y-m-d' ) );
$url_week_this = add_query_arg( 'date', $today->modify( 'monday this week' )->format( 'Y-m-d' ) );

if ( $week_start->format( 'Y-m' ) === $week_end->format( 'Y-m' ) ) {
	$period_label = wp_date( 'j', $week_start->getTimestamp() ) . '–' . wp_date( 'j F Y', $week_end->getTimestamp() );
} elseif ( $week_start->format( 'Y' ) === $week_end->format( 'Y' ) ) {
	$period_label = wp_date( 'j F', $week_start->getTimestamp() ) . ' – ' . wp_date( 'j F Y', $week_end->getTimestamp() );
} else {
	$period_label = wp_date( 'j F Y', $week_start->getTimestamp() ) . ' – ' . wp_date( 'j F Y', $week_end->getTimestamp() );
}

$period_label = sprintf(
	/* translators: 1: Week number, 2: Period. */
	__( 'Week %1$s · %2$s', 'orbis-timesheets' ),
	ltrim( $week_start->format( 'W' ), '0' ),
	$period_label
);

// Seconds per user per day.
$results = $wpdb->get_results(
	$wpdb->prepare(
		<<<SQL
		SELECT
			user_id,
			`date`,
			SUM( number_seconds ) AS number_seconds
		FROM
			$wpdb->orbis_timesheets
		WHERE
			`date` BETWEEN %s AND %s
		GROUP BY
			user_id,
			`date`
		SQL,
		$week_start->format( 'Y-m-d' ),
		$week_end->format( 'Y-m-d' )
	)
);

$seconds = [];

foreach ( $results as $item ) {
	$seconds[ (int) $item->user_id ][ $item->date ] = (int) $item->number_seconds;
}

$day_totals = array_fill_keys( array_keys( $days ), 0 );

$today_key = $today->format( 'Y-m-d' );

get_header();

?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
	<h2 class="h4 mb-0"><?php echo esc_html( $period_label ); ?></h2>

	<div class="btn-group" role="group" aria-label="<?php esc_attr_e( 'Date navigation', 'orbis-timesheets' ); ?>">
		<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_previous ); ?>" title="<?php esc_attr_e( 'Previous week', 'orbis-timesheets' ); ?>">
			<span aria-hidden="true">←</span>
			<span class="visually-hidden"><?php esc_html_e( 'Previous week', 'orbis-timesheets' ); ?></span>
		</a>
		<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_week_this ); ?>"><?php esc_html_e( 'This week', 'orbis-timesheets' ); ?></a>
		<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_next ); ?>" title="<?php esc_attr_e( 'Next week', 'orbis-timesheets' ); ?>">
			<span aria-hidden="true">→</span>
			<span class="visually-hidden"><?php esc_html_e( 'Next week', 'orbis-timesheets' ); ?></span>
		</a>
	</div>
</div>

<div class="card">
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'User', 'orbis-timesheets' ); ?></th>

					<?php foreach ( $days as $key => $day ) : ?>

						<th scope="col" class="text-end text-nowrap <?php echo esc_attr( $key === $today_key ? 'table-active' : '' ); ?>">
							<?php echo esc_html( ucfirst( wp_date( 'D j M', $day->getTimestamp() ) ) ); ?>
						</th>

					<?php endforeach; ?>

					<th scope="col" class="text-end"><?php esc_html_e( 'Total', 'orbis-timesheets' ); ?></th>
				</tr>
			</thead>

			<tbody>
				<?php foreach ( $users as $user ) : ?>

					<tr>
						<th scope="row" class="fw-normal text-nowrap"><?php echo esc_html( $user->display_name ); ?></th>

						<?php

						$user_total = 0;

						foreach ( $days as $key => $day ) :
							$day_seconds = $seconds[ $user->ID ][ $key ] ?? 0;

							$user_total         += $day_seconds;
							$day_totals[ $key ] += $day_seconds;

							$url = add_query_arg(
								[
									'start_date' => $key,
									'end_date'   => $key,
									'user'       => $user->ID,
								],
								home_url( 'tijdregistraties/weekrapport/' )
							);

							?>
							<td class="text-end text-nowrap <?php echo esc_attr( $key === $today_key ? 'table-active' : '' ); ?>">
								<?php if ( $day_seconds > 0 ) : ?>
									<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( orbis_time( $day_seconds ) ); ?></a>
								<?php else : ?>
									<span class="text-body-tertiary">—</span>
								<?php endif; ?>
							</td>

						<?php endforeach; ?>

						<td class="text-end text-nowrap fw-semibold">
							<?php echo esc_html( orbis_time( $user_total ) ); ?>
						</td>
					</tr>

				<?php endforeach; ?>
			</tbody>

			<tfoot class="table-group-divider">
				<tr class="fw-semibold">
					<th scope="row"><?php esc_html_e( 'Total', 'orbis-timesheets' ); ?></th>

					<?php foreach ( $day_totals as $key => $day_total ) : ?>

						<td class="text-end text-nowrap <?php echo esc_attr( $key === $today_key ? 'table-active' : '' ); ?>">
							<?php

							$url = add_query_arg(
								[
									'start_date' => $key,
									'end_date'   => $key,
								],
								home_url( 'tijdregistraties/weekrapport/' )
							);

							?>
							<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( orbis_time( $day_total ) ); ?></a>
						</td>

					<?php endforeach; ?>

					<td class="text-end text-nowrap">
						<?php

						$url = add_query_arg(
							[
								'start_date' => $week_start->format( 'Y-m-d' ),
								'end_date'   => $week_end->format( 'Y-m-d' ),
							],
							home_url( 'tijdregistraties/weekrapport/' )
						);

						?>
						<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( orbis_time( array_sum( $day_totals ) ) ); ?></a>
					</td>
				</tr>
			</tfoot>
		</table>
	</div>
</div>

<?php

get_footer();
