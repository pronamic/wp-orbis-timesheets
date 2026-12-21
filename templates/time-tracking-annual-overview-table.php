<?php
/**
 * Annual overview table
 *
 * Expects `$report` and `$user`, and optionally `$selected` for the selected date.
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

use Pronamic\Orbis\Timesheets\AnnualReport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$today_key = ( new DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );

$selected_key = isset( $selected ) ? $selected->format( 'Y-m-d' ) : null;

?>
<div class="table-responsive">
	<table class="orbis-timesheet-table">
		<thead>
			<tr>
				<td></td>

				<?php

				$previous_month = null;

				foreach ( $user->weeks as $week ) :
					$month = $week->date->format( 'n' );

					?>
					<th scope="col" class="orbis-timesheet-month">
						<?php if ( $month !== $previous_month ) : ?>
							<span><?php echo esc_html( wp_date( 'M', $week->date->getTimestamp() ) ); ?></span>
						<?php endif; ?>
					</th>
					<?php

					$previous_month = $month;

				endforeach;

				?>
			</tr>
			<tr>
				<td></td>

				<?php foreach ( $user->weeks as $week ) : ?>

					<th scope="col" class="orbis-timesheet-week"><?php echo esc_html( ltrim( $week->date->format( 'W' ), '0' ) ); ?></th>

				<?php endforeach; ?>
			</tr>
		</thead>

		<tbody>

			<?php foreach ( $report->week_days as $week_day ) : ?>

				<tr>
					<th scope="row"><?php echo esc_html( $week_day->label ); ?></th>

					<?php

					foreach ( $user->weeks as $week ) :
						$day = $week->days[ $week_day->day_of_week ];

						$day_key = $day->date->format( 'Y-m-d' );

						$is_holiday = in_array( 'holiday', $day->classes, true );

						$classes = [
							'orbis-timesheet-day',
							'orbis-timesheet-level-' . ( $is_holiday ? 'holiday' : AnnualReport::get_threshold_level( $day->total, $day->threshold ) ),
						];

						if ( $day_key === $today_key ) {
							$classes[] = 'orbis-timesheet-day-today';
						}

						if ( $day_key === $selected_key ) {
							$classes[] = 'orbis-timesheet-day-selected';
						}

						$cell_title = sprintf(
							'%s · %s / %s',
							wp_date( 'D j M Y', $day->date->getTimestamp() ),
							orbis_time( (int) $day->total ),
							orbis_time( (int) $day->threshold )
						);

						if ( $is_holiday ) {
							$cell_title .= ' · ' . __( 'Holiday', 'orbis-timesheets' );
						}

						if ( null !== $selected_key ) {
							$url = add_query_arg( 'date', $day_key, home_url( 'tijdregistraties/registreren/' ) );
						} else {
							$url = add_query_arg(
								[
									'start_date' => $day_key,
									'end_date'   => $day_key,
									'user'       => $user->id,
								],
								home_url( 'tijdregistraties/weekrapport/' )
							);
						}

						?>
						<td>
							<a class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" href="<?php echo esc_url( $url ); ?>" data-bs-toggle="tooltip" title="<?php echo esc_attr( $cell_title ); ?>" aria-label="<?php echo esc_attr( $cell_title ); ?>"></a>
						</td>

					<?php endforeach; ?>
				</tr>

			<?php endforeach; ?>

		</tbody>

		<tfoot>
			<tr>
				<th scope="row">Σ</th>

				<?php

				foreach ( $user->weeks as $week ) :
					$cell_title = sprintf(
						/* translators: 1: Week number, 2: Registered time, 3: Scheduled time. */
						__( 'Week %1$s · %2$s / %3$s', 'orbis-timesheets' ),
						ltrim( $week->date->format( 'W' ), '0' ),
						orbis_time( (int) $week->total ),
						orbis_time( (int) $week->threshold )
					);

					$url = add_query_arg(
						[
							'start_date' => $week->date->format( 'Y-m-d' ),
							'end_date'   => $week->date->modify( '+6 days' )->format( 'Y-m-d' ),
							'user'       => $user->id,
						],
						home_url( 'tijdregistraties/weekrapport/' )
					);

					?>
					<td>
						<a class="orbis-timesheet-day orbis-timesheet-level-<?php echo esc_attr( (string) AnnualReport::get_threshold_level( $week->total, $week->threshold ) ); ?>" href="<?php echo esc_url( $url ); ?>" data-bs-toggle="tooltip" title="<?php echo esc_attr( $cell_title ); ?>" aria-label="<?php echo esc_attr( $cell_title ); ?>"></a>
					</td>

				<?php endforeach; ?>
			</tr>
		</tfoot>
	</table>
</div>
