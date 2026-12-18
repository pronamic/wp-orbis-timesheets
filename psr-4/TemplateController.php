<?php
/**
 * Template controller
 *
 * @package Pronamic\Orbis\Timesheets
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Timesheets;

/**
 * Template controller class
 */
final class TemplateController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_filter( 'template_include', $this->template_include( ... ) );

		\add_filter( 'get_the_archive_title', $this->get_the_archive_title( ... ) );

		\add_filter( 'orbis_project_sections', $this->orbis_project_sections( ... ) );

		\add_action( 'orbis_after_main_content', $this->maybe_include_subscription_timesheet( ... ) );

		// @see https://github.com/WordPress/WordPress/blob/4.6.1/wp-includes/default-filters.php#L153-L158
		\add_filter( 'orbis_timesheets_entry_description', 'wptexturize' );
		\add_filter( 'orbis_timesheets_entry_description', 'convert_chars' );
		\add_filter( 'orbis_timesheets_entry_description', 'make_clickable', 9 );
		\add_filter( 'orbis_timesheets_entry_description', 'force_balance_tags', 25 );
		\add_filter( 'orbis_timesheets_entry_description', 'convert_smilies', 20 );
	}

	/**
	 * Template include.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private function template_include( $template ) {
		$route = \get_query_var( 'orbis_timesheets_route', null );

		if ( null === $route ) {
			return $template;
		}

		return match ( $route ) {
			'register' => $this->template_include_register( $template ),
			'annual_overview' => $this->template_include_annual_overview( $template ),
			'weekly_overview' => $this->template_include_weekly_overview( $template ),
			'weekly_report' => $this->template_include_weekly_report( $template ),
			'monthly_report' => $this->template_include_monthly_report( $template ),
			'projects_top' => $this->template_include_projects_top( $template ),
			'subscriptions_top' => $this->template_include_subscriptions_top( $template ),
			'contacts_top' => $this->template_include_contacts_top( $template ),
			default => $template,
		};
	}

	/**
	 * Get the archive title.
	 *
	 * @link https://developer.wordpress.org/reference/functions/get_the_archive_title/
	 * @param string $title Title.
	 * @return string
	 */
	private function get_the_archive_title( $title ) {
		$route = \get_query_var( 'orbis_timesheets_route', null );

		if ( null === $route ) {
			return $title;
		}

		$title = \__( 'Timesheets', 'orbis-timesheets' );

		return $title;
	}

	/**
	 * Template include register.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private function template_include_register( $template ) {
		$template = __DIR__ . '/../templates/register.php';

		return $template;
	}

	/**
	 * Template include annual overview.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private function template_include_annual_overview( $template ) {
		$template = __DIR__ . '/../templates/annual-overview.php';

		return $template;
	}

	/**
	 * Template include weekly overview.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private function template_include_weekly_overview( $template ) {
		$template = __DIR__ . '/../templates/weekly-overview.php';

		return $template;
	}

	/**
	 * Template include weekly report.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private function template_include_weekly_report( $template ) {
		$template = __DIR__ . '/../templates/weekly-report.php';

		return $template;
	}

	/**
	 * Template include monthly report.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private function template_include_monthly_report( $template ) {
		$template = __DIR__ . '/../templates/monthly-report.php';

		return $template;
	}

	/**
	 * Template include projects top.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private function template_include_projects_top( $template ) {
		$template = __DIR__ . '/../templates/projects-top.php';

		return $template;
	}

	/**
	 * Template include subscriptions top.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private function template_include_subscriptions_top( $template ) {
		$template = __DIR__ . '/../templates/subscriptions-top.php';

		return $template;
	}

	/**
	 * Template include contacts top.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private function template_include_contacts_top( $template ) {
		if ( ! \class_exists( \Pronamic\Orbis\Contacts\ContactsTable::class ) ) {
			return $template;
		}

		$template = __DIR__ . '/../templates/contacts-top.php';

		return $template;
	}

	/**
	 * Orbis project sections.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	private function orbis_project_sections( $sections ) {
		\array_unshift(
			$sections,
			[
				'id'       => 'timesheet',
				'slug'     => \__( 'timesheet', 'orbis-timesheets' ),
				'name'     => \__( 'Timesheet', 'orbis-timesheets' ),
				'callback' => $this->render_project_timesheet( ... ),
			]
		);

		$sections[] = [
			'id'       => 'months',
			'slug'     => \__( 'months', 'orbis-timesheets' ),
			'name'     => \__( 'Months', 'orbis-timesheets' ),
			'callback' => function (): void {
				include __DIR__ . '/../templates/project-months.php';
			},
		];

		$sections[] = [
			'id'       => 'activities',
			'slug'     => \__( 'activities', 'orbis-timesheets' ),
			'name'     => \__( 'Activities', 'orbis-timesheets' ),
			'callback' => function (): void {
				include __DIR__ . '/../templates/project-activities-chart.php';
			},
		];

		$sections[] = [
			'id'       => 'persons',
			'slug'     => \__( 'persons', 'orbis-timesheets' ),
			'name'     => \__( 'Persons', 'orbis-timesheets' ),
			'callback' => function (): void {
				include __DIR__ . '/../templates/project-persons-chart.php';
			},
		];

		return $sections;
	}

	/**
	 * Render project timesheet.
	 *
	 * @return void
	 */
	private function render_project_timesheet() {
		include __DIR__ . '/../templates/project-timesheet.php';
	}

	/**
	 * Maybe include subscription timesheet.
	 *
	 * @return void
	 */
	private function maybe_include_subscription_timesheet() {
		global $wpdb;

		if ( ! \is_singular( 'orbis_subscription' ) ) {
			return;
		}

		if ( ! isset( $wpdb->orbis_subscriptions ) ) {
			return;
		}

		include __DIR__ . '/../templates/subscription-timesheet.php';
	}
}
