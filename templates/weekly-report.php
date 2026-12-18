<?php
/**
 * Report template
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2024 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Timesheets
 */

use Pronamic\Orbis\Timesheets\Billability;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

// Globals
global $wpdb;

// Functions
function orbis_format_timestamps( array $timestamps, $format ) {
	$dates = [];

	foreach ( $timestamps as $key => $value ) {
		$dates[ $key ] = date( $format, $value );
	}

	return $dates;
}

// This week
$week_this = [
	'start_date' => strtotime( 'sunday this week -1 week' ),
	'end_date'   => strtotime( 'sunday this week' ),
];

// Start date
$value = \Pronamic\Orbis\Timesheets\Input::text( INPUT_GET, 'start_date' );
if ( empty( $value ) ) {
	$start_date = $week_this['start_date'];
} else {
	$start_date = strtotime( $value );
}

// End date
$value = \Pronamic\Orbis\Timesheets\Input::text( INPUT_GET, 'end_date' );
if ( empty( $value ) ) {
	$end_date = $week_this['end_date'];
} else {
	$end_date = strtotime( $value );
}

// Step
$step = max( $end_date - $start_date, ( 3600 * 12 ) );

$previous = [
	'start_date' => $start_date - $step,
	'end_date'   => $end_date - $step,
];

$next = [
	'start_date' => $start_date + $step,
	'end_date'   => $end_date + $step,
];

// Inputs
$user = \Pronamic\Orbis\Timesheets\Input::int( INPUT_GET, 'user' );

// Build query
$query = 'WHERE 1 = 1';

if ( $start_date ) {
	$query .= $wpdb->prepare( ' AND date >= %s', date( 'Y-m-d', $start_date ) );
}

if ( $end_date ) {
	$query .= $wpdb->prepare( ' AND date <= %s', date( 'Y-m-d', $end_date ) );
}

if ( $user ) {
	$query .= $wpdb->prepare( ' AND user_id = %d', $user );
}

$query .= ' ORDER BY date ASC';

// Get results
$query_budgets = $wpdb->prepare(
	"SELECT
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
	",
	date( 'Y-m-d', $start_date )
);

$budgets = $wpdb->get_results( $query_budgets, OBJECT_K );

$contact_select = 'NULL AS contact_id, NULL AS contact_name, NULL AS contact_post_id';
$contact_join   = '';

if ( class_exists( \Pronamic\Orbis\Contacts\ContactsTable::class ) ) {
	$contacts_table = \Pronamic\Orbis\Contacts\ContactsTable::get_table_name();

	$contact_select = 'contact.id AS contact_id, contact.name AS contact_name, contact.post_id AS contact_post_id';
	$contact_join   = "LEFT JOIN $contacts_table AS contact ON hr.contact_id = contact.id";
}

$query_hours = "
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
	$query
";

$result = $wpdb->get_results( $query_hours );

$total_seconds      = 0;
$billable_seconds   = 0;
$unbillable_seconds = 0;

foreach ( $result as $row ) {
	$row->billable_seconds   = 0;
	$row->unbillable_seconds = 0;

	if ( isset( $budgets[ $row->project_id ] ) ) {
		$project = $budgets[ $row->project_id ];

		if ( $project->invoicable ) {
			if ( $row->number_seconds < $project->seconds_available ) {
				// 1800 seconds registred < 3600 seconds available
				$row->billable_seconds = $row->number_seconds;
			} else {
				// 3600 seconds registred < 1800 seconds available
				$seconds_avilable = max( 0, $project->seconds_available );

				$row->billable_seconds   = $seconds_avilable;
				$row->unbillable_seconds = $row->number_seconds - $seconds_avilable;
			}
		} else {
			$row->unbillable_seconds = $row->number_seconds;
		}

		$project->seconds_available -= $row->number_seconds;
	} else {
		$row->unbillable_seconds = $row->number_seconds;
	}

	$total_seconds      += $row->number_seconds;
	$billable_seconds   += $row->billable_seconds;
	$unbillable_seconds += $row->unbillable_seconds;
}

$unbillable_hours = $unbillable_seconds / 60 / 60;
$billable_hours   = $billable_seconds / 60 / 60;
$total_hours      = $total_seconds / 60 / 60;

if ( $total_seconds > 0 ) {
	$total = $billable_seconds / $total_seconds * 100;
} else {
	$total = 0;
}

$amount = $billable_hours * 75;

$billability_where = $wpdb->prepare(
	'time_registration.date >= %s AND time_registration.date <= %s',
	date( 'Y-m-d', $start_date ),
	date( 'Y-m-d', $end_date )
);

if ( $user ) {
	$billability_where .= $wpdb->prepare( ' AND time_registration.user_id = %d', $user );
}

$billability_report = $wpdb->get_row(
	<<<SQL
	SELECT
		SUM( time_registration.number_seconds ) AS total_seconds,
		SUM( IF ( time_registration.billability IN ( 'billable', 'non_billable' ), time_registration.number_seconds, 0 ) ) AS billability_seconds,
		SUM( IF ( 'billable' = time_registration.billability, time_registration.number_seconds, 0 ) ) AS billable_seconds,
		SUM( IF ( 'non_billable' = time_registration.billability, time_registration.number_seconds, 0 ) ) AS non_billable_seconds,
		SUM( IF ( time_registration.billability IN ( 'billable', 'non_billable' ), 0, time_registration.number_seconds ) ) AS other_seconds
	FROM
		$wpdb->orbis_timesheets AS time_registration
	WHERE
		$billability_where
	;
	SQL
);

if ( null === $billability_report || null === $billability_report->total_seconds ) {
	$billability_report = null;
}

// URL's
$url_week_this = add_query_arg( orbis_format_timestamps( $week_this, 'd-m-Y' ) );
$url_previous  = add_query_arg( orbis_format_timestamps( $previous, 'd-m-Y' ) );
$url_next      = add_query_arg( orbis_format_timestamps( $next, 'd-m-Y' ) );

?>
<form method="get" action="" class="row row-cols-auto g-2 align-items-center mb-3">
	<div class="col-auto">
		<div class="btn-group" role="group" aria-label="Date navigation">
			<a class="btn btn-secondary" href="<?php echo $url_previous; ?>"><?php echo esc_html( _x( '←', 'previous', 'orbis-timesheets' ) ); ?></a>
			<a class="btn btn-secondary" href="<?php echo $url_next; ?>"><?php echo esc_html( _x( '→', 'next', 'orbis-timesheets' ) ); ?></a>
			<a class="btn btn-secondary" href="<?php echo $url_week_this; ?>"><?php echo esc_html( __( 'This week', 'orbis-timesheets' ) ); ?></a>
		</div>
	</div>

	<div class="col-auto">
		<input type="date" name="start_date" class="form-control" value="<?php echo esc_attr( date( 'Y-m-d', $start_date ) ); ?>" aria-label="<?php esc_attr_e( 'Start date', 'orbis-timesheets' ); ?>" />
	</div>

	<div class="col-auto">
		<input type="date" name="end_date" class="form-control" value="<?php echo esc_attr( date( 'Y-m-d', $end_date ) ); ?>" aria-label="<?php esc_attr_e( 'End date', 'orbis-timesheets' ); ?>" />
	</div>

	<div class="col-auto">
		<?php

		$users = get_users(
			[
				'fields'     => 'ids',
				'meta_key'   => '_orbis_user',
				'meta_value' => 'true',
			]
		);

		wp_dropdown_users(
			[
				'name'             => 'user',
				'id'               => 'user',
				'selected'         => \Pronamic\Orbis\Timesheets\Input::int( INPUT_GET, 'user' ) ?? 0,
				'show_option_none' => __( 'All users', 'orbis-timesheets' ),
				'class'            => 'form-select',
				'include'          => $users,
			]
		);

		?>
	</div>

	<div class="col-auto">
		<button type="submit" class="btn btn-secondary"><?php esc_html_e( 'Filter', 'orbis-timesheets' ); ?></button>
	</div>
</form>

<hr>

<div class="row">
	<div class="col-md-12">
		<p>
			<?php

			if ( $billability_report && $billability_report->billability_seconds > 0 ) {
				$total = ( $billability_report->billable_seconds / $billability_report->billability_seconds ) * 100;
			}

			printf(
				__( '%s of the hours are billable', 'orbis-timesheets' ),
				'<span style="font-size: 2.5rem">' . esc_html( '' . round( $total ) . '%' ) . '</span>'
			);

			?>
		</p>

		<div class="progress" aria-label="<?php printf( __( '%s Complete', 'orbis-timesheets' ), '' . round( $total ) . '%' ); ?>">
			<div class="progress-bar" role="progressbar" aria-valuenow="<?php echo round( $total ); ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo round( $total ) . '%'; ?>;">
				<span class="visually-hidden"><?php printf( __( '%s Complete', 'orbis-timesheets' ), '' . round( $total ) . '%' ); ?></span>
			</div>
		</div>
	</div>
</div>

<?php if ( $billability_report ) : ?>

	<div class="row">
		<div class="col-md-3">
			<p><?php _e( 'Total', 'orbis-timesheets' ); ?></p>
			<h1><?php echo orbis_time( $billability_report->total_seconds ); ?></h1>
		</div>

		<div class="col-md-3">
			<p><?php echo \esc_html( _x( 'Billable', 'billability', 'orbis-timesheets' ) ); ?></p>
			<h1><?php echo orbis_time( $billability_report->billable_seconds ); ?></h1>
		</div>

		<div class="col-md-3">
			<p><?php echo \esc_html( _x( 'Non-billable', 'billability', 'orbis-timesheets' ) ); ?></p>
			<h1><?php echo orbis_time( $billability_report->non_billable_seconds ); ?></h1>
		</div>

		<div class="col-md-3">
			<p><?php echo \esc_html( _x( 'Other', 'billability', 'orbis-timesheets' ) ); ?></p>
			<h1><?php echo orbis_time( $billability_report->other_seconds ); ?></h1>
		</div>
	</div>

<?php endif; ?>

<hr />

<table class="table table-striped table-bordered panel">
	<thead>
		<tr>
			<th><?php _e( 'User', 'orbis-timesheets' ); ?></th>
			<th><?php _e( 'Contact', 'orbis-timesheets' ); ?></th>
			<th><?php _e( 'Project', 'orbis-timesheets' ); ?></th>
			<th><?php _e( 'Description', 'orbis-timesheets' ); ?></th>
			<th><?php _e( 'Time', 'orbis-timesheets' ); ?></th>
			<th><?php esc_html_e( 'Billability', 'orbis-timesheets' ); ?></th>
			<th><?php _e( 'Total', 'orbis-timesheets' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php $date = 0; foreach ( $result as $row ) : ?>

			<?php
			if ( $date != $row->date ) :
				$date  = $row->date;
				$total = 0;
				?>

				<tr>
					<td colspan="7">
						<h2><?php echo $row->date; ?></h2>
					</td>
				</tr>

			<?php endif; ?>

			<?php $total += $row->number_seconds; ?>

			<tr>
				<td>
					<?php echo $row->user_name; ?>
				</td>
				<td>
					<a href="<?php echo get_permalink( $row->contact_post_id ); ?>" target="_blank">
						<?php echo $row->contact_name; ?>
					</a>
				</td>
				<td>
					<a href="<?php echo get_permalink( $row->project_post_id ); ?>" target="_blank">
						<?php echo $row->project_name; ?>
					</a>
				</td>
				<td><?php echo $row->description; ?></td>
				<td>
					<?php

					$title = sprintf(
						__( '%1$s billable, %2$s unbillable', 'orbis-timesheets' ),
						orbis_time( $row->billable_seconds ),
						orbis_time( $row->unbillable_seconds )
					);

					?>
					<a href="#" data-bs-toggle="tooltip" title="<?php echo esc_attr( $title ); ?>">
						<?php echo orbis_time( $row->number_seconds ); ?>
					</a>
				</td>
				<td><?php echo wp_kses_post( Billability::from_value( $row->billability )->badge() ); ?></td>
				<td><?php echo orbis_time( $total ); ?></td>
			</tr>

		<?php endforeach; ?>
	</tbody>
</table>

<?php get_footer(); ?>
