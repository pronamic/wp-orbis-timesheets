<?php
/**
 * Annual overview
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

$today = new DateTimeImmutable( 'today', wp_timezone() );

$date = $today;

if ( \array_key_exists( 'date', $_GET ) ) {
	$date_string = \sanitize_text_field( \wp_unslash( $_GET['date'] ) );

	$date_result = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date_string, wp_timezone() );

	if ( false === $date_result ) {
		\wp_die( \esc_html__( 'Failed to parse date.', 'orbis-timesheets' ) );
	}

	$date = $date_result;
}

$report = AnnualReport::get(
	[
		'date' => $date,
	]
);

$report_year = (int) $date->format( 'Y' );

$url_previous  = add_query_arg( 'date', ( $report_year - 1 ) . '-01-01' );
$url_next      = add_query_arg( 'date', ( $report_year + 1 ) . '-01-01' );
$url_year_this = add_query_arg( 'date', $today->format( 'Y-m-d' ) );

$legend = [
	[
		'class' => 'orbis-timesheet-level-0',
		'label' => __( 'Less than 50% of the schedule', 'orbis-timesheets' ),
	],
	[
		'class' => 'orbis-timesheet-level-4',
		'label' => __( '50% or more', 'orbis-timesheets' ),
	],
	[
		'class' => 'orbis-timesheet-level-5',
		'label' => __( '75% or more', 'orbis-timesheets' ),
	],
	[
		'class' => 'orbis-timesheet-level-6',
		'label' => __( '100% or more', 'orbis-timesheets' ),
	],
	[
		'class' => 'orbis-timesheet-level-holiday',
		'label' => __( 'Holiday', 'orbis-timesheets' ),
	],
];

require __DIR__ . '/time-tracking-annual-overview-style.php';

?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
	<h2 class="h4 mb-0">
		<?php

		printf(
			/* translators: %s: Year. */
			esc_html__( 'Annual overview %s', 'orbis-timesheets' ),
			esc_html( (string) $report_year )
		);

		?>
	</h2>

	<div class="btn-group" role="group" aria-label="<?php esc_attr_e( 'Date navigation', 'orbis-timesheets' ); ?>">
		<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_previous ); ?>" title="<?php esc_attr_e( 'Previous year', 'orbis-timesheets' ); ?>">
			<span aria-hidden="true">←</span>
			<span class="visually-hidden"><?php esc_html_e( 'Previous year', 'orbis-timesheets' ); ?></span>
		</a>
		<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_year_this ); ?>"><?php esc_html_e( 'This year', 'orbis-timesheets' ); ?></a>
		<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_next ); ?>" title="<?php esc_attr_e( 'Next year', 'orbis-timesheets' ); ?>">
			<span aria-hidden="true">→</span>
			<span class="visually-hidden"><?php esc_html_e( 'Next year', 'orbis-timesheets' ); ?></span>
		</a>
	</div>
</div>

<?php foreach ( $report->users as $user ) : ?>

	<?php

	$registered_seconds = 0;
	$scheduled_seconds  = 0;

	foreach ( $user->weeks as $week ) {
		foreach ( $week->days as $day ) {
			if ( $day->date > $today ) {
				continue;
			}

			$registered_seconds += (int) $day->total;
			$scheduled_seconds  += (int) $day->threshold;
		}
	}

	?>
	<div class="card mb-4">
		<div class="card-header d-flex flex-wrap align-items-baseline justify-content-between gap-2">
			<span class="fw-semibold"><?php echo esc_html( $user->display_name ); ?></span>

			<span class="small text-body-secondary">
				<?php

				printf(
					/* translators: 1: Registered time, 2: Scheduled time. */
					esc_html__( '%1$s registered of %2$s scheduled to date', 'orbis-timesheets' ),
					'<span class="fw-semibold text-body">' . esc_html( orbis_time( $registered_seconds ) ) . '</span>',
					esc_html( orbis_time( $scheduled_seconds ) )
				);

				if ( $scheduled_seconds > 0 ) {
					echo ' · ', esc_html( number_format_i18n( $registered_seconds / $scheduled_seconds * 100 ) . '%' );
				}

				?>
			</span>
		</div>

		<div class="card-body">
			<?php include __DIR__ . '/time-tracking-annual-overview-table.php'; ?>
		</div>
	</div>

<?php endforeach; ?>

<div class="d-flex flex-wrap align-items-center gap-3 small text-body-secondary">
	<?php foreach ( $legend as $item ) : ?>

		<span class="d-inline-flex align-items-center gap-1">
			<span class="orbis-timesheet-day <?php echo esc_attr( $item['class'] ); ?>" aria-hidden="true"></span>
			<?php echo esc_html( $item['label'] ); ?>
		</span>

	<?php endforeach; ?>
</div>

<?php require __DIR__ . '/time-tracking-annual-overview-script.php'; ?>
