<?php
/**
 * Monthly report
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

global $wpdb;

$date = new DateTimeImmutable( 'today', wp_timezone() );

if ( \array_key_exists( 'date', $_GET ) ) {
	$date_string = \sanitize_text_field( \wp_unslash( $_GET['date'] ) );

	$date_result = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date_string, wp_timezone() );

	if ( false === $date_result ) {
		\wp_die( \esc_html__( 'Failed to parse date.', 'orbis-timesheets' ) );
	}

	$date = $date_result;
}

$user_id = \get_current_user_id();

if ( \array_key_exists( 'user_id', $_GET ) ) {
	$user_id_string = \sanitize_text_field( \wp_unslash( $_GET['user_id'] ) );

	$user = \get_user_by( 'ID', $user_id_string );

	if ( false !== $user ) {
		$user_id = $user->ID;
	}
}

$report_user = \get_userdata( $user_id );

$start_date = $date->modify( 'first day of this month' );
$end_date   = $date->modify( 'last day of this month' );

$url_previous   = \add_query_arg( 'date', $start_date->modify( '-1 month' )->format( 'Y-m-d' ) );
$url_next       = \add_query_arg( 'date', $start_date->modify( '+1 month' )->format( 'Y-m-d' ) );
$url_month_this = \add_query_arg( 'date', ( new DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' ) );

$where = '1 = 1';

$where .= $wpdb->prepare( ' AND timesheet.date BETWEEN %s AND %s', $start_date->format( 'Y-m-d' ), $end_date->format( 'Y-m-d' ) );
$where .= $wpdb->prepare( ' AND timesheet.user_id = %d', $user_id );

$contact_select = 'NULL AS contact_id, NULL AS contact_name, NULL AS contact_post_id';
$contact_join   = '';

if ( class_exists( \Pronamic\Orbis\Contacts\ContactsTable::class ) ) {
	$contacts_table = \Pronamic\Orbis\Contacts\ContactsTable::get_table_name();

	$contact_select = 'contact.id AS contact_id, contact.name AS contact_name, contact.post_id AS contact_post_id';
	$contact_join   = "LEFT JOIN $contacts_table AS contact ON timesheet.contact_id = contact.id";
}

$data = $wpdb->get_results(
	<<<SQL
	SELECT
		timesheet.id AS timesheet_id,
		project.id AS project_id,
		project.name AS project_name,
		project.post_id AS project_post_id,
		$contact_select,
		user.display_name AS user_name,
		timesheet.date AS date,
		timesheet.description AS description,
		timesheet.number_seconds AS number_seconds,
		timesheet.billability AS billability
	FROM
		$wpdb->orbis_timesheets AS timesheet
		$contact_join
			LEFT JOIN
		$wpdb->orbis_projects AS project
				ON timesheet.project_id = project.id
			LEFT JOIN
		$wpdb->users AS user
				ON timesheet.user_id = user.ID
	WHERE
		$where
	ORDER BY
		timesheet.date,
		timesheet.id
	SQL
);

$weeks = [];

$billability_report = (object) [
	'total_seconds'        => 0,
	'billable_seconds'     => 0,
	'non_billable_seconds' => 0,
	'other_seconds'        => 0,
];

foreach ( $data as $item ) {
	$item_date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $item->date, wp_timezone() );

	$week_id = $item_date->format( 'o.W' );

	if ( ! \array_key_exists( $week_id, $weeks ) ) {
		$weeks[ $week_id ] = (object) [
			'start_date' => $item_date->modify( 'monday this week' ),
			'end_date'   => $item_date->modify( 'sunday this week' ),
			'data'       => [],
		];
	}

	$item->date = $item_date;

	$weeks[ $week_id ]->data[] = $item;

	$billability_report->total_seconds += (int) $item->number_seconds;

	switch ( Billability::from_value( $item->billability ) ) {
		case Billability::Billable:
			$billability_report->billable_seconds += (int) $item->number_seconds;

			break;
		case Billability::NonBillable:
			$billability_report->non_billable_seconds += (int) $item->number_seconds;

			break;
		default:
			$billability_report->other_seconds += (int) $item->number_seconds;

			break;
	}
}

get_header();

?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
	<div>
		<h2 class="h4 mb-0"><?php echo esc_html( \ucfirst( \wp_date( 'F Y', $start_date->getTimestamp() ) ) ); ?></h2>

		<?php if ( false !== $report_user ) : ?>
			<div class="text-body-secondary"><?php echo esc_html( $report_user->display_name ); ?></div>
		<?php endif; ?>
	</div>

	<form class="d-flex flex-wrap align-items-center gap-2" method="get">
		<div class="btn-group" role="group" aria-label="<?php esc_attr_e( 'Date navigation', 'orbis-timesheets' ); ?>">
			<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_previous ); ?>" title="<?php esc_attr_e( 'Previous month', 'orbis-timesheets' ); ?>">
				<span aria-hidden="true">←</span>
				<span class="visually-hidden"><?php esc_html_e( 'Previous month', 'orbis-timesheets' ); ?></span>
			</a>
			<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_month_this ); ?>"><?php esc_html_e( 'This month', 'orbis-timesheets' ); ?></a>
			<a class="btn btn-outline-secondary" href="<?php echo esc_url( $url_next ); ?>" title="<?php esc_attr_e( 'Next month', 'orbis-timesheets' ); ?>">
				<span aria-hidden="true">→</span>
				<span class="visually-hidden"><?php esc_html_e( 'Next month', 'orbis-timesheets' ); ?></span>
			</a>
		</div>

		<label class="visually-hidden" for="date-input"><?php \esc_html_e( 'Date', 'orbis-timesheets' ); ?></label>
		<input name="date" type="date" class="form-control w-auto" id="date-input" value="<?php echo \esc_attr( $date->format( 'Y-m-d' ) ); ?>">

		<?php

		wp_dropdown_users(
			[
				'name'             => 'user_id',
				'selected'         => $user_id,
				'show_option_none' => __( '— Current user —', 'orbis-timesheets' ),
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

		<button type="submit" class="btn btn-primary"><?php \esc_html_e( 'Filter', 'orbis-timesheets' ); ?></button>
	</form>
</div>

<?php

if ( $billability_report->total_seconds > 0 ) {
	include __DIR__ . '/partials/billability-summary.php';
}

?>

<div class="card">
	<?php if ( empty( $weeks ) ) : ?>

		<div class="card-body text-body-secondary">
			<?php esc_html_e( 'No registrations found.', 'orbis-timesheets' ); ?>
		</div>

	<?php else : ?>

		<div class="table-responsive">
			<table class="table table-hover mb-0">
				<thead>
					<tr>
						<th scope="col"><?php \esc_html_e( 'Date', 'orbis-timesheets' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Contact', 'orbis-timesheets' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Project', 'orbis-timesheets' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Description', 'orbis-timesheets' ); ?></th>
						<th scope="col" class="text-end"><?php \esc_html_e( 'Time', 'orbis-timesheets' ); ?></th>
						<th scope="col"><?php \esc_html_e( 'Billability', 'orbis-timesheets' ); ?></th>
					</tr>
				</thead>

				<?php foreach ( $weeks as $week ) : ?>

					<tbody class="table-group-divider">
						<tr class="table-light">
							<th colspan="4" scope="rowgroup">
								<?php

								\printf(
									/* translators: 1: Week number, 2: Start date, 3: End date. */
									\esc_html__( 'Week %1$s: %2$s - %3$s', 'orbis-timesheets' ),
									\esc_html( \ltrim( $week->start_date->format( 'W' ), '0' ) ),
									\esc_html( \wp_date( 'l j F Y', $week->start_date->getTimestamp() ) ),
									\esc_html( \wp_date( 'l j F Y', $week->end_date->getTimestamp() ) )
								);

								?>
							</th>
							<td class="text-end text-nowrap fw-semibold">
								<?php echo \esc_html( \orbis_time( \array_sum( \wp_list_pluck( $week->data, 'number_seconds' ) ) ) ); ?>
							</td>
							<td class="small">
								<?php foreach ( Billability::sum_seconds( $week->data, 'number_seconds' ) as $billability_total ) : ?>

									<div class="text-nowrap">
										<?php echo \wp_kses_post( $billability_total->billability->badge() ); ?>
										<?php echo \esc_html( \orbis_time( $billability_total->seconds ) ); ?>
									</div>

								<?php endforeach; ?>
							</td>
						</tr>

						<?php foreach ( $week->data as $item ) : ?>

							<tr>
								<td class="text-nowrap">
									<?php echo \esc_html( \wp_date( 'D j M', $item->date->getTimestamp() ) ); ?>
								</td>
								<td>
									<?php echo \esc_html( $item->contact_name ); ?>
								</td>
								<td>
									<?php echo \esc_html( $item->project_name ); ?>
								</td>
								<td class="text-break small">
									<?php echo \wp_kses_post( \apply_filters( 'orbis_timesheets_entry_description', $item->description ) ); ?>
								</td>
								<td class="text-end text-nowrap">
									<?php echo \esc_html( \orbis_time( $item->number_seconds ) ); ?>
								</td>
								<td>
									<?php echo \wp_kses_post( Billability::from_value( $item->billability )->badge() ); ?>
								</td>
							</tr>

						<?php endforeach; ?>
					</tbody>

				<?php endforeach; ?>

				<tfoot class="table-group-divider">
					<tr class="fw-semibold">
						<th colspan="4" scope="row">
							<?php \esc_html_e( 'Total', 'orbis-timesheets' ); ?>
						</th>
						<td class="text-end text-nowrap">
							<?php echo \esc_html( \orbis_time( \array_sum( \wp_list_pluck( $data, 'number_seconds' ) ) ) ); ?>
						</td>
						<td class="small fw-normal">
							<?php foreach ( Billability::sum_seconds( $data, 'number_seconds' ) as $billability_total ) : ?>

								<div class="text-nowrap">
									<?php echo \wp_kses_post( $billability_total->billability->badge() ); ?>
									<?php echo \esc_html( \orbis_time( $billability_total->seconds ) ); ?>
								</div>

							<?php endforeach; ?>
						</td>
					</tr>
				</tfoot>
			</table>
		</div>

	<?php endif; ?>
</div>
<?php

get_footer();
