<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Inputs
$entry = \Pronamic\Orbis\Timesheets\Plugin::instance()->registration_form->get_entry_from_input();

if ( filter_has_var( INPUT_GET, 'date' ) ) {
	$date_string = \Pronamic\Orbis\Timesheets\Input::text( INPUT_GET, 'date' );

	if ( ! empty( $date_string ) ) {
		$date = new DateTime( $date_string );

		$entry->set_date( $date );
	}
}

?>
<div class="card">
	<div class="card-body">
		<form action="" method="post">
			<?php wp_nonce_field( 'orbis_timesheets_add_new_registration', 'orbis_timesheets_new_registration_nonce' ); ?>

			<legend><?php _e( 'Add registration', 'orbis-timesheets' ); ?></legend>

			<?php require 'work_registration_fields.php'; ?>

			<div class="form-actions">
				<button type="submit" class="btn btn-primary" name="orbis_timesheets_add_registration" tabindex="10"><?php esc_html_e( 'Register', 'orbis-timesheets' ); ?></button>
			</div>
		</form>
	</div>
</div>
