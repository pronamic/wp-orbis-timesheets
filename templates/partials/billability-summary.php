<?php
/**
 * Billability summary
 *
 * Expects `$billability_report`, an object with the `total_seconds`,
 * `billable_seconds`, `non_billable_seconds` and `other_seconds` properties.
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

use Pronamic\Orbis\Timesheets\Billability;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$billability_total_seconds = (int) $billability_report->billable_seconds + (int) $billability_report->non_billable_seconds;

$billable_percentage     = 0;
$non_billable_percentage = 0;

if ( $billability_total_seconds > 0 ) {
	$billable_percentage     = (int) $billability_report->billable_seconds / $billability_total_seconds * 100;
	$non_billable_percentage = 100 - $billable_percentage;
}

$billability_tiles = [
	[
		'label'   => __( 'Total', 'orbis-timesheets' ),
		'seconds' => $billability_report->total_seconds,
		'class'   => '',
	],
	[
		'label'   => Billability::Billable->label(),
		'seconds' => $billability_report->billable_seconds,
		'class'   => 'bg-success',
	],
	[
		'label'   => Billability::NonBillable->label(),
		'seconds' => $billability_report->non_billable_seconds,
		'class'   => 'bg-secondary',
	],
	[
		'label'   => _x( 'Other', 'billability', 'orbis-timesheets' ),
		'seconds' => $billability_report->other_seconds,
		'class'   => 'bg-body-tertiary border',
	],
];

?>
<div class="card mb-4">
	<div class="card-body">
		<div class="d-flex align-items-baseline gap-2 mb-2">
			<span class="display-6 fw-semibold"><?php echo esc_html( number_format_i18n( $billable_percentage ) . '%' ); ?></span>
			<span class="text-body-secondary"><?php esc_html_e( 'of the hours are billable', 'orbis-timesheets' ); ?></span>
		</div>

		<div class="progress-stacked mb-4" style="height: 0.75rem;">
			<?php

			$billability_bars = [
				[
					'label'      => Billability::Billable->label(),
					'percentage' => $billable_percentage,
					'class'      => 'bg-success',
				],
				[
					'label'      => Billability::NonBillable->label(),
					'percentage' => $non_billable_percentage,
					'class'      => 'bg-secondary',
				],
			];

			foreach ( $billability_bars as $billability_bar ) :
				$billability_bar_label = $billability_bar['label'] . ': ' . number_format_i18n( $billability_bar['percentage'] ) . '%';

				?>
				<div class="progress" role="progressbar" style="height: 0.75rem; width: <?php echo esc_attr( (string) round( $billability_bar['percentage'], 2 ) ); ?>%;" aria-label="<?php echo esc_attr( $billability_bar_label ); ?>" aria-valuenow="<?php echo esc_attr( (string) round( $billability_bar['percentage'] ) ); ?>" aria-valuemin="0" aria-valuemax="100" title="<?php echo esc_attr( $billability_bar_label ); ?>">
					<div class="progress-bar <?php echo esc_attr( $billability_bar['class'] ); ?>"></div>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="row g-3">
			<?php foreach ( $billability_tiles as $billability_tile ) : ?>

				<div class="col-6 col-md-3">
					<div class="small text-body-secondary d-flex align-items-center gap-2">
						<?php if ( '' !== $billability_tile['class'] ) : ?>
							<span class="d-inline-block rounded-circle <?php echo esc_attr( $billability_tile['class'] ); ?>" style="width: 0.625rem; height: 0.625rem;" aria-hidden="true"></span>
						<?php endif; ?>

						<?php echo esc_html( $billability_tile['label'] ); ?>
					</div>

					<div class="fs-3 fw-semibold"><?php echo esc_html( orbis_time( (int) $billability_tile['seconds'] ) ); ?></div>
				</div>

			<?php endforeach; ?>
		</div>
	</div>
</div>
